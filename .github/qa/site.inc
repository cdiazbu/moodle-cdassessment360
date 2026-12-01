<?php
// CLI only, for the disposable GitHub test installations.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true') {
    exit(1);
}
define('CLI_SCRIPT', true);
require getcwd() . '/moodle/config.php';
require_once($CFG->libdir . '/phpunit/classes/util.php');
\core\session\manager::set_user(get_admin());
$mode = $argv[1];
$clean = $mode === 'clean';
if (!in_array($mode, ['clean', 'upgraded'], true)
        || (int)get_config('mod_cdassessment360', 'version') !== 2026120103
        || $clean === (bool)get_config('local_rubricaia', 'version')
        || ($clean && $DB->count_records('cdassessment360'))) {
    throw new RuntimeException('Unexpected starting installation');
}
if (!$clean) {
    require __DIR__ . '/native_fixture.inc';
    if (!hash_equals(trim(file_get_contents(getenv('RUNNER_TEMP') . '/native.sha256')), cd360_native_hash())) {
        throw new RuntimeException('Assignment rubric or grade changed during migration');
    }
}
$generator = phpunit_util::get_data_generator();
$course = $generator->create_course(['shortname' => 'A11-module']);
$student = $generator->create_user(['username' => 'a11participant', 'email' => 'a11participant@example.invalid']);
$generator->enrol_user($student->id, $course->id, 'student');
$activity = $generator->create_module('cdassessment360', ['course' => $course->id]);
$manual = new \mod_cdassessment360\manual_assessment(context_module::instance($activity->cmid));
$round = $manual->publish(0, ['Argument'], [['Absent', 'Partial', 'Supported']]);
$result = $manual->close($round, $student->id, [1]);
$manual->release($student->id, $result);
$manual->issue_grade($student->id, $result);
$item = \mod_cdassessment360\gradebook::item($activity);
$grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $student->id]);
if ((float)$grade->finalgrade !== 50.0 || (!$clean && cd360_native_hash() !== trim(file_get_contents(getenv('RUNNER_TEMP') . '/native.sha256')))) {
    throw new RuntimeException('Unexpected result after issuing a candidate grade');
}
echo "Verified $mode installation, component version and grade 50/100.\n";
