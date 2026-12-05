import{requireAsync as t}from"@moodle/lms/core/amd";/**
 * Messages to the user of the mod_newsletter composer, through the core notification modules.
 *
 * @module     mod_newsletter/composer/notify
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const i=o=>{t("core/notification").then(e=>e.exception(o)).catch(()=>window.console.error(o))},r=o=>{t("core/toast").then(e=>e.add(o)).catch(i)};export{i as showError,r as showToast};
