/** Native Codela shell contract after retiring Glisse from WordPress.
 * This guards the production asset path, not merely a stub/theme-toggle.
 */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const read=p=>fs.readFileSync(p,'utf8');
const theme='theme/codela-storefront';
const php=read(theme+'/functions.php');
const css=read(theme+'/assets/styles/components.css');
const nav=read(theme+'/assets/styles/navigation.css');
const dock=read(theme+'/assets/scripts/dock-controller.js');
const overlay=read(theme+'/assets/scripts/overlay-controller.js');
const deploy=read('.github/workflows/deploy.yml');
const release=read('.github/workflows/release.yml');
assert.doesNotMatch(php, /codela-storefront-glisse|glisse-bridge|Glisse/i);
assert.doesNotMatch(deploy, /build-glisse|glisse@0\.5\.0|glisse-shell/i);
assert.doesNotMatch(release, /build-glisse|glisse@0\.5\.0|glisse-shell/i);
for(const file of [
  'scripts/build-glisse.mjs','scripts/glisse-bridge.jsx',
  'scripts/glisse-wp-react.js','scripts/glisse-wp-jsx-runtime.js',
  theme+'/assets/styles/glisse-bridge.css',
  theme+'/assets/scripts/glisse-bridge.js',
  'tests/glisse-shell.cjs','tests/glisse-shell-browser.cjs'
]){
  assert(!fs.existsSync(file), 'Legacy Glisse implementation must be absent: '+file);
}
assert.match(css,/\.sf-shell \.sf-ui-surface/,'Native glass surface remains in the UI Kit');
assert.match(css,/backdrop-filter:blur\(/,'Original native glass blur remains supported');
assert.match(nav,/\.sf-mobile-dock/,'Four-tab native dock retains its styling');
assert.match(dock,/sf-dock-item/,'Native dock interactions remain in the controller');
assert.match(overlay,/showModal\(/,'Menu stays a native accessible dialog');
assert.match(overlay,/finishClose\(/,'The native menu keeps its synchronous close');
const agencyCSS=read(theme+'/assets/styles/agency.css');
assert.match(agencyCSS,/\.sf-agency-widget--minimal \.sf-agency-minimal-hero::after\s*\{/);
assert.match(agencyCSS,/filter:none/);
assert.match(agencyCSS,/\.sf-agency-widget--services \.sf-agency-glass-info/);

// Agency pages share an actual document canvas; the viewport contract follows
// the native header/dock mode and scopes native snap to the touch homepage.
assert.match(agencyCSS,/html:has\(body:not\(\.sf-agency-mixed\) \.sf-content :is\(/,'Agency canvas colors html overscroll');
assert.match(agencyCSS,/body:not\(\.sf-agency-mixed\):has\(\.sf-content :is\(/,'Agency canvas is conditional on real widgets');
assert.match(agencyCSS,/--sf-agency-screen-block:calc\(100dvh/,'Stages use the dynamic usable screen');
assert.match(agencyCSS,/\.sf-shell\.has-mobile-dock/,'Only enabled dock reserves bottom clearance');
assert.match(agencyCSS,/body:not\(\.sf-agency-mixed\):has\(\.sf-content :is\([\s\S]*?\)\)\{padding-bottom:0!important\}/,'No generic dock body-strip on Agency');
assert.match(agencyCSS,/@media\(max-width:739px\) and \(max-height:700px\)/,'Short phones can scroll tall Studio content');
// Mandatory snap is permitted only for the owner-approved, native touch homepage.
const touchSnap= /@supports\s*\(scroll-snap-type:y mandatory\)\s*and\s*\(scroll-snap-stop:always\)\s*\{\s*@media\(hover:none\) and \(pointer:coarse\) and \(prefers-reduced-motion:no-preference\)\s*\{\s*html:has\(body\.home:not\(\.sf-agency-mixed\) \.codela-page-layout > \.sf-agency-widget--studio \+ \.sf-agency-widget--bento\)\s*\{\s*scroll-snap-type:y mandatory;\s*scroll-behavior:auto;\s*\}/;
assert.match(agencyCSS,touchSnap,'Native touch snap remains scoped to the Agency homepage');
assert.doesNotMatch(agencyCSS.replace(touchSnap,''),/scroll-snap-type:\s*y\s+mandatory/,'No mandatory snap outside the approved touch homepage scope');
assert.match(agencyCSS,/@media\(prefers-reduced-motion:reduce\)\s*\{\s*html:has\(body\.home:not\(\.sf-agency-mixed\) \.codela-page-layout > \.sf-agency-widget--studio \+ \.sf-agency-widget--bento\)\s*\{\s*scroll-snap-type:none;/,'Reduced motion keeps snapping disabled');

console.log('Native Codela shell, no Glisse runtime and mobile Agency compositor contracts passed');


 // Optional search restoration must never abort the shared shell startup.
const entry=read(theme+'/assets/storefront.js');
const restoreStart=entry.indexOf('    function restoreSearchReturn() {');
const restoreEnd=entry.indexOf('    restoreSearchReturn();',restoreStart);
assert(restoreStart>=0&&restoreEnd>restoreStart);
const vm=require('node:vm');
function restoreCase({record=null,blocked=false,agency=false,commerce=true,mobile=true}={}){
  let cleared=0,opened=0,restored=0;
  const sandbox={
    URL,Date,location:new URL('https://store.test/shop/?a=1'),
    config:()=>({commerce}),
    document:{querySelector:()=>agency?{}:null},
    window:{matchMedia:()=>({matches:mobile}),scrollTo(){}},
    sessionStorage:{getItem(){if(blocked)throw Error('blocked');return record;},
      removeItem(){if(blocked)throw Error('blocked');cleared++;}},
    overlay:{open(){opened++;}},searchFeature:{restore(){restored++;}}
  };
  vm.runInNewContext(entry.slice(restoreStart,restoreEnd)+'\nrestoreSearchReturn();',sandbox);
  return {cleared,opened,restored};
}
const valid=JSON.stringify({url:'https://store.test/shop/?utm_source=test&a=1',time:Date.now(),pageScroll:0});
assert.deepEqual(restoreCase({record:valid}),{cleared:1,opened:1,restored:1});
for(const options of [
  {blocked:true},{blocked:true,agency:true},{record:'bad json'},
  {record:JSON.stringify({url:'http://[',time:Date.now()})},
  {record:JSON.stringify({url:'https://other.test/shop/?a=1',time:Date.now()})},
  {record:JSON.stringify({url:'https://store.test/shop/?a=1'})},
  {record:JSON.stringify({url:'https://store.test/shop/?a=1',time:Date.now()+60000})},
  {record:valid,agency:true},{record:valid,commerce:false},{record:valid,mobile:false}
]){
  const result=restoreCase(options);
  assert.equal(result.opened,0,JSON.stringify(options));
  assert.equal(result.restored,0,JSON.stringify(options));
}
assert.deepEqual(restoreCase({record:JSON.stringify({url:'https://store.test/other/',time:Date.now()})}),{cleared:0,opened:0,restored:0});

assert.match(entry,/if \(agencyProfile && !commerceSurface\) cartFeature\.bind\(\{eager: false\}\);\s*else cartFeature\.bind\(\);/);
const continuity=read(theme+'/assets/scripts/document-continuity.js');
const listStart=continuity.indexOf('    function restoreListScroll() {');
const listEnd=continuity.indexOf("    document.addEventListener('DOMContentLoaded', updateBackLink);",listStart);
assert(listStart>=0&&listEnd>listStart);
for (const record of ['bad json', JSON.stringify({url:'https://store.test/',time:Date.now()+60000}),JSON.stringify({url:'https://store.test/'})]) {
 let cleared=0;
 vm.runInNewContext(continuity.slice(listStart,listEnd)+'\nrestoreListScroll();',{
 Date,location:{href:'https://store.test/'},normalise:v=>v,
 scrollRestoreKey:'test',sessionStorage:{getItem:()=>record,removeItem:()=>cleared++},
 requestAnimationFrame(){throw Error('Invalid record must not scroll');}
 });
 assert.equal(cleared,1);
}
vm.runInNewContext(continuity.slice(listStart,listEnd)+'\nrestoreListScroll();',{
 scrollRestoreKey:'test',sessionStorage:{getItem(){throw Error('blocked');},removeItem(){throw Error('blocked');}}
});

// With Woo disabled, the same shell has no commerce runtime or requests.
const disabled = read(theme+'/assets/scripts/commerce-disabled.js');
const inactive = vm.runInNewContext(disabled.replace(/export function /g,'function ')+'\n({search:createSearchController(),cart:createCartController()})');
for(const name of ['bind','cancel','start','retry','restore','syncControls']) inactive.search[name]();
for(const name of ['bind','refresh','change','invalidate','syncPage','unmountPage','focusPage']) inactive.cart[name]();
assert.equal(inactive.cart.getData(),null);
assert.equal(inactive.cart.isPageActive(),false);
assert.doesNotMatch(disabled,/\b(?:import|fetch|addEventListener|sessionStorage|localStorage|document|window)\b/);
const unavailableStart=overlay.indexOf('    function open(name, event) {');
const unavailableEnd=overlay.indexOf('        const debugStart',unavailableStart);
assert(unavailableStart>=0&&unavailableEnd>unavailableStart);
for(const name of ['cart','search','filters']) {
 let prevented=0;
 vm.runInNewContext(overlay.slice(unavailableStart,unavailableEnd)+'\nthrow Error("Commerce panel must not open");\n}\nopen(name,event);',{
   name,config:()=>({commerce:false}),event:{preventDefault(){prevented++;}}
 });
 assert.equal(prevented,1);
}
