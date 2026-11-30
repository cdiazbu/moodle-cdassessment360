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
