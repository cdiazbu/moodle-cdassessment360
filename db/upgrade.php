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
    if ($oldversion < 2026112902) {
        $table = new xmldb_table('cdassessment360_peer');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach (['assessmentid', 'rubricid', 'evaluatorid', 'subjectid', 'timecreated'] as $name) {
            $table->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        }
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'cdassessment360', ['id']);
        $table->add_key('rubricid', XMLDB_KEY_FOREIGN, ['rubricid'], 'cdassessment360_rubric', ['id']);
        $table->add_key('evaluatorid', XMLDB_KEY_FOREIGN, ['evaluatorid'], 'user', ['id']);
        $table->add_key('subjectid', XMLDB_KEY_FOREIGN, ['subjectid'], 'user', ['id']);
        $table->add_index('rubric_pair', XMLDB_INDEX_UNIQUE, ['rubricid', 'evaluatorid', 'subjectid']);
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026112902, 'cdassessment360');
    }
    if ($oldversion < 2026112903) {
        $table = new xmldb_table('cdassessment360_peerevent');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('peerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('actorid', XMLDB_TYPE_INTEGER, '10');
        $table->add_field('revision', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('state', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL);
        $table->add_field('selections', XMLDB_TYPE_TEXT);
        $table->add_field('reason', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('peerid', XMLDB_KEY_FOREIGN, ['peerid'], 'cdassessment360_peer', ['id']);
        $table->add_key('actorid', XMLDB_KEY_FOREIGN, ['actorid'], 'user', ['id']);
        $table->add_index('peer_revision', XMLDB_INDEX_UNIQUE, ['peerid', 'revision']);
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026112903, 'cdassessment360');
    }
    if ($oldversion < 2026113000) {
        $table = new xmldb_table('cdassessment360_peer');
        $field = new xmldb_field('contribution', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'subjectid');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        $columns = ['rubricid', 'evaluatorid', 'subjectid'];
        $newindex = new xmldb_index('rubric_pair_kind', XMLDB_INDEX_UNIQUE, [...$columns, 'contribution']);
        if (!$manager->index_exists($table, $newindex)) {
            $manager->add_index($table, $newindex);
        }
        $oldindex = new xmldb_index('rubric_pair', XMLDB_INDEX_UNIQUE, $columns);
        if ($manager->index_exists($table, $oldindex)) {
            $manager->drop_index($table, $oldindex);
        }
        upgrade_mod_savepoint(true, 2026113000, 'cdassessment360');
    }
    if ($oldversion < 2026113001) {
        $table = new xmldb_table('cdassessment360_team');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('rubricid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('evaluatorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('selections', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
        $table->add_field('published', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'cdassessment360', ['id']);
        $table->add_key('rubricid', XMLDB_KEY_FOREIGN, ['rubricid'], 'cdassessment360_rubric', ['id']);
        $table->add_key('groupid', XMLDB_KEY_FOREIGN, ['groupid'], 'groups', ['id']);
        $table->add_key('evaluatorid', XMLDB_KEY_FOREIGN, ['evaluatorid'], 'user', ['id']);
        $table->add_index('rubric_group', XMLDB_INDEX_UNIQUE, ['rubricid', 'groupid']);
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026113001, 'cdassessment360');
    }
    if ($oldversion < 2026113002) {
        $table = new xmldb_table('cdassessment360');
        $field = new xmldb_field('enableai', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'timemodified');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        $table = new xmldb_table('cdassessment360_airun');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('rubricid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('ownerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('casecode', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
        $table->add_field('requestkey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('status', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
        $table->add_field('proposal', XMLDB_TYPE_TEXT);
        $table->add_field('decisions', XMLDB_TYPE_TEXT);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'cdassessment360', ['id']);
        $table->add_key('rubricid', XMLDB_KEY_FOREIGN, ['rubricid'], 'cdassessment360_rubric', ['id']);
        $table->add_key('ownerid', XMLDB_KEY_FOREIGN, ['ownerid'], 'user', ['id']);
        $table->add_index('request_once', XMLDB_INDEX_UNIQUE, ['assessmentid', 'ownerid', 'requestkey']);
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026113002, 'cdassessment360');
    }
    if ($oldversion < 2026120101) {
        $table = new xmldb_table('cdassessment360_rubric');
        $field = new xmldb_field('roundno', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'revision');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        $old = new xmldb_index('assessment_revision', XMLDB_INDEX_UNIQUE, ['assessmentid', 'revision']);
        $new = new xmldb_index('revision_round', XMLDB_INDEX_UNIQUE, ['assessmentid', 'revision', 'roundno']);
        if (!$manager->index_exists($table, $new)) {
            $manager->add_index($table, $new);
        }
        if ($manager->index_exists($table, $old)) {
            $manager->drop_index($table, $old);
        }
        $table = new xmldb_table('cdassessment360_result');
        $fields = [
            new xmldb_field('gradeissued', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'selections'),
            new xmldb_field('gradeissuer', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'gradeissued'),
        ];
        foreach ($fields as $field) {
            if (!$manager->field_exists($table, $field)) {
                $manager->add_field($table, $field);
            }
        }
        $issuerindex = new xmldb_index('gradeissuer', XMLDB_INDEX_NOTUNIQUE, ['gradeissuer']);
        if (!$manager->index_exists($table, $issuerindex)) {
            $manager->add_index($table, $issuerindex);
        }
        upgrade_mod_savepoint(true, 2026120101, 'cdassessment360');
    }
    if ($oldversion < 2026120102) {
        $table = new xmldb_table('cdassessment360');
        $field = new xmldb_field('assignmentcmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026120102, 'cdassessment360');
    }
    if ($oldversion < 2026120103) {
        $table = new xmldb_table('cdassessment360_peer');
        $field = new xmldb_field('excerpt', XMLDB_TYPE_TEXT, null, null, null, null, null, 'contribution');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026120103, 'cdassessment360');
    }
    return true;
}
