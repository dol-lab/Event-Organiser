# dol-lab fork of Event Organiser

- `upstream`: wordpress.org release zips only, one commit per release ("Import Event Organiser X.Y.Z from wordpress.org"). The zip ships built assets (`*.min.js`, `*-rtl.css`, the version number) that `stephenharris/Event-Organiser` on GitHub lacks, so a git checkout of upstream does not run as installed by Composer.
- `develop`: `upstream` plus one commit holding all our patches; Composer installs this branch (`stephenharris/event-organiser: dev-develop`).
- New release: unzip it over `upstream` (replace `classes css includes js languages lib templates` and the top-level files the zip ships, keep dev files such as `tests/`), commit, then `git rebase upstream` on `develop` (keep our patches in one commit: amend it rather than adding more) and force-push `develop`.
- `stephenharris/Event-Organiser` on GitHub: read or cherry-pick from it, never merge it (its history is unrelated to the zip imports).
- Once upstream ships our patches, `develop` equals `upstream` and the fork can be replaced by the wordpress.org package.
- `develop` keeps upstream's version number and changelog: changing either would conflict with every release. Version-comparing scanners (wpvulnerability, WPScan) may therefore report CVE-2025-69012 for this build although it is patched.

## Patches in `develop`

- Security: require `edit_events` for the admin calendar feed and its time-format toggle, `manage_options` for dismissing notices (CVE-2025-69012).
- Security: accept only plain data from the extension update server and download packages only over HTTPS from its host.
- Bugfix: keep occurrences consistent when several fall on the same day (`array_combine` count mismatch).
- Bugfix: don't take the time from an unparseable start date when saving an event.
