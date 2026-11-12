# Inactive users (local_inactiveusers)

Moodle plugin that deletes accounts nobody has used for a year (or another period), every night through a
scheduled task. Written for schools: pupils and teachers leave, their accounts and data should not stay forever.

- **Inactive** = last access *and* account creation are older than the period. New accounts that were never used
  are therefore kept for one period.
- **Never deleted:** site administrators, the guest account, accounts of other MNet hosts.
- **Off after installation.** First check *Site administration → Plugins → Local plugins → Inactive users →
  Preview*, then switch on *Delete automatically*.
- **At most per night** (default 100) limits the damage of a wrong setting; the rest follows the next nights.
- Deleting uses Moodle's own `delete_user()`: enrolments, role assignments, group memberships etc. are removed,
  the user record is anonymised, events are logged. Deleting is final.

Settings: *Inactive for (days)* (default 365, at least 30), *At most per night*, *Delete automatically*.
Task: *Delete inactive accounts*, daily 03:17 (changeable under Scheduled tasks).

Requires Moodle 5.0 or later. License GPL v3 or later.
