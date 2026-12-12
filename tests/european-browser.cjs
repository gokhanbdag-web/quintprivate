const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const out=path.resolve('test-artifacts/site');fs.mkdirSync(out,{recursive:true});
 const routes=[['en','/market-overview'],['fr','/fr/apercu-marches'],['de','/de/marktuebersicht'],['nl','/nl/marktoverzicht']];
 try{
  for(const [label,width,height] of [['desktop',1440,960],['mobile',390,844],['desktop-mode',980,900]]){
   const context=await browser.newContext({viewport:{width,height}});
   await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
   await context.route('https://www.tradingview-widget.com/embed-widget/**',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><p id="ci-widget">Isolated embed layout fixture - no market quotes</p>'}));
   const page=await context.newPage();
   for(const [lang,marketPath] of routes){
    const root=lang==='en'?'/':'/'+lang+'/';
    assert.equal((await page.goto(origin+root)).status(),200);
    assert.equal(await page.locator('.hero .equity-frame').count(),1);
    assert.equal(await page.locator('.equity-note').count(),0);
    assert.equal(await page.locator('section:has(.service-grid) .eyebrow').count(),0);
    assert.equal(await page.locator('section:has(.service-grid) h2').count(),1);
    assert.equal(await page.locator('.market-strip .equity-frame').count(),1);
    assert.equal(await page.locator('.hero .market-chart,.market-strip .market-chart').count(),0);
    assert.equal(await page.locator('.market-overview .market-chart').count(),3);
    const asset=await page.locator('link[href^="/assets/css/site.css?v="]').getAttribute('href');
    assert.match(asset,/\?v=[a-f0-9]{16}$/);
    assert.ok((await page.request.get(origin+asset)).ok());
    assert.ok(await page.locator('.hero .equity-frame').evaluate(el=>el.clientWidth>0&&Math.abs(el.getBoundingClientRect().width-el.parentElement.clientWidth)<=2&&el.clientHeight>=290),'Hero iframe must fill allocated area');
    assert.ok(await page.locator('.equity-ticker-scroll').evaluate(el=>el.querySelector('iframe').clientWidth>=900&&el.querySelector('iframe').clientHeight===62),'Ticker must not fall back to browser default 300x150');
    await page.frameLocator('.hero .equity-frame').locator('#ci-widget').waitFor();
    await page.frameLocator('.market-strip .equity-frame').locator('#ci-widget').waitFor();
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    assert.equal((await page.goto(origin+marketPath)).status(),200);
    await page.locator('.equity-widget-overview').scrollIntoViewIfNeeded();
    await page.frameLocator('.equity-widget-overview .equity-frame').locator('#ci-widget').waitFor();
    assert.equal(await page.locator('.market-chart').count(),0);
    assert.equal(await page.locator('.equity-note').count(),0);
    assert.ok(!(await page.locator('main').innerText()).includes('EUR/USD'));
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
   }
   await context.close();
   const live=await browser.newContext({viewport:{width,height}});
   const actual=await live.newPage();
   const diagnostics=[];
   actual.on('console',m=>{if(m.type()==='error')diagnostics.push(m.text().slice(0,250));});
   actual.on('pageerror',e=>diagnostics.push(e.message.slice(0,250)));
   try{
    for(const [lang,marketPath] of routes){
     for(const [url,kind,selector] of [[lang==='en'?'/':'/'+lang+'/','home','.hero .equity-frame'],[marketPath,'overview','.equity-widget-overview .equity-frame']]){
      const loaded=new Set();
      const record=r=>{if(r.ok()&&r.url().startsWith('https://www.tradingview-widget.com/embed-widget/'))loaded.add(new URL(r.url()).pathname);};
      actual.on('response',record);
      try{
       await actual.goto(origin+url,{waitUntil:'domcontentloaded'});
       await actual.locator(selector).scrollIntoViewIfNeeded();
       const expected=kind==='home'?['/embed-widget/mini-symbol-overview/','/embed-widget/ticker-tape/']:['/embed-widget/market-overview/'];
       const deadline=Date.now()+40000;
       while(!expected.every(x=>loaded.has(x))&&Date.now()<deadline)await actual.waitForTimeout(250);
       assert.ok(expected.every(x=>loaded.has(x)),'Provider document load '+label+' '+lang+' '+kind);
       if(kind==='home'){
        const strip=actual.locator('.equity-ticker-scroll');
        await strip.scrollIntoViewIfNeeded();
        assert.ok(await strip.evaluate(el=>el.scrollWidth>=el.clientWidth&&el.querySelector('iframe').clientWidth>=900));
        await actual.waitForTimeout(4500);
        await strip.screenshot({path:path.join(out,'european-ticker-'+label+'-'+lang+'.png'),animations:'disabled',timeout:15000});
        assert.equal(await actual.locator('.market-overview .price-line').count(),3);
        assert.equal(await actual.locator('.market-overview .market-source').count(),3);
        await actual.locator('.hero').scrollIntoViewIfNeeded();
       }
       await actual.waitForTimeout(4500);
       assert.ok(await actual.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
      }finally{
       await actual.screenshot({path:path.join(out,'european-live-'+label+'-'+lang+'-'+kind+'.png'),fullPage:true,animations:'disabled',timeout:15000}).catch(()=>{});
       actual.off('response',record);
      }
     }
    }
   }catch(e){console.error('Provider browser diagnostics:',diagnostics.slice(-12));throw e;}
   finally{await live.close();}
  }
  console.log('European equity browser acceptance passed: four languages, desktop/mobile, real external provider document loads, regular-width ticker and three genuine ECB chart lines. Visual quote verification requires screenshot review.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
