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

namespace local_inactiveusers\task;

/**
 * Scheduled task: warns inactive accounts and, if switched on, deletes the ones that are due.
 *
 * Each night: warnings of accounts that were used again are removed; accounts inactive longer than the second
 * and the first warning period get their warning (each once, by message and e-mail); if "Delete automatically"
 * is on, accounts inactive for the whole period that were warned at least 30 days ago are deleted; the site
 * administrators get a summary if anything happened.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /**
     * Name in the task list.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskcleanup', 'local_inactiveusers');
    }

    /**
     * Warns, deletes, reports.
     */
    public function execute(): void {
        $finder = \local_inactiveusers\local\finder::class;
        $cleaner = \local_inactiveusers\local\cleaner::class;
        $finder::forget_returned();

        $done = ['first' => 0, 'second' => 0, 'deleted' => 0];
        if (get_config('local_inactiveusers', 'warnusers')) {
            $done['second'] = $cleaner::warn($finder::STAGE_SECOND);
            $rest = $cleaner::MAX_WARNINGS - $done['second'];
            $done['first'] = $rest > 0 ? $cleaner::warn($finder::STAGE_FIRST, $rest) : 0;
            mtrace("Inactive users: {$done['first']} first and {$done['second']} second warnings sent.");
        } else {
            mtrace('Inactive users: warnings switched off in the settings.');
        }

        if (get_config('local_inactiveusers', 'enabled')) {
            $max = max(1, (int)(get_config('local_inactiveusers', 'maxperrun') ?: 100));
            $done['deleted'] = $cleaner::delete_due($max);
            mtrace("Inactive users: {$done['deleted']} accounts deleted (inactive for more than " .
                $finder::days() . " days, warned at least " . $finder::GRACE_DAYS . " days ago).");
        } else {
            mtrace('Inactive users: automatic deletion switched off in the settings, nothing deleted.');
        }

        $cleaner::send_summary($done);
    }
}
