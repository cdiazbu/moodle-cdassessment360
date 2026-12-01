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
 * The activity settings form.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity creation and editing form.
 */
class mod_cdassessment360_mod_form extends moodleform_mod {
    /**
     * Add standard activity settings.
     */
    public function definition(): void {
        $form = $this->_form;
        $form->addElement('text', 'name', get_string('name'), ['size' => 64, 'maxlength' => 255]);
        $form->setType('name', PARAM_TEXT);
        $form->addRule('name', null, 'required', null, 'client');
        $this->standard_intro_elements();
        $options = [0 => get_string('standalone', 'mod_cdassessment360')];
        foreach (\mod_cdassessment360\assignment_link::available($this->get_course()->id) as $assignment) {
            $options[$assignment->id] = $assignment->get_formatted_name();
        }
        $form->addElement('select', 'assignmentcmid', get_string('linkedassignment', 'mod_cdassessment360'), $options);
        $form->addHelpButton('assignmentcmid', 'linkedassignment', 'mod_cdassessment360');
        if (get_config('mod_cdassessment360', 'enableai')) {
            $form->addElement('advcheckbox', 'enableai', get_string('aienable', 'mod_cdassessment360'));
            $form->setDefault('enableai', 0);
        }
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }
}
