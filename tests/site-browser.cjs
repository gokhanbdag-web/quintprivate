const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
const {setTimeout:delay}=require('node:timers/promises');

// Poll from Node so the page's CSP can continue to prohibit eval.
async function waitUntil(check,message){
 const deadline=Date.now()+5000;
 while(!await check()){
  if(Date.now()>=deadline)assert.fail(message);
  await delay(40);
 }
}
const {verifySharedHeaders}=require('./shared-header.cjs');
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
    const topButton=page.locator('.qp-top');
    assert.equal(await topButton.getAttribute('aria-label'),{en:'Back to top',nl:'Terug naar boven',de:'Nach oben',fr:'Haut de page'}[lang]);
    assert.ok(await topButton.isHidden());
    if(await page.locator('#privacy-panel').isVisible()){
     await page.evaluate(()=>scrollTo({top:700,behavior:'instant'}));
     await topButton.waitFor({state:'visible'});
     assert.ok(await topButton.evaluate(b=>b.getBoundingClientRect().bottom<document.querySelector('#privacy-panel').getBoundingClientRect().top));
     await page.evaluate(()=>scrollTo({top:0,behavior:'instant'}));
     await topButton.waitFor({state:'hidden'});
    }
    if(await page.locator('#privacy-panel').isVisible()){await page.locator('[data-privacy-choice="reject"]').click();await page.locator('#privacy-panel').waitFor({state:'hidden'});}
    assert.equal(await page.locator('html').getAttribute('lang'),lang==='nl'?'nl-BE':lang);
    assert.equal(await page.locator('.mobile-nav .subnav a').count(),5,'Investor tools submenu is present in every locale');
    const background=selector=>page.locator(selector).evaluate(el=>getComputedStyle(el).backgroundColor);
    const white='rgb(255, 255, 255)';
    assert.equal(await background('.site-header'),white);
    assert.notEqual(await background('.utility'),white);
    assert.notEqual(await background('.hero'),white);
    for(const area of ['.site-header','.site-footer']){
      const logo=page.locator(area+' .quint-logo');
      assert.equal(await logo.count(),1);
      assert.equal(await logo.getAttribute('alt'),'Quint Private Equity');
      assert.equal(await logo.getAttribute('src'),'/assets/brand/quint.webp');
      assert.equal(await page.locator(area+' .brand-wordmark,'+area+' .brand-mark').count(),0);
      assert.ok(await logo.evaluate(async img=>{await img.decode();return img.naturalWidth===739&&img.naturalHeight===221&&img.clientWidth>0&&Math.abs(img.clientWidth/img.clientHeight-739/221)<0.1;}));
    }
    assert.equal(await page.locator('.news-card').count(),0);
    assert.equal(await page.locator('.news-empty').count(),1);
    assert.equal(await page.locator('meta[name=robots]').getAttribute('content'),'noindex, nofollow');
    assert.equal(await page.locator('.service-card').count(),6);
    const copy=JSON.parse(fs.readFileSync('database/homepage.json','utf8'));
    assert.equal(await page.locator('.hero h1').textContent(),copy.hero.t[lang].title);
    assert.equal(await page.locator('.hero h1 em').innerText(),copy['home.highlight'].t[lang].title);
    assert.equal(await page.locator('.hero iframe').count(),0);
    assert.equal(await page.locator('.home-insights .service-card img').count(),3);
    assert.equal(await page.locator('.home-principles .service-card').count(),3);
    assert.equal(await page.locator('.information-grid article').count(),4);
    assert.equal(await page.locator('.home-info .home-heading .eyebrow').count(),0,'Remove only the redundant Information eyebrow');
    assert.equal(await page.locator('.home-info .home-heading h2').count(),1,'Preserve the information heading');
    assert.equal(await page.locator('.home-info .home-heading > p').count(),1,'Preserve the explanatory body');
    assert.equal(await page.locator('.calendar-list a[href^="https://"][rel~="noopener"]').count(),4);
    assert.equal(await page.locator('.language-menu a[lang="nl-BE"] .flag-nl[aria-hidden="true"]').count(),1);
    assert.equal(await page.locator('.language-menu img[src*="nl.svg"]').count(),0);
    if(lang==='nl'){
     const menu=page.locator('.language-menu');
     async function checkFlag(selector){
      const flag=menu.locator(selector+' .flag-nl');
      const screenshot=await flag.screenshot({animations:'disabled'});
      const stripes=await page.evaluate(async encoded=>{
       const bytes=Uint8Array.from(atob(encoded),c=>c.charCodeAt(0));
       const bitmap=await createImageBitmap(new Blob([bytes],{type:'image/png'}));
       const canvas=document.createElement('canvas');
       canvas.width=bitmap.width;canvas.height=bitmap.height;
       const ctx=canvas.getContext('2d');
       ctx.drawImage(bitmap,0,0);
       return [1,3,5].map(i=>Array.from(ctx.getImageData(Math.floor(canvas.width/2),Math.floor(canvas.height*i/6),1,1).data));
      },screenshot.toString('base64'));
      assert.deepEqual(stripes,[[174,28,40,255],[255,255,255,255],[33,70,139,255]],label+' '+selector);
     }
     for(const colorScheme of ['light','dark']){
      await page.emulateMedia({colorScheme});
      await checkFlag('summary');
      await page.screenshot({path:path.join(out,label+'-nl-'+colorScheme+'-closed.png'),animations:'disabled'});
      await menu.locator('summary').click();
      await checkFlag('summary');
      await checkFlag('a[lang="nl-BE"]');
      await page.screenshot({path:path.join(out,label+'-nl-'+colorScheme+'-open.png'),animations:'disabled'});
      await menu.locator('summary').click();
     }
     await page.emulateMedia({colorScheme:null});
     console.log('Dutch flag RGB checks passed: '+label);
    }
    assert.equal(await page.locator('main a[href="#"],main [data-topic],.preview-note').count(),0);
    assert.ok(await page.locator('.hero-art img,.home-insights img').evaluateAll(async images=>{
     await Promise.all(images.map(img=>img.decode()));
     return images.length===4&&images.every(img=>img.naturalWidth>0&&img.clientWidth>0);
    }));
    const [intro,art]=await Promise.all(['.hero-copy','.hero-art'].map(sel=>page.locator(sel).boundingBox()));
    assert.ok(label==='desktop'?art.x>=intro.x+intro.width-1:art.y>=intro.y+intro.height-1);
    for(const selector of ['.hero .site-gold','.home-secondary','.callout .btn','.home-news .section-link','.home-info a']){
     const href=await page.locator(selector).first().getAttribute('href');
     assert.ok(href.startsWith(root)&&href!==root,'Localized page link '+href);
     assert.equal((await page.request.get(origin+href)).status(),200);
    }
    if(lang==='en')assert.equal(await page.locator('.home-secondary').getAttribute('href'),'/about-site');
    if(label==='mobile'){
     await page.locator('.mobile-nav > summary').click();
     assert.ok(await page.locator('.mobile-nav a[href="#calendar"]').isVisible());
     assert.equal(await background('.mobile-nav .main-nav'),await background('.hero'));
     assert.equal(await page.locator('.mobile-nav a[href="#calendar"]').evaluate(el=>getComputedStyle(el).color),white);
     await page.locator('.mobile-nav > summary').click();
    }
    assert.equal(await page.locator('.market-overview .market-chart').count(),3);
    assert.equal(await page.locator('.price-line').count(),0);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    await page.screenshot({path:path.join(out,label+'-home-'+lang+'.png'),fullPage:true,animations:'disabled'});
    if(lang==='en'||lang==='nl'){
     const keyboard=lang==='nl';
     await page.emulateMedia({reducedMotion:keyboard?'reduce':'no-preference'});
     await page.evaluate(()=>scrollTo({top:document.documentElement.scrollHeight/2,behavior:'instant'}));
     await topButton.waitFor({state:'visible'});
     const offset=()=>topButton.locator('.qp-progress').evaluate(el=>Number(el.getAttribute('stroke-dashoffset')));
     const halfway=await offset();
     assert.ok(halfway>0&&halfway<100);
     await page.evaluate(()=>scrollTo({top:document.documentElement.scrollHeight,behavior:'instant'}));
     await waitUntil(async()=>await offset()<1,'Progress ring did not reach the end');
     assert.ok(await offset()<halfway);
     if(keyboard){
      await topButton.focus();
      assert.equal(await topButton.evaluate(b=>b.getAnimations({subtree:true}).length),0);
      await topButton.press('Enter');
     }else{
      await page.screenshot({path:path.join(out,label+'-return.png'),animations:'disabled'});
      await topButton.click();
     }
     await waitUntil(()=>page.evaluate(()=>window.scrollY===0),'Did not return to the top');
     await topButton.waitFor({state:'hidden'});
     if(keyboard)assert.ok(await page.locator('.skip-site').evaluate(a=>a===document.activeElement));
     await page.emulateMedia({reducedMotion:null});
     console.log('Return to top passed '+label+' '+lang);
    }
    if(lang==='en'){
     await page.locator('.language-menu summary').click();
     await page.locator('.language-menu a[lang="nl-BE"]').click();
     await page.waitForURL(origin+'/nl/');
     assert.equal(await page.locator('html').getAttribute('lang'),'nl-BE');
    }
    const contact=lang==='de'?'/de/kontakt':(lang==='en'?'/contact':'/'+lang+'/contact');
    const contactResponse=await page.goto(origin+contact);assert.equal(await topButton.count(),1);assert.equal(contactResponse.status(),200);
    assert.equal(await page.locator('.contact-card').count(),2);
    for(const kind of ['contact','callback']){
     const box=page.locator('#'+kind+' .form-captcha');
     assert.ok(await box.locator('input[required][inputmode=numeric]').isVisible());
     assert.ok((await box.locator('label').innerText()).includes({en:'Security check',fr:'Vérification de sécurité',nl:'Veiligheidscontrole',de:'Sicherheitsfrage'}[lang]));
    }
    const offices=page.locator('.contact-offices');
    assert.equal(await offices.locator('.office-entry').count(),5);
    const countryNames={en:['United Kingdom','Netherlands','Luxembourg','Germany','Belgium'],fr:['Royaume-Uni','Pays-Bas','Luxembourg','Allemagne','Belgique'],de:['Vereinigtes Königreich','Niederlande','Luxemburg','Deutschland','Belgien'],nl:['Verenigd Koninkrijk','Nederland','Luxemburg','Duitsland','België']};
    assert.deepEqual(await offices.locator('h3').allTextContents(),countryNames[lang]);
    assert.equal(await offices.locator('svg').count(),18);
    assert.equal(await offices.locator('address').count(),4);
    assert.equal(await offices.locator('.office-entry').last().locator('address').count(),0);
    assert.deepEqual(await offices.locator('a').evaluateAll(links=>links.map(a=>a.getAttribute('href'))),['tel:+44203540611','tel:+442035407772','tel:+31202266331','tel:+31308904741','tel:+3228860459','tel:+4969200940092','tel:+4969200940066','tel:+4969200940091','tel:+4969200940093','tel:+3233320432','tel:+3233320433','tel:+3233320435','tel:+3233320437','tel:+3233320439']);
    assert.equal(await offices.locator('address').first().innerText(),'85 Gresham Street, London, EC2V 7NQ');
    const formBox=await page.locator('#contact').boundingBox(),officeBox=await offices.boundingBox(),callbackBox=await page.locator('#callback').boundingBox();
    assert.ok(formBox&&officeBox&&callbackBox);
    if(label==='desktop'){assert.ok(officeBox.x>=formBox.x+formBox.width&&Math.abs(officeBox.y-formBox.y)<3);}
    else{assert.ok(officeBox.y>=callbackBox.y+callbackBox.height&&Math.abs(officeBox.x-formBox.x)<3);}
    assert.ok(callbackBox.y>=formBox.y+formBox.height);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2));
    await page.screenshot({path:path.join(out,label+'-contact-'+lang+'.png'),fullPage:true,animations:'disabled'});
   }
   await page.goto(origin+'/contact');
   await page.locator('#contact-name').fill('CI browser visitor');
   await page.locator('#contact-email').fill('visitor@example.test');
   await page.locator('#contact-message').fill('Isolated CI form test');
   await page.locator('#contact input[name=consent]').check();
   const answer=page.locator('#contact-answer');
   await answer.fill('99');
   await Promise.all([page.waitForURL(origin+'/form-submit/contact'),page.locator('#contact button[type=submit]').click()]);
   assert.ok(await page.locator('#contact #captcha-error').isVisible());
   assert.equal(await page.locator('#contact-message').inputValue(),'Isolated CI form test');
   assert.equal(await answer.inputValue(),'');
   const [left,op,right]=(await page.locator('#contact .form-captcha strong').innerText()).split(' ');
   await answer.fill(String(op==='+'?Number(left)+Number(right):Number(left)-Number(right)));
   console.log('Form CAPTCHA retry passed '+label);
   await Promise.all([page.waitForURL(origin+'/contact#contact'),page.locator('#contact button[type=submit]').click()]);
   assert.equal(await page.locator('.form-notice').innerText(),'Your enquiry has been recorded.');
   if(label==='mobile'){await page.locator('.mobile-nav > summary').click();assert.ok(await page.locator('.mobile-nav').evaluate(e=>e.open));}
   assert.deepEqual(errors,[]);await context.close();
  }
  await verifySharedHeaders(browser,origin,out);
  console.log('Contact offices browser acceptance passed: desktop and mobile, four languages, icons, safe telephone links, form left and offices right, callback preserved.');
  console.log('Site browser acceptance passed: four languages, desktop/mobile, language navigation, no fabricated chart, contact forms.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
