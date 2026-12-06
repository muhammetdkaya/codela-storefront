/* One physical touchpad gesture remains one stage even beyond 620ms. */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const http=require('node:http');
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const script=fs.readFileSync('theme/codela-storefront/assets/scripts/agency-stage-scroll.js','utf8');
const html='<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">'
 +'<style>html,body{padding:0;margin:0}.sf-agency-widget{height:100vh;box-sizing:border-box}</style></head><body class="home">'
 +'<main class="sf-content"><div class="codela-page-layout">'
 +'<div class="sf-agency-widget sf-agency-widget--studio">1</div>'
 +'<div class="sf-agency-widget sf-agency-widget--bento"><div data-agency-widget-track style="height:100%;width:100%">2</div></div>'
 +'<div class="sf-agency-widget sf-agency-widget--process">3</div>'
 +'</div></main><script src="/agency-stage-scroll.js"></script></body></html>';
(async()=>{
const server=http.createServer((req,res)=>{
 res.setHeader('Cache-Control','no-store');
 if(req.url==='/agency-stage-scroll.js'){res.setHeader('Content-Type','text/javascript');res.end(script);return;}
 res.setHeader('Content-Type','text/html');res.end(html);
});
await new Promise(done=>server.listen(0,'127.0.0.1',done));
const browser=await chromium.launch({headless:true});
try{
const page=await browser.newPage({viewport:{width:1100,height:700}});
await page.addInitScript(()=>{
 const native=window.scrollTo.bind(window);
 window.__stageCalls=[];
 window.scrollTo=(...args)=>{window.__stageCalls.push(args[0]);return native(...args)};
});
await page.goto('http://127.0.0.1:'+server.address().port+'/');
assert(await page.evaluate(()=>document.documentElement.classList.contains('sf-agency-stage-nav')));
const wheel=async(delta,interval,count)=>{
 await page.evaluate(async ({delta,interval,count})=>{
  for(let i=0;i<count;i++){
   document.body.dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:delta,deltaMode:0}));
   await new Promise(done=>setTimeout(done,interval));
  }
 },{delta,interval,count});
};
await wheel(55,25,60);
await page.waitForTimeout(350);
const first=await page.evaluate(()=>window.scrollY);
assert(first>=695&&first<=705,'Long momentum must stop at stage 2, got '+first);
assert.deepEqual(await page.evaluate(()=>window.__stageCalls),[{top:700,behavior:'smooth'}],'Exactly one native smooth scroll per wheel gesture');
await wheel(55,30,3);
await page.waitForFunction(()=>Math.abs(window.scrollY-1400)<=2 && !document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
const second=await page.evaluate(()=>window.scrollY);
assert(second>=1395&&second<=1405,'A new discrete gesture must reach stage 3: '+second);
await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
await page.waitForTimeout(300);
await wheel(12,0,1);
await page.waitForTimeout(320);
await wheel(12,0,1);
await page.waitForTimeout(100);
assert.equal(await page.evaluate(()=>window.scrollY),0,'Separated small wheel gestures do not aggregate');
await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
 await page.waitForTimeout(300);
 const touchResult=await page.evaluate(()=>{
   const fire=(type,y)=>{const e=new Event(type,{bubbles:true,cancelable:true});Object.defineProperty(e,'touches',{value:[{clientX:100,clientY:y}]});return document.body.dispatchEvent(e)};
   const before=window.__stageCalls.length;
   const allowed=[fire('touchstart',500),fire('touchmove',455),fire('touchmove',100),fire('touchend',100)];
   return {allowed,before,after:window.__stageCalls.length};
 });
 assert(touchResult.allowed.every(Boolean),'Touch input is never cancelled by the desktop wheel controller');
 assert.equal(touchResult.before,touchResult.after,'Touch never launches a second scripted scroll');
 const mobile=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
 await mobile.goto('http://127.0.0.1:'+server.address().port+'/');
 assert(await mobile.evaluate(()=>matchMedia('(hover: none) and (pointer: coarse)').matches),'Mobile touch fixture');
 assert.equal(await mobile.evaluate(()=>document.documentElement.classList.contains('sf-agency-stage-nav')),false,'Mobile uses native scrolling, not the wheel controller');
 await mobile.close();
 // Actual mouse wheel at an unchanged coordinate must work over a carousel/grid.
 await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
 await page.waitForTimeout(300);
 await page.mouse.move(500,300);
 await page.mouse.wheel(0,120);
 await page.waitForFunction(()=>Math.abs(window.scrollY-700)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 await page.waitForTimeout(150);
 await page.mouse.wheel(0,120);
 await page.waitForFunction(()=>Math.abs(window.scrollY-1400)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 // Trackpad-specific repro: the second swipe starts below the 18px
 // threshold after a short pause, then accelerates. The old lock swallowed it.
 await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
 await page.waitForTimeout(300);
 await page.evaluate(async()=>{
   const dispatch=delta=>document.elementFromPoint(500,300).dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:delta,deltaMode:0}));
   dispatch(35);
   for(let i=0;i<35;i++){await new Promise(r=>setTimeout(r,25));dispatch(24);}
 });
 await page.waitForFunction(()=>Math.abs(window.scrollY-700)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 await page.waitForTimeout(130);
 await page.evaluate(async()=>{
   for(const d of [2,4,7,11,17,24]) {
     document.elementFromPoint(500,300).dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:d,deltaMode:0}));
     await new Promise(r=>setTimeout(r,16));
   }
 });
 await page.waitForFunction(()=>Math.abs(window.scrollY-1400)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 // A continuous momentum tail can overlap a deliberate new gesture.
 await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
 await page.waitForTimeout(300);
 await page.evaluate(async()=>{
   const dispatch=delta=>document.elementFromPoint(500,300).dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:delta,deltaMode:0}));
   dispatch(40);
   for(let i=0;i<35;i++){await new Promise(r=>setTimeout(r,25));dispatch(20);}
   for(const d of [9,6,4,3,2,2,4,7,17,25]){await new Promise(r=>setTimeout(r,16));dispatch(d);}
 });
 await page.waitForFunction(()=>Math.abs(window.scrollY-1400)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 // Reverse direction from the bottom, keep the same pointer location,
 // and keep sending upward momentum after the top has already settled.
 await page.waitForTimeout(300);
 await page.evaluate(()=>{window.__stageCalls=[];});
 await wheel(-55,25,45);
 await page.waitForFunction(()=>Math.abs(window.scrollY-700)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 await page.waitForTimeout(130);
 await wheel(-55,25,45);
 await page.waitForFunction(()=>Math.abs(window.scrollY)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 const edge=await page.evaluate(async()=>{
   const dispatch=delta=>document.elementFromPoint(500,300).dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:delta,deltaMode:0}));
   await new Promise(r=>setTimeout(r,160));
   const consumed=[];
   for(const d of [-22,-9,-4,-2,2,3,-2]){consumed.push(!dispatch(d));await new Promise(r=>setTimeout(r,16));}
   return {consumed,top:window.scrollY,calls:window.__stageCalls};
 });
 assert(edge.consumed.every(Boolean),'Top edge must consume remaining momentum, even after a quiet gap');
 assert.equal(edge.top,0,'Top remains at zero');
 assert.deepEqual(edge.calls,[{top:700,behavior:'smooth'},{top:0,behavior:'smooth'}],'No redundant scroll at top');
 await page.waitForTimeout(150);
 await page.mouse.wheel(0,-120);
 await page.waitForTimeout(200);
 assert.equal(await page.evaluate(()=>window.scrollY),0,'Real upward wheel at top remains at zero');
 await page.waitForTimeout(150);
 await page.evaluate(async()=>{
   for(const d of [2,4,7,11,17]) {
     document.elementFromPoint(500,300).dispatchEvent(new WheelEvent('wheel',{bubbles:true,cancelable:true,deltaY:d,deltaMode:0}));
     await new Promise(r=>setTimeout(r,16));
   }
 });
 await page.waitForFunction(()=>Math.abs(window.scrollY-700)<=2&&!document.documentElement.classList.contains('sf-agency-stage-moving'),{},{timeout:2200});
 console.log('Agency wheel: momentum, gentle swipes, stationary pointer and reverse top boundary passed.');
await page.close();
}finally{await browser.close();await new Promise(done=>server.close(done));}
})().catch(e=>{console.error(e);process.exitCode=1});
