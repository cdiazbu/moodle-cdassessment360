<?php
// Isolated runner only. Neither external credentials nor student submissions are used.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true') {
    exit(1);
}
define('CLI_SCRIPT', true);
require getcwd() . '/moodle/config.php';
require_once($CFG->libdir . '/phpunit/classes/util.php');
// This disposable CLI process talks only to the loopback model port. Keep the rest of the loopback range blocked.
$CFG->curlsecurityallowedport = '11434';
$CFG->curlsecurityblockedhosts = str_replace(
    '127.0.0.0/8',
    "127.0.0.0\n127.0.0.2-127.255.255.255",
    $CFG->curlsecurityblockedhosts,
);
\core\session\manager::set_user(get_admin());
$generator = phpunit_util::get_data_generator();
$course = $generator->create_course();
$teacher = $generator->create_and_enrol($course, 'editingteacher');
$activity = $generator->create_module('cdassessment360', ['course' => $course->id, 'enableai' => 1]);
$context = context_module::instance($activity->cmid);
\core\session\manager::set_user($teacher);
set_config('enableai', 1, 'mod_cdassessment360');
set_config('apikey', 'local-runner-only', 'aiprovider_openai');
set_config('action_generate_text_model', 'qwen2.5:7b', 'aiprovider_openai');
set_config('action_generate_text_endpoint', 'http://127.0.0.1:11434/v1/chat/completions', 'aiprovider_openai');
\core\plugininfo\aiprovider::enable_plugin('openai', 1);
\core_ai\manager::user_policy_accepted($teacher->id, $context->id);
foreach ([
    'Compare heat losses from two fictional insulation materials using recorded temperatures.',
    'Defend a fictional town transport plan orally using arguments and a counterargument.',
    'Design a paper bridge as a team and justify a revision using measured load.',
] as $brief) {
    $items = \mod_cdassessment360\rubric_designer::draft($context, $brief, 3);
    echo json_encode(['brief' => $brief, 'criteria' => $items], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
