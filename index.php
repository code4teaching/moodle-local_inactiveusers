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

/**
 * Preview: which accounts the next runs would delete.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_inactiveusers_preview');

$total = \local_inactiveusers\local\finder::count();
$list = \local_inactiveusers\local\finder::candidates(500);
$enabled = (bool)get_config('local_inactiveusers', 'enabled');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('preview', 'local_inactiveusers'));
echo $OUTPUT->notification(get_string($enabled ? 'status_on' : 'status_off', 'local_inactiveusers', (object)[
    'days' => \local_inactiveusers\local\finder::days(),
    'max' => (int)(get_config('local_inactiveusers', 'maxperrun') ?: 100),
]), $enabled ? 'warning' : 'info');
echo html_writer::tag('p', get_string('previewcount', 'local_inactiveusers', $total));

if ($list) {
    $table = new html_table();
    $columns = ['colname', 'colemail', 'colauth', 'collastaccess', 'colcreated'];
    $table->head = array_map(fn($k) => get_string($k, 'local_inactiveusers'), $columns);
    foreach ($list as $u) {
        $table->data[] = [
            html_writer::link(new moodle_url('/user/profile.php', ['id' => $u->id]), s(fullname($u))),
            s($u->email),
            s($u->auth),
            $u->lastaccess ? userdate($u->lastaccess) : get_string('colnever', 'local_inactiveusers'),
            userdate($u->timecreated),
        ];
    }
    echo html_writer::table($table);
    if ($total > count($list)) {
        echo html_writer::tag('p', get_string('previewmore', 'local_inactiveusers', $total - count($list)));
    }
}
echo $OUTPUT->footer();
