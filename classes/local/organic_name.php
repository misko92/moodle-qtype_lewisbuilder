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
 * Reads the name of an organic compound, like "4-ethyl-2-methyl-2-hexene", and builds its carbon skeleton.
 * Hydrogen atoms are left out.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class organic_name {
    /** @var string[] Beginnings of the names of chains and rings, by number of carbon atoms. */
    const STEMS = [1 => 'meth', 'eth', 'prop', 'but', 'pent', 'hex', 'hept', 'oct', 'non', 'dec'];

    /** @var array Substituents: atoms as [element, index of the atom it is bonded to, order], the first one is on the chain. */
    const SUBSTITUENTS = [
        'fluoro' => [['F']], 'chloro' => [['Cl']], 'bromo' => [['Br']], 'iodo' => [['I']], 'hydroxy' => [['O']], 'amino' => [['N']],
        'isopropyl' => [['C'], ['C', 0], ['C', 0]], 'isobutyl' => [['C'], ['C', 0], ['C', 1], ['C', 1]],
        'secbutyl' => [['C'], ['C', 0], ['C', 0], ['C', 2]], 'tertbutyl' => [['C'], ['C', 0], ['C', 0], ['C', 0]],
        'methoxy' => [['O'], ['C', 0]], 'ethoxy' => [['O'], ['C', 0], ['C', 1]], 'propoxy' => [['O'], ['C', 0], ['C', 1], ['C', 2]],
        'isopropoxy' => [['O'], ['C', 0], ['C', 1], ['C', 1]],
    ];

    /** @var string[] Multipliers. */
    const MULTIPLIERS = ['' => 1, 'di' => 2, 'tri' => 3, 'tetra' => 4];

    /** @var structure the carbon skeleton */
    public structure $structure;

    /** @var int atoms of the main chain or ring; they come first in the structure */
    public int $length = 0;

    /** @var bool is the main part a ring? */
    public bool $ring = false;

    /** @var array[] [position, order] of the double and triple bonds */
    public array $multiple = [];

    /** @var string ending for the main functional group: ol, al, one, oic, oate, amine, or nothing */
    public string $suffix = '';

    /** @var int[] positions of the main functional group */
    public array $suffixat = [];

    /** @var array[] [position, name] of the substituents */
    public array $substituents = [];

    /** @var string[] alkyl groups that are written as separate words: of an ester, an ether or a simple amine */
    public array $groups = [];

    /**
     * Reads a name.
     *
     * @param string $name
     * @return self
     */
    public static function parse(string $name): self {
        $text = self::tidy($name);
        if (preg_match('/^(.+?) ?ether$/', $text, $m)) {
            return self::from_groups('ether', self::alkyls($m[1], $name, 2, 2));
        }
        if (preg_match('/^((?:(?:di|tri)?(?:' . self::alkyl_pattern() . ')[ -]?)+)amine$/', $text, $m)) {
            return self::from_groups('amine', self::alkyls($m[1], $name, 1, 3));
        }
        $out = new self();
        if (preg_match('/^(' . self::alkyl_pattern() . ') (.*oate)$/', $text, $m)) {
            $out->groups = [$m[1]];
            $text = $m[2];
        }
        $text = preg_replace('/(?<=oic) ?acid$/', '', $text, 1, $isacid);
        $number = '\d+(?:,\d+)*';
        $substituent = "(?:$number-)?(?:di|tri|tetra)?(?:" . self::alkyl_pattern() . '|'
            . implode('|', array_diff(array_keys(self::SUBSTITUENTS), ['isopropyl', 'isobutyl', 'secbutyl', 'tertbutyl'])) . ')';
        $pattern = "/^(?<subs>(?:$substituent-?)*)(?:(?<at>$number)-)?(?<ring>cyclo)?(?<stem>" . implode('|', self::STEMS) . ')'
            . "(?:an|a?-?(?:(?<manyat>$number)-)?(?<many>di|tri)?(?<kind>en|yn))(?<e>e)?"
            . "(?:-?(?:(?<endat>$number)-)?(?<times>di)?(?<end>ol|al|one|oic|oate|amine))?$/";
        $text = str_replace(' ', '', $text);
        if (!preg_match($pattern, $text, $m, PREG_UNMATCHED_AS_NULL)) {
            throw new structure_exception('name', $name);
        }
        $end = $m['end'] ?? '';
        if (($end === 'oic') !== (bool)$isacid || ($end === 'oate') !== (bool)$out->groups || ($end === '' && $m['e'] === null)) {
            throw new structure_exception('name', $name);
        }
        $out->length = array_search($m['stem'], self::STEMS, true);
        $out->ring = $m['ring'] !== null;
        $out->suffix = $end;
        $read = fn($t) => $t === null ? null : array_map('intval', explode(',', $t));
        $before = $read($m['at']);
        $slots = [];
        if ($m['kind'] !== null) {
            $at = $read($m['manyat']) ?? $before;
            $before = $m['manyat'] === null ? null : $before;
            $count = self::MULTIPLIERS[$m['many'] ?? ''];
            foreach (self::spread($at, $count, $name) as $p) {
                $slots[] = ['multiple', $p, $m['kind'] === 'en' ? 2 : 3];
            }
        }
        if ($end !== '') {
            $at = $read($m['endat']) ?? $before;
            $before = $m['endat'] === null ? null : $before;
            foreach (self::spread($at, self::MULTIPLIERS[$m['times'] ?? ''], $name) as $p) {
                $slots[] = ['suffix', $p, $end];
            }
        }
        if ($before !== null) {
            throw new structure_exception('name', $name);
        }
        $flags = PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL;
        preg_match_all("/(?:($number)-)?(di|tri|tetra)?(" . self::alkyl_pattern() . '|'
            . implode('|', array_keys(self::SUBSTITUENTS)) . ')-?/', $m['subs'] ?? '', $subs, $flags);
        foreach ($subs as $s) {
            foreach (self::spread($read($s[1]), self::MULTIPLIERS[$s[2] ?? ''], $name) as $p) {
                $slots[] = ['substituent', $p, $s[3]];
            }
        }
        return $out->place_all($slots, $name);
    }

    /**
     * The same spelling for the same name.
     *
     * @param string $name
     * @return string
     */
    protected static function tidy(string $name): string {
        $text = strtolower(trim(preg_replace('/[‐‑–—−]/u', '-', $name)));
        $text = preg_replace('/\s+/', ' ', rtrim($text, '.'));
        $text = preg_replace('/ ?([-,]) ?/', '$1', $text);
        $text = preg_replace('/\(?1-methylethyl\)?/', 'isopropyl', $text);
        $text = preg_replace(
            ['/\b(?:tert|t)-?(?=but)/', '/\b(?:sec|s)-(?=but)/', '/\biso-/', '/^n-/', '/^(?:cis|trans)-/'],
            ['tert', 'sec', 'iso', '', ''],
            $text
        );
        return $text;
    }

    /**
     * Names of the alkyl groups, as a regular expression.
     *
     * @return string
     */
    protected static function alkyl_pattern(): string {
        return 'isopropyl|isobutyl|secbutyl|tertbutyl|(?:cyclo)?(?:' . implode('|', self::STEMS) . ')yl';
    }

    /**
     * Reads alkyl groups written one after the other.
     *
     * @param string $text
     * @param string $name the whole name, for the message
     * @param int $min
     * @param int $max
     * @return string[] sorted
     */
    protected static function alkyls(string $text, string $name, int $min, int $max): array {
        $one = '(di|tri)?(' . self::alkyl_pattern() . ')[ -]?';
        if (!preg_match("/^(?:$one)+$/", $text)) {
            throw new structure_exception('name', $name);
        }
        preg_match_all("/$one/", $text, $all, PREG_SET_ORDER);
        $out = [];
        foreach ($all as $m) {
            $out = array_merge($out, array_fill(0, self::MULTIPLIERS[$m[1]], $m[2]));
        }
        sort($out);
        if (count($out) < $min || count($out) > $max) {
            throw new structure_exception('name', $name);
        }
        return $out;
    }

    /**
     * One position for each group. Positions that were not written are null.
     *
     * @param int[]|null $at
     * @param int $count
     * @param string $name
     * @return array
     */
    protected static function spread(?array $at, int $count, string $name): array {
        if ($at === null) {
            return array_fill(0, $count, null);
        }
        if (count($at) !== $count) {
            throw new structure_exception('multiplier', $name);
        }
        return $at;
    }

    /**
     * Makes an ether or a simple amine.
     *
     * @param string $suffix
     * @param string[] $groups
     * @return self
     */
    protected static function from_groups(string $suffix, array $groups): self {
        $out = new self();
        $out->suffix = $suffix;
        $out->groups = $groups;
        $out->structure = new structure();
        $out->structure->atoms[] = self::atom($suffix === 'ether' ? 'O' : 'N');
        foreach ($groups as $g) {
            self::attach($out->structure, 0, $g);
        }
        return $out;
    }

    /**
     * Puts the groups on the chain. Where a position was not written, it is found if only one compound is possible.
     *
     * @param array[] $slots [kind, position or null, what]
     * @param string $name
     * @return self
     */
    protected function place_all(array $slots, string $name): self {
        $open = null;
        foreach ($slots as $i => [$kind, $p, $what]) {
            if ($p !== null) {
                continue;
            }
            $isend = $kind === 'suffix' && in_array($what, ['al', 'oic', 'oate'], true);
            // The multiple bond of ethene and ethyne has only one place, also in chloroethene.
            $isethene = $this->length === 2 && !in_array($kind, ['substituent', 'suffix'], true);
            if ($isend || $isethene || $this->length === 1 || $kind !== 'substituent' && $this->ring && !$i) {
                $slots[$i][1] = 1;
            } else if ($open !== null) {
                throw new structure_exception('position', $name);
            } else {
                $open = $i;
            }
        }
        if ($open === null) {
            return $this->build($slots, $name);
        }
        [$kind, , $what] = $slots[$open];
        // An alkyl group at the end of a chain would only make the chain longer, and a ketone is never at the end.
        $inside = !$this->ring && ($what === 'one' || $kind === 'substituent' && str_ends_with($what, 'yl'));
        $found = null;
        for ($p = $inside ? 2 : 1; $p <= $this->length - ($inside ? 1 : 0); $p++) {
            $slots[$open][1] = $p;
            try {
                $try = (clone $this)->build($slots, $name);
            } catch (structure_exception $e) {
                continue;
            }
            if ($found && !skeleton::same($found->structure, $try->structure)) {
                throw new structure_exception('position', $name);
            }
            $found = $found ?? $try;
        }
        return $found ?? throw new structure_exception('impossible', $name);
    }

    /**
     * Builds the skeleton, with all positions known.
     *
     * @param array[] $slots
     * @param string $name
     * @return self
     */
    protected function build(array $slots, string $name): self {
        $s = $this->structure = new structure();
        for ($i = 0; $i < $this->length; $i++) {
            $s->atoms[] = self::atom('C');
            if ($i) {
                $s->bonds[] = [$i - 1, $i, 1];
            }
        }
        if ($this->ring) {
            if ($this->length < 3) {
                throw new structure_exception('impossible', $name);
            }
            $s->bonds[] = [0, $this->length - 1, 1];
        }
        foreach ($slots as [$kind, $p, $what]) {
            if ($p < 1 || $p > $this->length) {
                throw new structure_exception('impossible', $name);
            }
            if ($kind === 'multiple') {
                $next = $p === $this->length ? ($this->ring ? 1 : 0) : $p + 1;
                foreach ($s->bonds as $k => $b) {
                    if ($next && $b[0] === min($p, $next) - 1 && $b[1] === max($p, $next) - 1 && $b[2] === 1) {
                        $s->bonds[$k][2] = $what;
                        $this->multiple[] = [$p, $what];
                        continue 2;
                    }
                }
                throw new structure_exception('impossible', $name);
            } else if ($kind === 'suffix') {
                $isend = in_array($what, ['al', 'oic', 'oate'], true);
                if ($isend && ($p !== 1 || $this->ring) || $what === 'one' && !$this->ring && ($p === 1 || $p === $this->length)) {
                    throw new structure_exception('impossible', $name);
                }
                $this->suffixat[] = $p;
                $s->atoms[] = self::atom($what === 'amine' ? 'N' : 'O');
                $s->bonds[] = [$p - 1, count($s->atoms) - 1, $what === 'ol' || $what === 'amine' ? 1 : 2];
                if ($what === 'oic' || $what === 'oate') {
                    $s->atoms[] = self::atom('O');
                    $s->bonds[] = [$p - 1, count($s->atoms) - 1, 1];
                    if ($what === 'oate') {
                        self::attach($s, count($s->atoms) - 1, $this->groups[0]);
                    }
                }
            } else {
                $this->substituents[] = [$p, $what];
                self::attach($s, $p - 1, $what);
            }
        }
        if (count($s->atoms) > structure::MAX_ATOMS || skeleton::overbonded($s)) {
            throw new structure_exception('impossible', $name);
        }
        sort($this->multiple);
        sort($this->suffixat);
        sort($this->substituents);
        return $this;
    }

    /**
     * A new atom.
     *
     * @param string $element
     * @return array
     */
    protected static function atom(string $element): array {
        return ['el' => $element, 'x' => 0, 'y' => 0, 'lp' => 0, 'fc' => 0];
    }

    /**
     * The atoms of a substituent.
     *
     * @param string $name
     * @return array see SUBSTITUENTS, and true if the last atom closes a ring with the first
     */
    public static function substituent_atoms(string $name): array {
        if (isset(self::SUBSTITUENTS[$name])) {
            return [self::SUBSTITUENTS[$name], false];
        }
        $ring = str_starts_with($name, 'cyclo');
        $n = array_search(substr($name, $ring ? 5 : 0, -2), self::STEMS, true);
        $atoms = [['C']];
        for ($i = 1; $i < $n; $i++) {
            $atoms[] = ['C', $i - 1];
        }
        return [$atoms, $ring];
    }

    /**
     * Adds a substituent to a structure.
     *
     * @param structure $s
     * @param int $to index of the atom it goes on
     * @param string $name
     */
    protected static function attach(structure $s, int $to, string $name): void {
        $first = count($s->atoms);
        [$atoms, $ring] = self::substituent_atoms($name);
        if ($ring && count($atoms) < 3) {
            throw new structure_exception('impossible', $name);
        }
        foreach ($atoms as $i => $a) {
            $s->atoms[] = self::atom($a[0]);
            $s->bonds[] = [$i ? $first + $a[1] : $to, $first + $i, 1];
        }
        if ($ring) {
            $s->bonds[] = [$first, count($s->atoms) - 1, 1];
        }
    }

    /**
     * Everything that makes up the name, to compare two names however they were written.
     *
     * @return array
     */
    public function parts(): array {
        return [$this->length, $this->ring, $this->multiple, $this->suffix, $this->suffixat, $this->substituents, $this->groups];
    }

    /**
     * Writes the name the way it is taught in school: 4-ethyl-2-methyl-2-hexene, 2-butanol, 3-buten-2-ol.
     *
     * @return string
     */
    public function write(): string {
        $show = fn($g) => str_replace(['secbutyl', 'tertbutyl'], ['sec-butyl', 'tert-butyl'], $g);
        $prefix = [1 => '', 'di', 'tri', 'tetra'];
        if (!$this->length) {
            $words = [];
            foreach (array_count_values($this->groups) as $g => $n) {
                $words[] = $prefix[$n] . $show($g);
            }
            return implode($this->suffix === 'ether' ? ' ' : '', $words) . ($this->suffix === 'ether' ? ' ether' : 'amine');
        }
        $at = [];
        foreach ($this->substituents as [$p, $g]) {
            $at[$g][] = $p;
        }
        uksort($at, fn($a, $b) => self::sort_name($a) <=> self::sort_name($b));
        $all = count($this->substituents) + count($this->multiple) + count($this->suffixat);
        $single = $all === 1 && ($this->ring || $this->length <= 2);
        $out = [];
        foreach ($at as $g => $p) {
            $out[] = ($single || $this->length === 1 ? '' : implode(',', $p) . '-') . $prefix[count($p)] . $show($g);
        }
        $main = ($this->ring ? 'cyclo' : '') . self::STEMS[$this->length];
        $bonds = array_column($this->multiple, 0);
        $main .= !$bonds ? 'an' : (count($bonds) > 1 ? 'a' . $prefix[count($bonds)] : '')
            . ($this->multiple[0][1] === 2 ? 'en' : 'yn');
        $bondsat = !$bonds || $bonds === [1] && ($this->ring || $this->length <= 3) ? '' : implode(',', $bonds) . '-';
        $hides = in_array($this->suffix, ['al', 'oic', 'oate', ''], true)
            || $this->suffix === 'one' && !$this->ring && $this->length <= 4
            || $this->suffixat === [1] && ($this->length <= 2 || $this->ring);
        $endat = $hides ? '' : implode(',', $this->suffixat) . '-';
        $many = count($this->suffixat) > 1;
        $end = $this->suffix === '' ? 'e' : ($many ? 'e' . $prefix[count($this->suffixat)] : '') . $this->suffix;
        if ($bonds && $endat !== '') {
            $main = "$bondsat$main-$endat" . ltrim($end, 'e');
        } else {
            $main = $bondsat . $endat . $main . $end;
        }
        $out = implode('-', $out);
        $name = $out . ($out !== '' && preg_match('/^\d/', $main) ? '-' : '') . $main;
        return ($this->groups ? $show($this->groups[0]) . ' ' : '') . $name . ($this->suffix === 'oic' ? ' acid' : '');
    }

    /**
     * What a substituent is sorted by: "sec" and "tert" do not count, "iso" and "cyclo" do.
     *
     * @param string $name
     * @return string
     */
    public static function sort_name(string $name): string {
        return preg_replace('/^(sec|tert)/', '', $name);
    }
}
