// Browser checks use a disposable SQLite database, never nexora/MySQL.
import {spawn, spawnSync} from 'node:child_process';
import {mkdirSync, writeFileSync, existsSync, unlinkSync} from 'node:fs';
import {resolve, dirname, sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const scratch = resolve(root, '.cache/customer-browser'), reports = resolve(root, 'docs/phase3');
mkdirSync(scratch, {recursive: true}); mkdirSync(reports, {recursive: true});
const db = resolve(scratch, 'checks.sqlite'); assert(db.startsWith(root + sep));
if (existsSync(db)) unlinkSync(db);
writeFileSync(db, '');
const delay = ms => new Promise(r => setTimeout(r, ms));
async function freePort() {
 const s = createServer(); await new Promise(r => s.listen(0, '127.0.0.1', r));
 const p = s.address().port; await new Promise(r => s.close(r)); return p;
}
const port = await freePort(), debugPort = await freePort(), origin = `http://127.0.0.1:${port}`;
const env = {...process.env, APP_ENV: 'local', APP_DEBUG: 'false', APP_URL: origin, DB_CONNECTION: 'sqlite', DB_DATABASE: db,
 SESSION_DRIVER: 'database', SESSION_COOKIE: 'nexora_browser_check', CACHE_STORE: 'database', BCRYPT_ROUNDS: '4'};
const php = process.env.NEXORA_PHP || 'C:/xampp/php/php.exe';
function runPhp(args, input) {
 const r = spawnSync(php, args, {cwd: root, env, input, encoding: 'utf8', windowsHide: true});
 if (r.status !== 0) throw Error(r.stderr || r.stdout || String(r.error));
 return r.stdout.trim();
}
runPhp(['artisan', 'migrate', '--seed', '--no-interaction', '--no-ansi']);
const server = spawn(php, ['-S', `127.0.0.1:${port}`, '-t', resolve(root, 'public'), resolve(root, 'server.php')], {cwd: resolve(root, 'public'), env, windowsHide: true, stdio: 'ignore'});
const chrome = spawn(process.env.NEXORA_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', [
 '--headless=new', '--no-first-run', '--no-default-browser-check', '--disable-background-networking', '--disable-sync', '--disable-extensions',
 `--remote-debugging-port=${debugPort}`, `--user-data-dir=${resolve(scratch, 'chrome')}`, 'about:blank',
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
 await until(() => evaluate(`document.readyState === 'complete' && !!window.NexoraCustomerClient`), 'page ready');
}
const fill = values => evaluate(`Object.entries(${JSON.stringify(values)}).forEach(([s,v])=>{const el=document.querySelector(s);if(!el)throw Error('Missing '+s);el.value=v;el.dispatchEvent(new Event('input',{bubbles:true}));})`);
const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
const wait = (predicate, label) => until(() => evaluate(predicate), label);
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
try {
 await until(async () => (await fetch(origin + '/up')).ok, 'PHP server');
 const target = await until(async () => (await (await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x => x.type === 'page'), 'Chrome');
 ws = new WebSocket(target.webSocketDebuggerUrl);
 await new Promise((r, reject) => { ws.addEventListener('open', r, {once: true}); ws.addEventListener('error', reject, {once: true}); });
 ws.addEventListener('message', event => {
  const m = JSON.parse(event.data), p = pending.get(m.id);
  if (p) { clearTimeout(p.timer); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); }
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
 });
 await cdp('Page.enable'); await cdp('Runtime.enable'); await cdp('Network.enable'); await cdp('Network.clearBrowserCookies');
 await cdp('Emulation.setDeviceMetricsOverride', {width: 1365, height: 900, deviceScaleFactor: 1, mobile: false});
 await navigate('/customer/auth.html');
 await evaluate(`localStorage.setItem('nexora.phase4.session','forged-demo');localStorage.setItem('nexora.phase4.profiles',JSON.stringify([{id:'forged-demo',name:'Forged demo',addresses:[]}]))`);
 await navigate('/customer/account.html'); assert.equal(await evaluate('location.pathname'), '/customer/auth.html');
 check('local demo identity cannot open a protected customer page'); await screenshot('customer-login-desktop.png');
 await cdp('Emulation.setDeviceMetricsOverride', {width: 390, height: 844, deviceScaleFactor: 1, mobile: true});
 assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true);
 await screenshot('customer-login-mobile.png'); check('customer login fits a 390px viewport');
 await cdp('Emulation.setDeviceMetricsOverride', {width: 1365, height: 900, deviceScaleFactor: 1, mobile: false});
 await click('.login-panel .switch-circle');
 await wait(`document.querySelector('#authCard').classList.contains('flipped') && document.querySelector('.login-panel').inert && !document.querySelector('.signup-panel').inert`, '3D flip');
 assert.equal(await evaluate(`getComputedStyle(document.querySelector('#authCard')).transitionProperty.includes('transform')`), true);
 await delay(1100); check('approved card flip, inert panels and CSS transition remain active');
 await fill({'#signupName': 'Browser Customer', '#signupEmail': email, '#signupPassword': password, '#confirmPassword': 'Mismatch-123'}); await click('#signupForm .main-btn');
 await wait(`!document.querySelector('#authNotice').hidden && !document.querySelector('#signupForm .main-btn').disabled`, 'validation error');
 assert.equal(await evaluate(`document.querySelector('#signupPassword').value`), ''); check('server rejects mismatched passwords and clears secrets');
 await fill({'#signupPassword': password, '#confirmPassword': password}); await click('#signupForm .main-btn');
 await wait(`location.pathname === '/customer/account.html' && document.querySelector('#profile')`, 'registration');
 assert.equal(await evaluate('NexoraCustomerClient.state.user.email'), email); check('registration creates a real account and server session');
 await fill({'#profile [name=name]': 'Updated Customer', '#profile [name=phone]': '+963912345678', '#profile [name=city]': 'حلب', '#profile [name=area]': 'الفرقان'}); await click('#profile button');
 await wait(`document.querySelector('#message').textContent.includes('تم حفظ') && !document.querySelector('#profile button').disabled`, 'profile save');
 await click('[data-tab=addresses]'); await fill({'#address [name=address]': 'حلب، الفرقان، شارع الجامعة'}); await click('#address button');
 await wait(`!!document.querySelector('[data-delete]')`, 'address save');
 await navigate('/customer/account.html'); assert.equal(await evaluate(`document.querySelector('#profile [name=name]').value`), 'Updated Customer');
 await click('[data-tab=addresses]'); assert.equal(await evaluate(`document.querySelector('.address span').textContent`), 'حلب، الفرقان، شارع الجامعة');
 check('profile and address changes survive a full server reload'); await screenshot('customer-account.png');
 await logout(); await navigate('/customer/account.html'); assert.equal(await evaluate('location.pathname'), '/customer/auth.html'); check('logout invalidates protected HTML access');
 await fill({'#loginEmail': email, '#loginPassword': 'Wrong-password-123'}); await click('#loginForm .main-btn');
 await wait(`!document.querySelector('#authNotice').hidden && !document.querySelector('#loginForm .main-btn').disabled`, 'wrong password');
 assert.equal(await evaluate('location.pathname'), '/customer/auth.html'); check('wrong password cannot select a stored demo identity');
 await login(); await wait(`location.pathname === '/customer/account.html' && document.querySelector('#profile')`, 'login');
 await click('a[href="security.html"]'); await wait(`!!document.querySelector('#securityPassword')`, 'security');
 await fill({'#securityPassword [name=password]': password}); await click('#securityPassword [value=enable]');
 await wait(`!!document.querySelector('#twoFactorQr svg')`, 'QR');
 assert.equal(await evaluate(`document.querySelector('#recoveryCodes').hidden`), true); check('2FA shows QR and withholds recovery codes until confirmation');
 const code = runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$user=App\\Models\\User::firstOrFail();echo app(PragmaRX\\Google2FA\\Google2FA::class)->getCurrentOtp(Illuminate\\Support\\Facades\\Crypt::decrypt($user->two_factor_secret));`);
 await fill({'#twoFactorConfirm [name=code]': code}); await click('#twoFactorConfirm button');
 await wait(`document.querySelectorAll('#recoveryList code').length === 8`, 'confirm');
 const recovery = await evaluate(`[...document.querySelectorAll('#recoveryList code')].map(e=>e.textContent)`); check('TOTP confirmation enables 2FA and shows eight recovery codes');
 await logout(); await login(); await wait(`location.pathname === '/customer/two-factor-challenge.html' && document.querySelector('#challengeForm')`, 'challenge');
 assert.equal(await evaluate(`fetch('/customer/account.html',{headers:{Accept:'application/json'}}).then(r=>r.status)`), 401); check('password step alone cannot open the protected account');
 await fill({'#challengeCode': code === '000000' ? '111111' : '000000'}); await click('#challengeForm [type=submit]');
 await wait(`!document.querySelector('#authNotice').hidden && !document.querySelector('#challengeForm [type=submit]').disabled`, 'invalid code');
 await click('#recoveryToggle'); await fill({'#challengeCode': recovery[0]}); await click('#challengeForm [type=submit]');
 await wait(`location.pathname === '/customer/account.html' && document.querySelector('#profile')`, 'recovery login'); check('invalid TOTP is rejected and recovery completes login');
 await logout(); await login(); await wait(`!!document.querySelector('#challengeForm')`, 'second challenge');
 await click('#recoveryToggle'); await fill({'#challengeCode': recovery[0]}); await click('#challengeForm [type=submit]');
 await wait(`!document.querySelector('#authNotice').hidden && !document.querySelector('#challengeForm [type=submit]').disabled`, 'replay');
 assert.equal(await evaluate('location.pathname'), '/customer/two-factor-challenge.html'); check('used recovery code cannot be replayed from the form');
 await fill({'#challengeCode': recovery[1]}); await click('#challengeForm [type=submit]');
 await wait(`location.pathname === '/customer/account.html' && document.querySelector('#profile')`, 'second recovery');
 await click('a[href="security.html"]'); await wait(`!!document.querySelector('#securityPassword [value=disable]')`, 'disable form');
 await fill({'#securityPassword [name=password]': password}); await click('#securityPassword [value=disable]');
 await wait(`!!document.querySelector('#securityPassword [value=enable]')`, 'disabled'); check('verified customer can disable optional 2FA with their password');
 assert.deepEqual(await evaluate(`Object.keys(localStorage).concat(Object.keys(sessionStorage)).filter(k=>/auth|token|password/i.test(k))`), []);
 check('no authentication token or password stored in browser storage'); assert.deepEqual(errors, []); check('no uncaught JavaScript exceptions');
 writeFileSync(resolve(reports, 'browser-checks.json'), JSON.stringify({date: '2026-11-24', browser: 'Chrome headless', database: 'disposable SQLite; MySQL untouched', checks, viewports, exceptions: errors}, null, 2) + '\n');
} catch (error) {
 if (ws?.readyState === WebSocket.OPEN) { try { console.error(JSON.stringify(await evaluate(`({path:location.pathname,notice:document.querySelector('#authNotice')?.textContent,message:document.querySelector('#message')?.textContent})`))); await screenshot('browser-failure.png'); } catch {} }
 console.error(error.stack); process.exitCode = 1;
} finally {
 if (ws?.readyState === WebSocket.OPEN) { try { await cdp('Browser.close'); } catch {} ws.close(); }
 chrome.kill(); server.kill(); for (const p of pending.values()) clearTimeout(p.timer);
}
