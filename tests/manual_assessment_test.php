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
 * Tests for the first manual evaluation flow.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use advanced_testcase;
use context_module;
use core_privacy\local\request\approved_contextlist;
use mod_cdassessment360\privacy\provider;
use moodle_exception;

/**
 * Covers the first manual evaluation flow through the activity service.
 *
 * @covers \mod_cdassessment360\manual_assessment
 * @covers \mod_cdassessment360\gradebook
 * @covers \mod_cdassessment360\comparison
 * @covers \mod_cdassessment360\peer_allocations
 * @covers \mod_cdassessment360\team_products
 * @covers \mod_cdassessment360\peer_reviews
 * @covers \mod_cdassessment360\privacy\provider
 */
final class manual_assessment_test extends advanced_testcase {
    /**
     * A new round preserves history. Repeated publication is safe and respects manual grade protection.
     */
    public function test_round_grade_and_privacy(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $activity = $DB->get_record('cdassessment360', ['course' => $course->id], '*', MUST_EXIST);
        $this->setUser($teacher);
        $first = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $result = $manual->close($first, $student->id, [0]);
        $manual->release($student->id, $result);
        self::assertFalse(gradebook::item($activity));
        $manual->issue_grade($student->id, $result);
        $item = gradebook::item($activity);
        $scope = ['itemid' => $item->id, 'userid' => $student->id];
        $historycount = $DB->count_records('grade_grades_history', $scope);
        $manual->issue_grade($student->id, $result);
        self::assertSame($historycount, $DB->count_records('grade_grades_history', $scope));
        self::assertSame(0.0, (float)\grade_grade::fetch($scope)->rawgrade);
        $round = $manual->next_round($first);
        self::assertSame($round, $manual->next_round($first));
        $second = $manual->close($round, $student->id, [2]);
        $manual->release($student->id, $second);
        self::assertCount(2, $manual->history($student->id));
        $versions = comparison::for_subject($context, $student->id);
        self::assertSame([$round, $first], array_keys($versions));
        self::assertEquals(0, $versions[$first]['rows'][0]['teacher']['level']);
        self::assertEquals(2, $versions[$round]['rows'][0]['teacher']['level']);
        cdassessment360_update_grades($activity, $student->id);
        self::assertEquals(0, \grade_grade::fetch($scope)->rawgrade);
        $grader = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($grader->id, $course->id, 'editingteacher');
        $this->setUser($grader);
        foreach (['itemlock', 'gradelock', 'override'] as $condition) {
            $grade = \grade_grade::fetch($scope);
            if ($condition === 'override') {
                $grade->overridden = time();
                $grade->finalgrade = 73;
                $grade->update();
            } else {
                $target = $condition === 'itemlock' ? $item : $grade;
                $target->locked = time();
                $target->update();
            }
            try {
                $manual->issue_grade($student->id, $second);
                self::fail('Protected grade was accepted');
            } catch (moodle_exception $exception) {
                self::assertSame('gradeprotected', $exception->errorcode);
            }
            self::assertEquals(0, $DB->get_field('cdassessment360_result', 'gradeissued', ['id' => $second]));
            self::assertEquals(0, \grade_grade::fetch($scope)->rawgrade);
            if ($condition === 'override') {
                self::assertEquals(73, \grade_grade::fetch($scope)->finalgrade);
                $grade->overridden = 0;
                $grade->update();
            } else {
                $target->locked = 0;
                $target->update();
            }
        }
        $manual->issue_grade($student->id, $second);
        self::assertEquals(100, \grade_grade::fetch($scope)->rawgrade);
        $contexts = provider::get_contexts_for_userid($grader->id)->get_contextids();
        self::assertContains((int)$context->id, array_map('intval', $contexts));
        $list = new approved_contextlist($grader, 'mod_cdassessment360', [$context->id]);
        provider::export_user_data($list);
        $path = [get_string('history', 'mod_cdassessment360'), (string)$second];
        $export = \core_privacy\local\request\writer::with_context($context)->get_data($path);
        self::assertTrue($export->issuedbyme);
        self::assertEquals(2, $export->round);
        provider::delete_data_for_user($list);
        self::assertNull($DB->get_field('cdassessment360_result', 'gradeissuer', ['id' => $second]));
        self::assertEquals(100, \grade_grade::fetch($scope)->rawgrade);
        try {
            $manual->issue_grade($student->id, $result);
            self::fail('An earlier result replaced the current mark');
        } catch (moodle_exception $exception) {
            self::assertSame('gradestale', $exception->errorcode);
        }
        $this->setUser($student);
        try {
            $manual->issue_grade($student->id, $second);
            self::fail('Participant sent a grade');
        } catch (\required_capability_exception $exception) {
            self::assertEquals(100, \grade_grade::fetch($scope)->rawgrade);
        }
        provider::delete_data_for_user(new approved_contextlist($student, 'mod_cdassessment360', [$context->id]));
        $corelist = new approved_contextlist($student, 'core_grades', [$context->get_course_context()->id]);
        \core_grades\privacy\provider::delete_data_for_user($corelist);
        cdassessment360_update_grades($activity, $student->id);
        self::assertFalse($DB->record_exists('cdassessment360_result', ['subjectid' => $student->id]));
        self::assertFalse($DB->record_exists('grade_grades', $scope));
        self::assertFalse($DB->record_exists('grade_grades_history', $scope));
    }

    /**
     * Verify immutable history, an idempotent retry and two separate contexts.
     */
    public function test_versioned_closed_assessment(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $service] = $this->scenario();
        $this->setUser($teacher);
        $first = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $result = $service->close($first, (int)$student->id, [2]);
        self::assertSame($result, $service->close($first, (int)$student->id, [2]));
        $second = $service->publish($first, ['Evidence'], [['None', 'Some', 'Strong']]);
        self::assertNotSame($first, $second);
        $history = array_values($service->history((int)$student->id));
        self::assertSame('Argument', json_decode($history[0]->definition, true)[0]['name']);
        self::assertSame([2], json_decode($history[0]->selections, true));
        $contexts = provider::get_contexts_for_userid((int)$student->id)->get_contextids();
        self::assertSame([(int)$context->id], array_map('intval', $contexts));
        $other = $this->getDataGenerator()->create_module('cdassessment360', ['course' => $course->id]);
        $otherservice = new manual_assessment(context_module::instance($other->cmid));
        self::assertSame([], $otherservice->history((int)$student->id));
        $this->expectException(\dml_missing_record_exception::class);
        $otherservice->close($first, (int)$student->id, [2]);
    }

    /**
     * A student with view permission cannot close an assessment.
     */
    public function test_student_cannot_close(): void {
        $this->resetAfterTest();
        [, $teacher, $student, $context, $service] = $this->scenario();
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $this->setUser($student);
        self::assertTrue(has_capability('mod/cdassessment360:view', $context));
        $this->expectException(\required_capability_exception::class);
        $service->close($version, (int)$student->id, [1]);
    }

    /**
     * A teacher without access to another group cannot assess its students.
     */
    public function test_separate_groups(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context] = $this->scenario(SEPARATEGROUPS);
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
        $othergroup = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $othergroup->id, 'userid' => $student->id]);
        $allowed = $generator->create_user();
        $generator->enrol_user($allowed->id, $course->id, 'student');
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $allowed->id]);
        $role = create_role('Test restricted assessor', 'testrestrictedassessor', '');
        assign_capability('moodle/site:accessallgroups', CAP_PROHIBIT, $role, $context->id);
        role_assign($role, $teacher->id, $context->id);
        $this->setUser($teacher);
        self::assertFalse(has_capability('moodle/site:accessallgroups', $context));
        $cm = get_fast_modinfo($course->id)->get_cm($context->instanceid);
        self::assertSame(SEPARATEGROUPS, (int)groups_get_activity_groupmode($cm));
        $service = new manual_assessment($context);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        self::assertArrayHasKey($allowed->id, $service->subjects());
        self::assertArrayNotHasKey($student->id, $service->subjects());
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidsubject', 'mod_cdassessment360'));
        $service->close($version, (int)$student->id, [1]);
    }

    /**
     * Moodle duplication preserves the rubric without copying personal records.
     */
    public function test_duplicate_without_user_data(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $service] = $this->scenario();
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $round = $service->next_round($version);
        $result = $service->close($round, (int)$student->id, [2]);
        $service->release($student->id, $result);
        $service->issue_grade($student->id, $result);
        $this->setAdminUser();
        $target = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $cm = get_coursemodule_from_id('cdassessment360', $context->instanceid);
        $DB->set_field('cdassessment360', 'assignmentcmid', $target->cmid, ['id' => $cm->instance]);
        $copy = duplicate_module($course, get_fast_modinfo($course)->get_cm($context->instanceid));
        $copiedservice = new manual_assessment(context_module::instance($copy->id));
        self::assertSame($service->current_rubric()->definition, $copiedservice->current_rubric()->definition);
        self::assertEquals(2, $copiedservice->current_rubric()->roundno);
        $copyactivity = $DB->get_record('cdassessment360', ['id' => $copy->instance]);
        self::assertEquals(0, $copyactivity->assignmentcmid);
        $item = gradebook::item($copyactivity);
        if ($item) {
            // Moodle can initialise empty grade rows for students already enrolled in this course.
            $graded = 'itemid = :item AND (rawgrade IS NOT NULL OR finalgrade IS NOT NULL OR feedback IS NOT NULL)';
            self::assertFalse($DB->record_exists_select('grade_grades', $graded, ['item' => $item->id]));
        }
        self::assertNotEquals($version, $copiedservice->current_rubric()->id);
        self::assertFalse($DB->record_exists('cdassessment360_result', ['assessmentid' => $copy->instance]));
    }

    /**
     * A privacy request for the evaluator removes the assessment and preserves its rubric.
     */
    public function test_privacy_deletion_for_evaluator(): void {
        global $DB;
        $this->resetAfterTest();
        [, $teacher, $student, $context, $service] = $this->scenario();
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $result = $service->close($version, (int)$student->id, [2]);
        $list = new approved_contextlist($teacher, 'mod_cdassessment360', [$context->id]);
        provider::delete_data_for_user($list);
        self::assertFalse($DB->record_exists('cdassessment360_result', ['id' => $result]));
        self::assertTrue($DB->record_exists('cdassessment360_rubric', ['id' => $version]));
    }

    /**
     * Verify draft isolation, submission and explicit release.
     */
    public function test_self_assessment_visibility(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, , $service] = $this->scenario();
        $generator = $this->getDataGenerator();
        $otherstudent = $generator->create_user();
        $generator->enrol_user($otherstudent->id, $course->id, 'student');
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $studentid = (int)$student->id;
        $teacherresult = $service->close($version, $studentid, [2]);

        $this->setUser($student);
        self::assertSame([], $service->my_history());
        $service->save_self($version, 0, [null], false);
        self::assertSame('[null]', $service->my_assessment($version)->selections);
        $service->save_self($version, 1, [1], false);
        self::assertSame([], $service->my_history());
        $this->setUser($otherstudent);
        self::assertNull($service->my_assessment($version));
        $this->setUser($teacher);
        self::assertCount(1, $service->history($studentid));

        $this->setUser($student);
        $service->save_self($version, 2, [1], true);
        $service->save_self($version, 2, [1], true);
        self::assertSame([manual_assessment::SELF], array_map(
            static fn($result): int => (int)$result->perspective,
            array_values($service->my_history()),
        ));
        $this->setUser($teacher);
        self::assertCount(2, $service->history($studentid));
        $service->release($studentid, $teacherresult);
        $service->release($studentid, $teacherresult);
        $this->setUser($otherstudent);
        self::assertSame([], $service->my_history());
        $this->setUser($student);
        self::assertArrayHasKey($teacherresult, $service->my_history());
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('alreadyclosed', 'mod_cdassessment360'));
        $service->save_self($version, 3, [0], false);
    }

    /**
     * Reject stale forms after a different draft was saved.
     */
    public function test_self_assessment_stale_draft(): void {
        $this->resetAfterTest();
        [, $teacher, $student, , $service] = $this->scenario();
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $this->setUser($student);
        $service->save_self($version, 0, [1], false);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('draftchanged', 'mod_cdassessment360'));
        $service->save_self($version, 0, [2], true);
    }

    /**
     * Reject publication by a student, even for the student's own teacher result.
     */
    public function test_student_cannot_release_teacher_result(): void {
        $this->resetAfterTest();
        [, $teacher, $student, , $service] = $this->scenario();
        $this->setUser($teacher);
        $version = $service->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $subject = (int)$student->id;
        $result = $service->close($version, $subject, [2]);
        $this->setUser($student);
        $this->expectException(\required_capability_exception::class);
        $service->release($subject, $result);
    }

    /**
     * An allocation is scoped to its reviewer and version and is removed by privacy deletion.
     */
    public function test_peer_allocation_visibility_and_privacy(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $service = new peer_allocations($context);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $assignment = $service->assign($version, (int)$student->id, (int)$recipient->id, false, 'Reviewed work.');
        self::assertSame($assignment, $service->assign($version, (int)$student->id, (int)$recipient->id));
        self::assertArrayHasKey($assignment, $service->teaching_allocations());
        $this->setUser($recipient);
        self::assertSame([], $service->my_recipients());
        $contexts = provider::get_contexts_for_userid((int)$recipient->id)->get_contextids();
        self::assertSame([(int)$context->id], array_map('intval', $contexts));
        $this->setUser($student);
        self::assertArrayHasKey($recipient->id, $service->my_recipients());
        self::assertSame('Reviewed work.', $service->reviewer_allocations()[$assignment]->excerpt);
        self::assertSame($assignment, $service->next_review(false));
        $this->setUser($teacher);
        $second = $manual->publish($version, ['Evidence'], [['None', 'Some', 'Strong']]);
        $this->setUser($student);
        self::assertSame([], $service->my_recipients());
        $this->setUser($teacher);
        $service->assign($second, (int)$student->id, (int)$recipient->id);
        $list = new approved_contextlist($recipient, 'mod_cdassessment360', [$context->id]);
        provider::delete_data_for_user($list);
        self::assertSame([], $service->teaching_allocations());
    }

    /**
     * Separate groups require a common group, even for a teacher with broad access.
     */
    public function test_peer_allocation_rejects_different_groups(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario(SEPARATEGROUPS);
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $first = $generator->create_group(['courseid' => $course->id]);
        $second = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $first->id, 'userid' => $student->id]);
        $generator->create_group_member(['groupid' => $second->id, 'userid' => $recipient->id]);
        $this->setUser($teacher);
        self::assertTrue(has_capability('moodle/site:accessallgroups', $context));
        $version = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $service = new peer_allocations($context);
        groups_add_member($first->id, $recipient->id);
        $service->assign($version, (int)$student->id, (int)$recipient->id);
        $this->setUser($student);
        self::assertArrayHasKey($recipient->id, $service->my_recipients());
        groups_remove_member($first->id, $recipient->id);
        self::assertSame([], $service->my_recipients());
        $this->setUser($teacher);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidpeerpair', 'mod_cdassessment360'));
        $service->assign($version, (int)$student->id, (int)$recipient->id);
    }

    /**
     * Contribution reviews require shared membership even when ordinary reviews allow any peer.
     */
    public function test_cooperative_contribution(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario(NOGROUPS);
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $team = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($team->id, $student->id);
        groups_add_member($team->id, $recipient->id);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Collaboration'], [['Limited', 'Regular', 'Consistent']]);
        $service = new peer_allocations($context);
        $ordinary = $service->assign($version, (int)$student->id, (int)$recipient->id);
        $teamreview = $service->assign($version, (int)$student->id, (int)$recipient->id, true);
        self::assertNotSame($ordinary, $teamreview);
        self::assertSame($teamreview, $service->assign($version, (int)$student->id, (int)$recipient->id, true));
        $reviews = new peer_reviews($context);
        $this->setUser($student);
        $reviews->submit($teamreview, 0, [2]);
        $this->setUser($teacher);
        $reviews->moderate($teamreview, 1, peer_reviews::PUBLISHED, 0);
        $this->setUser($recipient);
        self::assertTrue($reviews->received()[0]['contribution']);
        groups_remove_member($team->id, $recipient->id);
        $this->setUser($student);
        self::assertSame([$ordinary], array_keys($service->reviewer_allocations()));
        $this->setUser($teacher);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidpeerpair', 'mod_cdassessment360'));
        $service->assign($version, (int)$student->id, (int)$recipient->id, true);
    }

    /**
     * A return and resubmission preserve the original result and publish only the final revision.
     */
    public function test_peer_moderation_preserves_history(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $allocations = new peer_allocations($context);
        $reviews = new peer_reviews($context);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $peer = $allocations->assign($version, (int)$student->id, (int)$recipient->id);
        $this->setUser($student);
        try {
            $reviews->submit($peer, 0, [1], hash('sha256', 'Old excerpt'));
            self::fail('An obsolete excerpt was accepted.');
        } catch (moodle_exception $e) {
            self::assertSame('peerreviewchanged', $e->errorcode);
        }
        $first = $reviews->submit($peer, 0, [1], hash('sha256', ''));
        self::assertSame($first, $reviews->submit($peer, 0, [1]));
        $this->setUser($recipient);
        self::assertSame([], $reviews->received());
        $this->setUser($teacher);
        try {
            $allocations->assign($version, (int)$student->id, (int)$recipient->id, false, 'Changed after first review');
            self::fail('Submitted evidence was replaced.');
        } catch (moodle_exception $e) {
            self::assertSame('excerptlocked', $e->errorcode);
        }
        $returned = $reviews->moderate($peer, 1, peer_reviews::RETURNED, 2);
        self::assertSame($returned, $reviews->moderate($peer, 1, peer_reviews::RETURNED, 2));
        $this->setUser($student);
        $events = $reviews->reviewer_history($peer);
        self::assertSame(2, (int)$events[0]->reason);
        self::assertFalse(property_exists($events[0], 'actorid'));
        $reviews->submit($peer, 2, [2]);
        $this->setUser($teacher);
        $reviews->moderate($peer, 3, peer_reviews::PUBLISHED, 0);
        self::assertCount(4, $reviews->teacher_history($peer));
        self::assertSame('[1]', $DB->get_field('cdassessment360_peerevent', 'selections', ['id' => $first]));
        $this->setUser($recipient);
        self::assertSame([
            ['revision' => 1, 'roundno' => 1, 'contribution' => false,
                'items' => [['name' => 'Argument', 'descriptor' => 'Supported']]],
        ], $reviews->received());
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidpeerreview', 'mod_cdassessment360'));
        $reviews->reviewer_history($peer);
    }

    /**
     * An excluded review never becomes visible to its recipient, and its actor can be anonymised.
     */
    public function test_peer_exclusion_and_privacy(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $allocations = new peer_allocations($context);
        $reviews = new peer_reviews($context);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $peer = $allocations->assign($version, (int)$student->id, (int)$recipient->id);
        $this->setUser($student);
        $first = $reviews->submit($peer, 0, [1]);
        $this->setUser($teacher);
        $last = $reviews->moderate($peer, 1, peer_reviews::EXCLUDED, 3);
        self::assertSame(3, (int)$reviews->teacher_history($peer)[0]->reason);
        $this->setUser($recipient);
        self::assertSame([], $reviews->received());
        $list = new approved_contextlist($teacher, 'mod_cdassessment360', [$context->id]);
        provider::delete_data_for_user($list);
        self::assertNull($DB->get_field('cdassessment360_peerevent', 'actorid', ['id' => $last]));
        self::assertSame('[1]', $DB->get_field('cdassessment360_peerevent', 'selections', ['id' => $first]));
        $list = new approved_contextlist($recipient, 'mod_cdassessment360', [$context->id]);
        provider::delete_data_for_user($list);
        self::assertFalse($DB->record_exists('cdassessment360_peerevent', ['peerid' => $peer]));
        self::assertFalse($DB->record_exists('cdassessment360_peer', ['id' => $peer]));
    }

    /**
     * Restore a peer review with its original submission and an anonymised decision.
     */
    public function test_peer_review_backup_with_users(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $generator = $this->getDataGenerator();
        $recipient = $generator->create_user();
        $generator->enrol_user($recipient->id, $course->id, 'student');
        $team = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($team->id, $student->id);
        groups_add_member($team->id, $recipient->id);
        $allocations = new peer_allocations($context);
        $reviews = new peer_reviews($context);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Argument'], [['Missing', 'Partial', 'Supported']]);
        $peer = $allocations->assign($version, (int)$student->id, (int)$recipient->id, true, 'Reviewed team contribution.');
        $this->setUser($student);
        $reviews->submit($peer, 0, [2]);
        $this->setUser($teacher);
        $reviews->moderate($peer, 1, peer_reviews::PUBLISHED, 0);
        $list = new approved_contextlist($teacher, 'mod_cdassessment360', [$context->id]);
        provider::delete_data_for_user($list);

        $service = new team_products($context);
        $product = $service->assess($version, (int)$team->id, [1], 'Collective prototype');
        $service->publish($product);
        set_config('enableai', 1, 'mod_cdassessment360');
        $activity = get_coursemodule_from_id('cdassessment360', $context->instanceid);
        $DB->set_field('cdassessment360', 'enableai', 1, ['id' => $activity->instance]);
        $ai = new ai_proposals($context, static fn(): string => json_encode([[
            'criterion' => 0, 'level' => null, 'ref' => null, 'quote' => null,
            'reason' => 'No argument observed.', 'limitation' => 'Only measurements.',
        ]]));
        $runid = $ai->propose($version, bin2hex(random_bytes(16)));
        $ai->review($runid, 0, 'discard');
        $original = $ai->history()[$runid];
        $round = $manual->next_round($version);
        $result = $manual->close($round, $student->id, [1]);
        $manual->release($student->id, $result);
        $manual->issue_grade($student->id, $result);
        $this->setAdminUser();
        $target = $generator->create_module('assign', ['course' => $course->id]);
        $DB->set_field('cdassessment360', 'assignmentcmid', $target->cmid, ['id' => $activity->instance]);
        $CFG->keeptempdirectoriesonbackup = true;
        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
        );
        $backup->get_plan()->get_setting('users')->set_value(true);
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        $destination = $generator->create_course();
        $restore = new \restore_controller(
            $backupid,
            $destination->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING,
        );
        $restore->execute_precheck();
        $restore->execute_plan();
        $restore->destroy();

        $newid = $DB->get_field('cdassessment360', 'id', ['course' => $destination->id], MUST_EXIST);
        $link = $DB->get_field('cdassessment360', 'assignmentcmid', ['id' => $newid]);
        self::assertNotEquals($target->cmid, $link);
        self::assertNotFalse(get_coursemodule_from_id('assign', $link, $destination->id));
        $saved = $DB->get_record('cdassessment360_result', ['assessmentid' => $newid], '*', MUST_EXIST);
        self::assertEquals($teacher->id, $saved->gradeissuer);
        self::assertGreaterThan(0, (int)$saved->gradeissued);
        self::assertEquals(2, $DB->get_field('cdassessment360_rubric', 'roundno', ['id' => $saved->rubricid]));
        $item = gradebook::item($DB->get_record('cdassessment360', ['id' => $newid]));
        self::assertEquals(50, $DB->get_field('grade_grades', 'rawgrade', ['itemid' => $item->id, 'userid' => $student->id]));
        $restoredrun = $DB->get_record('cdassessment360_airun', ['assessmentid' => $newid], '*', MUST_EXIST);
        self::assertSame($original->proposal, $restoredrun->proposal);
        self::assertSame($original->decisions, $restoredrun->decisions);
        self::assertEquals($teacher->id, $restoredrun->ownerid);
        self::assertNotEquals($version, $restoredrun->rubricid);
        self::assertEquals(0, $DB->get_field('cdassessment360', 'enableai', ['id' => $newid]));
        $newteam = $DB->get_record('cdassessment360_team', ['assessmentid' => $newid], '*', MUST_EXIST);
        self::assertNotEquals($team->id, $newteam->groupid);
        self::assertSame('[1]', $newteam->selections);
        self::assertEquals(1, $newteam->published);
        $newcm = get_coursemodule_from_instance('cdassessment360', $newid);
        $newcontext = context_module::instance($newcm->id);
        $restoredfile = (new team_products($newcontext))->file((int)$newteam->id);
        self::assertSame('Collective prototype', $restoredfile->get_content());
        $restored = $DB->get_record('cdassessment360_peer', ['assessmentid' => $newid], '*', MUST_EXIST);
        self::assertSame(1, (int)$restored->contribution);
        self::assertSame('Reviewed team contribution.', $restored->excerpt);
        self::assertNotEquals($peer, $restored->id);
        self::assertEquals($recipient->id, $restored->subjectid);
        $events = array_values($DB->get_records('cdassessment360_peerevent', ['peerid' => $restored->id], 'revision ASC'));
        self::assertCount(2, $events);
        self::assertSame('[2]', $events[0]->selections);
        self::assertEquals($student->id, $events[0]->actorid);
        self::assertSame(peer_reviews::PUBLISHED, (int)$events[1]->state);
        self::assertNull($events[1]->actorid);
    }

    /**
     * A team product and its neutral evidence follow the same publication and membership rules.
     */
    public function test_team_product_access_and_privacy(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario(SEPARATEGROUPS);
        $generator = $this->getDataGenerator();
        $team = $generator->create_group(['courseid' => $course->id]);
        $other = $generator->create_group(['courseid' => $course->id]);
        $outsider = $generator->create_user();
        $generator->enrol_user($outsider->id, $course->id, 'student');
        groups_add_member($team->id, $student->id);
        groups_add_member($other->id, $outsider->id);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Design'], [['Unclear', 'Partial', 'Clear']]);
        $manual->close($version, (int)$student->id, [0]);
        $service = new team_products($context);
        $id = $service->assess($version, (int)$team->id, [2], "Prototype\r\ncomplete");
        self::assertSame($id, $service->assess($version, (int)$team->id, [2], "Prototype\ncomplete"));
        $file = $service->file($id);
        self::assertSame('evidence.txt', $file->get_filename());
        self::assertEmpty($file->get_author());
        self::assertEmpty($file->get_source());
        self::assertEmpty($file->get_userid());
        $this->setUser($student);
        self::assertFalse($service->file($id));
        $this->setUser($teacher);
        $service->publish($id);
        $this->setUser($student);
        self::assertSame("Prototype\ncomplete", $service->file($id)->get_content());
        $this->setUser($outsider);
        self::assertFalse($service->file($id));
        $this->setAdminUser();
        groups_remove_member($team->id, $student->id);
        groups_add_member($team->id, $outsider->id);
        $this->setUser($student);
        self::assertFalse($service->file($id));
        $this->setUser($outsider);
        self::assertArrayHasKey($id, $service->visible());
        $list = new approved_contextlist($teacher, 'mod_cdassessment360', [$context->id]);
        provider::export_user_data($list);
        $path = [get_string('teamproducts', 'mod_cdassessment360'), (string)$id];
        $files = \core_privacy\local\request\writer::with_context($context)->get_files($path);
        self::assertSame("Prototype\ncomplete", $files['evidence.txt']->get_content());
        provider::delete_data_for_user($list);
        self::assertFalse($DB->record_exists('cdassessment360_team', ['id' => $id]));
        $storage = get_file_storage();
        self::assertFalse($storage->file_exists($context->id, 'mod_cdassessment360', 'evidence', $id, '/', 'evidence.txt'));
    }

    /**
     * Evidence checks apply to a restricted teacher, other activities and suspended enrolments.
     */
    public function test_team_file_scope_and_enrolment(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario(SEPARATEGROUPS);
        $generator = $this->getDataGenerator();
        $team = $generator->create_group(['courseid' => $course->id]);
        $other = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($team->id, $student->id);
        $this->setUser($teacher);
        $version = $manual->publish(0, ['Design'], [['Unclear', 'Partial', 'Clear']]);
        $service = new team_products($context);
        $id = $service->assess($version, (int)$team->id, [2], 'Prototype');
        $service->publish($id);

        $this->setAdminUser();
        $othercm = $generator->create_module('cdassessment360', ['course' => $course->id]);
        $elsewhere = new team_products(context_module::instance($othercm->cmid));
        self::assertFalse($elsewhere->file($id));
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/site:accessallgroups', CAP_PROHIBIT, $role, $context->id, true);
        groups_add_member($other->id, $teacher->id);
        $this->setUser($teacher);
        self::assertFalse($service->file($id));
        self::assertArrayNotHasKey($team->id, $service->groups());
        $this->setAdminUser();
        $enrolment = $DB->get_record('enrol', ['enrol' => 'manual', 'courseid' => $course->id], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($enrolment, $student->id, ENROL_USER_SUSPENDED);
        $this->setUser($student);
        self::assertFalse($service->file($id));
    }

    /**
     * Keep zero, missing, published and earlier versions distinct across roles.
     */
    public function test_comparison_versions_and_visibility(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $this->setUser($teacher);
        $v1 = $manual->publish(0, ['Design'], [['Missing', 'Partial', 'Supported']]);
        $closed = $manual->close($v1, (int)$student->id, [2]);
        $this->setUser($student);
        $manual->save_self($v1, 0, [0], false);
        $row = comparison::for_subject($context, (int)$student->id)[$v1]['rows'][0];
        self::assertNull($row['self']);
        self::assertNull($row['teacher']);
        self::assertNull($row['spread']);
        $manual->save_self($v1, 1, [0], true);
        $this->setUser($teacher);
        $row = comparison::for_subject($context, (int)$student->id)[$v1]['rows'][0];
        self::assertSame('closedteacher', $row['teacher']['state']);
        self::assertSame(2, $row['spread']);
        $manual->release((int)$student->id, $closed);
        $v2 = $manual->publish($v1, ['Design'], [['Unclear', 'Explained', 'Replicated']]);
        $this->setUser($student);
        $report = comparison::for_subject($context, (int)$student->id);
        self::assertSame([$v2, $v1], array_keys($report));
        self::assertNull($report[$v2]['rows'][0]['spread']);
        self::assertNull($report[$v2]['rows'][0]['teacher']);
        self::assertSame('Supported', $report[$v1]['rows'][0]['levels'][2]);
        self::assertSame('publishedteacher', $report[$v1]['rows'][0]['teacher']['state']);
        self::assertSame(0, $report[$v1]['rows'][0]['self']['level']);
        $other = $this->getDataGenerator()->create_and_enrol($course);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidsubject', 'mod_cdassessment360'));
        comparison::for_subject($context, (int)$other->id);
    }

    /**
     * Average only published ordinary reviews and compare their mean as one perspective.
     */
    public function test_comparison_peer_aggregation(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $context, $manual] = $this->scenario();
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($group->id, $student->id);
        $this->setUser($teacher);
        $v1 = $manual->publish(0, ['Design', 'Evidence'], [
            ['Missing', 'Partial', 'Supported'], ['Absent', 'Limited', 'Clear'],
        ]);
        $manual->close($v1, (int)$student->id, [2, 0]);
        $service = new peer_allocations($context);
        $reviews = new peer_reviews($context);
        $states = [peer_reviews::PUBLISHED, peer_reviews::PUBLISHED, peer_reviews::EXCLUDED, peer_reviews::RETURNED];
        foreach ($states as $i => $state) {
            $this->setAdminUser();
            $reviewer = $generator->create_and_enrol($course);
            groups_add_member($group->id, $reviewer->id);
            $this->setUser($teacher);
            $id = $service->assign($v1, (int)$reviewer->id, (int)$student->id);
            $this->setUser($reviewer);
            $reviews->submit($id, 0, [$i === 0 ? 0 : 1, 2]);
            $this->setUser($teacher);
            $reviews->moderate($id, 1, $state, $state === peer_reviews::PUBLISHED ? 0 : 1);
        }
        $id = $service->assign($v1, (int)$reviewer->id, (int)$student->id, true);
        $this->setUser($reviewer);
        $reviews->submit($id, 0, [2, 0]);
        $this->setUser($teacher);
        $reviews->moderate($id, 1, peer_reviews::PUBLISHED, 0);
        $report = comparison::for_subject($context, (int)$student->id);
        self::assertSame($report, comparison::for_subject($context, (int)$student->id));
        $row = $report[$v1]['rows'][0];
        $evidence = $report[$v1]['rows'][1];
        self::assertSame('Evidence', $evidence['name']);
        self::assertEquals(2, $evidence['peer']['mean']);
        self::assertEquals(2, $evidence['spread']);
        self::assertEquals(0, $evidence['contribution']['mean']);
        self::assertSame(2, $row['peer']['count']);
        self::assertSame(0.5, $row['peer']['mean']);
        self::assertSame(1.5, $row['spread']);
        self::assertSame(1, $row['contribution']['count']);
        self::assertEquals(2, $row['contribution']['mean']);
        $this->setUser($student);
        self::assertNull(comparison::for_subject($context, (int)$student->id)[$v1]['rows'][0]['spread']);
    }

    /**
     * An evaluator restricted to a separate group cannot read another group's comparison.
     */
    public function test_comparison_separate_groups(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $context] = $this->scenario(SEPARATEGROUPS);
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/site:accessallgroups', CAP_PROHIBIT, $role, $context->id, true);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        groups_add_member($group->id, $teacher->id);
        $this->setUser($teacher);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidsubject', 'mod_cdassessment360'));
        comparison::for_subject($context, (int)$student->id);
    }

    /**
     * Prepare one activity with standard teacher and student roles.
     *
     * @param int $groupmode Forced course group mode
     * @return array
     */
    private function scenario(int $groupmode = NOGROUPS): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => $groupmode, 'groupmodeforce' => 1]);
        $teacher = $generator->create_user();
        $student = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $generator->enrol_user($student->id, $course->id, 'student');
        $activity = $generator->create_module('cdassessment360', ['course' => $course->id]);
        $context = context_module::instance($activity->cmid);
        return [$course, $teacher, $student, $context, new manual_assessment($context)];
    }
}
