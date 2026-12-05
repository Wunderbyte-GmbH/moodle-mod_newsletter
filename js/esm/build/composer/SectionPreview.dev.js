var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * A server-rendered section or issue in a sandboxed frame: no scripts, no access to the page.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useState } from "react";
import { renderPreview } from "./repository";
import { showError } from "./notify";
function SectionPreview({ issueid, sectionid, title, version, height }) {
  const [html, setHtml] = useState("");
  useEffect(() => {
    let active = true;
    renderPreview(issueid, sectionid, 0).then((result) => {
      if (active) {
        setHtml(result.html);
      }
      return result;
    }).catch(showError);
    return () => {
      active = false;
    };
  }, [issueid, sectionid, version]);
  return /* @__PURE__ */ jsxDEV(
    "iframe",
    {
      className: "nl-composer-preview d-block w-100 border-0",
      title,
      sandbox: "",
      srcDoc: html,
      style: { height }
    },
    void 0,
    false,
    {
      fileName: "public/mod/newsletter/js/esm/src/composer/SectionPreview.tsx",
      lineNumber: 62,
      columnNumber: 9
    },
    this
  );
}
__name(SectionPreview, "SectionPreview");
export {
  SectionPreview as default
};
//# sourceMappingURL=SectionPreview.dev.js.map
