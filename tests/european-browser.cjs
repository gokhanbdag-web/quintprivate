const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const out=path.resolve('test-artifacts/site');fs.mkdirSync(out,{recursive:true});
 try{
  for(const [label,width,height] of [['desktop',1440,960],['mobile',390,844]]){
   const context=await browser.newContext({viewport:{width,height}});
   await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
   // Isolated placement fixture. Never supply invented market prices or pretend this is live.
   await context.route('https://s3.tradingview.com/external-embedding/**',route=>route.fulfill({status:200,contentType:'application/javascript',body:'document.querySelector(".tradingview-widget-container__widget").setAttribute("data-ci-widget-loaded","1");'}));
   const page=await context.newPage();
   for(const [lang,marketPath] of [['en','/market-overview'],['fr','/fr/apercu-marches'],['de','/de/marktuebersicht'],['nl','/nl/marktoverzicht']]){
    const root=lang==='en'?'/':'/'+lang+'/';
    assert.equal((await page.goto(origin+root)).status(),200);
    assert.equal(await page.locator('.hero .equity-frame').count(),1);
    assert.equal(await page.locator('.market-strip .equity-frame').count(),1);
    assert.equal(await page.locator('.hero .market-chart,.market-strip .market-chart').count(),0);
    assert.equal(await page.locator('.market-overview .market-chart').count(),3);
    await page.frameLocator('.hero .equity-frame').locator('[data-ci-widget-loaded="1"]').waitFor();
    await page.frameLocator('.market-strip .equity-frame').locator('[data-ci-widget-loaded="1"]').waitFor();
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    assert.equal((await page.goto(origin+marketPath)).status(),200);
    await page.locator('.equity-widget-overview').scrollIntoViewIfNeeded();
    await page.frameLocator('.equity-widget-overview .equity-frame').locator('[data-ci-widget-loaded="1"]').waitFor();
    assert.equal(await page.locator('.market-chart').count(),0);
    assert.ok(!(await page.locator('main').innerText()).includes('EUR/USD'));
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
   }
   await context.close();
  }
  // Real provider load check on the public presentation, no market-data extraction.
  const live=await browser.newContext({viewport:{width:1440,height:960}});
  const page=await live.newPage();
  const response=page.waitForResponse(r=>r.url().startsWith('https://s3.tradingview.com/external-embedding/embed-widget-market-overview.js')&&r.ok(),{timeout:35000});
  await page.goto(origin+'/market-overview');await page.locator('.equity-widget-overview').scrollIntoViewIfNeeded();
  await response;
  await page.frameLocator('.equity-widget-overview .equity-frame').locator('.tradingview-widget-container__widget iframe').waitFor({timeout:35000});
  await page.screenshot({path:path.join(out,'european-markets-live.png'),fullPage:true,animations:'disabled'});
  await live.close();
  console.log('European equity widget browser acceptance passed: four languages, desktop/mobile, isolated layout and real official embed loader and frame. Live quote values not extracted.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
