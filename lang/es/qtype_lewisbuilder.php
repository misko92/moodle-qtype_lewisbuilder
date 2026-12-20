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

$string['addatom'] = '{$a}: toca el área de dibujo para agregar un átomo';
$string['atomlabel'] = 'Átomo de {element}, pares solitarios: {pairs}, carga formal: {formal}, enlaces: {bonds}';
$string['atomlabelskeleton'] = 'Átomo de {element}, enlaces: {bonds}';
$string['atoms'] = 'Átomos';
$string['attachatom'] = '{$a}: toca el área de dibujo para poner el primer átomo y luego toca un átomo para unirle {$a}';
$string['boardlabel'] = 'Área de dibujo';
$string['chargeless'] = 'Hacer la carga del ion más negativa';
$string['chargemore'] = 'Hacer la carga del ion más positiva';
$string['clear'] = 'Borrar todo';
$string['correctanswer'] = 'Estructura correcta';
$string['correctname'] = 'El nombre correcto es: {$a}';
$string['correctstructure'] = 'Una estructura correcta:';
$string['correctstructures'] = 'Estructuras correctas (cualquiera de ellas):';
$string['electronsdrawn'] = 'Electrones de valencia dibujados:';
$string['hint_arrangement'] = 'Los átomos no están conectados en el orden correcto. Revisa qué átomo va en el centro y qué átomos están enlazados entre sí.';
$string['hint_atoms'] = '{$a->formula} tiene esta cantidad de átomos de {$a->element}: {$a->wanted}. Tu dibujo tiene {$a->drawn}.';
$string['hint_built'] = 'La estructura que construiste es {$a->name}.';
$string['hint_carbons'] = 'Tu estructura tiene {$a->drawn} átomos de carbono. Cuenta los carbonos que pide el nombre: la cadena principal y cada rama.';
$string['hint_charge'] = 'Revisa la carga del ion {$a->formula}.';
$string['hint_connected'] = 'Algunos átomos no están enlazados al resto de la estructura.';
$string['hint_distribution'] = 'El número de electrones es correcto, pero los enlaces y los pares solitarios no están en los mejores lugares. Revisa la carga formal de cada átomo.';
$string['hint_electrons'] = 'Tu dibujo tiene {$a->drawn} electrones de valencia. Cuenta cuántos debe tener {$a->formula}.';
$string['hint_formal'] = 'Revisa las cargas formales. Carga formal = electrones de valencia − electrones de pares solitarios − número de enlaces.';
$string['hint_group'] = 'El número de átomos de carbono es correcto, pero revisa los otros átomos. La terminación y los prefijos del nombre indican qué grupos funcionales hay.';
$string['hint_hydrogen'] = 'Un átomo de H en tu dibujo tiene {$a->drawn} electrones a su alrededor. El H necesita exactamente 2: un enlace y ningún par solitario.';
$string['hint_ion'] = '{$a->formula} es un ion. Falta su carga en tu dibujo.';
$string['hint_isomer'] = 'Tienes los átomos correctos, pero están conectados de otra manera. Revisa la longitud de la cadena principal, los números de posición y el tipo de grupo funcional.';
$string['hint_name_carbons'] = 'El nombre que escribiste tiene un número de átomos de carbono diferente al de la estructura. Cuenta otra vez la cadena más larga y cada rama.';
$string['hint_name_ending'] = 'Revisa los enlaces dobles y triples y los grupos funcionales. Ellos deciden la terminación del nombre.';
$string['hint_name_impossible'] = 'No existe un compuesto con el nombre "{$a->typed}". Revisa que los números de posición quepan en la cadena.';
$string['hint_name_isomer'] = 'El nombre que escribiste tiene los mismos átomos, pero conectados de otra manera. Revisa la cadena más larga y los números de posición.';
$string['hint_name_multiplier'] = 'Cuando una rama aparece más de una vez, escribe un número para cada una y usa di, tri o tetra, como en 2,2-difluorobutano.';
$string['hint_name_name'] = 'No se pudo leer "{$a->typed}" como un nombre. Revisa la ortografía (el nombre se escribe en inglés). Pon comas entre los números y un guion entre un número y una letra.';
$string['hint_name_position'] = 'El nombre "{$a->typed}" necesita un número, porque corresponde a más de un compuesto.';
$string['hint_name_rules'] = '"{$a->typed}" describe la estructura correcta, pero no sigue las reglas de la IUPAC. Usa la cadena más larga y numérala desde el extremo que da los números más bajos.';
$string['hint_neutral'] = '{$a->formula} no es un ion, así que no tiene carga.';
$string['hint_octet'] = 'El octeto de {$a->element} no está completo: un átomo de {$a->element} en tu dibujo solo tiene {$a->drawn} electrones a su alrededor. Necesita 8. Cuenta sus pares solitarios y 2 electrones por cada enlace.';
$string['hint_orders'] = 'Los átomos están conectados correctamente, pero revisa qué enlaces son sencillos, dobles o triples.';
$string['hint_overbonded'] = 'Un átomo de {$a->element} tiene demasiados enlaces. Forma {$a->bonds}.';
$string['hint_toomany'] = 'Un átomo de {$a->element} en tu dibujo tiene {$a->drawn} electrones a su alrededor. En esta estructura solo puede tener 8.';
$string['howto'] = 'Cómo construir una estructura';
$string['howto_atoms'] = '<strong>Átomos:</strong> toca un elemento y luego toca el área de dibujo.';
$string['howto_attach'] = '<strong>Construir:</strong> toca un átomo para unirle otro. Para una cadena más larga, sigue tocando el último carbono. Para una rama, toca un carbono de la cadena.';
$string['howto_bonds'] = '<strong>Enlaces:</strong> toca Enlace y arrastra de un átomo a otro. Toca el enlace otra vez para hacerlo doble y luego triple.';
$string['howto_charge'] = '<strong>Carga de un ion:</strong> usa los botones − y + debajo del área de dibujo.';
$string['howto_fix'] = '<strong>Corregir errores:</strong> Mover arrastra un átomo a otro lugar. Borrar quita un átomo, un enlace o un par solitario. Deshacer anula tu último cambio. Borrar todo empieza de nuevo.';
$string['howto_fixskeleton'] = '<strong>Corregir errores:</strong> Mover arrastra un átomo a otro lugar. Borrar quita un átomo o un enlace. Deshacer anula tu último cambio. Borrar todo empieza de nuevo.';
$string['howto_formal'] = '<strong>Cargas formales:</strong> toca Formal + o Formal − y luego toca el átomo.';
$string['howto_orders'] = '<strong>Enlaces dobles y triples:</strong> toca Enlace y luego toca un enlace. Cada toque lo cambia: doble, triple, sencillo.';
$string['howto_pairs'] = '<strong>Pares solitarios:</strong> toca Par solitario y luego toca un átomo. Cada toque agrega un par de puntos.';
$string['howto_ring'] = '<strong>Anillos:</strong> construye la cadena, luego toca Enlace y arrastra del primer carbono al último.';
$string['howto_start'] = '<strong>Empezar:</strong> toca C y luego el área de dibujo. Los átomos de hidrógeno se agregan solos.';
$string['ioncharge'] = 'Carga del ion:';
$string['key_better'] = 'Este no es el nombre IUPAC del compuesto. Usa {$a}.';
$string['key_electrons'] = 'Un átomo de {$a} tiene un número imposible de electrones. Escribe su carga formal entre corchetes, como [O-] o [N+].';
$string['key_element'] = 'No se puede usar el elemento {$a}.';
$string['key_formula'] = 'La fórmula {$a} y la estructura no tienen los mismos átomos y carga, o no se puede leer la fórmula.';
$string['key_impossible'] = 'No existe un compuesto con el nombre "{$a}".';
$string['key_line'] = 'Línea {$a->line}: {$a->problem}';
$string['key_multiplier'] = 'En "{$a}" el número de posiciones no coincide con di, tri o tetra.';
$string['key_name'] = 'No se puede leer el nombre "{$a}".';
$string['key_position'] = 'El nombre "{$a}" necesita un número de posición.';
$string['key_smiles'] = 'No se puede leer la estructura "{$a}". No se admiten anillos.';
$string['keyheader'] = 'Estructuras';
$string['mode'] = 'Qué hacen los estudiantes';
$string['mode_build'] = 'Orgánica: construir la estructura a partir del nombre';
$string['mode_lewis'] = 'Construir una estructura de Lewis';
$string['mode_name'] = 'Orgánica: escribir el nombre de la estructura';
$string['nameis'] = 'Nombre:';
$string['nodrawing'] = 'No se dibujó ninguna estructura.';
$string['pleasedraw'] = 'Por favor, dibuja una estructura.';
$string['pleasename'] = 'Por favor, escribe un nombre.';
$string['pluginname'] = 'Estructura de Lewis';
$string['pluginname_help'] = 'Los estudiantes construyen una estructura de Lewis con átomos, enlaces y pares solitarios. Se califica según su química.';
$string['pluginnameadding'] = 'Agregando una pregunta de estructura de Lewis';
$string['pluginnameediting'] = 'Editando una pregunta de estructura de Lewis';
$string['pluginnamesummary'] = 'Los estudiantes construyen una estructura de Lewis tocando la pantalla: átomos, enlaces, pares solitarios y cargas. Se califica automáticamente, con crédito parcial y pistas. Se acepta cualquier estructura de resonancia equivalente.';
$string['privacy:metadata'] = 'El tipo de pregunta Estructura de Lewis no almacena datos personales.';
$string['regradeissuenumversions'] = 'La nueva versión tiene un número diferente de estructuras, así que no se pueden recalificar los intentos con ella.';
$string['showcount'] = 'Mostrar la cuenta de electrones';
$string['showcount_help'] = 'Si se elige sí, los estudiantes ven cuántos electrones de valencia han dibujado hasta ahora. Nunca dice cuántos debe haber. Es útil para practicar; déjalo desactivado en los exámenes.';
$string['showformal'] = 'Se deben mostrar las cargas formales';
$string['showformal_help'] = 'Si se elige sí, los estudiantes también ponen la carga formal en cada átomo que la tenga, y cuenta como una parte de la calificación.';
$string['showhints'] = 'Mostrar pistas';
$string['showhints_help'] = 'Después de un intento, decir qué está mal: el total de electrones de valencia, un octeto, el orden de los átomos o la carga.';
$string['structures'] = 'Estructuras';
$string['structures_help'] = 'Una estructura por línea. Cada estudiante recibe una línea al azar.

Escribe la fórmula, =, y la estructura en SMILES. Puedes agregar | y una nota.

<pre>
H2O = O
CO2 = O=C=O | dos enlaces dobles
NO3^- = [O-][N+](=O)[O-]
</pre>

SMILES: "=" es un enlace doble, "#" es un enlace triple, los paréntesis son ramas y los corchetes contienen un átomo con carga formal. Los hidrógenos fuera de corchetes y todos los pares solitarios se agregan solos. Siempre se aceptan las estructuras de resonancia equivalentes. Para aceptar estructuras que no son equivalentes, escribe "or" entre ellas.

En el texto de la pregunta, {formula} muestra la fórmula. En la retroalimentación general, {note} muestra la nota.

<strong>Compuestos orgánicos:</strong> escribe solo el nombre en inglés en cada línea, por ejemplo 2-methylbutane | cinco átomos de carbono. Para aceptar también un nombre común, escribe "or": propanone or acetone. La estructura sale del nombre. Funcionan cadenas y anillos sencillos de hasta 10 átomos de carbono, con ramas alquilo, halógenos, enlaces dobles y triples, alcoholes, aldehídos, cetonas, ácidos carboxílicos, ésteres, éteres y aminas. Todavía no: anillos de benceno ni cis/trans.';
$string['thatnameis'] = 'El nombre que escribiste corresponde a esta estructura:';
$string['tool_bond'] = 'Enlace';
$string['tool_bond_help'] = 'Enlace: arrastra de un átomo a otro, o toca uno y luego el otro. Toca un enlace para hacerlo doble, luego triple y luego sencillo otra vez.';
$string['tool_erase'] = 'Borrar';
$string['tool_erase_help'] = 'Borrar: toca un átomo, un enlace o un par solitario para quitarlo.';
$string['tool_minus'] = 'Formal −';
$string['tool_minus_help'] = 'Carga formal: toca un átomo para bajar su carga formal en 1.';
$string['tool_move'] = 'Mover';
$string['tool_move_help'] = 'Mover: arrastra un átomo a otro lugar.';
$string['tool_pair'] = 'Par solitario';
$string['tool_pair_help'] = 'Par solitario: toca un átomo para agregar un par de puntos.';
$string['tool_plus'] = 'Formal +';
$string['tool_plus_help'] = 'Carga formal: toca un átomo para subir su carga formal en 1.';
$string['tools'] = 'Herramientas';
$string['undo'] = 'Deshacer';
