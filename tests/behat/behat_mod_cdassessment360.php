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
 * Browser checks for direct collective evidence downloads.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use Behat\Mink\Exception\ExpectationException;

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Exercise the same evidence URL with each participant's current Moodle session.
 */
class behat_mod_cdassessment360 extends behat_base {
    /** @var string Direct URL captured from the teacher's page. */
    private string $evidenceurl;

    /**
     * Seed one reviewable run through the production service with a deterministic offline response.
     *
     * @Given a fictional AI proposal exists in :activity for :username
     * @param string $activity Activity name
     * @param string $username Fixture teacher
     */
    public function create_ai_fixture(string $activity, string $username): void {
        global $DB, $USER;
        $module = $DB->get_record('cdassessment360', ['name' => $activity], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('cdassessment360', $module->id);
        $context = context_module::instance($cm->id);
        $original = $USER;
        \core\session\manager::set_user(core_user::get_user_by_username($username));
        try {
            $version = (new \mod_cdassessment360\manual_assessment($context))->publish(
                0,
                ['Measurement'],
                [['Missing', 'Partial', 'Supported']],
            );
            $provider = static fn(): string => json_encode([[
                'criterion' => 0, 'level' => 2, 'ref' => 'E1', 'quote' => '120 grams',
                'reason' => 'A measurement was recorded.', 'limitation' => 'Only two trials.',
            ]]);
            (new \mod_cdassessment360\ai_proposals($context, $provider))->propose($version, bin2hex(random_bytes(16)));
        } finally {
            \core\session\manager::set_user($original);
        }
    }

    /**
     * Run the optional desktop screen reader against the live synthetic student page.
     *
     * @Then I check the comparison with the configured screen reader
     */
    public function check_comparison_reader(): void {
        if (getenv('CD360_READER_CHECK') !== '1') {
            return;
        }
        $page = new moodle_url($this->getSession()->getCurrentUrl());
        $login = new moodle_url('/auth/tests/behat/login.php', [
            'username' => 'learner', 'wantsurl' => $page->out_as_local_url(false),
        ]);
        $runner = getenv('GITHUB_WORKSPACE') . '/plugin/.github/qa/reader.sh';
        $command = ['xvfb-run', '-a', 'dbus-run-session', '--', 'bash', $runner, $login->out(false)];
        $process = new \Symfony\Component\Process\Process($command);
        $process->setTimeout(100);
        $process->mustRun();
    }

    /**
     * Check the actual theme-served activity image in the open Moodle chooser.
     *
     * @Then the assessment icon loads in the activity chooser
     */
    public function check_activity_icon(): void {
        $script = "Array.from(document.querySelectorAll('.modal-body img')).some(img =>
            img.src.includes('cdassessment360') && img.complete && img.naturalWidth > 0)";
        if (!$this->getSession()->wait(5000, $script)) {
            throw new ExpectationException('Missing or broken assessment icon.', $this->getSession());
        }
        $this->save_workspace_image('activity-chooser');
    }

    /**
     * Capture the teacher workspace or the chooser on the test site.
     *
     * @Then I capture the assessment workspace
     * @Then I capture the :name pilot screen
     * @param string $name Evidence filename without extension
     */
    public function save_workspace_image(string $name = 'assessment-workspace'): void {
        $directory = getenv('CD360_EVIDENCE');
        if ($directory && in_array($name, ['activity-chooser', 'assessment-workspace', 'review-excerpt', 'grade-preview'], true)) {
            file_put_contents($directory . '/' . $name . '.png', $this->getSession()->getScreenshot());
        }
    }

    /**
     * Check that the two workspace panels stack on a phone and stay within the activity.
     *
     * @Then the workspace fits a phone screen
     */
    public function check_mobile_workspace(): void {
        $session = $this->getSession();
        $width = $session->evaluateScript('window.outerWidth');
        $height = $session->evaluateScript('window.outerHeight');
        try {
            $session->resizeWindow(390, 844);
            $test = "(() => {
                const workspace = document.querySelector('.cd360-intro');
                const hero = workspace.querySelector('.cd360-hero').getBoundingClientRect();
                const plan = workspace.querySelector('.cd360-plan').getBoundingClientRect();
                return innerWidth < 500 && getComputedStyle(workspace).display === 'grid'
                    && plan.top >= hero.bottom - 1 && workspace.scrollWidth <= workspace.clientWidth + 1
                    && plan.right <= innerWidth + 1;
            })()";
            if (!$session->wait(5000, $test)) {
                throw new ExpectationException('Workspace panels do not fit the mobile viewport.', $session);
            }
            $session->executeScript("document.querySelector('.cd360-intro').scrollIntoView({block: 'center'})");
            $directory = getenv('CD360_EVIDENCE');
            if ($directory) {
                file_put_contents($directory . '/workspace-mobile.png', $session->getScreenshot());
            }
        } finally {
            $session->resizeWindow($width, $height);
        }
    }

    /**
     * Remember the actual URL presented by Moodle.
     *
     * @Given I remember the team evidence link
     */
    public function remember_team_evidence(): void {
        $this->evidenceurl = $this->find('link', 'Download reviewed evidence')->getAttribute('href');
        if (!preg_match('~/evidence/[0-9]+/evidence\.txt$~', $this->evidenceurl)) {
            throw new ExpectationException('Expected a neutral evidence path.', $this->getSession());
        }
    }

    /**
     * Request the saved URL again and check both HTTP status and response contents.
     *
     * @Then the team evidence request returns :status
     * @param string $status Expected HTTP response code
     */
    public function check_team_evidence(string $status): void {
        $headers = ['Cookie' => 'MoodleSession=' . $this->getSession()->getCookie('MoodleSession')];
        $response = download_file_content($this->evidenceurl, $headers, null, true);
        if ((string)$response->status !== $status) {
            throw new ExpectationException('Unexpected HTTP status: ' . $response->status, $this->getSession());
        }
        if ($status === '200') {
            $headers = implode("\n", $response->headers);
            if (
                !preg_match('/content-disposition:.*attachment.*evidence\.txt/i', $headers)
                || stripos($headers, 'Reviewer-Synthetic') !== false || trim($response->results) !== 'Prototype completed.'
            ) {
                throw new ExpectationException('Unexpected evidence content or download headers.', $this->getSession());
            }
        } else if (str_contains($response->results, 'Prototype completed.')) {
            throw new ExpectationException('Denied response contained evidence.', $this->getSession());
        }
    }
}
