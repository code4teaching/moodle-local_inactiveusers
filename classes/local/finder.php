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
 * Finds inactive accounts, by stage.
 *
 * An account is inactive since the later of its last access and its creation (accounts that never logged in are
 * therefore kept for the whole period after creation). Stages:
 *  - STAGE_FIRST: inactive longer than the first warning period (default 182 days),
 *  - STAGE_SECOND: inactive longer than the second warning period (default 273 days),
 *  - STAGE_DELETE: inactive longer than the deletion period (default 365 days).
 *
 * Never included: site administrators, the guest account, deleted accounts, accounts of other MNet hosts, and
 * the exclusions an administrator sets: suspended accounts (unless chosen otherwise), excluded authentication
 * methods (default nologin and webservice), holders of local/inactiveusers:protect in the system context,
 * members of the excluded cohort, and accounts on the protection list.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class finder {
    /** @var int Inactive longer than the first warning period. */
    public const STAGE_FIRST = 1;
    /** @var int Inactive longer than the second warning period. */
    public const STAGE_SECOND = 2;
    /** @var int Inactive longer than the deletion period. */
    public const STAGE_DELETE = 3;
    /** @var int Days between the last warning and the deletion at the least. */
    public const GRACE_DAYS = 30;

    /**
     * A checkbox setting; unset (for example after an upgrade, before the new settings were saved) counts as its
     * default.
     *
     * @param string $name
     * @param bool $default
     * @return bool
     */
    public static function setting_on(string $name, bool $default): bool {
        $value = get_config('local_inactiveusers', $name);
        return $value === false ? $default : (bool)$value;
    }

    /**
     * Deletion period in days from the settings (at least 30, default 365).
     *
     * @return int
     */
    public static function days(): int {
        return max(30, (int)(get_config('local_inactiveusers', 'days') ?: 365));
    }

    /**
     * Days of inactivity for each stage: [1 => first warning, 2 => second warning, 3 => deletion]. The warnings
     * always come before the deletion and in order, whatever the settings say.
     *
     * @return int[]
     */
    public static function stage_days(): array {
        $delete = self::days();
        $first = (int)(get_config('local_inactiveusers', 'warnfirst') ?: 182);
        $second = (int)(get_config('local_inactiveusers', 'warnsecond') ?: 273);
        $second = min(max(1, $second), $delete - 1);
        $first = min(max(1, $first), $second);
        return [self::STAGE_FIRST => $first, self::STAGE_SECOND => $second, self::STAGE_DELETE => $delete];
    }

    /**
     * Inactive accounts of a stage (that stage or later), longest unused first.
     *
     * @param int $stage STAGE_FIRST, STAGE_SECOND or STAGE_DELETE
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[] id, firstname, lastname, email, username, auth, lastaccess, timecreated, suspended, inactivesince
     */
    public static function candidates(int $stage = self::STAGE_DELETE, int $limit = 0, ?int $now = null): array {
        global $DB;
        [$sql, $params] = self::where($stage, $now ?? time());
        return $DB->get_records_sql(
            "SELECT " . self::fields() . " FROM {user} u WHERE $sql ORDER BY inactivesince, u.id",
            $params,
            0,
            $limit
        );
    }

    /**
     * Accounts in exactly this stage (for the management page), longest unused first.
     *
     * @param int $stage
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[]
     */
    public static function in_stage(int $stage, int $limit = 0, ?int $now = null): array {
        global $DB;
        $now = $now ?? time();
        [$sql, $params] = self::where($stage, $now);
        if ($stage < self::STAGE_DELETE) {
            $next = self::stage_days()[$stage + 1];
            $sql .= " AND " . self::since() . " >= :nextcut";
            $params['nextcut'] = $now - $next * DAYSECS;
        }
        return $DB->get_records_sql(
            "SELECT " . self::fields() . " FROM {user} u WHERE $sql ORDER BY inactivesince, u.id",
            $params,
            0,
            $limit
        );
    }

    /**
     * Number of inactive accounts in a stage or later.
     *
     * @param int $stage
     * @param int|null $now for tests
     * @return int
     */
    public static function count(int $stage = self::STAGE_DELETE, ?int $now = null): int {
        global $DB;
        [$sql, $params] = self::where($stage, $now ?? time());
        return $DB->count_records_sql("SELECT COUNT(1) FROM {user} u WHERE $sql", $params);
    }

    /**
     * Accounts the nightly task may delete now: inactive longer than the deletion period, and warned at least
     * GRACE_DAYS ago (a warning sent before the last access does not count; such warnings are removed anyway).
     * Without warnings sent nobody is deleted automatically, also not right after installation.
     *
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[]
     */
    public static function due(int $limit = 0, ?int $now = null): array {
        global $DB;
        $now = $now ?? time();
        [$sql, $params] = self::where(self::STAGE_DELETE, $now);
        $sql .= " AND EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                               WHERE n.userid = u.id AND n.timesent <= :graced AND n.timesent >= " . self::since() . ")";
        $params['graced'] = $now - self::GRACE_DAYS * DAYSECS;
        return $DB->get_records_sql(
            "SELECT " . self::fields() . " FROM {user} u WHERE $sql ORDER BY inactivesince, u.id",
            $params,
            0,
            $limit
        );
    }

    /**
     * Accounts that should get a warning now. Second warning: inactive longer than the second warning period
     * (deletion period included) and not warned at this stage yet. First warning: in exactly the first stage and
     * not warned yet. A warning from before the last access does not count.
     *
     * @param int $stage STAGE_FIRST or STAGE_SECOND
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[]
     */
    public static function unwarned(int $stage, int $limit = 0, ?int $now = null): array {
        global $DB;
        $now = $now ?? time();
        [$sql, $params] = self::where($stage, $now);
        if ($stage === self::STAGE_FIRST) {
            $sql .= " AND " . self::since() . " >= :nextcut";
            $params['nextcut'] = $now - self::stage_days()[self::STAGE_SECOND] * DAYSECS;
        }
        $sql .= " AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                                   WHERE n.userid = u.id AND n.stage >= :stage AND n.timesent >= " . self::since() . ")";
        $params['stage'] = $stage;
        return $DB->get_records_sql(
            "SELECT " . self::fields() . " FROM {user} u WHERE $sql ORDER BY inactivesince, u.id",
            $params,
            0,
            $limit
        );
    }

    /**
     * Removes warnings of accounts that were used again after the warning: their period starts anew.
     *
     * @return int number of removed warnings
     */
    public static function forget_returned(): int {
        global $DB;
        $ids = $DB->get_fieldset_sql(
            "SELECT n.id FROM {local_inactiveusers_notice} n
               JOIN {user} u ON u.id = n.userid
              WHERE n.timesent < " . self::since()
        );
        if ($ids) {
            $DB->delete_records_list('local_inactiveusers_notice', 'id', $ids);
        }
        return count($ids);
    }

    /**
     * Whether an account is inactive (any stage) and not excluded: checked again right before deleting it.
     *
     * @param int $userid
     * @param int $stage
     * @param int|null $now for tests
     * @return bool
     */
    public static function is_candidate(int $userid, int $stage = self::STAGE_FIRST, ?int $now = null): bool {
        global $DB;
        [$sql, $params] = self::where($stage, $now ?? time());
        return $DB->record_exists_sql("SELECT 1 FROM {user} u WHERE u.id = :one AND $sql", $params + ['one' => $userid]);
    }

    /**
     * Those of the given accounts that are inactive in the stage (or later) and not excluded, in one query.
     *
     * @param int[] $userids
     * @param int $stage
     * @param int|null $now for tests
     * @return int[]
     */
    public static function filter_candidates(array $userids, int $stage, ?int $now = null): array {
        global $DB;
        $userids = array_values(array_filter(array_unique(array_map('intval', $userids))));
        if (!$userids) {
            return [];
        }
        [$sql, $params] = self::where($stage, $now ?? time());
        [$in, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'sel');
        return array_map('intval', $DB->get_fieldset_sql(
            "SELECT u.id FROM {user} u WHERE u.id $in AND $sql ORDER BY u.id",
            $params + $inparams
        ));
    }

    /**
     * Earliest date an account will be deleted: the end of the period, and at least GRACE_DAYS after a warning sent
     * now.
     *
     * @param int $since
     * @param int|null $now for tests
     * @return int
     */
    public static function deletion_date(int $since, ?int $now = null): int {
        $now = $now ?? time();
        return max($since + self::days() * DAYSECS, $now + self::GRACE_DAYS * DAYSECS);
    }

    /**
     * Ids of the accounts that hold local/inactiveusers:protect in the system context.
     *
     * @return int[]
     */
    public static function protected_by_capability(): array {
        $users = get_users_by_capability(\context_system::instance(), 'local/inactiveusers:protect', 'u.id');
        return array_map('intval', array_keys($users));
    }

    /**
     * Excluded authentication methods from the settings.
     *
     * @return string[]
     */
    public static function excluded_auths(): array {
        $value = get_config('local_inactiveusers', 'excludeauth');
        if ($value === false) {
            $value = 'nologin,webservice';
        }
        return array_values(array_filter(array_map('trim', explode(',', (string)$value))));
    }

    /**
     * Selected columns.
     *
     * @return string
     */
    private static function fields(): string {
        return 'u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, '
            . 'u.email, u.username, u.auth, u.lastaccess, u.timecreated, u.suspended, '
            . self::since() . ' AS inactivesince';
    }

    /**
     * SQL for "inactive since": the later of last access and creation.
     *
     * @return string
     */
    private static function since(): string {
        return 'CASE WHEN u.lastaccess > u.timecreated THEN u.lastaccess ELSE u.timecreated END';
    }

    /**
     * SQL condition for a stage and all exclusions.
     *
     * @param int $stage
     * @param int $now
     * @return array [sql, params]
     */
    private static function where(int $stage, int $now): array {
        global $DB, $CFG;
        $days = self::stage_days()[$stage] ?? self::days();

        $keep = array_filter(array_map('intval', explode(',', $CFG->siteadmins ?? '')));
        $keep[] = (int)$CFG->siteguest;
        $keep = array_merge($keep, self::protected_by_capability());
        [$notin, $params] = $DB->get_in_or_equal(array_unique($keep), SQL_PARAMS_NAMED, 'keep', false);

        $sql = "u.deleted = 0 AND u.mnethostid = :local AND u.id $notin AND " . self::since() . " < :cutoff
                AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_protect} p WHERE p.userid = u.id)";
        $params += ['local' => $CFG->mnet_localhost_id, 'cutoff' => $now - $days * DAYSECS];

        if (!self::setting_on('includesuspended', false)) {
            $sql .= " AND u.suspended = 0";
        }
        $auths = self::excluded_auths();
        if ($auths) {
            [$authsql, $authparams] = $DB->get_in_or_equal($auths, SQL_PARAMS_NAMED, 'auth', false);
            $sql .= " AND u.auth $authsql";
            $params += $authparams;
        }
        $cohort = (int)get_config('local_inactiveusers', 'cohort');
        if ($cohort) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM {cohort_members} cm WHERE cm.userid = u.id AND cm.cohortid = :cohort)";
            $params['cohort'] = $cohort;
        }
        return [$sql, $params];
    }
}
