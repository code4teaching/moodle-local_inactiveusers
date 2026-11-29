# Changes

## 0.2.4 (2026-11-29)

- **At most 50 warnings a night** (new setting *Warnings at most per night*, 1–500; before: 500). Many mail servers
  accept only a limited number of emails in a short time; the rest follows in the next nights.
- **Warnings that cannot be sent** (no valid address, email switched off for the account, over the bounce threshold,
  sending failed) are kept as failed instead of being tried again every night: tried again after 7 days. Such
  accounts are not deleted automatically; the management page counts and marks them.
- **Accounts that were already old when switched on get the first warning first**, the second at the earliest 30
  days later, and are deleted at the earliest 30 days after the second warning. Before, they got only the last
  warning and could be deleted 30 days later.
- *Delete at most per night* defaults to 50 (before 100); *Delete selected now* runs in batches of 50.
- Database: field `status` in `local_inactiveusers_notice` (upgrade step).
## 0.2.3 (2026-11-28)

- Management page: a checkbox in each table's header selects or clears all accounts of that group.
- *Delete selected now* runs in the background (an ad hoc task per 100 accounts) instead of in the page request,
  so hundreds of accounts no longer run into the web server's time limit (504). Until deleted, the accounts are
  marked *being deleted* and cannot be selected again; each is checked again right before deletion.

## 0.2.2 (2026-11-27)

- Tests: the privacy provider also finds the administrator who protected an account, and nothing for an
  unrelated user. No change in behaviour.

## 0.2.1 (2026-11-27)

- Code style: two multi-line conditions rewritten (Moodle Code Checker). No change in behaviour.

## 0.2.0 (2026-11-27)

Answers the plugin review: deletion is now staged, warned and limited by exclusions an administrator sets.

- **Warnings before deletion:** after 182 and 273 days of inactivity (settings) the person gets a notification and
  an email with the deletion date; logging in starts the period anew. Accounts are deleted automatically only when
  the last warning was sent at least 30 days before, so nobody is deleted without a warning, also not right after
  installing or upgrading.
- **Exclusions:** suspended accounts are kept unless *Delete suspended accounts too* is on; excluded authentication
  methods (default *No login* and *Web services*); the capability `local/inactiveusers:protect` in the system
  context (managers by default); an excluded cohort; a protection list for single accounts.
- **Management page** instead of the preview: accounts by stage (first warning, second warning, to be deleted),
  with the warning sent, *Delete selected now* (with confirmation), *Protect selected* and *Remove protection*.
- **Summary to administrators** after each run that warned or deleted accounts (notification and email).
- One switch, *Warn and delete automatically* (off after installation): warnings only go out when the deletion
  they announce will happen. Never deleted before the date named in the warning, also when the period is
  shortened later. New tables for the protection list and the warnings sent,
  declared in the privacy provider (export and deletion).

## 0.1.1 (2026-11-21)

- Follows the Moodle coding style; tests run without `core_user::update_user`.
- GitHub Actions with moodle-plugin-ci (Moodle 5.0 and 5.2, PostgreSQL and MariaDB).
- README with a screenshot and a clear warning: deleting is final.

## 0.1.0 (2026-11-12)

- First version: nightly deletion of inactive accounts, preview page, off by default.
