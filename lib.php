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
                'id',
                'SELECT id FROM {cdassessment360_peer} WHERE assessmentid = :id',
                ['id' => $id],
            );
            $DB->delete_records('cdassessment360_peer', ['assessmentid' => $id]);
            $DB->delete_records('cdassessment360_airun', ['assessmentid' => $id]);
            $DB->delete_records('cdassessment360_team', ['assessmentid' => $id]);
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

/**
 * Serve the reviewed text file only after checking the current user's team access.
 *
 * @param stdClass $course Course
 * @param stdClass $cm Module
 * @param context $context Module context
 * @param string $filearea Requested area
 * @param array $args Path components
 * @param bool $forcedownload Requested download mode
 * @param array $options Additional file options
 * @return bool False when access is denied
 */
function cdassessment360_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if (
        $context->contextlevel != CONTEXT_MODULE || $filearea !== 'evidence'
        || count($args) !== 2 || !ctype_digit((string)$args[0]) || $args[1] !== 'evidence.txt'
    ) {
        return false;
    }
    require_login($course, true, $cm);
    $file = (new \mod_cdassessment360\team_products($context))->file((int)$args[0]);
    if (!$file) {
        return false;
    }
    \core\session\manager::write_close();
    send_stored_file($file, 0, 0, true, ['cacheability' => 'private'] + $options);
}
