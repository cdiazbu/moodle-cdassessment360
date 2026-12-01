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
 * Tests for evidence validation, opt-in and independent teacher decisions.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use core_privacy\local\request\approved_contextlist;
use mod_cdassessment360\privacy\provider;
use moodle_exception;

/**
 * Test AI with a deterministic provider and fictional observations.
 *
 * @covers \mod_cdassessment360\ai_proposals
 * @covers \mod_cdassessment360\ai_contract
 * @covers \mod_cdassessment360\rubric_designer
 * @covers \mod_cdassessment360\assignment_link
 */
final class ai_proposals_test extends \advanced_testcase {
    /**
     * Create an isolated activity with an enabled site, two teacher accounts and a three-criterion rubric.
     *
     * @return array
     */
    private function fixture(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $other = $generator->create_and_enrol($course, 'editingteacher');
        $module = $generator->create_module('cdassessment360', ['course' => $course->id, 'enableai' => 1]);
        $context = context_module::instance($module->cmid);
        $this->setUser($teacher);
        set_config('enableai', 1, 'mod_cdassessment360');
        $rubric = (new manual_assessment($context))->publish(
            0,
            ['Measurement', 'Comparison', 'Participation'],
            array_fill(0, 3, ['Missing', 'Partial', 'Supported']),
        );
        return [$context, $rubric, $teacher, $other, $module];
    }

    /**
     * Generate an editable draft via the real Moodle manager with an offline provider.
     */
    public function test_design_and_publish(): void {
        $this->resetAfterTest();
        [$context, $base, $teacher] = $this->fixture();
        $service = new manual_assessment($context);
        $items = [['name' => 'Measurements', 'levels' => ['Absent', 'Recorded', 'Compared']]];
        $manager = $this->getMockBuilder(\core_ai\manager::class)->onlyMethods(['call_action_provider'])->getMock();
        $response = new \core_ai\aiactions\responses\response_generate_text(true);
        $response->set_response_data(['generatedcontent' => json_encode($items)]);
        $mixed = new \core_ai\aiactions\responses\response_generate_text(true);
        $mixed->set_response_data(['generatedcontent' => json_encode([
            ['name' => 'Recorded data', 'levels' => ['Absent', '温度測定記録', 'Compared']],
        ])]);
        $manager->expects(self::exactly(2))->method('call_action_provider')->willReturn($response, $mixed);
        \core\di::set(\core_ai\manager::class, $manager);
        \core\plugininfo\aiprovider::enable_plugin('openai', 1);
        set_config('apikey', 'fixture-only', 'aiprovider_openai');
        \core_ai\manager::user_policy_accepted($teacher->id, $context->id);
        self::assertSame($items, rubric_designer::draft($context, 'Compare two fictional measurements.', 1));
        $this->assert_error('draftlanguage', fn() => rubric_designer::draft($context, 'Compare fictional temperatures.', 1));
        self::assertEquals($base, $service->current_rubric()->id);
        $reviewed = $service->publish($base, ['Reviewed measurements'], [$items[0]['levels']]);
        self::assertNotEquals($base, $reviewed);
        $this->assert_error('invaliddraft', fn() => rubric_designer::decode('[{"name":"X","levels":[1,2,3]}]', 1));
        $emptyrow = ['name' => '', 'levels' => ['', '', '']];
        $this->assert_error('invaliddraft', fn() => rubric_designer::decode(json_encode([$items[0], $emptyrow]), 2));
        set_config('enableai', 0, 'mod_cdassessment360');
        $this->assert_error('aidisabled', fn() => rubric_designer::draft($context, 'Trial', 1));
    }

    /**
     * Hidden and cross-course assignments cannot be exposed to a participant.
     */
    public function test_assignment_scope(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $visible = $generator->create_module('assign', [
            'course' => $course->id, 'assignsubmission_onlinetext_enabled' => 1,
        ]);
        $hidden = $generator->create_module('assign', ['course' => $course->id, 'visible' => 0]);
        $foreign = $generator->create_module('assign', ['course' => $other->id]);
        $student = $generator->create_and_enrol($course);
        $this->setUser($student);
        $targets = assignment_link::available($course->id);
        self::assertArrayHasKey($visible->cmid, $targets);
        self::assertArrayNotHasKey($hidden->cmid, $targets);
        self::assertArrayNotHasKey($foreign->cmid, $targets);
        $cm = $targets[$visible->cmid];
        self::assertTrue(assignment_link::submission_pending($cm));
        $assign = new \assign($cm->context, $cm, $course);
        $submission = $assign->get_user_submission($student->id, true);
        $DB->set_field('assign_submission', 'status', ASSIGN_SUBMISSION_STATUS_SUBMITTED, ['id' => $submission->id]);
        self::assertFalse(assignment_link::submission_pending($cm));
        $invalid = (object)['course' => $course->id, 'assignmentcmid' => $foreign->cmid];
        $this->assert_error('invalidassignment', fn() => assignment_link::validate($invalid));
    }

    /**
     * Complete valid response including a criterion that the observations cannot establish.
     *
     * @return array
     */
    private function response(): array {
        $items = [];
        foreach (['E1', 'E2', null] as $i => $ref) {
            $items[] = [
                'criterion' => $i, 'level' => $ref ? 2 : null, 'ref' => $ref,
                'quote' => $ref ? ai_contract::EVIDENCE[$ref] : null,
                'reason' => $ref ? 'The trial was measured.' : 'No individual was observed.',
                'limitation' => 'Only two trials.',
            ];
        }
        return $items;
    }

    /**
     * Replaying the same form does not spend quota; review decisions never alter AI or manual results.
     */
    public function test_review_ownership_and_erasure(): void {
        global $DB;
        $this->resetAfterTest();
        [$context, $rubric, $teacher, $other] = $this->fixture();
        $calls = 0;
        $service = new ai_proposals($context, function ($ctx, $userid, $prompt) use (&$calls): string {
            $calls++;
            self::assertStringContainsString(ai_contract::EVIDENCE['E1'], $prompt);
            return json_encode($this->response());
        });
        $key = bin2hex(random_bytes(16));
        $id = $service->propose($rubric, $key);
        self::assertSame($id, $service->propose($rubric, $key));
        self::assertSame(1, $calls);
        $original = $service->history()[$id]->proposal;
        $this->assert_error('aiinvalidreview', fn() => $service->review($id, 2, 'accept'));
        $this->assert_error('aiinvalidreview', fn() => $service->review($id, 1, 'edit', 9));
        $service->review($id, 0, 'accept');
        $this->assert_error('alreadyclosed', fn() => $service->review($id, 0, 'discard'));
        $service->review($id, 1, 'edit', 0);
        $service->review($id, 2, 'discard');
        $service->review($id, 0, 'accept');
        $row = $service->history()[$id];
        self::assertSame($original, $row->proposal);
        self::assertSame([2, 0, null], array_column(json_decode($row->decisions, true), 'level'));
        self::assertSame(0, $DB->count_records('cdassessment360_result'));
        $next = $service->propose($rubric, bin2hex(random_bytes(16)));
        self::assertNotSame($id, $next);
        self::assertNull($service->history()[$next]->decisions);
        $this->setUser($other);
        self::assertSame([], $service->history());
        try {
            $service->review($id, 0, 'discard');
            self::fail('Another teacher reviewed a private run.');
        } catch (\dml_missing_record_exception $e) {
            self::assertSame('invalidrecord', $e->errorcode);
        }
        $list = new approved_contextlist($teacher, 'mod_cdassessment360', [$context->id]);
        provider::export_user_data($list);
        $writer = \core_privacy\local\request\writer::with_context($context);
        $data = $writer->get_data([get_string('aiproposals', 'mod_cdassessment360'), (string)$id]);
        self::assertSame($original, $data->proposal);
        provider::delete_data_for_user($list);
        self::assertSame(0, $DB->count_records('cdassessment360_airun'));
    }

    /**
     * Both switches prevent calls; provider errors and invalid evidence count against the same hourly quota.
     */
    public function test_switches_failure_and_limits(): void {
        global $DB;
        $this->resetAfterTest();
        [$context, $rubric, , , $module] = $this->fixture();
        $calls = 0;
        $service = new ai_proposals($context, function () use (&$calls): string {
            $calls++;
            if ($calls === 1) {
                throw new \RuntimeException('Private provider error');
            }
            $rows = $this->response();
            if ($calls === 2) {
                $rows[0]['ref'] = 'another-file';
            } else {
                $rows[0]['quote'] = 'a made-up measurement';
            }
            return json_encode($rows);
        });
        foreach ([[0, 1], [1, 0]] as [$site, $activity]) {
            set_config('enableai', $site, 'mod_cdassessment360');
            $DB->set_field('cdassessment360', 'enableai', $activity, ['id' => $module->id]);
            $this->assert_error('aidisabled', fn() => $service->propose($rubric, bin2hex(random_bytes(16))));
        }
        self::assertSame(0, $calls);
        self::assertSame(0, $DB->count_records('cdassessment360_airun'));
        $DB->set_field('cdassessment360', 'enableai', 1, ['id' => $module->id]);
        foreach (['aiprovidererror', 'aiinvalidresponse', 'aiinvalidresponse', 'aiquota'] as $error) {
            $this->assert_error($error, fn() => $service->propose($rubric, bin2hex(random_bytes(16))));
        }
        self::assertSame(3, $calls);
        foreach ($service->history() as $row) {
            self::assertNull($row->proposal);
        }
        $this->assert_error('aiinputlimit', fn() => ai_contract::prompt([['name' => str_repeat('x', 12001)]]));
    }

    /**
     * A fresh teacher cannot exceed the activity budget; expired reservations cease to count.
     */
    public function test_shared_hourly_budget(): void {
        global $DB;
        $this->resetAfterTest();
        [$context, $rubric, $teacher, , $module] = $this->fixture();
        $service = new ai_proposals($context, fn(): string => json_encode($this->response()));
        $generator = $this->getDataGenerator();
        $course = get_course($module->course);
        for ($i = 0; $i < 4; $i++) {
            $this->setAdminUser();
            $this->setUser($generator->create_and_enrol($course, 'editingteacher'));
            for ($n = 0; $n < 3; $n++) {
                $service->propose($rubric, bin2hex(random_bytes(16)));
            }
        }
        $this->setUser($teacher);
        $this->assert_error('aiquota', fn() => $service->propose($rubric, bin2hex(random_bytes(16))));
        $DB->set_field('cdassessment360_airun', 'timecreated', time() - HOURSECS - 1, ['assessmentid' => $module->id]);
        $id = $service->propose($rubric, bin2hex(random_bytes(16)));
        self::assertArrayHasKey($id, $service->history());
    }

    /**
     * Exercise the production adapter, native action logging and policy gate with the provider transport simulated.
     */
    public function test_native_manager_without_network(): void {
        global $DB;
        $this->resetAfterTest();
        [$context, $rubric, $teacher] = $this->fixture();
        $manager = $this->getMockBuilder(\core_ai\manager::class)->onlyMethods(['call_action_provider'])->getMock();
        $response = new \core_ai\aiactions\responses\response_generate_text(true);
        $response->set_response_data(['generatedcontent' => json_encode($this->response())]);
        $manager->expects(self::once())->method('call_action_provider')->willReturn($response);
        \core\di::set(\core_ai\manager::class, $manager);
        $service = new ai_proposals($context);
        $this->assert_error('aiunavailable', fn() => $service->propose($rubric, bin2hex(random_bytes(16))));
        \core\plugininfo\aiprovider::enable_plugin('openai', 1);
        set_config('apikey', 'fixture-only', 'aiprovider_openai');
        $this->assert_error('aipolicy', fn() => $service->propose($rubric, bin2hex(random_bytes(16))));
        \core_ai\manager::user_policy_accepted($teacher->id, $context->id);
        $id = $service->propose($rubric, bin2hex(random_bytes(16)));
        self::assertSame('ready', $service->history()[$id]->status);
        self::assertTrue($DB->record_exists('ai_action_register', ['contextid' => $context->id, 'userid' => $teacher->id]));
    }

    /**
     * Incomplete criteria, wrong levels and evidence attached to an abstention invalidate the whole run.
     */
    public function test_contract_requires_complete_criteria(): void {
        $rows = $this->response();
        $criteria = array_fill(0, 3, ['levels' => ['a', 'b', 'c']]);
        $invalidresponses = [
            array_slice($rows, 0, 2),
            [array_replace($rows[0], ['level' => 7]), $rows[1], $rows[2]],
            [$rows[0], $rows[0], $rows[2]],
            [$rows[0], $rows[1], array_replace($rows[2], ['ref' => 'E1'])],
        ];
        foreach ($invalidresponses as $invalid) {
            $this->assert_error('aiinvalidresponse', fn() => ai_contract::decode(json_encode($invalid), $criteria));
        }
    }

    /**
     * Verify the exact plugin error.
     *
     * @param string $code Expected error
     * @param callable $operation Operation
     */
    private function assert_error(string $code, callable $operation): void {
        try {
            $operation();
            self::fail('Expected ' . $code);
        } catch (moodle_exception $e) {
            self::assertSame($code, $e->errorcode);
        }
    }
}
