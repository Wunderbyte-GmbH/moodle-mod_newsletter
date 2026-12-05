var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * A server-rendered section or issue in a sandboxed frame. The frame runs no scripts; it keeps the
 * origin of the page, so images of the newsletter load with the user's login and the frame can be measured.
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
  const [measured, setMeasured] = useState(0);
  const fit = /* @__PURE__ */ __name((event) => {
    const content = event.currentTarget.contentDocument?.documentElement;
    if (content && content.scrollHeight > 0) {
      setMeasured(content.scrollHeight);
    }
  }, "fit");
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
      sandbox: "allow-same-origin",
      srcDoc: html,
      onLoad: fit,
      style: { height: measured || height }
    },
    void 0,
    false,
    {
      fileName: "public/mod/newsletter/js/esm/src/composer/SectionPreview.tsx",
      lineNumber: 77,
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
