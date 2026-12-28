const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
  const browser = await chromium.launch({headless:true});
  const origin = process.env.QUINT_TEST_ORIGIN || 'http://127.0.0.1:8099';
  const out = path.resolve(process.env.QUINT_SCREENSHOTS || 'test-artifacts/admin');
  fs.mkdirSync(out,{recursive:true});
  const sections = ['','pages','pages/new','blocks','blocks/new','menus','menus/new','header','header/new','footer','footer/new','categories','categories/new','news','news/new','rss','rss/new','markets','markets/new','templates','templates/new','legal','legal/new','offices','offices/new','office-phones','office-phones/new','form-labels','form-labels/new','strings','strings/new','identity','appearance','forms','translation','news-settings','market-settings','smtp','seo','users','users/new','roles','roles/new','callback','contact','audit','automation','site-maintenance','european-markets','privacy-preferences','stock-ticker','stock-ticker/new','exchange-logos','exchange-logos/new','research','research/new','fundamentals','fundamentals/new','events','events/new','reports','reports/new'];
  try {
    for (const [label,width,height] of [['desktop',1440,960],['mobile',390,844]]) {
      const context=await browser.newContext({viewport:{width,height}, deviceScaleFactor:1});
      // Tests do not depend on external CSS/CDN being reachable.
      await context.route('https://cdn.jsdelivr.net/**',route=>route.fulfill({status:200,contentType:'text/css',headers:{'access-control-allow-origin':'*'},path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css')}));
      const page=await context.newPage();
      const errors=[];
      page.on('pageerror',e=>errors.push(e.message));
      let res=await page.goto(origin+'/admin/login');
      assert.equal(res.status(),200);
      await page.locator('input[name=email]').fill('admin@example.test');
      await page.locator('input[name=password]').fill('test-password-12345');
      await Promise.all([page.waitForURL(origin+'/admin'),page.locator('form button').click()]);
      const menu=page.locator('[data-workspace-menu]');
      assert.equal(await menu.evaluate(el=>el.open),label==='desktop');
      if(label==='mobile'){
        await menu.locator('summary').click();
        assert.ok(await menu.evaluate(el=>el.open),'mobile menu opens');
        await menu.getByRole('link',{name:'Pages',exact:true}).click();
        await page.waitForURL(origin+'/admin/pages');
        assert.equal(await menu.evaluate(el=>el.open),false,'mobile menu collapses after navigation');
      }
      for(const section of sections){
        res=await page.goto(origin+'/admin'+(section?'/'+section:''));
        assert.equal(res.status(),200,section);
        await page.locator('main h1').waitFor();
        const metrics=await page.evaluate(()=>({vw:document.documentElement.clientWidth,sw:document.documentElement.scrollWidth,main:document.querySelector('main').getBoundingClientRect().width,nav:!!document.querySelector('.panel-sidebar nav')}));
        assert.ok(metrics.sw<=metrics.vw+2,label+' horizontal overflow '+section+' '+JSON.stringify(metrics));
        assert.ok(metrics.main>0&&metrics.nav,label+' missing panel '+section);
        const invalidLinks=await page.locator('a[href="#"]').count();
        assert.equal(invalidLinks,0,'placeholder links '+section);
        if(label==='mobile'){
          for(const table of await page.locator('.panel-table-adaptive').all()){
            assert.ok(await table.evaluate(el=>el.scrollWidth<=el.clientWidth+2),'mobile table overflow '+section);
            for(const action of await table.locator('.panel-data-row a.btn').all()){
              assert.ok(await action.isVisible(),'hidden table action '+section);
              assert.ok(await action.evaluate(el=>{const r=el.getBoundingClientRect();return r.left>=0&&r.right<=document.documentElement.clientWidth+2;}),'clipped action '+section);
            }
          }
        }
        if(['','pages/new','translation','identity','users','roles/new','callback','news/new','automation','site-maintenance','offices','offices/new','office-phones','office-phones/new'].includes(section)){
          await page.screenshot({path:path.join(out,label+'-'+(section.replaceAll('/','-')||'dashboard')+'.png'),fullPage:true,animations:'disabled'});
        }
      }
      assert.equal(await page.locator('a[href="/admin/research"]').count(),1,'Equity research navigation is available');
      await page.goto(origin+'/admin/research/new');
      const evidenceHelper=page.locator('[data-research-evidence-helper]');
      assert.equal(await evidenceHelper.count(),1,'Research editor exposes issuer evidence helper');
      const issuerSelect=page.locator('select[name="data[symbol]"]');
      assert.equal(await page.locator('input[name="data[source_title]"]').inputValue(),'');
      assert.equal(await page.locator('input[name="data[source_date]"]').inputValue(),'');
      const publisherInput=page.locator('input[name="data[source_name]"]');
      const portalLink=evidenceHelper.locator('[data-evidence-portal]');
      const searchLink=evidenceHelper.locator('[data-evidence-search]');
      const finderButton=evidenceHelper.locator('[data-evidence-fetch]');
      assert.equal(await finderButton.isHidden(),true,'Automatic scan is not offered for an uncurated issuer');
      assert.equal(await page.locator('input[name="data[source_url]"]').inputValue(),'','A portal landing page is never auto-accepted as evidence');
      await issuerSelect.selectOption('EURONEXT:ASML');
      assert.equal(await finderButton.isVisible(),true,'Automatic scan is available for curated issuer');
      assert.equal(await publisherInput.inputValue(),'ASML Holding NV');
      assert.equal(await portalLink.getAttribute('href'),'https://www.investor.asml.com/');
      assert.ok((await searchLink.getAttribute('href')).includes('ASML%20Holding'));
      await issuerSelect.selectOption('XETR:SAP');
      assert.equal(await publisherInput.inputValue(),'SAP SE');
      assert.equal(await portalLink.getAttribute('href'),'https://www.sap.com/investors/en/reports.html');
      assert.equal(await finderButton.isVisible(),true);
      await issuerSelect.selectOption('XETR:ALV');
      assert.equal(await publisherInput.inputValue(),'Allianz SE');
      assert.equal(await portalLink.isHidden(),true,'Uncurated issuers do not receive fabricated official portals');
      assert.equal(await finderButton.isHidden(),true,'Uncurated issuers do not trigger a guessed portal fetch');
      assert.ok((await searchLink.getAttribute('href')).includes('Allianz'));
      await page.goto(origin+'/admin/translation');
      const provider=page.locator('select[name="data[provider]"]');
      const azure=page.locator('[data-translation-provider="azure"]');
      const memory=page.locator('[data-translation-provider="mymemory"]');
      const email=page.locator('input[name="data[mymemory_email]"]');
      const region=page.locator('input[name="data[region]"]');
      const apiKey=page.locator('input[name="data[api_key]"]');
      const form=provider.locator('xpath=ancestor::form');
      const formKeys=()=>form.evaluate(el=>Array.from(new FormData(el).keys()));
      assert.equal(await provider.inputValue(),'azure');
      assert.ok(await azure.isVisible()&&!(await memory.isVisible()),'initial Azure only');
      assert.ok(await email.isDisabled(),'inactive MyMemory input disabled');
      const savedRegion=await region.inputValue();
      assert.ok((await apiKey.getAttribute('placeholder')).includes('Configured'),'saved Azure key masked');
      await provider.selectOption('mymemory');
      assert.ok(await memory.isVisible()&&!(await azure.isVisible()),'MyMemory only after switch');
      assert.ok(await region.isDisabled()&&await apiKey.isDisabled(),'inactive Azure inputs disabled');
      assert.ok(!(await formKeys()).some(k=>['data[region]','data[resource_id]','data[api_key]','data[monthly_limit]','clear[api_key]'].includes(k)),'inactive Azure values not posted');
      await email.fill('operator@example.test');
      await Promise.all([page.waitForURL(/\/admin\/translation\?saved=1$/),form.getByRole('button',{name:'Save settings'}).click()]);
      assert.equal(await provider.inputValue(),'mymemory');
      assert.ok(await memory.isVisible()&&!(await azure.isVisible()),'MyMemory only after reload');
      assert.equal(await email.inputValue(),'operator@example.test');
      await page.screenshot({path:path.join(out,label+'-translation-mymemory.png'),fullPage:true,animations:'disabled'});
      await provider.selectOption('azure');
      assert.ok(await azure.isVisible()&&!(await memory.isVisible()),'Azure only after switch back');
      assert.equal(await region.inputValue(),savedRegion,'Azure region preserved');
      assert.ok((await apiKey.getAttribute('placeholder')).includes('Configured'),'Azure secret preserved');
      assert.ok(!(await formKeys()).includes('data[mymemory_email]'),'inactive MyMemory value not posted');
      await Promise.all([page.waitForNavigation(),form.getByRole('button',{name:'Save settings'}).click()]);
      assert.equal(await provider.inputValue(),'azure');
      assert.ok(await azure.isVisible()&&!(await memory.isVisible()),'Azure only after reload');
      await provider.selectOption('mymemory');
      assert.equal(await email.inputValue(),'operator@example.test','MyMemory email preserved');
      await provider.selectOption('azure');

      await page.goto(origin+'/admin/pages/new');
      const key='browser-'+label;
      await page.locator('input[name=record_key]').fill(key);
      await page.locator('input[type=checkbox][name=enabled]').check();
      for(const lang of ['en','fr','de','nl']){
        await page.locator('#tab-'+lang).click();
        assert.equal(await page.locator('#tab-'+lang).getAttribute('aria-selected'),'true');
        await page.locator('input[name="t['+lang+'][slug]"]').fill(key+'-'+lang);
        await page.locator('input[name="t['+lang+'][title]"]').fill('Browser '+label+' '+lang);
        await page.locator('textarea[name="t['+lang+'][body]"]').fill('Browser content '+lang);
      }
      await Promise.all([page.waitForURL(/\/admin\/pages\/\d+\?saved=1$/),page.getByRole('button',{name:'Save changes'}).click()]);
      await page.locator('#tab-fr').click();
      assert.equal(await page.locator('input[name="t[fr][title]"]').inputValue(),'Browser '+label+' fr');
      await page.goto(origin+'/fr/'+key+'-fr');
      assert.ok((await page.locator('h1').innerText()).includes('Browser '+label+' fr'));
      // Real wide PNG upload, preserving the existing brand setting.
      await page.goto(origin+'/admin/identity');
      const brand=await page.locator('input[name="data[brand]"]').inputValue();
      assert.ok(brand.trim().length>0,'Keep the stored site name when uploading');
      const png=await page.evaluate(()=>{
        const canvas=document.createElement('canvas');canvas.width=800;canvas.height=200;
        const ctx=canvas.getContext('2d');ctx.fillStyle='#101d30';ctx.fillRect(0,0,800,200);
        ctx.fillStyle='#ffffff';ctx.font='bold 72px sans-serif';ctx.fillText('QUINT',36,135);
        return canvas.toDataURL('image/png').split(',')[1];
      });
      await page.locator('#upload-logo').setInputFiles({name:'wide-logo.png',mimeType:'image/png',buffer:Buffer.from(png,'base64')});
      await Promise.all([page.waitForURL(/\/admin\/identity\?saved=1$/),page.getByRole('button',{name:'Upload Logo',exact:true}).click()]);
      assert.equal(await page.locator('input[name="data[brand]"]').inputValue(),brand);
      for(const lang of ['en','fr','de','nl']){
        const prefix=lang==='en'?'':'/'+lang;
        const result=await page.goto(origin+prefix+'/'+key+'-'+lang);
        assert.equal(result.status(),200);
        for(const area of ['.site-header','.site-footer']){
          const logo=page.locator(area+' .brand-mark');
          assert.equal(await logo.count(),1);
          assert.equal(await page.locator(area+' .brand-wordmark').count(),0,'No duplicate visible site name');
          assert.equal(await logo.getAttribute('alt'),brand);
          assert.equal(await logo.getAttribute('src'),'/media/logo/png');
          const metrics=await logo.evaluate(async el=>{
            await el.decode();const r=el.getBoundingClientRect(),parent=el.closest('.brand').getBoundingClientRect();
            return {w:r.width,h:r.height,natural:el.naturalWidth,right:r.right,left:r.left,parentRight:parent.right,vw:document.documentElement.clientWidth,sw:document.documentElement.scrollWidth,fit:getComputedStyle(el).objectFit};
          });
          assert.equal(metrics.natural,800,'Actual wide uploaded image decoded');
          assert.ok(metrics.w>=(label==='desktop'?250:150)&&metrics.h>=(label==='desktop'?60:50),'Logo too small '+JSON.stringify(metrics));
          assert.ok(metrics.left>=0&&metrics.right<=metrics.vw+2&&metrics.right<=metrics.parentRight+2&&metrics.sw<=metrics.vw+2,'Logo clipped or page overflow '+JSON.stringify(metrics));
          assert.equal(metrics.fit,'contain');
        }
        if(lang==='en')await page.screenshot({path:path.join(out,label+'-uploaded-logo.png'),fullPage:true,animations:'disabled'});
      }
      console.log('Uploaded logo acceptance passed: '+label+', four languages, header/footer logo only, brand retained, no clipping.');
      assert.deepEqual(errors,[]);
      await context.close();
    }
    console.log('Admin browser acceptance: desktop and mobile routes, layout, localized save and public readback passed.');
  } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
