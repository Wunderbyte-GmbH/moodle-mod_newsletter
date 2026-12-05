import{fetchOne as o}from"@moodle/lms/core/ajax";/**
 * Web service calls of the mod_newsletter composer and preview.
 *
 * @module     mod_newsletter/composer/repository
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const t=(e,r)=>o({methodname:`mod_newsletter_${e}`,args:r}),m=e=>t("get_issue_structure",{issueid:e}),u=(e,r,n,s)=>t("add_section",{issueid:e,type:r,position:n,variant:s}),c=(e,r,n)=>t("update_section_layout",{sectionid:e,variant:r,userfilter:n}),d=(e,r)=>t("reorder_sections",{issueid:e,sectionids:r}),a=e=>t("duplicate_section",{sectionid:e}),b=e=>t("delete_section",{sectionid:e}),S=(e,r,n)=>t("insert_library_section",{issueid:e,librarysectionid:r,position:n}),p=(e,r)=>t("set_issue_style",{issueid:e,theme:r}),l=(e,r,n)=>t("render_preview",{issueid:e,sectionid:r,userid:n}),_=e=>t("send_test_mail",{issueid:e});export{u as addSection,b as deleteSection,a as duplicateSection,m as getIssueStructure,S as insertLibrarySection,l as renderPreview,d as reorderSections,_ as sendTestMail,p as setIssueStyle,c as updateSectionLayout};
