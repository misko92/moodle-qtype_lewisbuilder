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
 * Checks the skeleton a student built from a name, or the name a student typed for a skeleton. The answer is right or wrong.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class organic_checker {
    /** @var string The name, as the teacher wrote it. */
    public string $formula;

    /** @var structure[] The structure, with a place for each atom. */
    public array $keys;

    /** @var organic_name The name, read. */
    protected organic_name $name;

    /** @var organic_name[] Every name that is right. */
    protected array $names;

    /** @var string[] The accepted names, to compare as text. */
    protected array $common;

    /**
     * Constructor.
     *
     * @param string $names "2-methylbutane", more than one name can be accepted: "propanone or acetone"
     */
    public function __construct(string $names) {
        $all = preg_split('/\s+or\s+/', trim($names));
        $this->formula = $all[0];
        $this->name = organic_name::parse($all[0]);
        $this->names = skeleton::names($this->name->structure);
        // About half of the structures are drawn from right to left, so the numbers do not always start on the left.
        $this->keys = [skeleton::place($this->name, crc32($all[0]) % 2 === 1)];
        $this->common = array_map(self::plain(...), $all);
    }

    /**
     * A name without capitals and spaces.
     *
     * @param string $name
     * @return string
     */
    protected static function plain(string $name): string {
        return strtolower(preg_replace(['/[‐‑–—−]/u', '/\s+/'], ['-', ''], $name));
    }

    /**
     * The IUPAC name, if the name in the key is not it.
     *
     * @return string|null
     */
    public function better_name(): ?string {
        foreach ($this->names as $n) {
            if ($n->parts() == $this->name->parts()) {
                return null;
            }
        }
        return $this->names ? $this->names[0]->write() : null;
    }

    /**
     * Elements for the buttons. C and O are always there, so the buttons do not say whether there is a functional group.
     *
     * @return string[]
     */
    public function elements(): array {
        return array_values(array_intersect(skeleton::ELEMENTS, ['C', 'O', ...array_keys($this->keys[0]->counts())]));
    }

    /**
     * Checks a skeleton that was built.
     *
     * @param structure $drawn
     * @return array ['fraction' => 0 or 1, 'codes' => [['code' => ..., 'a' => [...]], ...]]
     */
    public function grade(structure $drawn): array {
        $key = $this->keys[0];
        $codes = [];
        $too = skeleton::overbonded($drawn);
        $carbons = fn($s) => $s->counts()['C'] ?? 0;
        if (!$drawn->is_connected()) {
            $codes[] = ['code' => 'connected', 'a' => []];
        } else if ($too !== null) {
            $codes[] = ['code' => 'overbonded', 'a' => ['element' => $too, 'bonds' => skeleton::BONDS[$too] ?? 0]];
        } else if (skeleton::same($drawn, $key)) {
            return ['fraction' => 1.0, 'codes' => []];
        } else if ($carbons($drawn) !== $carbons($key)) {
            $codes[] = ['code' => 'carbons', 'a' => ['drawn' => $carbons($drawn)]];
        } else if ($drawn->counts() !== $key->counts()) {
            $codes[] = ['code' => 'group', 'a' => []];
        } else {
            $codes[] = ['code' => skeleton::same($drawn, $key, false) ? 'orders' : 'isomer', 'a' => []];
        }
        // The last name is the school name of ethers and amines: ethyl methyl ether.
        $names = skeleton::names($drawn);
        $built = end($names);
        if ($built) {
            $codes[] = ['code' => 'built', 'a' => ['name' => $built->write()]];
        }
        return ['fraction' => 0.0, 'codes' => $codes];
    }

    /**
     * Checks a name that was typed.
     *
     * @param string $typed
     * @return array like grade(), and 'structure' => the molecule that the name belongs to, if it is another one
     */
    public function grade_name(string $typed): array {
        $wrong = fn(string $code, ?structure $s = null) => ['fraction' => 0.0,
            'codes' => [['code' => "name_$code", 'a' => ['typed' => $typed]]], 'structure' => $s];
        if (in_array(self::plain($typed), $this->common, true)) {
            return ['fraction' => 1.0, 'codes' => [], 'structure' => null];
        }
        try {
            $name = organic_name::parse(substr($typed, 0, 200));
        } catch (structure_exception $e) {
            return $wrong($e->errorcode);
        }
        foreach ([$this->name, ...$this->names] as $n) {
            if ($n->parts() == $name->parts()) {
                return ['fraction' => 1.0, 'codes' => [], 'structure' => null];
            }
        }
        $key = $this->keys[0];
        if (skeleton::same($name->structure, $key)) {
            return $wrong('rules');
        }
        $s = skeleton::place($name);
        $carbons = fn($s) => $s->counts()['C'] ?? 0;
        if ($carbons($s) !== $carbons($key)) {
            return $wrong('carbons', $s);
        }
        $orders = fn($s) => array_sum(array_column($s->bonds, 2));
        return $wrong($s->counts() !== $key->counts() || $orders($s) !== $orders($key) ? 'ending' : 'isomer', $s);
    }
}
