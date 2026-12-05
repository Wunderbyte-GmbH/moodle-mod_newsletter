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
import { useEffect, useRef, useState } from "react";
import { renderPreview } from "./repository";
import { showError } from "./notify";
const MAILWIDTH = 640;
function SectionPreview({ issueid, sectionid, title, version, height }) {
  const [html, setHtml] = useState("");
  const [measured, setMeasured] = useState(0);
  const [scale, setScale] = useState(1);
  const box = useRef(null);
  const fit = /* @__PURE__ */ __name((event) => {
    const body = event.currentTarget.contentDocument?.body;
    const contentheight = body ? Math.ceil(body.getBoundingClientRect().height) : 0;
    if (contentheight > 0) {
      setMeasured(contentheight);
    }
  }, "fit");
  useEffect(() => {
    const element = box.current;
    if (!element || typeof ResizeObserver === "undefined") {
      return void 0;
    }
    const observer = new ResizeObserver(() => {
      setScale(Math.min(1, element.clientWidth / MAILWIDTH) || 1);
    });
    observer.observe(element);
    return () => observer.disconnect();
  }, []);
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
  const frameheight = measured || height;
  return /* @__PURE__ */ jsxDEV("div", { ref: box, className: "nl-composer-preview-box overflow-hidden", style: { height: Math.ceil(frameheight * scale) }, children: /* @__PURE__ */ jsxDEV(
    "iframe",
    {
      className: "nl-composer-preview d-block border-0",
      title,
      sandbox: "allow-same-origin",
      srcDoc: html,
      onLoad: fit,
      style: {
        width: scale < 1 ? MAILWIDTH : "100%",
        height: frameheight,
        transform: scale < 1 ? `scale(${scale})` : void 0,
        transformOrigin: "top left"
      }
    },
    void 0,
    false,
    {
      fileName: "public/mod/newsletter/js/esm/src/composer/SectionPreview.tsx",
      lineNumber: 97,
      columnNumber: 13
    },
    this
  ) }, void 0, false, {
    fileName: "public/mod/newsletter/js/esm/src/composer/SectionPreview.tsx",
    lineNumber: 96,
    columnNumber: 9
  }, this);
}
__name(SectionPreview, "SectionPreview");
export {
  SectionPreview as default
};
//# sourceMappingURL=SectionPreview.dev.js.map
