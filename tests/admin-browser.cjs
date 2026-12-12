const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
  const browser = await chromium.launch({headless:true});
  const origin = process.env.QUINT_TEST_ORIGIN || 'http://127.0.0.1:8099';
  const out = path.resolve(process.env.QUINT_SCREENSHOTS || 'test-artifacts/admin');
  fs.mkdirSync(out,{recursive:true});
  const sections = ['','pages','pages/new','blocks','blocks/new','menus','menus/new','header','header/new','footer','footer/new','categories','categories/new','news','news/new','rss','rss/new','markets','markets/new','templates','templates/new','legal','legal/new','form-labels','form-labels/new','strings','strings/new','identity','appearance','forms','translation','news-settings','market-settings','smtp','seo','users','users/new','roles','roles/new','callback','contact','audit','automation','site-maintenance','european-markets'];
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
        if(['','pages/new','translation','identity','users','roles/new','callback','news/new','automation','site-maintenance'].includes(section)){
          await page.screenshot({path:path.join(out,label+'-'+(section.replaceAll('/','-')||'dashboard')+'.png'),fullPage:true,animations:'disabled'});
        }
      }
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
      assert.deepEqual(errors,[]);
      await context.close();
    }
    console.log('Admin browser acceptance: desktop and mobile routes, layout, localized save and public readback passed.');
  } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
