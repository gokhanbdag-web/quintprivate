const assert=require('node:assert/strict');
const path=require('node:path');

// Compare the actual rendered shared component, not only its CSS declarations.
async function headerSnapshot(page,width){
 const header=page.locator('.site-header');
 assert.equal(await header.count(),1);
 assert.equal(await page.locator('link[href^="/assets/css/header.css?v="]').count(),1);
 assert.equal(await header.evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(255, 255, 255)');
 assert.equal(await header.locator('.brand').count(),1);
 const toggle=header.locator('.mobile-nav > summary'),contact=header.locator('.btn.site-dark');
 assert.equal(await contact.count(),1);
 assert.ok(await contact.isVisible());
 const contactBox=await contact.boundingBox();
 assert.equal(contactBox.height,44);
 if(width<=900){
  await page.waitForFunction(()=>!document.querySelector('.mobile-nav').open);
  assert.ok(await toggle.isVisible());
  const toggleBox=await toggle.boundingBox();
  assert.equal(toggleBox.height,contactBox.height);
  assert.ok(Math.abs(toggleBox.y-contactBox.y)<0.5,'Contact and hamburger must share their top edge');
  assert.ok(toggleBox.x>=contactBox.x+contactBox.width,'Controls must not overlap');
 }else{
  assert.equal(await toggle.isVisible(),false);
  assert.ok(await header.locator('.main-nav').isVisible());
 }
 const snapshot=await header.evaluate(el=>{
  const bounds=node=>{
   const {x,y,width,height}=node.getBoundingClientRect();
   return [x,y,width,height].map(value=>Math.round(value*100)/100);
  };
  const style=node=>{
   const cs=getComputedStyle(node);
   return [cs.backgroundColor,cs.color,cs.fontFamily,cs.fontSize,cs.borderColor,cs.borderRadius,cs.padding];
  };
  const nodes=['.nav-shell','.brand','.quint-logo','.btn.site-dark','.mobile-nav > summary'].map(selector=>el.querySelector(selector));
  return {header:bounds(el),utility:bounds(document.querySelector('.utility')),
   elements:nodes.map(n=>n?{bounds:bounds(n),style:style(n)}:null),
   links:[...el.querySelectorAll('a')].map(a=>[a.textContent.trim(),a.href]),
   logos:[...el.querySelectorAll('.brand img')].map(img=>img.getAttribute('src'))};
 });
 assert.ok(snapshot.elements[1].bounds[0]+snapshot.elements[1].bounds[2]<=contactBox.x+0.5,'Brand must not overlap Contact');
 assert.ok(await header.evaluate(el=>el.scrollWidth<=document.documentElement.clientWidth+1),'Header horizontal overflow');
 if(width<=900){
  await toggle.click();
  assert.ok(await header.locator('.main-nav').isVisible());
  assert.equal(await header.locator('.main-nav').evaluate(el=>getComputedStyle(el).backgroundColor),await header.evaluate(el=>getComputedStyle(el).color));
  assert.equal(await header.locator('.main-nav a').first().evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
  await toggle.click();
  assert.equal(await header.locator('.main-nav').isVisible(),false);
 }
 return snapshot;
}

async function verifySharedHeaders(browser,origin,out){
 for(const [label,width,height] of [['desktop',1440,960],['tablet',768,1024],['mobile',390,844],['compact',320,700],['breakpoint',900,900],['wide-breakpoint',901,900]]){
  const context=await browser.newContext({viewport:{width,height}});
  try{
   await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
   const page=await context.newPage(),errors=[];
   page.on('pageerror',e=>errors.push(e.message));
   for(const lang of ['en','fr','de','nl']){
    const root=lang==='en'?'/':'/'+lang+'/';
    assert.equal((await page.goto(origin+root)).status(),200);
    if(await page.locator('#privacy-panel').isVisible()){await page.locator('[data-privacy-choice="reject"]').click();await page.locator('#privacy-panel').waitFor({state:'hidden'});}
    const home=await headerSnapshot(page,width);
    assert.deepEqual(home.logos,['/assets/brand/quint.webp']);
    const footer=async()=>page.locator('.site-footer').evaluate(el=>[el.innerHTML,getComputedStyle(el).backgroundColor,getComputedStyle(el.querySelector('.footer-grid')).gridTemplateColumns]);
    const homeFooter=await footer();
    assert.equal(await page.locator('.site-footer nav').count(),2);
    const about=await page.locator('.home-secondary').getAttribute('href');
    const markets=await page.locator('.site-footer nav').first().locator('a').first().getAttribute('href');
    assert.ok(home.links.some(([,url])=>url===origin+root+'#calendar'));
    assert.ok(home.links.some(([,url])=>url===origin+root+'#information'));
    const routes=await page.locator('.hero .site-gold,.home-secondary,.callout .btn,.home-news .section-link,.home-info a').evaluateAll(links=>[...new Set(links.map(a=>a.href).filter(href=>href.startsWith(location.origin+'/')&&!new URL(href).hash))]);
    const contact=await page.locator('.site-header .btn.site-dark').getAttribute('href');
    assert.ok(routes.includes(origin+contact));
    // The narrower boundary and 901px checks exercise the menu transition
    // on home and contact; all public destination pages at the primary widths.
    const targets=['compact','breakpoint','wide-breakpoint'].includes(label)?[origin+contact]:routes;
    for(const url of targets){
     assert.equal((await page.goto(url)).status(),200,url);
     const inner=await headerSnapshot(page,width);
     assert.deepEqual(inner,home,lang+' '+label+' '+url);
     assert.deepEqual(await footer(),homeFooter,'Shared footer '+url);
     if(url===origin+about||url===origin+markets){
      const directory=url===origin+markets;
      assert.equal(await page.locator(directory?'.qp-stock':'.qp-topics article').count(),directory?10:3);
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2),url);
      if(lang==='en')await page.screenshot({path:path.join(out,'public-'+label+'-'+(directory?'markets':'about')+'.png'),fullPage:true,animations:'disabled'});
     }
    }
    if(['desktop','tablet','mobile'].includes(label)){
     await page.goto(origin+contact);
     await page.locator('.site-header').screenshot({path:path.join(out,'shared-header-'+label+'-'+lang+'-contact.png'),animations:'disabled'});
     await page.goto(origin+root);
     await page.locator('.site-header').screenshot({path:path.join(out,'shared-header-'+label+'-'+lang+'-home.png'),animations:'disabled'});
    }
   }
   assert.deepEqual(errors,[]);
  }finally{await context.close();}
 }
 console.log('Shared public header acceptance passed: four languages, desktop/tablet/mobile/320px, 900px/901px boundary, localized destinations, identical geometry/styles, 44px Contact and menu, menu colors and behavior.');
}
module.exports={headerSnapshot,verifySharedHeaders};
