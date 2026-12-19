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

namespace qtype_lewisbuilder;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/externallib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * A course with Lewis structure questions can be copied with backup and restore.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_lewisbuilder_plugin::class)]
final class backup_test extends \advanced_testcase {
    /**
     * Duplicating a course keeps the key and the settings.
     */
    public function test_backup_and_restore(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $helper = \test_question_maker::get_test_helper('lewisbuilder');
        $question = $questions->create_question('lewisbuilder', $helper->get_test_questions()[0], ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        $fields = array_slice(\question_bank::get_qtype('lewisbuilder')->extra_question_fields(), 1);
        $old = $DB->get_record('qtype_lewisbuilder_options', ['questionid' => $question->id], implode(',', $fields));

        $new = \core_course_external::duplicate_course($course->id, 'Copy', 'copy', $course->category);

        $quizcopy = $DB->get_record('quiz', ['course' => $new['id']], '*', MUST_EXIST);
        $structure = \mod_quiz\quiz_settings::create($quizcopy->id)->get_structure();
        $copyid = $structure->get_question_in_slot(1)->questionid;
        $this->assertNotEquals($question->id, $copyid);
        $this->assertEquals($old, $DB->get_record(
            'qtype_lewisbuilder_options',
            ['questionid' => $copyid],
            implode(',', $fields),
            MUST_EXIST
        ));
    }
}
