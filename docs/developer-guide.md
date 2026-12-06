# Developer guide: section issues

This guide explains how section issues are stored, rendered and sent, and how another plugin adds
its own section type. For using the feature, see the [user guide](user-guide.md).

## Overview

| Part | Where |
|---|---|
| Sections (issues and library) | table `newsletter_sections`, persistent `\mod_newsletter\local\section\section` |
| Section types | `\mod_newsletter\local\section\type`, core types in `classes/local/section/types/` |
| Type registry and hook | `\mod_newsletter\local\section\registry`, hook `\mod_newsletter\hook\section_types` |
| Issue sections (add, move, copy, delete) | `\mod_newsletter\local\section\issue_sections` |
| Section library | `\mod_newsletter\local\section\library` |
| Rendering | `\mod_newsletter\local\render\issue_renderer`, `render_context`, `theme`; templates in `templates/email/` |
| Placeholders | `\mod_newsletter\local\placeholders` |
| Sending | `\mod_newsletter\task\send_newsletter` (scheduled task) |
| Files in mails | `\mod_newsletter\local\mail_files` |
| Composer and preview UI | React + TypeScript in `js/esm/src/` (`Composer.tsx`, `Preview.tsx`, `composer/`) |
| Section forms | `\mod_newsletter\form\section_form` (dynamic form), `library_section_form`, `\mod_newsletter\local\section\form_data` |
| Web services | `classes/external/`, declared in `db/services.php` |

Issues have a `format`: `html` for old issues (HTML editor), `sections` for section issues.

## Data model

`newsletter_sections` holds the sections of issues and of the section library:

| Field | Meaning |
|---|---|
| `newsletterid` | The newsletter |
| `issueid` | The issue; `0` for sections of the library |
| `type` | Name of the section type, for example `article` |
| `variant` | The layout, one of the type's variants |
| `sortorder` | Order within the issue |
| `data` | The content as JSON; its keys depend on the type |
| `userfilter` | Audience conditions as JSON (same format as the issue filter), or null |
| `status` | Library sections only: `draft`, `review` or `ready` |
| `sourceid` | For sections copied from the library: the library section; `0` when it was deleted |
| `authorid` | Author of a library section |

Files of a section are in the file areas `section` (rich text) and `sectionimage` (images) of the
module context, with the section id as item id. The logo is in the area `logo`, item id 0.

Newsletters have `theme`, `accentcolor` and `footertext`; issues have `format` and `theme` (empty
for the newsletter's style).

## Rendering

All output (composer preview, preview page, read page in Moodle, mail) comes from
`issue_renderer`:

1. Every section is rendered once per renderer and language: the type's `export_for_template()`
   data plus the theme tokens go into the type's template for the chosen variant, and the result
   is wrapped by `templates/email/section.mustache`.
2. For each recipient the renderer takes the sections of their audience, puts them into
   `templates/email/layout.mustache`, adds the unsubscribe link and replaces the placeholders.
   Recipients whose language is installed get the issue rendered in their language.
3. CSS is inline in the templates. The layout is table based, 600 px wide, with a media query
   that stacks columns below 620 px (class `nl-col`; `nl-stack` for table rows).

Mail clients need some care in templates:

- Spacing goes on table cells (`padding`); Outlook for Windows ignores padding and borders on
  `div`, `p` and `a`, and `margin: auto`.
- Images get a `width` attribute in pixels; Outlook ignores CSS widths on images.
- Outlook does not pass fonts into nested tables; the layout sets the theme font on all cells for
  Outlook only, so sections need not repeat it.
- Buttons: padding on the link for other clients, `mso-padding-alt` on the cell for Outlook.
- Mustache lint rejects `width`, `cellpadding`, `bgcolor`, `align` and `valign` as obsolete HTML.
  Templates that need them are listed in `mustache_ignore_names` in
  `.github/workflows/moodle-plugin-ci.yml`.

Theme tokens (`render_context::get_tokens()`) are what templates use for colours, fonts and
radius: `font`, `headingfont`, `accent`, `text`, `muted`, `background`, `card`, `radius`. The
three styles are defined in `\mod_newsletter\local\render\theme`; the newsletter's accent colour
overrides `accent`.

### Files in mails

Mail clients are not logged in to Moodle. When an issue is sent, `mail_files::add_token()` turns
links to files of the newsletter (`pluginfile.php/<contextid>/mod_newsletter/...`) into
`tokenpluginfile.php` links with the recipient's file token, as core does for forum mails. Access
is then checked for the recipient as usual.

### Previews

The composer and the preview page show the rendered HTML in an `iframe` with
`sandbox="allow-same-origin"`: no scripts, forms or navigation, but the page's origin, so images
load with the user's login and the frame can be measured. Composer previews are laid out at mail
width (640 px) and scaled down to the column.

## Adding a section type from another plugin

A plugin adds section types through the hook `\mod_newsletter\hook\section_types`.

**1. The type class**, for example `local/example/classes/newsletter/offer_type.php`:

```php
namespace local_example\newsletter;

use mod_newsletter\local\render\render_context;
use mod_newsletter\local\section\section;
use mod_newsletter\local\section\type;

class offer_type extends type {
    public function get_name(): string {
        // Unique, lowercase letters, digits and underscores. Prefix it with your component.
        return 'local_example_offer';
    }

    public function get_label(): string {
        return get_string('offertype', 'local_example');
    }

    public function get_variants(): array {
        // Variant id => label. The first is the default.
        return ['standard' => get_string('offerstandard', 'local_example')];
    }

    public function get_default_data(): array {
        return ['title' => '', 'price' => ''];
    }

    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $mform->addElement('text', 'title', get_string('title', 'local_example'));
        $mform->setType('title', PARAM_TEXT);
        $mform->addElement('text', 'price', get_string('price', 'local_example'));
        $mform->setType('price', PARAM_TEXT);
    }

    public function get_template(string $variant): string {
        return 'local_example/newsletter_offer';
    }

    public function export_for_template(section $section, render_context $context): array {
        $content = $section->get_content();
        return ['title' => $content['title'] ?? '', 'price' => $content['price'] ?? ''];
    }

    public function get_plain_text(section $section, render_context $context): string {
        $content = $section->get_content();
        return trim(($content['title'] ?? '') . "\n" . ($content['price'] ?? ''));
    }
}
```

**2. The template**, `local/example/templates/newsletter_offer.mustache`. It gets your
`export_for_template()` data and `theme` with the tokens. Use tables and inline styles only:

```html
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td style="font-family: {{theme.font}}; color: {{theme.text}};">
<h2 style="margin: 0 0 8px; font-family: {{theme.headingfont}}; color: {{theme.accent}};">{{title}}</h2>
<p style="margin: 0;">{{price}}</p>
</td>
</tr>
</table>
```

**3. The hook callback**, `local/example/db/hooks.php`:

```php
$callbacks = [
    [
        'hook' => \mod_newsletter\hook\section_types::class,
        'callback' => [\local_example\hook_callbacks::class, 'newsletter_section_types'],
    ],
];
```

```php
namespace local_example;

class hook_callbacks {
    public static function newsletter_section_types(\mod_newsletter\hook\section_types $hook): void {
        $hook->add_type(new newsletter\offer_type());
    }
}
```

Purge the caches after adding the hook. Types with an invalid or taken name are ignored with a
debugging message.

**Optional methods** of `type`:

| Method | Use |
|---|---|
| `get_editor_fields()` | Content keys edited with the editor; their files go to the `section` area |
| `get_image_fields()` | Content keys with an image file manager; files go to the `sectionimage` area |
| `prepare_form_data()`, `process_form_data()` | Content stored differently than edited |
| `validate()` | Errors by content key |
| `get_initial_data()` | Content of new sections, for example from the newsletter's settings |
| `is_content()` | `false` for decoration such as header and footer |
| `get_title()`, `get_summary()` | How the section is listed in the composer and the library |

In `export_for_template()`, use `$context->format_html($html, $section)` for rich text (cleaned,
with working file links) and `$context->get_image_url($section, $key)` for images.

Sections of a type whose plugin was uninstalled are kept but left out when rendering.

## Web services

All are AJAX services for the composer, the preview and the library. Each checks the capabilities
of the newsletter:

| Function | Purpose |
|---|---|
| `mod_newsletter_get_issue_structure` | Sections of an issue, section types and template styles |
| `mod_newsletter_add_section` | Add a section to an issue |
| `mod_newsletter_update_section_layout` | Change variant and audience of a section |
| `mod_newsletter_reorder_sections` | New order of the sections |
| `mod_newsletter_duplicate_section` | Duplicate a section |
| `mod_newsletter_delete_section` | Remove a section |
| `mod_newsletter_insert_library_section` | Copy a library section into an issue |
| `mod_newsletter_set_issue_style` | Template style of an issue |
| `mod_newsletter_render_preview` | Render an issue or one section, optionally for a user |
| `mod_newsletter_send_test_mail` | Send an issue to the current user |
| `mod_newsletter_get_library_sections` | List library sections |
| `mod_newsletter_set_library_section_status` | Status of a library section |

## Building and testing

- JavaScript: edit `js/esm/src/`, then build with `npx grunt esm` from the Moodle root (Moodle
  5.3); the build output in `js/esm/build/` is committed.
- Jest: `npx jest mod/newsletter` (or `public/mod/newsletter` in a 5.3 checkout).
- PHPUnit: `vendor/bin/phpunit --testsuite mod_newsletter_testsuite`.
- Behat: tag `@mod_newsletter`; `tests/behat/section_issue.feature` covers composing, previewing
  and the library.
