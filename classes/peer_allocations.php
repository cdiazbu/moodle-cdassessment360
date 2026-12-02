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
 * Manual peer allocation service.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use moodle_exception;

/**
 * Manage and read manual peer allocations within one activity.
 */
final class peer_allocations {
    /** @var context_module Activity context. */
    private readonly context_module $context;

    /** @var manual_assessment Shared rubric and enrolment rules. */
    private readonly manual_assessment $manual;

    /**
     * Bind the service to a single course module.
     *
     * @param context_module $context Activity context
     */
    public function __construct(context_module $context) {
        $this->context = $context;
        $this->manual = new manual_assessment($context);
    }

    /**
     * Create the requested allocation on the active version.
     *
     * @param int $rubricid Version shown in the form
     * @param int $reviewerid Reviewing student
     * @param int $subjectid Assessed student
     * @param bool $contribution Assess an individual contribution within a shared group
     * @param string $excerpt Teacher-selected plain text shown with this allocation
     * @return int Allocation ID
     */
    public function assign(
        int $rubricid,
        int $reviewerid,
        int $subjectid,
        bool $contribution = false,
        string $excerpt = '',
    ): int {
        global $DB;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $cm = $this->course_module();
        $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
        $lock = $factory->get_lock((string)$cm->instance, 10);
        if (!$lock) {
            throw new moodle_exception('busy', 'mod_cdassessment360');
        }
        try {
            $rubric = $this->manual->current_rubric();
            if (!$rubric || (int)$rubric->id !== $rubricid) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            $students = $this->manual->subjects();
            if (
                $reviewerid === $subjectid || !isset($students[$reviewerid], $students[$subjectid])
                || !$this->in_same_group($cm, $reviewerid, $subjectid, $contribution)
            ) {
                throw new moodle_exception('invalidpeerpair', 'mod_cdassessment360');
            }
            $key = [
                'assessmentid' => $cm->instance, 'rubricid' => $rubricid,
                'evaluatorid' => $reviewerid, 'subjectid' => $subjectid, 'contribution' => (int)$contribution,
            ];
            $excerpt = trim($excerpt);
            if (\core_text::strlen($excerpt) > 8000) {
                throw new moodle_exception('excerpttoolong', 'mod_cdassessment360');
            }
            $existing = $DB->get_record('cdassessment360_peer', $key, 'id, excerpt');
            if ($existing) {
                if ($excerpt !== '' && $excerpt !== $existing->excerpt) {
                    if ($DB->record_exists('cdassessment360_peerevent', ['peerid' => $existing->id])) {
                        throw new moodle_exception('excerptlocked', 'mod_cdassessment360');
                    }
                    $DB->set_field('cdassessment360_peer', 'excerpt', $excerpt, ['id' => $existing->id]);
                }
                return (int)$existing->id;
            }
            return $DB->insert_record('cdassessment360_peer', (object)($key + [
                'timecreated' => time(), 'excerpt' => $excerpt === '' ? null : $excerpt,
            ]));
        } finally {
            $lock->release();
        }
    }

    /**
     * List allocations that the teacher is allowed to manage in the active version.
     *
     * @return array
     */
    public function teaching_allocations(): array {
        global $DB;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $students = $this->manual->subjects();
        $cm = $this->course_module();
        $rubric = $this->manual->current_rubric();
        if (!$rubric) {
            return [];
        }
        $records = $DB->get_records('cdassessment360_peer', [
            'assessmentid' => $cm->instance, 'rubricid' => $rubric->id,
        ], 'id ASC');
        return array_filter($records, fn($record) =>
            isset($students[$record->evaluatorid], $students[$record->subjectid])
            && $this->in_same_group($cm, (int)$record->evaluatorid, (int)$record->subjectid, (bool)$record->contribution));
    }

    /**
     * List recipients assigned to the student in the current session.
     *
     * @return array Assigned user records, visible to the reviewer only
     */
    public function my_recipients(): array {
        $recipients = [];
        foreach ($this->reviewer_allocations() as $record) {
            $subjectid = (int)$record->subjectid;
            $recipients[$subjectid] = \core_user::get_user($subjectid, '*', MUST_EXIST);
        }
        return $recipients;
    }

    /**
     * Resolve the student's current assignments after rechecking enrolment and group membership.
     *
     * @return array
     */
    public function reviewer_allocations(): array {
        global $DB, $USER;
        if (!$this->manual->can_self_assess()) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        $cm = $this->course_module();
        $rubric = $this->manual->current_rubric();
        if (!$rubric) {
            return [];
        }
        $records = $DB->get_records('cdassessment360_peer', [
            'assessmentid' => $cm->instance, 'rubricid' => $rubric->id, 'evaluatorid' => $USER->id,
        ], 'id ASC');
        return array_filter($records, fn($record) =>
            is_enrolled($this->context, (int)$record->subjectid, 'mod/cdassessment360:besubject', true)
            && $this->in_same_group($cm, (int)$USER->id, (int)$record->subjectid, (bool)$record->contribution));
    }

    /**
     * Find the first accessible review awaiting this user's action.
     *
     * @param bool $teacher Look for a submission to moderate
     * @return int Allocation id, or zero when there is no pending review
     */
    public function next_review(bool $teacher): int {
        global $DB;
        $allocations = $teacher ? $this->teaching_allocations() : $this->reviewer_allocations();
        if (!$allocations) {
            return 0;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($allocations));
        $states = $DB->get_records_sql_menu(
            "SELECT e.peerid, e.state
               FROM {cdassessment360_peerevent} e
              WHERE e.peerid $insql
                AND NOT EXISTS (SELECT 1 FROM {cdassessment360_peerevent} newer
                                 WHERE newer.peerid = e.peerid AND newer.revision > e.revision)",
            $params,
        );
        foreach ($allocations as $allocation) {
            $state = (int)($states[$allocation->id] ?? 0);
            if ($teacher ? $state === peer_reviews::SUBMITTED : in_array($state, [0, peer_reviews::RETURNED], true)) {
                return (int)$allocation->id;
            }
        }
        return 0;
    }

    /**
     * Resolve visible groups using the activity's configured grouping.
     *
     * @param \cm_info $cm Activity
     * @param int $reviewerid Reviewer ID
     * @param int $subjectid Recipient ID
     * @param bool $contribution Whether group membership is required in every group mode
     * @return bool
     */
    private function in_same_group(\cm_info $cm, int $reviewerid, int $subjectid, bool $contribution): bool {
        if (!$contribution && groups_get_activity_groupmode($cm) != SEPARATEGROUPS) {
            return true;
        }
        $reviewergroups = groups_get_all_groups($cm->course, $reviewerid, $cm->groupingid, 'g.id', false, true);
        $subjectgroups = groups_get_all_groups($cm->course, $subjectid, $cm->groupingid, 'g.id', false, true);
        return (bool)array_intersect_key($reviewergroups, $subjectgroups);
    }

    /**
     * Get the course module from the trusted context.
     *
     * @return \cm_info
     */
    private function course_module(): \cm_info {
        return get_fast_modinfo($this->context->get_course_context()->instanceid)->get_cm($this->context->instanceid);
    }
}
