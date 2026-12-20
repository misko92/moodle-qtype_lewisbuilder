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

/**
 * Tests of the chemistry that run without Moodle: php tests/run_standalone.php
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState

use qtype_lewisbuilder\local\checker;
use qtype_lewisbuilder\local\organic_checker;
use qtype_lewisbuilder\local\organic_name;
use qtype_lewisbuilder\local\skeleton;
use qtype_lewisbuilder\local\smiles;
use qtype_lewisbuilder\local\structure;
use qtype_lewisbuilder\local\structure_exception;

if (PHP_SAPI !== 'cli') {
    die();
}
foreach (['structure_exception', 'structure', 'smiles', 'checker', 'organic_name', 'skeleton', 'organic_checker'] as $class) {
    require_once(__DIR__ . "/../classes/local/$class.php");
}

$passed = 0;
$failed = 0;
$check = function (string $name, $got, $want) use (&$passed, &$failed) {
    if ($got === $want) {
        $passed++;
        return;
    }
    $failed++;
    echo "FAIL $name\n   got:  " . json_encode($got) . "\n   want: " . json_encode($want) . "\n";
};
$err = function (callable $f): string {
    try {
        $f();
        return '';
    } catch (structure_exception $e) {
        return $e->errorcode;
    }
};

// Key: formula, SMILES, valence electrons, lone pairs in total.
$keys = [
    ['H2O', 'O', 8, 2], ['CH4', 'C', 8, 0], ['NH3', 'N', 8, 1], ['CO2', 'O=C=O', 16, 4], ['HCN', 'C#N', 10, 1],
    ['N2', 'N#N', 10, 2], ['Cl2', 'ClCl', 14, 6], ['HF', 'F', 8, 3], ['PCl3', 'ClP(Cl)Cl', 26, 10],
    ['CCl4', 'ClC(Cl)(Cl)Cl', 32, 12], ['CH2O', 'C=O', 12, 2], ['H2S', 'S', 8, 2], ['OF2', 'FOF', 20, 8],
    ['BF3', 'FB(F)F', 24, 9], ['PCl5', 'ClP(Cl)(Cl)(Cl)Cl', 40, 15], ['SF6', 'FS(F)(F)(F)(F)F', 48, 18],
    ['XeF4', 'F[Xe](F)(F)F', 36, 14], ['NH4^+', '[NH4+]', 8, 0], ['CN^-', '[C-]#N', 10, 2],
    ['NO3^-', '[O-][N+](=O)[O-]', 24, 8], ['CO3^2-', '[O-]C(=O)[O-]', 24, 8], ['O3', '[O-][O+]=O', 18, 6],
    ['C2H4', 'C=C', 12, 0], ['H2', '[H][H]', 2, 0], ['C2H6O', 'CCO', 20, 2],
];
foreach ($keys as [$formula, $smiles, $electrons, $pairs]) {
    $c = new checker($formula, $smiles);
    $key = $c->keys[0];
    $check(
        "$formula electrons",
        [$key->electrons(), $key->available(), array_sum(array_column($key->atoms, 'lp'))],
        [$electrons, $electrons, $pairs]
    );
    $check("$formula is right", $c->grade(structure::from_json($key->to_json())), ['fraction' => 1.0, 'codes' => []]);
    // The same drawing with its atoms in another order.
    $mixed = new structure();
    $n = count($key->atoms);
    $mixed->atoms = array_reverse($key->atoms);
    $mixed->bonds = array_map(fn($b) => [$n - 1 - $b[1], $n - 1 - $b[0], $b[2]], $key->bonds);
    $mixed->charge = $key->charge;
    $check("$formula in another order", $c->grade($mixed)['fraction'], 1.0);
    $close = 1000;
    foreach ($key->atoms as $i => $a) {
        foreach (array_slice($key->atoms, $i + 1) as $b) {
            $close = min($close, hypot($a['x'] - $b['x'], $a['y'] - $b['y']));
        }
    }
    $check("$formula atoms do not overlap", $close > 40, true);
}

// Drawings: atoms as [symbol, lone pairs, formal charge], bonds, charge.
$draw = function (array $atoms, array $bonds, int $q = 0): structure {
    $a = array_map(fn($x) => [$x[0], 100, 100, $x[1] ?? 0, $x[2] ?? 0], $atoms);
    return structure::from_json(json_encode(['a' => $a, 'b' => $bonds, 'q' => $q]));
};
$codes = fn($r) => array_column($r['codes'], 'code');
$third = 0.3333333;
$water = new checker('H2O', 'O');
$cotwo = new checker('CO2', 'O=C=O');
$nitrate = new checker('NO3^-', '[O-][N+](=O)[O-]');
$nitrateformal = new checker('NO3^-', '[O-][N+](=O)[O-]', true);
$hcn = new checker('HCN', 'C#N');
$laughing = new checker('N2O', '[N-]=[N+]=O or N#[N+][O-]');
$shared = [[0, 1, 2], [0, 2, 1], [0, 3, 1]];
$oxygens = [['N'], ['O', 2], ['O', 3], ['O', 3]];
$charged = [['N', 0, 1], ['O', 2], ['O', 3, -1], ['O', 3, -1]];
$data = [
    ['water without pairs', $water, $draw([['H'], ['O'], ['H']], [[0, 1, 1], [1, 2, 1]]), 0.6666667, ['electrons', 'octet']],
    ['water in a row', $water, $draw([['H'], ['H'], ['O', 2]], [[0, 1, 1], [1, 2, 1]]), 0.0, ['hydrogen', 'octet', 'arrangement']],
    ['water with one H', $water, $draw([['H'], ['O', 3]], [[0, 1, 1]]), 0.0, ['atoms']],
    ['water with a charge', $water, $draw([['H'], ['O', 2], ['H']], [[0, 1, 1], [1, 2, 1]], 1), 0.75, ['neutral']],
    ['water in pieces', $water, $draw([['H'], ['O', 3], ['H']], [[0, 1, 1]]), 0.0, ['connected']],
    ['carbon dioxide, single bonds', $cotwo, $draw([['O', 3], ['C'], ['O', 3]], [[0, 1, 1], [1, 2, 1]]), $third, ['octet']],
    ['carbon dioxide, triple bond', $cotwo, $draw([['O', 1], ['C'], ['O', 3]], [[0, 1, 3], [1, 2, 1]]), $third, ['distribution']],
    ['nitrate', $nitrate, $draw($oxygens, $shared, -1), 1.0, []],
    ['nitrate, other form', $nitrate, $draw([['N'], ['O', 3], ['O', 3], ['O', 2]], [[0, 1, 1], [0, 2, 1], [0, 3, 2]], -1), 1.0, []],
    ['nitrate without its charge', $nitrate, $draw($oxygens, $shared), 0.75, ['ion']],
    ['nitrate with another charge', $nitrate, $draw($oxygens, $shared, 1), 0.75, ['charge']],
    ['nitrate without formal charges', $nitrateformal, $draw($oxygens, $shared, -1), 0.8, ['formal']],
    ['nitrate with formal charges', $nitrateformal, $draw($charged, $shared, -1), 1.0, []],
    ['hydrogen on the nitrogen', $hcn, $draw([['H'], ['N'], ['C', 1]], [[0, 1, 1], [1, 2, 3]]), 0.0, ['arrangement']],
    ['two structures: first', $laughing, $draw([['N', 2], ['N'], ['O', 2]], [[0, 1, 2], [1, 2, 2]]), 1.0, []],
    ['two structures: second', $laughing, $draw([['N', 1], ['N'], ['O', 3]], [[0, 1, 3], [1, 2, 1]]), 1.0, []],
];
foreach ($data as [$name, $c, $drawn, $fraction, $want]) {
    $r = $c->grade($drawn);
    $check($name, [$r['fraction'], $codes($r)], [$fraction, $want]);
}

// The octet hint: for each element that has an octet in the key, but not for the exceptions.
$bare = function (string $formula, string $smiles) use ($codes) {
    $c = new checker($formula, $smiles);
    $s = structure::from_json($c->keys[0]->to_json());
    foreach (array_keys($s->atoms) as $i) {
        $s->atoms[$i]['lp'] = 0;
    }
    return array_map(fn($x) => $x['code'] . ' ' . ($x['a']['element'] ?? ''), $c->grade($s)['codes']);
};
$check('PCl3 without lone pairs', $bare('PCl3', 'ClP(Cl)Cl'), ['electrons ', 'octet Cl', 'octet P']);
$check('H2S without lone pairs', $bare('H2S', 'S'), ['electrons ', 'octet S']);
$check('BF3 without lone pairs: not B', $bare('BF3', 'FB(F)F'), ['electrons ', 'octet F']);
$check('SF6 without lone pairs: not S', $bare('SF6', 'FS(F)(F)(F)(F)F'), ['electrons ', 'octet F']);
$check('XeF4 without lone pairs: not Xe', $bare('XeF4', 'F[Xe](F)(F)F'), ['electrons ', 'octet F']);
$crowded = $draw([['O', 2], ['C', 1], ['O', 2]], [[0, 1, 2], [1, 2, 2]]);
$check('too many electrons on C', $codes($cotwo->grade($crowded)), ['electrons', 'toomany']);

// Only real drawings are read.
$check('empty', structure::from_json(''), null);
$check('no atoms', structure::from_json('{"a":[],"b":[],"q":0}'), null);
$check('not an element', structure::from_json('{"a":[["<b>",1,1,0,0]],"b":[]}'), null);
$check('bond to nothing', structure::from_json('{"a":[["H",1,1,0,0]],"b":[[0,3,1]]}'), null);
$check('bond to itself', structure::from_json('{"a":[["H",1,1,0,0]],"b":[[0,0,1]]}'), null);
$check('the same bond twice', structure::from_json('{"a":[["H",1,1,0,0],["H",9,9,0,0]],"b":[[0,1,1],[1,0,1]]}'), null);
$check(
    'numbers are limited',
    structure::from_json('{"a":[["H",-5,9999,77,-9]],"b":[],"q":99}')->to_json(),
    '{"a":[["H",0,800,4,-4]],"b":[],"q":4}'
);
$check('summary', (new checker('CN^-', '[C-]#N'))->keys[0]->summary(), 'C≡N; lone pairs: C 1, N 1; formal charges: C -; charge -');

// Keys that cannot be used.
$check('key: other formula', $err(fn() => new checker('H2O', 'N')), 'formula');
$check('key: other charge', $err(fn() => new checker('NH4', '[NH4+]')), 'formula');
$check('key: not SMILES', $err(fn() => new checker('H2O', 'water')), 'smiles');
$check('key: ring', $err(fn() => smiles::parse('C1CC1')), 'smiles');
$check('key: odd electrons', $err(fn() => new checker('NO', '[N]=O')), 'electrons');
$check('key: open bracket', $err(fn() => smiles::parse('C(C')), 'smiles');

// Organic names: the IUPAC name is found again from the structure, written the school way.
$names = [
    'methane' => '', 'decane' => '', '2-methylbutane' => '', '3,3-dimethylpentane' => '', '4-isopropyl-3-methylheptane' => '',
    '7-ethyl-2,2-dimethyl-4-propylnonane' => '', '4-ethyl-2,4-dimethylheptane' => '', '1,3-dipropylcyclohexane' => '',
    '3-methyl-3-hexene' => '', 'but-2-ene' => '2-butene', '1-propene' => 'propene', '2,6-dimethyl-3-heptyne' => '',
    'chloroethene' => '1-chloroethene', '3-methylcyclobutene' => '', 'trans-4-octene' => '4-octene', '3-ethyl-2-hexanone' => '',
    '3-methyl hexanal' => '3-methylhexanal',
    'Propanone' => 'propanone', 'butanone' => '', 'ethanoic acid' => '', '3-octanol' => '', 'pentan-2-ol' => '2-pentanol',
    '3-buten-2-ol' => '', '1,3-butadiene' => '', '1,2-ethanediol' => '', 'cyclohexanol' => '', '2-methylcyclohexanol' => '',
    'methyl ethanoate' => '', 'ethyl propanoate' => '', 'dichloromethane' => '', 'tetrachloromethane' => '', 'chloroethane' => '',
    '2-chloro-3-methylbutane' => '', '1-butanamine' => '', 'trimethylamine' => '', '4-tert-butylheptane' => '',
    'tert-butylcyclohexane' => '', '2 - methyl pentane' => '2-methylpentane', 'cyclopropylcyclohexane' => null,
    // Not the IUPAC names, but they can be read.
    '3-methyl-2-butene' => '2-methyl-2-butene', '2-ethylbutane' => '3-methylpentane', '4-methylpentane' => '2-methylpentane',
    '2-ethyl-3-methyl-4-octanol' => '3,4-dimethyl-5-nonanol', '5-isopropyl-2-methyl-3-heptyne' => '5-ethyl-2,6-dimethyl-3-heptyne',
    '3,3-diethyl-5,6-dimethylheptane' => '5,5-diethyl-2,3-dimethylheptane', 'propyl pentyl ether' => '1-propoxypentane',
];
foreach ($names as $typed => $best) {
    $check("name $typed", skeleton::name(organic_name::parse($typed)->structure)?->write(), $best === '' ? $typed : $best);
}
foreach (
    ['butene' => 'position', 'propanol' => 'position', 'chloropropane' => 'position', '2,2-methylpropane' => 'multiplier',
        '2-dimethylbutane' => 'multiplier', '5-methylbutane' => 'impossible', '2,2,2-trimethylbutane' => 'impossible',
        '3-butanal' => 'impossible', '1-pentanone' => 'impossible', 'metylbutane' => 'name', '2-methylbutan' => 'name',
        '' => 'name',
        'pentanoic' => 'name', '3-pentyne-ane' => 'name'] as $typed => $code
) {
    $check("name $typed cannot be used", $err(fn() => organic_name::parse($typed)), $code);
}
$typed = function (string $key, string $answer): string {
    $r = (new organic_checker($key))->grade_name($answer);
    return $r['fraction'] . ' ' . implode(' ', array_column($r['codes'], 'code'));
};
$check('typed: right', $typed('2-methylbutane', ' 2-Methyl Butane'), '1 ');
$check('typed: new style', $typed('2-pentanol', 'pentan-2-ol'), '1 ');
$check('typed: order of the groups', $typed('4-ethyl-2-methylhexane', '2-methyl-4-ethylhexane'), '1 ');
$check('typed: both names of an ether', $typed('ethyl methyl ether', 'methoxyethane'), '1 ');
$check('typed: both names of an amine', $typed('1-propanamine', 'propylamine'), '1 ');
$check('typed: common name', $typed('propanone or acetone', 'Acetone'), '1 ');
$check('typed: chain numbered from the wrong end', $typed('2-methylpentane', '4-methylpentane'), '0 name_rules');
$check('typed: not the longest chain', $typed('3-methylpentane', '2-ethylbutane'), '0 name_rules');
$check('typed: no position', $typed('2-pentene', 'pentene'), '0 name_position');
$check('typed: other length', $typed('2-methylbutane', '2-methylpentane'), '0 name_carbons');
$check('typed: other ending', $typed('2-pentene', '2-pentyne'), '0 name_ending');
$check('typed: isomer', $typed('2-methylpentane', '3-methylpentane'), '0 name_isomer');
$check('typed: not a name', $typed('2-methylpentane', 'no idea'), '0 name_name');
$built = function (string $key, string $answer) use ($codes): string {
    // Built with the atoms in another order.
    $s = skeleton::place(organic_name::parse($answer));
    $n = count($s->atoms);
    $s->atoms = array_reverse($s->atoms);
    $s->bonds = array_map(fn($b) => [$n - 1 - $b[1], $n - 1 - $b[0], $b[2]], $s->bonds);
    $r = (new organic_checker($key))->grade(structure::from_json($s->to_json()));
    return $r['fraction'] . ' ' . implode(' ', $codes($r));
};
$check('built: right', $built('4-ethyl-2,4-dimethylheptane', '4-ethyl-2,4-dimethylheptane'), '1 ');
$check('built: ring', $built('2-methylcyclohexanol', '2-methylcyclohexanol'), '1 ');
$check('built: isomer', $built('2-methylpentane', '3-methylpentane'), '0 isomer built');
$check('built: bond', $built('2-pentene', '2-pentyne'), '0 orders built');
$check('built: group', $built('2-pentanol', 'pentane'), '0 group built');
$check('built: carbons', $built('2-methylpentane', '2-methylbutane'), '0 carbons built');
$five = $draw([['C'], ['C'], ['C'], ['C'], ['C'], ['C']], [[0, 1, 1], [0, 2, 1], [0, 3, 1], [0, 4, 1], [0, 5, 1]]);
$check('built: five bonds', $codes((new organic_checker('hexane'))->grade($five)), ['overbonded']);
$check('a better name for the key', (new organic_checker('3-methyl-2-butene'))->better_name(), '2-methyl-2-butene');
$check('a good key', (new organic_checker('dimethyl ether'))->better_name(), null);
foreach ([...array_keys(array_filter($names, fn($n) => $n === '')), 'pentyl propyl ether', '2,2,3,3-tetramethylbutane'] as $n) {
    $close = 1000;
    $s = (new organic_checker($n))->keys[0];
    foreach ($s->atoms as $i => $a) {
        foreach (array_slice($s->atoms, $i + 1) as $b) {
            $close = min($close, hypot($a['x'] - $b['x'], $a['y'] - $b['y']));
        }
    }
    $check("$n: atoms do not overlap", $close > 38, true);
}

$start = microtime(true);
$c = new checker('SF6', 'FS(F)(F)(F)(F)F');
$wrong = structure::from_json($c->keys[0]->to_json());
$wrong->atoms[0]['lp'] = 2;
$check('SF6 with a missing pair', $c->grade($wrong)['fraction'], 0.6666667);
$check('SF6 is quick', microtime(true) - $start < 1, true);

echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
