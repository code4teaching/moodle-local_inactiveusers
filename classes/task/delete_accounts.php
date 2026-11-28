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
 * Ad hoc task: deletes accounts an administrator chose on the management page, in the background, so that hundreds
 * of accounts do not run into the web server's time limit. Each account is checked again right before deletion.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_accounts extends \core\task\adhoc_task {
    /** @var int Accounts per task, so one task never runs for long. */
    public const CHUNK = 100;

    /**
     * Queues the deletion of these accounts, in tasks of CHUNK accounts.
     *
     * @param int[] $userids
     * @return int number of accounts queued
     */
    public static function queue(array $userids): int {
        $userids = array_values(array_diff(array_map('intval', $userids), array_keys(self::pending())));
        foreach (array_chunk($userids, self::CHUNK) as $chunk) {
            $task = new self();
            $task->set_custom_data(['userids' => $chunk]);
            \core\task\manager::queue_adhoc_task($task);
        }
        return count($userids);
    }

    /**
     * Accounts waiting in a queued deletion task.
     *
     * @return int[] user ids, keyed by id
     */
    public static function pending(): array {
        $ids = [];
        foreach (\core\task\manager::get_adhoc_tasks(self::class) as $task) {
            foreach ($task->get_custom_data()->userids ?? [] as $id) {
                $ids[(int)$id] = (int)$id;
            }
        }
        return $ids;
    }

    /**
     * Deletes the accounts of this task that are still inactive and not excluded.
     */
    public function execute(): void {
        $deleted = 0;
        $userids = $this->get_custom_data()->userids ?? [];
        foreach ($userids as $id) {
            if (cleaner::delete_account((int)$id, finder::STAGE_FIRST)) {
                $deleted++;
            }
        }
        mtrace("Inactive users: {$deleted} of " . count($userids) . " selected accounts deleted.");
    }
}
