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

use qtype_lewisbuilder\local\skeleton;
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
        if ((int)$question->mode === qtype_lewisbuilder_question::NAME) {
            $out .= $this->naming($qa, $options, $answer);
        } else if ($options->readonly) {
            $drawn = structure::from_json($answer);
            $mark = '';
            if ($options->correctness) {
                $mark = $this->feedback_image($question->grade_details(['answer' => $answer])['fraction']);
            }
            $shown = $drawn ? $this->drawing($drawn, (bool)$question->mode)
                : html_writer::div(get_string('nodrawing', 'qtype_lewisbuilder'));
            $out .= html_writer::div($shown . $mark, 'ablock');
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
     * The structure of an organic compound, and the box for its name.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @param string $answer
     * @return string
     */
    protected function naming(question_attempt $qa, question_display_options $options, string $answer): string {
        $question = $qa->get_question();
        $name = $qa->get_qt_field_name('answer');
        $attributes = ['type' => 'text', 'name' => $name, 'id' => $name, 'value' => $answer, 'size' => 40, 'maxlength' => 200,
            'class' => 'form-control d-inline-block w-auto mw-100', 'autocomplete' => 'off', 'autocapitalize' => 'none',
            'autocorrect' => 'off', 'spellcheck' => 'false'];
        $mark = '';
        if ($options->readonly) {
            $attributes['readonly'] = 'readonly';
        }
        if ($options->correctness) {
            $fraction = $question->grade_details(['answer' => $answer])['fraction'];
            $attributes['class'] .= ' ' . $this->feedback_class($fraction);
            $mark = $this->feedback_image($fraction);
        }
        return html_writer::div($this->drawing($question->get_checker()->keys[0], true, true), 'my-2')
            . html_writer::div(html_writer::tag('label', get_string('nameis', 'qtype_lewisbuilder'), ['for' => $name]) . ' '
                . html_writer::empty_tag('input', $attributes) . $mark, 'ablock');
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
        $checker = $question->get_checker();
        $key = $checker->keys[0];
        $organic = (bool)$question->mode;
        $str = fn($s, $a = null) => get_string($s, 'qtype_lewisbuilder', $a);
        $button = fn($data, $text, $label, $class = '') => html_writer::tag('button', $text, $data + [
            'type' => 'button', 'class' => trim("btn btn-outline-secondary $class"), 'title' => $label, 'aria-label' => $label]);
        $tool = fn($tool, $text, $label) => $button(['data-tool' => $tool, 'aria-pressed' => 'false'], $text, $label);
        $atoms = '';
        foreach ($organic ? $checker->elements() : array_keys($key->counts()) as $el) {
            $atoms .= $tool("atom:$el", $el, $str($organic ? 'attachatom' : 'addatom', $el));
        }
        $tools = '';
        $showformal = !$organic && $question->showformal;
        foreach (['bond', ...($organic ? [] : ['pair']), 'move', 'erase', ...($showformal ? ['plus', 'minus'] : [])] as $t) {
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
        if (!$organic && $question->showcount) {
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
        $howto = $organic ? ['start', 'attach', 'orders', 'ring', 'fixskeleton'] : array_keys(array_filter(['atoms' => true,
            'bonds' => true, 'pairs' => true, 'formal' => $showformal, 'charge' => $key->charge !== 0, 'fix' => true]));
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
            ['id' => $id, 'data-atomlabel' => $str($organic ? 'atomlabelskeleton' : 'atomlabel'),
                'data-boardlabel' => $str('boardlabel'), 'data-skeleton' => $organic ? '1' : '']
        );
    }

    /**
     * A finished drawing.
     *
     * @param structure $structure
     * @param bool $organic show the hydrogen atoms that are left out?
     * @param bool $secret is its name the answer to the question?
     * @return string
     */
    protected function drawing(structure $structure, bool $organic = false, bool $secret = false): string {
        $id = html_writer::random_id('lewis');
        $this->page->requires->js_call_amd('qtype_lewisbuilder/board', 'show', [$id]);
        $names = $organic && !$secret ? skeleton::names($structure) : [];
        $label = $names ? end($names)->write() : $structure->summary();
        return html_writer::div('', 'qtype_lewisbuilder_drawing' . ($organic ? ' qtype_lewisbuilder_skeleton' : ''), ['id' => $id,
            'role' => 'img', 'aria-label' => $label, 'data-drawing' => $structure->to_json(),
            'data-skeleton' => $organic ? '1' : '']);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_lewisbuilder_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $out = '';
        if ($question->showhints && $question->is_gradable_response($response)) {
            $items = '';
            $details = $question->grade_details($response);
            foreach ($details['codes'] as $c) {
                $line = get_string('hint_' . $c['code'], 'qtype_lewisbuilder', array_map(fn($v) => s($v), $c['a']));
                $items .= html_writer::tag('li', format_text($line, FORMAT_HTML, ['para' => false]));
            }
            $out = $items ? html_writer::tag('ul', $items, ['class' => 'qtype_lewisbuilder_hints']) : '';
            if (!empty($details['structure'])) {
                $out .= html_writer::div(get_string('thatnameis', 'qtype_lewisbuilder'))
                    . $this->drawing($details['structure'], true);
            }
        }
        return $out . $this->combined_feedback($qa);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        if ((int)$question->mode === qtype_lewisbuilder_question::NAME) {
            return get_string('correctname', 'qtype_lewisbuilder', s($question->shown_formula()));
        }
        $keys = $question->get_checker()->keys;
        $drawings = array_map(fn($k) => $this->drawing($k, (bool)$question->mode), $keys);
        $note = count($keys) > 1 ? 'correctstructures' : 'correctstructure';
        return html_writer::div(get_string($note, 'qtype_lewisbuilder'))
            . html_writer::div(implode('', $drawings), 'qtype_lewisbuilder_keys');
    }
}
