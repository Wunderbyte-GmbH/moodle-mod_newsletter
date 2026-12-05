import{useEffect as f,useRef as a}from"react";import{requireAsync as u}from"@moodle/lms/core/amd";import{showError as l}from"./notify";import{jsx as p}from"react/jsx-runtime";/**
 * The content and audience form of a section: a core dynamic form rendered by the server.
 *
 * @module     mod_newsletter/composer/SectionForm
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function d({sectionid:o,onSaved:t}){const r=a(null),m=a(t);return m.current=t,f(()=>{let i=!0;const s=n=>{n.load({sectionid:o}).catch(l)};return u("core_form/dynamicform").then(n=>{if(!i||!r.current)return null;const e=new n(r.current,"mod_newsletter\\form\\section_form");return e.addEventListener(e.events.FORM_SUBMITTED,c=>{c.preventDefault(),m.current(c.detail),s(e)}),s(e),e}).catch(l),()=>{i=!1}},[o]),p("div",{ref:r,"data-region":"section-form",className:"nl-composer-form"})}export{d as default};
