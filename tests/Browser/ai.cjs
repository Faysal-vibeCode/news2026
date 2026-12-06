/* Real Chromium/forms/MySQL; provider responses are isolated Laravel HTTP fakes. */
const { chromium }=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs=require('node:fs'); const assert=require('node:assert/strict'); const {execFileSync}=require('node:child_process');
const out='storage/app/phase10'; const login=JSON.parse(fs.readFileSync(out+'/browser-login.json','utf8')); const base='http://127.0.0.1:8010';
const result={base,transport:'ISOLATED HTTP FAKES — NO LIVE API CALLS',checks:[],geometry:[],screenshots:[],console:[],network:[]};
const record=name=>{result.checks.push(name);console.log(name+': PASS');};
const reset=()=>execFileSync('php',['tests/Browser/ai-fixtures.php','clear-rate-limit']);
const shot=async(page,name)=>{await page.screenshot({path:out+'/'+name+'.png',fullPage:true});result.screenshots.push(name+'.png');};
let browser,page;
(async()=>{
  browser=await chromium.launch({headless:true}); result.engine=browser.version();
  const context=await browser.newContext({viewport:{width:1440,height:1000}}); page=await context.newPage(); page.setDefaultTimeout(10000);
  page.on('pageerror',e=>result.console.push(e.message));page.on('console',m=>{if(m.type()==='error')result.console.push(m.text());});page.on('requestfailed',r=>result.network.push({url:r.url(),error:r.failure()?.errorText}));page.on('response',r=>{if(r.status()>=400)result.network.push({url:r.url(),status:r.status()});});
  const load=async path=>{await page.goto(base+path);await page.waitForLoadState('networkidle');};
  const click=async name=>{await page.getByRole('button',{name,exact:true}).click();await page.waitForLoadState('networkidle');};
  const alerts=async()=> (await page.locator('[role=alert]').allTextContents()).join('\n');
  const saved=async()=>assert.equal(await alerts(),'');
  await load('/admin/ai/providers'); assert.match(page.url(),/admin\/login/); await page.getByLabel('Email Address').fill(login.email);await page.getByLabel('Password',{exact:true}).fill(login.password);await click('Sign In');
  record('Guest redirect, owner sign-in and permission-gated AI navigation');
  const providers=[];
  for(const [key,name]of [['openai','OpenAI'],['anthropic','Anthropic Claude'],['gemini','Google Gemini'],['xai','xAI Grok'],['perplexity','Perplexity']]){
    reset(); await load('/admin/ai/providers/create');await page.getByLabel('Provider',{exact:true}).selectOption(key); assert.match(await page.getByLabel('Official API endpoint',{exact:true}).inputValue(),/^https:\/\//);
    await page.getByLabel('Display name',{exact:true}).fill('Synthetic browser '+name);await page.getByLabel('API key',{exact:true}).fill('synthetic-browser-key-'+key);await page.getByLabel('Text model identifier',{exact:true}).fill('synthetic-model-v1');await page.getByText('Provider active',{exact:true}).locator('..').locator('input[type=checkbox]').check();
    await click('Save Configuration');await saved();const id=Number(page.url().match(/providers\/(\d+)/)[1]);providers.push({key,id});
    assert.equal(await page.locator('[name=api_key]').inputValue(),'');assert(!(await page.content()).includes('synthetic-browser-key-'+key));
    const action=async name=>{const form=page.getByRole('button',{name,exact:true}).locator('..');await form.locator('input[name=confirm]').check();await click(name);await saved();};
    await action('Refresh Models');assert.match(await page.locator('main').innerText(),/completed/);assert.match(await page.locator('main').innerText(),/synthetic-model-v1/);
    await load('/admin/ai/providers/'+id+'/edit');assert.equal(await page.locator('datalist option[value="synthetic-model-v1"]').count(),1);await action('Test Connection');assert.match(await page.locator('main').innerText(),/ISOLATED TEST RESULT/);assert.match(await page.locator('main').innerText(),/completed/);
    await load('/admin/ai/providers/'+id+'/edit');assert.match(await page.locator('main').innerText(),/TEST ONLY — VERIFIED/);assert.doesNotMatch(await page.locator('main').innerText(),/CONNECTED/);
    if(key==='openai'){await action('Set Default Text Provider');await saved();}
    record(name+' configuration/encryption masking, actual form model discovery and test-only connection');
  }
  result.providers=providers; await load('/admin/ai/providers');await shot(page,'ai-providers-desktop');
  const openai=providers.find(p=>p.key==='openai');
  await load('/admin/ai/providers/'+openai.id+'/edit');await page.getByLabel('Replace API key (leave empty to keep existing)',{exact:true}).fill('synthetic-browser-key-replaced');await click('Save Configuration');await saved();assert.equal(await page.locator('[name=api_key]').inputValue(),'');assert.match(await page.locator('main').innerText(),/NOT TESTED/);
  await page.getByRole('button',{name:'Test Connection',exact:true}).locator('..').locator('input[name=confirm]').check();await click('Test Connection');await saved();
  record('Credential replacement, empty password rendering and verification invalidation');
  const runId=Number(page.url().match(/runs\/(\d+)/)[1]);result.runId=runId;
  for(const path of ['/admin/ai/generate','/admin/ai/runs']) assert.equal((await page.request.get(base+path)).status(),404,path);
  await load('/admin/ai/providers');
  assert.equal(await page.getByRole('link',{name:'Generate Draft',exact:true}).count(),0);
  assert.equal(await page.getByRole('link',{name:'Generation History',exact:true}).count(),0);
  record('Dedicated draft and history modules retired while individual provider results remain accessible');
  reset();const routes=['/admin/ai/providers','/admin/ai/providers/'+openai.id+'/edit','/admin/ai/providers?tab=sso','/admin/ai/providers?tab=openrouter','/admin/ai/runs/'+runId];
  for(const width of [320,360,375,390,414,430,768,820,1024,1280,1366,1440,1920]){await page.setViewportSize({width,height:900});for(const route of routes){await load(route);const m=await page.evaluate(()=>({client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,h1:document.querySelectorAll('h1').length}));result.geometry.push({width,route,...m});assert(m.scroll<=m.client,'Overflow '+route+' '+width);assert.equal(m.h1,1);}if([375,1440].includes(width)){await load('/admin/ai/providers');await shot(page,'ai-providers-'+width);await load('/admin/ai/providers/'+openai.id+'/edit');await shot(page,'ai-configuration-'+width);}}
  record('Five AI pages across 13 viewport widths, one h1 and no page overflow');
  await page.setViewportSize({width:1440,height:1000});await load('/admin/ai/providers/'+openai.id+'/edit');await page.getByText('Provider active',{exact:true}).locator('..').locator('input[type=checkbox]').uncheck();await click('Save Configuration');await saved();
  await load('/admin/ai/providers/'+openai.id+'/edit');assert.match(await page.locator('main').innerText(),/DISABLED/);record('Deactivated provider reports a disabled connection');
  assert.equal((await page.request.post(base+'/admin/ai/providers/quick-connect',{form:{}})).status(),419);record('Browser-session CSRF protection');
  const inspection=JSON.parse(execFileSync('php',['tests/Browser/ai-fixtures.php','inspect'],{encoding:'utf8'}));assert(inspection.providers.every(p=>p.credential_encrypted));assert(inspection.runs.every(r=>r.input_encrypted));fs.writeFileSync(out+'/browser-db-state.json',JSON.stringify(inspection,null,2));
  assert.equal(result.console.length,0);assert.equal(result.network.length,0);result.outcome='PASS';
})().catch(async error=>{result.outcome='FAIL';result.error=error.stack;console.error(error.stack);if(page)await shot(page,'ai-failure').catch(()=>{});process.exitCode=1;}).finally(async()=>{fs.writeFileSync(out+'/browser-results.json',JSON.stringify(result,null,2));if(browser)await browser.close();});
