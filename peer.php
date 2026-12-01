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
use mod_cdassessment360\peer_reviews;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/cdassessment360:view', $context);
$url = new moodle_url('/mod/cdassessment360/peer.php', ['id' => $cm->id]);
$back = new moodle_url('/mod/cdassessment360/view.php', ['id' => $cm->id]);
$manual = new manual_assessment($context);
$service = new peer_allocations($context);
$reviews = new peer_reviews($context);
$reviewid = optional_param('review', 0, PARAM_INT);
$teacher = has_capability('mod/cdassessment360:evaluate', $context);
if (!$teacher && !$manual->can_self_assess()) {
    throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
}

$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        $action = required_param('action', PARAM_ALPHA);
        if ($action === 'assign') {
            $service->assign(
                required_param('rubricid', PARAM_INT),
                required_param('reviewer', PARAM_INT),
                required_param('recipient', PARAM_INT),
                optional_param('contribution', false, PARAM_BOOL),
                optional_param('excerpt', '', PARAM_RAW_TRIMMED),
            );
            redirect($url, get_string('peerassigned', 'mod_cdassessment360'));
        }
        $revision = required_param('revision', PARAM_INT);
        if ($action === 'submit') {
            $selections = required_param_array('selection', PARAM_RAW_TRIMMED);
            foreach ($selections as $index => $selection) {
                if (!in_array($selection, ['0', '1', '2'], true)) {
                    throw new moodle_exception('invalidlevels', 'mod_cdassessment360');
                }
                $selections[$index] = (int)$selection;
            }
            $reviews->submit($reviewid, $revision, $selections, required_param('excerptkey', PARAM_ALPHANUM));
            redirect(new moodle_url($url, ['review' => $reviewid]), get_string('peersubmitted', 'mod_cdassessment360'));
        }
        if ($action === 'moderate') {
            $decision = required_param('decision', PARAM_INT);
            $reason = $decision === peer_reviews::PUBLISHED ? 0 : optional_param('reason', 0, PARAM_INT);
            $reviews->moderate($reviewid, $revision, $decision, $reason);
            redirect(new moodle_url($url, ['review' => $reviewid]), get_string('peermoderated', 'mod_cdassessment360'));
        }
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

$focuslabel = static fn(bool $contribution): string =>
    get_string($contribution ? 'peercontribution' : 'peerindividual', 'mod_cdassessment360');
$reviewfocus = '';
$excerpt = '';
$students = [];
$allocations = [];
$recipients = [];
if ($teacher && $rubric) {
    foreach ($manual->subjects() as $user) {
        $students[$user->id] = ['id' => $user->id, 'name' => fullname($user)];
    }
    foreach ($service->teaching_allocations() as $allocation) {
        $focus = $focuslabel((bool)$allocation->contribution);
        if ((int)$allocation->id === $reviewid) {
            $reviewfocus = $focus;
            $excerpt = $allocation->excerpt;
        }
        if (isset($students[$allocation->evaluatorid], $students[$allocation->subjectid])) {
            $allocations[] = [
                'focus' => $focus,
                'reviewer' => $students[$allocation->evaluatorid]['name'],
                'recipient' => $students[$allocation->subjectid]['name'],
                'reviewurl' => (new moodle_url($url, ['review' => $allocation->id]))->out(false),
            ];
        }
    }
} else if ($rubric) {
    foreach ($service->reviewer_allocations() as $allocation) {
        $focus = $focuslabel((bool)$allocation->contribution);
        if ((int)$allocation->id === $reviewid) {
            $reviewfocus = $focus;
            $excerpt = $allocation->excerpt;
        }
        $user = \core_user::get_user($allocation->subjectid, '*', MUST_EXIST);
        $recipients[] = [
            'name' => fullname($user),
            'focus' => $focus,
            'reviewurl' => (new moodle_url($url, ['review' => $allocation->id]))->out(false),
        ];
    }
}
$timeline = [];
$formcriteria = [];
$reasons = [];
$moderation = [];
$latest = null;
if ($reviewid) {
    $events = $teacher ? $reviews->teacher_history($reviewid) : $reviews->reviewer_history($reviewid);
    $criteria = json_decode($rubric->definition, true, flags: JSON_THROW_ON_ERROR);
    $latest = reset($events) ?: null;
    $currentstate = (int)($latest->state ?? 0);
    if (!$teacher && (!$latest || $currentstate === peer_reviews::RETURNED)) {
        foreach ($criteria as $index => $criterion) {
            $options = [];
            foreach ($criterion['levels'] as $value => $descriptor) {
                $options[] = ['value' => $value, 'descriptor' => $descriptor];
            }
            $formcriteria[] = ['index' => $index, 'name' => $criterion['name'], 'options' => $options];
        }
    }
    if ($teacher && $currentstate === peer_reviews::SUBMITTED) {
        foreach ([peer_reviews::PUBLISHED, peer_reviews::RETURNED, peer_reviews::EXCLUDED] as $decision) {
            $moderation[] = ['id' => $decision, 'action' => get_string('peeraction' . $decision, 'mod_cdassessment360')];
        }
        foreach (peer_reviews::REASONS as $value => $key) {
            $reasons[] = ['id' => $value, 'reason' => get_string($key, 'mod_cdassessment360')];
        }
    }
    foreach ($events as $event) {
        $actor = $teacher && $event->actorid ? \core_user::get_user($event->actorid) : null;
        $timeline[] = [
            'status' => get_string(peer_reviews::STATUS[$event->state], 'mod_cdassessment360'),
            'reason' => $event->reason ? get_string(peer_reviews::REASONS[$event->reason], 'mod_cdassessment360') : '',
            'actor' => $actor ? fullname($actor) : '',
            'when' => $teacher ? userdate($event->timecreated) : '',
            'items' => $event->selections ? peer_reviews::selected_descriptors($criteria, $event->selections) : [],
        ];
    }
}
$received = [];
if (!$teacher) {
    foreach ($reviews->received() as $result) {
        $received[] = [
            'label' => manual_assessment::round_label($result['revision'], $result['roundno']),
            'items' => $result['items'],
            'focus' => $focuslabel($result['contribution']),
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_cdassessment360/peer_allocations', [
    'url' => $url->out(false),
    'back' => $back->out(false),
    'sesskey' => sesskey(),
    'rubricid' => $rubric->id ?? 0,
    'version' => $rubric ? manual_assessment::round_label($rubric->revision, $rubric->roundno) : '',
    'teacher' => $teacher,
    'canassign' => count($students) >= 2,
    'students' => array_values($students),
    'allocations' => $allocations,
    'recipients' => $recipients,
    'hasallocations' => (bool)$allocations,
    'hasrecipients' => (bool)$recipients,
    'reviewid' => $reviewid,
    'revision' => $latest->revision ?? 0,
    'showreview' => (bool)$reviewid,
    'reviewfocus' => $reviewfocus,
    'excerpt' => $excerpt,
    'excerptkey' => hash('sha256', (string)$excerpt),
    'hasexcerpt' => $excerpt !== null && $excerpt !== '',
    'timeline' => $timeline,
    'showform' => (bool)$formcriteria,
    'formcriteria' => $formcriteria,
    'showmoderation' => (bool)$moderation,
    'moderation' => $moderation,
    'reasons' => $reasons,
    'hasreceived' => (bool)$received,
    'received' => $received,
    'error' => $error,
]);
echo $OUTPUT->footer();
