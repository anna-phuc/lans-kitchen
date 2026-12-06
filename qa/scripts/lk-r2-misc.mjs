import { chromium } from '@playwright/test';
const O='../sites/lans-kitchen/qa/qc-r2/';
const b = await chromium.launch({ channel: 'chrome' });
for (const w of [375,1280]) {
  const p = await (await b.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce' })).newPage();
  await p.goto('http://localhost:8884/', {waitUntil:'load'});
  console.log(w,'brand', await p.evaluate(()=>Math.round(document.querySelector('a.brand').getBoundingClientRect().height)));
  await p.goto('http://localhost:8884/?s=pho', {waitUntil:'load'});
  console.log(w,'search links', await p.evaluate(()=>[...document.querySelectorAll('.card-body h2 a')].map(a=>Math.round(a.getBoundingClientRect().height))));
}
const p = await (await b.newContext({ viewport: { width: 375, height: 800 }, reducedMotion: 'reduce' })).newPage();
await p.goto('http://localhost:8884/menu/', {waitUntil:'load'});
await p.screenshot({path:O+'menu-top-375.png'});
const dish = p.locator('.dish-head').filter({hasText:'Bún chả'}).first();
await dish.scrollIntoViewIfNeeded();
await p.screenshot({path:O+'menu-dish-375.png'});
const chips = await p.evaluate(()=>{const c=document.querySelector('.chips, .menu-chips, nav.chips');return c?{sw:c.scrollWidth,cw:c.clientWidth,bg:getComputedStyle(c).backgroundImage.slice(0,80)}:null});
console.log('chips',chips);
const reqs=[]; p.on('request',r=>/openstreetmap/.test(r.url())&&reqs.push(r.url()));
await p.goto('http://localhost:8884/contact/', {waitUntil:'networkidle'});
console.log('osm before click', reqs.length, 'btn', await p.locator('[data-map-load]').count());
const p2 = await (await b.newContext({ viewport: { width: 768, height: 800 }, reducedMotion: 'reduce' })).newPage();
await p2.goto('http://localhost:8884/', {waitUntil:'load'});
await p2.locator('text=What guests say').scrollIntoViewIfNeeded();
await p2.screenshot({path:O+'home-testimonials-768.png'});
await b.close();
