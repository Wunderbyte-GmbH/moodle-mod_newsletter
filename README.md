Moodle Newsletter Module
========================

A newsletter activity for Moodle: write issues, manage subscriptions and send the issues by mail
to the subscribers of a course.

Issues are composed from **sections**: header, intro text, articles, event overview, call to
action, footer and free HTML. Each section has several layouts, and a template style (Classic,
Fresh or Minimal) with your logo and accent colour sets the look. The mails use email-safe table
layouts, so they work in Outlook, Gmail, Apple Mail and on phones.

![The composer of a newsletter issue](docs/images/composer.png)

Features
--------

- **Composer**: add, move, duplicate and remove sections, change their layout and see every change
  in a live preview.
- **Section library**: several authors write sections ahead of time (Draft, Review, Ready); ready
  sections are copied into issues.
- **Personal mails**: placeholders such as `{firstname}`, sections only for some recipients
  (conditions on profile fields), the recipient's language.
- **Preview** as any participant, at desktop and phone width and as plain text, and a test mail to
  yourself.
- **Subscriptions**: opt-in, opt-out, forced or none; cohorts; guest sign-up with confirmation;
  bounce handling; unsubscribe links.
- **Extensible**: other plugins add section types through a Moodle hook.

![The same issue in the three template styles](docs/images/template-styles.png)

Documentation
-------------

- [User guide](docs/user-guide.md)
- [Developer guide](docs/developer-guide.md)

Requirements
------------

- Moodle 5.3 or later (branch `main`).
- For Moodle 4.5, use the branch `MOODLE_405_STABLE`. It has the HTML editor only, without
  section issues.
- Cron must run: issues are sent by the scheduled task *Send newsletter*.

Installation
------------

1. Put the code into `mod/newsletter` (in Moodle 5.3: `public/mod/newsletter`), for example:

       git clone https://github.com/Wunderbyte-GmbH/moodle-mod_newsletter.git public/mod/newsletter

2. Log in as administrator and follow the upgrade notification, or run
   `php admin/cli/upgrade.php`.

Upgrading
---------

1. Replace the code (for a git checkout: `git pull`).
2. Run the upgrade as above. Existing issues keep the HTML editor; new issues are section issues.

Uninstalling
------------

Go to *Site administration > Plugins > Plugins overview*, uninstall *Newsletter* and remove the
folder `mod/newsletter`.

License
-------

The newsletter module is free software under the terms of the GNU GPL v3 or later; see
http://www.gnu.org/copyleft/gpl.html.

Source code and issues: https://github.com/Wunderbyte-GmbH/moodle-mod_newsletter
Plugin directory: https://moodle.org/plugins/mod_newsletter

Originally developed by David Bogner (edulabs); maintained by Wunderbyte GmbH.
