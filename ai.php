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
 * Generate and review independent AI proposals for the fictional bridge trial.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_cdassessment360\ai_contract;
use mod_cdassessment360\ai_proposals;
use mod_cdassessment360\manual_assessment;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($id);
require_capability('mod/cdassessment360:evaluate', $context);
$url = new moodle_url('/mod/cdassessment360/ai.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('aiproposals', 'mod_cdassessment360'));
$PAGE->set_heading(format_string($course->fullname));
$service = new ai_proposals($context);
$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        $action = required_param('action', PARAM_ALPHA);
        if ($action === 'generate') {
            if (!required_param('confirmed', PARAM_BOOL)) {
                throw new moodle_exception('aiconfirm', 'mod_cdassessment360');
            }
            $service->propose(required_param('rubricid', PARAM_INT), required_param('requestkey', PARAM_ALPHANUM));
        } else {
            $level = optional_param('level', '', PARAM_RAW);
            $service->review(
                required_param('runid', PARAM_INT),
                required_param('criterion', PARAM_INT),
                $action,
                is_string($level) && ctype_digit($level) ? (int)$level : null,
            );
        }
        redirect($url);
    } catch (moodle_exception $exception) {
        if ($exception->module !== 'mod_cdassessment360') {
            throw $exception;
        }
        $error = $exception->getMessage();
    }
}
$runs = [];
foreach ($service->history() as $run) {
    $criteria = json_decode($run->definition, true);
    $decisions = json_decode($run->decisions ?? '[]', true);
    $items = [];
    foreach (json_decode($run->proposal ?? '[]', true) ?: [] as $i => $item) {
        $levels = $criteria[$i]['levels'];
        $decision = $decisions[$i] ?? null;
        $options = [];
        foreach ($levels as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }
        $items[] = [
            'name' => $criteria[$i]['name'], 'criterion' => $i, 'levels' => $options,
            'suggestion' => $item['level'] === null ? get_string('aiabstained', 'mod_cdassessment360') : $levels[$item['level']],
            'ref' => $item['ref'], 'quote' => $item['quote'], 'reason' => $item['reason'], 'limitation' => $item['limitation'],
            'difference' => $item['level'] !== null && isset($decision['level'])
                ? format_float(abs($item['level'] - $decision['level']), 2)
                : get_string('comparenotapplicable', 'mod_cdassessment360'),
            'canaccept' => $item['level'] !== null, 'open' => !$decision,
            'decision' => $decision ? get_string('ai' . $decision['action'], 'mod_cdassessment360') : '',
            'chosen' => $decision !== null && $decision['level'] !== null ? $levels[$decision['level']] : '',
        ];
    }
    $status = $run->status === 'pending' && time() - $run->timecreated > HOURSECS ? 'aiinterrupted' : $run->status;
    $runs[] = [
        'runid' => $run->id, 'version' => get_string('versionlabel', 'mod_cdassessment360', $run->revision),
        'when' => userdate($run->timecreated), 'status' => get_string($status, 'mod_cdassessment360'), 'items' => $items,
        'hasitems' => (bool)$items,
    ];
}
$rubric = (new manual_assessment($context))->current_rubric();
$evidence = [];
foreach (ai_contract::EVIDENCE as $ref => $text) {
    $evidence[] = ['ref' => $ref, 'text' => $text];
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('aiproposals', 'mod_cdassessment360'));
echo $OUTPUT->render_from_template('mod_cdassessment360/ai_proposals', [
    'url' => $url->out(false), 'back' => (new moodle_url('/mod/cdassessment360/view.php', ['id' => $id]))->out(false),
    'sesskey' => sesskey(), 'requestkey' => bin2hex(random_bytes(16)), 'rubricid' => $rubric->id ?? 0,
    'criteria' => $rubric ? json_decode($rubric->definition, true) : [],
    'runs' => $runs, 'evidence' => $evidence, 'error' => $error,
]);
echo $OUTPUT->footer();
