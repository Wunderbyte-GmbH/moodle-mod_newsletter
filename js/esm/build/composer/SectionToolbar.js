import{useState as f}from"react";import{jsx as n,jsxs as l}from"react/jsx-runtime";/**
 * The buttons of a section in the composer: edit, move, duplicate and remove after confirmation.
 *
 * @module     mod_newsletter/composer/SectionToolbar
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function p(o){const{label:r,isFirst:b,isLast:c,strings:t}=o,[m,i]=f(!1),s=a=>`${t[a]}: ${r}`;if(m)return l("div",{className:"nl-composer-toolbar d-flex flex-wrap align-items-center gap-2",role:"group","aria-label":s("remove"),children:[n("span",{children:t.removequestion}),n("button",{type:"button",className:"btn btn-sm btn-danger",onClick:()=>{i(!1),o.onRemove()},children:t.confirmremove}),n("button",{type:"button",className:"btn btn-sm btn-secondary",onClick:()=>i(!1),children:t.cancel})]});const e=(a,u,d,v=!1)=>n("button",{type:"button",className:"btn btn-sm btn-outline-secondary","aria-label":s(a),title:t[a],disabled:v,onClick:d,children:n("i",{className:`fa ${u}`,"aria-hidden":"true"})});return l("div",{className:"nl-composer-toolbar btn-group",role:"group","aria-label":r,children:[e("edit","fa-pen",o.onEdit),e("moveup","fa-arrow-up",o.onMoveUp,b),e("movedown","fa-arrow-down",o.onMoveDown,c),e("duplicate","fa-copy",o.onDuplicate),e("remove","fa-trash",()=>i(!0))]})}export{p as default};
