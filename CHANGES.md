## Version 3.0.1 (2026120606)

Requires Moodle 5.3. The same fixes are in 2.5.1 for Moodle 4.5 to 5.3.

### Fixes
* Subscription management: email addresses are shown, searched and sorted only for people who may
  see them (setting "Show user identity" and capability `moodle/site:viewuseridentity`); this
  removes PHP warnings and a database error when sorting by email on PostgreSQL (#79).
* Saving a subscription on the edit subscription page failed with "invalidrecord" (#78).

## Version 3.0.0 (2026120605)

Requires Moodle 5.3. For Moodle 4.5, use the branch `MOODLE_405_STABLE`.

### New: issues made of sections
* Issues are composed of sections (header, intro text, article, event overview, call to action,
  footer, free HTML), each with several layouts, in a composer with a live preview.
* Template styles Classic, Fresh and Minimal; logo, accent colour and footer text per newsletter.
* Placeholders such as `{firstname}` in text and links; sections for some recipients only.
* Section library: several authors write sections ahead of time (Draft, Review, Ready) and add
  copies of them to issues. New capability `mod/newsletter:writesection`.
* Preview as any participant at desktop and phone width and as plain text; test mail to yourself.
* Each recipient gets the issue in their own language, if it is installed.
* Images in mails load without logging in to Moodle (per-recipient file tokens).
* Mail layout checked against Outlook, Gmail and Apple Mail: Outlook-safe buttons, fonts and logo,
  columns that stack on phones with the image first.
* New issues are drafts until they are released in the issue settings
  (`mod/newsletter:publishissue`).
* Other plugins add section types through the hook `\mod_newsletter\hook\section_types`.
* Documentation in `docs/` (user guide and developer guide).

Issues written with the HTML editor stay as they are and are sent as before.

### Security and robustness
* Stricter access checks and input handling throughout the plugin.
* Unsubscribe links have a new format. Links in mails sent by earlier versions no longer work;
  recipients can unsubscribe on the newsletter page.
* Privacy provider, backup and restore cover subscriptions, deliveries, bounces and sections.
* Guest sign-up: honours the allowed and denied email domains, no longer mails the password, and
  removes unconfirmed accounts reliably (#47).

### Fixes
* Cohort form warnings and a fatal error on the subscription management page (#62).
* PHP 8.2+ deprecations (#65), coding standard, PHPDoc and CI checks.

## Version 2.3.1 (2023041400)
* Bugfix: Fixed error in single activity course format.

## Version v2.2-NewYorkTimes (2022052300)
* Added duplicate issue function

