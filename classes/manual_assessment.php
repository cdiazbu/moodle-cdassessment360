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
 * Manual assessment service.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use moodle_exception;
use stdClass;

/**
 * Publish rubric versions and record final teacher assessments.
 */
final class manual_assessment {
    /** @var int Number of rubric rows offered by the editor. */
    public const ROWS = 6;

    /** @var int Number of achievement levels per criterion. */
    public const LEVELS = 3;

    /** @var context_module Context for all reads and writes. */
    private readonly context_module $context;

    /**
     * Bind all operations to a single course module context.
     *
     * @param context_module $context Activity context
     */
    public function __construct(context_module $context) {
        $this->context = $context;
    }

    /**
     * Resolve the underlying activity from the trusted context.
     *
     * @return int
     */
    private function instance_id(): int {
        $cm = get_coursemodule_from_id('cdassessment360', $this->context->instanceid, 0, false, MUST_EXIST);
        return (int)$cm->instance;
    }

    /**
     * Return the current immutable definition.
     *
     * @return stdClass|null
     */
    public function current_rubric(): ?stdClass {
        global $DB;
        require_capability('mod/cdassessment360:view', $this->context);
        $records = $DB->get_records(
            'cdassessment360_rubric',
            ['assessmentid' => $this->instance_id()],
            'revision DESC',
            '*',
            0,
            1,
        );
        return $records ? reset($records) : null;
    }

    /**
     * Normalize a rubric from editor fields.
     *
     * @param array $names Criterion names
     * @param array $descriptions Level descriptions, indexed by row then level
     * @return array
     */
    public static function normalize(array $names, array $descriptions): array {
        $criteria = [];
        foreach (range(0, self::ROWS - 1) as $row) {
            $name = trim(clean_param($names[$row] ?? '', PARAM_TEXT));
            $levels = [];
            foreach (range(0, self::LEVELS - 1) as $level) {
                $levels[] = trim(clean_param($descriptions[$row][$level] ?? '', PARAM_TEXT));
            }
            if (
                $name === '' && !array_filter($levels, static fn($value) => $value !== '')) {
                continue;
            }
            if (
                $name === '' || \core_text::strlen($name) > 100 || in_array('', $levels, true)
                || count(array_unique($levels)) !== self::LEVELS
                || max(array_map([\core_text::class, 'strlen'], $levels)) > 500
            ) {
                throw new moodle_exception('invalidrubric', 'mod_cdassessment360');
            }
            $criteria[] = ['name' => $name, 'levels' => $levels];
        }
        if (!$criteria || count(array_unique(array_column($criteria, 'name'))) !== count($criteria)) {
            throw new moodle_exception('invalidrubric', 'mod_cdassessment360');
        }
        return $criteria;
    }

    /**
     * Publish a new version from the selected base.
     *
     * @param int $base Version ID shown in the editor, or 0 for the first version
     * @param array $names Criterion names
     * @param array $descriptions Level descriptions
     * @return int Version ID
     */
    public function publish(int $base, array $names, array $descriptions): int {
        global $DB;
        require_capability('mod/cdassessment360:managerubric', $this->context);
        $definition = json_encode(self::normalize($names, $descriptions), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $this->write(function (int $instanceid) use ($DB, $base, $definition): int {
            $current = $this->current_rubric();
            if ($current && $current->definition === $definition) {
                return (int)$current->id;
            }
            if ((int)($current->id ?? 0) !== $base) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            return $DB->insert_record('cdassessment360_rubric', (object)[
                'assessmentid' => $instanceid,
                'revision' => ($current->revision ?? 0) + 1,
                'definition' => $definition,
                'timecreated' => time(),
            ]);
        });
    }

    /**
     * Find active student subjects within the evaluator's group scope.
     *
     * @return array User records indexed by ID
     */
    public function subjects(): array {
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $cm = get_fast_modinfo($this->context->get_course_context()->instanceid)->get_cm($this->context->instanceid);
        $groups = groups_get_activity_groupmode($cm) == SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', $this->context)
            ? array_keys(groups_get_activity_allowed_groups($cm))
            : [0];
        $users = [];
        foreach ($groups as $groupid) {
            $users += get_enrolled_users($this->context, 'mod/cdassessment360:besubject', $groupid, 'u.*', null, 0, 0, true);
        }
        return $users;
    }

    /**
     * Close a teacher evaluation, treating an identical retry as the same submission.
     *
     * @param int $rubricid Version shown in the form
     * @param int $subjectid Enrolled subject
     * @param array $selections Level index per criterion
     * @return int Evaluation ID
     */
    public function close(int $rubricid, int $subjectid, array $selections): int {
        global $DB, $USER;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        if (!isset($this->subjects()[$subjectid])) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        return $this->write(function (int $instanceid) use ($DB, $USER, $rubricid, $subjectid, $selections): int {
            $scope = ['id' => $rubricid, 'assessmentid' => $instanceid];
            $rubric = $DB->get_record('cdassessment360_rubric', $scope, '*', MUST_EXIST);
            $criteria = json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR);
            if (array_keys($selections) !== array_keys($criteria)) {
                throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
            }
            foreach ($criteria as $index => $criterion) {
                $selection = $selections[$index];
                if (!in_array($selection, range(0, count($criterion['levels']) - 1), true)) {
                    throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
                }
            }
            $values = json_encode($selections, JSON_THROW_ON_ERROR);
            $key = ['rubricid' => $rubricid, 'assessmentid' => $instanceid, 'subjectid' => $subjectid];
            $previous = $DB->get_record('cdassessment360_result', $key);
            if ($previous) {
                if ((int)$previous->evaluatorid === (int)$USER->id && $values === $previous->selections) {
                    return (int)$previous->id;
                }
                throw new moodle_exception('alreadyclosed', 'mod_cdassessment360');
            }
            if ((int)$this->current_rubric()->id !== $rubricid) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            return $DB->insert_record('cdassessment360_result', (object)($key + [
                'evaluatorid' => $USER->id,
                'selections' => $values,
                'timecreated' => time(),
            ]));
        });
    }

    /**
     * Fetch closed results and exact definitions for an authorised subject.
     *
     * @param int $subjectid Student ID
     * @return array
     */
    public function history(int $subjectid): array {
        global $DB;
        if (!isset($this->subjects()[$subjectid])) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        return $DB->get_records_sql(
            'SELECT r.id, r.timecreated, r.selections, v.revision, v.definition
               FROM {cdassessment360_result} r
               JOIN {cdassessment360_rubric} v ON v.id = r.rubricid AND v.assessmentid = r.assessmentid
              WHERE r.assessmentid = :instanceid AND r.subjectid = :subjectid
           ORDER BY v.revision DESC',
            ['instanceid' => $this->instance_id(), 'subjectid' => $subjectid],
        );
    }

    /**
     * Serialize activity writes and recheck that the instance exists.
     *
     * @param callable $operation Write operation
     * @return int
     */
    private function write(callable $operation): int {
        global $DB;
        $id = $this->instance_id();
        $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
        $lock = $factory->get_lock((string)$id, 10);
        if (!$lock) {
            throw new moodle_exception('busy', 'mod_cdassessment360');
        }
        try {
            $DB->get_record('cdassessment360', ['id' => $id], 'id', MUST_EXIST);
            return $operation($id);
        } finally {
            $lock->release();
        }
    }
}
