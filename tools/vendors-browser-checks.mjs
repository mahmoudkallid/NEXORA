// Real HTTP and browser checks use disposable SQL, sessions, storage and Chrome profiles.
import {spawn,spawnSync} from 'node:child_process';
import {mkdirSync,writeFileSync,existsSync,unlinkSync} from 'node:fs';
import {resolve,dirname,sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..'),scratch=resolve(root,'.cache/vendor-browser'),reports=resolve(root,'docs/vendor-security');
const storage=resolve(scratch,'storage'),db=resolve(scratch,'checks.sqlite');
assert(db.startsWith(root+sep));
for(const dir of [scratch,reports,...['app/private','framework/views','framework/cache/data','framework/sessions','logs'].map(d=>resolve(storage,d))])mkdirSync(dir,{recursive:true});
if(existsSync(db))unlinkSync(db);writeFileSync(db,'');
const delay=ms=>new Promise(r=>setTimeout(r,ms));
async function freePort(){const s=createServer();await new Promise(r=>s.listen(0,'127.0.0.1',r));const p=s.address().port;await new Promise(r=>s.close(r));return p;}
const port=await freePort(),debugPort=await freePort(),origin=`http://127.0.0.1:${port}`;
const env={...process.env,APP_ENV:'local',APP_DEBUG:'false',APP_URL:origin,DB_CONNECTION:'sqlite',DB_DATABASE:db,LARAVEL_STORAGE_PATH:storage,SESSION_DRIVER:'database',SESSION_COOKIE:'nexora_managers_check',CACHE_STORE:'database',BCRYPT_ROUNDS:'4'};
const php=process.env.NEXORA_PHP||'C:/xampp/php/php.exe';
function runPhp(args,input){const r=spawnSync(php,args,{cwd:root,env,input,encoding:'utf8',windowsHide:true});if(r.status!==0)throw Error(r.stderr||r.stdout||String(r.error));return r.stdout.trim();}
const boot=`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();`;
runPhp(['artisan','migrate','--seed','--no-interaction','--no-ansi']);
runPhp([],boot+`$m=App\\Models\\Mall::where('slug','alhamra')->firstOrFail();$u=App\\Models\\Admin::create(['name'=>'QA Manager','email'=>'manager-browser@example.test','password'=>'Browser-private-123','status'=>'active','mall_id'=>$m->id]);$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','mall_manager')->value('id')]);$m->stores()->create(['name'=>'متجر التاجر الحقيقي','slug'=>'vendor-check','category'=>'fashion','status'=>'active','unit'=>'G-101']);$other=App\\Models\\Mall::create(['name'=>'مول آخر','slug'=>'other','city'=>'حلب','status'=>'active']);$other->stores()->create(['name'=>'Secret Other Store','slug'=>'secret','status'=>'active']);`);
const server=spawn(php,['-d','variables_order=EGPCS','-S',`127.0.0.1:${port}`,'-t',resolve(root,'public'),resolve(root,'server.php')],{cwd:resolve(root,'public'),env,windowsHide:true,stdio:'ignore'});
const chrome=spawn(process.env.NEXORA_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-webgl','--no-first-run','--no-default-browser-check','--disable-background-networking','--disable-sync','--disable-extensions',`--remote-debugging-port=${debugPort}`,`--user-data-dir=${resolve(scratch,'chrome-'+Date.now())}`,'about:blank'],{cwd:root,windowsHide:true,stdio:'ignore'});
const pending=new Map(),checks=[],exceptions=[];let ws,sequence=0;
async function until(fn,label,timeout=18000){const start=Date.now();while(Date.now()-start<timeout){try{const value=await fn();if(value)return value;}catch{}await delay(100);}throw Error('Timed out: '+label);}
function cdp(method,params={}){return new Promise((resolve,reject)=>{const id=++sequence,timer=setTimeout(()=>{pending.delete(id);reject(Error('CDP timeout: '+method));},15000);pending.set(id,{resolve,reject,timer});ws.send(JSON.stringify({id,method,params}));});}
async function evaluate(expression){const r=await cdp('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;}
const wait=(expression,label)=>until(()=>evaluate(`document.readyState==='complete' && (${expression})`),label);
async function navigate(path){await cdp('Page.navigate',{url:origin+path});await wait(`!!(window.NexoraVendorClient||window.NexoraAdminClient)`,'page bridge');}
const click=selector=>evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
const fill=values=>evaluate(`Object.entries(${JSON.stringify(values)}).forEach(([s,v])=>{const e=document.querySelector(s);if(!e)throw Error('Missing '+s);e.value=v;e.dispatchEvent(new Event('input',{bubbles:true}));})`);
const check=name=>{checks.push(name);console.log('PASS '+name);};
const managerEmail='manager-browser@example.test',password='Browser-private-123';
async function screenshot(name){await delay(500);const r=await cdp('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});writeFileSync(resolve(reports,name),Buffer.from(r.data,'base64'));}
async function managerLogin(){await fill({'#username':managerEmail,'#password':password});await click('.panda-login button[type=submit]');}
async function managerLogout(){await click('[data-act=logout]');await wait(`location.pathname==='/admin/index.html'&&!!document.querySelector('#username')`,'manager logout');}
const vendorEmail='vendor-browser@example.test';
const vendor=()=>JSON.parse(runPhp([],boot+`echo json_encode(App\\Models\\User::where('email','${vendorEmail}')->firstOrFail()->vendorData(),JSON_UNESCAPED_UNICODE);`));
const codes=()=>JSON.parse(runPhp([],boot+`echo json_encode(App\\Models\\User::where('email','${vendorEmail}')->firstOrFail()->recoveryCodes());`));
const vendorLogin=async()=>{await fill({'#vendor-merchant':vendorEmail,'#vendor-password':password});await click('.login input[type=submit]');};
const vendorLogout=async()=>{await click('[data-act=logout]');await wait(`location.pathname==='/vendor/index.html'&&!!document.querySelector('#vendor-merchant')`,'vendor logout');};
const accountEditor=async()=>{await click('#section [data-act=account][data-id="'+vendor().id+'"]');await wait(`!!document.querySelector('#panel form[data-form=account]')`,'vendor account editor');};
try{
 await until(async()=>(await fetch(origin+'/up')).ok,'PHP server');
 const target=await until(async()=>(await(await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x=>x.type==='page'),'Chrome');
 ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((r,j)=>{ws.addEventListener('open',r,{once:true});ws.addEventListener('error',j,{once:true});});
 ws.addEventListener('message',event=>{const r=JSON.parse(event.data),p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(Error(r.error.message)):p.resolve(r.result);}if(r.method==='Runtime.exceptionThrown')exceptions.push(r.params.exceptionDetails.exception?.description||r.params.exceptionDetails.text);});
 await cdp('Page.enable');await cdp('Runtime.enable');await cdp('Network.enable');await cdp('Network.setBlockedURLs',{urls:['*fonts.googleapis.com*','*fonts.gstatic.com*']});
 await cdp('Page.bringToFront');await cdp('Emulation.setDeviceMetricsOverride',{width:1365,height:900,deviceScaleFactor:1,mobile:false});
 await navigate('/admin/index.html');await managerLogin();await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'manager login');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('#section [data-act=account]')`,'manager settings account control');await click('[data-act=account]');
 await fill({'#panel [name=name]':'تاجر الاختبار','#panel [name=email]':vendorEmail,'#panel [name=password]':password,'#panel [name=password_confirmation]':password});
 await screenshot('manager-create-vendor-1365.png');await click('#panel button.primary');await wait(`!document.querySelector('#panel').open&&NexoraAdminState.data.d.accounts.length===1`,'vendor created');
 assert.equal(vendor().store,'1');assert.equal(vendor().twoFactorEnabled,false);assert.equal(vendor().version,1);check('existing manager account control creates a real vendor linked to its own SQL store');
 const csrf=await evaluate(`fetch('/admin/dashboard/vendors',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json'},body:'{}'}).then(r=>r.status)`);assert.equal(csrf,419);check('vendor account creation requires CSRF over real HTTP');
 await accountEditor();assert.equal(await evaluate(`document.querySelector('#vendorAccountPassword').hidden`),true);assert.equal(await evaluate(`document.querySelector('#panel [name=password]').value`),'');
 await fill({'#panel [name=status]':'inactive'});await click('#panel button.primary');await wait(`!document.querySelector('#panel').open&&NexoraAdminState.data.d.accounts[0].status==='inactive'`,'account paused');
 await accountEditor();await fill({'#panel [name=status]':'active'});await click('#panel button.primary');await wait(`!document.querySelector('#panel').open&&NexoraAdminState.data.d.accounts[0].status==='active'`,'account active');
 assert.equal(vendor().version,3);check('manager edits and pauses the account without exposing its password or changing its assigned store');
 assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/vendors','POST',{name:'Forbidden',email:'other@example.test',store:2,status:'active',password:${JSON.stringify(password)},password_confirmation:${JSON.stringify(password)}}).then(()=>200).catch(e=>e.status)`),422);
 check('manager cannot assign an account to another mall store');
 await managerLogout();await navigate('/vendor/index.html');await evaluate(`sessionStorage.setItem('nexora.phase5.vendor-session','secret');sessionStorage.setItem('nexora.phase5.merchant','Fake');localStorage.setItem('nexora.phase5.store.1','malformed old demo bytes')`);await navigate('/vendor/index.html');
 assert.equal(await evaluate(`!!document.querySelector('.entry .square')`),true);assert.equal(await evaluate(`fetch('/vendor/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.status)`),401);
 assert.deepEqual(await evaluate(`[...document.querySelectorAll('.square i')].map(e=>getComputedStyle(e).animationDuration)`),['6s','4s','10s']);
 await click('[data-act=toggleVendorPassword]');assert.equal(await evaluate(`document.querySelector('#vendor-password').type`),'text');await click('[data-act=toggleVendorPassword]');
 await screenshot('vendor-login-1365.png');check('legacy demo sessions grant no access and original rings and password visibility still work');
 await fill({'#vendor-merchant':vendorEmail,'#vendor-password':'wrong-password'});await click('.login input[type=submit]');await wait(`!document.querySelector('#toast').hidden&&!document.querySelector('.login input[type=submit]').disabled`,'wrong vendor password');assert.equal(await evaluate(`document.querySelector('#vendor-password').value`),'');
 await vendorLogin();await wait(`location.pathname==='/vendor/dashboard'&&!!document.querySelector('.workspace')`,'optional vendor login');
 assert.equal(vendor().twoFactorEnabled,false);assert.equal(await evaluate(`fetch('/vendor/dashboard',{credentials:'same-origin'}).then(r=>r.status)`),200);
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('a[href="/vendor/security.html"]')`,'optional security link');await click('a[href="/vendor/security.html"]');await wait(`!!document.querySelector('#vendorSecurity')`,'optional enrollment');check('unenrolled vendor enters with a password and opens optional enrollment from settings');
 await fill({'#vendorPassword':'wrong-password'});await click('#vendorSubmit');await wait(`!!document.querySelector('#vendorError').textContent&&!document.querySelector('#vendorSubmit').disabled`,'enrollment password error');
 await fill({'#vendorPassword':password});await click('#vendorSubmit');await wait(`!!document.querySelector('#vendorQr svg')`,'vendor QR');assert.equal(await evaluate(`document.querySelector('#vendorRecovery').hidden`),true);
 await screenshot('vendor-enrollment-1365.png');
 const otp=runPhp([],boot+`$u=App\\Models\\User::where('email','${vendorEmail}')->firstOrFail();echo app(PragmaRX\\Google2FA\\Google2FA::class)->getCurrentOtp(Illuminate\\Support\\Facades\\Crypt::decrypt($u->two_factor_secret));`);
 await fill({'#vendorCode':otp});await click('#vendorSubmit');await wait(`document.querySelectorAll('#vendorRecoveryList code').length===8`,'vendor recovery codes');assert.equal(vendor().twoFactorEnabled,true);const oldCodes=codes();
 await click('#vendorRecovery a');await wait(`location.pathname==='/vendor/dashboard'&&!!document.querySelector('.workspace')`,'vendor dashboard');check('QR enrollment confirms TOTP and shows eight private recovery codes');
 assert.equal(await evaluate(`VendorOrders.current()`),'1');assert.equal(await evaluate(`VendorData.original.stores.length`),1);assert.equal(await evaluate(`VendorData.inventory('1').length`),0);assert.equal(await evaluate(`VendorOrders.rows().length`),0);assert.equal(await evaluate(`document.body.textContent.includes('Secret Other Store')`),false);
 assert.equal(await evaluate(`NexoraVendorClient.request('/user/stores/2').then(()=>200).catch(e=>e.status)`),404);check('vendor sees only its SQL store with empty commerce records and cannot read another store');
 await navigate('/vendor/dashboard?store=2');assert.equal(await evaluate(`VendorOrders.current()`),'1');assert.equal(await evaluate(`localStorage.getItem('nexora.phase5.store.1')`),'malformed old demo bytes');check('URL and corrupted demo storage cannot switch the authenticated store');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('form[data-form=settings]')`,'store settings');await click('form[data-form=settings] button.primary');await wait(`document.querySelector('#toast').textContent.includes('المراحل القادمة')`,'future settings save blocked');assert.equal(await evaluate(`localStorage.getItem('nexora.phase5.store.1')`),'malformed old demo bytes');check('pending store settings never report a successful local demo save');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('a[href="/vendor/security.html"]')`,'vendor security link');await screenshot('vendor-settings-1365.png');await click('a[href="/vendor/security.html"]');await wait(`!!document.querySelector('#vendorSecurity')`,'vendor recovery management');
 await fill({'#vendorPassword':password});await click('#vendorSubmit');await wait(`document.querySelectorAll('#vendorRecoveryList code').length===8`,'regenerated recovery');const fresh=codes();assert.equal(fresh.some(c=>oldCodes.includes(c)),false);await click('#vendorRecovery a');await wait(`!!document.querySelector('.workspace')`,'return to vendor');
 check('vendor can regenerate recovery codes after voluntary enrollment');
 await vendorLogout();await vendorLogin();await wait(`location.pathname==='/vendor/two-factor-challenge.html'&&!!document.querySelector('#vendorChallenge')`,'vendor challenge');await click('#vendorUseRecovery');await fill({'#vendorRecoveryCode':oldCodes[0]});await click('#vendorSubmit');await wait(`!!document.querySelector('#vendorError').textContent&&!document.querySelector('#vendorSubmit').disabled`,'old recovery rejected');
 await fill({'#vendorRecoveryCode':fresh[0]});await click('#vendorSubmit');await wait(`!!document.querySelector('.workspace')`,'vendor recovery login');await vendorLogout();await vendorLogin();await wait(`!!document.querySelector('#vendorChallenge')`,'recovery replay challenge');await click('#vendorUseRecovery');await fill({'#vendorRecoveryCode':fresh[0]});await click('#vendorSubmit');await wait(`!!document.querySelector('#vendorError').textContent&&!document.querySelector('#vendorSubmit').disabled`,'recovery replay rejected');
 await fill({'#vendorRecoveryCode':fresh[1]});await click('#vendorSubmit');await wait(`!!document.querySelector('.workspace')`,'second vendor recovery');check('enabled login requires a challenge and rejects replaced or already consumed recovery codes');
 for(const width of [1365,390]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width===390});await navigate('/vendor/dashboard');assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);await screenshot(`vendor-dashboard-${width}.png`);
  if(width===390){await click('[data-act=menu]');assert.equal(await evaluate(`document.body.classList.contains('menu-open')`),true);await click('.shade');}
  await navigate('/vendor/security.html');assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);await screenshot(`vendor-security-${width}.png`);
 }
 check('vendor dashboard navigation and verification fit desktop and mobile');
 await fill({'#vendorPassword':'wrong-password'});await click('#vendorDisable');await wait(`!!document.querySelector('#vendorError').textContent&&!document.querySelector('#vendorDisable').disabled`,'disable password validation');assert.equal(vendor().twoFactorEnabled,true);
 await fill({'#vendorPassword':password});await click('#vendorDisable');await wait(`location.pathname==='/vendor/dashboard'&&!!document.querySelector('.workspace')`,'optional factor disabled');assert.equal(vendor().twoFactorEnabled,false);
 await vendorLogout();await vendorLogin();await wait(`location.pathname==='/vendor/dashboard'&&!!document.querySelector('.workspace')`,'password login after disable');check('vendor may disable 2FA with current password and later enter without a challenge');
 // Prepare confirmed test-only enrollment again to verify revision revocation after voluntary activation.
 runPhp([],boot+`$u=App\\Models\\User::where('email','${vendorEmail}')->firstOrFail();app(Laravel\\Fortify\\Actions\\EnableTwoFactorAuthentication::class)($u);$u->forceFill(['two_factor_confirmed_at'=>now()])->save();`);
 const reenabled=codes();fresh.splice(0,fresh.length,...reenabled);
 // This isolated fixture repeats logins; PHP tests cover the real rate limit.
 runPhp(['artisan','cache:clear','--no-ansi']);
 await navigate('/vendor/index.html');await vendorLogin();await wait(`!!document.querySelector('#vendorChallenge')`,'reenabled challenge');await click('#vendorUseRecovery');await fill({'#vendorRecoveryCode':fresh[0]});await click('#vendorSubmit');await wait(`!!document.querySelector('.workspace')`,'reenabled verified session');

 await navigate('/vendor/dashboard');runPhp([],boot+`App\\Models\\User::where('email','${vendorEmail}')->increment('version');`);await evaluate(`window.dispatchEvent(new Event('focus'))`);await wait(`location.pathname==='/vendor/index.html'&&!!document.querySelector('#vendor-merchant')`,'revoked vendor session');check('an account revision invalidates the previously verified vendor session');
 await vendorLogin();await wait(`!!document.querySelector('#vendorChallenge')`,'pending revision challenge');const before=codes();runPhp([],boot+`App\\Models\\User::where('email','${vendorEmail}')->increment('version');`);
 await click('#vendorUseRecovery');await fill({'#vendorRecoveryCode':fresh[2]});await click('#vendorSubmit');await wait(`!!document.querySelector('#vendorError').textContent&&!document.querySelector('#vendorSubmit').disabled`,'pending revision rejection');assert.deepEqual(codes(),before);check('revising an account invalidates a pending challenge without consuming its recovery code');
 await navigate('/vendor/index.html');await screenshot('vendor-login-390.png');const stored=await evaluate(`JSON.stringify({...localStorage,...sessionStorage})`);assert.equal(stored.includes(password),false);assert.equal([...oldCodes,...fresh].some(c=>stored.includes(c)),false);
 await navigate('/admin/index.html');await managerLogin();await wait(`!!document.querySelector('.workspace')`,'manager returns');await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('[data-act=account]')`,'mobile account list');await click('[data-act=account][data-id=""]');assert.equal(await evaluate(`document.querySelector('#panel').scrollWidth<=document.querySelector('#panel').clientWidth`),true);await screenshot('manager-create-vendor-390.png');
 check('manager account form fits mobile and vendor credentials never enter browser storage');assert.deepEqual(exceptions,[]);check('vendor identity and manager account flows have no uncaught JavaScript errors');
 writeFileSync(resolve(reports,'browser-checks.json'),JSON.stringify({date:'2026-11-25',database:'disposable SQLite',storage:'isolated scratch',external_fonts_blocked_in_functional_checks:true,checks,exceptions},null,2)+'\n');
}catch(error){try{console.error(JSON.stringify(await evaluate(`({path:location.pathname,hash:location.hash,ready:document.readyState,error:document.querySelector('#vendorError,#drawer [role=alert],#panel [role=alert],#toast')?.textContent})`)));}catch{}console.error(error.stack);process.exitCode=1;}
finally{if(ws?.readyState===WebSocket.OPEN){try{await cdp('Browser.close');}catch{}ws.close();}chrome.kill();server.kill();for(const p of pending.values())clearTimeout(p.timer);}
