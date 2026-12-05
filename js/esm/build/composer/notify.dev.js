var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Messages to the user of the mod_newsletter composer, through the core notification modules.
 *
 * @module     mod_newsletter/composer/notify
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { requireAsync } from "@moodle/lms/core/amd";
const showError = /* @__PURE__ */ __name((problem) => {
  const loaded = requireAsync("core/notification");
  loaded.then((notification) => notification.exception(problem)).catch(() => window.console.error(problem));
}, "showError");
const showToast = /* @__PURE__ */ __name((message) => {
  const loaded = requireAsync("core/toast");
  loaded.then((toast) => toast.add(message)).catch(showError);
}, "showToast");
export {
  showError,
  showToast
};
//# sourceMappingURL=notify.dev.js.map
