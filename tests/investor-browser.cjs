const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
fs.mkdirSync('test-artifacts/investor',{recursive:true});

(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const symbols=[
  'EURONEXT:AALB','EURONEXT:ABI','EURONEXT:OR','XETR:SAP','MIL:UCG',
  'BME:ITX','VIE:EBS','SIX:RO','EURONEXT:EDP','EURONEXT:RYA'
 ];
 const providerRequests=[];
 try{
  for(const [width,height] of [[1440,960],[390,844]]){
   const context=await browser.newContext({viewport:{width,height}});
   const page=await context.newPage();
   const pageErrors=[];
   page.on('pageerror',error=>pageErrors.push(error.message));
   page.on('request',request=>{
    try{
     const host=new URL(request.url()).hostname.toLowerCase();
     if(host==='tradingview.com'||host.endsWith('.tradingview.com')||host==='tradingview-widget.com'||host.endsWith('.tradingview-widget.com'))providerRequests.push(request.url());
    }catch(e){}
   });

   await page.goto(origin+'/market-overview');
   const stockLinks=page.locator('.qp-stock-detail');
   assert.ok(await stockLinks.count()>=1,'The equity catalogue must expose internal company-profile links');
   const link=await stockLinks.first().getAttribute('href');
   assert.ok(link.startsWith('/stock-analysis?symbol=')||link.startsWith('/fr/stock-analysis?symbol=')||link.startsWith('/de/stock-analysis?symbol=')||link.startsWith('/nl/stock-analysis?symbol='),'Share navigation must remain within QuintPrivate');
   assert.ok(!/tradingview/i.test(link),'Share navigation must not link to a third-party chart provider');

   for(const symbol of symbols){
    await page.goto(origin+'/stock-analysis?symbol='+encodeURIComponent(symbol));
    const body=await page.locator('body').innerText();
    assert.ok(body.includes('Company and listing profile'),'Listing identity panel missing for '+symbol);
    assert.ok(body.includes(symbol),'Exchange-qualified symbol missing for '+symbol);
    assert.equal(await page.locator('iframe').count(),0,'Stock page must not embed an external widget for '+symbol);
    assert.equal(await page.locator('a[href*="tradingview.com" i],script[src*="tradingview" i],iframe[src*="tradingview" i]').count(),0,'TradingView links/scripts/frames must be absent for '+symbol);
    assert.equal(await page.locator('tv-symbol-overview,tv-company-profile,tv-fundamental-data,tv-technical-analysis,tv-news-feed').count(),0,'No third-party widget elements may remain for '+symbol);
    assert.equal(await page.locator('.tradingview-component,.tradingview-overview-panel,.tradingview-news-panel').count(),0,'No empty provider widget panels may remain for '+symbol);
    assert.ok(!body.includes('TradingView'),'The provider name must not appear on public share pages');
    assert.equal(await page.locator('.qp-equity-chart').count(),0,'The chart must remain hidden until an authorized, source-verified daily series is cached');
   }

   const selected='EURONEXT:AALB';
   await page.goto(origin+'/stock-analysis?symbol='+encodeURIComponent(selected));
   for(const [locale,tag] of [['en','en'],['fr','fr'],['de','de'],['nl','nl-BE']]){
    const languageLink=page.locator('.language-menu a[lang="'+tag+'"]');
    assert.equal(await languageLink.count(),1,'Missing locale alternative '+locale);
    const href=await languageLink.getAttribute('href');
    const url=new URL(href,origin);
    assert.equal(url.searchParams.get('symbol'),selected,'Language switch dropped the selected listing for '+locale);
    await page.goto(origin+href);
    const body=await page.locator('body').innerText();
    assert.ok(body.includes(selected),'Selected share disappeared after switching to '+locale);
    const localizedHeadings={en:'Company and listing profile',fr:'Profil de la société et de la cotation',de:'Unternehmens- und Börsenprofil',nl:'Bedrijfs- en beursprofiel'};assert.ok(body.includes(localizedHeadings[locale]),'Localized listing profile disappeared after switching to '+locale);
    assert.equal(await page.locator('a[href*="tradingview.com" i],iframe[src*="tradingview" i]').count(),0,'No provider links may appear after switching language');
   }

   await page.goto(origin+'/stock-screener');
   await page.screenshot({path:'test-artifacts/investor/screener-'+width+'.png',fullPage:true});
   const watch=page.locator('[data-watch-symbol]').first();
   assert.ok(await watch.count()>=1,'Screener must retain its local watchlist controls');
   await watch.click();
   await page.reload();
   assert.ok(await page.locator('#qp-watchlist a').count()>=1,'Watchlist state must survive a reload');
   await page.goto(origin+'/portfolio');
   await page.locator('#qp-portfolio-form select[name=symbol]').selectOption({index:1});
   await page.locator('input[name=quantity]').fill('2');
   await page.locator('input[name=cost]').fill('100');
   await page.locator('input[name=currency]').fill('EUR');
   await page.locator('#qp-portfolio-form button').click();
   assert.ok((await page.locator('#qp-portfolio-rows').innerText()).includes('2'),'Local portfolio position must be saved');
   await page.screenshot({path:'test-artifacts/investor/portfolio-'+width+'.png',fullPage:true});
   assert.deepEqual(pageErrors,[],'No uncaught investor page errors');
   await context.close();
  }
  assert.deepEqual(providerRequests,[],'Public equity pages must never call TradingView domains');
  console.log('Investor browser acceptance passed: ten exchanges, four language-preserving share routes, no TradingView links/requests/iframes, no fabricated empty chart panels, screener and local portfolio.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
