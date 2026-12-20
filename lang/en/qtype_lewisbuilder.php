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
 * Strings for the Lewis structure question type.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addatom'] = '{$a}: tap the board to add an atom';
$string['atomlabel'] = '{element} atom, lone pairs: {pairs}, formal charge: {formal}, bonds: {bonds}';
$string['atomlabelskeleton'] = '{element} atom, bonds: {bonds}';
$string['atoms'] = 'Atoms';
$string['attachatom'] = '{$a}: tap the board to place the first atom, then tap an atom to attach {$a} to it';
$string['boardlabel'] = 'Drawing board';
$string['chargeless'] = 'Make the charge of the ion more negative';
$string['chargemore'] = 'Make the charge of the ion more positive';
$string['clear'] = 'Clear';
$string['correctanswer'] = 'Correct structure';
$string['correctname'] = 'The correct name is: {$a}';
$string['correctstructure'] = 'A correct structure:';
$string['correctstructures'] = 'Correct structures (any one of them):';
$string['electronsdrawn'] = 'Valence electrons drawn:';
$string['hint_arrangement'] = 'The atoms are not connected in the right arrangement. Check which atom goes in the center, and which atoms are bonded to each other.';
$string['hint_atoms'] = '{$a->formula} has this many {$a->element} atoms: {$a->wanted}. Your drawing has {$a->drawn}.';
$string['hint_built'] = 'The structure you built is {$a->name}.';
$string['hint_carbons'] = 'Your structure has {$a->drawn} carbon atoms. Count the carbons that the name asks for: the main chain and every branch.';
$string['hint_charge'] = 'Check the charge of the ion {$a->formula}.';
$string['hint_connected'] = 'Some atoms are not bonded to the rest of the structure.';
$string['hint_distribution'] = 'The number of electrons is right, but the bonds and lone pairs are not in the best places. Check the formal charge of each atom.';
$string['hint_electrons'] = 'Your drawing has {$a->drawn} valence electrons. Count how many {$a->formula} should have.';
$string['hint_formal'] = 'Check the formal charges. Formal charge = valence electrons − lone pair electrons − number of bonds.';
$string['hint_group'] = 'The number of carbon atoms is right, but check the other atoms. The ending and the prefixes of the name tell you which functional groups there are.';
$string['hint_hydrogen'] = 'An atom of H in your drawing has {$a->drawn} electrons around it. H needs exactly 2: one bond and no lone pairs.';
$string['hint_ion'] = '{$a->formula} is an ion. Its charge is missing from your drawing.';
$string['hint_isomer'] = 'You have the right atoms, but they are connected differently. Check the length of the main chain, the position numbers and the kind of functional group.';
$string['hint_name_carbons'] = 'The name you typed has a different number of carbon atoms than the structure. Count the longest chain and every branch again.';
$string['hint_name_ending'] = 'Check the double and triple bonds and the functional groups. They decide the ending of the name.';
$string['hint_name_impossible'] = 'There is no compound with the name "{$a->typed}". Check that the position numbers fit on the chain.';
$string['hint_name_isomer'] = 'The name you typed has the same atoms, but connected differently. Check the longest chain and the position numbers.';
$string['hint_name_multiplier'] = 'When a branch is there more than once, write a number for each one and use di, tri or tetra, like in 2,2-difluorobutane.';
$string['hint_name_name'] = '"{$a->typed}" could not be read as a name. Check the spelling. Put commas between numbers, and a hyphen between a number and a letter.';
$string['hint_name_position'] = 'The name "{$a->typed}" needs a number, because it fits more than one compound.';
$string['hint_name_rules'] = '"{$a->typed}" describes the right structure, but it does not follow the IUPAC rules. Use the longest chain, and number it from the end that gives the lowest numbers.';
$string['hint_neutral'] = '{$a->formula} is not an ion, so it has no charge.';
$string['hint_octet'] = 'The octet of {$a->element} is not filled: an atom of {$a->element} in your drawing has only {$a->drawn} electrons around it. It needs 8. Count its lone pairs, and 2 electrons for every bond.';
$string['hint_orders'] = 'The atoms are connected correctly, but check which bonds are single, double or triple.';
$string['hint_overbonded'] = 'An atom of {$a->element} has too many bonds. It makes {$a->bonds}.';
$string['hint_toomany'] = 'An atom of {$a->element} in your drawing has {$a->drawn} electrons around it. In this structure it can only have 8.';
$string['howto'] = 'How to build a structure';
$string['howto_atoms'] = '<strong>Atoms:</strong> tap an element, then tap the board.';
$string['howto_attach'] = '<strong>Build:</strong> tap an atom to attach another one to it. For a longer chain, keep tapping the last carbon. For a branch, tap a carbon in the chain.';
$string['howto_bonds'] = '<strong>Bonds:</strong> tap Bond, then drag from one atom to another. Tap the bond again to make it double, then triple.';
$string['howto_charge'] = '<strong>Charge of an ion:</strong> use the − and + buttons under the board.';
$string['howto_fix'] = '<strong>Fixing mistakes:</strong> Move drags an atom to another place. Erase removes an atom, a bond or a lone pair. Undo takes back your last change. Clear starts over.';
$string['howto_fixskeleton'] = '<strong>Fixing mistakes:</strong> Move drags an atom to another place. Erase removes an atom or a bond. Undo takes back your last change. Clear starts over.';
$string['howto_formal'] = '<strong>Formal charges:</strong> tap Formal + or Formal −, then tap the atom.';
$string['howto_orders'] = '<strong>Double and triple bonds:</strong> tap Bond, then tap a bond. Each tap changes it: double, triple, single.';
$string['howto_pairs'] = '<strong>Lone pairs:</strong> tap Lone pair, then tap an atom. Each tap adds one pair of dots.';
$string['howto_ring'] = '<strong>Rings:</strong> build the chain, then tap Bond and drag from the first carbon to the last one.';
$string['howto_start'] = '<strong>Start:</strong> tap C, then tap the board. The hydrogen atoms fill in by themselves.';
$string['ioncharge'] = 'Charge of the ion:';
$string['key_better'] = 'This is not the IUPAC name of the compound. Use {$a}.';
$string['key_electrons'] = 'An atom of {$a} has an impossible number of electrons. Write its formal charge in brackets, like [O-] or [N+].';
$string['key_element'] = 'The element {$a} cannot be used.';
$string['key_formula'] = 'The formula {$a} and the structure do not have the same atoms and charge, or the formula cannot be read.';
$string['key_impossible'] = 'There is no compound with the name "{$a}".';
$string['key_line'] = 'Line {$a->line}: {$a->problem}';
$string['key_multiplier'] = 'In "{$a}" the number of positions does not match di, tri or tetra.';
$string['key_name'] = 'The name "{$a}" cannot be read.';
$string['key_position'] = 'The name "{$a}" needs a position number.';
$string['key_smiles'] = 'The structure "{$a}" cannot be read. Rings are not supported.';
$string['keyheader'] = 'Structures';
$string['mode'] = 'What students do';
$string['mode_build'] = 'Organic: build the structure from the name';
$string['mode_lewis'] = 'Build a Lewis structure';
$string['mode_name'] = 'Organic: type the name of the structure';
$string['nameis'] = 'Name:';
$string['nodrawing'] = 'No structure was drawn.';
$string['pleasedraw'] = 'Please draw a structure.';
$string['pleasename'] = 'Please type a name.';
$string['pluginname'] = 'Lewis structure';
$string['pluginname_help'] = 'Students build a Lewis (dot) structure from atoms, bonds and lone pairs. It is graded by its chemistry.';
$string['pluginnameadding'] = 'Adding a Lewis structure question';
$string['pluginnameediting'] = 'Editing a Lewis structure question';
$string['pluginnamesummary'] = 'Students build a Lewis (dot) structure by tapping: atoms, bonds, lone pairs and charges. Graded automatically, with partial credit and hints. Any equivalent resonance structure is accepted.';
$string['privacy:metadata'] = 'The Lewis structure question type does not store any personal data.';
$string['regradeissuenumversions'] = 'The new version has a different number of structures, so attempts cannot be regraded with it.';
$string['showcount'] = 'Show the electron count';
$string['showcount_help'] = 'If yes, students see how many valence electrons they have drawn so far. It never says how many there should be. Good for practice; leave it off for tests.';
$string['showformal'] = 'Formal charges must be shown';
$string['showformal_help'] = 'If yes, students also put the formal charge on each atom that has one, and it counts as one part of the mark.';
$string['showhints'] = 'Show hints';
$string['showhints_help'] = 'After an attempt, say what is wrong: the total of valence electrons, an octet, the arrangement of the atoms or the charge.';
$string['structures'] = 'Structures';
$string['structures_help'] = 'One structure per line. Each student gets one line at random.

Write the formula, =, and the structure as SMILES. You can add | and a note.

<pre>
H2O = O
CO2 = O=C=O | two double bonds
NO3^- = [O-][N+](=O)[O-]
</pre>

SMILES: "=" is a double bond, "#" is a triple bond, parentheses are branches, and brackets hold an atom with a formal charge. Hydrogen atoms outside brackets and all lone pairs are added for you. Equivalent resonance structures are always accepted. To accept structures that are not equivalent, write "or" between them.

In the question text, {formula} shows the formula. In the general feedback, {note} shows the note.

<strong>Organic compounds:</strong> write only the name on each line, for example 2-methylbutane | five carbon atoms. To accept a common name too, write "or": propanone or acetone. The structure comes from the name. Chains and single rings of up to 10 carbon atoms work, with alkyl branches, halogens, double and triple bonds, alcohols, aldehydes, ketones, carboxylic acids, esters, ethers and amines. Not yet: benzene rings and cis/trans.';
$string['thatnameis'] = 'The name you typed belongs to this structure:';
$string['tool_bond'] = 'Bond';
$string['tool_bond_help'] = 'Bond: drag from one atom to another, or tap one and then the other. Tap a bond to make it double, then triple, then single again.';
$string['tool_erase'] = 'Erase';
$string['tool_erase_help'] = 'Erase: tap an atom, a bond or a lone pair to remove it.';
$string['tool_minus'] = 'Formal −';
$string['tool_minus_help'] = 'Formal charge: tap an atom to lower its formal charge by 1.';
$string['tool_move'] = 'Move';
$string['tool_move_help'] = 'Move: drag an atom to another place.';
$string['tool_pair'] = 'Lone pair';
$string['tool_pair_help'] = 'Lone pair: tap an atom to add a pair of dots.';
$string['tool_plus'] = 'Formal +';
$string['tool_plus_help'] = 'Formal charge: tap an atom to raise its formal charge by 1.';
$string['tools'] = 'Tools';
$string['undo'] = 'Undo';
