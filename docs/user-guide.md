# User guide: section issues

Newsletter issues are put together from **sections**: a header, an intro, articles, an event
overview, a call to action, a footer and free HTML. You pick a layout for each section, and the
newsletter's template style takes care of fonts, colours and spacing. The mail is built from
email-safe tables, so it looks the same in Outlook, Gmail, Apple Mail and on phones.

Section issues need Moodle 5.3 or later. Issues written with the old HTML editor stay as they
are; see [Old HTML issues](#old-html-issues).

![The composer: sections on the left, the selected section's form on the right](images/composer.png)

## Contents

1. [Set up the look of the newsletter](#1-set-up-the-look-of-the-newsletter)
2. [Create an issue](#2-create-an-issue)
3. [Compose the issue](#3-compose-the-issue)
4. [Section types and layouts](#4-section-types-and-layouts)
5. [Placeholders](#5-placeholders)
6. [Sections for some recipients only](#6-sections-for-some-recipients-only)
7. [The section library](#7-the-section-library)
8. [Preview and test mail](#8-preview-and-test-mail)
9. [Sending](#9-sending)
10. [Permissions](#10-permissions)
11. [Old HTML issues](#old-html-issues)

## 1. Set up the look of the newsletter

Open the newsletter's **Settings** and expand **Design of section issues**.

![The design settings of a newsletter](images/design-settings.png)

| Setting | What it does |
|---|---|
| Template style | Classic, Fresh or Minimal. Each issue can choose another style. |
| Accent colour | Colour of headings, links, buttons and the header banner, as a hex value such as `#0f766e`. Leave it empty for the colour of the template style. |
| Logo | Shown in the header section, 48 pixels high. The *Colour banner* header shows it on the accent colour, the *Plain, centred* header on white: a white logo disappears there. |
| Footer text | Who sends the newsletter, for example the name and address of your organisation. New footer sections start with this text. |

The three template styles side by side, with the same accent colour:

![Classic, Fresh and Minimal](images/template-styles.png)

## 2. Create an issue

On the newsletter page, select **Create new issue**, enter a title and save. New issues are
section issues. They start with a header and a footer, and the composer opens.

The issue settings (title, recipients, **Draft**, **Publish on**) stay available through
**Issue settings** in the composer.

A new issue is a **draft**: it is not sent, and only people who can edit issues see it. When the
issue is ready, open **Issue settings**, clear **Draft** and set **Publish on**. People who may not
publish issues (`mod/newsletter:publishissue`) cannot clear **Draft**; somebody who may releases
the issue for them.

## 3. Compose the issue

The composer shows the sections of the issue in their order, each as a live preview.

- **Add section** adds a new section of the chosen type. New sections go before the footer.
- **Section library** lists the sections of the library that are ready to use; select one to add
  a copy of it. See [The section library](#7-the-section-library).
- The toolbar of each section edits, moves up, moves down, duplicates or removes it.
- **Template style** sets the style of this issue. "Style of the newsletter" follows the setting of
  the newsletter.

Select a section (or its pencil button) to open its form on the right:

- **Layout**: the layouts of the section type, for example *Image left* or *Card* for articles.
  A layout change shows in the preview at once.
- The **content** fields of the type, for example title, text, image and link.
- **Audience**: who gets this section; see
  [Sections for some recipients only](#6-sections-for-some-recipients-only).

Select **Save** to store the content. The preview of the section is updated.

The buttons above the composer open the [preview](#8-preview-and-test-mail), the issue settings
and the issue as readers see it in Moodle.

## 4. Section types and layouts

| Type | Content | Layouts |
|---|---|---|
| Header | Title and subtitle; shows the newsletter's logo | Colour banner, Plain, centred |
| Intro text | Rich text | Plain, Boxed |
| Article | Title, subtitle or date, rich text, image with description, link | Image left, Image right, Image on top, Card, Text only |
| Event overview | Upcoming events of the course calendar, read when the mail is sent, or events entered by hand (one per line: `date \| title \| place`) | List, Compact table |
| Call to action | Title, text, button label and link | Button, Colour banner |
| Footer | Text, for example sender and address | Standard |
| Free HTML | Your own HTML, for content the other types do not cover | Default |

Header and footer are not content: recipients who would only get a header and a footer (because
every content section is meant for others) get no mail.

Other plugins can add section types; they then appear under **Add section** as well.

## 5. Placeholders

Text and links can contain placeholders that are replaced for each recipient:

| Placeholder | Replaced with |
|---|---|
| `{firstname}` | First name of the recipient |
| `{lastname}` | Last name |
| `{fullname}` | Full name |
| `{email}` | Email address |
| `{issueurl}` | Link to this issue in Moodle |
| `{newsletterurl}` | Link to the newsletter in Moodle |

Example: `Hello {firstname},` becomes `Hello Anna,` for Anna Berger. Placeholders also work in
link targets, for example `https://example.org/survey?mail={email}`.

## 6. Sections for some recipients only

Open **Audience** in the form of a section and add up to two conditions on user profile fields,
for example *City = Graz*. Only recipients who match get this section; without conditions,
everybody gets it.

The issue settings have the same conditions for the issue as a whole. They decide who gets the
issue at all; the conditions of a section decide what each of them sees.

## 7. The section library

The library holds sections written ahead of time, often by several authors, for use in future
issues. Open it with **Sections** on the newsletter page.

![The section library with the status of each section](images/library.png)

- **New section**: choose the section type, then fill in layout and content.
- **Status**: *Draft* while the section is being written, *Review* when someone should check it,
  *Ready* when it may be used. Only ready sections appear in the composer.
- Authors edit and delete their own sections. People who can edit issues also edit the sections
  of others.
- Adding a library section to an issue makes a **copy**. Later changes in the library do not
  change issues, and changes in the issue do not change the library.

Who writes sections is controlled by the capability *Write sections for the section library*
(`mod/newsletter:writesection`). Teachers have it; give it to other roles, for example students
of a school newspaper team, with a permission override in the newsletter.

## 8. Preview and test mail

**Preview** shows the issue as a recipient gets it.

![The preview of an issue as Anna Berger](images/preview.png)

- **Preview as**: the issue with the placeholders and sections of this person. You see yourself
  first; with the permission to manage subscriptions you can choose other participants too.
- **Desktop**, **Mobile** and **Plain text**: the mail at full width, at phone width and as the
  text part that mail programs without HTML show.
- **Send test mail to me**: sends the issue to your own address, so you can check it in your mail
  program.

| Mobile | Plain text |
|---|---|
| ![Mobile preview](images/preview-mobile.png) | ![Plain text preview](images/preview-text.png) |

## 9. Sending

When an issue is released and its publishing date is reached, the scheduled task *Send newsletter* sends the issue to the
subscribers who match the issue's conditions. Each recipient gets:

- the sections meant for them, with their placeholders replaced,
- the issue in their language, when that language is installed,
- images (logo, section images) through links that work without logging in to Moodle,
- the unsubscribe link, unless subscription is forced or their subscription has no unsubscribe
  link.

![A sent issue in a mail program](images/mail.png)

### How mail programs show the issue

The mail is built for Outlook, Gmail, Apple Mail and phones, and was checked against
[Can I email](https://www.caniemail.com/). A few differences remain:

- **Outlook for Windows** shows square corners instead of rounded ones.
- **Phones** stack the columns of an article: the image comes first, then the text. The Gmail app
  with an account that is not a Gmail account shows the desktop layout, scaled down.
- **Dark mode**: the mail asks for its light colours. Some apps (Outlook.com, the Gmail app) still
  darken it on their own.

Use **Send test mail to me** to see an issue in your own mail program before it is sent.

## 10. Permissions

| Capability | Needed for |
|---|---|
| `mod/newsletter:createissue` | Creating issues |
| `mod/newsletter:editissue` | Composing issues, editing the library sections of others |
| `mod/newsletter:publishissue` | Releasing issues (clearing **Draft**) |
| `mod/newsletter:writesection` | Writing sections in the section library |
| `mod/newsletter:managesubscriptions` | Choosing other people in **Preview as** |

## Old HTML issues

Issues created before section issues existed keep the HTML editor, the stylesheet and the
`news://firstname/` placeholders. They are sent as before. They are not converted; new issues are
always section issues.
