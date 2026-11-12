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
 * Strings.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['colauth'] = 'Authentication';
$string['colcreated'] = 'Created';
$string['colemail'] = 'Email';
$string['collastaccess'] = 'Last access';
$string['colname'] = 'Name';
$string['colnever'] = 'never';
$string['days'] = 'Inactive for (days)';
$string['days_desc'] = 'At least 30. 365 = one year.';
$string['enabled'] = 'Delete automatically';
$string['enabled_desc'] = 'When switched on, the scheduled task deletes inactive accounts every night. Off after installation.';
$string['intro'] = 'Deletes accounts that have not been used for the set period: last access and creation are both older. Site administrators and the guest account are never deleted. Deleting is final. <a href="{$a}">Check the preview first</a>, then switch on.';
$string['maxperrun'] = 'At most per night';
$string['maxperrun_desc'] = 'Upper limit of deletions per run, protects against mistakes in the settings. The rest follows in the next nights.';
$string['pluginname'] = 'Inactive users';
$string['preview'] = 'Preview: accounts to be deleted';
$string['previewcount'] = 'Inactive accounts: {$a}';
$string['previewmore'] = '… and {$a} more.';
$string['privacy:metadata'] = 'The plugin stores no personal data. It deletes inactive accounts through Moodle core.';
$string['settings'] = 'Settings';
$string['status_off'] = 'Automatic deletion is OFF. Inactive for more than {$a->days} days, nothing is deleted until you switch it on.';
$string['status_on'] = 'Automatic deletion is ON: every night up to {$a->max} accounts that have been inactive for more than {$a->days} days are deleted.';
$string['taskcleanup'] = 'Delete inactive accounts';
