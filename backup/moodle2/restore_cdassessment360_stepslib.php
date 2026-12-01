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
 * Activity restore structure.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore settings, rubric versions and user assessments with remapped IDs.
 */
class restore_cdassessment360_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define data paths recognised by this step.
     *
     * @return array
     */
    protected function define_structure() {
        $root = '/activity/cdassessment360';
        $paths = [
            new restore_path_element('cdassessment360', $root),
            new restore_path_element('cdassessment360_rubric', "$root/rubrics/rubric"),
        ];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('cdassessment360_airun', "$root/rubrics/rubric/airuns/airun");
            $paths[] = new restore_path_element('cdassessment360_team', "$root/rubrics/rubric/teams/team");
            $paths[] = new restore_path_element('cdassessment360_result', "$root/rubrics/rubric/results/result");
            $paths[] = new restore_path_element('cdassessment360_peer', "$root/rubrics/rubric/peerallocations/peerallocation");
            $paths[] = new restore_path_element(
                'cdassessment360_event',
                "$root/rubrics/rubric/peerallocations/peerallocation/events/event",
            );
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore proposals and human decisions without replaying provider requests.
     *
     * @param array $data Run data
     */
    protected function process_cdassessment360_airun($data) {
        global $DB;
        $run = (object)$data;
        unset($run->id);
        $run->ownerid = $this->get_mappingid('user', $run->ownerid);
        if (!$run->ownerid) {
            return;
        }
        $run->assessmentid = $this->get_new_parentid('cdassessment360');
        $run->rubricid = $this->get_new_parentid('cdassessment360_rubric');
        $run->requestkey = bin2hex(random_bytes(16));
        if ($run->status === 'pending') {
            $run->status = 'aiprovidererror';
        }
        $DB->insert_record('cdassessment360_airun', $run);
    }

    /**
     * Restore a team assessment only when its group and evaluator can be mapped.
     *
     * @param array $data Original assessment
     */
    protected function process_cdassessment360_team($data) {
        global $DB;
        $team = (object)$data;
        $oldid = $team->id;
        unset($team->id);
        $team->groupid = $this->get_mappingid('group', $team->groupid);
        $team->evaluatorid = $this->get_mappingid('user', $team->evaluatorid);
        if (!$team->groupid || !$team->evaluatorid) {
            return;
        }
        $team->assessmentid = $this->get_new_parentid('cdassessment360');
        $team->rubricid = $this->get_new_parentid('cdassessment360_rubric');
        $this->set_mapping('cdassessment360_team', $oldid, $DB->insert_record('cdassessment360_team', $team), true);
    }

    /**
     * Restore a peer allocation with both student mappings.
     *
     * @param array $data Original peer allocation
     * @return int|null Skip child events if either participant is unavailable
     */
    protected function process_cdassessment360_peer($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        unset($data->id);
        $data->subjectid = $this->get_mappingid('user', $data->subjectid);
        $data->evaluatorid = $this->get_mappingid('user', $data->evaluatorid);
        if (!$data->subjectid || !$data->evaluatorid) {
            return self::SKIP_ALL_CHILDREN;
        }
        $data->assessmentid = $this->get_new_parentid('cdassessment360');
        $data->rubricid = $this->get_new_parentid('cdassessment360_rubric');
        $this->set_mapping('cdassessment360_peer', $oldid, $DB->insert_record('cdassessment360_peer', $data));
        return null;
    }

    /**
     * Restore an immutable event when its assignment could be restored.
     *
     * @param array $data Original event
     */
    protected function process_cdassessment360_event($data) {
        global $DB;
        $event = (object)$data;
        unset($event->id);
        $event->peerid = $this->get_new_parentid('cdassessment360_peer');
        if (!$event->peerid) {
            return;
        }
        $event->actorid = $this->get_mappingid('user', (int)$event->actorid) ?: null;
        $event->selections = $event->selections ?: null;
        $DB->insert_record('cdassessment360_peerevent', $event);
    }

    /**
     * Restore an activity.
     *
     * @param array $data Original settings
     */
    protected function process_cdassessment360($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        if (!empty($data->assignmentcmid)) {
            $this->set_mapping('cdassessment360_target', $data->id, (int)$data->assignmentcmid);
        }
        $data->assignmentcmid = 0;
        unset($data->id);
        $this->apply_activity_instance($DB->insert_record('cdassessment360', $data));
    }

    /**
     * Restore a rubric version.
     *
     * @param array $data Original rubric
     */
    protected function process_cdassessment360_rubric($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        unset($data->id);
        $data->assessmentid = $this->get_new_parentid('cdassessment360');
        $this->set_mapping('cdassessment360_rubric', $oldid, $DB->insert_record('cdassessment360_rubric', $data));
    }

    /**
     * Restore an evaluation with both participant mappings.
     *
     * @param array $data Original evaluation
     */
    protected function process_cdassessment360_result($data) {
        global $DB;
        $data = (object)$data;
        unset($data->id);
        $data->gradeissuer = $this->get_mappingid('user', (int)($data->gradeissuer ?? 0)) ?: null;
        $data->subjectid = $this->get_mappingid('user', $data->subjectid);
        $data->evaluatorid = $this->get_mappingid('user', $data->evaluatorid);
        if (!$data->subjectid || !$data->evaluatorid) {
            return;
        }
        $data->assessmentid = $this->get_new_parentid('cdassessment360');
        $data->rubricid = $this->get_new_parentid('cdassessment360_rubric');
        $DB->insert_record('cdassessment360_result', $data);
    }

    /**
     * Restore the activity description attachments.
     */
    protected function after_execute() {
        $this->add_related_files('mod_cdassessment360', 'intro', null);
        if ($this->get_setting_value('userinfo')) {
            $this->add_related_files('mod_cdassessment360', 'evidence', 'cdassessment360_team');
        }
    }

    /**
     * Resolve the linked assignment only when it was included in this restore.
     */
    protected function after_restore() {
        global $DB;
        $activity = $this->get_task();
        $oldtarget = $this->get_mappingid('cdassessment360_target', $activity->get_old_activityid());
        $target = $oldtarget ? $this->get_mappingid('course_module', $oldtarget) : 0;
        if ($target && get_coursemodule_from_id('assign', $target, $this->get_courseid())) {
            $DB->set_field('cdassessment360', 'assignmentcmid', $target, ['id' => $activity->get_activityid()]);
        }
    }
}
