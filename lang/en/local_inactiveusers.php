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

$string['actions'] = 'Warnings and deletion';
$string['adminsummary'] = 'Summary to administrators';
$string['adminsummary_desc'] = 'After each run that warned or deleted accounts, site administrators get a notification and email with the numbers and a link to the management page.';
$string['btn_delete'] = 'Delete selected now …';
$string['btn_protect'] = 'Protect selected';
$string['btn_unprotect'] = 'Remove protection';
$string['cohort'] = 'Exclude cohort';
$string['cohort_desc'] = 'Members of this cohort are never warned or deleted.';
$string['colauth'] = 'Authentication';
$string['colcreated'] = 'Created';
$string['colemail'] = 'Email';
$string['collastaccess'] = 'Last access';
$string['colname'] = 'Name';
$string['colnever'] = 'never';
$string['colwarned'] = 'Warned';
$string['days'] = 'Delete after (days inactive)';
$string['days_desc'] = 'At least 30. 365 = one year. Inactive since the last access, or since creation for accounts never used.';
$string['deleteconfirm'] = 'Delete {$a} accounts permanently? Moodle removes their enrolments, roles, groups, grades and submissions. This cannot be undone.';
$string['deleteconfirm_title'] = 'Delete accounts now';
$string['deleted_done'] = '{$a} accounts deleted.';
$string['deletenow'] = 'Delete permanently';
$string['enabled'] = 'Delete automatically';
$string['enabled_desc'] = 'When switched on, the scheduled task deletes every night the accounts inactive for longer than the period that were warned at least 30 days before. Accounts are never deleted automatically without a warning. Off after installation.';
$string['excl_admins'] = 'Site administrators, the guest account and accounts of other MNet hosts';
$string['excl_auth'] = 'Authentication methods: {$a}';
$string['excl_capability'] = 'Holders of the capability "Protect from deletion" (local/inactiveusers:protect, managers by default): {$a}';
$string['excl_cohort'] = 'Members of the cohort "{$a}"';
$string['excl_list'] = 'Accounts on the protection list: {$a}';
$string['excl_suspended'] = 'Suspended accounts';
$string['excludeauth'] = 'Exclude authentication methods';
$string['excludeauth_desc'] = 'Accounts with these authentication methods are never warned or deleted, for example service accounts (web services) and "No login".';
$string['exclusions'] = 'Exclusions';
$string['exclusions_desc'] = 'Site administrators and the guest account are never deleted, nor are holders of local/inactiveusers:protect in the system context (managers by default). Protect single accounts on the management page.';
$string['exclusions_now'] = 'Never warned or deleted:';
$string['inactiveusers:protect'] = 'Protect from deletion as an inactive account';
$string['includesuspended'] = 'Delete suspended accounts too';
$string['includesuspended_desc'] = 'Off: suspended accounts (for example kept for records) stay; they are neither warned nor deleted.';
$string['intro'] = 'Warns accounts that have not been used for a long time by notification and email, and deletes them after the set period. Deleting is final. <a href="{$a}">Check the management page first</a>, then switch on.';
$string['listcapped'] = 'Showing the first {$a}.';
$string['manage'] = 'Manage inactive accounts';
$string['maxperrun'] = 'Delete at most per night';
$string['maxperrun_desc'] = 'Upper limit of deletions per run, protects against mistakes in the settings. The rest follows in the next nights.';
$string['messageprovider:summary'] = 'Summary about inactive accounts (for administrators)';
$string['messageprovider:warning'] = 'Warning before your own account is deleted';
$string['nocohort'] = 'none';
$string['noneselected'] = 'No accounts selected.';
$string['periods'] = 'Periods';
$string['pluginname'] = 'Inactive users';
$string['previewmore'] = '… and {$a} more.';
$string['privacy:metadata:core_message'] = 'Warnings to the accounts and summaries to administrators are sent as Moodle notifications (and email).';
$string['privacy:metadata:notice'] = 'Warnings sent before an inactive account is deleted.';
$string['privacy:metadata:notice:stage'] = 'First or second warning.';
$string['privacy:metadata:notice:timedelete'] = 'Deletion date named in the warning.';
$string['privacy:metadata:notice:timesent'] = 'Time of the warning.';
$string['privacy:metadata:notice:userid'] = 'Warned account.';
$string['privacy:metadata:protect'] = 'Accounts an administrator protected from deletion.';
$string['privacy:metadata:protect:timecreated'] = 'Time of protection.';
$string['privacy:metadata:protect:userid'] = 'Protected account.';
$string['privacy:metadata:protect:usermodified'] = 'Administrator who protected the account.';
$string['protected_done'] = '{$a} accounts protected.';
$string['protectempty'] = 'No accounts on the protection list.';
$string['protectlist'] = 'Protection list';
$string['settings'] = 'Settings';
$string['stage1'] = 'Inactive for more than {$a} days (first warning)';
$string['stage2'] = 'Inactive for more than {$a} days (second warning)';
$string['stage3'] = 'Inactive for more than {$a} days (to be deleted)';
$string['stageempty'] = 'No accounts.';
$string['status_off'] = 'Automatic deletion is OFF. Delete accounts inactive for more than {$a->days} days here yourself, or switch on deletion in the settings.';
$string['status_on'] = 'Automatic deletion is ON: every night up to {$a->max} accounts are deleted that have been inactive for more than {$a->days} days and were warned at least {$a->grace} days before.';
$string['summary_body'] = 'Inactive accounts on {$a->site}, last run:

First warnings sent: {$a->first}
Second warnings sent: {$a->second}
Accounts deleted: {$a->deleted}
Automatic deletion switched on: {$a->enabled}

Manage, protect or delete now: {$a->url}';
$string['summary_subject'] = '{$a->site}: inactive accounts – {$a->first} + {$a->second} warned, {$a->deleted} deleted';
$string['taskcleanup'] = 'Warn and delete inactive accounts';
$string['unprotected_done'] = 'Protection removed from {$a} accounts.';
$string['warn_off'] = 'Warnings are OFF. Without a warning the task deletes nothing automatically.';
$string['warn_on'] = 'Warnings are ON: after {$a->first} and after {$a->second} days of inactivity the person gets a notification and email each.';
$string['warnedon'] = 'on {$a->sent}, deletion from {$a->delete}';
$string['warnfirst'] = 'First warning after (days inactive)';
$string['warnfirst_desc'] = '182 = about six months.';
$string['warning_body'] = 'Hello {$a->name},

your account on {$a->site} has not been used for a long time. For data protection reasons unused accounts are deleted. Your account will be deleted from {$a->date}, with your course enrolments, submissions and grades.

To keep it, simply log in once before then: {$a->url}

This message was sent automatically.';
$string['warning_body_last'] = 'Hello {$a->name},

last reminder: your account on {$a->site} has not been used for a long time and will be deleted from {$a->date}, with your course enrolments, submissions and grades.

To keep it, simply log in once before then: {$a->url}

This message was sent automatically.';
$string['warning_login'] = 'Log in now';
$string['warning_subject'] = '{$a->site}: your account will be deleted from {$a->date}';
$string['warningfailed'] = 'The warning could not be sent.';
$string['warnsecond'] = 'Second warning after (days inactive)';
$string['warnsecond_desc'] = '273 = about nine months. Always before the deletion; accounts are deleted at the earliest 30 days after the last warning.';
$string['warnusers'] = 'Warn accounts before deletion';
$string['warnusers_desc'] = 'After the first and the second period the person gets a notification and email each, with the deletion date. Logging in starts the period anew.';
