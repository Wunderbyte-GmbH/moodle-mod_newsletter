import{useEffect as h,useState as o}from"react";import{renderPreview as p}from"./repository";import{showError as d}from"./notify";import{jsx as g}from"react/jsx-runtime";/**
 * A server-rendered section or issue in a sandboxed frame. The frame runs no scripts; it keeps the
 * origin of the page, so images of the newsletter load with the user's login and the frame can be measured.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function v({issueid:r,sectionid:n,title:i,version:c,height:s}){const[m,l]=o(""),[a,u]=o(0),f=t=>{const e=t.currentTarget.contentDocument?.documentElement;e&&e.scrollHeight>0&&u(e.scrollHeight)};return h(()=>{let t=!0;return p(r,n,0).then(e=>(t&&l(e.html),e)).catch(d),()=>{t=!1}},[r,n,c]),g("iframe",{className:"nl-composer-preview d-block w-100 border-0",title:i,sandbox:"allow-same-origin",srcDoc:m,onLoad:f,style:{height:a||s}})}export{v as default};
