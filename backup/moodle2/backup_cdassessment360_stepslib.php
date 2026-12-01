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
 * Activity backup structure.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Back up settings, immutable rubric versions and optional user assessments.
 */
class backup_cdassessment360_activity_structure_step extends backup_activity_structure_step {
    /**
     * Describe the backup tree.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $activity = new backup_nested_element('cdassessment360', ['id'], ['name', 'intro', 'introformat',
            'timecreated', 'timemodified', 'assignmentcmid']);
        $rubrics = new backup_nested_element('rubrics');
        $rubric = new backup_nested_element('rubric', ['id'], ['revision', 'roundno', 'definition', 'timecreated']);
        $results = new backup_nested_element('results');
        $result = new backup_nested_element('result', ['id'], [
            'gradeissued', 'gradeissuer', 'subjectid', 'evaluatorid',
            'selections', 'perspective', 'state', 'editrevision', 'timecreated',
        ]);
        $runs = new backup_nested_element('airuns');
        $run = new backup_nested_element('airun', ['id'], [
            'ownerid', 'casecode', 'timecreated', 'status', 'proposal', 'decisions',
        ]);
        $rubric->add_child($runs);
        $runs->add_child($run);
        $teams = new backup_nested_element('teams');
        $team = new backup_nested_element('team', ['id'], ['groupid', 'evaluatorid', 'selections', 'published']);
        $rubric->add_child($teams);
        $teams->add_child($team);
        $allocations = new backup_nested_element('peerallocations');
        $allocation = new backup_nested_element('peerallocation', ['id'], [
            'subjectid', 'evaluatorid', 'contribution', 'excerpt', 'timecreated',
        ]);
        $events = new backup_nested_element('events');
        $event = new backup_nested_element('event', ['id'], [
            'actorid', 'revision', 'state', 'selections', 'reason', 'timecreated',
        ]);
        $activity->add_child($rubrics);
        $rubrics->add_child($rubric);
        $rubric->add_child($results);
        $results->add_child($result);
        $rubric->add_child($allocations);
        $allocations->add_child($allocation);
        $allocation->add_child($events);
        $events->add_child($event);
        $activity->set_source_table('cdassessment360', ['id' => backup::VAR_ACTIVITYID]);
        $rubric->set_source_table('cdassessment360_rubric', ['assessmentid' => backup::VAR_PARENTID]);
        if ($this->get_setting_value('userinfo')) {
            $run->set_source_table('cdassessment360_airun', ['rubricid' => backup::VAR_PARENTID]);
            $run->annotate_ids('user', 'ownerid');
            $team->set_source_table('cdassessment360_team', ['rubricid' => backup::VAR_PARENTID]);
            $team->annotate_ids('group', 'groupid');
            $team->annotate_ids('user', 'evaluatorid');
            $team->annotate_files('mod_cdassessment360', 'evidence', 'id');
            $result->set_source_table('cdassessment360_result', ['rubricid' => backup::VAR_PARENTID]);
            $result->annotate_ids('user', 'gradeissuer');
            $result->annotate_ids('user', 'subjectid');
            $result->annotate_ids('user', 'evaluatorid');
            $allocation->set_source_table('cdassessment360_peer', ['rubricid' => backup::VAR_PARENTID]);
            $allocation->annotate_ids('user', 'subjectid');
            $allocation->annotate_ids('user', 'evaluatorid');
            $event->set_source_table('cdassessment360_peerevent', ['peerid' => backup::VAR_PARENTID], 'revision');
            $event->annotate_ids('user', 'actorid');
        }
        $activity->annotate_files('mod_cdassessment360', 'intro', null);
        return $this->prepare_activity_structure($activity);
    }
}
