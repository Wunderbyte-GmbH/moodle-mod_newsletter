<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings for newsletter
 *
 * @package    mod_newsletter
 * @copyright  2013 Ivan Šakić <ivan.sakic3@gmail.com>
 * @copyright  2015 onwards David Bogner <info@edulabs.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['AND'] = "And";
$string['OR'] = "Or";
$string['aboprofilefield'] = "User profile field for newsletter subscription";
$string['aboprofilefield_help'] = 'Here you can select which custom user profile field is used for the newsletter subscription.
Only user profile fields of  type checkbox can be used. These can be created under Administration -> Users -> User Profile Fields.
Once setup users must select this profile field to subscribe to the newsletter during registration.';
$string['accentcolor'] = 'Accent colour';
$string['accentcolor_help'] = 'Colour of headings, links and buttons in section issues, as a hex value such as #0f766e. Leave empty for the colour of the template style.';
$string['accentcolorinvalid'] = 'Enter a colour as # followed by six hex digits, such as #0f766e.';
$string['account_already_confirmed'] = 'Your account has already been enabled.
To proceed to the newsletter, click {$a->newsletterlink}.';
$string['account_confirmed'] = 'Welcome to {$a->sitename}, {$a->fullname}!

Your account {$a->username} has been enabled.
To edit your account details, click {$a->editlink}.
To proceed to the newsletter, click {$a->newsletterlink}.';
$string['accountalreadyconfirmed'] = 'Your account has already been activated. You are being redirected to the newsletter.';
$string['activationlinkexpired'] = 'The activation link you followed has expired. Please subscribe to the newsletter again.';
$string['addsection'] = 'Add section';
$string['allowguestusersubscriptions'] = 'Allow guest user subscription';
$string['allowguestusersubscriptions_help'] = 'Enable to allow guest users to subscribe to newsletters on this site. This will necessitate their creating user accounts.';
$string['allusers'] = 'Users (including unsubscribed): ';
$string['already_published'] = 'This issue has been published.';
$string['attachments'] = 'Attachments';
$string['attachments_help'] = 'Upload files you want to deliver with this issue as attachments.';
$string['attachments_no'] = 'No Attachments uploaded.';
$string['backtocomposer'] = 'Back to the issue';
$string['biggerthan'] = 'is bigger than (number)';
$string['bouncetestmailbox'] = 'Bounce mailbox from the settings';
$string['bouncetestsamples'] = 'Sample bounce messages in mod/newsletter/emls';
$string['calculateusers'] = 'Calculate number of filtered recipients';
$string['cohortmanagement'] = 'Subscribe/Unsubscribe cohorts';
$string['cohortsavailable'] = 'Available cohorts';
$string['config_activation_timeout_desc'] = 'Select how many days the activation links sent by e-mail will be valid for. Accounts that were created through the newsletter guest subscription form and never activated within this period are deleted, provided "Delete unconfirmed guest subscribers" is enabled below.';
$string['config_activation_timeout_label'] = 'Expiration time of activation links';
$string['config_bounce_email'] = 'E-Mail address that should receive the bounces. Make sure, that this address is only used for handling bounce mails.';
$string['config_bounce_enable'] = 'Enable bounce processing for the newsletter module';
$string['config_bounce_noimap'] = 'Bounce processing needs the PHP imap extension, which is not installed on this server. It is no longer part of PHP from version 8.4 on and has to be installed separately (PECL).';
$string['config_bounceinfo'] = 'Use bounce handling for newsletter only if you can not configure the Moodle VERP bounce settings as described on the following page: https://docs.moodle.org/dev/Email_processing Using the VERP Moodle method can not be used on every system and is quite difficult to setup. This is an easier alternative, but works only for the newsletter module. After saving the settings test them at {$a}';
$string['config_bounceprocessing'] = 'Settings for bounce handling: Provide the mailbox login data for the bounce mail address';
$string['config_debug_desc'] = 'Check this box to enable debug output for the newsletter cron job.';
$string['config_debug_label'] = 'Cron DEBUG mode';
$string['config_deleteunconfirmedguests_desc'] = 'If enabled, user accounts that were created by the newsletter guest subscription form and never activated within the expiration time above are deleted by the scheduled task "Delete unconfirmed newsletter guest accounts". Only accounts created by that form are affected; accounts that merely happen to be subscribed to a newsletter are left to the Moodle core setting Delete unconfirmed users. Deletion uses the standard Moodle user deletion, so the account is anonymised and flagged as deleted rather than physically removed.';
$string['config_deleteunconfirmedguests_label'] = 'Delete unconfirmed guest subscribers';
$string['config_host'] = 'Mail host server (ex. mail.yourserver.com)';
$string['config_password'] = 'Mailbox password';
$string['config_port'] = 'The port to access your mailbox ; default 143, other common choices are 110 (pop3), 995 (gmail)';
$string['config_send_notifications_desc'] = 'Check this box to enable sending subscription-related notifications to subscribers.';
$string['config_send_notifications_label'] = 'Send notifications';
$string['config_sendinglimit'] = 'Limit E-Mails per execution';
$string['config_sendinglimit_desc'] = 'Limits how many E-Mails are sent every time cron runs to avoid spam.';
$string['config_service'] = 'The service to use (imap or pop3)';
$string['config_service_option'] = 'The service options (none, tls, notls, ssl)';
$string['config_username'] = 'Mailbox username';
$string['contains'] = 'contains (text)';
$string['containsnot'] = 'does not contain (text)';
$string['create_new_issue'] = 'Create new issue';
$string['default_stylesheet'] = 'Default stylesheet';
$string['delete_all_subscriptions'] = 'Delete all subscriptions';
$string['delete_issue'] = 'Delete this issue';
$string['delete_issue_question'] = 'Are you sure you want to delete this issue?';
$string['delete_subscription_question'] = 'Are you sure you want to delete this subscription?';
$string['duplicate_issue'] = 'Duplicate this issue';
$string['duplicate_issue_title'] = 'Duplicate newsletter issue';
$string['edit_issue'] = 'Edit this issue';
$string['edit_issue_title'] = 'Edit newsletter issue';
$string['edit_subscription_title'] = 'Edit subscription';
$string['editsection'] = 'Edit section';
$string['emailexists'] = 'A user account with this e-mail address already exists. Please login in order to subscribe to the newsletter. If you forgot your login, use the {$a} link on the login page to recover it.';
$string['entries_per_page'] = 'Entries per page';
$string['equals'] = 'has exactly this value (text or number)';
$string['equalsnot'] = 'has not exactly this value (text or number)';
$string['eventissuecreated'] = 'Newsletter issue created';
$string['eventissueviewed'] = 'Newsletter issue viewed';
$string['eventsdays'] = 'Days ahead';
$string['eventsdaysrange'] = 'Enter a number of days from 1 to 365.';
$string['eventsinfo'] = 'Details';
$string['eventsitems'] = 'Events';
$string['eventsitems_help'] = 'One event per line: date | title | place, for example: 12 Dec | Christmas market | Graz';
$string['eventsnone'] = 'No upcoming events.';
$string['eventssource'] = 'Events';
$string['eventssourcecalendar'] = 'Upcoming events of the course calendar, at the time of sending';
$string['eventssourcemanual'] = 'Entered here';
$string['eventsubscriptioncreated'] = 'New newsletter subscription';
$string['eventsubscriptiondeleted'] = 'Newsletter subscription deleted';
$string['eventsubscriptionresubscribed'] = 'Re-subscription to newsletter';
$string['eventsubscriptionsviewed'] = 'Newsletter subscriptions viewed';
$string['eventsubscriptionunsubscribed'] = 'Newsletter subscription unsubscribed';
$string['filteredusercount'] = '{$a} users will receive the newsletter. If you change something, click on the "Calculate" Button below.';
$string['filteredusers'] = 'Filtered users: ';
$string['footertext'] = 'Footer text';
$string['footertext_help'] = 'Who sends the newsletter, e.g. name and address of your organisation. New footers start with this text. The unsubscribe link is added to every mail automatically.';
$string['groupby'] = 'Group issues by:';
$string['guestsubscribe'] = 'Subscribe now';
$string['guestsubscriptionsuccess'] = 'Your email was successfully registered. <br /> In order to activate the subscription, please check the inbox of your mailaccount ({$a}) and click on the confirmation link';
$string['header_actions'] = 'Actions';
$string['header_bounceratio'] = 'Bounce ratio';
$string['header_content'] = 'Issue content';
$string['header_design'] = 'Design of section issues';
$string['header_email'] = 'E-Mail';
$string['header_filteruser'] = 'Filter User';
$string['header_filteruserinfo'] = 'You can restrict the users who will receive this newsletter by defining a user profile field, which has to has a specific value. Only users with this value will receive the newsletter.';
$string['header_health'] = 'Status (Delivered / Bounces)';
$string['header_name'] = 'Name';
$string['header_profilefield'] = 'Profilefield for Signup';
$string['header_publish'] = 'Publishing options';
$string['header_publishinfo'] = 'After the delivery of the newsletter issue is started, it will not be possible to change the publishing date anymore';
$string['header_subscriberid'] = 'Subscribed by';
$string['header_timestatuschanged'] = 'Last status change';
$string['header_timesubscribed'] = 'Subscription date';
$string['header_unsubscriberid'] = 'Unsubscribed by';
$string['health_0'] = 'Active';
$string['health_1'] = 'Problematic';
$string['health_2'] = 'Blacklisted';
$string['health_4'] = 'Unsubscribed';
$string['inarray'] = 'user has one of these comma separated values';
$string['invalidactivationlink'] = 'The activation link you followed is invalid.';
$string['isempty'] = 'field is empty';
$string['isnotempty'] = 'field is not empty';
$string['issue_htmlcontent'] = 'HTML content';
$string['issue_stylesheet'] = 'Stylesheet-Datei für HTML-Inhalte. Um korrekt gestyltes HTML beim Bearbeiten zu sehen, müssen Sie die Ausgabe zuerst speichern und dann erneut bearbeiten. Eine Änderung des Stylesheets während des Editierens ist derzeit nicht möglich.';
$string['issue_title'] = 'Issue title';
$string['issue_title_help'] = 'Type in the title of this issue. Required.';
$string['issuedraft'] = 'Draft';
$string['issuedraft_help'] = 'A draft is never sent and only people who can edit issues see it. Clear the checkbox and set the publishing date to release the issue.';
$string['issuedraftinfo'] = 'You cannot publish issues. The issue is saved as a draft and will only be sent once somebody allowed to publish it releases it.';
$string['issuedraftlabel'] = 'Draft: not released yet';
$string['issuedraftnotice'] = 'This issue is a draft and will not be sent. When it is ready, clear <strong>Draft</strong> and set the publishing date in the issue settings.';
$string['issuenotfound'] = 'This issue does not exist in this newsletter.';
$string['issuesections'] = 'Sections of this issue';
$string['issuesectionsfrozen'] = 'Sending of this issue has started. Its sections cannot be changed any more.';
$string['issuesettings'] = 'Issue settings';
$string['issueview'] = 'View issue';
$string['logo'] = 'Logo';
$string['logo_help'] = 'Shown in the header section of section issues.';
$string['lowerthan'] = 'is lower than (number)';
$string['manage_subscriptions'] = 'Manage subscriptions';
$string['mode_group_by_month'] = 'Group issues by month';
$string['mode_group_by_week'] = 'Group issues by week';
$string['mode_group_by_year'] = 'Group issues by year';
$string['modulename'] = 'Newsletter';
$string['modulename_help'] = 'The newsletter module allows publishing of e-mail newsletters.';
$string['modulenameplural'] = 'Newsletters';
$string['newsection'] = 'New section';
$string['newsletter'] = 'Newsletter';
$string['newsletter:addinstance'] = 'Add a newsletter';
$string['newsletter:createissue'] = 'Create a newsletter issue';
$string['newsletter:deleteissue'] = 'Delete a newsletter issue';
$string['newsletter:deletesubscription'] = 'Delete newsletter subscriptions';
$string['newsletter:duplicateissue'] = 'Duplicate a newsletter issue';
$string['newsletter:editissue'] = 'Edit a newsletter issue';
$string['newsletter:editsubscription'] = 'Edit newsletter subscriptions';
$string['newsletter:manageownsubscription'] = 'Manage my subsctiption to the newsletter';
$string['newsletter:managesubscriptions'] = 'Manage subscriptions to the newsletter';
$string['newsletter:publishissue'] = 'Publish a newsletter issue';
$string['newsletter:readissue'] = 'Read a newsletter issue';
$string['newsletter:subscribecohort'] = 'Subscribe a cohort to the newsletter';
$string['newsletter:subscribeuser'] = 'Subscribe users to the newsletter';
$string['newsletter:unsubscribecohort'] = 'Unsubscribe a cohort from a newsletter';
$string['newsletter:viewnewsletter'] = 'View a newsletter instance';
$string['newsletter:writesection'] = 'Write sections for the section library';
$string['newsletterintro'] = 'Description';
$string['newslettername'] = 'Name';
$string['newslettername_help'] = 'This is the content of the help tooltip associated with the newsletter field. Markdown syntax is supported.';
$string['no_issues'] = 'This newsletter has no issues yet.';
$string['nofieldselected'] = "No user profile field selected";
$string['nofilter'] = 'Do not use a filter';
$string['notinarray'] = 'user has none of these comma separated values';
$string['page_first'] = 'First';
$string['page_last'] = 'Last';
$string['page_next'] = 'Next';
$string['page_previous'] = 'Previous';
$string['pluginadministration'] = 'Newsletter administration';
$string['pluginname'] = 'Newsletter';
$string['previewas'] = 'Preview as';
$string['previewdesktop'] = 'Desktop';
$string['previewissue'] = 'Preview: {$a}';
$string['previewmobile'] = 'Mobile';
$string['previewplaintext'] = 'Plain text';
$string['privacy:metadata:newsletter_bounces'] = 'Represent newsletters that we received a bounce from the server.';
$string['privacy:metadata:newsletter_bounces:issueid'] = 'What newsletter was bounced';
$string['privacy:metadata:newsletter_bounces:statuscode'] = 'Statuscode we received';
$string['privacy:metadata:newsletter_bounces:timecreated'] = 'Timestamp when we created the entry';
$string['privacy:metadata:newsletter_bounces:timereceived'] = 'Timestamp when we received the bounce';
$string['privacy:metadata:newsletter_bounces:type'] = 'Type we received';
$string['privacy:metadata:newsletter_bounces:userid'] = 'User who created the record';
$string['privacy:metadata:newsletter_deliveries'] = 'Represent newsletters we have sent to users.';
$string['privacy:metadata:newsletter_deliveries:delivered'] = 'Timestamp of newsletter delivery';
$string['privacy:metadata:newsletter_deliveries:deliverytime'] = 'Time the newsletter was sent to the user';
$string['privacy:metadata:newsletter_deliveries:issueid'] = 'ID of the issue we sent';
$string['privacy:metadata:newsletter_deliveries:newsletterid'] = 'ID of the newsletter we sent';
$string['privacy:metadata:newsletter_deliveries:userid'] = 'User who received the newsletter';
$string['privacy:metadata:newsletter_sections'] = 'Sections of newsletter issues and of the section library';
$string['privacy:metadata:newsletter_sections:authorid'] = 'The user who wrote the section';
$string['privacy:metadata:newsletter_sections:data'] = 'The content of the section';
$string['privacy:metadata:newsletter_sections:timemodified'] = 'When the section was last changed';
$string['privacy:metadata:newsletter_sections:usermodified'] = 'The user who last changed the section';
$string['privacy:metadata:newsletter_subscriptions'] = 'Represent a subscription to a newsletter.';
$string['privacy:metadata:newsletter_subscriptions:guestsignup'] = 'Whether the account was created by the newsletter guest subscription form';
$string['privacy:metadata:newsletter_subscriptions:health'] = 'Health of the subscription to store if errors were found';
$string['privacy:metadata:newsletter_subscriptions:newsletterid'] = 'ID of the subscribed newsletter';
$string['privacy:metadata:newsletter_subscriptions:nounsublink'] = 'Whether the user gets newsletters without an unsubscribe link';
$string['privacy:metadata:newsletter_subscriptions:sentnewsletters'] = 'Number of newsletters already sent';
$string['privacy:metadata:newsletter_subscriptions:subscriberid'] = 'ID of user who subscribed';
$string['privacy:metadata:newsletter_subscriptions:timestatuschanged'] = 'Timestamp of last change';
$string['privacy:metadata:newsletter_subscriptions:timesubscribed'] = 'Timestamp when subscribed';
$string['privacy:metadata:newsletter_subscriptions:unsubscriberid'] = 'ID of user who unsubscribed';
$string['privacy:metadata:newsletter_subscriptions:userid'] = 'User who created the record';
$string['process_bounces'] = 'Process bounced e-mails';
$string['publish_in'] = 'To be published in {$a->days} days, {$a->hours} hrs, {$a->minutes} min, {$a->seconds} sec.';
$string['publishon'] = 'Publish on';
$string['readonline'] = 'View web version';
$string['redirect_Message'] = 'Please change your text editor to the TinyMCE editor.';
$string['resubscribe'] = 'Confirm re-subscription';
$string['resubscribe_btn'] = 'Confirm';
$string['resubscribe_text'] = 'You have been unsubscribed from this newsletter. Do you really want to resubscribe?';
$string['resubscriptionsuccess'] = 'You have been sucessfully re-subscribed.';
$string['search:newsletterissue'] = 'Newsletter issue';
$string['sectionaudience'] = 'Audience';
$string['sectionaudienceinfo'] = 'Only recipients who match these conditions get this section. Without conditions, everybody gets it.';
$string['sectionbuttonlabel'] = 'Button label';
$string['sectionbuttonurl'] = 'Button link';
$string['sectionconfirmremove'] = 'Yes, remove';
$string['sectiondeleteconfirm'] = 'Delete the library section "{$a}"? Issues that contain a copy of it keep their copy.';
$string['sectionimage'] = 'Image';
$string['sectionimagealt'] = 'Image description (alt text)';
$string['sectioninvalidurl'] = 'Enter a web address starting with https:// or http://, or {issueurl}.';
$string['sectionlayout'] = 'Layout';
$string['sectionlibrary'] = 'Section library';
$string['sectionlibraryempty'] = 'No library sections are ready to be used.';
$string['sectionlibraryinfo'] = 'Sections written here can be added to any issue once their status is Ready. Issues get a copy: later changes here do not change issues.';
$string['sectionlibrarylink'] = 'Sections';
$string['sectionlibrarynone'] = 'The library has no sections yet.';
$string['sectionlinklabel'] = 'Link label';
$string['sectionlinkurl'] = 'Link URL';
$string['sectionremovequestion'] = 'Remove this section?';
$string['sectionselect'] = 'Select a section to change its layout, content and audience.';
$string['sectionstatusdraft'] = 'Draft';
$string['sectionstatusready'] = 'Ready';
$string['sectionstatusreview'] = 'Review';
$string['sectionsubtitle'] = 'Subtitle or date';
$string['sectiontext'] = 'Text';
$string['sectiontitle'] = 'Title';
$string['sectiontype'] = 'Section type';
$string['sectiontypearticle'] = 'Article';
$string['sectiontypecta'] = 'Call to action';
$string['sectiontypeevents'] = 'Event overview';
$string['sectiontypefooter'] = 'Footer';
$string['sectiontypeheader'] = 'Header';
$string['sectiontypehtml'] = 'Free HTML';
$string['sectiontypeintro'] = 'Intro text';
$string['sectiontypeunknown'] = 'Unknown section type: {$a}';
$string['send_newsletter'] = 'Send newsletter';
$string['sendtestmail'] = 'Send test mail to me';
$string['stylesheets'] = 'Upload newsletter stylesheets';
$string['stylesheets_help'] = 'Upload CSS files which will serve as stylesheets for this newsletter\'s issues. You may upload more than one, and you can selected them when creating a new issue. This field is optional, as the module comes with at least one out-of-the-box stylesheet file.';








$string['sub_mode_forced'] = 'Forced';
$string['sub_mode_opt_in'] = 'Opt in';
$string['sub_mode_opt_out'] = 'Opt out';
$string['subscribe'] = 'Subscribe';
$string['subscribe_confirm'] = 'Do you want to subscribe to the newsletter "{$a}"?';
$string['subscribe_question'] = 'Would you like to subscribe to newsletter "{$a->name}" using the e-mail address "{$a->email}"?';
$string['subscribedusers'] = 'Subscribed users';
$string['subscribedusersmatching'] = 'Subscribed users matching ({$a})';
$string['subscribercandidates'] = 'Potential subscribers';
$string['subscribercandidatesmatching'] = 'Matching users for ({$a})';
$string['subscription_message'] = 'Hello {$a->fullname},

You have requested to be subscribed to
\'{$a->newslettername}\' newsletter at \'{$a->sitename}\'
using this email address.

Please confirm your subscription by clicking on the following link:

{$a->link}

An account has been created for you with the username {$a->username}.
You do not need it to read the newsletter - the link above signs you in.

If you would like to log in to the site later on, set a password using the
forgotten password link:

{$a->forgotpasswordlink}


If you need help, please contact the site administrator,
{$a->admin}';
$string['subscription_mode'] = 'Subscription mode';
$string['subscription_mode_help'] = 'Select whether the enrolled users are subscribed to this newsletter automatically (opt out) or have to subscribe manually (opt in). WARNING! Opt out will automatically subscribe all enrolled users!';







$string['taskdeleteunconfirmedsubscribers'] = 'Delete unconfirmed newsletter guest accounts';
$string['templatestyle'] = 'Template style';
$string['templatestyle_help'] = 'The look of section issues: fonts, colours and spacing. Each issue can choose another style.';
$string['testmailsent'] = 'The test mail has been sent.';
$string['testmailsubject'] = '[Test] {$a}';
$string['themeclassic'] = 'Classic';
$string['themefresh'] = 'Fresh';
$string['thememinimal'] = 'Minimal';
$string['themenewsletter'] = 'Style of the newsletter ({$a})';
$string['toc'] = 'Select how to autogenerate the table of content';
$string['toc_header'] = 'Table of Content';
$string['toc_help'] = 'This is the number of headline levels to include. Example: You have a newsletter issue with three different headline levels (h1, h2, h3). Then you could choose to only use the most important headlines for the table of content. Then you choose to select only 1 headline level. If you want also to inclide h2 in the table of content, choose 2 levels.';
$string['toc_no'] = 'Do not autogenerate a table of content';
$string['toc_yes'] = 'Use {$a} headline level(s)';
$string['unsubscribe'] = 'Unsubscribe';
$string['unsubscribe_confirm'] = 'Do you want to unsubscribe from the newsletter "{$a}"?';
$string['unsubscribe_invalidlink'] = 'This unsubscribe link is not valid. Log in and unsubscribe on the newsletter page instead.';
$string['unsubscribe_link_text'] = 'Click here to unsubscribe';
$string['unsubscribe_mail_subj'] = 'You were successfully unsubscribed from the newsletter';
$string['unsubscribe_mail_text'] = '<p>
Dear {$a->firstname} {$a->lastname},
<br>
You were successfully unsubscribed from the newsletter {$a->newslettertitle}. If you did this on purpose, there is nothing more to do. If you did accidentally unsubscribe, you can resubscribe now under the following link:
<br>
{$a->newsletterurl}</p>';
$string['unsubscribe_nounsub'] = 'Distributor';
$string['unsubscribe_nounsub_text'] = 'Don\'t send an unsubscribe link.';
$string['unsubscribe_question'] = 'Would you like to unsubscribe your e-mail address "{$a->email}" from newsletter "{$a->name}"?';
$string['unsubscribedinfo'] = 'Users marked with (!) are unsubscribed';
$string['unsubscription_succesful'] = 'Your email "{$a->email}" was successfully removed from the following newsletter: "{$a->name}".';







$string['userprofilefield_addcondition'] = "Add another condition";
$string['userprofilefield_field'] = "User profile field";
$string['userprofilefield_operator'] = "Operator";
$string['userprofilefield_value'] = "Value";
$string['variantbanner'] = 'Colour banner';
$string['variantboxed'] = 'Boxed';
$string['variantbutton'] = 'Button';
$string['variantcard'] = 'Card';
$string['variantcompact'] = 'Compact table';
$string['variantdefault'] = 'Default';
$string['variantimageleft'] = 'Image left';
$string['variantimageright'] = 'Image right';
$string['variantimagetop'] = 'Image on top';
$string['variantlist'] = 'List';
$string['variantplain'] = 'Plain';
$string['variantplaincentred'] = 'Plain, centred';
$string['variantstandard'] = 'Standard';
$string['varianttextonly'] = 'Text only';
$string['welcomemessage'] = 'Welcome message';
$string['welcomemessage_help'] = 'This text will be presented to a user after he had enrolled successfully for a newsletter.';
$string['welcomemessageguestuser'] = 'Welcome message guest user';
$string['welcomemessageguestuser_help'] = 'This text will be displayed to a new user after he had enrolled successfully AS A GUESTUSER for a newsletter.';



$string['welcomeredirect'] = 'Welcome! You will be redirected to the login page shortly.';
$string['welcometonewsletter'] = 'Welcome to the newsletter';
$string['welcometonewsletter_guestsubscription'] = 'Welcome to the newsletter!<br />You can unsubscribe anytime by clicking on the unsubscribe-button after login or on the unsubscribe link in every newsletter issue.';
