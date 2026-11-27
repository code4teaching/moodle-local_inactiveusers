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
     * @return string
     */
    public static function table(array $list, bool $withwarning): string {
        global $DB;
        $table = new html_table();
        $head = ['', 'colname', 'colemail', 'colauth', 'collastaccess', 'colcreated'];
        if ($withwarning) {
            $head[] = 'colwarned';
        }
        $table->head = array_map(fn($k) => $k ? get_string($k, 'local_inactiveusers') : '', $head);
        $notices = [];
        if ($withwarning && $list) {
            [$in, $params] = $DB->get_in_or_equal(array_keys($list));
            foreach ($DB->get_records_select('local_inactiveusers_notice', "userid $in", $params, 'stage') as $n) {
                $notices[$n->userid] = $n;
            }
        }
        foreach ($list as $u) {
            $row = [
                html_writer::checkbox('ids[]', $u->id, false, '', ['aria-label' => fullname($u)]),
                html_writer::link(new moodle_url('/user/profile.php', ['id' => $u->id]), s(fullname($u)))
                    . ($u->suspended ? ' ' . html_writer::span(get_string('suspended'), 'badge bg-secondary') : ''),
                s($u->email),
                s($u->auth),
                $u->lastaccess ? userdate($u->lastaccess) : get_string('colnever', 'local_inactiveusers'),
                userdate($u->timecreated),
            ];
            if ($withwarning) {
                $n = $notices[$u->id] ?? null;
                $row[] = $n ? get_string('warnedon', 'local_inactiveusers', (object)[
                    'sent' => userdate($n->timesent, get_string('strftimedate', 'langconfig')),
                    'delete' => userdate($n->timedelete, get_string('strftimedate', 'langconfig')),
                ]) : '–';
            }
            $table->data[] = $row;
        }
        return html_writer::table($table);
    }
}
