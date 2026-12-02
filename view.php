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
 * Display and process the rubric and manual assessment forms.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_cdassessment360\gradebook;
use mod_cdassessment360\manual_assessment;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/cdassessment360:view', $context);
$activity = $DB->get_record('cdassessment360', ['id' => $cm->instance], '*', MUST_EXIST);
$url = new moodle_url('/mod/cdassessment360/view.php', ['id' => $cm->id]);
$subject = optional_param('subject', 0, PARAM_INT);
$canedit = has_capability('mod/cdassessment360:managerubric', $context);
$canevaluate = has_capability('mod/cdassessment360:evaluate', $context);
$service = new manual_assessment($context);
$canself = $service->can_self_assess();
$error = '';
$submittedrows = null;

if (data_submitted()) {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    try {
        if ($action === 'design') {
            require_capability('mod/cdassessment360:managerubric', $context);
            $base = required_param('rubricid', PARAM_INT);
            if ((int)($service->current_rubric()->id ?? 0) !== $base) {
                throw new moodle_exception('rubricchanged', 'mod_cdassessment360');
            }
            if (!required_param('fictional', PARAM_BOOL)) {
                throw new moodle_exception('confirmbrief', 'mod_cdassessment360');
            }
            $key = required_param('designkey', PARAM_ALPHANUM);
            if (empty($SESSION->cd360designkey[$id]) || !hash_equals($SESSION->cd360designkey[$id], $key)) {
                throw new moodle_exception('draftchanged', 'mod_cdassessment360');
            }
            unset($SESSION->cd360designkey[$id]);
            $draft = \mod_cdassessment360\rubric_designer::draft(
                $context,
                required_param('brief', PARAM_TEXT),
                required_param('count', PARAM_INT),
            );
            $SESSION->cd360draft[$id] = ['base' => $base, 'criteria' => $draft];
            redirect($url);
        }
        if ($action === 'discarddraft') {
            require_capability('mod/cdassessment360:managerubric', $context);
            unset($SESSION->cd360draft[$id]);
            redirect($url);
        }
        if ($action === 'newround') {
            $service->next_round(required_param('rubricid', PARAM_INT));
            redirect($url);
        }
        if ($action === 'issuegrade') {
            $service->issue_grade($subject, required_param('resultid', PARAM_INT));
            $url->param('subject', $subject);
            redirect($url, get_string('gradeissued', 'mod_cdassessment360'));
        }
        if ($action === 'publish') {
            $names = optional_param_array('names', [], PARAM_TEXT);
            $levels = [];
            foreach (range(0, manual_assessment::ROWS - 1) as $row) {
                $levels[] = optional_param_array('levels' . $row, [], PARAM_TEXT);
            }
            $submittedrows = [];
            foreach ($levels as $row => $descriptions) {
                $submittedrows[$row] = ['name' => $names[$row] ?? '', 'levels' => $descriptions];
            }
            $service->publish(required_param('rubricid', PARAM_INT), $names, $levels);
            unset($SESSION->cd360draft[$id]);
            redirect($url, get_string('rubricsaved', 'mod_cdassessment360'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'release') {
            $service->release($subject, required_param('resultid', PARAM_INT));
            $url->param('subject', $subject);
            redirect($url, get_string('resultpublished', 'mod_cdassessment360'));
        }
        if (in_array($action, ['close', 'savedraft', 'submitself'], true)) {
            $selections = optional_param_array('selection', [], PARAM_RAW_TRIMMED);
            foreach ($selections as $index => $value) {
                if ($value === '' && $action === 'savedraft') {
                    $selections[$index] = null;
                    continue;
                }
                if (!in_array($value, ['0', '1', '2'], true)) {
                    throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
                }
                $selections[$index] = (int)$value;
            }
            if ($action !== 'close') {
                $service->save_self(
                    required_param('rubricid', PARAM_INT),
                    required_param('editrevision', PARAM_INT),
                    $selections,
                    $action === 'submitself',
                );
                $message = $action === 'submitself' ? 'selfsubmitted' : 'draftsaved';
                redirect($url, get_string($message, 'mod_cdassessment360'));
            }
            $service->close(
                required_param('rubricid', PARAM_INT),
                required_param('subject', PARAM_INT),
                $selections,
            );
            $url->param('subject', $subject);
            redirect($url, get_string('closed', 'mod_cdassessment360'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
    } catch (moodle_exception $exception) {
        if ($exception->module !== 'mod_cdassessment360') {
            throw $exception;
        }
        if ($exception->errorcode === 'rubricchanged') {
            $submittedrows = null;
        }
        $error = $exception->getMessage();
    }
}

$PAGE->set_url($url);
$PAGE->set_title(format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_attrs(['description' => format_module_intro('cdassessment360', $activity, $cm->id)]);

if (!$canedit && !$canevaluate && !$canself) {
    echo $OUTPUT->header();
    echo html_writer::tag('p', get_string('studentlanding', 'mod_cdassessment360'));
    echo $OUTPUT->footer();
    return;
}

$rubric = $service->current_rubric();
$criteria = $rubric ? json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR) : [];
$aienabled = $activity->enableai && get_config('mod_cdassessment360', 'enableai');
$draft = $canedit ? ($SESSION->cd360draft[$id] ?? null) : null;
if ($draft && $draft['base'] !== (int)($rubric->id ?? 0)) {
    unset($SESSION->cd360draft[$id]);
    $draft = null;
    $error = get_string('rubricchanged', 'mod_cdassessment360');
}
if ($canedit && $aienabled) {
    $SESSION->cd360designkey[$id] ??= bin2hex(random_bytes(16));
}
$editorcriteria = $submittedrows ?? $draft['criteria'] ?? $criteria;
$assignment = $activity->assignmentcmid
    ? (\mod_cdassessment360\assignment_link::available($course->id)[$activity->assignmentcmid] ?? null) : null;
$nativeurl = null;
if (
    $assignment && $canedit && get_config('local_rubricaia', 'version')
    && has_capability('local/rubricaia:create', $assignment->context)
    && has_capability('moodle/grade:managegradingforms', $assignment->context)
) {
    $nativeurl = new moodle_url('/local/rubricaia/index.php', ['id' => $assignment->id]);
}
$rows = [];
if ($canedit) {
    foreach (range(0, manual_assessment::ROWS - 1) as $row) {
        $descriptions = [];
        foreach (range(0, manual_assessment::LEVELS - 1) as $level) {
            $descriptions[] = [
                'field' => 'levels' . $row . '[' . $level . ']',
                'label' => get_string('level', 'mod_cdassessment360', $level + 1),
                'value' => $editorcriteria[$row]['levels'][$level] ?? '',
            ];
        }
        $rows[] = [
            'index' => $row,
            'label' => get_string('criterion', 'mod_cdassessment360', $row + 1),
            'name' => $editorcriteria[$row]['name'] ?? '',
            'descriptions' => $descriptions,
        ];
    }
}
$students = [];
$history = [];
$evaluation = [];
$alreadyclosed = false;
$results = [];
$myrecord = null;
$selfevaluation = [];
if ($canevaluate) {
    foreach ($service->subjects() as $student) {
        $students[] = ['id' => $student->id, 'name' => fullname($student), 'selected' => $subject === (int)$student->id];
    }
    if ($subject) {
        $results = $service->history($subject);
        foreach ($results as $result) {
            $alreadyclosed = $alreadyclosed || (
                (int)$result->rubricid === (int)$rubric->id && (int)$result->perspective === manual_assessment::TEACHER
            );
        }
        if (!$alreadyclosed) {
            foreach ($criteria as $index => $criterion) {
                $options = [];
                foreach ($criterion['levels'] as $value => $descriptor) {
                    $options[] = ['value' => $value, 'descriptor' => $descriptor];
                }
                $evaluation[] = ['index' => $index, 'name' => $criterion['name'], 'options' => $options];
            }
        }
    }
}
if ($canself && !$canevaluate && !$canedit) {
    $results = $service->my_history();
    if ($rubric) {
        $myrecord = $service->my_assessment((int)$rubric->id);
        if (!$myrecord || (int)$myrecord->state === manual_assessment::DRAFT) {
            $saved = $myrecord ? json_decode($myrecord->selections, true, flags: JSON_THROW_ON_ERROR) : [];
            foreach ($criteria as $index => $criterion) {
                $options = [];
                foreach ($criterion['levels'] as $value => $descriptor) {
                    $options[] = [
                        'value' => $value, 'descriptor' => $descriptor, 'selected' => ($saved[$index] ?? null) === $value,
                    ];
                }
                $selfevaluation[] = ['index' => $index, 'name' => $criterion['name'], 'options' => $options];
            }
        }
    }
}
$latestpublished = true;
foreach ($results as $result) {
    $definitions = json_decode($result->definition, true, flags: JSON_THROW_ON_ERROR);
    $selections = json_decode($result->selections, true, flags: JSON_THROW_ON_ERROR);
    $items = [];
    foreach ($definitions as $index => $criterion) {
        $items[] = ['name' => $criterion['name'], 'descriptor' => $criterion['levels'][$selections[$index]]];
    }
    $teacher = (int)$result->perspective === manual_assessment::TEACHER;
    $published = (int)$result->state === manual_assessment::PUBLISHED;
    $label = $teacher ? ($published ? 'publishedteacher' : 'closedteacher') : 'selfsubmitted';
    $history[] = [
        'label' => manual_assessment::round_label($result->revision, $result->roundno),
        'status' => get_string($label, 'mod_cdassessment360'),
        'items' => $items,
        'id' => $result->id,
        'preview' => $teacher && $published
            ? get_string('gradepreview', 'mod_cdassessment360', format_float(gradebook::mark($result->selections), 2))
            : '',
        'issued' => (bool)$result->gradeissued,
        'canissue' => $teacher && $published && $latestpublished && !$result->gradeissued && $canevaluate
            && has_capability('moodle/grade:edit', $context),
        'canrelease' => $canevaluate && $teacher && !$published,
    ];
    if ($teacher && $published) {
        $latestpublished = false;
    }
}

$teamurl = new moodle_url('/mod/cdassessment360/team.php', ['id' => $cm->id]);
$peerurl = new moodle_url('/mod/cdassessment360/peer.php', ['id' => $cm->id]);
$actions = [];
$addaction = static function (string $key, moodle_url $target, ?int $count = null) use (&$actions): void {
    $actions[] = ['label' => get_string($key, 'mod_cdassessment360', $count), 'href' => $target->out(false)];
};
if (!$rubric && $canedit) {
    $addaction('preparerubric', new moodle_url($url, ['design' => 1], 'cd360-editor'));
}
if (
    !$canedit && !$canevaluate && $canself && $assignment
    && \mod_cdassessment360\assignment_link::submission_pending($assignment)
) {
    $addaction('deliverwork', $assignment->url);
}
if ($selfevaluation) {
    $addaction('doself', new moodle_url($url, null, 'cd360-self'));
}
if ($rubric && ($canevaluate || $canself)) {
    $allocations = new \mod_cdassessment360\peer_allocations($context);
    $next = $allocations->next_review($canevaluate);
    if ($next) {
        $addaction($canevaluate ? 'moderatenext' : 'reviewnext', new moodle_url($peerurl, ['review' => $next], 'cd360-review'));
    } else if ($canevaluate && count($students) >= 2 && !$allocations->teaching_allocations()) {
        $addaction('allocatefirst', $peerurl);
    }
}
if ($rubric && $canevaluate && $students) {
    $scoped = array_flip(array_column($students, 'id'));
    $records = $DB->get_records('cdassessment360_result', [
        'rubricid' => $rubric->id, 'perspective' => manual_assessment::TEACHER,
    ], 'subjectid', 'subjectid, id, state, gradeissued');
    $records = array_intersect_key($records, $scoped);
    $closed = array_filter($records, static fn($r) => (int)$r->state === manual_assessment::SUBMITTED);
    $pending = array_filter($records, static fn($r) => (int)$r->state === manual_assessment::PUBLISHED && !$r->gradeissued);
    if ($closed) {
        $first = reset($closed);
        $target = new moodle_url($url, ['subject' => $first->subjectid], 'result-' . $first->id);
        $addaction('publishpending', $target, count($closed));
    }
    if ($pending && has_capability('moodle/grade:edit', $context)) {
        $first = reset($pending);
        $target = new moodle_url($url, ['subject' => $first->subjectid], 'result-' . $first->id);
        $addaction('gradespending', $target, count($pending));
    }
    if (count($scoped) > count($records)) {
        $addaction('openevaluations', new moodle_url($url, null, 'cd360-evaluate'));
    }
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_cdassessment360/manual', [
    'cmid' => $cm->id,
    'actions' => $actions,
    'hasactions' => (bool)$actions,
    'gradecolumn' => format_string(gradebook::item($activity)->itemname ?? $activity->name),
    'url' => $url->out(false),
    'sesskey' => sesskey(),
    'subject' => $subject,
    'rubricid' => $rubric->id ?? 0,
    'version' => $rubric ? manual_assessment::round_label($rubric->revision, $rubric->roundno) : '',
    'canedit' => $canedit,
    'assignmenturl' => $assignment ? $assignment->url->out(false) : '',
    'assignmentname' => $assignment ? format_string($assignment->name, true, ['context' => $assignment->context]) : '',
    'designkey' => $canedit && $aienabled ? $SESSION->cd360designkey[$id] : '',
    'draftready' => (bool)$draft,
    'nativeurl' => $nativeurl ? $nativeurl->out(false) : '',
    'designerurl' => $canedit && $aienabled ? (new moodle_url($url, ['design' => 1], 'cd360-editor'))->out(false) : '',
    'openeditor' => (bool)$draft || (bool)$error || optional_param('design', false, PARAM_BOOL),
    'aiurl' => $canevaluate && $activity->enableai && get_config('mod_cdassessment360', 'enableai')
        ? (new moodle_url('/mod/cdassessment360/ai.php', ['id' => $cm->id]))->out(false) : '',
    'compareurl' => ($canevaluate ? $subject : $canself) ? (new moodle_url('/mod/cdassessment360/compare.php', [
        'id' => $cm->id, 'subject' => $canevaluate ? $subject : $USER->id,
    ]))->out(false) : '',
    'teamurl' => ($canevaluate || $canself) ? $teamurl->out(false) : '',
    'peerurl' => ($canevaluate || $canself) ? $peerurl->out(false) : '',
    'canevaluate' => $canevaluate,
    'rows' => $rows,
    'students' => $students,
    'evaluation' => $evaluation,
    'isevaluating' => (bool)$evaluation,
    'selfevaluation' => $selfevaluation,
    'isselfevaluating' => (bool)$selfevaluation,
    'editrevision' => $myrecord->editrevision ?? 0,
    'history' => $history,
    'hashistory' => (bool)$history,
    'error' => $error,
]);
echo $OUTPUT->footer();
