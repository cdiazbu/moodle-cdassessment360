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
 * Standard Moodle activity callbacks.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Advertise supported features.
 *
 * @param string $feature Moodle feature constant
 * @return mixed
 */
function cdassessment360_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_INTRO, FEATURE_GROUPS, FEATURE_GROUPINGS, FEATURE_BACKUP_MOODLE2 => true,
        default => null,
    };
}

/**
 * Create an activity instance.
 *
 * @param stdClass $data Validated activity settings
 * @return int
 */
function cdassessment360_add_instance($data): int {
    global $DB;
    $data->timecreated = $data->timemodified = time();
    return $DB->insert_record('cdassessment360', $data);
}

/**
 * Update an activity instance.
 *
 * @param stdClass $data Validated activity settings
 * @return bool
 */
function cdassessment360_update_instance($data): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    return $DB->update_record('cdassessment360', $data);
}

/**
 * Remove an instance and its records, serializing against teacher writes.
 *
 * @param int $id Activity instance ID
 * @return bool
 */
function cdassessment360_delete_instance($id): bool {
    global $DB;
    $factory = \core\lock\lock_config::get_lock_factory('mod_cdassessment360');
    $lock = $factory->get_lock((string)$id, 10);
    if (!$lock) {
        throw new moodle_exception('busy', 'mod_cdassessment360');
    }
    try {
        if (!$DB->record_exists('cdassessment360', ['id' => $id])) {
            return false;
        }
        $transaction = $DB->start_delegated_transaction();
        try {
            $DB->delete_records_subquery(
                'cdassessment360_peerevent',
                'peerid',
                'p',
                'SELECT p.id FROM {cdassessment360_peer} p WHERE p.assessmentid = :id',
                ['id' => $id],
            );
            $DB->delete_records('cdassessment360_peer', ['assessmentid' => $id]);
            $DB->delete_records('cdassessment360_result', ['assessmentid' => $id]);
            $DB->delete_records('cdassessment360_rubric', ['assessmentid' => $id]);
            $DB->delete_records('cdassessment360', ['id' => $id]);
            $transaction->allow_commit();
        } catch (Throwable $exception) {
            $transaction->rollback($exception);
        }
        return true;
    } finally {
        $lock->release();
    }
}
