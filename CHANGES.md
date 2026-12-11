## Version 2.5.1 (2026120503)

For Moodle 4.5 to 5.3.

### Fixes
* Saving a subscription on the edit subscription page failed with "invalidrecord" (#78).
* Subscription management: email addresses are shown, searched and sorted only for people who may
  see them (setting "Show user identity" and capability `moodle/site:viewuseridentity`); this
  removes PHP warnings and a database error when sorting by email on PostgreSQL (#79).

## Version 2.5.0 (2026120502)

For Moodle 4.5 to 5.3. This branch (`MOODLE_405_STABLE`) gets fixes only; new features such as
issues made of sections are in version 3.0 for Moodle 5.3.

### Security and robustness
* Stricter access checks and input handling throughout the plugin.
* Unsubscribe links have a new format. Links in mails sent by earlier versions no longer work;
  recipients can unsubscribe on the newsletter page.
* Draft issues: people without `mod/newsletter:publishissue` save issues as drafts, and somebody
  with it releases them.
* Privacy provider, backup and restore cover subscriptions, deliveries and bounces.
* Guest sign-up: honours the allowed and denied email domains, no longer mails the password, and
  removes unconfirmed accounts reliably (#47).

### Fixes
* Cohort form warnings and a fatal error on the subscription management page (#62).
* PHP 8.2+ deprecations (#65), coding standard, PHPDoc and CI checks.
* Error messages and headings from language strings; complete German translation.

## Version 2.3.1 (2023041400)
* Bugfix: Fixed error in single activity course format.

## Version v2.2-NewYorkTimes (2022052300)
* Added duplicate issue function

