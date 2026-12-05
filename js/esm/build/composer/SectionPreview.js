import{useEffect as a,useRef as M,useState as r}from"react";import{renderPreview as S}from"./repository";import{showError as E}from"./notify";import{jsx as f}from"react/jsx-runtime";/**
 * A server-rendered section or issue in a sandboxed frame. The frame runs no scripts; it keeps the
 * origin of the page, so images of the newsletter load with the user's login and the frame can be measured.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const m=640;function P({issueid:o,sectionid:i,title:h,version:d,height:u}){const[v,b]=r(""),[p,g]=r(0),[n,w]=r(1),s=M(null),y=e=>{const t=e.currentTarget.contentDocument?.body,l=t?Math.ceil(t.getBoundingClientRect().height):0;l>0&&g(l)};a(()=>{const e=s.current;if(!e||typeof ResizeObserver>"u")return;const t=new ResizeObserver(()=>{w(Math.min(1,e.clientWidth/m)||1)});return t.observe(e),()=>t.disconnect()},[]),a(()=>{let e=!0;return S(o,i,0).then(t=>(e&&b(t.html),t)).catch(E),()=>{e=!1}},[o,i,d]);const c=p||u;return f("div",{ref:s,className:"nl-composer-preview-box overflow-hidden",style:{height:Math.ceil(c*n)},children:f("iframe",{className:"nl-composer-preview d-block border-0",title:h,sandbox:"allow-same-origin",srcDoc:v,onLoad:y,style:{width:n<1?m:"100%",height:c,transform:n<1?`scale(${n})`:void 0,transformOrigin:"top left"}})})}export{P as default};
