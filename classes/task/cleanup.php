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
 * Scheduled task: deletes inactive accounts, only if switched on in the settings.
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
     * Deletes up to "maxperrun" inactive accounts.
     */
    public function execute(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        if (!get_config('local_inactiveusers', 'enabled')) {
            mtrace('Inactive users: switched off in the settings, nothing deleted.');
            return;
        }
        $max = max(1, (int)(get_config('local_inactiveusers', 'maxperrun') ?: 100));
        $deleted = 0;
        foreach (\local_inactiveusers\local\finder::candidates($max) as $candidate) {
            $user = $DB->get_record('user', ['id' => $candidate->id, 'deleted' => 0]);
            if (!$user || is_siteadmin($user)) {
                continue;
            }
            try {
                delete_user($user);
                $deleted++;
            } catch (\Throwable $e) {
                mtrace("Inactive users: account {$user->id} could not be deleted: " . $e->getMessage());
            }
        }
        mtrace("Inactive users: $deleted accounts deleted (inactive for more than " .
            \local_inactiveusers\local\finder::days() . " days).");
    }
}
