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

use local_inactiveusers\local\cleaner;
use local_inactiveusers\local\finder;

/**
 * Scheduled task: warns inactive accounts and deletes the ones that are due, if "Delete automatically" is on.
 *
 * Each night: warnings of accounts that were used again are removed; then, only if switched on, accounts
 * inactive longer than the second and the first warning period get their warning (each once, by message and
 * e-mail), accounts past the deletion date named in their warning are deleted, and the site administrators get
 * a summary if anything happened.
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
        finder::forget_returned();

        // Warnings only go out when the deletion they announce will happen.
        if (!finder::setting_on('enabled', false)) {
            mtrace('Inactive users: automatic deletion switched off in the settings, nobody warned or deleted.');
            return;
        }
        $done = ['first' => 0, 'second' => 0, 'failed' => 0, 'deleted' => 0];
        // At most this many warnings a night (sent and failed together): mail servers limit bulk email.
        $limit = finder::max_warnings();
        $failed = 0;
        $done['second'] = cleaner::warn(finder::STAGE_SECOND, $limit, null, $failed);
        $rest = $limit - $done['second'] - $failed;
        $done['first'] = $rest > 0 ? cleaner::warn(finder::STAGE_FIRST, $rest, null, $failed) : 0;
        $done['failed'] = $failed;
        mtrace("Inactive users: {$done['first']} first and {$done['second']} second warnings sent, {$failed} could not be " .
            "sent (tried again in " . finder::RETRY_DAYS . " days, not deleted automatically meanwhile).");

        $done['deleted'] = cleaner::delete_due(finder::max_deletions());
        mtrace("Inactive users: {$done['deleted']} accounts deleted (inactive for more than " .
            finder::days() . " days, past the date in the warning).");

        cleaner::send_summary($done);
    }
}
