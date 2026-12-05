import{useEffect as f,useState as l}from"react";import{renderPreview as a}from"./repository";import{showError as p}from"./notify";import{jsx as h}from"react/jsx-runtime";/**
 * A server-rendered section or issue in a sandboxed frame: no scripts, no access to the page.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function u({issueid:e,sectionid:r,title:i,version:n,height:s}){const[c,m]=l("");return f(()=>{let t=!0;return a(e,r,0).then(o=>(t&&m(o.html),o)).catch(p),()=>{t=!1}},[e,r,n]),h("iframe",{className:"nl-composer-preview d-block w-100 border-0",title:i,sandbox:"",srcDoc:c,style:{height:s}})}export{u as default};
