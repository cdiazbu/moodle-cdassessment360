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
 * Compare visible perspectives on one subject and one immutable rubric at a time.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_cdassessment360;

use context_module;
use moodle_exception;

/**
 * Build a read-only comparison from approved sources.
 */
final class comparison {
    /**
     * Build versioned rows using only records the viewer may see.
     *
     * @param context_module $context Activity
     * @param int $subjectid Student being assessed
     * @return array Versions newest first; values are raw positions on the three-level scale
     */
    public static function for_subject(context_module $context, int $subjectid): array {
        global $USER;
        require_capability('mod/cdassessment360:view', $context);
        $manual = new manual_assessment($context);
        $teacher = has_capability('mod/cdassessment360:evaluate', $context);
        if (!$teacher && $subjectid !== (int)$USER->id) {
            throw new moodle_exception('invalidsubject', 'mod_cdassessment360');
        }
        $history = $teacher ? $manual->history($subjectid) : $manual->my_history();
        $peers = (new peer_reviews($context))->published_for($subjectid);
        $versions = [];
        $current = $manual->current_rubric();
        if ($current) {
            $versions[$current->id] = self::version($current);
        }
        foreach ($history as $result) {
            $version = (int)$result->rubricid;
            $versions[$version] ??= self::version($result);
            $self = (int)$result->perspective === manual_assessment::SELF;
            $published = (int)$result->state === manual_assessment::PUBLISHED;
            $state = $self ? 'selfsubmitted' : ($published ? 'publishedteacher' : 'closedteacher');
            foreach (json_decode($result->selections, true, flags: JSON_THROW_ON_ERROR) as $i => $level) {
                $versions[$version]['rows'][$i][$self ? 'self' : 'teacher'] = ['level' => $level, 'state' => $state];
            }
        }
        foreach ($peers as $peer) {
            $version = (int)$peer->rubricid;
            $versions[$version] ??= self::version($peer);
            $focus = $peer->contribution ? 'contribution' : 'peer';
            foreach (json_decode($peer->selections, true, flags: JSON_THROW_ON_ERROR) as $i => $level) {
                $versions[$version]['rows'][$i][$focus]['sum'] += $level;
                $versions[$version]['rows'][$i][$focus]['count']++;
            }
        }
        foreach ($versions as &$version) {
            foreach ($version['rows'] as &$row) {
                foreach (['peer', 'contribution'] as $focus) {
                    $count = $row[$focus]['count'];
                    $row[$focus]['mean'] = $count ? $row[$focus]['sum'] / $count : null;
                }
                $values = array_filter([
                    $row['self']['level'] ?? null, $row['teacher']['level'] ?? null, $row['peer']['mean'],
                ], static fn($value) => $value !== null);
                $row['spread'] = count($values) >= 2 ? max($values) - min($values) : null;
            }
            unset($row);
        }
        unset($version);
        uasort($versions, static fn(array $a, array $b): int =>
            [$b['revision'], $b['roundno']] <=> [$a['revision'], $a['roundno']]);
        return $versions;
    }

    /**
     * Start a separate comparison for the exact definition, including still-unassessed criteria.
     *
     * @param \stdClass $record Version or visible assessment
     * @return array
     */
    private static function version(\stdClass $record): array {
        $rows = [];
        foreach (json_decode($record->definition, true, flags: JSON_THROW_ON_ERROR) as $criterion) {
            $rows[] = $criterion + [
                'self' => null, 'teacher' => null,
                'peer' => ['sum' => 0, 'count' => 0], 'contribution' => ['sum' => 0, 'count' => 0],
            ];
        }
        return ['revision' => (int)$record->revision, 'roundno' => (int)$record->roundno, 'rows' => $rows];
    }
}
