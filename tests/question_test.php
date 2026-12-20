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

use question_attempt_step;
use question_bank;
use question_state;
use test_question_maker;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Tests for the Lewis structure question: grading, versions, saving, XML export and import.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_lewisbuilder_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_lewisbuilder::class)]
final class question_test extends \advanced_testcase {
    /** @var string Water without its lone pairs. */
    const NO_PAIRS = '{"a":[["O",300,180,0,0],["H",200,180,0,0],["H",400,180,0,0]],"b":[[0,1,1],[0,2,1]],"q":0}';

    public function test_grading(): void {
        $q = test_question_maker::make_question('lewisbuilder', 'water');
        $q->start_attempt(new question_attempt_step(), 1);
        $this->assertEquals([1.0, question_state::$gradedright], $q->grade_response($q->get_correct_response()));
        [$fraction, $state] = $q->grade_response(['answer' => self::NO_PAIRS]);
        $this->assertEqualsWithDelta(2 / 3, $fraction, 1e-6);
        $this->assertEquals(question_state::$gradedpartial, $state);
        $this->assertFalse($q->is_complete_response([]));
        $this->assertFalse($q->is_complete_response(['answer' => '<script>']));
        $this->assertEquals('O-H, O-H', $q->summarise_response(['answer' => self::NO_PAIRS]));
        $this->assertNull($q->summarise_response(['answer' => '']));
    }

    public function test_electron_count_is_optional(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category([]);
        foreach (['water' => true, 'versions' => false] as $which => $shown) {
            $saved = $generator->create_question('lewisbuilder', $which, ['category' => $category->id]);
            $quba = \question_engine::make_questions_usage_by_activity('core_question_preview', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question(question_bank::load_question($saved->id));
            $quba->start_question($slot);
            $html = $quba->render_question($slot, new \question_display_options());
            $this->assertStringContainsString('data-region="board"', $html);
            $this->assertSame($shown, str_contains($html, 'data-region="count"'));
        }
    }

    public function test_organic_build(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category([]);
        $saved = $generator->create_question('lewisbuilder', 'build', ['category' => $category->id]);
        $q = question_bank::load_question($saved->id);
        $this->assertEquals(1, $q->mode);
        $this->assertEquals(1.0, $q->grade_response($q->get_correct_response())[0]);
        // The same carbons with a single bond.
        $answer = str_replace(',2]', ',1]', $q->get_correct_response()['answer']);
        $this->assertEquals(0, $q->grade_response(['answer' => $answer])[0]);
        $this->assertEquals('2-methylbutane', $q->summarise_response(['answer' => $answer]));
        $html = $this->finished($q, ['answer' => $answer]);
        $this->assertStringContainsString('check which bonds are single, double or triple', $html);
        $this->assertStringContainsString('The structure you built is 2-methylbutane.', $html);
        $this->assertStringContainsString('Draw the Lewis structure for 2-methyl-2-butene.', $html);
    }

    public function test_organic_name(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $q = test_question_maker::make_question('lewisbuilder', 'name');
        $this->assertEquals(2, $q->get_num_variants());
        $html = $this->finished($q, ['answer' => '3-methylbutane']);
        $this->assertStringContainsString('does not follow the IUPAC rules', $html);
        $this->assertStringContainsString('The correct name is: 2-methylbutane', $html);
        $this->assertStringNotContainsString('aria-label="2-methylbutane"', $html);
        $html = $this->finished($q, ['answer' => '2-methylpentane']);
        $this->assertStringContainsString('The name you typed belongs to this structure:', $html);
        $this->assertFalse($q->is_complete_response(['answer' => ' ']));
        $q->start_attempt(new question_attempt_step(), 2);
        $this->assertEquals(1.0, $q->grade_response(['answer' => 'Acetone'])[0]);
        $this->assertEquals(1.0, $q->grade_response(['answer' => 'propan-2-one'])[0]);
    }

    /**
     * Answers a question in a finished attempt.
     *
     * @param \question_definition $q
     * @param array $response
     * @return string the HTML of the review
     */
    protected function finished(\question_definition $q, array $response): string {
        $quba = \question_engine::make_questions_usage_by_activity('core_question_preview', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($q);
        $quba->start_question($slot, 1);
        $quba->process_action($slot, $response);
        $quba->finish_all_questions();
        $options = new \question_display_options();
        $options->readonly = true;
        return $quba->render_question($slot, $options);
    }

    public function test_versions(): void {
        $q = test_question_maker::make_question('lewisbuilder', 'versions');
        $this->assertEquals(3, $q->get_num_variants());
        $step = new question_attempt_step();
        $q->start_attempt($step, 2);
        $this->assertStringContainsString('CO2', $q->get_question_summary());
        $again = test_question_maker::make_question('lewisbuilder', 'versions');
        $again->apply_attempt_state($step);
        $this->assertEquals(1.0, $again->grade_response($q->get_correct_response())[0]);
        $other = test_question_maker::make_question('lewisbuilder', 'water');
        $this->assertNotNull($q->validate_can_regrade_with_other_version($other));
    }

    public function test_save_and_xml_round_trip(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category([]);
        $saved = $generator->create_question('lewisbuilder', 'nitrate', ['category' => $category->id]);
        $q = question_bank::load_question($saved->id);
        $this->assertEquals(1, $q->showformal);
        $this->assertEquals(1.0, $q->grade_response($q->get_correct_response())[0]);

        $format = new \qformat_xml();
        $xml = $format->writequestion(question_bank::load_question_data($saved->id));
        $parsed = (new \core\xml_parser())->parse($xml);
        $imported = $format->try_importing_using_qtypes($parsed['question'], null, null, 'lewisbuilder');
        $this->assertEquals('lewisbuilder', $imported->qtype);
        $this->assertEquals('NO3^- = [O-][N+](=O)[O-]', $imported->structures);
        $this->assertEquals(1, $imported->showformal);
        $this->assertEquals(0, $imported->showcount);
        $this->assertEquals(1, $imported->showhints);
        $this->assertCount(1, $imported->hint);
    }
}
