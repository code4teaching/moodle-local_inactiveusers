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
    /** @var int Days between the last warning and the deletion at the least, and between the two warnings. */
    public const GRACE_DAYS = 30;
    /** @var int Days before a warning that could not be sent is tried again. */
    public const RETRY_DAYS = 7;
    /** @var int Warning status: sent. */
    public const SENT = 0;
    /** @var int Warning status: could not be sent (no valid address, email switched off, sending failed). */
    public const FAILED = 1;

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
     * @return \stdClass[] id, name fields, email, username, auth, lastaccess, timecreated, suspended, inactivesince
     */
    public static function candidates(int $stage = self::STAGE_DELETE, int $limit = 0, ?int $now = null): array {
        return self::select(self::where($stage, $now ?? time()), $limit);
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
        return self::select(self::where($stage, $now ?? time(), true), $limit);
    }

    /**
     * Accounts the nightly task may delete now: inactive longer than the deletion period, sent the second warning,
     * and past every deletion date named in a sent warning (never earlier than GRACE_DAYS after the second
     * warning). Without both warnings nobody is deleted automatically, also not right after installation, nor when a
     * warning could not be sent; lowering the period later does not bring a deletion forward. Warnings from before
     * the last access do not count.
     *
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[]
     */
    public static function due(int $limit = 0, ?int $now = null): array {
        $now = $now ?? time();
        [$sql, $params] = self::where(self::STAGE_DELETE, $now);
        $valid = "n.userid = u.id AND n.timesent >= " . self::since();
        $sql .= " AND EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                               WHERE $valid AND n.stage = :laststage AND n.status = :lastsent)
                  AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                                   WHERE $valid AND n.status = :datesent AND n.timedelete > :now)";
        $params += ['laststage' => self::STAGE_SECOND, 'lastsent' => self::SENT, 'datesent' => self::SENT, 'now' => $now];
        return self::select([$sql, $params], $limit);
    }

    /**
     * Accounts that should get a warning now; a warning from before the last access does not count.
     *
     * First warning: inactive longer than the first warning period (later stages included, so accounts that were
     * already old when the plugin was switched on start with the first warning too) and no warning sent yet.
     * Second warning: inactive longer than the second warning period, the first warning sent at least GRACE_DAYS
     * ago, and no second warning sent yet. A warning that could not be sent is tried again after RETRY_DAYS.
     *
     * @param int $stage STAGE_FIRST or STAGE_SECOND
     * @param int $limit 0 = all
     * @param int|null $now for tests
     * @return \stdClass[]
     */
    public static function unwarned(int $stage, int $limit = 0, ?int $now = null): array {
        $now = $now ?? time();
        [$sql, $params] = self::where($stage, $now);
        $valid = "n.userid = u.id AND n.timesent >= " . self::since();
        $sql .= " AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                                   WHERE $valid AND n.stage >= :stage AND n.status = :sent)
                  AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                                   WHERE $valid AND n.stage = :failedstage AND n.status = :failed AND n.timesent > :retry)";
        $params += ['stage' => $stage, 'sent' => self::SENT, 'failedstage' => $stage, 'failed' => self::FAILED,
            'retry' => $now - self::RETRY_DAYS * DAYSECS];
        if ($stage === self::STAGE_SECOND) {
            $sql .= " AND EXISTS (SELECT 1 FROM {local_inactiveusers_notice} n
                                   WHERE $valid AND n.stage = :firststage AND n.status = :firstsent AND n.timesent <= :grace)";
            $params += ['firststage' => self::STAGE_FIRST, 'firstsent' => self::SENT, 'grace' => $now - self::GRACE_DAYS * DAYSECS];
        }
        return self::select([$sql, $params], $limit);
    }

    /**
     * Accounts whose last warning could not be sent (for the management page): not deleted automatically.
     *
     * @return int
     */
    public static function count_failed(): int {
        global $DB;
        return $DB->count_records_sql(
            "SELECT COUNT(DISTINCT n.userid) FROM {local_inactiveusers_notice} n
               JOIN {user} u ON u.id = n.userid AND u.deleted = 0
              WHERE n.status = :failed AND n.timesent >= " . self::since() . "
                AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_notice} s
                                 WHERE s.userid = n.userid AND s.stage >= n.stage AND s.status = :sent)",
            ['failed' => self::FAILED, 'sent' => self::SENT]
        );
    }

    /**
     * Warnings sent at most per night (setting, 1 to 500, default 50): many mail servers limit how many emails
     * may go out in a short time.
     *
     * @return int
     */
    public static function max_warnings(): int {
        return min(500, max(1, (int)(get_config('local_inactiveusers', 'maxwarnings') ?: 50)));
    }

    /**
     * Deletions at most per night (setting, default 50).
     *
     * @return int
     */
    public static function max_deletions(): int {
        return max(1, (int)(get_config('local_inactiveusers', 'maxperrun') ?: 50));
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
     * Whether an account is inactive in the stage (or later) and not excluded: checked again right before deleting.
     *
     * @param int $userid
     * @param int $stage
     * @param int|null $now for tests
     * @return bool
     */
    public static function is_candidate(int $userid, int $stage = self::STAGE_FIRST, ?int $now = null): bool {
        return self::filter_candidates([$userid], $stage, $now) !== [];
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
     * Earliest date an account will be deleted, named in a warning sent now: the end of the period, and at least
     * GRACE_DAYS after the second warning (after a first warning: twice GRACE_DAYS, as the second follows at the
     * earliest GRACE_DAYS later).
     *
     * @param int $since
     * @param int|null $now for tests
     * @param int $stage the warning: STAGE_FIRST or STAGE_SECOND
     * @return int
     */
    public static function deletion_date(int $since, ?int $now = null, int $stage = self::STAGE_SECOND): int {
        $now = $now ?? time();
        $grace = ($stage === self::STAGE_FIRST ? 2 : 1) * self::GRACE_DAYS * DAYSECS;
        return max($since + self::days() * DAYSECS, $now + $grace);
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
     * Runs a condition from where() and returns the accounts, longest unused first.
     *
     * @param array $where [sql, params]
     * @param int $limit 0 = all
     * @return \stdClass[]
     */
    private static function select(array $where, int $limit): array {
        global $DB;
        [$sql, $params] = $where;
        return $DB->get_records_sql(
            "SELECT " . self::fields() . " FROM {user} u WHERE $sql ORDER BY inactivesince, u.id",
            $params,
            0,
            $limit
        );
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
     * SQL condition for a stage (or exactly that stage) and all exclusions.
     *
     * @param int $stage
     * @param int $now
     * @param bool $exact only this stage, not the later ones
     * @return array [sql, params]
     */
    private static function where(int $stage, int $now, bool $exact = false): array {
        global $DB, $CFG;
        $stagedays = self::stage_days();

        $keep = array_filter(array_map('intval', explode(',', $CFG->siteadmins ?? '')));
        $keep[] = (int)$CFG->siteguest;
        $keep = array_merge($keep, self::protected_by_capability());
        [$notin, $params] = $DB->get_in_or_equal(array_unique($keep), SQL_PARAMS_NAMED, 'keep', false);

        $sql = "u.deleted = 0 AND u.mnethostid = :local AND u.id $notin AND " . self::since() . " < :cutoff
                AND NOT EXISTS (SELECT 1 FROM {local_inactiveusers_protect} p WHERE p.userid = u.id)";
        $params += ['local' => $CFG->mnet_localhost_id, 'cutoff' => $now - $stagedays[$stage] * DAYSECS];
        if ($exact && isset($stagedays[$stage + 1])) {
            $sql .= " AND " . self::since() . " >= :nextcut";
            $params['nextcut'] = $now - $stagedays[$stage + 1] * DAYSECS;
        }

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
