const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');

(async()=>{
 const browser=await chromium.launch({headless:true});
 const origin=process.env.QUINT_TEST_ORIGIN||'http://127.0.0.1:8099';
 const locales=[['en','/','stock-analysis'],['fr','/fr/','analyse-actions'],['de','/de/','aktienanalyse'],['nl','/nl/','aandelenanalyse']];
 const forbidden=[];
 try{
  for(const [width,height] of [[1440,960],[390,844]]){
   for(const [locale,prefix,stockSlug] of locales){
    const context=await browser.newContext({viewport:{width,height}});
    const page=await context.newPage();
    page.on('request',request=>{
     try{
      const host=new URL(request.url()).hostname.toLowerCase();
      if(host==='tradingview.com'||host.endsWith('.tradingview.com')||host==='tradingview-widget.com'||host.endsWith('.tradingview-widget.com'))forbidden.push(request.url());
     }catch(e){}
    });
    await page.goto(origin+prefix);
    const home=await page.locator('body').innerText();
    assert.ok(home.length>100,'Localized home page must render in '+locale);
    assert.equal(await page.locator('iframe').count(),0,'Home must not contain external chart widgets');
    assert.equal(await page.locator('a[href*="tradingview.com" i],script[src*="tradingview" i],iframe[src*="tradingview" i]').count(),0,'No TradingView link or embed may remain on home');
    assert.ok(!home.includes('TradingView'),'No provider branding should appear on the public home page');
    assert.equal(await page.locator('.qp-equity-ticker').count(),0,'No empty ticker placeholder should render while licensed data is disabled');
    if(locale==='en'){
     await page.goto(origin+'/market-overview');
     const market=await page.locator('body').innerText();
     assert.ok(market.length>100,'Market overview must render.');
     assert.equal(await page.locator('iframe').count(),0,'Market overview must not contain external chart widgets');
     assert.equal(await page.locator('a[href*="tradingview.com" i],script[src*="tradingview" i],iframe[src*="tradingview" i]').count(),0,'No TradingView link or embed may remain on market overview');
     assert.equal(await page.locator('.equity-frame,.equity-widget,.tradingview-component').count(),0,'No old provider placeholder container may remain');
     assert.ok(!market.includes('TradingView'),'No provider branding should appear on the public market page');
    }
    await page.goto(origin+prefix+stockSlug+'?symbol='+encodeURIComponent('EURONEXT:AALB'));
    const share=await page.locator('body').innerText();
    assert.ok(share.includes('EURONEXT:AALB'),'The same share must render for locale '+locale);
    const sourceHeadings={
     en:'Official company and filing sources',
     fr:'Sources officielles de l’entreprise et des publications',
     de:'Offizielle Unternehmens- und Offenlegungsquellen',
     nl:'Officiële bedrijfs- en publicatiebronnen'
    };
    assert.ok(share.includes(sourceHeadings[locale]),'Official issuer source directory must be visible in '+locale);
    assert.ok(await page.locator('.issuer-source-directory ul.issuer-source-list li').count()>0,'Official source links must render for '+locale);
    assert.ok(await page.locator('.issuer-source-directory a[href^="https://"]').count()>0,'Official source links must use HTTPS for '+locale);
    if(locale==='en'&&width===1440){
     // Exercise every national source group once against the real stock route.
     const issuerCases=[
      ['EURONEXT:ACOMO','AFM — Register of financial reporting'],
      ['EURONEXT:ABI','FSMA — STORI regulated information storage'],
      ['EURONEXT:OR','AMF — BDIF financial disclosures database'],
      ['XETR:SAP','Unternehmensregister — Company Register'],
      ['MIL:UCG','CONSOB — Listed companies: shareholdings, share capital and voting rights'],
      ['BME:ITX','CNMV — Companies Search and official registers'],
      ['VIE:EBS','OeKB — OAM Issuer Info'],
      ['SIX:RO','SIX — List of Equity Issuers'],
      ['EURONEXT:EDP','CMVM — Issuer and regulated information'],
      ['EURONEXT:RYA','Euronext Dublin — Company press releases']
     ];
     for(const [symbol,sourceTitle] of issuerCases){
      await page.goto(origin+'/stock-analysis?symbol='+encodeURIComponent(symbol));
      const issuerText=await page.locator('body').innerText();
      assert.ok(issuerText.includes(symbol),'The issuer page must resolve '+symbol);
      assert.ok(issuerText.includes(sourceTitle),'The correct national source group must render for '+symbol);
      assert.ok(await page.locator('.issuer-source-directory a[href^="https://"]').count()>0,'HTTPS issuer links must render for '+symbol);
     }
    }
    assert.equal(await page.locator('a[href*="tradingview.com" i],iframe[src*="tradingview" i]').count(),0,'No TradingView link or embed on stock pages');
    assert.equal(await page.locator('.qp-equity-chart').count(),0,'No blank native chart placeholder without authorised data');
    const output=path.resolve('test-artifacts/site');fs.mkdirSync(output,{recursive:true});
    await page.screenshot({path:path.join(output,'native-equity-'+locale+'-'+width+'.png'),fullPage:true,animations:'disabled'});
    await context.close();
   }
  }
  assert.deepEqual(forbidden,[],'The public site must never request TradingView resources');
  console.log('Native equity browser acceptance passed: four locales, desktop/mobile, no TradingView network requests, links, embeds or blank chart/ticker panels.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
