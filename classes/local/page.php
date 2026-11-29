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

use html_table;
use html_writer;
use moodle_url;

/**
 * Output helpers for the management page.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page {
    /**
     * Table of accounts with checkboxes (and the warning sent, if asked).
     *
     * @param \stdClass[] $list
     * @param bool $withwarning
     * @param int[] $pending accounts waiting for deletion (keyed by id): marked, not selectable
     * @return string
     */
    public static function table(array $list, bool $withwarning, array $pending): string {
        global $DB;
        $table = new html_table();
        $head = ['colname', 'colemail', 'colauth', 'collastaccess', 'colcreated'];
        if ($withwarning) {
            $head[] = 'colwarned';
        }
        $all = html_writer::checkbox('', 1, false, '', [
            'class' => 'local-inactiveusers-all',
            'title' => get_string('selectall', 'local_inactiveusers'),
            'aria-label' => get_string('selectall', 'local_inactiveusers'),
        ]);
        $table->head = array_merge([$all], array_map(fn($k) => get_string($k, 'local_inactiveusers'), $head));
        $pendingbadge = get_string('pending', 'local_inactiveusers');
        $notices = [];
        if ($withwarning && $list) {
            [$in, $params] = $DB->get_in_or_equal(array_keys($list));
            foreach ($DB->get_records_select('local_inactiveusers_notice', "userid $in", $params, 'stage') as $n) {
                $notices[$n->userid] = $n;
            }
        }
        foreach ($list as $u) {
            $waiting = isset($pending[$u->id]);
            // Accounts already waiting for deletion are shown, but cannot be selected again.
            $box = $waiting
                ? html_writer::checkbox('', 1, false, '', ['disabled' => 'disabled', 'aria-label' => fullname($u)])
                : html_writer::checkbox('ids[]', $u->id, false, '', ['aria-label' => fullname($u)]);
            $name = html_writer::link(new moodle_url('/user/profile.php', ['id' => $u->id]), s(fullname($u)));
            if ($u->suspended) {
                $name .= ' ' . html_writer::span(get_string('suspended'), 'badge bg-secondary');
            }
            if ($waiting) {
                $name .= ' ' . html_writer::span($pendingbadge, 'badge bg-danger');
            }
            $row = [
                $box,
                $name,
                s($u->email),
                s($u->auth),
                $u->lastaccess ? userdate($u->lastaccess) : get_string('colnever', 'local_inactiveusers'),
                userdate($u->timecreated),
            ];
            if ($withwarning) {
                $n = $notices[$u->id] ?? null;
                $dates = $n ? (object)[
                    'sent' => userdate($n->timesent, get_string('strftimedate', 'langconfig')),
                    'delete' => userdate($n->timedelete, get_string('strftimedate', 'langconfig')),
                ] : null;
                if (!$n) {
                    $row[] = '–';
                } else if ((int)$n->status === finder::FAILED) {
                    $row[] = html_writer::span(get_string('warnfailedon', 'local_inactiveusers', $dates), 'text-danger');
                } else {
                    $row[] = get_string('warnedon', 'local_inactiveusers', $dates);
                }
            }
            $table->data[] = $row;
        }
        return html_writer::table($table);
    }
}
