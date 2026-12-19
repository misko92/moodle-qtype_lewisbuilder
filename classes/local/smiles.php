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
 * Reads a structure from a SMILES text, like "O=C=O", and finds the lone pairs and a place for each atom. Rings are not supported.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class smiles {
    /** @var int[][] Usual numbers of bonds: H atoms that are not written fill them up. */
    const BONDS = ['B' => [3], 'C' => [4], 'N' => [3, 5], 'O' => [2], 'P' => [3, 5], 'S' => [2, 4, 6], 'F' => [1], 'Cl' => [1],
        'Br' => [1], 'I' => [1]];

    /** @var int Length of a bond in the drawing. */
    const LENGTH = 85;

    /**
     * Reads a structure.
     *
     * @param string $text
     * @return structure
     */
    public static function parse(string $text): structure {
        $out = new structure();
        $hydrogens = [];
        $stack = [];
        $last = null;
        $order = 1;
        $pos = 0;
        while ($pos < strlen($text)) {
            $rest = substr($text, $pos);
            if (preg_match('/^\[([A-Z][a-z]?)(?:H(\d*))?(?:([+-])(\d*))?\]/', $rest, $m, PREG_UNMATCHED_AS_NULL)) {
                $size = $m[3] === null ? 0 : (int)($m[4] === '' ? 1 : $m[4]);
                $atom = [$m[1], $m[3] === '-' ? -$size : $size, $m[2] === null ? 0 : (int)($m[2] === '' ? 1 : $m[2])];
            } else if (preg_match('/^(Cl|Br|[BCNOPSFI])/', $rest, $m)) {
                $atom = [$m[1], 0, null];
            } else if (preg_match('/^[-=#()]/', $rest, $m)) {
                if ($last === null || $m[0] === ')' && !$stack) {
                    throw new structure_exception('smiles', $text);
                }
                if ($m[0] === '(') {
                    $stack[] = $last;
                } else if ($m[0] === ')') {
                    $last = array_pop($stack);
                } else {
                    $order = ['-' => 1, '=' => 2, '#' => 3][$m[0]];
                }
                $pos++;
                continue;
            } else {
                throw new structure_exception('smiles', $text);
            }
            if (!isset(structure::VALENCE[$atom[0]])) {
                throw new structure_exception('element', $atom[0]);
            }
            $index = count($out->atoms);
            $out->atoms[] = ['el' => $atom[0], 'x' => 0, 'y' => 0, 'lp' => 0, 'fc' => $atom[1]];
            $hydrogens[$index] = $atom[2];
            if ($last !== null) {
                $out->bonds[] = [$last, $index, $order];
            }
            $last = $index;
            $order = 1;
            $pos += strlen($m[0]);
        }
        if (!$out->atoms || $stack) {
            throw new structure_exception('smiles', $text);
        }
        foreach ($hydrogens as $i => $count) {
            if ($count === null) {
                $used = array_sum($out->neighbours($i));
                $free = array_filter(self::BONDS[$out->atoms[$i]['el']], fn($n) => $n >= $used);
                $count = $free ? min($free) - $used : 0;
            }
            for (; $count > 0; $count--) {
                $out->atoms[] = ['el' => 'H', 'x' => 0, 'y' => 0, 'lp' => 0, 'fc' => 0];
                $out->bonds[] = [$i, count($out->atoms) - 1, 1];
            }
        }
        if (count($out->atoms) > structure::MAX_ATOMS) {
            throw new structure_exception('smiles', $text);
        }
        foreach ($out->atoms as $i => $a) {
            $lone = structure::VALENCE[$a['el']] - $a['fc'] - array_sum($out->neighbours($i));
            if ($lone < 0 || $lone % 2 || $lone > 8) {
                throw new structure_exception('electrons', $a['el']);
            }
            $out->atoms[$i]['lp'] = intdiv($lone, 2);
            $out->charge += $a['fc'];
        }
        self::place($out);
        return $out;
    }

    /**
     * Gives each atom a place: the atom with the most bonds in the middle, the others around it.
     *
     * @param structure $s
     */
    protected static function place(structure $s): void {
        $centre = 0;
        foreach (array_keys($s->atoms) as $i) {
            if (count($s->neighbours($i)) > count($s->neighbours($centre))) {
                $centre = $i;
            }
        }
        $places = [$centre => [0.0, 0.0]];
        // Each entry: atom, direction it was reached from, in degrees.
        $next = [[$centre, null]];
        while ($next) {
            [$i, $from] = array_shift($next);
            $new = array_values(array_diff(array_keys($s->neighbours($i)), array_keys($places)));
            $step = 360 / max(1, count($new) + ($from === null ? 0 : 1));
            // A centre with three atoms has one above it, the others start on the right.
            $angle = $from === null ? (count($new) === 3 ? -90 : 0) : $from + $step;
            foreach ($new as $j) {
                $places[$j] = [$places[$i][0] + self::LENGTH * cos(deg2rad($angle)),
                    $places[$i][1] + self::LENGTH * sin(deg2rad($angle))];
                $next[] = [$j, $angle + 180];
                $angle += $step;
            }
        }
        $xs = array_column($places, 0);
        $ys = array_column($places, 1);
        $scale = min(
            1,
            (structure::WIDTH - 120) / max(1, max($xs) - min($xs)),
            (structure::HEIGHT - 120) / max(1, max($ys) - min($ys))
        );
        foreach ($places as $i => [$x, $y]) {
            $s->atoms[$i]['x'] = (int)round(structure::WIDTH / 2 + $scale * ($x - (max($xs) + min($xs)) / 2));
            $s->atoms[$i]['y'] = (int)round(structure::HEIGHT / 2 + $scale * ($y - (max($ys) + min($ys)) / 2));
        }
    }
}
