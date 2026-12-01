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
 * Send approved teacher assessments to the Moodle gradebook.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

/**
 * Moodle gradebook integration for explicitly issued teacher grades.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gradebook {
    /**
     * Normalize equally weighted criterion levels to 100.
     *
     * @param string $selections Stored, validated teacher selections
     * @return float
     */
    public static function mark(string $selections): float {
        $levels = json_decode($selections, true, flags: JSON_THROW_ON_ERROR);
        return round(100 * array_sum($levels) / (count($levels) * (manual_assessment::LEVELS - 1)), 2);
    }

    /**
     * Find the activity grade item.
     *
     * @param \stdClass $activity Activity instance
     * @return \grade_item|false
     */
    public static function item(\stdClass $activity): \grade_item|false {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        return \grade_item::fetch([
            'courseid' => $activity->course, 'itemtype' => 'mod', 'itemmodule' => 'cdassessment360',
            'iteminstance' => $activity->id, 'itemnumber' => 0,
        ]) ?: false;
    }

    /**
     * Apply one grade, preserving manual changes in the gradebook.
     *
     * @param \stdClass $activity Activity instance
     * @param int $userid Participant
     * @param string $selections Validated teacher selections
     */
    public static function send(\stdClass $activity, int $userid, string $selections): void {
        $item = self::item($activity);
        $mark = self::mark($selections);
        if ($item) {
            $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]);
            $now = time();
            $duelock = ($item->locktime && $item->locktime <= $now)
                || ($grade && $grade->locktime && $grade->locktime <= $now);
            if (
                $duelock || $item->is_locked($userid) || ($grade && $grade->is_overridden()) || $item->is_calculated()
                || $item->gradetype != GRADE_TYPE_VALUE || $item->grademax != 100 || $item->grademin != 0
                || $item->multfactor != 1 || $item->plusfactor != 0
            ) {
                throw new \moodle_exception('gradeprotected', 'mod_cdassessment360');
            }
            if ($grade && $grade->rawgrade !== null && (float)$grade->rawgrade === $mark) {
                return;
            }
        }
        $entry = ['userid' => $userid, 'rawgrade' => $mark];
        $details = ['itemname' => $activity->name, 'gradetype' => GRADE_TYPE_VALUE, 'grademax' => 100, 'grademin' => 0];
        $source = 'mod/cdassessment360';
        $status = grade_update($source, $activity->course, 'mod', 'cdassessment360', $activity->id, 0, $entry, $details);
        if ($status !== GRADE_UPDATE_OK) {
            $reason = $status === GRADE_UPDATE_ITEM_LOCKED ? 'gradeprotected' : 'gradefailed';
            throw new \moodle_exception($reason, 'mod_cdassessment360');
        }
    }
}
