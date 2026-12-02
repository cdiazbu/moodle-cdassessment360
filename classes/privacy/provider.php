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
 * Personal data inventory and lifecycle.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360\privacy;

use context_module;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Export or remove closed assessments associated with a student or evaluator.
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var array Tables with assessment participants in subjectid and evaluatorid. */
    private const PARTICIPANT_TABLES = ['cdassessment360_result', 'cdassessment360_peer'];

    /**
     * Declare stored personal data.
     *
     * @param collection $collection Metadata
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table('cdassessment360_result', [
            'subjectid' => 'privacy:metadata:result:subjectid',
            'evaluatorid' => 'privacy:metadata:result:evaluatorid',
            'gradeissued' => 'privacy:metadata:result:gradeissued',
            'gradeissuer' => 'privacy:metadata:result:gradeissuer',
            'selections' => 'privacy:metadata:result:selections',
            'perspective' => 'privacy:metadata:result:perspective',
            'state' => 'privacy:metadata:result:state',
            'timecreated' => 'privacy:metadata:result:timecreated',
        ], 'privacy:metadata:result')->add_database_table('cdassessment360_peer', [
            'subjectid' => 'privacy:metadata:result:subjectid',
            'evaluatorid' => 'privacy:metadata:result:evaluatorid',
            'contribution' => 'privacy:metadata:peer:contribution',
            'excerpt' => 'peerexcerpt',
            'timecreated' => 'privacy:metadata:peer:timecreated',
        ], 'privacy:metadata:peer')->add_database_table('cdassessment360_peerevent', [
            'actorid' => 'privacy:metadata:peerevent:actorid',
            'state' => 'privacy:metadata:result:state',
            'selections' => 'privacy:metadata:result:selections',
            'reason' => 'privacy:metadata:peerevent:reason',
            'timecreated' => 'privacy:metadata:peerevent:timecreated',
        ], 'privacy:metadata:peerevent')->add_database_table('cdassessment360_team', [
            'groupid' => 'privacy:metadata:team:groupid',
            'evaluatorid' => 'privacy:metadata:result:evaluatorid',
            'selections' => 'privacy:metadata:result:selections',
            'published' => 'privacy:metadata:result:state',
        ], 'privacy:metadata:team')->add_database_table('cdassessment360_airun', [
            'ownerid' => 'privacy:metadata:result:evaluatorid',
            'timecreated' => 'privacy:metadata:result:timecreated',
            'proposal' => 'privacy:metadata:airun:proposal',
            'decisions' => 'privacy:metadata:airun:decisions',
            'status' => 'privacy:metadata:result:state',
        ], 'privacy:metadata:airun')->link_subsystem('core_files', 'privacy:metadata:team')
            ->link_subsystem('core_grades', 'privacy:metadata:core_grades')
            ->link_subsystem('core_ai', 'privacy:metadata:core_ai');
    }

    /**
     * Find activity contexts in which the user appears.
     *
     * @param int $userid User ID
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        foreach (self::PARTICIPANT_TABLES as $table) {
            $issuer = $table === 'cdassessment360_result' ? ' OR r.gradeissuer = :issuer' : '';
            $extra = $issuer ? ['issuer' => $userid] : [];
            $list->add_from_sql(
                "SELECT c.id
               FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid
               JOIN {modules} m ON m.id = cm.module AND m.name = :component
               JOIN {{$table}} r ON r.assessmentid = cm.instance
              WHERE c.contextlevel = :level AND (r.subjectid = :subjectid OR r.evaluatorid = :evaluatorid $issuer)",
                ['component' => 'cdassessment360', 'level' => CONTEXT_MODULE, 'subjectid' => $userid,
                    'evaluatorid' => $userid] + $extra,
            );
        }
        $list->add_from_sql(
            "SELECT c.id
               FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid
               JOIN {modules} m ON m.id = cm.module AND m.name = :component
               JOIN {cdassessment360_peer} p ON p.assessmentid = cm.instance
               JOIN {cdassessment360_peerevent} e ON e.peerid = p.id
              WHERE c.contextlevel = :level AND e.actorid = :actor",
            ['component' => 'cdassessment360', 'level' => CONTEXT_MODULE, 'actor' => $userid],
        );
        $list->add_from_sql(
            "SELECT c.id FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid
               JOIN {modules} m ON m.id = cm.module AND m.name = :component
               JOIN {cdassessment360_team} t ON t.assessmentid = cm.instance
              WHERE c.contextlevel = :level AND t.evaluatorid = :actor",
            ['component' => 'cdassessment360', 'level' => CONTEXT_MODULE, 'actor' => $userid],
        );
        $list->add_from_sql(
            "SELECT c.id FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid
               JOIN {modules} m ON m.id = cm.module AND m.name = :component
               JOIN {cdassessment360_airun} a ON a.assessmentid = cm.instance
              WHERE c.contextlevel = :level AND a.ownerid = :owner",
            ['component' => 'cdassessment360', 'level' => CONTEXT_MODULE, 'owner' => $userid],
        );
        return $list;
    }

    /**
     * List users whose data was recorded in one activity.
     *
     * @param userlist $userlist Target context and list
     */
    public static function get_users_in_context(userlist $userlist): void {
        $instance = self::instance_id($userlist->get_context());
        if (!$instance) {
            return;
        }
        foreach (self::PARTICIPANT_TABLES as $table) {
            foreach (['subjectid', 'evaluatorid'] as $field) {
                $userlist->add_from_sql(
                    $field,
                    "SELECT $field FROM {{$table}} WHERE assessmentid = :id",
                    ['id' => $instance],
                );
            }
        }
        $userlist->add_from_sql(
            'gradeissuer',
            'SELECT gradeissuer FROM {cdassessment360_result} WHERE assessmentid = :id AND gradeissuer IS NOT NULL',
            ['id' => $instance],
        );
        $userlist->add_from_sql(
            'ownerid',
            'SELECT ownerid FROM {cdassessment360_airun} WHERE assessmentid = :id',
            ['id' => $instance],
        );
        $userlist->add_from_sql(
            'evaluatorid',
            'SELECT evaluatorid FROM {cdassessment360_team} WHERE assessmentid = :id',
            ['id' => $instance],
        );
        $userlist->add_from_sql(
            'actorid',
            "SELECT e.actorid
               FROM {cdassessment360_peerevent} e
               JOIN {cdassessment360_peer} p ON p.id = e.peerid
              WHERE p.assessmentid = :id AND e.actorid IS NOT NULL",
            ['id' => $instance],
        );
    }

    /**
     * Export each approved evaluation with its original descriptors.
     *
     * @param approved_contextlist $contextlist Approved contexts
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $id = self::instance_id($context);
            if (!$id) {
                continue;
            }
            $runs = $DB->get_records('cdassessment360_airun', ['assessmentid' => $id, 'ownerid' => $userid]);
            foreach ($runs as $run) {
                $path = [get_string('aiproposals', 'mod_cdassessment360'), (string)$run->id];
                unset($run->requestkey);
                writer::with_context($context)->export_data($path, $run);
            }
            $results = $DB->get_records_select(
                'cdassessment360_result',
                'assessmentid = :id AND (subjectid = :subject OR evaluatorid = :evaluator OR gradeissuer = :issuer)',
                ['id' => $id, 'subject' => $userid, 'evaluator' => $userid, 'issuer' => $userid],
                'id ASC',
            );
            foreach ($results as $result) {
                $rubric = $DB->get_record(
                    'cdassessment360_rubric',
                    ['id' => $result->rubricid, 'assessmentid' => $id],
                    '*',
                    MUST_EXIST,
                );
                $data = (object)[
                    'version' => $rubric->revision,
                    'round' => $rubric->roundno,
                    'gradeissued' => $result->gradeissued
                        ? \core_privacy\local\request\transform::datetime($result->gradeissued) : null,
                    'issuedbyme' => (int)$result->gradeissuer === (int)$userid,
                    'criteria' => json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR),
                    'levels' => json_decode($result->selections, true, flags: JSON_THROW_ON_ERROR),
                    'perspective' => $result->perspective,
                    'state' => $result->state,
                    'assessed' => (int)$result->subjectid === (int)$userid,
                    'evaluated' => (int)$result->evaluatorid === (int)$userid,
                    'timeclosed' => \core_privacy\local\request\transform::datetime($result->timecreated),
                ];
                writer::with_context($context)->export_data(
                    [get_string('history', 'mod_cdassessment360'), (string)$result->id],
                    $data,
                );
            }
            $allocations = $DB->get_records_sql(
                "SELECT p.id, p.subjectid, p.evaluatorid, p.timecreated, p.contribution, p.excerpt, r.revision, r.roundno
                   FROM {cdassessment360_peer} p
                   JOIN {cdassessment360_rubric} r ON r.id = p.rubricid AND r.assessmentid = p.assessmentid
                  WHERE p.assessmentid = :id AND (p.subjectid = :subject OR p.evaluatorid = :evaluator)
               ORDER BY p.id",
                ['id' => $id, 'subject' => $userid, 'evaluator' => $userid],
            );
            $number = 0;
            foreach ($allocations as $allocation) {
                writer::with_context($context)->export_data(
                    [get_string('peerallocations', 'mod_cdassessment360'), (string)(++$number)],
                    (object)[
                        'version' => $allocation->revision,
                        'round' => $allocation->roundno,
                        'contribution' => (bool)$allocation->contribution,
                        'excerpt' => $allocation->excerpt,
                        'recipient' => (int)$allocation->subjectid === (int)$userid,
                        'reviewer' => (int)$allocation->evaluatorid === (int)$userid,
                        'assigned' => \core_privacy\local\request\transform::datetime($allocation->timecreated),
                    ],
                );
            }
            $teams = $DB->get_records('cdassessment360_team', ['assessmentid' => $id, 'evaluatorid' => $userid]);
            foreach ($teams as $team) {
                $path = [get_string('teamproducts', 'mod_cdassessment360'), (string)$team->id];
                writer::with_context($context)->export_data($path, (object)[
                    'groupid' => $team->groupid, 'rubricid' => $team->rubricid,
                    'selections' => json_decode($team->selections), 'published' => (bool)$team->published,
                ])->export_area_files($path, 'mod_cdassessment360', 'evidence', $team->id);
            }
            self::export_peer_events($context, $id, (int)$userid);
        }
    }

    /**
     * Export the user's own actions and peer results addressed to them without counterparty identities.
     *
     * @param context_module $context Approved activity context
     * @param int $id Activity instance ID
     * @param int $userid Data subject
     */
    private static function export_peer_events(context_module $context, int $id, int $userid): void {
        global $DB;
        $events = $DB->get_records_sql(
            'SELECT e.id, e.state, e.reason, e.selections, e.actorid, e.timecreated,
                    p.contribution, r.revision AS rubricversion, r.roundno, r.definition
               FROM {cdassessment360_peerevent} e
               JOIN {cdassessment360_peer} p ON p.id = e.peerid
               JOIN {cdassessment360_rubric} r ON r.id = p.rubricid AND r.assessmentid = p.assessmentid
              WHERE p.assessmentid = :id AND (
                    e.actorid = :actor OR p.evaluatorid = :reviewer OR (
                        p.subjectid = :subject AND EXISTS (
                            SELECT 1 FROM {cdassessment360_peerevent} published
                             WHERE published.peerid = p.id AND published.state = :published
                               AND (published.revision = e.revision OR published.revision = e.revision + 1)
                        )
                    )
              )
           ORDER BY e.id',
            [
                'id' => $id, 'actor' => $userid, 'reviewer' => $userid, 'subject' => $userid,
                'published' => \mod_cdassessment360\peer_reviews::PUBLISHED,
            ],
        );
        $number = 0;
        foreach ($events as $event) {
            $ownaction = (int)$event->actorid === $userid;
            writer::with_context($context)->export_data(
                [get_string('peerreviewdetail', 'mod_cdassessment360'), (string)(++$number)],
                (object)[
                    'version' => $event->rubricversion,
                    'round' => $event->roundno,
                    'contribution' => (bool)$event->contribution,
                    'state' => $event->state,
                    'reason' => $event->reason,
                    'own_action' => $ownaction,
                    'items' => $event->selections === null ? [] : \mod_cdassessment360\peer_reviews::selected_descriptors(
                        json_decode($event->definition, true, flags: JSON_THROW_ON_ERROR),
                        $event->selections,
                    ),
                    'time' => $ownaction ? \core_privacy\local\request\transform::datetime($event->timecreated) : null,
                ],
            );
        }
    }

    /**
     * Remove all personal assessment records in one approved context.
     *
     * @param \context $context Approved context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        $id = self::instance_id($context);
        if ($id) {
            self::write($id, function () use ($DB, $id, $context): void {
                get_file_storage()->delete_area_files($context->id, 'mod_cdassessment360', 'evidence');
                $DB->delete_records('cdassessment360_airun', ['assessmentid' => $id]);
                $DB->delete_records('cdassessment360_team', ['assessmentid' => $id]);
                $DB->delete_records_subquery(
                    'cdassessment360_peerevent',
                    'peerid',
                    'id',
                    'SELECT id FROM {cdassessment360_peer} WHERE assessmentid = :id',
                    ['id' => $id],
                );
                foreach (self::PARTICIPANT_TABLES as $table) {
                    $DB->delete_records($table, ['assessmentid' => $id]);
                }
            });
        }
    }

    /**
     * Remove one user's personal data in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_for_ids($context, [$contextlist->get_user()->id]);
        }
    }

    /**
     * Remove records involving any approved user within the approved context.
     *
     * @param approved_userlist $userlist Approved users
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::delete_for_ids($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Delete records in which a selected user was the subject or evaluator.
     *
     * @param \context $context Activity context
     * @param array $ids Approved users
     */
    private static function delete_for_ids(\context $context, array $ids): void {
        global $DB;
        $id = self::instance_id($context);
        if (!$id || !$ids) {
            return;
        }
        [$subjectsql, $subjects] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 's');
        [$evaluatorsql, $evaluators] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'e');
        $params = ['id' => $id] + $subjects + $evaluators;
        [$actorsql, $actors] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'a');
        self::write($id, function () use ($DB, $context, $id, $subjectsql, $evaluatorsql, $params, $actorsql, $actors): void {
            $scope = "assessmentid = :id AND evaluatorid $actorsql";
            $teamparams = ['id' => $id] + $actors;
            $DB->delete_records_select('cdassessment360_airun', "assessmentid = :id AND ownerid $actorsql", $teamparams);
            $issuerscope = "assessmentid = :id AND gradeissuer $actorsql";
            $DB->set_field_select('cdassessment360_result', 'gradeissuer', null, $issuerscope, $teamparams);
            $teams = $DB->get_records_select('cdassessment360_team', $scope, $teamparams, '', 'id');
            foreach ($teams as $team) {
                get_file_storage()->delete_area_files($context->id, 'mod_cdassessment360', 'evidence', $team->id);
            }
            $DB->delete_records_select('cdassessment360_team', $scope, $teamparams);
            $DB->delete_records_subquery(
                'cdassessment360_peerevent',
                'peerid',
                'id',
                "SELECT p.id FROM {cdassessment360_peer} p
                  WHERE p.assessmentid = :id AND (p.subjectid $subjectsql OR p.evaluatorid $evaluatorsql)",
                $params,
            );
            $DB->set_field_select(
                'cdassessment360_peerevent',
                'actorid',
                null,
                "actorid $actorsql AND peerid IN (SELECT id FROM {cdassessment360_peer} WHERE assessmentid = :activity)",
                ['activity' => $id] + $actors,
            );
            foreach (self::PARTICIPANT_TABLES as $table) {
                $DB->delete_records_select(
                    $table,
                    "assessmentid = :id AND (subjectid $subjectsql OR evaluatorid $evaluatorsql)",
                    $params,
                );
            }
        });
    }

    /**
     * Apply a privacy deletion atomically and serialise it with submissions.
     *
     * @param int $id Activity instance
     * @param callable $operation Deletion for approved users and context
     */
    private static function write(int $id, callable $operation): void {
        global $DB;
        $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
        $lock = $factory->get_lock((string)$id, 10);
        if (!$lock) {
            throw new \moodle_exception('busy', 'mod_cdassessment360');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $operation();
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Scope Privacy API operations to this activity type.
     *
     * @param \context $context Input context
     * @return int
     */
    private static function instance_id(\context $context): int {
        if (!$context instanceof context_module) {
            return 0;
        }
        $cm = get_coursemodule_from_id('cdassessment360', $context->instanceid);
        return (int)($cm->instance ?? 0);
    }
}
