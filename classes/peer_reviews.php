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
 * Peer submissions and moderation service.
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
 * Submit and moderate peer assessments against an immutable rubric version.
 */
final class peer_reviews {
    /** @var int A reviewer sent levels for all criteria. */
    public const SUBMITTED = 1;

    /** @var int A teacher shared the assessment with its recipient. */
    public const PUBLISHED = 2;

    /** @var int A teacher returned the submission for revision. */
    public const RETURNED = 3;

    /** @var int A teacher excluded the submission. */
    public const EXCLUDED = 4;

    /** @var array Status language keys indexed by state. */
    public const STATUS = [
        self::SUBMITTED => 'peersubmitted',
        self::PUBLISHED => 'peerpublished',
        self::RETURNED => 'peerreturned',
        self::EXCLUDED => 'peerexcluded',
    ];

    /** @var array Moderation reasons indexed by value. */
    public const REASONS = [1 => 'peerreasoncriteria', 2 => 'peerreasonevidence', 3 => 'peerreasonconduct'];

    /** @var context_module Activity scope. */
    private readonly context_module $context;

    /** @var peer_allocations Assignment access checks. */
    private readonly peer_allocations $allocations;

    /** @var manual_assessment Current rubric and student access. */
    private readonly manual_assessment $manual;

    /**
     * Bind the service to the trusted activity context.
     *
     * @param context_module $context Activity context
     */
    public function __construct(context_module $context) {
        $this->context = $context;
        $this->allocations = new peer_allocations($context);
        $this->manual = new manual_assessment($context);
    }

    /**
     * Get a student's own review history for an active assignment.
     *
     * @param int $peerid Assignment ID
     * @return array Events without names or actor IDs
     */
    public function reviewer_history(int $peerid): array {
        $this->require_allocation($peerid, false);
        return self::events($peerid, false);
    }

    /**
     * Get the moderation timeline within the teacher's current scope.
     *
     * @param int $peerid Assignment ID
     * @return array Events with actor IDs
     */
    public function teacher_history(int $peerid): array {
        $this->require_allocation($peerid, true);
        return self::events($peerid, true);
    }

    /**
     * Record a submission without mutating any earlier event.
     *
     * @param int $peerid Assignment ID
     * @param int $revision Latest revision shown in the form
     * @param array $selections One level per criterion
     * @param string|null $excerptkey Hash of the excerpt shown in the reviewer form
     * @return int Event ID
     */
    public function submit(int $peerid, int $revision, array $selections, ?string $excerptkey = null): int {
        if (!$this->manual->can_self_assess()) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        return $this->write(function () use ($peerid, $revision, $selections, $excerptkey): int {
            $allocation = $this->require_allocation($peerid, false);
            if ($excerptkey !== null && !hash_equals(hash('sha256', (string)$allocation->excerpt), $excerptkey)) {
                throw new moodle_exception('peerreviewchanged', 'mod_cdassessment360');
            }
            $criteria = json_decode($this->manual->current_rubric()->definition, true, flags: JSON_THROW_ON_ERROR);
            manual_assessment::validate_selections($criteria, $selections, false);
            $latest = $this->latest($peerid);
            $values = json_encode($selections, JSON_THROW_ON_ERROR);
            if ($latest && (int)$latest->state === self::SUBMITTED && $latest->selections === $values) {
                return (int)$latest->id;
            }
            if (($latest && (int)$latest->state !== self::RETURNED) || (int)($latest->revision ?? 0) !== $revision) {
                throw new moodle_exception('peerreviewchanged', 'mod_cdassessment360');
            }
            return $this->append($peerid, $revision + 1, self::SUBMITTED, $values, 0);
        });
    }

    /**
     * Record a teacher decision after submission.
     *
     * @param int $peerid Assignment ID
     * @param int $revision Latest revision shown in the form
     * @param int $decision Publish, return or exclude
     * @param int $reason Required for return or exclusion
     * @return int Event ID
     */
    public function moderate(int $peerid, int $revision, int $decision, int $reason): int {
        global $USER;
        require_capability('mod/cdassessment360:evaluate', $this->context);
        if (
            !in_array($decision, [self::PUBLISHED, self::RETURNED, self::EXCLUDED], true)
            || ($decision === self::PUBLISHED ? $reason !== 0 : !isset(self::REASONS[$reason]))
        ) {
            throw new moodle_exception('invalidpeerdecision', 'mod_cdassessment360');
        }
        return $this->write(function () use ($USER, $peerid, $revision, $decision, $reason): int {
            $this->require_allocation($peerid, true);
            $latest = $this->latest($peerid);
            if (
                $latest && (int)$latest->revision === $revision + 1 && (int)$latest->state === $decision
                && (int)$latest->actorid === (int)$USER->id && (int)$latest->reason === $reason
            ) {
                return (int)$latest->id;
            }
            if (!$latest || (int)$latest->state !== self::SUBMITTED || (int)$latest->revision !== $revision) {
                throw new moodle_exception('peerreviewchanged', 'mod_cdassessment360');
            }
            return $this->append($peerid, $revision + 1, $decision, null, $reason);
        });
    }

    /**
     * Read published peer assessments for the current student.
     *
     * @return array Anonymous assessments with criterion descriptors
     */
    public function received(): array {
        global $USER;
        if (!$this->manual->can_self_assess()) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        $results = $this->published_for((int)$USER->id);
        $anonymous = [];
        foreach ($results as $result) {
            $criteria = json_decode($result->definition, true, flags: JSON_THROW_ON_ERROR);
            $anonymous[] = [
                'revision' => (int)$result->revision, 'roundno' => (int)$result->roundno,
                'contribution' => (bool)$result->contribution,
                'items' => self::selected_descriptors($criteria, $result->selections),
            ];
        }
        usort($anonymous, static fn(array $a, array $b): int =>
            [$b['revision'], $b['roundno']] <=> [$a['revision'], $a['roundno']] ?: $a['items'] <=> $b['items']);
        return $anonymous;
    }

    /**
     * Read moderated submissions visible to the recipient or their authorised teacher.
     *
     * @param int $subjectid Recipient
     * @return array Published rows, without reviewer identities
     */
    public function published_for(int $subjectid): array {
        global $DB, $USER;
        if ($subjectid !== (int)$USER->id || !$this->manual->can_self_assess()) {
            if (!has_capability('mod/cdassessment360:evaluate', $this->context) || !isset($this->manual->subjects()[$subjectid])) {
                throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
            }
        }
        $contextid = $this->context->instanceid;
        $rows = $DB->get_records_sql(
            'SELECT decision.id, p.contribution, v.id AS rubricid, v.revision, v.roundno, v.definition, submitted.selections
               FROM {cdassessment360_peer} p
               JOIN {course_modules} cm ON cm.instance = p.assessmentid AND cm.id = :cmid
               JOIN {cdassessment360_rubric} v ON v.id = p.rubricid AND v.assessmentid = p.assessmentid
               JOIN {cdassessment360_peerevent} decision ON decision.peerid = p.id AND decision.state = :published
               JOIN {cdassessment360_peerevent} submitted
                 ON submitted.peerid = p.id AND submitted.revision = decision.revision - 1 AND submitted.state = :submitted
              WHERE p.subjectid = :subject',
            ['cmid' => $contextid, 'published' => self::PUBLISHED, 'submitted' => self::SUBMITTED, 'subject' => $subjectid],
        );
        foreach ($rows as $row) {
            unset($row->id);
        }
        return array_values($rows);
    }

    /**
     * Pair criterion names with their selected level descriptors.
     *
     * @param array $criteria Criteria from the stored version
     * @param string $values JSON list of selections
     * @return array
     */
    public static function selected_descriptors(array $criteria, string $values): array {
        $selections = json_decode($values, true, flags: JSON_THROW_ON_ERROR);
        $items = [];
        foreach ($criteria as $index => $criterion) {
            $items[] = ['name' => $criterion['name'], 'descriptor' => $criterion['levels'][$selections[$index]]];
        }
        return $items;
    }

    /**
     * Authorise an active assignment through the existing scope and group rules.
     *
     * @param int $peerid Assignment ID
     * @param bool $teacher Require teacher scope
     * @return stdClass Authorised allocation
     */
    private function require_allocation(int $peerid, bool $teacher): stdClass {
        $records = $teacher ? $this->allocations->teaching_allocations() : $this->allocations->reviewer_allocations();
        if (!isset($records[$peerid])) {
            throw new moodle_exception('invalidpeerreview', 'mod_cdassessment360');
        }
        return $records[$peerid];
    }

    /**
     * Get immutable events in revision order.
     *
     * @param int $peerid Already authorised assignment ID
     * @param bool $includeauthor Include actor and creation time for moderation
     * @return array
     */
    private static function events(int $peerid, bool $includeauthor): array {
        global $DB;
        $fields = $includeauthor ? '*' : 'id, revision, state, selections, reason';
        return array_values($DB->get_records('cdassessment360_peerevent', ['peerid' => $peerid], 'revision DESC', $fields));
    }

    /**
     * Get the last event for an already authorised assignment.
     *
     * @param int $peerid Assignment ID
     * @return stdClass|null
     */
    private function latest(int $peerid): ?stdClass {
        global $DB;
        $records = $DB->get_records('cdassessment360_peerevent', ['peerid' => $peerid], 'revision DESC', '*', 0, 1);
        return reset($records) ?: null;
    }

    /**
     * Append an event under the activity lock.
     *
     * @param int $peerid Authorised assignment ID
     * @param int $revision Next revision
     * @param int $state Event state
     * @param string|null $selections Levels encoded as JSON
     * @param int $reason Structured moderation reason
     * @return int Event ID
     */
    private function append(int $peerid, int $revision, int $state, ?string $selections, int $reason): int {
        global $DB, $USER;
        return $DB->insert_record('cdassessment360_peerevent', (object)[
            'peerid' => $peerid, 'revision' => $revision, 'state' => $state, 'selections' => $selections,
            'reason' => $reason, 'actorid' => $USER->id, 'timecreated' => time(),
        ]);
    }

    /**
     * Serialise transitions against allocation, rubric changes and activity deletion.
     *
     * @param callable $operation Transition
     * @return int
     */
    private function write(callable $operation): int {
        $cm = get_coursemodule_from_id('cdassessment360', $this->context->instanceid, 0, false, MUST_EXIST);
        $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
        $lock = $factory->get_lock((string)$cm->instance, 10);
        if (!$lock) {
            throw new moodle_exception('busy', 'mod_cdassessment360');
        }
        try {
            return $operation();
        } finally {
            $lock->release();
        }
    }
}
