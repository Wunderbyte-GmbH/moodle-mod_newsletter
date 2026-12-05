import{useId as o}from"react";import{jsx as a,jsxs as n}from"react/jsx-runtime";/**
 * Choice of the layout variant of a section, as a radio group.
 *
 * @module     mod_newsletter/composer/VariantPicker
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function c({legend:s,variants:l,value:t,onChange:d}){const i=o();return l.length<2?null:n("fieldset",{className:"nl-composer-variants mb-3",children:[a("legend",{className:"fs-6 fw-bold",children:s}),a("div",{className:"d-flex flex-wrap gap-3",children:l.map(e=>{const r=`${i}-${e.id}`;return n("div",{className:"form-check",children:[a("input",{className:"form-check-input",type:"radio",id:r,name:i,value:e.id,checked:e.id===t,onChange:()=>d(e.id)}),a("label",{className:"form-check-label",htmlFor:r,children:e.label})]},e.id)})})]})}export{c as default};
