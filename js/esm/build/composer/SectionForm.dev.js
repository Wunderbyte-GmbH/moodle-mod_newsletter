var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The content and audience form of a section: a core dynamic form rendered by the server.
 *
 * @module     mod_newsletter/composer/SectionForm
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useRef } from "react";
import { requireAsync } from "@moodle/lms/core/amd";
import { showError } from "./notify";
function SectionForm({ sectionid, onSaved }) {
  const container = useRef(null);
  const saved = useRef(onSaved);
  saved.current = onSaved;
  useEffect(() => {
    let active = true;
    const reload = /* @__PURE__ */ __name((form) => {
      form.load({ sectionid }).catch(showError);
    }, "reload");
    const loaded = requireAsync("core_form/dynamicform");
    loaded.then((DynamicFormModule) => {
      if (!active || !container.current) {
        return null;
      }
      const form = new DynamicFormModule(container.current, "mod_newsletter\\form\\section_form");
      form.addEventListener(form.events.FORM_SUBMITTED, (event) => {
        event.preventDefault();
        saved.current(event.detail);
        reload(form);
      });
      reload(form);
      return form;
    }).catch(showError);
    return () => {
      active = false;
    };
  }, [sectionid]);
  return /* @__PURE__ */ jsxDEV("div", { ref: container, "data-region": "section-form", className: "nl-composer-form" }, void 0, false, {
    fileName: "public/mod/newsletter/js/esm/src/composer/SectionForm.tsx",
    lineNumber: 81,
    columnNumber: 12
  }, this);
}
__name(SectionForm, "SectionForm");
export {
  SectionForm as default
};
//# sourceMappingURL=SectionForm.dev.js.map
