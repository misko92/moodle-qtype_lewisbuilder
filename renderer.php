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
 * Renderer for the Lewis structure question type.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_lewisbuilder\local\structure;

/**
 * Shows the drawing board, finished drawings and hints.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_lewisbuilder_renderer extends qtype_with_combined_feedback_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_lewisbuilder_question $question */
        $question = $qa->get_question();
        $answer = (string)$qa->get_last_qt_var('answer', '');
        $out = html_writer::div($question->format_questiontext($qa), 'qtext');
        if ($options->readonly) {
            $drawn = structure::from_json($answer);
            $mark = '';
            if ($options->correctness) {
                $mark = $this->feedback_image($question->grade_details(['answer' => $answer])['fraction']);
            }
            $out .= html_writer::div(
                ($drawn ? $this->drawing($drawn) : html_writer::div(get_string('nodrawing', 'qtype_lewisbuilder'))) . $mark,
                'ablock'
            );
        } else {
            $out .= html_writer::div($this->board($question, $qa->get_qt_field_name('answer'), $answer), 'ablock');
        }
        if ($qa->get_state() == question_state::$invalid) {
            $error = $question->get_validation_error($qa->get_last_qt_data());
            $out .= html_writer::div($error, 'validationerror');
        }
        return $out;
    }

    /**
     * The board where a structure is drawn.
     *
     * @param qtype_lewisbuilder_question $question
     * @param string $name name of the form field
     * @param string $answer the drawing so far
     * @return string
     */
    protected function board(qtype_lewisbuilder_question $question, string $name, string $answer): string {
        $key = $question->get_checker()->keys[0];
        $str = fn($s, $a = null) => get_string($s, 'qtype_lewisbuilder', $a);
        $button = fn($data, $text, $label, $class = '') => html_writer::tag('button', $text, $data + [
            'type' => 'button', 'class' => trim("btn btn-outline-secondary $class"), 'title' => $label, 'aria-label' => $label]);
        $tool = fn($tool, $text, $label) => $button(['data-tool' => $tool, 'aria-pressed' => 'false'], $text, $label);
        $atoms = '';
        foreach (array_keys($key->counts()) as $el) {
            $atoms .= $tool("atom:$el", $el, $str('addatom', $el));
        }
        $tools = '';
        foreach (['bond', 'pair', 'move', 'erase', ...($question->showformal ? ['plus', 'minus'] : [])] as $t) {
            $tools .= $tool($t, $str("tool_$t"), $str("tool_{$t}_help"));
        }
        $bar = html_writer::div($atoms, 'qtype_lewisbuilder_group', ['role' => 'group', 'aria-label' => $str('atoms')])
            . html_writer::div($tools, 'qtype_lewisbuilder_group', ['role' => 'group', 'aria-label' => $str('tools')])
            . html_writer::div(
                $button(['data-action' => 'undo'], $str('undo'), $str('undo'))
                    . $button(['data-action' => 'clear'], $str('clear'), $str('clear')),
                'qtype_lewisbuilder_group'
            );
        $status = '';
        if ($question->showcount) {
            $count = html_writer::tag('strong', '0', ['data-region' => 'count']);
            $status = html_writer::span($str('electronsdrawn') . ' ' . $count);
        }
        if ($key->charge !== 0) {
            $status .= html_writer::span(
                $str('ioncharge') . ' ' . $button(['data-action' => 'less'], '−', $str('chargeless'), 'btn-sm')
                    . html_writer::tag('strong', '0', ['data-region' => 'charge', 'aria-live' => 'polite'])
                    . $button(['data-action' => 'more'], '+', $str('chargemore'), 'btn-sm'),
                'qtype_lewisbuilder_charge'
            );
        }
        $howto = array_keys(array_filter(['atoms' => true, 'bonds' => true, 'pairs' => true,
            'formal' => $question->showformal, 'charge' => $key->charge !== 0, 'fix' => true]));
        $howto = html_writer::tag('details', html_writer::tag('summary', $str('howto'))
            . html_writer::alist(array_map(fn($h) => $str("howto_$h"), $howto)), ['class' => 'qtype_lewisbuilder_howto']);
        $id = html_writer::random_id('lewis');
        $this->page->requires->js_call_amd('qtype_lewisbuilder/board', 'init', [$id]);
        return html_writer::div(
            $howto . $bar . html_writer::div('', 'qtype_lewisbuilder_help', ['data-region' => 'help', 'aria-live' => 'polite'])
                . html_writer::div('', 'qtype_lewisbuilder_board', ['data-region' => 'board'])
                . html_writer::div($status, 'qtype_lewisbuilder_status')
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $answer]),
            'qtype_lewisbuilder',
            ['id' => $id, 'data-atomlabel' => $str('atomlabel'), 'data-boardlabel' => $str('boardlabel')]
        );
    }

    /**
     * A finished drawing.
     *
     * @param structure $structure
     * @return string
     */
    protected function drawing(structure $structure): string {
        $id = html_writer::random_id('lewis');
        $this->page->requires->js_call_amd('qtype_lewisbuilder/board', 'show', [$id]);
        return html_writer::div('', 'qtype_lewisbuilder_drawing', ['id' => $id, 'role' => 'img',
            'aria-label' => $structure->summary(), 'data-drawing' => $structure->to_json()]);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_lewisbuilder_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $out = '';
        if ($question->showhints && $question->is_gradable_response($response)) {
            $items = '';
            foreach ($question->grade_details($response)['codes'] as $c) {
                $line = get_string('hint_' . $c['code'], 'qtype_lewisbuilder', array_map(fn($v) => s($v), $c['a']));
                $items .= html_writer::tag('li', format_text($line, FORMAT_HTML, ['para' => false]));
            }
            $out = $items ? html_writer::tag('ul', $items, ['class' => 'qtype_lewisbuilder_hints']) : '';
        }
        return $out . $this->combined_feedback($qa);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        $keys = $qa->get_question()->get_checker()->keys;
        $note = count($keys) > 1 ? 'correctstructures' : 'correctstructure';
        return html_writer::div(get_string($note, 'qtype_lewisbuilder'))
            . html_writer::div(implode('', array_map(fn($k) => $this->drawing($k), $keys)), 'qtype_lewisbuilder_keys');
    }
}
