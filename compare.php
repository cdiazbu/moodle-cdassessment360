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
 * Display the criterion-level comparison for an authorised recipient.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_cdassessment360\manual_assessment;
use mod_cdassessment360\comparison;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cdassessment360');
require_login($course, true, $cm);
$context = context_module::instance($id);
$subjectid = optional_param('subject', (int)$USER->id, PARAM_INT);
$versions = comparison::for_subject($context, $subjectid);
$teacher = has_capability('mod/cdassessment360:evaluate', $context);
$url = new moodle_url('/mod/cdassessment360/compare.php', ['id' => $id, 'subject' => $subjectid]);
$back = new moodle_url('/mod/cdassessment360/view.php', ['id' => $id]);
if ($teacher) {
    $back->param('subject', $subjectid);
}
$PAGE->set_url($url);
$PAGE->set_title(get_string('comparetitle', 'mod_cdassessment360'));
$PAGE->set_heading(format_string($course->fullname));
$tables = [];
foreach ($versions as $version) {
    $rows = [];
    foreach ($version['rows'] as $row) {
        $cells = [];
        foreach (['self', 'peer', 'teacher', 'contribution'] as $source) {
            $value = $row[$source];
            if ($source === 'peer' || $source === 'contribution') {
                $label = $value['count'] ? get_string('comparemean', 'mod_cdassessment360', (object)[
                    'mean' => format_float($value['mean'], 2), 'count' => $value['count'],
                ]) : get_string('comparepending', 'mod_cdassessment360');
            } else if ($value !== null) {
                $label = $value['level'] . ' · ' . $row['levels'][$value['level']] . ' · '
                    . get_string($value['state'], 'mod_cdassessment360');
            } else {
                $label = get_string('comparepending', 'mod_cdassessment360');
            }
            $cells[] = ['text' => $label];
        }
        $spread = $row['spread'];
        $key = $spread === null ? 'comparelimited' : ($spread == 0 ? 'compareagree' : 'comparegap');
        $scale = [];
        foreach ($row['levels'] as $level => $descriptor) {
            $scale[] = ['value' => $level, 'descriptor' => $descriptor];
        }
        $rows[] = [
            'name' => $row['name'], 'cells' => $cells, 'scale' => $scale,
            'scalelabel' => get_string('comparedescriptors', 'mod_cdassessment360', $row['name']),
            'feedback' => get_string(
                $key . ($teacher ? 'teacher' : 'student'),
                'mod_cdassessment360',
                $spread === null ? null : format_float($spread, 2),
            ),
        ];
    }
    $tables[] = ['caption' => manual_assessment::round_label($version['revision'], $version['roundno']), 'rows' => $rows];
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('comparetitle', 'mod_cdassessment360') . ' · ' . s(fullname(core_user::get_user($subjectid))));
echo $OUTPUT->render_from_template('mod_cdassessment360/comparison', ['tables' => $tables, 'back' => $back->out(false)]);
echo $OUTPUT->footer();
