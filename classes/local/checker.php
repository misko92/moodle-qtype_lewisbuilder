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
 * Compares a drawn Lewis structure with the accepted ones, and says what is wrong with it.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checker {
    /** @var int Most ways to match the atoms that are tried. */
    const MAX_TRIES = 20000;

    /** @var string The formula students see. */
    public string $formula;

    /** @var structure[] Accepted structures. The first one is shown as the right answer. */
    public array $keys;

    /** @var int Ways to match the atoms that were tried. */
    protected int $tries = 0;

    /**
     * Constructor.
     *
     * @param string $formula "NH4^+"
     * @param string $structures SMILES, more than one can be accepted: "[N-]=[N+]=O or N#[N+][O-]"
     * @param bool $formal must the formal charges be shown?
     */
    public function __construct(
        string $formula,
        string $structures,
        /** @var bool must the formal charges be shown? */
        protected bool $formal = false
    ) {
        $this->formula = trim($formula);
        $this->keys = array_map(fn($t) => smiles::parse(trim($t)), preg_split('/\s+or\s+/', trim($structures)));
        [$counts, $charge] = self::read_formula($this->formula);
        foreach ($this->keys as $key) {
            if ($key->counts() !== $counts || $key->charge !== $charge) {
                throw new structure_exception('formula', $this->formula);
            }
        }
    }

    /**
     * Counts the atoms in a formula.
     *
     * @param string $formula "CH3OH" or "SO4^2-"
     * @return array [number of atoms by symbol, charge]
     */
    public static function read_formula(string $formula): array {
        if (!preg_match('/^((?:[A-Z][a-z]?\d*)+)(?:\^(\d*)([+-]))?$/', $formula, $m)) {
            throw new structure_exception('formula', $formula);
        }
        preg_match_all('/([A-Z][a-z]?)(\d*)/', $m[1], $parts, PREG_SET_ORDER);
        $counts = [];
        foreach ($parts as $p) {
            $counts[$p[1]] = ($counts[$p[1]] ?? 0) + ($p[2] === '' ? 1 : (int)$p[2]);
        }
        ksort($counts);
        $size = isset($m[3]) ? (int)($m[2] === '' ? 1 : $m[2]) : 0;
        return [$counts, ($m[3] ?? '') === '-' ? -$size : $size];
    }

    /**
     * Checks a drawing.
     *
     * The parts that count the same: the right atoms are bonded, the orders of the bonds, the lone pairs, the charge of an ion
     * and, if they must be shown, the formal charges. Without the right atoms in the right arrangement there is no credit.
     *
     * @param structure $drawn
     * @return array ['fraction' => 0..1, 'codes' => [['code' => ..., 'a' => [...]], ...]]
     */
    public function grade(structure $drawn): array {
        $best = null;
        foreach ($this->keys as $key) {
            $parts = $this->compare($drawn, $key);
            if ($parts && ($best === null || array_sum($parts) / count($parts) > array_sum($best) / count($best))) {
                $best = $parts;
            }
        }
        $fraction = $best ? array_sum($best) / count($best) : 0.0;
        return ['fraction' => round($fraction, 7), 'codes' => $fraction >= 1 ? [] : $this->diagnose($drawn, $best)];
    }

    /**
     * Which parts of a drawing are right?
     *
     * @param structure $drawn
     * @param structure $key
     * @return bool[] by name, empty if the arrangement of the atoms is wrong
     */
    protected function compare(structure $drawn, structure $key): array {
        if ($drawn->counts() !== $key->counts() || count($drawn->bonds) !== count($key->bonds)) {
            return [];
        }
        $best = [];
        $this->tries = 0;
        foreach ($this->matches($drawn, $key) as $map) {
            $parts = ['arrangement' => true, 'bonds' => true, 'pairs' => true];
            foreach ($key->bonds as [$i, $j, $order]) {
                $parts['bonds'] = $parts['bonds'] && $drawn->order($map[$i], $map[$j]) === $order;
            }
            $formal = true;
            foreach ($key->atoms as $i => $a) {
                $parts['pairs'] = $parts['pairs'] && $drawn->atoms[$map[$i]]['lp'] === $a['lp'];
                $formal = $formal && $drawn->atoms[$map[$i]]['fc'] === $a['fc'];
            }
            if ($key->charge !== 0 || $drawn->charge !== 0) {
                $parts['charge'] = $drawn->charge === $key->charge;
            }
            if ($this->formal) {
                $parts['formal'] = $formal;
            }
            if (!$best || array_sum($parts) > array_sum($best)) {
                $best = $parts;
            }
            if (!in_array(false, $parts, true)) {
                break;
            }
        }
        return $best;
    }

    /**
     * Every way to match the atoms of the key with drawn atoms of the same element, so that the same atoms are bonded.
     *
     * @param structure $drawn
     * @param structure $key
     * @param int[] $map index of the drawn atom by index in the key, so far
     * @return \Generator of complete maps
     */
    protected function matches(structure $drawn, structure $key, array $map = []): \Generator {
        $i = count($map);
        if ($i === count($key->atoms)) {
            yield $map;
            return;
        }
        $near = $key->neighbours($i);
        foreach ($drawn->atoms as $j => $a) {
            if (++$this->tries > self::MAX_TRIES) {
                return;
            }
            if ($a['el'] !== $key->atoms[$i]['el'] || in_array($j, $map, true)) {
                continue;
            }
            $drawnnear = $drawn->neighbours($j);
            if (count($drawnnear) !== count($near)) {
                continue;
            }
            foreach ($map as $k => $l) {
                if (isset($near[$k]) !== isset($drawnnear[$l])) {
                    continue 2;
                }
            }
            yield from $this->matches($drawn, $key, array_merge($map, [$j]));
        }
    }

    /**
     * The elements whose atoms all have a full octet (or two electrons, for H) in every accepted structure. Exceptions, like the
     * B of BF3 or the S of SF6, are not in the list, so nobody is told to give them an octet.
     *
     * @return int[] electrons by symbol
     */
    protected function full_shells(): array {
        $around = [];
        foreach ($this->keys as $key) {
            foreach ($key->atoms as $i => $a) {
                $around[$a['el']][] = $key->around($i);
            }
        }
        return array_filter(array_map(fn($n) => min($n) === max($n) ? $n[0] : 0, $around), fn($n) => $n === 2 || $n === 8);
    }

    /**
     * Why a drawing is wrong. The total of electrons and the octets come first, because students can check those themselves.
     *
     * @param structure $drawn
     * @param bool[]|null $parts see compare(), null if the arrangement is wrong
     * @return array codes
     */
    protected function diagnose(structure $drawn, ?array $parts): array {
        $key = $this->keys[0];
        $counts = $drawn->counts();
        $wanted = $key->counts();
        $codes = [];
        foreach ($counts + $wanted as $el => $n) {
            if (($counts[$el] ?? 0) !== ($wanted[$el] ?? 0)) {
                $codes[] = ['code' => 'atoms', 'a' => ['element' => $el, 'drawn' => $counts[$el] ?? 0,
                    'wanted' => $wanted[$el] ?? 0, 'formula' => $this->formula]];
            }
        }
        if ($codes) {
            return $codes;
        }
        if (!$drawn->is_connected()) {
            return [['code' => 'connected', 'a' => []]];
        }
        if ($drawn->electrons() !== $key->electrons()) {
            $codes[] = ['code' => 'electrons', 'a' => ['drawn' => $drawn->electrons(), 'wanted' => $key->electrons(),
                'formula' => $this->formula]];
        }
        $full = $this->full_shells();
        $seen = [];
        foreach ($drawn->atoms as $i => $a) {
            $n = $drawn->around($i);
            $wants = $full[$a['el']] ?? $n;
            if ($n !== $wants && !isset($seen["$a[el]$n"])) {
                $seen["$a[el]$n"] = true;
                $code = $a['el'] === 'H' ? 'hydrogen' : ($n < $wants ? 'octet' : 'toomany');
                $codes[] = ['code' => $code, 'a' => ['element' => $a['el'], 'drawn' => $n]];
            }
        }
        if ($parts === null) {
            $codes[] = ['code' => 'arrangement', 'a' => []];
            return $codes;
        }
        if (!$codes && (!$parts['bonds'] || !$parts['pairs'])) {
            $codes[] = ['code' => 'distribution', 'a' => []];
        }
        if (isset($parts['charge']) && !$parts['charge']) {
            $codes[] = ['code' => $key->charge === 0 ? 'neutral' : ($drawn->charge === 0 ? 'ion' : 'charge'),
                'a' => ['formula' => $this->formula]];
        }
        if (isset($parts['formal']) && !$parts['formal']) {
            $codes[] = ['code' => 'formal', 'a' => []];
        }
        return $codes;
    }
}
