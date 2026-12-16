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
   const page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
   for(const lang of ['en','fr','de','nl']){
    const root=lang==='en'?'/':'/'+lang+'/';
    const response=await page.goto(origin+root);assert.equal(response.status(),200);
    assert.equal(await page.locator('html').getAttribute('lang'),lang==='nl'?'nl-BE':lang);
    assert.equal(await page.locator('.site-header .brand-wordmark').innerText(),'Quint Private Equity');
    assert.equal(await page.locator('.site-header .brand-mark').count(),0);
    assert.equal(await page.locator('.site-footer .brand-wordmark').innerText(),'Quint Private Equity');
    assert.equal(await page.locator('.site-footer .brand-mark').count(),0);
    assert.equal(await page.locator('.news-card').count(),0);
    assert.equal(await page.locator('.news-empty').count(),1);
    assert.equal(await page.locator('meta[name=robots]').getAttribute('content'),'noindex, nofollow');
    assert.equal(await page.locator('.service-card').count(),6);
    assert.equal(await page.locator('.market-overview .market-chart').count(),3);
    assert.equal(await page.locator('.price-line').count(),0);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    await page.screenshot({path:path.join(out,label+'-home-'+lang+'.png'),fullPage:true,animations:'disabled'});
    if(lang==='en'){
     await page.locator('.language-menu summary').click();
     await page.locator('.language-menu a[lang="nl-BE"]').click();
     await page.waitForURL(origin+'/nl/');
     assert.equal(await page.locator('html').getAttribute('lang'),'nl-BE');
    }
    const contact=lang==='de'?'/de/kontakt':(lang==='en'?'/contact':'/'+lang+'/contact');
    const contactResponse=await page.goto(origin+contact);assert.equal(contactResponse.status(),200);
    assert.equal(await page.locator('.contact-card').count(),2);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    await page.screenshot({path:path.join(out,label+'-contact-'+lang+'.png'),fullPage:true,animations:'disabled'});
   }
   await page.goto(origin+'/contact');
   await page.locator('#contact-name').fill('CI browser visitor');
   await page.locator('#contact-email').fill('visitor@example.test');
   await page.locator('#contact-message').fill('Isolated CI form test');
   await page.locator('#contact input[name=consent]').check();
   await Promise.all([page.waitForURL(origin+'/contact#contact'),page.locator('#contact button[type=submit]').click()]);
   assert.equal(await page.locator('.form-notice').innerText(),'Your enquiry has been recorded.');
   if(label==='mobile'){await page.locator('.mobile-nav summary').click();assert.ok(await page.locator('.mobile-nav').evaluate(e=>e.open));}
   assert.deepEqual(errors,[]);await context.close();
  }
  console.log('Site browser acceptance passed: four languages, desktop/mobile, language navigation, no fabricated chart, contact forms.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
