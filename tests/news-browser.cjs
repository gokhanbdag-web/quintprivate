const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {headerSnapshot}=require('./shared-header.cjs');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const out=path.resolve('test-artifacts/news');fs.mkdirSync(out,{recursive:true});
 try{
  for(const [label,width,height] of [['desktop',1440,960],['mobile',390,844]]){
   const context=await browser.newContext({viewport:{width,height}});
   await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
   const page=await context.newPage();
   const response=await page.goto(origin+'/market-news');
   if(await page.locator('#privacy-panel').isVisible()){await page.locator('[data-privacy-choice="reject"]').click();await page.locator('#privacy-panel').waitFor({state:'hidden'});}assert.equal(response.status(),200);
   assert.ok(await page.locator('.news-card').count()>0);
   assert.ok(await page.locator('.news-card h3').evaluateAll(nodes=>nodes.every(n=>n.textContent.trim().length<=110)));
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
   const header=await headerSnapshot(page,width);
   await page.screenshot({path:path.join(out,label+'-list.png'),fullPage:true,animations:'disabled'});
   const detail=await page.goto(origin+'/news/market-update');assert.equal(detail.status(),200);
   assert.equal(await page.locator('.article-paper').count(),1);
   assert.deepEqual(await headerSnapshot(page,width),header,'News detail must use the same public header as its listing');
   assert.equal(await page.locator('.article-source a').count(),1);
   assert.ok((await page.locator('.article-heading h1').innerText()).length<=110);
   assert.ok((await page.locator('.article-original-title').innerText()).length>110);
   assert.ok(await page.locator('.article-heading h1').evaluate(n=>parseFloat(getComputedStyle(n).fontSize)<=36.1));
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
   await page.screenshot({path:path.join(out,label+'-detail.png'),fullPage:true,animations:'disabled'});
   await context.close();
  }
 }finally{await browser.close();}
 console.log('News list and detail desktop/mobile acceptance passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});
