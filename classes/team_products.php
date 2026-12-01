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
 * Collective product assessments and access to their evidence.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use moodle_exception;

/**
 * Store immutable collective assessments and check current group access on each read.
 */
final class team_products {
    /** @var int Maximum evidence size in bytes. */
    public const MAX_BYTES = 65536;

    /** @var context_module Module context. */
    private readonly context_module $context;

    /**
     * Bind assessments to one activity.
     *
     * @param context_module $context Module context
     */
    public function __construct(context_module $context) {
        $this->context = $context;
    }

    /**
     * Resolve participating groups in this activity's grouping for the current user.
     *
     * @return array Groups indexed by ID
     */
    public function groups(): array {
        global $USER;
        $cm = get_fast_modinfo($this->context->get_course_context()->instanceid)->get_cm($this->context->instanceid);
        if (!has_capability('mod/cdassessment360:view', $this->context)) {
            return [];
        }
        $teacher = has_capability('mod/cdassessment360:evaluate', $this->context);
        if (!$teacher && !(new manual_assessment($this->context))->can_self_assess()) {
            return [];
        }
        $all = $teacher && (groups_get_activity_groupmode($cm) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', $this->context));
        return groups_get_all_groups($cm->course, $all ? 0 : $USER->id, $cm->groupingid, 'g.id, g.name', false, true);
    }

    /**
     * Fetch visible assessments, including earlier rubric versions.
     *
     * @param int|null $itemid Restrict to the requested item for a direct download
     * @return array
     */
    public function visible(?int $itemid = null): array {
        global $DB;
        $groups = $this->groups();
        if (!$groups) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($groups), SQL_PARAMS_NAMED);
        $params['cmid'] = $this->context->instanceid;
        $conditions = '';
        if (!has_capability('mod/cdassessment360:evaluate', $this->context)) {
            $conditions .= ' AND t.published = 1';
        }
        if ($itemid !== null) {
            $conditions .= ' AND t.id = :itemid';
            $params['itemid'] = $itemid;
        }
        return $DB->get_records_sql(
            "SELECT t.id, t.groupid, t.rubricid, t.selections, t.published, r.revision, r.roundno, r.definition
               FROM {cdassessment360_team} t
               JOIN {course_modules} cm ON cm.instance = t.assessmentid AND cm.id = :cmid
               JOIN {cdassessment360_rubric} r ON r.id = t.rubricid AND r.assessmentid = t.assessmentid
              WHERE t.groupid $insql $conditions
           ORDER BY r.revision DESC, r.roundno DESC, t.id",
            $params,
        );
    }

    /**
     * Save reviewed plain text under a neutral filename with no uploader or original metadata.
     *
     * @param int $rubricid Rubric shown to the teacher
     * @param int $groupid Team being assessed
     * @param array $selections Selected levels
     * @param string $text Reviewed UTF-8 evidence
     * @return int Assessment ID
     */
    public function assess(int $rubricid, int $groupid, array $selections, string $text): int {
        global $DB, $USER;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        if (
            strlen($text) > self::MAX_BYTES || trim($text) === '' || !mb_check_encoding($text, 'UTF-8')
            || preg_match('/[\x00-\x08\x0b-\x1f\x7f]/', $text)
        ) {
            throw new moodle_exception('invalidevidence', 'mod_cdassessment360');
        }
        $cm = get_coursemodule_from_id('cdassessment360', $this->context->instanceid, 0, false, MUST_EXIST);
        $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
        $lock = $factory->get_lock((string)$cm->instance, 10);
        if (!$lock) {
            throw new moodle_exception('busy', 'mod_cdassessment360');
        }
        try {
            if (!isset($this->groups()[$groupid])) {
                throw new moodle_exception('invalidteam', 'mod_cdassessment360');
            }
            $rubric = (new manual_assessment($this->context))->current_rubric();
            if (!$rubric || (int)$rubric->id !== $rubricid) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            manual_assessment::validate_selections(json_decode($rubric->definition, true), $selections, false);
            $key = ['assessmentid' => $cm->instance, 'rubricid' => $rubricid, 'groupid' => $groupid];
            $levels = json_encode($selections, JSON_THROW_ON_ERROR);
            $previous = $DB->get_record('cdassessment360_team', $key);
            if ($previous) {
                $file = $this->file((int)$previous->id);
                if (
                    $previous->evaluatorid == $USER->id && $levels === $previous->selections && $file
                    && $file->get_content() === $text
                ) {
                    return (int)$previous->id;
                }
                throw new moodle_exception('alreadyclosed', 'mod_cdassessment360');
            }
            $transaction = $DB->start_delegated_transaction();
            try {
                $id = $DB->insert_record('cdassessment360_team', $key + [
                    'evaluatorid' => $USER->id, 'selections' => $levels, 'published' => 0,
                ]);
                get_file_storage()->create_file_from_string([
                    'contextid' => $this->context->id, 'component' => 'mod_cdassessment360', 'filearea' => 'evidence',
                    'itemid' => $id, 'filepath' => '/', 'filename' => 'evidence.txt', 'mimetype' => 'text/plain',
                ], $text);
                $transaction->allow_commit();
                return $id;
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Publish an assessed product to its current team.
     *
     * @param int $id Assessment ID
     */
    public function publish(int $id): void {
        global $DB;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        if (!$this->visible($id)) {
            throw new moodle_exception('invalidteam', 'mod_cdassessment360');
        }
        $DB->set_field('cdassessment360_team', 'published', 1, ['id' => $id]);
    }

    /**
     * Resolve the canonical evidence after checking the user, activity, group and publication.
     *
     * @param int $id Assessment ID
     * @return \stored_file|false
     */
    public function file(int $id): \stored_file|false {
        if (!$this->visible($id)) {
            return false;
        }
        return get_file_storage()->get_file($this->context->id, 'mod_cdassessment360', 'evidence', $id, '/', 'evidence.txt');
    }
}
