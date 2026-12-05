var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The buttons of a section in the composer: edit, move, duplicate and remove after confirmation.
 *
 * @module     mod_newsletter/composer/SectionToolbar
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useState } from "react";
function SectionToolbar(props) {
  const { label, isFirst, isLast, strings } = props;
  const [confirming, setConfirming] = useState(false);
  const name = /* @__PURE__ */ __name((action) => `${strings[action]}: ${label}`, "name");
  if (confirming) {
    return /* @__PURE__ */ jsxDEV("div", { className: "nl-composer-toolbar d-flex flex-wrap align-items-center gap-2", role: "group", "aria-label": name("remove"), children: [
      /* @__PURE__ */ jsxDEV("span", { children: strings.removequestion }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
        lineNumber: 54,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "btn btn-sm btn-danger",
          onClick: () => {
            setConfirming(false);
            props.onRemove();
          },
          children: strings.confirmremove
        },
        void 0,
        false,
        {
          fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
          lineNumber: 55,
          columnNumber: 17
        },
        this
      ),
      /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-sm btn-secondary", onClick: () => setConfirming(false), children: strings.cancel }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
        lineNumber: 65,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
      lineNumber: 53,
      columnNumber: 13
    }, this);
  }
  const button = /* @__PURE__ */ __name((action, icon, onClick, disabled = false) => /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className: "btn btn-sm btn-outline-secondary",
      "aria-label": name(action),
      title: strings[action],
      disabled,
      onClick,
      children: /* @__PURE__ */ jsxDEV("i", { className: `fa ${icon}`, "aria-hidden": "true" }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
        lineNumber: 81,
        columnNumber: 13
      }, this)
    },
    void 0,
    false,
    {
      fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
      lineNumber: 73,
      columnNumber: 9
    },
    this
  ), "button");
  return /* @__PURE__ */ jsxDEV("div", { className: "nl-composer-toolbar btn-group", role: "group", "aria-label": label, children: [
    button("edit", "fa-pen", props.onEdit),
    button("moveup", "fa-arrow-up", props.onMoveUp, isFirst),
    button("movedown", "fa-arrow-down", props.onMoveDown, isLast),
    button("duplicate", "fa-copy", props.onDuplicate),
    button("remove", "fa-trash", () => setConfirming(true))
  ] }, void 0, true, {
    fileName: "public/mod/newsletter/js/esm/src/composer/SectionToolbar.tsx",
    lineNumber: 86,
    columnNumber: 9
  }, this);
}
__name(SectionToolbar, "SectionToolbar");
export {
  SectionToolbar as default
};
//# sourceMappingURL=SectionToolbar.dev.js.map
