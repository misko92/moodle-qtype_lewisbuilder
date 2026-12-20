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
 * Editing form for the Lewis structure question type.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_lewisbuilder\local\checker;
use qtype_lewisbuilder\local\organic_checker;
use qtype_lewisbuilder\local\structure_exception;

/**
 * Editing form: the structures, the formal charges and the hints.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_lewisbuilder_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        $mform->addElement('header', 'keyhdr', get_string('keyheader', 'qtype_lewisbuilder'));
        $mform->setExpanded('keyhdr');
        $mform->addElement('select', 'mode', get_string('mode', 'qtype_lewisbuilder'), [
            qtype_lewisbuilder_question::LEWIS => get_string('mode_lewis', 'qtype_lewisbuilder'),
            qtype_lewisbuilder_question::BUILD => get_string('mode_build', 'qtype_lewisbuilder'),
            qtype_lewisbuilder_question::NAME => get_string('mode_name', 'qtype_lewisbuilder'),
        ]);
        $mform->setDefault('mode', $this->get_default_value('mode', qtype_lewisbuilder_question::LEWIS));
        $mform->addElement(
            'textarea',
            'structures',
            get_string('structures', 'qtype_lewisbuilder'),
            ['rows' => 6, 'cols' => 70, 'class' => 'qtype_lewisbuilder_key', 'spellcheck' => 'false']
        );
        $mform->setType('structures', PARAM_RAW_TRIMMED);
        $mform->addRule('structures', null, 'required', null, 'client');
        $mform->addHelpButton('structures', 'structures', 'qtype_lewisbuilder');
        foreach (['showformal' => 0, 'showcount' => 0, 'showhints' => 1] as $name => $default) {
            $mform->addElement('selectyesno', $name, get_string($name, 'qtype_lewisbuilder'));
            $mform->setDefault($name, $this->get_default_value($name, $default));
            $mform->addHelpButton($name, $name, 'qtype_lewisbuilder');
        }
        $mform->hideIf('showformal', 'mode', 'neq', qtype_lewisbuilder_question::LEWIS);
        $mform->hideIf('showcount', 'mode', 'neq', qtype_lewisbuilder_question::LEWIS);
        $this->add_combined_feedback_fields(false);
        $this->add_interactive_settings();
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        if (isset($question->options)) {
            foreach (qtype_lewisbuilder::SETTINGS as $f) {
                $question->$f = $question->options->$f;
            }
        }
        $question = $this->data_preprocessing_combined_feedback($question, false);
        return $this->data_preprocessing_hints($question);
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $organic = !empty($data['mode']);
        $versions = qtype_lewisbuilder_question::split_versions($data['structures'] ?? '', $organic);
        $bad = $versions ? [] : [get_string('required')];
        foreach ($versions as $i => $v) {
            try {
                if ($organic) {
                    $better = (new organic_checker($v['formula']))->better_name();
                    if ($better !== null) {
                        $bad[] = get_string('key_line', 'qtype_lewisbuilder', ['line' => $i + 1,
                            'problem' => get_string('key_better', 'qtype_lewisbuilder', s($better))]);
                    }
                } else {
                    new checker($v['formula'], $v['structure']);
                }
            } catch (structure_exception $e) {
                $bad[] = get_string('key_line', 'qtype_lewisbuilder', ['line' => $i + 1,
                    'problem' => get_string('key_' . $e->errorcode, 'qtype_lewisbuilder', s($e->detail))]);
            }
        }
        if ($bad) {
            $errors['structures'] = implode('<br>', $bad);
        }
        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'lewisbuilder';
    }
}
