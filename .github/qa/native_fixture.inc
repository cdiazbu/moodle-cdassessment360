<?php
// CI only. Loaded by the isolated migration workflow.
function cd360_seed_native_fixture(): void {
    global $CFG;
    require_once($CFG->libdir . '/phpunit/classes/util.php');
    \core\session\manager::set_user(get_admin());
    $generator = phpunit_util::get_data_generator();
    $course = $generator->create_course(['shortname' => 'A11-native']);
    $assign = $generator->create_module('assign', ['course' => $course->id, 'grade' => 100]);
    $student = $generator->create_user(['username' => 'a11native', 'email' => 'a11native@example.invalid']);
    $generator->enrol_user($student->id, $course->id, 'student');
    $context = context_module::instance($assign->cmid);
    \local_rubricaia\publisher::apply($context, $assign->id, \local_rubricaia\workshop::example());
    $result = grade_update('mod/assign', $course->id, 'mod', 'assign', $assign->id, 0,
        ['userid' => $student->id, 'rawgrade' => 75]);
    if ($result !== GRADE_UPDATE_OK) {
        throw new RuntimeException('Unable to seed the native grade');
    }
    file_put_contents(getenv('RUNNER_TEMP') . '/native.sha256', cd360_native_hash());
}

function cd360_native_hash(): string {
    global $DB;
    $course = $DB->get_record('course', ['shortname' => 'A11-native'], '*', MUST_EXIST);
    $assign = $DB->get_record('assign', ['course' => $course->id], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('assign', $assign->id, 0, false, MUST_EXIST);
    $manager = \local_rubricaia\publisher::manager(context_module::instance($cm->id));
    $definition = $manager->get_controller('rubric')->get_definition();
    $item = $DB->get_record('grade_items', ['itemmodule' => 'assign', 'iteminstance' => $assign->id, 'itemnumber' => 0], '*', MUST_EXIST);
    $grade = $DB->get_record('grade_grades', ['itemid' => $item->id, 'rawgrade' => 75], '*', MUST_EXIST);
    if ($manager->get_active_method() !== 'rubric' || count($definition->rubric_criteria) !== 3 || (float)$grade->finalgrade !== 75.0) {
        throw new RuntimeException('Unexpected native grading state');
    }
    return hash('sha256', serialize([$definition, $item->id, $grade->userid, $grade->rawgrade, $grade->finalgrade]));
}
