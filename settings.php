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
 * Settings and management page.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_inactiveusers_cat', get_string('pluginname', 'local_inactiveusers')));

    $settings = new admin_settingpage('local_inactiveusers', get_string('settings', 'local_inactiveusers'));
    $previewurl = new moodle_url('/local/inactiveusers/index.php');
    $settings->add(new admin_setting_heading(
        'local_inactiveusers/intro',
        '',
        get_string('intro', 'local_inactiveusers', $previewurl->out())
    ));
    // Periods.
    $settings->add(new admin_setting_heading('local_inactiveusers/periods', get_string('periods', 'local_inactiveusers'), ''));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/warnfirst',
        get_string('warnfirst', 'local_inactiveusers'),
        get_string('warnfirst_desc', 'local_inactiveusers'),
        182,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/warnsecond',
        get_string('warnsecond', 'local_inactiveusers'),
        get_string('warnsecond_desc', 'local_inactiveusers'),
        273,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/days',
        get_string('days', 'local_inactiveusers'),
        get_string('days_desc', 'local_inactiveusers'),
        365,
        PARAM_INT
    ));

    // Warnings and deletion.
    $settings->add(new admin_setting_heading('local_inactiveusers/actions', get_string('actions', 'local_inactiveusers'), ''));
    $settings->add(new admin_setting_configcheckbox(
        'local_inactiveusers/enabled',
        get_string('enabled', 'local_inactiveusers'),
        get_string('enabled_desc', 'local_inactiveusers'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_inactiveusers/adminsummary',
        get_string('adminsummary', 'local_inactiveusers'),
        get_string('adminsummary_desc', 'local_inactiveusers'),
        1
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/maxwarnings',
        get_string('maxwarnings', 'local_inactiveusers'),
        get_string('maxwarnings_desc', 'local_inactiveusers'),
        50,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/maxperrun',
        get_string('maxperrun', 'local_inactiveusers'),
        get_string('maxperrun_desc', 'local_inactiveusers'),
        50,
        PARAM_INT
    ));

    // Exclusions.
    $settings->add(new admin_setting_heading(
        'local_inactiveusers/exclusions',
        get_string('exclusions', 'local_inactiveusers'),
        get_string('exclusions_desc', 'local_inactiveusers')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_inactiveusers/includesuspended',
        get_string('includesuspended', 'local_inactiveusers'),
        get_string('includesuspended_desc', 'local_inactiveusers'),
        0
    ));
    $auths = [];
    if ($ADMIN->fulltree) {
        foreach (array_keys(core_component::get_plugin_list('auth')) as $auth) {
            $auths[$auth] = get_string('pluginname', 'auth_' . $auth);
        }
        core_collator::asort($auths);
    }
    $settings->add(new admin_setting_configmulticheckbox(
        'local_inactiveusers/excludeauth',
        get_string('excludeauth', 'local_inactiveusers'),
        get_string('excludeauth_desc', 'local_inactiveusers'),
        ['nologin' => 1, 'webservice' => 1],
        $auths
    ));
    $cohorts = [0 => get_string('nocohort', 'local_inactiveusers')];
    if ($ADMIN->fulltree) {
        $menu = $DB->get_records_menu('cohort', ['contextid' => context_system::instance()->id], 'name', 'id, name');
        $cohorts += array_map('format_string', $menu);
    }
    $settings->add(new admin_setting_configselect(
        'local_inactiveusers/cohort',
        get_string('cohort', 'local_inactiveusers'),
        get_string('cohort_desc', 'local_inactiveusers'),
        0,
        $cohorts
    ));
    $ADMIN->add('local_inactiveusers_cat', $settings);

    $ADMIN->add('local_inactiveusers_cat', new admin_externalpage(
        'local_inactiveusers_preview',
        get_string('manage', 'local_inactiveusers'),
        $previewurl
    ));
}
