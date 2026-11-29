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

namespace local_inactiveusers\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: the protection list and the deletion warnings sent, both in the system context.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_inactiveusers_protect', [
            'userid' => 'privacy:metadata:protect:userid',
            'usermodified' => 'privacy:metadata:protect:usermodified',
            'timecreated' => 'privacy:metadata:protect:timecreated',
        ], 'privacy:metadata:protect');
        $collection->add_database_table('local_inactiveusers_notice', [
            'userid' => 'privacy:metadata:notice:userid',
            'stage' => 'privacy:metadata:notice:stage',
            'timesent' => 'privacy:metadata:notice:timesent',
            'timedelete' => 'privacy:metadata:notice:timedelete',
            'status' => 'privacy:metadata:notice:status',
        ], 'privacy:metadata:notice');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Contexts with data of a user: the system context, if any.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        $protect = $DB->record_exists_select('local_inactiveusers_protect', 'userid = ? OR usermodified = ?', [$userid, $userid]);
        if ($protect || $DB->record_exists('local_inactiveusers_notice', ['userid' => $userid])) {
            $list->add_system_context();
        }
        return $list;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_inactiveusers_protect}', []);
        $userlist->add_from_sql(
            'usermodified',
            'SELECT usermodified FROM {local_inactiveusers_protect} WHERE usermodified > 0',
            []
        );
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_inactiveusers_notice}', []);
    }

    /**
     * Export.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $context = \context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        $data = [];
        if ($p = $DB->get_record('local_inactiveusers_protect', ['userid' => $userid])) {
            $data['protected'] = transform::datetime($p->timecreated);
        }
        $made = $DB->count_records('local_inactiveusers_protect', ['usermodified' => $userid]);
        if ($made) {
            $data['protectedothers'] = $made;
        }
        foreach ($DB->get_records('local_inactiveusers_notice', ['userid' => $userid], 'stage') as $n) {
            $data['warnings'][] = [
                'stage' => $n->stage,
                'timesent' => transform::datetime($n->timesent),
                'timedelete' => transform::datetime($n->timedelete),
                'sent' => transform::yesno((int)$n->status === \local_inactiveusers\local\finder::SENT),
            ];
        }
        if ($data) {
            writer::with_context($context)->export_data([get_string('pluginname', 'local_inactiveusers')], (object)$data);
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('local_inactiveusers_protect');
            $DB->delete_records('local_inactiveusers_notice');
        }
    }

    /**
     * Delete the data of one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        if (in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            self::delete_users([(int)$contextlist->get_user()->id]);
        }
    }

    /**
     * Delete the data of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context() instanceof \context_system) {
            self::delete_users($userlist->get_userids());
        }
    }

    /**
     * Removes the users' rows; where a user protected others, the protection stays but no longer names them.
     *
     * @param int[] $userids
     */
    private static function delete_users(array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('local_inactiveusers_protect', "userid $in", $params);
        $DB->delete_records_select('local_inactiveusers_notice', "userid $in", $params);
        $DB->set_field_select('local_inactiveusers_protect', 'usermodified', 0, "usermodified $in", $params);
    }
}
