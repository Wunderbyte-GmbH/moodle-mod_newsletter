var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Web service calls of the mod_newsletter composer and preview.
 *
 * @module     mod_newsletter/composer/repository
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fetchOne } from "@moodle/lms/core/ajax";
const call = /* @__PURE__ */ __name((name, args) => fetchOne({ methodname: `mod_newsletter_${name}`, args }), "call");
const getIssueStructure = /* @__PURE__ */ __name((issueid) => call("get_issue_structure", { issueid }), "getIssueStructure");
const addSection = /* @__PURE__ */ __name((issueid, type, position, variant) => call("add_section", { issueid, type, position, variant }), "addSection");
const updateSectionLayout = /* @__PURE__ */ __name((sectionid, variant, userfilter) => call("update_section_layout", { sectionid, variant, userfilter }), "updateSectionLayout");
const reorderSections = /* @__PURE__ */ __name((issueid, sectionids) => call("reorder_sections", { issueid, sectionids }), "reorderSections");
const duplicateSection = /* @__PURE__ */ __name((sectionid) => call("duplicate_section", { sectionid }), "duplicateSection");
const deleteSection = /* @__PURE__ */ __name((sectionid) => call("delete_section", { sectionid }), "deleteSection");
const insertLibrarySection = /* @__PURE__ */ __name((issueid, librarysectionid, position) => call("insert_library_section", { issueid, librarysectionid, position }), "insertLibrarySection");
const setIssueStyle = /* @__PURE__ */ __name((issueid, theme) => call("set_issue_style", { issueid, theme }), "setIssueStyle");
const renderPreview = /* @__PURE__ */ __name((issueid, sectionid, userid) => call("render_preview", { issueid, sectionid, userid }), "renderPreview");
const sendTestMail = /* @__PURE__ */ __name((issueid) => call("send_test_mail", { issueid }), "sendTestMail");
export {
  addSection,
  deleteSection,
  duplicateSection,
  getIssueStructure,
  insertLibrarySection,
  renderPreview,
  reorderSections,
  sendTestMail,
  setIssueStyle,
  updateSectionLayout
};
//# sourceMappingURL=repository.dev.js.map
