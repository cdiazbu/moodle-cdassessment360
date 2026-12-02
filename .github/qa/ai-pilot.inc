<?php
// Isolated runner only. Neither external credentials nor student submissions are used.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true') {
    exit(1);
}
define('CLI_SCRIPT', true);
require getcwd() . '/moodle/config.php';
require_once($CFG->libdir . '/phpunit/classes/util.php');
\core\session\manager::set_user(get_admin());
$generator = phpunit_util::get_data_generator();
$course = $generator->create_course();
$teacher = $generator->create_and_enrol($course, 'editingteacher');
$activity = $generator->create_module('cdassessment360', ['course' => $course->id, 'enableai' => 1]);
$context = context_module::instance($activity->cmid);
\core\session\manager::set_user($teacher);
set_config('enableai', 1, 'mod_cdassessment360');
set_config('apikey', 'local-runner-only', 'aiprovider_openai');
set_config('action_generate_text_model', 'cd360-pilot', 'aiprovider_openai');
set_config('action_generate_text_endpoint', 'http://127.0.0.1:11434/v1/chat/completions', 'aiprovider_openai');
\core\plugininfo\aiprovider::enable_plugin('openai', 1);
\core_ai\manager::user_policy_accepted($teacher->id, $context->id);
// The CLI runner hosts Moodle and the model on the same machine.
$CFG->curlsecurityallowedport = '11434';
$blocked = array_diff(preg_split('/\R/', $CFG->curlsecurityblockedhosts), ['127.0.0.0/8', 'localhost']);
$blocked[] = '127.0.0.0';
$blocked[] = '127.0.0.2-127.255.255.255';
$CFG->curlsecurityblockedhosts = implode("\n", $blocked);
$endpoint = get_config('aiprovider_openai', 'action_generate_text_endpoint');
if ((new \core\files\curl_security_helper())->url_is_blocked($endpoint)) {
    throw new RuntimeException('The local inference endpoint is unavailable to the test process.');
}
$SESSION->lang = 'es';
foreach ([
    'Compara la pérdida de calor de dos materiales ficticios usando las temperaturas iniciales y finales.',
    'Defiende oralmente un plan ficticio de transporte municipal con argumentos y un contraargumento.',
    'Diseña en equipo un puente de papel y justifica una modificación a partir de la carga medida.',
] as $brief) {
    $items = \mod_cdassessment360\rubric_designer::draft($context, $brief, 3);
    echo json_encode(['brief' => $brief, 'criteria' => $items], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
