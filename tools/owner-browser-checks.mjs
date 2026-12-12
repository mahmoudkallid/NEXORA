// Browser checks use a disposable SQLite database, never nexora/MySQL.
import {spawn, spawnSync} from 'node:child_process';
import {mkdirSync, writeFileSync, existsSync, unlinkSync} from 'node:fs';
import {resolve, dirname, sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const scratch = resolve(root, '.cache/owner-browser'), reports = resolve(root, 'docs/owner');
mkdirSync(scratch, {recursive: true}); mkdirSync(reports, {recursive: true});
const storage=resolve(scratch,'storage');
for(const dir of ['app/private','framework/views','framework/cache/data','framework/sessions','logs'])mkdirSync(resolve(storage,dir),{recursive:true});
const db = resolve(scratch, 'checks.sqlite'); assert(db.startsWith(root + sep));
if (existsSync(db)) unlinkSync(db);
writeFileSync(db, '');
const delay = ms => new Promise(r => setTimeout(r, ms));
async function freePort() {
 const s = createServer(); await new Promise(r => s.listen(0, '127.0.0.1', r));
 const p = s.address().port; await new Promise(r => s.close(r)); return p;
}
const port = await freePort(), debugPort = await freePort(), origin = `http://127.0.0.1:${port}`;
const env = {...process.env, APP_ENV: 'local', APP_DEBUG: 'false', APP_URL: origin, DB_CONNECTION: 'sqlite', DB_DATABASE: db, LARAVEL_STORAGE_PATH:storage,
 SESSION_DRIVER: 'database', SESSION_COOKIE: 'nexora_browser_check', CACHE_STORE: 'database', BCRYPT_ROUNDS: '4'};
const php = process.env.NEXORA_PHP || 'C:/xampp/php/php.exe';
function runPhp(args, input) {
 const r = spawnSync(php, args, {cwd: root, env, input, encoding: 'utf8', windowsHide: true});
 if (r.status !== 0) throw Error(r.stderr || r.stdout || String(r.error));
 return r.stdout.trim();
}
runPhp(['artisan', 'migrate', '--seed', '--no-interaction', '--no-ansi']);
assert.equal(resolve(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';echo $app->storagePath();`)),storage);
const server = spawn(php, ['-d', 'variables_order=EGPCS', '-S', `127.0.0.1:${port}`, '-t', resolve(root, 'public'), resolve(root, 'server.php')], {cwd: resolve(root, 'public'), env, windowsHide: true, stdio: 'ignore'});
const chrome = spawn(process.env.NEXORA_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', [
 '--headless=new', '--disable-webgl', '--no-first-run', '--no-default-browser-check', '--disable-background-networking', '--disable-sync', '--disable-extensions',
 `--remote-debugging-port=${debugPort}`, `--user-data-dir=${resolve(scratch, 'chrome-'+Date.now())}`, 'about:blank',
], {cwd: root, windowsHide: true, stdio: 'ignore'});
let ws, id = 0; const pending = new Map(), errors = [], checks = [], viewports = [];
server.on('error', e => errors.push(e.message)); chrome.on('error', e => errors.push(e.message));
async function until(op, label, timeout = 18000) {
 const start = Date.now();
 while (Date.now() - start < timeout) { try { const v = await op(); if (v) return v; } catch {} await delay(100); }
 throw Error(`Timed out: ${label}`);
}
function cdp(method, params = {}) {
 return new Promise((resolve, reject) => {
  const key = ++id, timer = setTimeout(() => { pending.delete(key); reject(Error(`CDP timeout: ${method}`)); }, 15000);
  pending.set(key, {resolve, reject, timer}); ws.send(JSON.stringify({id: key, method, params}));
 });
}
async function evaluate(expression) {
 const r = await cdp('Runtime.evaluate', {expression, awaitPromise: true, returnByValue: true});
 if (r.exceptionDetails) throw Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
 return r.result.value;
}
async function navigate(path) {
 await cdp('Page.navigate', {url: origin + path});
 await until(() => evaluate(`document.readyState === 'complete' && !!window.NexoraOwnerClient`), 'page ready');
}
const fill = values => evaluate(`Object.entries(${JSON.stringify(values)}).forEach(([s,v])=>{const el=document.querySelector(s);if(!el)throw Error('Missing '+s);el.value=v;el.dispatchEvent(new Event('input',{bubbles:true}));})`);
const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
const wait = (predicate, label) => until(() => evaluate(`document.readyState==='complete' && !!window.NexoraOwnerClient && (${predicate})`), label);
const check = name => { checks.push(name); process.stdout.write(`PASS ${name}\n`); };
async function screenshot(name) {
 await evaluate(`new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))`);
 const viewport = await evaluate(`({width:innerWidth,scrollWidth:document.documentElement.scrollWidth,scrollX,bodyWidth:document.body.getBoundingClientRect().width,mainLeft:document.querySelector('main').getBoundingClientRect().left,brandRight:document.querySelector('a').getBoundingClientRect().right})`);
 viewports.push({name, ...viewport});
 const r = await cdp('Page.captureScreenshot', {format: 'png', captureBeyondViewport: false});
 writeFileSync(resolve(reports, name), Buffer.from(r.data, 'base64'));
}
async function logout() {
 await navigate('/customer/account.html'); await click('[data-logout]');
 await wait(`location.pathname === '/customer/auth.html' && !!document.querySelector('#loginForm')`, 'logout');
}
const password = 'Browser-private-123', email = 'browser-check@example.com';
async function login() {
 await fill({'#loginEmail': email, '#loginPassword': password}); await click('#loginForm .main-btn');
}

runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=new App\\Models\\Admin;$u->fill(['name'=>'Browser Owner','email'=>'browser-check@example.com','password'=>'Browser-private-123','status'=>'active']);$u->forceFill(['super_admin'=>true])->save();$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','owner')->value('id')]);`);
const inUI=expression=>evaluate(`(()=>{const frame=document.querySelector('#ownerNeonFrame');return (frame?.contentWindow||window).eval(${JSON.stringify(expression)});})()`);
const uiFill=values=>inUI(`Object.entries(${JSON.stringify(values)}).forEach(([s,v])=>{const el=document.querySelector(s);el.value=v;el.dispatchEvent(new Event('input',{bubbles:true}));})`);
const uiClick=selector=>inUI(`document.querySelector(${JSON.stringify(selector)}).click()`);
async function frameReady(){await until(()=>inUI(`!!window.NexoraOwnerClient && !!document.querySelector('#login')`),'owner frame ready');}
async function light(){await inUI(`document.querySelector('#soundToggle').click();if(document.body.dataset.on!=='true')document.querySelector('#cordBead').dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',bubbles:true}))`);}
async function ownerLogin(){await frameReady();await light();await uiFill({'#ownerUser':email,'#ownerPin':password});await uiClick('#submitBtn');}
async function ownerLogout(){await navigate('/owner/dashboard');await click('[data-act=logout]');await wait(`location.pathname==='/owner/index.html'&&!!document.querySelector('#ownerNeonFrame')`,'owner logout');await frameReady();}
const waitForError=()=>until(()=>inUI(`!!document.querySelector('#loginError').textContent && !document.querySelector('#submitBtn').disabled`),'server validation');
const mallChecks=[];
const mallCheck=name=>{mallChecks.push(name);check(name);};
const mallRows=()=>JSON.parse(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('malls')->select(['id','slug','name','city','description','status','deleted_at','cover_path','version'])->orderBy('id')->get()->toJson();`));
async function checkMalls(){
 await navigate('/owner/dashboard#malls');await wait(`!!document.querySelector('[data-act=addMall]')`,'mall directory');
 await evaluate(`localStorage.setItem(PlatformOwner.key,JSON.stringify({version:1,revision:23,malls:{fake:{name:'must not import'}},customers:{},settings:{name:'NEXORA',logo:'',contact:'',showPaused:false,alerts:true,order:'name'}}))`);
 await navigate('/owner/dashboard#malls');
 assert.equal(await evaluate(`PlatformOwner.snapshot().malls.length`),1);
 assert.equal(await evaluate(`document.querySelector('.mall h2').textContent`),'مول الحمرا');
 const oldRegister=await evaluate(`localStorage.getItem(PlatformOwner.key)`);
 mallCheck('mall directory uses server records and ignores legacy local mall overrides');
 await click('[data-act=addMall]');await fill({'#mallForm [name=name]':'مول المتصفح','#mallForm [name=city]':'حلب','#mallForm [name=description]':'بيانات محفوظة على الخادم','#mallForm [name=cover]':'mall-discovery.jpg'});
 await screenshot('owner-mall-form-mobile.png');
 assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);
 await click('#mallForm button.primary');await wait(`!document.querySelector('#dialog').open&&PlatformOwner.snapshot().malls.length===2`,'create mall');
 let row=mallRows().find(m=>m.slug!=='alhamra');assert.equal(row.name,'مول المتصفح');assert.equal(row.city,'حلب');
 const slug=row.slug,recordId=row.id,entry=()=>`PlatformOwner.snapshot().malls.find(m=>m.recordId===${recordId})`;
 mallCheck('existing add form saves Arabic mall fields to SQL and fits the phone viewport');
 await fill({'[name=mallQ]':'حلب'});assert.equal(await evaluate(`document.querySelectorAll('.mall').length`),1);
 await fill({'[name=mallQ]':''});mallCheck('existing name and city search filters the server-backed mall list');
 await click('[data-act=addMall]');await fill({'#mallForm [name=name]':'مول المتصفح','#mallForm [name=city]':'حلب'});await click('#mallForm button.primary');
 await wait(`!!document.querySelector('#sheet .error').textContent&&!document.querySelector('#mallForm button.primary').disabled`,'duplicate validation');
 assert.equal(await evaluate(`document.querySelector('#mallForm [name=name]').value`),'مول المتصفح');assert.equal(mallRows().length,2);await click('#sheet [data-act=close]');
 mallCheck('duplicate name and city are rejected without closing the form or losing input');
 const selectAction=act=>`[data-act="${act}"][data-id="${slug}"]`;
 await click(selectAction('editMall'));await fill({'#mallForm [name=name]':'مول المتصفح المعدّل'});
 const png=await evaluate(`(()=>{const c=document.createElement('canvas');c.width=12;c.height=12;c.getContext('2d').fillRect(0,0,12,12);return c.toDataURL('image/png').split(',')[1]})()`);
 const fixture=resolve(scratch,'cover.png');writeFileSync(fixture,Buffer.from(png,'base64'));
 const doc=await cdp('DOM.getDocument');const fileInput=await cdp('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'#mallForm [name=file]'});
 await cdp('DOM.setFileInputFiles',{nodeId:fileInput.nodeId,files:[fixture]});await click('#mallForm button.primary');
 await wait(`!document.querySelector('#dialog').open&&${entry()}.uploadedCover`,'cover upload');
 assert.equal(mallRows().find(m=>m.id===recordId).name,'مول المتصفح المعدّل');
 const uploadedPath=mallRows().find(m=>m.id===recordId).cover_path;
 assert(existsSync(resolve(storage,'app/private',uploadedPath)),'HTTP fixture upload must use the isolated storage directory');
 assert.equal(existsSync(resolve(root,'storage/app/private',uploadedPath)),false,'HTTP fixture upload must not enter real private storage');
 await wait(`document.querySelector(${JSON.stringify(selectAction('detailMall'))}).closest('.mall').querySelector('img').naturalWidth===12`,'uploaded cover display');
 mallCheck('editing uploads a real PNG and displays its protected server cover');
 await click(selectAction('editMall'));assert.equal(await evaluate(`document.querySelector('#mallForm [name=cover]').value`),'stored');
 await fill({'#mallForm [name=description]':'تعديل يحتفظ بالغلاف'});await click('#mallForm button.primary');
 await wait(`!document.querySelector('#dialog').open&&${entry()}.version===3`,'preserve cover');
 mallCheck('editing other fields preserves the previously uploaded cover');
 await click(selectAction('editMall'));await fill({'#mallForm [name=name]':'مسودة قديمة'});
 await evaluate(`NexoraOwnerClient.request('/owner/malls/${recordId}','PUT',{name:'تعديل أحدث',city:'حلب',description:'جلسة ثانية',state:'active',cover:'stored',version:3})`);
 await click('#mallForm button.primary');await wait(`document.querySelector('#sheet .error').textContent.includes('جلسة أخرى')`,'version conflict');
 assert.equal(await evaluate(`document.querySelector('#mallForm [name=name]').value`),'مسودة قديمة');assert.equal(mallRows().find(m=>m.id===recordId).name,'تعديل أحدث');
 await click('#sheet [data-act=close]');mallCheck('stale modal edits receive a conflict and preserve the draft instead of overwriting newer data');
 await click(selectAction('mall-paused'));await click('#sheet [data-act=commit]');await wait(`!document.querySelector('#dialog').open&&${entry()}.state==='paused'`,'pause mall');
 assert.equal(mallRows().find(m=>m.id===recordId).status,'inactive');
 await click('#toast [data-act=undo]');await wait(`${entry()}.state==='active'`,'undo mall pause');assert.equal(mallRows().find(m=>m.id===recordId).status,'active');
 mallCheck('pause and the existing Undo button both update the server state');
 await click(selectAction('mall-archived'));await click('#sheet [data-act=commit]');await wait(`!document.querySelector('#dialog').open&&${entry()}.state==='archived'`,'archive mall');
 assert(mallRows().find(m=>m.id===recordId).deleted_at);assert.equal(mallRows().length,2);
 await fill({'[name=mallState]':'archived'});assert.equal(await evaluate(`document.querySelectorAll('.mall').length`),1);
 await click(selectAction('mall-active'));await click('#sheet [data-act=commit]');await wait(`!document.querySelector('#dialog').open&&${entry()}.state==='active'`,'restore mall');
 assert.equal(mallRows().find(m=>m.id===recordId).deleted_at,null);await fill({'[name=mallState]':'current'});
 mallCheck('archive filtering and restoration retain the same SQL record and uploaded cover');
 assert.equal(await evaluate(`localStorage.getItem(PlatformOwner.key)`),oldRegister);
 await evaluate('localStorage.clear()');await navigate('/owner/dashboard#malls');
 assert.equal(await evaluate(`${entry()}.name`),'تعديل أحدث');assert.equal(await evaluate(`${entry()}.uploadedCover`),true);
 mallCheck('mall changes survive browser storage removal and a fresh server-rendered page');
 const noCsrf=await evaluate(`fetch('/owner/malls',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json'},body:JSON.stringify({name:'Forbidden',city:'city',state:'active',cover:'mall-hero.jpg'})}).then(r=>r.status)`);
 assert.equal(noCsrf,419);assert.equal(mallRows().length,2);mallCheck('real HTTP rejects a mall write without a CSRF token');
 await cdp('Emulation.setDeviceMetricsOverride',{width:1365,height:900,deviceScaleFactor:1,mobile:false});await navigate('/owner/dashboard#malls');
 await screenshot('owner-malls-desktop.png');await click(selectAction('detailMall'));await screenshot('owner-mall-details-desktop.png');await click('#sheet [data-act=close]');
 assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);mallCheck('mall cards and details render at desktop width without horizontal overflow');
 writeFileSync(resolve(root,'docs/owner-malls/browser-checks.json'),JSON.stringify({date:'2026-11-24',browser:'Chrome headless',database:'disposable SQLite; real MySQL records untouched',checks:mallChecks},null,2)+'\n');
}
try{
 await until(async()=>(await fetch(origin+'/up')).ok,'PHP server');
 const target=await until(async()=>(await(await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x=>x.type==='page'),'Chrome');
 ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((r,reject)=>{ws.addEventListener('open',r,{once:true});ws.addEventListener('error',reject,{once:true});});
 ws.addEventListener('message',event=>{const m=JSON.parse(event.data),p=pending.get(m.id);if(p){clearTimeout(p.timer);pending.delete(m.id);m.error?p.reject(Error(m.error.message)):p.resolve(m.result);}if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text);});
 await cdp('Page.enable');await cdp('Runtime.enable');await cdp('Network.enable');await cdp('Page.bringToFront');await cdp('Network.clearBrowserCookies');
 // Functional checks stay local; loaded-font geometry is checked separately against the approved source.
 await cdp('Network.setBlockedURLs',{urls:['*fonts.googleapis.com*','*fonts.gstatic.com*']});
 await cdp('Emulation.setDeviceMetricsOverride',{width:1365,height:900,deviceScaleFactor:1,mobile:false});
 await navigate('/owner/index.html');await frameReady();
 await evaluate(`sessionStorage.setItem('nexora.phase8.owner-session','demo');document.querySelector('#ownerNeonFrame').contentWindow.eval("parent.postMessage({type:'NEXORA_OWNER_NEON_LOGIN',user:'owner',pin:'demo'},location.origin)")`);
 await delay(200);assert.equal(await evaluate(`!!document.querySelector('#ownerNeonFrame')`),true);
 assert.equal(await evaluate(`fetch('/owner/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.status)`),401);check('legacy demo storage and postMessage cannot authenticate an owner');
 assert.equal(await inUI(`document.body.dataset.on`),'false');await light();assert.equal(await inUI(`document.body.dataset.on`),'true');
 for(const theme of ['amber','cyan','rose','mint','moonlight']){await uiClick(`[data-color=${theme}]`);assert.equal(await inUI(`document.body.dataset.color`),theme);}
 await uiClick('[data-color=amber]');await screenshot('owner-login-desktop.png');check('original cord interaction and all five lamp themes still work');
 await uiFill({'#ownerPin':'temporary'});await uiClick('#eyeToggle');assert.equal(await inUI(`document.querySelector('#ownerPin').type`),'text');await uiClick('#eyeToggle');
 await uiFill({'#ownerUser':email,'#ownerPin':'wrong-password'});await uiClick('#submitBtn');await waitForError();assert.equal(await inUI(`document.querySelector('#ownerPin').value`),'');check('wrong password is rejected and cleared without changing the lamp');
 await uiFill({'#ownerPin':password});await uiClick('#submitBtn');
 await wait(`location.pathname==='/owner/security.html'&&!!document.querySelector('#ownerPasswordGroup')`,'mandatory enrollment');
 assert.equal(await evaluate(`fetch('/owner/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.status)`),423);check('password login redirects an unenrolled owner to mandatory 2FA');
 await uiFill({'#ownerPin':password});await uiClick('#submitBtn');await wait(`!!document.querySelector('#ownerQr svg')`,'owner QR');
 assert.equal(await evaluate(`document.querySelector('#ownerRecovery').hidden`),true);check('owner enrollment shows QR without exposing recovery codes before confirmation');
 const code=runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=App\\Models\\Admin::firstOrFail();echo app(PragmaRX\\Google2FA\\Google2FA::class)->getCurrentOtp(Illuminate\\Support\\Facades\\Crypt::decrypt($u->two_factor_secret));`);
 await uiFill({'#ownerCode':code==='000000'?'111111':'000000'});await uiClick('#submitBtn');await waitForError();
 await uiFill({'#ownerCode':code});await uiClick('#submitBtn');await wait(`document.querySelectorAll('#ownerRecoveryList code').length===8`,'owner TOTP confirmation');
 const recovery=await evaluate(`[...document.querySelectorAll('#ownerRecoveryList code')].map(e=>e.textContent)`);check('correct TOTP confirms owner enrollment and reveals eight recovery codes');
 await uiClick('#submitBtn');await wait(`location.pathname==='/owner/dashboard'&&!!document.querySelector('.shell')`,'owner dashboard');
 assert.equal(await evaluate(`fetch('/admin/dashboard/roles',{headers:{Accept:'application/json'}}).then(r=>r.status)`),200);check('verified owner can render the dashboard and reach role-protected backend routes');
 await screenshot('owner-dashboard-desktop.png');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('[data-act=security]')`,'security link');await click('[data-act=security]');await wait(`location.pathname==='/owner/security.html'&&NexoraOwnerClient.state.mode==='security'`,'recovery management');
 await uiFill({'#ownerPin':password});await uiClick('#submitBtn');await wait(`document.querySelectorAll('#ownerRecoveryList code').length===8`,'new recovery codes');
 const fresh=await evaluate(`[...document.querySelectorAll('#ownerRecoveryList code')].map(e=>e.textContent)`);assert.equal(fresh.some(c=>recovery.includes(c)),false);check('security link opens recovery management and regeneration invalidates old codes');
 await ownerLogout();await ownerLogin();await wait(`location.pathname==='/owner/two-factor-challenge.html'&&!!document.querySelector('#ownerUser')`,'owner challenge');
 assert.equal(await evaluate(`fetch('/owner/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.status)`),401);check('password alone cannot enter the owner dashboard when 2FA is enabled');
 await uiFill({'#ownerPin':recovery[0]});await uiClick('#submitBtn');await waitForError();
 await uiFill({'#ownerPin':fresh[0]});await uiClick('#submitBtn');await wait(`location.pathname==='/owner/dashboard'&&!!document.querySelector('.shell')`,'recovery authentication');check('expired recovery code is rejected and a fresh recovery code completes login');
 await ownerLogout();await ownerLogin();await wait(`location.pathname==='/owner/two-factor-challenge.html'&&!!document.querySelector('#ownerUser')`,'replay challenge');
 await uiFill({'#ownerPin':fresh[0]});await uiClick('#submitBtn');await waitForError();assert.equal(await evaluate('location.pathname'),'/owner/two-factor-challenge.html');check('owner recovery code cannot be used twice');
 await uiFill({'#ownerPin':fresh[1]});await uiClick('#submitBtn');await wait(`location.pathname==='/owner/dashboard'&&!!document.querySelector('.shell')`,'fresh second recovery');
 const disable=await evaluate(`fetch('/auth/owner/two-factor',{method:'DELETE',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({password:${JSON.stringify(password)}})}).then(r=>r.status)`);assert.equal(disable,403);check('mandatory owner 2FA cannot be disabled');
 await cdp('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await ownerLogout();await frameReady();await light();
 assert.equal(await inUI(`document.documentElement.scrollWidth<=innerWidth`),true);await screenshot('owner-login-mobile.png');check('lamp login fits a 390px phone viewport');
 await ownerLogin();await wait(`location.pathname==='/owner/two-factor-challenge.html'&&!!document.querySelector('#ownerUser')`,'mobile owner challenge');
 await uiFill({'#ownerPin':fresh[2]});await uiClick('#submitBtn');await wait(`location.pathname==='/owner/dashboard'&&!!document.querySelector('.shell')`,'mobile recovery login');
 await click('.mobile');assert.equal(await evaluate(`document.body.classList.contains('open')`),true);await click('.mobile');check('phone recovery login reaches the protected dashboard and its mobile navigation works');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('[data-act=security]')`,'phone security link');await click('[data-act=security]');await wait(`location.pathname==='/owner/security.html'&&!!document.querySelector('#ownerPin')`,'phone security management');
 assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);check('owner security management fits the phone viewport');
  await checkMalls();
 const stored=await evaluate(`JSON.stringify({...localStorage,...sessionStorage})`);assert.equal(stored.includes(password),false);assert.equal(fresh.some(c=>stored.includes(c)),false);check('owner password and recovery codes are absent from browser storage');
 assert.deepEqual(errors,[]);check('owner flow has no uncaught JavaScript exceptions');
 writeFileSync(resolve(reports,'browser-checks.json'),JSON.stringify({date:'2026-11-24',browser:'Chrome headless',database:'disposable SQLite; real MySQL untouched',checks,exceptions:errors},null,2)+'\n');
}catch(error){if(ws?.readyState===WebSocket.OPEN){try{console.error(JSON.stringify(await evaluate(`({path:location.pathname,ready:document.readyState,on:document.body.dataset.on,error:document.querySelector('#loginError')?.textContent})`)));}catch{}}console.error(error.stack);process.exitCode=1;}
finally{if(ws?.readyState===WebSocket.OPEN){try{await cdp('Browser.close');}catch{}ws.close();}chrome.kill();server.kill();for(const p of pending.values())clearTimeout(p.timer);}
