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

    /** @var int Teacher evaluation, including records from A05. */
    public const TEACHER = 0;

    /** @var int Student self-assessment. */
    public const SELF = 1;

    /** @var int Editable student draft. */
    public const DRAFT = 0;

    /** @var int Submitted self-assessment or closed teacher result. */
    public const SUBMITTED = 1;

    /** @var int Teacher result released to the assessed student. */
    public const PUBLISHED = 2;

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
            'revision DESC, roundno DESC',
            '*',
            0,
            1,
        );
        return $records ? reset($records) : null;
    }

    /**
     * Display rubric version and round together in every perspective.
     *
     * @param int $revision Rubric version
     * @param int $roundno Round within that version
     * @return string
     */
    public static function round_label(int $revision, int $roundno): string {
        return get_string('versionlabel', 'mod_cdassessment360', $revision) . ' · '
            . get_string('roundlabel', 'mod_cdassessment360', $roundno);
    }

    /**
     * Open the next round from the exact snapshot the teacher confirmed.
     *
     * @param int $base Current rubric snapshot ID
     * @return int New snapshot ID
     */
    public function next_round(int $base): int {
        global $DB;
        require_capability('mod/cdassessment360:managerubric', $this->context);
        return $this->write(function (int $instanceid) use ($DB, $base): int {
            $rubric = $DB->get_record('cdassessment360_rubric', ['id' => $base, 'assessmentid' => $instanceid], '*', MUST_EXIST);
            $current = $this->current_rubric();
            $next = (int)$rubric->roundno + 1;
            if ($current->revision == $rubric->revision && (int)$current->roundno === $next) {
                return (int)$current->id;
            }
            if ((int)$current->id !== $base) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            return $DB->insert_record('cdassessment360_rubric', [
                'assessmentid' => $instanceid, 'revision' => $rubric->revision, 'roundno' => $next,
                'definition' => $rubric->definition, 'timecreated' => time(),
            ]);
        });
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
            if ($name === '' && !array_filter($levels, static fn($value) => $value !== '')) {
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
            self::validate_selections($criteria, $selections, false);
            $values = json_encode($selections, JSON_THROW_ON_ERROR);
            $key = [
                'rubricid' => $rubricid, 'assessmentid' => $instanceid, 'subjectid' => $subjectid,
                'perspective' => self::TEACHER,
            ];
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
        if (!isset($this->subjects()[$subjectid])) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        return $this->read_history($subjectid, false);
    }

    /**
     * Send the latest published teacher result for an accessible participant to Moodle.
     *
     * @param int $subjectid Participant
     * @param int $resultid Confirmed result
     */
    public function issue_grade(int $subjectid, int $resultid): void {
        global $DB, $USER;
        require_capability('mod/cdassessment360:view', $this->context);
        require_capability('moodle/grade:edit', $this->context);
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $this->write(function (int $instanceid) use ($DB, $USER, $subjectid, $resultid): int {
            foreach ($this->history($subjectid) as $result) {
                if ((int)$result->perspective !== self::TEACHER || (int)$result->state !== self::PUBLISHED) {
                    continue;
                }
                if ((int)$result->id !== $resultid) {
                    break;
                }
                $activity = $DB->get_record('cdassessment360', ['id' => $instanceid], '*', MUST_EXIST);
                $transaction = $DB->start_delegated_transaction();
                try {
                    gradebook::send($activity, $subjectid, $result->selections);
                    if (!$result->gradeissued) {
                        $DB->update_record('cdassessment360_result', (object)[
                            'id' => $resultid, 'gradeissued' => time(), 'gradeissuer' => $USER->id,
                        ]);
                    }
                    $transaction->allow_commit();
                } catch (\Throwable $exception) {
                    $transaction->rollback($exception);
                }
                return $resultid;
            }
            throw new moodle_exception('gradestale', 'mod_cdassessment360');
        });
    }

    /**
     * Check active enrolment and participation in this activity.
     *
     * @return bool
     */
    public function can_self_assess(): bool {
        return is_enrolled($this->context, null, 'mod/cdassessment360:besubject', true)
            && has_capability('mod/cdassessment360:view', $this->context);
    }

    /**
     * Read the current student's report.
     *
     * @return array
     */
    public function my_history(): array {
        return $this->read_history($this->self_user_id(), true);
    }

    /**
     * Read a student's own assessment for a rubric version.
     *
     * @param int $rubricid Rubric version ID
     * @return stdClass|null
     */
    public function my_assessment(int $rubricid): ?stdClass {
        global $DB;
        return $DB->get_record('cdassessment360_result', [
            'assessmentid' => $this->instance_id(), 'rubricid' => $rubricid,
            'subjectid' => $this->self_user_id(), 'perspective' => self::SELF,
        ]) ?: null;
    }

    /**
     * Save or submit the student's assessment for the active round.
     *
     * @param int $rubricid Rubric version shown in the form
     * @param int $editrevision Revision shown in the form
     * @param array $selections Level index or null per criterion
     * @param bool $submit Require all levels and close the assessment
     */
    public function save_self(int $rubricid, int $editrevision, array $selections, bool $submit): void {
        global $DB;
        $userid = $this->self_user_id();
        $this->write(function (int $instanceid) use ($DB, $userid, $rubricid, $editrevision, $selections, $submit): int {
            $rubric = $this->current_rubric();
            if (!$rubric || (int)$rubric->id !== $rubricid) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            $criteria = json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR);
            self::validate_selections($criteria, $selections, !$submit);
            $values = json_encode($selections, JSON_THROW_ON_ERROR);
            $previous = $this->my_assessment($rubricid);
            $state = $submit ? self::SUBMITTED : self::DRAFT;
            if ($previous && (int)$previous->state === $state && $previous->selections === $values) {
                return (int)$previous->id;
            }
            if ($previous && (int)$previous->state !== self::DRAFT) {
                throw new moodle_exception('alreadyclosed', 'mod_cdassessment360');
            }
            if ((int)($previous->editrevision ?? 0) !== $editrevision) {
                throw new moodle_exception('draftchanged', 'mod_cdassessment360');
            }
            $record = (object)['selections' => $values, 'state' => $state, 'editrevision' => $editrevision + 1];
            if ($previous) {
                $record->id = $previous->id;
                $DB->update_record('cdassessment360_result', $record);
                return (int)$previous->id;
            }
            $record->assessmentid = $instanceid;
            $record->rubricid = $rubricid;
            $record->subjectid = $userid;
            $record->evaluatorid = $userid;
            $record->perspective = self::SELF;
            $record->timecreated = time();
            return $DB->insert_record('cdassessment360_result', $record);
        });
    }

    /**
     * Publish a closed teacher result for an authorised student.
     *
     * @param int $subjectid Student ID
     * @param int $resultid Teacher result ID
     */
    public function release(int $subjectid, int $resultid): void {
        global $DB;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $this->write(function (int $instanceid) use ($DB, $subjectid, $resultid): int {
            if (!isset($this->subjects()[$subjectid])) {
                throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
            }
            $record = $DB->get_record('cdassessment360_result', [
                'id' => $resultid, 'assessmentid' => $instanceid, 'subjectid' => $subjectid,
                'perspective' => self::TEACHER,
            ], 'id, state', MUST_EXIST);
            if ((int)$record->state === self::SUBMITTED) {
                $DB->set_field('cdassessment360_result', 'state', self::PUBLISHED, ['id' => $record->id]);
            }
            return (int)$record->id;
        });
    }

    /**
     * Resolve the assessment owner from the session.
     *
     * @return int
     */
    private function self_user_id(): int {
        global $USER;
        if (!$this->can_self_assess()) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        return (int)$USER->id;
    }

    /**
     * Read records filtered by scope and publication state.
     *
     * @param int $subjectid Authorised student
     * @param bool $studentview Restrict teacher results to published ones
     * @return array
     */
    private function read_history(int $subjectid, bool $studentview): array {
        global $DB;
        $visibility = $studentview
            ? 'AND (r.perspective = :self OR (r.perspective = :teacher AND r.state = :published))'
            : '';
        $params = ['instanceid' => $this->instance_id(), 'subjectid' => $subjectid, 'draft' => self::DRAFT];
        if ($studentview) {
            $params += ['self' => self::SELF, 'teacher' => self::TEACHER, 'published' => self::PUBLISHED];
        }
        return $DB->get_records_sql(
            "SELECT r.id, r.timecreated, r.selections, r.perspective, r.state, r.rubricid, r.gradeissued,
                    v.revision, v.roundno, v.definition
               FROM {cdassessment360_result} r
               JOIN {cdassessment360_rubric} v ON v.id = r.rubricid AND v.assessmentid = r.assessmentid
              WHERE r.assessmentid = :instanceid AND r.subjectid = :subjectid AND r.state > :draft
                    $visibility
           ORDER BY v.revision DESC, v.roundno DESC, r.perspective ASC",
            $params,
        );
    }

    /**
     * Validate level positions against the stored criteria.
     *
     * @param array $criteria Stored criteria
     * @param array $selections Submitted levels
     * @param bool $partial Allow unselected levels
     */
    public static function validate_selections(array $criteria, array $selections, bool $partial): void {
        if (array_keys($selections) !== array_keys($criteria)) {
            throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
        }
        foreach ($criteria as $index => $criterion) {
            $selection = $selections[$index];
            if ($partial && $selection === null) {
                continue;
            }
            if (!in_array($selection, range(0, count($criterion['levels']) - 1), true)) {
                throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
            }
        }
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
