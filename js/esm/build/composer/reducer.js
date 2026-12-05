/**
 * State of the mod_newsletter issue composer.
 *
 * @module     mod_newsletter/composer/reducer
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const c=t=>({structure:t,selectedid:null}),d=(t,e,s)=>{const u=t.indexOf(e),r=u+s;if(u<0||r<0||r>=t.length)return t;const n=[...t];return[n[u],n[r]]=[n[r],n[u]],n},m=(t,e)=>{if(e.length!==t.length||new Set(e).size!==e.length)return!1;const s=new Set(t.map(u=>u.id));return e.every(u=>s.has(u))},p=(t,e)=>{const s=t.structure.sections,u=(r,n=t.selectedid)=>({structure:{...t.structure,sections:r},selectedid:n});switch(e.type){case"load":return c(e.structure);case"select":return{...t,selectedid:e.id};case"add":{const r=[...s],n=e.position<0||e.position>r.length?r.length:e.position;return r.splice(n,0,e.section),u(r,e.section.id)}case"update":return u(s.map(r=>r.id===e.section.id?e.section:r));case"reorder":{if(!m(s,e.ids))return t;const r=new Map(s.map(n=>[n.id,n]));return u(e.ids.map(n=>r.get(n)))}case"remove":{const r=s.findIndex(o=>o.id===e.id);if(r<0)return t;const n=s.filter(o=>o.id!==e.id);let i=t.selectedid;if(i===e.id){const o=n[r]??n[r-1];i=o?o.id:null}return u(n,i)}case"theme":return{...t,structure:{...t.structure,theme:e.theme}};default:return t}};export{p as composerReducer,c as initialState,d as moveId};
