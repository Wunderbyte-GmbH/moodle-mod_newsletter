var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * State of the mod_newsletter issue composer.
 *
 * @module     mod_newsletter/composer/reducer
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const initialState = /* @__PURE__ */ __name((structure) => ({ structure, selectedid: null }), "initialState");
const moveId = /* @__PURE__ */ __name((ids, id, delta) => {
  const index = ids.indexOf(id);
  const target = index + delta;
  if (index < 0 || target < 0 || target >= ids.length) {
    return ids;
  }
  const moved = [...ids];
  [moved[index], moved[target]] = [moved[target], moved[index]];
  return moved;
}, "moveId");
const isPermutation = /* @__PURE__ */ __name((sections, ids) => {
  if (ids.length !== sections.length || new Set(ids).size !== ids.length) {
    return false;
  }
  const known = new Set(sections.map((section) => section.id));
  return ids.every((id) => known.has(id));
}, "isPermutation");
const composerReducer = /* @__PURE__ */ __name((state, action) => {
  const sections = state.structure.sections;
  const withSections = /* @__PURE__ */ __name((next, selectedid = state.selectedid) => ({
    structure: { ...state.structure, sections: next },
    selectedid
  }), "withSections");
  switch (action.type) {
    case "load":
      return initialState(action.structure);
    case "select":
      return { ...state, selectedid: action.id };
    case "add": {
      const next = [...sections];
      const position = action.position < 0 || action.position > next.length ? next.length : action.position;
      next.splice(position, 0, action.section);
      return withSections(next, action.section.id);
    }
    case "update":
      return withSections(sections.map((section) => section.id === action.section.id ? action.section : section));
    case "reorder": {
      if (!isPermutation(sections, action.ids)) {
        return state;
      }
      const byid = new Map(sections.map((section) => [section.id, section]));
      return withSections(action.ids.map((id) => byid.get(id)));
    }
    case "remove": {
      const index = sections.findIndex((section) => section.id === action.id);
      if (index < 0) {
        return state;
      }
      const next = sections.filter((section) => section.id !== action.id);
      let selectedid = state.selectedid;
      if (selectedid === action.id) {
        const neighbour = next[index] ?? next[index - 1];
        selectedid = neighbour ? neighbour.id : null;
      }
      return withSections(next, selectedid);
    }
    case "theme":
      return { ...state, structure: { ...state.structure, theme: action.theme } };
    default:
      return state;
  }
}, "composerReducer");
export {
  composerReducer,
  initialState,
  moveId
};
//# sourceMappingURL=reducer.dev.js.map
