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
 * Test helper for the Lewis structure question type.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_lewisbuilder_test_helper extends question_test_helper {
    /** @var array name => [structures, must formal charges be shown?, is the electron count shown?, what students do] */
    const EXAMPLES = [
        'water' => ['H2O = O | 8 valence electrons', 0, 1],
        'nitrate' => ["NO3^- = [O-][N+](=O)[O-]", 1, 0],
        'versions' => ["H2O = O\n# a comment\nCO2 = O=C=O | two double bonds\nHCN = C#N", 0, 0],
        'build' => ["2-methyl-2-butene | five carbons", 0, 0, 1],
        'name' => ["2-methylbutane | five carbons\npropanone or acetone", 0, 0, 2],
    ];

    #[\Override]
    public function get_test_questions() {
        return array_keys(self::EXAMPLES);
    }

    /**
     * Makes a question object.
     *
     * @param string $which a name from EXAMPLES
     * @return qtype_lewisbuilder_question
     */
    public function make(string $which): qtype_lewisbuilder_question {
        question_bank::load_question_definition_classes('lewisbuilder');
        $q = new qtype_lewisbuilder_question();
        test_question_maker::initialise_a_question($q);
        $q->name = "Lewis structure $which";
        $q->questiontext = 'Draw the Lewis structure for {formula}.';
        $q->generalfeedback = 'Note: {note}';
        [$q->structures, $q->showformal, $q->showcount, $q->mode] = self::EXAMPLES[$which] + [3 => 0];
        test_question_maker::set_standard_combined_feedback_fields($q);
        $q->qtype = question_bank::get_qtype('lewisbuilder');
        return $q;
    }

    /**
     * Makes the form data for a question.
     *
     * @param string $which a name from EXAMPLES
     * @return stdClass
     */
    protected function form(string $which): stdClass {
        $form = new stdClass();
        $form->name = "Lewis structure $which";
        $form->questiontext = ['text' => 'Draw the Lewis structure for {formula}.', 'format' => FORMAT_HTML];
        $form->generalfeedback = ['text' => 'Note: {note}', 'format' => FORMAT_HTML];
        $form->defaultmark = 1;
        $form->penalty = 0.3333333;
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        [$form->structures, $form->showformal, $form->showcount, $form->mode] = self::EXAMPLES[$which] + [3 => 0];
        $form->showhints = 1;
        test_question_maker::set_standard_combined_feedback_form_data($form);
        $form->hint = [['text' => 'Count the valence electrons.', 'format' => FORMAT_HTML]];
        return $form;
    }

    /**
     * The water question.
     *
     * @return qtype_lewisbuilder_question
     */
    public function make_lewisbuilder_question_water() {
        return $this->make('water');
    }

    /**
     * The form data of the water question.
     *
     * @return stdClass
     */
    public function get_lewisbuilder_question_form_data_water() {
        return $this->form('water');
    }

    /**
     * The nitrate question.
     *
     * @return qtype_lewisbuilder_question
     */
    public function make_lewisbuilder_question_nitrate() {
        return $this->make('nitrate');
    }

    /**
     * The form data of the nitrate question.
     *
     * @return stdClass
     */
    public function get_lewisbuilder_question_form_data_nitrate() {
        return $this->form('nitrate');
    }

    /**
     * The versions question.
     *
     * @return qtype_lewisbuilder_question
     */
    public function make_lewisbuilder_question_versions() {
        return $this->make('versions');
    }

    /**
     * The form data of the versions question.
     *
     * @return stdClass
     */
    public function get_lewisbuilder_question_form_data_versions() {
        return $this->form('versions');
    }

    /**
     * The build question.
     *
     * @return qtype_lewisbuilder_question
     */
    public function make_lewisbuilder_question_build() {
        return $this->make('build');
    }

    /**
     * The form data of the build question.
     *
     * @return stdClass
     */
    public function get_lewisbuilder_question_form_data_build() {
        return $this->form('build');
    }

    /**
     * The name question.
     *
     * @return qtype_lewisbuilder_question
     */
    public function make_lewisbuilder_question_name() {
        return $this->make('name');
    }

    /**
     * The form data of the name question.
     *
     * @return stdClass
     */
    public function get_lewisbuilder_question_form_data_name() {
        return $this->form('name');
    }
}
