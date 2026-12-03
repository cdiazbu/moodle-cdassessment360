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
 * Resolve assignment links in the current course and user context.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

/**
 * Resolve assignment links in the current course and user context.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignment_link {
    /**
     * Return course assignments this user can open.
     *
     * @param int $courseid Course ID
     * @return array Assignments indexed by course module ID
     */
    public static function available(int $courseid): array {
        $targets = [];
        foreach (get_fast_modinfo($courseid)->get_instances_of('assign') as $cm) {
            if ($cm->uservisible && has_capability('mod/assign:view', $cm->context)) {
                $targets[$cm->id] = $cm;
            }
        }
        return $targets;
    }

    /**
     * Check whether this student can still send a linked assignment.
     *
     * @param \cm_info $cm Visible assignment
     * @return bool
     */
    public static function submission_pending(\cm_info $cm): bool {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        $assign = new \assign($cm->context, $cm, $cm->get_course());
        if (!$assign->is_any_submission_plugin_enabled() || !$assign->can_edit_submission($USER->id)) {
            return false;
        }
        $submission = $assign->get_instance()->teamsubmission
            ? $assign->get_group_submission($USER->id, 0, false)
            : $assign->get_user_submission($USER->id, false);
        return !$submission || $submission->status !== ASSIGN_SUBMISSION_STATUS_SUBMITTED;
    }

    /**
     * Validate an explicitly selected target.
     *
     * @param \stdClass $data Activity settings
     */
    public static function validate(\stdClass $data): void {
        if (!empty($data->assignmentcmid) && !isset(self::available($data->course)[$data->assignmentcmid])) {
            throw new \moodle_exception('invalidassignment', 'mod_cdassessment360');
        }
    }
}
