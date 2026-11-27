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
 * Warns, deletes and reports: used by the nightly task and the management page.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleaner {
    /** @var int Warnings sent per run at most (the rest follows the next nights). */
    public const MAX_WARNINGS = 500;

    /**
     * Sends the warnings that are due for a stage, each only once.
     *
     * @param int $stage finder::STAGE_FIRST or finder::STAGE_SECOND
     * @param int $limit
     * @param int|null $now for tests
     * @return int number of warnings sent
     */
    public static function warn(int $stage, int $limit = self::MAX_WARNINGS, ?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $sent = 0;
        foreach (finder::unwarned($stage, $limit, $now) as $candidate) {
            $user = $DB->get_record('user', ['id' => $candidate->id, 'deleted' => 0]);
            if (!$user) {
                continue;
            }
            $timedelete = finder::deletion_date((int)$candidate->inactivesince, $now);
            try {
                self::send_warning($user, $stage, $timedelete);
            } catch (\Throwable $e) {
                mtrace("Inactive users: warning to account {$user->id} failed: " . $e->getMessage());
                continue;
            }
            $DB->delete_records('local_inactiveusers_notice', ['userid' => $user->id, 'stage' => $stage]);
            $DB->insert_record('local_inactiveusers_notice', (object)[
                'userid' => $user->id, 'stage' => $stage, 'timesent' => $now, 'timedelete' => $timedelete,
            ]);
            $sent++;
        }
        return $sent;
    }

    /**
     * Deletes the accounts that are due (inactive for the whole period and warned long enough ago).
     *
     * @param int $limit
     * @param int|null $now for tests
     * @return int number of deleted accounts
     */
    public static function delete_due(int $limit, ?int $now = null): int {
        $deleted = 0;
        foreach (finder::due($limit, $now) as $candidate) {
            if (self::delete_account((int)$candidate->id, finder::STAGE_DELETE, $now)) {
                $deleted++;
            }
        }
        return $deleted;
    }

    /**
     * Deletes one account, after checking again that it is inactive in the given stage and not excluded.
     *
     * @param int $userid
     * @param int $stage the stage the account must be in at least
     * @param int|null $now for tests
     * @return bool
     */
    public static function delete_account(int $userid, int $stage, ?int $now = null): bool {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
        if (!$user || is_siteadmin($user) || isguestuser($user) || !finder::is_candidate($userid, $stage, $now)) {
            return false;
        }
        try {
            return (bool)delete_user($user);
        } catch (\Throwable $e) {
            mtrace("Inactive users: account {$userid} could not be deleted: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Protects accounts from warnings and deletion.
     *
     * @param int[] $userids
     * @return int number newly protected
     */
    public static function protect(array $userids): int {
        global $DB, $USER;
        $n = 0;
        foreach (array_unique(array_map('intval', $userids)) as $id) {
            if ($id && $DB->record_exists('user', ['id' => $id, 'deleted' => 0])
                    && !$DB->record_exists('local_inactiveusers_protect', ['userid' => $id])) {
                $DB->insert_record('local_inactiveusers_protect', (object)[
                    'userid' => $id, 'usermodified' => $USER->id, 'timecreated' => time(),
                ]);
                $DB->delete_records('local_inactiveusers_notice', ['userid' => $id]);
                $n++;
            }
        }
        return $n;
    }

    /**
     * Lifts the protection.
     *
     * @param int[] $userids
     * @return int
     */
    public static function unprotect(array $userids): int {
        global $DB;
        $ids = array_values(array_filter(array_unique(array_map('intval', $userids))));
        if (!$ids) {
            return 0;
        }
        [$in, $params] = $DB->get_in_or_equal($ids);
        $n = $DB->count_records_select('local_inactiveusers_protect', "userid $in", $params);
        $DB->delete_records_select('local_inactiveusers_protect', "userid $in", $params);
        return $n;
    }

    /**
     * Sends the summary of a run to the site administrators, if anything happened.
     *
     * @param array $done ['first' => int, 'second' => int, 'deleted' => int]
     * @return int number of administrators notified
     */
    public static function send_summary(array $done): int {
        if (!array_sum($done) || !finder::setting_on('adminsummary', true)) {
            return 0;
        }
        $url = new \moodle_url('/local/inactiveusers/index.php');
        $a = (object)($done + [
            'site' => format_string(get_site()->fullname),
            'url' => $url->out(false),
            'enabled' => finder::setting_on('enabled', false) ? get_string('yes') : get_string('no'),
        ]);
        $n = 0;
        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->courseid = SITEID;
            $message->component = 'local_inactiveusers';
            $message->name = 'summary';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string('summary_subject', 'local_inactiveusers', $a);
            $message->fullmessage = get_string('summary_body', 'local_inactiveusers', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('manage', 'local_inactiveusers');
            if (message_send($message)) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * One warning to the account, in its own language.
     *
     * @param \stdClass $user
     * @param int $stage
     * @param int $timedelete
     */
    private static function send_warning(\stdClass $user, int $stage, int $timedelete): void {
        $sm = get_string_manager();
        $lang = $user->lang ?: null;
        $login = new \moodle_url('/login/index.php');
        $a = (object)[
            'name' => fullname($user),
            'site' => format_string(get_site()->fullname),
            'url' => $login->out(false),
            'date' => userdate($timedelete, $sm->get_string('strftimedate', 'langconfig', null, $lang), $user->timezone),
        ];
        $message = new \core\message\message();
        $message->courseid = SITEID;
        $message->component = 'local_inactiveusers';
        $message->name = 'warning';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $sm->get_string('warning_subject', 'local_inactiveusers', $a, $lang);
        $message->fullmessage = $sm->get_string($stage === finder::STAGE_SECOND ? 'warning_body_last' : 'warning_body',
            'local_inactiveusers', $a, $lang);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $a->url;
        $message->contexturlname = $sm->get_string('warning_login', 'local_inactiveusers', null, $lang);
        if (!message_send($message)) {
            throw new \moodle_exception('warningfailed', 'local_inactiveusers');
        }
    }
}
