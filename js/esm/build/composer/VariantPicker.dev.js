var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * Choice of the layout variant of a section, as a radio group.
 *
 * @module     mod_newsletter/composer/VariantPicker
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId } from "react";
function VariantPicker({ legend, variants, value, onChange }) {
  const name = useId();
  if (variants.length < 2) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("fieldset", { className: "nl-composer-variants mb-3", children: [
    /* @__PURE__ */ jsxDEV("legend", { className: "fs-6 fw-bold", children: legend }, void 0, false, {
      fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
      lineNumber: 47,
      columnNumber: 13
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-3", children: variants.map((variant) => {
      const id = `${name}-${variant.id}`;
      return /* @__PURE__ */ jsxDEV("div", { className: "form-check", children: [
        /* @__PURE__ */ jsxDEV(
          "input",
          {
            className: "form-check-input",
            type: "radio",
            id,
            name,
            value: variant.id,
            checked: variant.id === value,
            onChange: () => onChange(variant.id)
          },
          void 0,
          false,
          {
            fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
            lineNumber: 53,
            columnNumber: 29
          },
          this
        ),
        /* @__PURE__ */ jsxDEV("label", { className: "form-check-label", htmlFor: id, children: variant.label }, void 0, false, {
          fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
          lineNumber: 62,
          columnNumber: 29
        }, this)
      ] }, variant.id, true, {
        fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
        lineNumber: 52,
        columnNumber: 25
      }, this);
    }) }, void 0, false, {
      fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
      lineNumber: 48,
      columnNumber: 13
    }, this)
  ] }, void 0, true, {
    fileName: "public/mod/newsletter/js/esm/src/composer/VariantPicker.tsx",
    lineNumber: 46,
    columnNumber: 9
  }, this);
}
__name(VariantPicker, "VariantPicker");
export {
  VariantPicker as default
};
//# sourceMappingURL=VariantPicker.dev.js.map
