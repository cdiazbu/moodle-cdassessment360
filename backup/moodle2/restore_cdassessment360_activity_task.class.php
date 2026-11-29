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
 * Activity restore task.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/restore_cdassessment360_stepslib.php');

/**
 * Register the activity restore structure and link handling.
 */
class restore_cdassessment360_activity_task extends restore_activity_task {
    /**
     * Activity-specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Register the structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_cdassessment360_activity_structure_step('cdassessment360_structure', 'cdassessment360.xml'));
    }

    /**
     * Define activity fields that can contain links.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('cdassessment360', ['intro'], 'cdassessment360')];
    }

    /**
     * Resolve links to restored modules.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('CDASSESSMENT360VIEW', '/mod/cdassessment360/view.php?id=$1', 'course_module'),
            new restore_decode_rule('CDASSESSMENT360PEER', '/mod/cdassessment360/peer.php?id=$1', 'course_module'),
        ];
    }

    /**
     * Restore rules for activity logs.
     *
     * @return array
     */
    public static function define_restore_log_rules() {
        return [];
    }

    /**
     * Restore rules for course logs.
     *
     * @return array
     */
    public static function define_restore_log_rules_for_course() {
        return [];
    }
}
