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
 * Assess and publish collective products.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_cdassessment360\form\team_product_form;
use mod_cdassessment360\manual_assessment;
use mod_cdassessment360\peer_reviews;
use mod_cdassessment360\team_products;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/cdassessment360:view', $context);
$url = new moodle_url('/mod/cdassessment360/team.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('teamproducts', 'mod_cdassessment360'));
$PAGE->set_heading(format_string($course->fullname));
$service = new team_products($context);
$teacher = has_capability('mod/cdassessment360:evaluate', $context);
$groups = $service->groups();
$manual = new manual_assessment($context);
$rubric = $manual->current_rubric();
$form = null;
$error = '';
try {
    if (data_submitted() && optional_param('publish', 0, PARAM_INT)) {
        require_sesskey();
        $service->publish(required_param('publish', PARAM_INT));
        redirect($url);
    }
    if ($teacher && $groups && $rubric) {
        $choices = [];
        foreach ($groups as $group) {
            $choices[$group->id] = format_string($group->name);
        }
        $form = new team_product_form($url, ['groups' => $choices, 'rubric' => $rubric]);
        if ($data = $form->get_data()) {
            require_sesskey();
            if (empty($data->reviewed)) {
                throw new moodle_exception('teamreviewed', 'mod_cdassessment360');
            }
            $levels = [];
            foreach ($data->level as $key => $value) {
                if (!ctype_digit((string)$value)) {
                    throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
                }
                $levels[$key] = (int)$value;
            }
            $service->assess($data->rubricid, $data->groupid, $levels, $form->evidence_text());
            redirect($url);
        }
    }
} catch (moodle_exception $exception) {
    if ($exception->module !== 'mod_cdassessment360') {
        throw $exception;
    }
    $error = $exception->getMessage();
}
$results = [];
foreach ($service->visible() as $record) {
    $results[] = [
        'group' => format_string($groups[$record->groupid]->name),
        'version' => get_string('versionlabel', 'mod_cdassessment360', $record->revision),
        'items' => peer_reviews::selected_descriptors(json_decode($record->definition, true), $record->selections),
        'download' => moodle_url::make_pluginfile_url(
            $context->id,
            'mod_cdassessment360',
            'evidence',
            $record->id,
            '/',
            'evidence.txt',
        )->out(false),
        'publishid' => $teacher && !$record->published ? $record->id : null,
        'published' => (bool)$record->published,
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('teamproducts', 'mod_cdassessment360'));
if ($error) {
    echo $OUTPUT->notification($error);
}
if ($form) {
    $form->display();
}
echo $OUTPUT->render_from_template('mod_cdassessment360/team_products', [
    'results' => $results, 'url' => $url->out(false), 'sesskey' => sesskey(),
    'back' => (new moodle_url('/mod/cdassessment360/view.php', ['id' => $id]))->out(false),
]);
echo $OUTPUT->footer();
