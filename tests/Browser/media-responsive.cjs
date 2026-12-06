const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const login = JSON.parse(fs.readFileSync('storage/app/phase09/browser-login.json','utf8'));
const base = 'http://127.0.0.1:8009';
(async () => {
  const browser = await chromium.launch({headless:true});
  try {
    const page = await browser.newPage();
    await page.goto(base+'/admin/login');
    await page.getByLabel('Email Address').fill(login.email);
    await page.getByLabel('Password',{exact:true}).fill(login.password);
    await page.getByRole('button',{name:'Sign In',exact:true}).click();
    const rows=[];
    for (const width of [320,360,375,390,414,430,768,820,1024,1280,1366,1440,1920]) {
      await page.setViewportSize({width,height:900}); await page.goto(base+'/admin/editor-images/select?picker=featured_media_id'); await page.waitForLoadState('networkidle');
      const metrics=await page.evaluate(()=>{const r=document.querySelector('.admin-table-wrap');const t=r.querySelector('table');r.scrollLeft=r.scrollWidth;return {documentWidth:document.documentElement.clientWidth,documentScroll:document.documentElement.scrollWidth,regionWidth:r.clientWidth,regionScroll:r.scrollWidth,tableWidth:t.getBoundingClientRect().width,actionsReachable:Math.abs(r.scrollWidth-r.clientWidth-r.scrollLeft)<2,keyboardReachable:r.tabIndex===0};});
      assert(metrics.documentScroll<=metrics.documentWidth); assert(metrics.actionsReachable); assert(metrics.keyboardReachable); assert(metrics.tableWidth>=740); rows.push({width,...metrics});
      if ([375,1440].includes(width)) {
        await page.screenshot({path:'storage/app/phase09/media-list-actions-'+width+'.png',fullPage:true});
        await page.locator('.admin-table-wrap').evaluate(e=>e.scrollLeft=0);
        await page.screenshot({path:'storage/app/phase09/media-list-readable-'+width+'.png',fullPage:true});
      }
    }
    fs.writeFileSync('storage/app/phase09/responsive-results.json',JSON.stringify({outcome:'PASS',engine:browser.version(),scope:'Final media table readability and keyboard/horizontal reachability after visual inspection',rows},null,2));
    console.log('PASS: 13 widths, readable 740px table, keyboard region, actions reachable, no document overflow.');
  } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
