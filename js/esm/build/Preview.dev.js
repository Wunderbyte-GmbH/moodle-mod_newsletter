var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The preview page of a section issue: desktop, mobile or plain text, as one recipient gets it.
 *
 * Mounted through data-react-component="@moodle/lms/mod_newsletter/Preview".
 *
 * @module     mod_newsletter/Preview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useState } from "react";
import { renderPreview, sendTestMail } from "./composer/repository";
import { showError, showToast } from "./composer/notify";
function Preview({ issueid, users, userid, strings }) {
  const [mode, setMode] = useState("desktop");
  const [user, setUser] = useState(userid);
  const [result, setResult] = useState(null);
  const [sending, setSending] = useState(false);
  const userselect = useId();
  useEffect(() => {
    let active = true;
    renderPreview(issueid, 0, user).then((rendered) => {
      if (active) {
        setResult(rendered);
      }
      return rendered;
    }).catch(showError);
    return () => {
      active = false;
    };
  }, [issueid, user]);
  const send = /* @__PURE__ */ __name(() => {
    setSending(true);
    sendTestMail(issueid).then(() => showToast(strings.testmailsent)).catch(showError).finally(() => setSending(false));
  }, "send");
  return /* @__PURE__ */ jsxDEV("div", { className: "nl-preview", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "d-flex flex-wrap align-items-end gap-3 mb-3", children: [
      /* @__PURE__ */ jsxDEV("div", { children: [
        /* @__PURE__ */ jsxDEV("label", { className: "form-label", htmlFor: userselect, children: strings.previewas }, void 0, false, {
          fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
          lineNumber: 81,
          columnNumber: 21
        }, this),
        /* @__PURE__ */ jsxDEV(
          "select",
          {
            id: userselect,
            className: "form-select",
            value: user,
            onChange: (event) => setUser(Number(event.target.value)),
            children: users.map((option) => /* @__PURE__ */ jsxDEV("option", { value: option.id, children: option.name }, option.id, false, {
              fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
              lineNumber: 88,
              columnNumber: 46
            }, this))
          },
          void 0,
          false,
          {
            fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
            lineNumber: 82,
            columnNumber: 21
          },
          this
        )
      ] }, void 0, true, {
        fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
        lineNumber: 80,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("div", { className: "btn-group", role: "group", "aria-label": strings.preview, children: ["desktop", "mobile", "plaintext"].map((option) => /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: `btn ${mode === option ? "btn-primary" : "btn-outline-primary"}`,
          "aria-pressed": mode === option,
          onClick: () => setMode(option),
          children: strings[option]
        },
        option,
        false,
        {
          fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
          lineNumber: 93,
          columnNumber: 25
        },
        this
      )) }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
        lineNumber: 91,
        columnNumber: 17
      }, this),
      /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary", disabled: sending, onClick: send, children: strings.sendtestmail }, void 0, false, {
        fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
        lineNumber: 104,
        columnNumber: 17
      }, this)
    ] }, void 0, true, {
      fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
      lineNumber: 79,
      columnNumber: 13
    }, this),
    mode === "plaintext" ? /* @__PURE__ */ jsxDEV(
      "pre",
      {
        "data-region": "preview-text",
        className: "nl-preview-text border rounded p-3 bg-light",
        style: { whiteSpace: "pre-wrap" },
        children: result?.text ?? ""
      },
      void 0,
      false,
      {
        fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
        lineNumber: 109,
        columnNumber: 17
      },
      this
    ) : /* @__PURE__ */ jsxDEV(
      "iframe",
      {
        name: "nl-preview",
        title: strings.preview,
        sandbox: "allow-same-origin",
        srcDoc: result?.html ?? "",
        className: "nl-preview-frame d-block border rounded mx-auto",
        style: { width: mode === "mobile" ? 375 : "100%", height: "75vh" }
      },
      void 0,
      false,
      {
        fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
        lineNumber: 117,
        columnNumber: 17
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/mod/newsletter/js/esm/src/Preview.tsx",
    lineNumber: 78,
    columnNumber: 9
  }, this);
}
__name(Preview, "Preview");
export {
  Preview as default
};
//# sourceMappingURL=Preview.dev.js.map
