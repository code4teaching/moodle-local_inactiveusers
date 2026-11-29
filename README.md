# Inactive users (local_inactiveusers)

Moodle plugin that warns accounts nobody has used for a long time and deletes them after a year (or another
period), every night through a scheduled task. Written for schools: pupils and teachers leave, their accounts
and data should not stay forever.

> **Deleting is final.** Try the plugin on a test site first, check the management page with your own settings, and keep a
> current backup of your Moodle before you switch on *Warn and delete automatically*. Check whether your school's retention
> rules and data protection obligations allow deleting after the period you choose. Use at your own risk: the
> software comes without any warranty (GPL v3, sections 15 and 16).

- **Inactive** = since the later of the last access and the account creation. New accounts that were never used
  are therefore kept for the whole period.
- **Warned first, deleted later:** after 182 days (first warning) and 273 days (second warning) of inactivity the
  person gets a Moodle notification and an email with the deletion date and a link to log in. The second warning
  comes at the earliest 30 days after the first, so accounts that were already old when the plugin was switched on
  get both warnings too. Logging in once is enough to keep the account; the period starts anew.
- **Deleted after 365 days**, and at the earliest 30 days after the second warning. Without both warnings no
  account is deleted automatically, also not right after installation on a site with many old accounts.
- **Gentle on the mail server:** at most 50 warnings a night (*Warnings at most per night*); the rest follows in the
  next nights. A warning that cannot be sent (no valid address, email switched off for the account, over the bounce
  threshold, sending failed) is kept as failed and tried again after 7 days; such accounts are not deleted
  automatically and are marked on the management page.
- **Never warned or deleted:** site administrators, the guest account, accounts of other MNet hosts, and what the
  administrator excludes:
  - suspended accounts (for example kept for records), unless *Delete suspended accounts too* is switched on,
  - authentication methods, by default *No login* and *Web services* (service accounts),
  - holders of the capability `local/inactiveusers:protect` in the system context, by default managers,
  - members of one cohort,
  - single accounts on the protection list.
- **Management page** (*Site administration → Plugins → Local plugins → Inactive users → Manage inactive accounts*):
  accounts by stage with the warning sent, a checkbox to select a whole group, *Delete selected now* (with
  confirmation; runs in the background, 50 accounts at a time), *Protect selected*, and the protection list with *Remove protection*.
- **Off after installation.** The management page works at once; warnings and the nightly deletion start only
  after *Warn and delete automatically* is switched on, so no email announces a deletion that will not happen. *Delete at most per night* (default 50) limits the damage of a wrong setting.
- **Summary to administrators** after each run that warned or deleted accounts.
- Deleting uses Moodle's own `delete_user()`: enrolments, role assignments, group memberships, grades and
  submissions are removed, the user record is anonymised, events are logged. Deleting is final.

Settings: *First warning after*, *Second warning after*, *Delete after (days inactive)* (default 182, 273, 365),
*Warn and delete automatically*, *Summary to administrators*, *Warnings at most per night*, *Delete at most per night*,
*Delete suspended accounts too*, *Exclude authentication methods*, *Exclude cohort*.
Task: *Warn and delete inactive accounts*, daily 03:17 (changeable under Scheduled tasks).

Data protection: the plugin stores the protection list and the warnings sent (who, when, which deletion date, whether they could be sent). Both
are covered by Moodle's privacy API and removed when the account is deleted.

![Settings of Inactive users](docs/settings.png)

Requires Moodle 5.0 or later. License GPL v3 or later.
