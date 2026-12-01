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
 * Activity backup task.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/backup_cdassessment360_stepslib.php');

/**
 * Register the activity backup structure.
 */
class backup_cdassessment360_activity_task extends backup_activity_task {
    /**
     * Activity-specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Register the structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_cdassessment360_activity_structure_step('cdassessment360_structure', 'cdassessment360.xml'));
    }

    /**
     * Encode activity links for course restore.
     *
     * @param string $content Content to encode
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '~');
        $base .= '/mod/cdassessment360/';
        return preg_replace(
            ['~' . $base . 'view\.php\?id=([0-9]+)~', '~' . $base . 'peer\.php\?id=([0-9]+)~'],
            ['$@CDASSESSMENT360VIEW*$1@$', '$@CDASSESSMENT360PEER*$1@$'],
            $content,
        );
    }
}
