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
$string['deleteconfirm'] = 'Delete {$a} accounts permanently? Moodle removes their enrolments, roles, groups, grades and submissions. This cannot be undone. Deletion runs in the background, over a few minutes for many accounts.';
$string['deleteconfirm_title'] = 'Delete accounts now';
$string['deletenow'] = 'Delete permanently';
$string['deletequeued'] = '{$a} accounts are being deleted in the background. Until then the list marks them "being deleted".';
$string['enabled'] = 'Warn and delete automatically';
$string['enabled_desc'] = 'When switched on, the scheduled task warns the people concerned every night by notification and email: first after the first period, then after the second period, at the earliest 30 days after the first warning, each with the deletion date. Accounts are deleted when the announced date has come, at the earliest 30 days after the second warning; accounts that were already old when switched on also get both warnings first. Logging in starts anew. If a warning cannot be sent (no valid address, email switched off, sending failed), it is tried again after 7 days and the account is not deleted automatically. When off, nobody is warned and nothing is deleted automatically; you can still delete and protect on the management page. Off after installation.';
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
$string['failed_now'] = '{$a} accounts could not be warned by email (no valid address, email switched off or sending failed). They are not deleted automatically: check them below, then delete or protect them yourself.';
$string['inactiveusers:protect'] = 'Protect from deletion as an inactive account';
$string['includesuspended'] = 'Delete suspended accounts too';
$string['includesuspended_desc'] = 'Off: suspended accounts (for example kept for records) stay; they are neither warned nor deleted.';
$string['intro'] = 'Warns accounts that have not been used for a long time by notification and email, and deletes them after the set period. Deleting is final. <a href="{$a}">Check the management page first</a>, then switch on "Warn and delete automatically".';
$string['listcapped'] = 'Showing the first {$a}.';
$string['manage'] = 'Manage inactive accounts';
$string['maxperrun'] = 'Delete at most per night';
$string['maxperrun_desc'] = 'Upper limit of deletions per run, protects against mistakes in the settings. The rest follows in the next nights. Deleting selected accounts on the management page also runs in batches of 50.';
$string['maxwarnings'] = 'Warnings at most per night';
$string['maxwarnings_desc'] = 'Many mail servers accept only a limited number of emails in a short time. 50 keeps the night\'s run well below such limits; the rest follows in the next nights. At most 500.';
$string['messageprovider:summary'] = 'Summary about inactive accounts (for administrators)';
$string['messageprovider:warning'] = 'Warning before your own account is deleted';
$string['nocohort'] = 'none';
$string['noneselected'] = 'No accounts selected.';
$string['pending'] = 'being deleted';
$string['periods'] = 'Periods';
$string['pluginname'] = 'Inactive users';
$string['previewmore'] = '… and {$a} more.';
$string['privacy:metadata:core_message'] = 'Warnings to the accounts and summaries to administrators are sent as Moodle notifications (and email).';
$string['privacy:metadata:notice'] = 'Warnings sent before an inactive account is deleted.';
$string['privacy:metadata:notice:stage'] = 'First or second warning.';
$string['privacy:metadata:notice:status'] = 'Whether the warning was sent or could not be sent.';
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
$string['selectall'] = 'Select all';
$string['settings'] = 'Settings';
$string['stage1'] = 'Inactive for more than {$a} days (first warning)';
$string['stage2'] = 'Inactive for more than {$a} days (second warning)';
$string['stage3'] = 'Inactive for more than {$a} days (to be deleted)';
$string['stageempty'] = 'No accounts.';
$string['status_off'] = 'Warn and delete automatically is OFF: nobody is warned, nothing is deleted automatically. Delete or protect accounts here yourself, or switch it on in the settings.';
$string['status_on'] = 'Warn and delete automatically is ON: every night up to {$a->max} accounts are deleted that have been inactive for more than {$a->days} days, were sent both warnings and whose announced date has come (at the earliest {$a->grace} days after the second warning).';
$string['summary_body'] = 'Inactive accounts on {$a->site}, last run:

First warnings sent: {$a->first}
Second warnings sent: {$a->second}
Warnings that could not be sent: {$a->failed}
Accounts deleted: {$a->deleted}

Manage, protect or delete now: {$a->url}';
$string['summary_subject'] = '{$a->site}: inactive accounts – {$a->first} + {$a->second} warned, {$a->deleted} deleted';
$string['taskcleanup'] = 'Warn and delete inactive accounts';
$string['unprotected_done'] = 'Protection removed from {$a} accounts.';
$string['warn_on'] = 'Warnings go out after {$a->first} and after {$a->second} days of inactivity (the second at the earliest 30 days after the first), each by notification and email to the person, at most {$a->max} a night.';
$string['warnedon'] = 'on {$a->sent}, deletion from {$a->delete}';
$string['warnfailedon'] = 'email failed on {$a->sent} – not deleted automatically';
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
$string['warnsecond_desc'] = '273 = about nine months. Always before the deletion; the second warning comes at the earliest 30 days after the first, the deletion at the earliest 30 days after the second.';
