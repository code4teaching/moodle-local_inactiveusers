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
    /** @var int Upper bound for the setting "Warnings at most per night" (the rest follows the next nights). */
    public const MAX_WARNINGS = 500;

    /**
     * Sends the warnings that are due for a stage, each only once. A warning that cannot be sent (no valid address,
     * email switched off for the account, sending failed) is kept as failed: tried again after RETRY_DAYS, and
     * the account is not deleted automatically meanwhile.
     *
     * @param int $stage finder::STAGE_FIRST or finder::STAGE_SECOND
     * @param int $limit attempts at most (sent and failed together)
     * @param int|null $now for tests
     * @param int $failed increased by the number of warnings that could not be sent
     * @return int number of warnings sent
     */
    public static function warn(int $stage, int $limit, ?int $now = null, int &$failed = 0): int {
        global $DB;
        $now = $now ?? time();
        $sent = 0;
        foreach (finder::unwarned($stage, $limit, $now) as $candidate) {
            $user = $DB->get_record('user', ['id' => $candidate->id, 'deleted' => 0]);
            if (!$user) {
                continue;
            }
            $timedelete = finder::deletion_date((int)$candidate->inactivesince, $now, $stage);
            if ($stage === finder::STAGE_SECOND) {
                // Never earlier than the date the first warning named.
                $first = $DB->get_field('local_inactiveusers_notice', 'timedelete', [
                    'userid' => $user->id, 'stage' => finder::STAGE_FIRST, 'status' => finder::SENT,
                ]);
                $timedelete = max($timedelete, (int)$first);
            }
            $ok = self::deliverable($user);
            if ($ok) {
                try {
                    self::send_warning($user, $stage, $timedelete);
                } catch (\Throwable $e) {
                    mtrace("Inactive users: warning to account {$user->id} failed: " . $e->getMessage());
                    $ok = false;
                }
            }
            $DB->delete_records('local_inactiveusers_notice', ['userid' => $user->id, 'stage' => $stage]);
            $DB->insert_record('local_inactiveusers_notice', (object)[
                'userid' => $user->id, 'stage' => $stage, 'timesent' => $now, 'timedelete' => $timedelete,
                'status' => $ok ? finder::SENT : finder::FAILED,
            ]);
            if ($ok) {
                $sent++;
            } else {
                $failed++;
            }
        }
        return $sent;
    }

    /**
     * Whether a warning email can reach the account: a valid address, email not switched off, not over the bounce
     * threshold.
     *
     * @param \stdClass $user
     * @return bool
     */
    public static function deliverable(\stdClass $user): bool {
        return !empty($user->email) && validate_email($user->email) && empty($user->emailstop)
            && !over_bounce_threshold($user);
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
        global $DB;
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
            $exists = $id && $DB->record_exists('user', ['id' => $id, 'deleted' => 0]);
            if ($exists && !$DB->record_exists('local_inactiveusers_protect', ['userid' => $id])) {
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
     * @param array $done ['first' => int, 'second' => int, 'failed' => int, 'deleted' => int]
     * @return int number of administrators notified
     */
    public static function send_summary(array $done): int {
        if (!array_sum($done) || !finder::setting_on('adminsummary', true)) {
            return 0;
        }
        $url = new \moodle_url('/local/inactiveusers/index.php');
        $a = (object)($done + [
            'failed' => 0,
            'site' => format_string(get_site()->fullname),
            'url' => $url->out(false),
        ]);
        $n = 0;
        foreach (get_admins() as $admin) {
            $sent = self::notify(
                $admin,
                'summary',
                get_string('summary_subject', 'local_inactiveusers', $a),
                get_string('summary_body', 'local_inactiveusers', $a),
                $a->url,
                get_string('manage', 'local_inactiveusers')
            );
            if ($sent) {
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
        $body = $stage === finder::STAGE_SECOND ? 'warning_body_last' : 'warning_body';
        $sent = self::notify(
            $user,
            'warning',
            $sm->get_string('warning_subject', 'local_inactiveusers', $a, $lang),
            $sm->get_string($body, 'local_inactiveusers', $a, $lang),
            $a->url,
            $sm->get_string('warning_login', 'local_inactiveusers', null, $lang)
        );
        if (!$sent) {
            throw new \moodle_exception('warningfailed', 'local_inactiveusers');
        }
    }

    /**
     * Sends one notification (popup and e-mail as the message settings allow) from the no-reply address.
     *
     * @param \stdClass $to
     * @param string $name message provider: warning or summary
     * @param string $subject
     * @param string $body plain text
     * @param string $url link shown with the notification
     * @param string $urlname
     * @return bool
     */
    private static function notify(\stdClass $to, string $name, string $subject, string $body, string $url, string $urlname): bool {
        $message = new \core\message\message();
        $message->courseid = SITEID;
        $message->component = 'local_inactiveusers';
        $message->name = $name;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $to;
        $message->subject = $subject;
        $message->fullmessage = $body;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url;
        $message->contexturlname = $urlname;
        return (bool)message_send($message);
    }
}
