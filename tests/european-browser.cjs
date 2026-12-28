const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const out=path.resolve('test-artifacts/site');fs.mkdirSync(out,{recursive:true});
 const cookieMeta=c=>({name:c.name,domain:c.domain,path:c.path,expires:c.expires,httpOnly:c.httpOnly,secure:c.secure,sameSite:c.sameSite,partitionKey:c.partitionKey??null});
 const tvHost=url=>{try{return /(^|\.)tradingview(?:-widget)?\.com$/i.test(new URL(url).hostname);}catch(e){return false;}};
 const routeName=url=>{const u=new URL(url);return u.origin+u.pathname;};
 function monitorProvider(page){
  const events=[],pending=[];
  page.on('response',response=>{
   if(!tvHost(response.url()))return;
   pending.push((async()=>{try{
    const headers=await response.headersArray();
    for(const h of headers.filter(h=>h.name.toLowerCase()==='set-cookie')){
     const name=h.value.split('=',1)[0].trim();
     if(/^[a-zA-Z0-9_.-]+$/.test(name))events.push({type:'set-cookie',url:routeName(response.url()),status:response.status(),name});
    }
   }catch(e){events.push({type:'header-unavailable',url:routeName(response.url())});}})());
  });
  return async()=>{await Promise.allSettled(pending);return events;};
 }
 async function assertProviderCookieIsolation(context,cookies,viewport,locale,kind){
  const domains=[...new Set(cookies.map(c=>c.domain.replace(/^\\./,'')))];
  for(const domain of domains){
   const names=cookies.filter(c=>c.domain.replace(/^\\./,'')===domain).map(c=>c.name);
   const probe=await context.newPage(),sent=[];
   try{
    await probe.route('https://'+domain+'/**',async route=>{
     const headers=await route.request().allHeaders();
     sent.push(headers.cookie||'');
     await route.abort();
    });
    await probe.goto('https://'+domain+'/',{waitUntil:'commit',timeout:10000}).catch(()=>{});
   }finally{await probe.close();}
   for(const name of names){
    assert.ok(sent.every(header=>!header.split(';').some(part=>part.trim().startsWith(name+'='))),
     'Credentialless provider cookie must not leak into a normal browsing context: '+name+' '+domain+' '+viewport+' '+locale+' '+kind);
   }
  }
 }
 async function compareIsolation(browser,origin,width,height,out){
  for(const variant of ['credentialless','opaque-sandbox','credentialless-opaque']){
   const context=await browser.newContext({viewport:{width,height}});
   const page=await context.newPage(),collect=monitorProvider(page);
   const loaded=new Set();page.on('response',r=>{if(r.ok()&&tvHost(r.url())&&new URL(r.url()).pathname.startsWith('/embed-widget/'))loaded.add(new URL(r.url()).pathname);});
   try{
    await context.route(origin+'/',async route=>{
     const response=await route.fetch();let html=await response.text();
     // Diagnostic-only transformation, never part of the public application.
     html=html.replace(/<iframe class="equity-frame"/g,'<iframe '+(variant.includes('credentialless')?'credentialless ':'')+'class="equity-frame"');
     if(variant.includes('opaque'))html=html.replace(/sandbox="allow-scripts allow-same-origin"/g,'sandbox="allow-scripts"');
     await route.fulfill({response,body:html});
    });
    await page.goto(origin+'/',{waitUntil:'domcontentloaded',timeout:30000});
    await page.locator('.market-strip').scrollIntoViewIfNeeded();
    await page.waitForTimeout(6000);
    const cookies=(await context.cookies()).filter(c=>tvHost('https://'+c.domain.replace(/^\./,''))).map(cookieMeta);
    const capabilities=await page.evaluate(()=>({credentialless:'credentialless' in HTMLIFrameElement.prototype,frames:[...document.querySelectorAll('iframe.equity-frame')].map(f=>({credentialless:f.credentialless===true,sandbox:f.getAttribute('sandbox')}))}));
    const frames=[];for(const frame of page.frames().filter(f=>tvHost(f.url()))){try{frames.push(await frame.evaluate(()=>({ephemeral:window.credentialless===true,textLength:(document.body?.innerText||'').length,storage:(()=>{try{return {cookieNames:document.cookie.split(';').filter(Boolean).map(c=>c.trim().split('=',1)[0]),localStorageAccessible:!!window.localStorage};}catch(e){return {blocked:true};}})()})));}catch(e){frames.push({unavailable:true});}}
    const result={variant,capabilities,loaded:[...loaded],cookies,events:await collect(),frames};
    console.log('Provider isolation diagnostic:',JSON.stringify(result));
    fs.writeFileSync(path.join(out,'provider-isolation-'+variant+'.json'),JSON.stringify(result,null,2));
    await page.screenshot({path:path.join(out,'provider-isolation-'+variant+'.png'),fullPage:true,animations:'disabled',timeout:15000});
   }catch(e){console.log('Provider isolation diagnostic failed:',variant,e.name);}
   finally{await context.close();}
  }
 }
 const routes=[['en','/market-overview'],['fr','/fr/apercu-marches'],['de','/de/marktuebersicht'],['nl','/nl/marktoverzicht']];
 async function assertPassiveTicker(page){
  const strip=page.locator('.equity-ticker-scroll');
  await strip.scrollIntoViewIfNeeded();
  const frame=strip.locator('.equity-frame');
  assert.equal(await frame.getAttribute('tabindex'),'-1');
  assert.equal(await frame.evaluate(el=>getComputedStyle(el).pointerEvents),'none');
  assert.equal(await frame.evaluate(el=>el.tabIndex),-1);
  assert.equal(await strip.evaluate(el=>el.tabIndex),0);
  const point=await strip.evaluate(el=>{const r=el.getBoundingClientRect(),f=el.querySelector('iframe').getBoundingClientRect();return {x:Math.max(1,Math.min(innerWidth-1,(r.left+f.left+Math.min(40,f.width/2))/2)),y:Math.max(1,Math.min(innerHeight-1,(r.top+f.top+Math.min(24,f.height/2))/2))};});
  assert.ok(await strip.evaluate((el,p)=>document.elementFromPoint(p.x,p.y)===el,point),'Ticker iframe must not receive pointer hits');
  const original=page.url(),count=page.context().pages().length;
  await page.mouse.move(point.x,point.y);
  assert.equal(await strip.evaluate(el=>getComputedStyle(el).cursor),'default');
  await page.mouse.click(point.x,point.y);
  assert.equal(page.url(),original,'Ticker must not navigate the host page');
  assert.equal(page.context().pages().length,count,'Ticker must not open a tab or popup');
  assert.ok(await strip.evaluate(el=>getComputedStyle(el).overflowX==='auto'));
 }
 async function assertNoExternalNavigation(page,selector){
  const frame=page.locator(selector);
  assert.equal(await frame.getAttribute('sandbox'),'allow-scripts allow-same-origin');
  assert.ok(await frame.evaluate(el=>el.hasAttribute('credentialless')),'Provider iframe must use an ephemeral credentialless context');
  const original=page.url();const count=page.context().pages().length;
  const popup=[];const onPopup=p=>popup.push(p);page.on('popup',onPopup);
  try{
   await page.frameLocator(selector).locator('#outside-popup').click();
   await page.frameLocator(selector).locator('#outside-top').click();
   await page.waitForTimeout(100);
   assert.equal(page.url(),original,'Widget must not navigate the host page');
   assert.equal(popup.length,0,'Widget must not open external popups');
   assert.equal(page.context().pages().length,count,'No new tabs');
  }finally{page.off('popup',onPopup);}
 }
 try{
  for(const [label,width,height] of [['desktop',1440,960],['mobile',390,844],['desktop-mode',980,900]]){
   const context=await browser.newContext({viewport:{width,height}});
   await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
   await context.route('https://www.tradingview-widget.com/embed-widget/**',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><style>body,p{margin:0}a{display:inline-block;margin-right:8px}</style><p id="ci-widget">Isolated embed layout fixture - no market quotes</p><a id="outside-popup" href="https://example.invalid/popup" target="_blank">External popup</a><a id="outside-top" href="https://example.invalid/top" target="_top">External navigation</a>'}));
   const page=await context.newPage();let externalRequests=0;page.on('request',r=>{if(r.url().startsWith('https://www.tradingview-widget.com/'))externalRequests++;});
   for(const [lang,marketPath] of routes){
    const root=lang==='en'?'/':'/'+lang+'/';
    assert.equal((await page.goto(origin+root)).status(),200);
    assert.equal(await page.locator('.hero iframe').count(),0);
    assert.equal(await page.locator('.hero .hero-art img[src="/assets/home/district.svg"]').count(),1);
    assert.ok(await page.locator('.hero-art img').evaluate(async el=>{await el.decode();return el.clientWidth>0&&el.clientHeight>0;}));
    assert.equal(await page.locator('.hero + .market-strip').count(),1);
    assert.equal(await page.locator('.market-overview .market-index .equity-frame').count(),1);
    assert.ok(await page.evaluate(()=>document.querySelector('.market-index').getBoundingClientRect().top>=document.querySelector('.market-strip').getBoundingClientRect().bottom));
    if(lang==='en'){
     await page.locator('#privacy-panel').waitFor();
     assert.equal(await page.locator('.equity-frame[src]').count(),2,'Both market frames exist before any choice');
     await page.frameLocator('.market-overview .market-index .equity-frame').locator('#ci-widget').waitFor();
     await page.locator('.market-strip').scrollIntoViewIfNeeded();
     await page.frameLocator('.market-strip .equity-frame').locator('#ci-widget').waitFor();
     assert.ok(externalRequests>=2,'Market frames actually request data before any choice');
     assert.ok(await page.locator('#privacy-panel').evaluate(el=>{const r=el.getBoundingClientRect();return Math.abs(r.bottom-innerHeight)<=2&&r.height<=innerHeight*.45+2&&r.width>=innerWidth-2;}),'Compact full-width bottom notice');
     assert.equal(await page.locator('dialog:modal').count(),0);
     await page.screenshot({path:path.join(out,'cookie-banner-'+label+'-'+lang+'.png'),animations:'disabled'});
     await page.locator('.site-header .brand').click();
     await page.locator('#privacy-panel').waitFor();
     assert.equal(await page.locator('.equity-frame[src]').count(),2,'Header works without accepting cookies');
     const rejection=page.waitForResponse(r=>r.url().endsWith('/privacy-preference')&&r.request().method()==='POST');
     await page.locator('[data-privacy-choice="reject"]').click();
     assert.equal((await rejection).status(),200);
     await page.locator('#privacy-panel').waitFor({state:'hidden'});
     assert.equal(await page.locator('.equity-frame[src]').count(),2,'Rejecting does not hide market data');
     await page.locator('.privacy-footer').click();
     assert.equal(await page.locator('dialog:modal').count(),0,'Preferences must be non-modal');
     assert.equal(await page.locator('#privacy-external').isChecked(),false);
     await page.locator('#privacy-external').check();
     const acceptance=page.waitForResponse(r=>r.url().endsWith('/privacy-preference')&&r.request().method()==='POST');
     await page.locator('[data-privacy-save]').click();
     assert.equal((await acceptance).status(),200);
     await page.locator('#privacy-dialog').waitFor({state:'hidden'});
    }
    assert.equal(await page.locator('#privacy-panel').isVisible(),false,'Choice persists across languages');
    assert.equal(await page.locator('.market-strip .equity-frame').count(),1);
    assert.equal(await page.locator('.hero .market-chart,.market-strip .market-chart').count(),0);
    assert.equal(await page.locator('.market-overview .market-chart').count(),3);
    const asset=await page.locator('link[href^="/assets/css/site.css?v="]').getAttribute('href');
    assert.match(asset,/\?v=[a-f0-9]{16}$/);
    assert.ok((await page.request.get(origin+asset)).ok());
    assert.ok(await page.locator('.market-overview .market-index .equity-frame').evaluate(el=>el.clientWidth>0&&Math.abs(el.getBoundingClientRect().width-el.parentElement.clientWidth)<=2&&el.clientHeight>=290),'Relocated index iframe must fill allocated area');
    assert.ok(await page.locator('.equity-ticker-scroll').evaluate(el=>el.querySelector('iframe').clientWidth>=900&&el.querySelector('iframe').clientHeight===62),'Ticker must not fall back to browser default 300x150');
    assert.ok(await page.locator('.market-strip').evaluate(el=>Math.abs(el.getBoundingClientRect().width-document.documentElement.clientWidth)<=2&&Math.abs(el.getBoundingClientRect().left)<=2),'Full viewport width ticker');
    const src=await page.locator('.market-strip iframe').getAttribute('src');
    const symbols=JSON.parse(decodeURIComponent(new URL(src).hash.slice(1))).symbols;
    assert.equal(symbols.length,40);assert.ok(symbols.every(s=>!s.proName.startsWith('CBOEEU:')));
    await page.frameLocator('.market-overview .market-index .equity-frame').locator('#ci-widget').waitFor();
    await page.frameLocator('.market-strip .equity-frame').locator('#ci-widget').waitFor();
    await assertNoExternalNavigation(page,'.market-overview .market-index .equity-frame');
    await assertPassiveTicker(page);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    assert.equal((await page.goto(origin+marketPath)).status(),200);
    await page.locator('.equity-widget-overview').scrollIntoViewIfNeeded();
    await page.frameLocator('.equity-widget-overview .equity-frame').locator('#ci-widget').waitFor();
    await assertNoExternalNavigation(page,'.equity-widget-overview .equity-frame');
    assert.equal(await page.locator('.market-chart').count(),0);
    assert.ok(!(await page.locator('main').innerText()).includes('EUR/USD'));
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
   }
   await page.locator('.privacy-footer').click();
   await page.locator('#privacy-external').uncheck();
   const withdrawal=page.waitForResponse(r=>r.url().endsWith('/privacy-preference')&&r.request().method()==='POST');
   await page.locator('[data-privacy-save]').click();
   assert.equal((await withdrawal).status(),200);
   await page.locator('#privacy-dialog').waitFor({state:'hidden'});
   assert.equal(await page.locator('.equity-frame[src]').count(),1,'Withdrawing cookie choice does not remove market overview');
   await page.reload();assert.equal(await page.locator('.equity-frame[src]').count(),1,'Market overview remains available after withdrawal');
   assert.equal(await page.locator('#privacy-panel').isVisible(),false,'Withdrawal choice persists');
   for(const [lang,privacy] of [['en','/privacy'],['fr','/fr/confidentialite'],['de','/de/datenschutz'],['nl','/nl/privacy']]){
    assert.equal((await page.goto(origin+privacy)).status(),200);
    assert.ok(await page.locator('.privacy-paper').count()>=8);
    await page.screenshot({path:path.join(out,'privacy-'+label+'-'+lang+'.png'),fullPage:true,animations:'disabled'});
    const privacyWidth=await page.evaluate(()=>{
     const root=document.documentElement;
     return {scroll:root.scrollWidth,viewport:root.clientWidth,overflow:[...document.querySelectorAll('main *')].filter(el=>el.getBoundingClientRect().right>root.clientWidth+2).slice(0,12).map(el=>({tag:el.tagName,cls:el.className,text:el.textContent.slice(0,80)}))};
    });
    assert.ok(privacyWidth.scroll<=privacyWidth.viewport+2,'Privacy viewport overflow '+label+' '+lang+' '+JSON.stringify(privacyWidth));
    assert.ok(await page.locator('.privacy-heading h1').evaluate(el=>el.scrollWidth<=el.clientWidth+2),'Localized heading must wrap within its own box '+label+' '+lang);
    await page.locator('.privacy-footer').click();
    await page.locator('#privacy-dialog').waitFor();
    await page.screenshot({path:path.join(out,'privacy-preferences-'+label+'-'+lang+'.png'),animations:'disabled'});
    await page.locator('[data-privacy-close]').click();
   }
   await context.close();
   const live=await browser.newContext({viewport:{width,height}});
   const actual=await live.newPage();
   const diagnostics=[];
   const collectProvider=monitorProvider(actual);
   actual.on('console',m=>{if(m.type()==='error')diagnostics.push(m.text().slice(0,250));});
   actual.on('pageerror',e=>diagnostics.push(e.message.slice(0,250)));
   try{
    for(const [lang,marketPath] of routes){
     for(const [url,kind,selector] of [[lang==='en'?'/':'/'+lang+'/','home','.market-overview .market-index .equity-frame'],[marketPath,'overview','.equity-widget-overview .equity-frame']]){
      const loaded=new Set();
      const record=r=>{if(r.ok()&&r.url().startsWith('https://www.tradingview-widget.com/embed-widget/'))loaded.add(new URL(r.url()).pathname);};
      actual.on('response',record);
      try{
       await actual.goto(origin+url,{waitUntil:'domcontentloaded'});
       await actual.locator('#privacy-panel').waitFor();
        assert.equal(await actual.locator('dialog:modal').count(),0);
        await actual.locator(selector).scrollIntoViewIfNeeded();
        if(kind==='home'){await actual.locator('.market-strip').scrollIntoViewIfNeeded();}
       const expected=kind==='home'?['/embed-widget/mini-symbol-overview/','/embed-widget/ticker-tape/']:['/embed-widget/market-overview/'];
       const deadline=Date.now()+40000;
       while(!expected.every(x=>loaded.has(x))&&Date.now()<deadline)await actual.waitForTimeout(250);
       assert.ok(expected.every(x=>loaded.has(x)),'Provider document load without cookie acceptance '+label+' '+lang+' '+kind);
       if(kind==='home'){
        const strip=actual.locator('.equity-ticker-scroll');
        await strip.scrollIntoViewIfNeeded();
        await assertPassiveTicker(actual);
        assert.ok(await strip.evaluate(el=>el.scrollWidth>=el.clientWidth&&el.querySelector('iframe').clientWidth>=900));
        await actual.waitForTimeout(4500);
        await strip.screenshot({path:path.join(out,'european-ticker-'+label+'-'+lang+'.png'),animations:'disabled',timeout:15000});
        assert.equal(await actual.locator('.market-overview .price-line').count(),3);
        assert.equal(await actual.locator('.market-overview .market-source').count(),3);
        // Chromium can omit an off-screen cross-origin frame from a full-page capture.
        // Record the index at its new location, with the cookie notice still untouched.
        await actual.locator(selector).evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}));
       }
       await actual.waitForTimeout(4500);
        if(kind==='home'){
         const index=actual.locator(selector);
         await actual.frameLocator(selector).locator('body').waitFor({state:'visible',timeout:15000});
         const png=await index.screenshot({path:path.join(out,'european-index-'+label+'-'+lang+'.png'),animations:'disabled',timeout:15000});
         // Check the actual captured pixels in a blank page, independent of the provider DOM.
         const viewer=await live.newPage();
         try{
          const contrast=await viewer.evaluate(async data=>{
           const image=new Image();
           image.src='data:image/png;base64,'+data;
           await image.decode();
           const canvas=document.createElement('canvas');
           canvas.width=image.width;canvas.height=image.height;
           const ctx=canvas.getContext('2d');
           ctx.drawImage(image,0,0);
           const pixels=ctx.getImageData(10,10,image.width-20,image.height-20).data;
           let low=255,high=0;
           for(let i=0;i<pixels.length;i+=4){
            const light=(pixels[i]+pixels[i+1]+pixels[i+2])/3;
            low=Math.min(low,light);high=Math.max(high,light);
           }
           return high-low;
          },png.toString('base64'));
          assert.ok(contrast>30,'Blank TradingView index capture '+label+' '+lang);
         }finally{await viewer.close();}
        }
        const providerCookies=(await live.cookies()).filter(c=>/tradingview/i.test(c.domain));
        if(providerCookies.length){
         const evidence={viewport:label,locale:lang,kind,cookies:providerCookies.map(cookieMeta),setCookieResponses:await collectProvider()};
         console.error('Provider credentialless-cookie evidence:',JSON.stringify(evidence));
         fs.writeFileSync(path.join(out,'provider-cookie-evidence-'+label+'-'+lang+'-'+kind+'.json'),JSON.stringify(evidence,null,2));
         await assertProviderCookieIsolation(live,providerCookies,label,lang,kind);
         await compareIsolation(browser,origin,width,height,out);
        }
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
  console.log('European equity browser acceptance passed: non-modal full-width cookie notice, navigation and market data before any choice, accept/reject/withdrawal independence, four languages, three viewport widths, actual provider document loads without TradingView cookies and three genuine ECB chart lines. Visual quote verification requires screenshot review.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
