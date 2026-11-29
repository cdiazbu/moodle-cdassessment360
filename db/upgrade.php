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
 * Upgrade the activity database schema.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the activity schema without changing the visibility of existing results.
 *
 * @param int $oldversion Installed plugin version
 * @return bool
 */
function xmldb_cdassessment360_upgrade($oldversion): bool {
    global $DB;
    $manager = $DB->get_manager();
    if ($oldversion < 2026112901) {
        $table = new xmldb_table('cdassessment360_result');
        $fields = [
            new xmldb_field('perspective', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'selections'),
            new xmldb_field('state', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'perspective'),
            new xmldb_field('editrevision', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'state'),
        ];
        foreach ($fields as $field) {
            if (!$manager->field_exists($table, $field)) {
                $manager->add_field($table, $field);
            }
        }
        $replacement = new xmldb_index('rubric_subject_perspective', XMLDB_INDEX_UNIQUE, ['rubricid', 'subjectid', 'perspective']);
        if (!$manager->index_exists($table, $replacement)) {
            $manager->add_index($table, $replacement);
        }
        $previous = new xmldb_index('rubric_subject', XMLDB_INDEX_UNIQUE, ['rubricid', 'subjectid']);
        if ($manager->index_exists($table, $previous)) {
            $manager->drop_index($table, $previous);
        }
        upgrade_mod_savepoint(true, 2026112901, 'cdassessment360');
    }
    return true;
}
