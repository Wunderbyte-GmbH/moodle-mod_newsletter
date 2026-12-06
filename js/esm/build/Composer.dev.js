var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The composer of section issues: sections in order with previews, a palette, the library and the selected section.
 *
 * Mounted through data-react-component="@moodle/lms/mod_newsletter/Composer".
 *
 * @module     mod_newsletter/Composer
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId, useReducer, useRef, useState } from "react";
import { composerReducer, initialState, moveId } from "./composer/reducer";
import * as repository from "./composer/repository";
import { showError } from "./composer/notify";
import SectionToolbar from "./composer/SectionToolbar";
import VariantPicker from "./composer/VariantPicker";
import SectionPreview from "./composer/SectionPreview";
import SectionForm from "./composer/SectionForm";
const PREVIEW_HEIGHTS = { header: 160, footer: 120, cta: 180 };
function Composer({ issueid, structure, strings, library = [] }) {
  const [state, dispatch] = useReducer(composerReducer, structure, initialState);
  const [versions, setVersions] = useState({});
  const panel = useRef(null);
  const styleid = useId();
  const { sections, canedit, theme } = state.structure;
  const selected = sections.find((section) => section.id === state.selectedid) ?? null;
  const ids = sections.map((section) => section.id);
  const refresh = /* @__PURE__ */ __name((id) => setVersions((current) => ({ ...current, [id]: (current[id] ?? 0) + 1 })), "refresh");
  const newPosition = /* @__PURE__ */ __name(() => sections.length && sections[sections.length - 1].type === "footer" ? sections.length - 1 : -1, "newPosition");
  const updated = /* @__PURE__ */ __name((section) => {
    dispatch({ type: "update", section });
    refresh(section.id);
  }, "updated");
  const move = /* @__PURE__ */ __name((id, delta) => {
    const before = ids;
    const after = moveId(ids, id, delta);
    dispatch({ type: "reorder", ids: after });
    repository.reorderSections(issueid, after).catch((error) => {
      dispatch({ type: "reorder", ids: before });
      showError(error);
    });
  }, "move");
  const add = /* @__PURE__ */ __name((type) => {
    const position = newPosition();
    repository.addSection(issueid, type, position, "").then((section) => dispatch({ type: "add", section, position })).catch(showError);
  }, "add");
  const insertFromLibrary = /* @__PURE__ */ __name((librarysectionid) => {
    const position = newPosition();
    repository.insertLibrarySection(issueid, librarysectionid, position).then((section) => dispatch({ type: "add", section, position })).catch(showError);
  }, "insertFromLibrary");
  const duplicate = /* @__PURE__ */ __name((id) => {
    const position = ids.indexOf(id) + 1;
    repository.duplicateSection(id).then((section) => dispatch({ type: "add", section, position })).catch(showError);
  }, "duplicate");
  const remove = /* @__PURE__ */ __name((id) => {
    repository.deleteSection(id).then(() => dispatch({ type: "remove", id })).catch(showError);
  }, "remove");
  const changeVariant = /* @__PURE__ */ __name((section, variant) => {
    dispatch({ type: "update", section: { ...section, variant } });
    repository.updateSectionLayout(section.id, variant, null).then(updated).catch((error) => {
      dispatch({ type: "update", section });
      showError(error);
    });
  }, "changeVariant");
  const changeStyle = /* @__PURE__ */ __name((value) => {
    repository.setIssueStyle(issueid, value).then((result) => {
      dispatch({ type: "theme", theme: result.theme });
      return setVersions((current) => Object.fromEntries(ids.map((id) => [id, (current[id] ?? 0) + 1])));
    }).catch(showError);
  }, "changeStyle");
  const edit = /* @__PURE__ */ __name((id) => {
    dispatch({ type: "select", id });
    window.setTimeout(() => panel.current?.scrollIntoView?.({ behavior: "smooth", block: "start" }), 0);
  }, "edit");
  return /* @__PURE__ */ jsxDEV("div", { className: "nl-composer row g-4", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "col-lg-7", children: [
      /* @__PURE__ */ jsxDEV("div", { className: "mb-3", children: [
        /* @__PURE__ */ jsxDEV("label", { className: "form-label fw-bold", htmlFor: styleid, children: strings.templatestyle }, void 0, false, {
          fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
          lineNumber: 140,
          columnNumber: 21
        }, this),
        /* @__PURE__ */ jsxDEV(
          "select",
          {
            id: styleid,
            className: "form-select w-auto",
            value: theme,
            disabled: !canedit,
            onChange: (event) => changeStyle(event.target.value),
            children: [
              /* @__PURE__ */ jsxDEV("option", { value: "", children: strings.styledefault }, void 0, false, {
                fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                lineNumber: 148,
                columnNumber: 25
              }, this),
              state.structure.themes.map((option) => /* @__PURE__ */ jsxDEV("option", { value: option.name, children: option.label }, option.name, false, {
                fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                lineNumber: 150,
                columnNumber: 29
              }, this))
            ]
          },
          void 0,
          true,
          {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 141,
            columnNumber: 21
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 139,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("ol", { className: "nl-composer-sections list-unstyled", "aria-label": strings.sections, children: sections.map((section, index) => {
        const isselected = section.id === state.selectedid;
        return /* @__PURE__ */ jsxDEV(
          "li",
          {
            "data-sectionid": section.id,
            "aria-current": isselected ? "true" : void 0,
            className: `nl-composer-section card mb-3${isselected ? " border-primary" : ""}`,
            children: [
              /* @__PURE__ */ jsxDEV("div", { className: "card-header d-flex flex-wrap align-items-center gap-2", children: [
                /* @__PURE__ */ jsxDEV(
                  "div",
                  {
                    className: "nl-composer-section-name flex-grow-1",
                    onClick: () => dispatch({ type: "select", id: section.id }),
                    children: [
                      /* @__PURE__ */ jsxDEV("span", { className: "badge bg-secondary me-2", children: section.typelabel }, void 0, false, {
                        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                        lineNumber: 169,
                        columnNumber: 41
                      }, this),
                      /* @__PURE__ */ jsxDEV("span", { children: section.summary }, void 0, false, {
                        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                        lineNumber: 170,
                        columnNumber: 41
                      }, this),
                      section.hasaudience && /* @__PURE__ */ jsxDEV("span", { className: "badge bg-info text-dark ms-2", children: strings.audience }, void 0, false, {
                        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                        lineNumber: 172,
                        columnNumber: 45
                      }, this)
                    ]
                  },
                  void 0,
                  true,
                  {
                    fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                    lineNumber: 165,
                    columnNumber: 37
                  },
                  this
                ),
                canedit && /* @__PURE__ */ jsxDEV(
                  SectionToolbar,
                  {
                    label: section.summary,
                    isFirst: index === 0,
                    isLast: index === sections.length - 1,
                    strings,
                    onEdit: () => edit(section.id),
                    onMoveUp: () => move(section.id, -1),
                    onMoveDown: () => move(section.id, 1),
                    onDuplicate: () => duplicate(section.id),
                    onRemove: () => remove(section.id)
                  },
                  void 0,
                  false,
                  {
                    fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                    lineNumber: 176,
                    columnNumber: 41
                  },
                  this
                )
              ] }, void 0, true, {
                fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                lineNumber: 164,
                columnNumber: 33
              }, this),
              /* @__PURE__ */ jsxDEV(
                SectionPreview,
                {
                  issueid,
                  sectionid: section.id,
                  title: `${strings.preview}: ${section.summary}`,
                  version: `${theme}-${versions[section.id] ?? 0}`,
                  height: PREVIEW_HEIGHTS[section.type] ?? 300
                },
                void 0,
                false,
                {
                  fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
                  lineNumber: 189,
                  columnNumber: 33
                },
                this
              )
            ]
          },
          section.id,
          true,
          {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 158,
            columnNumber: 29
          },
          this
        );
      }) }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 154,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
      lineNumber: 138,
      columnNumber: 13
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "col-lg-5", children: [
      canedit && /* @__PURE__ */ jsxDEV("div", { className: "nl-composer-palette mb-4", children: [
        /* @__PURE__ */ jsxDEV("div", { role: "group", "aria-label": strings.addsection, className: "mb-3", children: [
          /* @__PURE__ */ jsxDEV("div", { className: "fw-bold mb-2", "aria-hidden": "true", children: strings.addsection }, void 0, false, {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 205,
            columnNumber: 29
          }, this),
          /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-2", children: state.structure.types.map((type) => /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-outline-primary btn-sm",
              onClick: () => add(type.name),
              children: type.label
            },
            type.name,
            false,
            {
              fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
              lineNumber: 208,
              columnNumber: 37
            },
            this
          )) }, void 0, false, {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 206,
            columnNumber: 29
          }, this)
        ] }, void 0, true, {
          fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
          lineNumber: 204,
          columnNumber: 25
        }, this),
        /* @__PURE__ */ jsxDEV("div", { role: "group", "aria-label": strings.library, children: [
          /* @__PURE__ */ jsxDEV("div", { className: "fw-bold mb-2", "aria-hidden": "true", children: strings.library }, void 0, false, {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 220,
            columnNumber: 29
          }, this),
          library.length ? /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap gap-2", children: library.map((item) => /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-outline-secondary btn-sm",
              title: item.typelabel,
              onClick: () => insertFromLibrary(item.id),
              children: item.title
            },
            item.id,
            false,
            {
              fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
              lineNumber: 224,
              columnNumber: 41
            },
            this
          )) }, void 0, false, {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 222,
            columnNumber: 33
          }, this) : /* @__PURE__ */ jsxDEV("div", { className: "text-muted small", children: strings.libraryempty }, void 0, false, {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 236,
            columnNumber: 33
          }, this)
        ] }, void 0, true, {
          fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
          lineNumber: 219,
          columnNumber: 25
        }, this)
      ] }, void 0, true, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 203,
        columnNumber: 21
      }, this),
      /* @__PURE__ */ jsxDEV("div", { ref: panel, className: "nl-composer-panel", children: selected && canedit ? /* @__PURE__ */ jsxDEV("div", { className: "card", children: /* @__PURE__ */ jsxDEV("div", { className: "card-body", children: [
        /* @__PURE__ */ jsxDEV("h3", { className: "h5", children: `${selected.typelabel}: ${selected.summary}` }, void 0, false, {
          fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
          lineNumber: 245,
          columnNumber: 33
        }, this),
        /* @__PURE__ */ jsxDEV(
          VariantPicker,
          {
            legend: strings.layout,
            variants: selected.variants,
            value: selected.variant,
            onChange: (variant) => changeVariant(selected, variant)
          },
          void 0,
          false,
          {
            fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
            lineNumber: 246,
            columnNumber: 33
          },
          this
        ),
        /* @__PURE__ */ jsxDEV(SectionForm, { sectionid: selected.id, onSaved: updated }, selected.id, false, {
          fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
          lineNumber: 252,
          columnNumber: 33
        }, this)
      ] }, void 0, true, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 244,
        columnNumber: 29
      }, this) }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 243,
        columnNumber: 25
      }, this) : canedit && /* @__PURE__ */ jsxDEV("div", { className: "text-muted", children: strings.selectsection }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 256,
        columnNumber: 36
      }, this) }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
        lineNumber: 241,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
      lineNumber: 201,
      columnNumber: 13
    }, this)
  ] }, void 0, true, {
    fileName: "public/mod/newsletter/js/esm/src/Composer.tsx",
    lineNumber: 137,
    columnNumber: 9
  }, this);
}
__name(Composer, "Composer");
export {
  Composer as default
};
//# sourceMappingURL=Composer.dev.js.map
