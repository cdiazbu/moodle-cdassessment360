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
 * Display and process manual peer allocations.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_cdassessment360\manual_assessment;
use mod_cdassessment360\peer_allocations;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/cdassessment360:view', $context);
$url = new moodle_url('/mod/cdassessment360/peer.php', ['id' => $cm->id]);
$back = new moodle_url('/mod/cdassessment360/view.php', ['id' => $cm->id]);
$manual = new manual_assessment($context);
$service = new peer_allocations($context);
$teacher = has_capability('mod/cdassessment360:evaluate', $context);
if (!$teacher && !$manual->can_self_assess()) {
    throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
}

$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        $service->assign(
            required_param('rubricid', PARAM_INT),
            required_param('reviewer', PARAM_INT),
            required_param('recipient', PARAM_INT),
        );
        redirect($url, get_string('peerassigned', 'mod_cdassessment360'));
    } catch (moodle_exception $exception) {
        if ($exception->module !== 'mod_cdassessment360') {
            throw $exception;
        }
        $error = $exception->getMessage();
    }
}

$PAGE->set_url($url);
$PAGE->set_title(get_string('peerallocations', 'mod_cdassessment360'));
$PAGE->set_heading(format_string($course->fullname));
$rubric = $manual->current_rubric();

$students = [];
$allocations = [];
$recipients = [];
if ($teacher && $rubric) {
    foreach ($manual->subjects() as $user) {
        $students[$user->id] = ['id' => $user->id, 'name' => fullname($user)];
    }
    foreach ($service->teaching_allocations() as $allocation) {
        if (isset($students[$allocation->evaluatorid], $students[$allocation->subjectid])) {
            $allocations[] = [
                'reviewer' => $students[$allocation->evaluatorid]['name'],
                'recipient' => $students[$allocation->subjectid]['name'],
            ];
        }
    }
} else if ($rubric) {
    foreach ($service->my_recipients() as $user) {
        $recipients[] = ['name' => fullname($user)];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_cdassessment360/peer_allocations', [
    'url' => $url->out(false),
    'back' => $back->out(false),
    'sesskey' => sesskey(),
    'rubricid' => $rubric->id ?? 0,
    'version' => $rubric ? get_string('versionlabel', 'mod_cdassessment360', $rubric->revision) : '',
    'teacher' => $teacher,
    'canassign' => count($students) >= 2,
    'students' => array_values($students),
    'allocations' => $allocations,
    'recipients' => $recipients,
    'hasallocations' => (bool)$allocations,
    'hasrecipients' => (bool)$recipients,
    'error' => $error,
]);
echo $OUTPUT->footer();
