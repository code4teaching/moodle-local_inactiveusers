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

namespace local_inactiveusers\local;

/**
 * Finds the accounts that the cleanup would delete.
 *
 * An account counts as inactive if its last access and its creation are both older than the period
 * (accounts that never logged in are therefore kept for one period after creation).
 * Never included: site administrators, the guest account, deleted accounts and accounts of other MNet hosts.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class finder {
    /**
     * Inactivity period in days from the settings (at least 30, default 365).
     *
     * @return int
     */
    public static function days(): int {
        return max(30, (int)(get_config('local_inactiveusers', 'days') ?: 365));
    }

    /**
     * The inactive accounts, longest unused first.
     *
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[] id, firstname, lastname, email, username, auth, lastaccess, timecreated
     */
    public static function candidates(int $limit = 0, ?int $now = null): array {
        global $DB, $CFG;
        $cutoff = ($now ?? time()) - self::days() * DAYSECS;
        [$sql, $params] = self::where($cutoff);
        $fields = 'u.id, u.firstname, u.lastname, u.email, u.username, u.auth, u.lastaccess, u.timecreated';
        return $DB->get_records_sql(
            "SELECT $fields FROM {user} u WHERE $sql ORDER BY u.lastaccess, u.timecreated, u.id",
            $params,
            0,
            $limit
        );
    }

    /**
     * Number of inactive accounts.
     *
     * @param int|null $now for tests
     * @return int
     */
    public static function count(?int $now = null): int {
        global $DB;
        [$sql, $params] = self::where(($now ?? time()) - self::days() * DAYSECS);
        return $DB->count_records_sql("SELECT COUNT(1) FROM {user} u WHERE $sql", $params);
    }

    /**
     * SQL condition.
     *
     * @param int $cutoff
     * @return array [sql, params]
     */
    private static function where(int $cutoff): array {
        global $DB, $CFG;
        $keep = array_filter(array_map('intval', explode(',', $CFG->siteadmins ?? '')));
        $keep[] = (int)$CFG->siteguest;
        [$notin, $params] = $DB->get_in_or_equal($keep, SQL_PARAMS_NAMED, 'keep', false);
        $sql = "u.deleted = 0 AND u.mnethostid = :local AND u.id $notin
                AND u.lastaccess < :cutoff1 AND u.timecreated < :cutoff2";
        return [$sql, $params + ['local' => $CFG->mnet_localhost_id, 'cutoff1' => $cutoff, 'cutoff2' => $cutoff]];
    }
}
