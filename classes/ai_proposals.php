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
 * Teacher-owned synthetic AI proposals and review decisions.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use moodle_exception;

/**
 * Keep model output, teacher decisions and manual assessments independent.
 */
final class ai_proposals {
    /** @var context_module Activity context. */
    private readonly context_module $context;

    /** @var \Closure Provider adapter, replaceable by an offline test double. */
    private readonly \Closure $provider;

    /**
     * Bind the proposal service to a module.
     *
     * @param context_module $context Module
     * @param \Closure|null $provider Provider for isolated tests
     */
    public function __construct(context_module $context, ?\Closure $provider = null) {
        $this->context = $context;
        $this->provider = $provider ?? ai_contract::generate(...);
    }

    /**
     * Check both switches and teacher access before processing proposals.
     *
     * @return int Activity ID
     */
    private function activity(): int {
        global $DB;
        require_capability('mod/cdassessment360:view', $this->context);
        require_capability('mod/cdassessment360:evaluate', $this->context);
        $cm = get_coursemodule_from_id('cdassessment360', $this->context->instanceid, 0, false, MUST_EXIST);
        if (
            !get_config('mod_cdassessment360', 'enableai')
            || !$DB->get_field('cdassessment360', 'enableai', ['id' => $cm->instance], MUST_EXIST)
        ) {
            throw new moodle_exception('aidisabled', 'mod_cdassessment360');
        }
        return (int)$cm->instance;
    }

    /**
     * Reserve a request under the activity lock, charge failures too, and call the provider outside the lock.
     *
     * @param int $rubricid Version confirmed by the teacher
     * @param string $requestkey One-time form token, reused by a resubmitted form
     * @return int Run ID
     */
    public function propose(int $rubricid, string $requestkey): int {
        global $DB, $USER;
        $id = $this->activity();
        if (!preg_match('/^[a-f0-9]{32}$/D', $requestkey)) {
            throw new moodle_exception('invalidparameter');
        }
        $lock = $this->lock($id);
        try {
            $key = ['assessmentid' => $id, 'ownerid' => $USER->id, 'requestkey' => $requestkey];
            if ($prior = $DB->get_record('cdassessment360_airun', $key)) {
                return (int)$prior->id;
            }
            $rubric = (new manual_assessment($this->context))->current_rubric();
            if (!$rubric || (int)$rubric->id !== $rubricid) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            $criteria = json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR);
            $prompt = ai_contract::prompt($criteria);
            $params = ['activity' => $id, 'since' => time() - HOURSECS];
            $where = 'assessmentid = :activity AND timecreated > :since';
            $ownerparams = $params + ['owner' => $USER->id];
            $mine = $DB->count_records_select('cdassessment360_airun', "$where AND ownerid = :owner", $ownerparams);
            if ($mine >= 3 || $DB->count_records_select('cdassessment360_airun', $where, $params) >= 12) {
                throw new moodle_exception('aiquota', 'mod_cdassessment360');
            }
            $runid = $DB->insert_record('cdassessment360_airun', $key + [
                'rubricid' => $rubricid, 'casecode' => ai_contract::CASE_ID, 'timecreated' => time(), 'status' => 'pending',
            ]);
        } finally {
            $lock->release();
        }
        try {
            $raw = ($this->provider)($this->context, (int)$USER->id, $prompt);
            $items = ai_contract::decode($raw, $criteria);
        } catch (\Throwable $e) {
            $allowed = ['aiinvalidresponse', 'aiunavailable', 'aipolicy'];
            $known = $e instanceof moodle_exception && $e->module === 'mod_cdassessment360';
            $status = $known && in_array($e->errorcode, $allowed, true) ? $e->errorcode : 'aiprovidererror';
            $DB->set_field('cdassessment360_airun', 'status', $status, ['id' => $runid]);
            throw new moodle_exception($status, 'mod_cdassessment360');
        }
        $DB->update_record('cdassessment360_airun', [
            'id' => $runid, 'status' => 'ready', 'proposal' => json_encode($items, JSON_THROW_ON_ERROR),
        ]);
        return $runid;
    }

    /**
     * Read only this teacher's runs with their original rubric definitions.
     *
     * @return array
     */
    public function history(): array {
        global $DB, $USER;
        return $DB->get_records_sql(
            'SELECT a.*, r.revision, r.roundno, r.definition
               FROM {cdassessment360_airun} a
               JOIN {cdassessment360_rubric} r ON r.id = a.rubricid AND r.assessmentid = a.assessmentid
              WHERE a.assessmentid = :activity AND a.ownerid = :owner
           ORDER BY a.id DESC',
            ['activity' => $this->activity(), 'owner' => $USER->id],
        );
    }

    /**
     * Record one final teacher decision without changing the model output.
     *
     * @param int $runid Run owned by this teacher
     * @param int $index Criterion index
     * @param string $action Accept, edit or discard
     * @param int|null $level Teacher-selected level for an edit
     */
    public function review(int $runid, int $index, string $action, ?int $level = null): void {
        global $DB, $USER;
        $id = $this->activity();
        $lock = $this->lock($id);
        try {
            $run = $DB->get_record('cdassessment360_airun', [
                'id' => $runid, 'assessmentid' => $id, 'ownerid' => $USER->id, 'status' => 'ready',
            ], '*', MUST_EXIST);
            $items = json_decode($run->proposal, true);
            if (!isset($items[$index]) || !in_array($action, ['accept', 'edit', 'discard'], true)) {
                throw new moodle_exception('aiinvalidreview', 'mod_cdassessment360');
            }
            $rubric = $DB->get_field('cdassessment360_rubric', 'definition', ['id' => $run->rubricid], MUST_EXIST);
            $criteria = json_decode($rubric, true);
            $value = match ($action) {
                'accept' => $items[$index]['level'],
                'edit' => $level,
                'discard' => null,
            };
            if ($action !== 'discard' && ($value === null || !isset($criteria[$index]['levels'][$value]))) {
                throw new moodle_exception('aiinvalidreview', 'mod_cdassessment360');
            }
            $decisions = json_decode($run->decisions ?? '[]', true);
            if (isset($decisions[$index])) {
                if ($decisions[$index]['action'] === $action && $decisions[$index]['level'] === $value) {
                    return;
                }
                throw new moodle_exception('alreadyclosed', 'mod_cdassessment360');
            }
            $decisions[$index] = ['action' => $action, 'level' => $value, 'time' => time()];
            $DB->set_field('cdassessment360_airun', 'decisions', json_encode($decisions, JSON_THROW_ON_ERROR), ['id' => $runid]);
        } finally {
            $lock->release();
        }
    }

    /**
     * Use the same activity lock as privacy erasure and rubric changes.
     *
     * @param int $id Activity
     * @return \core\lock\lock
     */
    private function lock(int $id): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('mod_cdassessment360')->get_lock((string)$id, 10);
        if (!$lock) {
            throw new moodle_exception('busy', 'mod_cdassessment360');
        }
        return $lock;
    }
}
