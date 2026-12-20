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
 * Works with carbon skeletons: compares them, finds their names and gives their atoms a place.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class skeleton {
    /** @var int[] Bonds each element makes. The hydrogen atoms that are not shown fill them up. */
    const BONDS = ['C' => 4, 'N' => 3, 'O' => 2, 'F' => 1, 'Cl' => 1, 'Br' => 1, 'I' => 1];

    /** @var string[] Elements that can be in a skeleton. */
    const ELEMENTS = ['C', 'O', 'N', 'F', 'Cl', 'Br', 'I'];

    /** @var int Length of a bond in the drawing. */
    const LENGTH = 78;

    /** @var int Width of the drawing area. */
    const WIDTH = 800;

    /** @var int Height of the drawing area. */
    const HEIGHT = 420;

    /**
     * An element that makes too many bonds.
     *
     * @param structure $s
     * @return string|null
     */
    public static function overbonded(structure $s): ?string {
        foreach ($s->atoms as $i => $a) {
            if (array_sum($s->neighbours($i)) > (self::BONDS[$a['el']] ?? 0)) {
                return $a['el'];
            }
        }
        return null;
    }

    /**
     * Do two skeletons have the same atoms, bonded in the same way?
     *
     * @param structure $one
     * @param structure $two
     * @param bool $orders do the orders of the bonds count?
     * @return bool
     */
    public static function same(structure $one, structure $two, bool $orders = true): bool {
        if ($one->counts() !== $two->counts() || count($one->bonds) !== count($two->bonds) || !$one->is_connected()) {
            return false;
        }
        // Each atom comes after one it is bonded to, so wrong choices are found early.
        $order = [0];
        for ($i = 0; $i < count($order); $i++) {
            foreach (array_keys($one->neighbours($order[$i])) as $j) {
                if (!in_array($j, $order, true)) {
                    $order[] = $j;
                }
            }
        }
        $near = [array_map(fn($i) => $one->neighbours($i), array_keys($one->atoms)),
            array_map(fn($i) => $two->neighbours($i), array_keys($two->atoms))];
        $tries = 0;
        return self::match($one, $two, $order, $near, [], $orders, $tries);
    }

    /**
     * Matches the remaining atoms.
     *
     * @param structure $one
     * @param structure $two
     * @param int[] $order in which the atoms of $one are matched
     * @param array $near neighbours of the atoms of both
     * @param int[] $map index in $two by index in $one, so far
     * @param bool $orders
     * @param int $tries
     * @return bool
     */
    protected static function match(
        structure $one,
        structure $two,
        array $order,
        array $near,
        array $map,
        bool $orders,
        int &$tries
    ): bool {
        if (count($map) === count($order)) {
            return true;
        }
        $i = $order[count($map)];
        foreach ($two->atoms as $j => $a) {
            if (++$tries > 50000) {
                return false;
            }
            if ($a['el'] !== $one->atoms[$i]['el'] || in_array($j, $map, true) || count($near[0][$i]) !== count($near[1][$j])) {
                continue;
            }
            foreach ($map as $k => $l) {
                $bond = [$near[0][$i][$k] ?? 0, $near[1][$j][$l] ?? 0];
                if ($orders ? $bond[0] !== $bond[1] : !$bond[0] !== !$bond[1]) {
                    continue 2;
                }
            }
            if (self::match($one, $two, $order, $near, $map + [$i => $j], $orders, $tries)) {
                return true;
            }
        }
        return false;
    }

    /**
     * All the good names of a skeleton. Simple ethers and amines have two: dimethyl ether and methoxymethane.
     *
     * @param structure $s
     * @return organic_name[]
     */
    public static function names(structure $s): array {
        $name = self::name($s);
        $out = $name ? [$name] : [];
        $others = array_filter($s->atoms, fn($a) => $a['el'] !== 'C');
        if (!$s->is_connected() || self::overbonded($s)) {
            return [];
        }
        if (count($others) === 1 && in_array(current($others)['el'], ['O', 'N'], true)) {
            $i = key($others);
            $near = $s->neighbours($i);
            if (array_sum($near) === count($near) && (count($near) > 1 || current($others)['el'] === 'N')) {
                $out[] = self::name_groups($s, $i, current($others)['el'] === 'O' ? 'ether' : 'amine');
            }
        }
        return array_values(array_filter($out));
    }

    /**
     * Finds the IUPAC name of a skeleton.
     *
     * Chains and single rings with one kind of main functional group. The main chain has the functional group, then the most
     * double and triple bonds, then the most atoms, then the most substituents, and the lowest numbers.
     *
     * @param structure $s
     * @return organic_name|null null if it is not one of the compounds that can be named
     */
    public static function name(structure $s): ?organic_name {
        if (!$s->atoms || !$s->is_connected() || self::overbonded($s) || count($s->bonds) > count($s->atoms)) {
            return null;
        }
        $element = array_column($s->atoms, 'el');
        $near = array_map(fn($i) => $s->neighbours($i), array_keys($s->atoms));
        $carbons = fn($i) => count(array_filter(array_keys($near[$i]), fn($j) => $element[$j] === 'C'));
        // Functional groups: the atom they are on by the kind of group.
        $groups = ['oate' => [], 'oic' => [], 'al' => [], 'one' => [], 'ol' => [], 'amine' => []];
        $used = [];
        foreach ($element as $i => $el) {
            if ($el === 'C' || !in_array($el, ['O', 'N'], true)) {
                continue;
            }
            $c = array_key_first($near[$i]);
            if ($c === null || $element[$c] !== 'C') {
                return null;
            }
            if ($el === 'N') {
                if (count($near[$i]) > 1) {
                    return self::name_groups($s, $i, 'amine');
                }
                if ($near[$i][$c] !== 1) {
                    return null;
                }
                $groups['amine'][$i] = $c;
            } else if (count($near[$i]) === 1 && $near[$i][$c] === 1) {
                $groups['ol'][$i] = $c;
            } else if (count($near[$i]) === 1) {
                $single = array_filter(array_keys($near[$c]), fn($j) => $element[$j] === 'O' && $near[$c][$j] === 1);
                if ($single) {
                    $o = reset($single);
                    $groups[count($near[$o]) > 1 ? 'oate' : 'oic'][$i] = $c;
                    $used[$o] = true;
                } else {
                    $groups[$carbons($c) > 1 ? 'one' : 'al'][$i] = $c;
                }
            } else if (count(array_filter($near[$i], fn($b) => $b > 1))) {
                return null;
            }
        }
        $groups['ol'] = array_diff_key($groups['ol'], $used);
        $suffix = key(array_filter($groups)) ?? '';
        $other = array_keys(array_filter($groups));
        array_shift($other);
        if (array_diff($other, ['ol', 'amine'])) {
            return null;
        }
        $main = $suffix === '' ? [] : $groups[$suffix];
        if ($suffix === 'oate' && count($main) > 1) {
            return null;
        }
        $best = null;
        foreach (self::chains($s, $near, $element) as [$path, $ring]) {
            $candidate = self::candidate($s, $near, $element, $path, $ring, $suffix, $main);
            if ($candidate && ($best === null || $candidate[0] < $best[0])) {
                $best = $candidate;
            }
        }
        if (!$best) {
            return null;
        }
        try {
            $name = organic_name::parse($best[1]->write());
        } catch (structure_exception $e) {
            return null;
        }
        return self::same($name->structure, $s) ? $name : null;
    }

    /**
     * Names an ether or an amine by its alkyl groups.
     *
     * @param structure $s
     * @param int $centre the O or N
     * @param string $suffix
     * @return organic_name|null
     */
    protected static function name_groups(structure $s, int $centre, string $suffix): ?organic_name {
        $names = [];
        foreach (array_keys($s->neighbours($centre)) as $i) {
            $names[] = self::substituent($s, $i, $centre);
        }
        if (array_filter($names, fn($n) => $n === null || !str_ends_with($n, 'yl'))) {
            return null;
        }
        $out = new organic_name();
        sort($names);
        $out->groups = $names;
        $out->suffix = $suffix;
        $out->structure = $s;
        return $out;
    }

    /**
     * All the chains of carbon atoms, or the ring in both directions from every atom.
     *
     * @param structure $s
     * @param array $near
     * @param string[] $element
     * @return \Generator of [indexes, is it a ring?]
     */
    protected static function chains(structure $s, array $near, array $element): \Generator {
        $hasring = count($s->bonds) === count($s->atoms);
        $walk = function (array $path) use (&$walk, $near, $element, $hasring) {
            $last = end($path);
            if (!$hasring) {
                yield [$path, false];
            } else if (count($path) > 2 && isset($near[$last][$path[0]])) {
                yield [$path, true];
            }
            foreach (array_keys($near[$last]) as $j) {
                if ($element[$j] === 'C' && !in_array($j, $path, true)) {
                    yield from $walk([...$path, $j]);
                }
            }
        };
        foreach ($element as $i => $el) {
            if ($el === 'C') {
                yield from $walk([$i]);
            }
        }
    }

    /**
     * The name that goes with a chain, and how good it is.
     *
     * @param structure $s
     * @param array $near
     * @param string[] $element
     * @param int[] $path
     * @param bool $ring
     * @param string $suffix
     * @param int[] $main carbon atoms with the main functional group, by the index of its O or N
     * @return array|null [what to compare, the smallest is the best; organic_name]
     */
    protected static function candidate(
        structure $s,
        array $near,
        array $element,
        array $path,
        bool $ring,
        string $suffix,
        array $main
    ): ?array {
        if (count($path) > 10) {
            return null;
        }
        $at = array_flip($path);
        $out = new organic_name();
        $out->length = count($path);
        $out->ring = $ring;
        $out->suffix = $suffix;
        $skip = [];
        foreach ($main as $o => $c) {
            if (!isset($at[$c])) {
                return null;
            }
            $out->suffixat[] = $at[$c] + 1;
            $skip[$o] = true;
        }
        if (in_array($suffix, ['al', 'oic', 'oate'], true)) {
            if ($ring || $out->suffixat !== [1]) {
                return null;
            }
            foreach ($near[$path[0]] as $j => $order) {
                if ($suffix !== 'al' && $element[$j] === 'O' && $order === 1) {
                    $skip[$j] = true;
                    if ($suffix === 'oate') {
                        $other = array_values(array_diff(array_keys($near[$j]), [$path[0]]));
                        $group = self::substituent($s, $other[0], $j);
                        if ($group === null || !str_ends_with($group, 'yl')) {
                            return null;
                        }
                        $out->groups = [$group];
                    }
                }
            }
        }
        foreach ($path as $k => $i) {
            foreach ($near[$i] as $j => $order) {
                if (isset($at[$j])) {
                    $isnext = $at[$j] === $k + 1 || $ring && $k === count($path) - 1 && $at[$j] === 0;
                    if ($order > 1 && $isnext) {
                        $out->multiple[] = [$k + 1, $order];
                    }
                } else if (!isset($skip[$j])) {
                    $group = $order === 1 ? self::substituent($s, $j, $i) : null;
                    if ($group === null) {
                        return null;
                    }
                    $out->substituents[] = [$k + 1, $group];
                }
            }
        }
        if (count(array_unique(array_column($out->multiple, 1))) > 1) {
            return null;
        }
        sort($out->suffixat);
        sort($out->multiple);
        sort($out->substituents);
        $places = array_column($out->substituents, 0);
        $byname = $out->substituents;
        usort($byname, fn($a, $b) => [organic_name::sort_name($a[1]), $a[0]] <=> [organic_name::sort_name($b[1]), $b[0]]);
        $score = [-count($out->multiple), -$out->length, -count($places), $out->suffixat, $out->multiple, $places,
            array_column($byname, 0)];
        return [$score, $out];
    }

    /**
     * The name of a substituent.
     *
     * @param structure $s
     * @param int $i its first atom
     * @param int $from the atom it is on
     * @return string|null
     */
    protected static function substituent(structure $s, int $i, int $from): ?string {
        static $known = null;
        if ($known === null) {
            $known = [];
            $names = array_keys(organic_name::SUBSTITUENTS);
            foreach (organic_name::STEMS as $n => $stem) {
                $names[] = $stem . 'yl';
                if ($n > 2) {
                    $names[] = 'cyclo' . $stem . 'yl';
                }
            }
            foreach ($names as $name) {
                [$atoms, $ring] = organic_name::substituent_atoms($name);
                $t = new structure();
                $t->atoms[] = ['el' => '*', 'x' => 0, 'y' => 0, 'lp' => 0, 'fc' => 0];
                foreach ($atoms as $k => $a) {
                    $t->atoms[] = ['el' => $a[0], 'x' => 0, 'y' => 0, 'lp' => 0, 'fc' => 0];
                    $t->bonds[] = [$k ? $a[1] + 1 : 0, $k + 1, 1];
                }
                if ($ring) {
                    $t->bonds[] = [1, count($atoms), 1];
                }
                $known[self::code($t, 1, [0])] = $name;
            }
        }
        return $known[self::code($s, $i, [$from])] ?? null;
    }

    /**
     * A text that is the same for the same branch. A ring is followed both ways round.
     *
     * @param structure $s
     * @param int $i
     * @param int[] $path the atoms that led here
     * @return string
     */
    protected static function code(structure $s, int $i, array $path): string {
        $parts = [];
        foreach ($s->neighbours($i) as $j => $order) {
            if ($j === end($path)) {
                continue;
            }
            $back = array_search($j, $path, true);
            $parts[] = $order . ($back === false ? self::code($s, $j, [...$path, $i]) : '@' . (count($path) - $back));
        }
        sort($parts);
        return $s->atoms[$i]['el'] . '(' . implode('', $parts) . ')';
    }

    /**
     * Gives each atom of a compound that was read from its name a place: a zigzag chain or a ring, with the substituents outside.
     *
     * @param organic_name $name
     * @param bool $mirror from right to left?
     * @return structure
     */
    public static function place(organic_name $name, bool $mirror = false): structure {
        if (!$name->length && count($name->structure->bonds) >= count($name->structure->atoms)) {
            // With a ring, like cyclohexylamine: start from the ring.
            $name = self::name($name->structure) ?? $name;
        }
        $s = clone $name->structure;
        // The main chain; for an ether or a simple amine the longest way through the molecule.
        $path = $name->length ? range(0, $name->length - 1) : self::longest($s, [self::longest($s, [0])[0]]);
        foreach ($name->suffix === 'oate' ? $s->neighbours(0) : [] as $o => $order) {
            if ($s->atoms[$o]['el'] === 'O' && $order === 1) {
                // An ester: one zigzag with the group on the oxygen atom.
                $path = [...array_diff(self::longest($s, [0, $o]), [0]), ...$path];
            }
        }
        $n = count($path);
        $places = [];
        $out = [];
        $way = -30;
        $at = [0, 0];
        foreach ($path as $k => $i) {
            if ($name->ring) {
                $radius = self::LENGTH / 2 / sin(M_PI / $n);
                $angle = 2 * M_PI * $k / $n - M_PI / 2;
                $places[$i] = [$radius * cos($angle), $radius * sin($angle)];
                $out[$i] = [rad2deg($angle)];
            } else {
                $places[$i] = $at;
                // A zigzag, but straight on at a triple bond.
                $before = $way;
                $way = $k && !in_array(3, $s->neighbours($i), true) ? -$way : $way;
                $at = [$at[0] + self::LENGTH * cos(deg2rad($way)), $at[1] + self::LENGTH * sin(deg2rad($way))];
                // Away from the chain; from the ends first on with the zigzag.
                $out[$i] = [$way < 0 ? 90 : -90];
                if ($n === 1) {
                    $out[$i] = [0, 180, 90, -90];
                } else if ($k === 0) {
                    $out[$i] = [180 - $way, 90];
                } else if ($k === $n - 1) {
                    $out[$i] = [-$before, $before > 0 ? 90 : -90];
                }
            }
        }
        $next = $path;
        while ($next) {
            $i = array_shift($next);
            $new = array_values(array_diff(array_keys($s->neighbours($i)), array_keys($places)));
            $angles = $out[$i];
            if (count($angles) === 1 && count($new) > 1) {
                $spread = in_array($i, $path, true) ? 32 : (count($new) > 2 ? 90 : 60);
                $angles = count($new) === 2 ? [$angles[0] - $spread, $angles[0] + $spread]
                    : [$angles[0] - $spread, $angles[0], $angles[0] + $spread];
            } else if (count($angles) === 2 && count($new) === 3) {
                // Three on the end of a chain, like CF3.
                $angles[] = -$angles[1];
            }
            foreach ($new as $k => $j) {
                $angle = deg2rad($angles[$k]);
                $places[$j] = [$places[$i][0] + self::LENGTH * cos($angle), $places[$i][1] + self::LENGTH * sin($angle)];
                // A side chain goes on as a zigzag: back towards the direction that points away from the main chain.
                $base = $out[$i][0];
                $straight = count($s->neighbours($j)) > 2;
                $isbranch = in_array($i, $path, true) && (count($new) === 1 || count($out[$i]) > 1);
                $turn = $isbranch ? ($straight ? 0 : 60) : $base - $angles[$k];
                $out[$j] = [$angles[$k] + ($turn ?: ($straight ? 0 : 60))];
                $next[] = $j;
            }
        }
        $xs = array_column($places, 0);
        $ys = array_column($places, 1);
        $scale = min(1, (self::WIDTH - 120) / max(1, max($xs) - min($xs)), (self::HEIGHT - 90) / max(1, max($ys) - min($ys)));
        foreach ($places as $i => [$x, $y]) {
            $x = $scale * ($x - (max($xs) + min($xs)) / 2) * ($mirror ? -1 : 1);
            $s->atoms[$i]['x'] = (int)round(self::WIDTH / 2 + $x);
            $s->atoms[$i]['y'] = (int)round(self::HEIGHT / 2 + $scale * ($y - (max($ys) + min($ys)) / 2));
        }
        return $s;
    }

    /**
     * The longest way on from the end of a path.
     *
     * @param structure $s
     * @param int[] $path
     * @return int[] the far end first, then back to the start of the path
     */
    protected static function longest(structure $s, array $path): array {
        $best = array_reverse($path);
        foreach (array_keys($s->neighbours(end($path))) as $j) {
            if (!in_array($j, $path, true)) {
                $way = self::longest($s, [...$path, $j]);
                $best = count($way) > count($best) ? $way : $best;
            }
        }
        return $best;
    }
}
