<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace qtype_lewisbuilder\local;

/**
 * A Lewis structure: atoms with lone pairs and formal charges, bonds, and the charge of the whole ion.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class structure {
    /** @var int[] Valence electrons of the elements that can be used. */
    const VALENCE = ['H' => 1, 'Be' => 2, 'B' => 3, 'C' => 4, 'N' => 5, 'O' => 6, 'F' => 7, 'Al' => 3, 'Si' => 4, 'P' => 5,
        'S' => 6, 'Cl' => 7, 'Ge' => 4, 'As' => 5, 'Se' => 6, 'Br' => 7, 'Kr' => 8, 'Sb' => 5, 'Te' => 6, 'I' => 7, 'Xe' => 8];

    /** @var int Most atoms that are read. */
    const MAX_ATOMS = 30;

    /** @var int Width of the drawing area. */
    const WIDTH = 600;

    /** @var int Largest place an atom can have: the board for skeletons is larger. */
    const MAX_PLACE = 800;

    /** @var int Height of the drawing area. */
    const HEIGHT = 360;

    /** @var array[] ['el' => symbol, 'x' => int, 'y' => int, 'lp' => lone pairs, 'fc' => formal charge] */
    public array $atoms = [];

    /** @var array[] [index of an atom, index of another atom, order 1 to 3], the lower index first */
    public array $bonds = [];

    /** @var int Charge of the whole ion. */
    public int $charge = 0;

    /**
     * Reads a drawing that was sent by the browser. Everything in it is checked, because students could send anything.
     *
     * @param string|null $json
     * @return self|null null if it is not a drawing, or an empty one
     */
    public static function from_json(?string $json): ?self {
        if ($json === null || strlen($json) > 5000) {
            return null;
        }
        $data = json_decode($json, true, 5);
        if (!is_array($data) || !is_array($data['a'] ?? null) || !is_array($data['b'] ?? null)) {
            return null;
        }
        $out = new self();
        if (!$data['a'] || count($data['a']) > self::MAX_ATOMS || !array_is_list($data['a'])) {
            return null;
        }
        $int = fn($v, $min, $max) => is_numeric($v) ? max($min, min($max, (int)round((float)$v))) : 0;
        foreach ($data['a'] as $a) {
            if (!is_array($a) || !array_is_list($a) || count($a) !== 5 || !is_string($a[0]) || !isset(self::VALENCE[$a[0]])) {
                return null;
            }
            $out->atoms[] = ['el' => $a[0], 'x' => $int($a[1], 0, self::MAX_PLACE), 'y' => $int($a[2], 0, self::MAX_PLACE),
                'lp' => $int($a[3], 0, 4), 'fc' => $int($a[4], -4, 4)];
        }
        foreach ($data['b'] as $b) {
            if (!is_array($b) || !array_is_list($b) || count($b) !== 3) {
                return null;
            }
            $i = $int($b[0], -1, self::MAX_ATOMS);
            $j = $int($b[1], -1, self::MAX_ATOMS);
            if ($i === $j || !isset($out->atoms[$i], $out->atoms[$j]) || $out->order($i, $j) > 0) {
                return null;
            }
            $out->bonds[] = [min($i, $j), max($i, $j), $int($b[2], 1, 3)];
        }
        $out->charge = $int($data['q'] ?? 0, -4, 4);
        return $out;
    }

    /**
     * The drawing for the browser.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode([
            'a' => array_map(fn($a) => [$a['el'], $a['x'], $a['y'], $a['lp'], $a['fc']], $this->atoms),
            'b' => $this->bonds,
            'q' => $this->charge,
        ]);
    }

    /**
     * The order of the bond between two atoms.
     *
     * @param int $i
     * @param int $j
     * @return int 0 if they are not bonded
     */
    public function order(int $i, int $j): int {
        foreach ($this->bonds as $b) {
            if ($b[0] === min($i, $j) && $b[1] === max($i, $j)) {
                return $b[2];
            }
        }
        return 0;
    }

    /**
     * The atoms bonded to an atom.
     *
     * @param int $i
     * @return int[] order of the bond by index of the other atom
     */
    public function neighbours(int $i): array {
        $out = [];
        foreach ($this->bonds as [$x, $y, $order]) {
            if ($x === $i || $y === $i) {
                $out[$x === $i ? $y : $x] = $order;
            }
        }
        return $out;
    }

    /**
     * How many atoms of each element?
     *
     * @return int[] by symbol
     */
    public function counts(): array {
        $out = array_count_values(array_column($this->atoms, 'el'));
        ksort($out);
        return $out;
    }

    /**
     * Valence electrons in the drawing.
     *
     * @return int
     */
    public function electrons(): int {
        return 2 * array_sum(array_column($this->atoms, 'lp')) + 2 * array_sum(array_column($this->bonds, 2));
    }

    /**
     * Valence electrons that the atoms and the charge of the ion bring.
     *
     * @return int
     */
    public function available(): int {
        return array_sum(array_map(fn($a) => self::VALENCE[$a['el']], $this->atoms)) - $this->charge;
    }

    /**
     * Electrons around an atom, with all those it shares.
     *
     * @param int $i
     * @return int
     */
    public function around(int $i): int {
        return 2 * $this->atoms[$i]['lp'] + 2 * array_sum($this->neighbours($i));
    }

    /**
     * Are all the atoms joined together?
     *
     * @return bool
     */
    public function is_connected(): bool {
        $seen = [0 => true];
        $next = [0];
        while ($next) {
            foreach (array_keys($this->neighbours(array_pop($next))) as $j) {
                if (!isset($seen[$j])) {
                    $seen[$j] = true;
                    $next[] = $j;
                }
            }
        }
        return count($seen) === count($this->atoms);
    }

    /**
     * The structure in short, like "H-O, H-O; lone pairs: O 2".
     *
     * @return string
     */
    public function summary(): string {
        $signs = [1 => '-', 2 => '=', 3 => '≡'];
        $bonds = array_map(fn($b) => $this->atoms[$b[0]]['el'] . $signs[$b[2]] . $this->atoms[$b[1]]['el'], $this->bonds);
        $out = [$bonds ? implode(', ', $bonds) : implode(' ', array_column($this->atoms, 'el'))];
        $sign = fn($q) => (abs($q) > 1 ? abs($q) : '') . ($q > 0 ? '+' : '-');
        $pairs = array_filter($this->atoms, fn($a) => $a['lp'] > 0);
        if ($pairs) {
            $out[] = 'lone pairs: ' . implode(', ', array_map(fn($a) => "$a[el] $a[lp]", $pairs));
        }
        $formal = array_filter($this->atoms, fn($a) => $a['fc'] !== 0);
        if ($formal) {
            $out[] = 'formal charges: ' . implode(', ', array_map(fn($a) => $a['el'] . ' ' . $sign($a['fc']), $formal));
        }
        if ($this->charge !== 0) {
            $out[] = 'charge ' . $sign($this->charge);
        }
        return implode('; ', $out);
    }
}
