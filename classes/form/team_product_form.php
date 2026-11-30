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
 * Form for a teacher to assess collective work.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360\form;

use mod_cdassessment360\team_products;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Collect one reviewed text file and a level for each versioned criterion.
 */
final class team_product_form extends \moodleform {
    /**
     * Read the validated draft file after checking its size.
     *
     * @return string Plain text supplied by the teacher
     */
    public function evidence_text(): string {
        $files = $this->get_draft_files('evidence');
        $file = $files ? reset($files) : false;
        if (!$file || $file->get_filesize() > team_products::MAX_BYTES) {
            throw new \moodle_exception('invalidevidence', 'mod_cdassessment360');
        }
        return $file->get_content();
    }

    /**
     * Define group, criteria, evidence and review confirmation.
     */
    protected function definition() {
        $form = $this->_form;
        $form->addElement('hidden', 'rubricid', $this->_customdata['rubric']->id);
        $form->setType('rubricid', PARAM_INT);
        $form->addElement('select', 'groupid', get_string('group'), $this->_customdata['groups']);
        foreach (json_decode($this->_customdata['rubric']->definition, true) as $i => $criterion) {
            $form->addElement('select', "level[$i]", s($criterion['name']), ['' => get_string('choose')] + $criterion['levels']);
            $form->addRule("level[$i]", null, 'required', null, 'client');
        }
        $form->addElement('filepicker', 'evidence', get_string('teamevidence', 'mod_cdassessment360'), null, [
            'accepted_types' => ['.txt'], 'maxbytes' => team_products::MAX_BYTES,
        ]);
        $form->addRule('evidence', null, 'required');
        $form->addElement('checkbox', 'reviewed', get_string('teamreviewed', 'mod_cdassessment360'));
        $form->addRule('reviewed', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('teamassess', 'mod_cdassessment360'));
    }
}
