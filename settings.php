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
 * Settings and preview page.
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
    $settings->add(new admin_setting_configcheckbox(
        'local_inactiveusers/enabled',
        get_string('enabled', 'local_inactiveusers'),
        get_string('enabled_desc', 'local_inactiveusers'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/days',
        get_string('days', 'local_inactiveusers'),
        get_string('days_desc', 'local_inactiveusers'),
        365,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'local_inactiveusers/maxperrun',
        get_string('maxperrun', 'local_inactiveusers'),
        get_string('maxperrun_desc', 'local_inactiveusers'),
        100,
        PARAM_INT
    ));
    $ADMIN->add('local_inactiveusers_cat', $settings);

    $ADMIN->add('local_inactiveusers_cat', new admin_externalpage(
        'local_inactiveusers_preview',
        get_string('preview', 'local_inactiveusers'),
        $previewurl
    ));
}
