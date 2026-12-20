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
 * Question definition class for the Lewis structure question type.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');

use qtype_lewisbuilder\local\checker;
use qtype_lewisbuilder\local\organic_checker;
use qtype_lewisbuilder\local\skeleton;
use qtype_lewisbuilder\local\structure;

/**
 * A Lewis structure question. The only response field, answer, is the drawing as JSON: see structure::from_json().
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_lewisbuilder_question extends question_graded_automatically {
    /** @var int Value of $mode: a Lewis structure is built. */
    const LEWIS = 0;

    /** @var int Value of $mode: the structure of an organic compound is built from its name. */
    const BUILD = 1;

    /** @var int Value of $mode: the name of an organic compound is typed for its structure. */
    const NAME = 2;

    /** @var string The key, one version per line: "H2O = O | note", or "2-methylbutane | note" for organic compounds. */
    public $structures;
    /** @var int What the student does, see the constants. */
    public $mode = self::LEWIS;
    /** @var int Must the formal charges be shown? */
    public $showformal = 0;
    /** @var int Show how many valence electrons have been drawn? */
    public $showcount = 0;
    /** @var int Say what is wrong after an attempt? */
    public $showhints = 1;
    /** @var string Feedback for any correct response. */
    public $correctfeedback;
    /** @var int */
    public $correctfeedbackformat;
    /** @var string Feedback for any partially correct response. */
    public $partiallycorrectfeedback;
    /** @var int */
    public $partiallycorrectfeedbackformat;
    /** @var string Feedback for any incorrect response. */
    public $incorrectfeedback;
    /** @var int */
    public $incorrectfeedbackformat;
    /** @var int Not used. */
    public $shownumcorrect = 0;

    /** @var int Which version (line of the key) this attempt uses, from 0. */
    protected $versionindex = 0;

    /**
     * The versions: one per non-empty line of the key. Lines starting with # are comments.
     *
     * @param string $text the stored key text
     * @param bool $organic are there only names, no structures?
     * @return array of ['formula' => string, 'structure' => string, 'note' => string]
     */
    public static function split_versions(string $text, bool $organic = false): array {
        $out = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$key, $note] = array_map('trim', explode('|', $line, 2) + [1 => '']);
            [$formula, $structure] = $organic ? [$key, ''] : array_map('trim', explode('=', $key, 2) + [1 => '']);
            $out[] = ['formula' => $formula, 'structure' => $structure, 'note' => $note];
        }
        return $out;
    }

    /**
     * The version this attempt uses.
     *
     * @return array ['formula' => string, 'structure' => string, 'note' => string]
     */
    public function get_version(): array {
        $v = self::split_versions((string)$this->structures, (bool)$this->mode);
        return $v[min($this->versionindex, count($v) - 1)];
    }

    /**
     * Checks drawings against the key of this attempt's version.
     *
     * @return checker|organic_checker
     */
    public function get_checker(): checker|organic_checker {
        $v = $this->get_version();
        if ($this->mode) {
            return new organic_checker($v['formula']);
        }
        return new checker($v['formula'], $v['structure'], (bool)$this->showformal);
    }

    #[\Override]
    public function get_num_variants() {
        return max(1, count(self::split_versions((string)$this->structures, (bool)$this->mode)));
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        $step->set_qt_var('_version', (int)$variant);
        $this->set_version((int)$variant);
    }

    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        $this->set_version((int)($step->get_qt_var('_version') ?? 1));
    }

    /**
     * Chooses the version.
     *
     * @param int $variant from 1
     */
    protected function set_version(int $variant): void {
        $this->versionindex = max(0, min($variant, $this->get_num_variants()) - 1);
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $error = parent::validate_can_regrade_with_other_version($otherversion);
        if ($error) {
            return $error;
        }
        if ($otherversion->get_num_variants() != $this->get_num_variants()) {
            return get_string('regradeissuenumversions', 'qtype_lewisbuilder');
        }
        return null;
    }

    #[\Override]
    public function format_text($text, $format, $qa, $component, $filearea, $itemid, $clean = false) {
        $v = $this->get_version();
        $shown = s($this->shown_formula());
        $text = str_replace(['{formula}', '{name}', '{note}'], [$shown, $shown, s($v['note'])], (string)$text);
        return parent::format_text($text, $format, $qa, $component, $filearea, $itemid, $clean);
    }

    /**
     * The formula or the name of this attempt's version.
     *
     * @return string
     */
    public function shown_formula(): string {
        return preg_split('/\s+or\s+/', $this->get_version()['formula'])[0];
    }

    #[\Override]
    public function get_question_summary() {
        return $this->html_to_text(
            str_replace(['{formula}', '{name}'], s($this->shown_formula()), $this->questiontext),
            $this->questiontextformat
        );
    }

    #[\Override]
    public function get_expected_data() {
        return ['answer' => PARAM_RAW_TRIMMED];
    }

    #[\Override]
    public function get_correct_response() {
        return ['answer' => (int)$this->mode === self::NAME ? $this->shown_formula() : $this->get_checker()->keys[0]->to_json()];
    }

    #[\Override]
    public function is_complete_response(array $response) {
        if ((int)$this->mode === self::NAME) {
            return trim($response['answer'] ?? '') !== '';
        }
        return structure::from_json($response['answer'] ?? null) !== null;
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return $this->is_complete_response($response);
    }

    #[\Override]
    public function get_validation_error(array $response) {
        $error = (int)$this->mode === self::NAME ? 'pleasename' : 'pleasedraw';
        return $this->is_complete_response($response) ? '' : get_string($error, 'qtype_lewisbuilder');
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, 'answer');
    }

    #[\Override]
    public function summarise_response(array $response) {
        if ((int)$this->mode === self::NAME) {
            return trim($response['answer'] ?? '') ?: null;
        }
        $drawn = structure::from_json($response['answer'] ?? null);
        if ($drawn && (int)$this->mode === self::BUILD) {
            $names = skeleton::names($drawn);
            return $names ? end($names)->write() : $drawn->summary();
        }
        return $drawn?->summary();
    }

    /**
     * Grades a response.
     *
     * @param array $response
     * @return array see checker::grade()
     */
    public function grade_details(array $response): array {
        if ((int)$this->mode === self::NAME) {
            return $this->get_checker()->grade_name(trim($response['answer'] ?? ''));
        }
        $drawn = structure::from_json($response['answer'] ?? null);
        return $drawn ? $this->get_checker()->grade($drawn) : ['fraction' => 0.0, 'codes' => []];
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->grade_details($response)['fraction'];
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function classify_response(array $response) {
        if (!$this->is_gradable_response($response)) {
            return [$this->id => question_classified_response::no_response()];
        }
        $fraction = $this->grade_details($response)['fraction'];
        $class = $fraction >= 1 ? 'right' : ($fraction > 0 ? 'partial' : 'wrong');
        return [$this->id => new question_classified_response($class, $this->summarise_response($response), $fraction)];
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        $combined = ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'];
        if ($component === 'question' && in_array($filearea, $combined, true)) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
