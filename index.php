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
 * Management page: inactive accounts by stage, delete now, protect, lift protection.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_inactiveusers\local\cleaner;
use local_inactiveusers\local\finder;
use local_inactiveusers\task\delete_accounts;

admin_externalpage_setup('local_inactiveusers_preview');
$pageurl = new moodle_url('/local/inactiveusers/index.php');

$action = optional_param('action', '', PARAM_ALPHA);
$ids = optional_param_array('ids', [], PARAM_INT);
$idlist = optional_param('idlist', '', PARAM_SEQUENCE);
if ($idlist !== '') {
    $ids = array_map('intval', explode(',', $idlist));
}
$ids = array_values(array_unique(array_filter($ids)));

if ($action && !$ids) {
    redirect($pageurl, get_string('noneselected', 'local_inactiveusers'), null, \core\output\notification::NOTIFY_WARNING);
}
if ($action === 'protect') {
    require_sesskey();
    $n = cleaner::protect($ids);
    redirect($pageurl, get_string('protected_done', 'local_inactiveusers', $n), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($action === 'unprotect') {
    require_sesskey();
    $n = cleaner::unprotect($ids);
    redirect($pageurl, get_string('unprotected_done', 'local_inactiveusers', $n), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($action === 'delete') {
    require_sesskey();
    // Only accounts that are inactive, not excluded and not already waiting for deletion.
    $ids = array_values(array_diff(finder::filter_candidates($ids, finder::STAGE_FIRST), delete_accounts::pending()));
    if (!$ids) {
        redirect($pageurl, get_string('noneselected', 'local_inactiveusers'), null, \core\output\notification::NOTIFY_WARNING);
    }
    if (!optional_param('confirm', 0, PARAM_BOOL)) {
        [$in, $params] = $DB->get_in_or_equal($ids);
        $users = $DB->get_records_select('user', "id $in", $params, 'lastname, firstname', '*', 0, 50);
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('deleteconfirm_title', 'local_inactiveusers'));
        $names = html_writer::alist(array_map(fn($u) => s(fullname($u)) . ' (' . s($u->email) . ')', array_values($users)));
        if (count($ids) > count($users)) {
            $names .= html_writer::tag('p', get_string('previewmore', 'local_inactiveusers', count($ids) - count($users)));
        }
        $yes = new moodle_url($pageurl, [
            'action' => 'delete', 'idlist' => implode(',', $ids), 'confirm' => 1, 'sesskey' => sesskey(),
        ]);
        echo $OUTPUT->confirm(
            get_string('deleteconfirm', 'local_inactiveusers', count($ids)) . $names,
            new single_button($yes, get_string('deletenow', 'local_inactiveusers'), 'post', single_button::BUTTON_DANGER),
            $pageurl
        );
        echo $OUTPUT->footer();
        exit;
    }
    // In the background: hundreds of accounts would run into the web server's time limit here.
    $n = delete_accounts::queue($ids);
    redirect($pageurl, get_string('deletequeued', 'local_inactiveusers', $n), null, \core\output\notification::NOTIFY_SUCCESS);
}

$days = finder::stage_days();
$enabled = finder::setting_on('enabled', false);
$pending = delete_accounts::pending();
// One checkbox in each table's header selects or clears all accounts of that table.
$selectall = <<<'JS'
document.querySelectorAll('.local-inactiveusers-all').forEach(function(all) {
    all.addEventListener('change', function() {
        all.closest('table').querySelectorAll('tbody input[type=checkbox]:not(:disabled)').forEach(function(box) {
            box.checked = all.checked;
        });
    });
});
JS;
$PAGE->requires->js_amd_inline($selectall);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage', 'local_inactiveusers'));
echo $OUTPUT->notification(get_string($enabled ? 'status_on' : 'status_off', 'local_inactiveusers', (object)[
    'days' => $days[finder::STAGE_DELETE],
    'max' => finder::max_deletions(),
    'grace' => finder::GRACE_DAYS,
]), $enabled ? 'warning' : 'info');
if ($enabled) {
    echo $OUTPUT->notification(get_string('warn_on', 'local_inactiveusers', (object)[
        'first' => $days[finder::STAGE_FIRST], 'second' => $days[finder::STAGE_SECOND], 'max' => finder::max_warnings(),
    ]), 'info');
}
if ($failed = finder::count_failed()) {
    echo $OUTPUT->notification(get_string('failed_now', 'local_inactiveusers', $failed), 'warning');
}

// Active exclusions, so the administrator sees what is never touched.
$excl = [get_string('excl_admins', 'local_inactiveusers')];
if (!finder::setting_on('includesuspended', false)) {
    $excl[] = get_string('excl_suspended', 'local_inactiveusers');
}
if ($auths = finder::excluded_auths()) {
    $excl[] = get_string('excl_auth', 'local_inactiveusers', implode(', ', $auths));
}
$excl[] = get_string('excl_capability', 'local_inactiveusers', count(finder::protected_by_capability()));
$cohortname = $DB->get_field('cohort', 'name', ['id' => (int)get_config('local_inactiveusers', 'cohort')]);
if ($cohortname !== false) {
    $excl[] = get_string('excl_cohort', 'local_inactiveusers', format_string($cohortname));
}
$excl[] = get_string('excl_list', 'local_inactiveusers', $DB->count_records('local_inactiveusers_protect'));
echo html_writer::tag('p', get_string('exclusions_now', 'local_inactiveusers')) . html_writer::alist($excl);

$buttons = function (array $actions) {
    $out = '';
    foreach ($actions as $action => $class) {
        $out .= html_writer::tag(
            'button',
            get_string('btn_' . $action, 'local_inactiveusers'),
            ['type' => 'submit', 'name' => 'action', 'value' => $action, 'class' => "btn $class me-2"]
        );
    }
    return html_writer::div($out, 'mb-4');
};

foreach ([finder::STAGE_DELETE, finder::STAGE_SECOND, finder::STAGE_FIRST] as $stage) {
    $list = finder::in_stage($stage, 500);
    $total = count($list) < 500 ? count($list) : null;
    echo $OUTPUT->heading(get_string('stage' . $stage, 'local_inactiveusers', $days[$stage]), 3);
    if (!$list) {
        echo html_writer::tag('p', get_string('stageempty', 'local_inactiveusers'));
        continue;
    }
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo \local_inactiveusers\local\page::table($list, true, $pending);
    if ($total === null) {
        echo html_writer::tag('p', get_string('listcapped', 'local_inactiveusers', 500));
    }
    echo $buttons(['delete' => 'btn-danger', 'protect' => 'btn-secondary']);
    echo html_writer::end_tag('form');
}

// Protection list.
echo $OUTPUT->heading(get_string('protectlist', 'local_inactiveusers'), 3);
$protected = $DB->get_records_sql(
    "SELECT u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename,
            u.email, u.auth, u.lastaccess, u.timecreated, u.suspended
       FROM {local_inactiveusers_protect} p
       JOIN {user} u ON u.id = p.userid AND u.deleted = 0
   ORDER BY u.lastname, u.firstname",
    [],
    0,
    500
);
if ($protected) {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo \local_inactiveusers\local\page::table($protected, false, []);
    echo $buttons(['unprotect' => 'btn-secondary']);
    echo html_writer::end_tag('form');
} else {
    echo html_writer::tag('p', get_string('protectempty', 'local_inactiveusers'));
}
echo $OUTPUT->footer();
