// Browser checks use a disposable SQLite database, never nexora/MySQL.
import {spawn, spawnSync} from 'node:child_process';
import {mkdirSync, writeFileSync, existsSync, unlinkSync, readFileSync, statSync, createReadStream} from 'node:fs';
import {resolve, dirname, sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import {createServer as httpServer} from 'node:http';
import assert from 'node:assert/strict';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const scratch = resolve(root, '.cache/frontend-parity'), reports = resolve(root, 'docs/visual-parity');
mkdirSync(scratch, {recursive: true}); mkdirSync(reports, {recursive: true});
const storage=resolve(scratch,'storage');for(const dir of ['app/private','framework/views','framework/cache/data','framework/sessions','logs'])mkdirSync(resolve(storage,dir),{recursive:true});
const db = resolve(scratch, 'checks.sqlite'); assert(db.startsWith(root + sep));
if (existsSync(db)) unlinkSync(db);
writeFileSync(db, '');
const delay = ms => new Promise(r => setTimeout(r, ms));
async function freePort() {
 const s = createServer(); await new Promise(r => s.listen(0, '127.0.0.1', r));
 const p = s.address().port; await new Promise(r => s.close(r)); return p;
}
const port = await freePort(), debugPort = await freePort(), origin = `http://127.0.0.1:${port}`;
const env = {...process.env, APP_ENV: 'local', APP_DEBUG: 'false', APP_URL: origin, DB_CONNECTION: 'sqlite', DB_DATABASE: db, LARAVEL_STORAGE_PATH: storage,DB_URL:'',APP_CONFIG_CACHE:resolve(scratch,'config.php'),APP_ROUTES_CACHE:resolve(scratch,'routes.php'),
 SESSION_DRIVER: 'database', SESSION_COOKIE: 'nexora_browser_check', CACHE_STORE: 'database', BCRYPT_ROUNDS: '4'};
const php = process.env.NEXORA_PHP || 'C:/xampp/php/php.exe';
function runPhp(args, input) {
 const r = spawnSync(php, args, {cwd: root, env, input, encoding: 'utf8', windowsHide: true});
 if (r.status !== 0) throw Error(r.stderr || r.stdout || String(r.error));
 return r.stdout.trim();
}
runPhp(['artisan', 'migrate', '--seed', '--no-interaction', '--no-ansi']);
const server = spawn(php, ['-d','variables_order=EGPCS','-S', `127.0.0.1:${port}`, '-t', resolve(root, 'public'), resolve(root, 'server.php')], {cwd: resolve(root, 'public'), env, windowsHide: true, stdio: 'ignore'});
const chrome = spawn(process.env.NEXORA_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', [
 '--headless=new', '--no-first-run', '--no-default-browser-check', '--disable-background-networking', '--disable-sync', '--disable-extensions', '--disable-webgl',
 `--remote-debugging-port=${debugPort}`, `--user-data-dir=${resolve(scratch, 'chrome-'+Date.now())}`, 'about:blank',
], {cwd: root, windowsHide: true, stdio: 'ignore'});
process.on('exit',()=>{chrome.kill();server.kill();});
let ws, id = 0; const pending = new Map(), errors = [], checks = [], viewports = [];
server.on('error', e => errors.push(e.message)); chrome.on('error', e => errors.push(e.message));
async function until(op, label, timeout = 18000) {
 const start = Date.now();
 while (Date.now() - start < timeout) { try { const v = await op(); if (v) return v; } catch {} await delay(100); }
 throw Error(`Timed out: ${label}`);
}
function cdp(method, params = {}) {
 return new Promise((resolve, reject) => {
  const key = ++id, timer = setTimeout(() => { pending.delete(key); reject(Error(`CDP timeout: ${method}`)); }, 30000);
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

const baseline=JSON.parse(readFileSync(resolve(root,'docs/foundation/frontend-baseline.json'),'utf8'));
const originalRoot=resolve(baseline.source);
const staticServer=httpServer((req,res)=>{
 let file;
 try {
  const name=decodeURIComponent(new URL(req.url,'http://localhost').pathname);
  const referringPage=new URL(req.headers.referer||'/',originalOrigin).pathname;
  if(kindFilter?.includes('catalog-')&&!referringPage.startsWith('/admin/')&&!referringPage.startsWith('/vendor/')){
   let script;
   if(name==='/mall/mall-data.js')script='window.NexoraMallData='+JSON.stringify({...catalogFixture,stores:catalogFixture.stores.filter(s=>s.mallId===catalogFixture.mall.id)})+';';
   if(name==='/store-experience/data/catalog.js')script='(()=>{const d='+JSON.stringify(catalogFixture)+';window.NexoraCatalog={...d,version:1,getProduct:id=>d.products.find(p=>p.id===id),getStore:id=>d.stores.find(s=>s.id===id),forStore:id=>d.products.filter(p=>p.storeId===id)};})();';
   if(['/admin/registry.js','/vendor/adapter.js'].includes(name))script='/* Equal SQL content fixture: skip browser prototype overlays in this comparison. */';
   if(script!==undefined){res.setHeader('Content-Type','application/javascript; charset=utf-8');res.end(script);return;}
  }
  file=resolve(originalRoot,'.'+name);
  if(file!==originalRoot&&!file.startsWith(originalRoot+sep))throw Error('Outside source');
  if(statSync(file).isDirectory())file=resolve(file,'index.html');
  const types={'.html':'text/html; charset=utf-8','.css':'text/css; charset=utf-8','.js':'application/javascript; charset=utf-8','.png':'image/png','.jpg':'image/jpeg','.webp':'image/webp','.svg':'image/svg+xml'};
  const suffix=file.slice(file.lastIndexOf('.'));
  res.setHeader('Content-Type',types[suffix]||'application/octet-stream');createReadStream(file).pipe(res);
 }catch{res.statusCode=404;res.end('Not found');}
});
await new Promise(r=>staticServer.listen(0,'127.0.0.1',r));
const originalOrigin=`http://127.0.0.1:${staticServer.address().port}`;
runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=App\\Models\\User::create(['name'=>'Parity Customer','email'=>'browser-check@example.com','password'=>'Browser-private-123','phone'=>'+963912345678','city'=>'حلب','area'=>'الفرقان','addresses'=>[]]);$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','customer')->value('id')]);`);
runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=new App\\Models\\Admin;$u->fill(['name'=>'Parity Owner','email'=>'owner-parity@example.test','password'=>'Parity-owner-123','status'=>'active']);$u->forceFill(['super_admin'=>true])->save();$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','owner')->value('id')]);app(Laravel\\Fortify\\Actions\\EnableTwoFactorAuthentication::class)($u);$u->forceFill(['two_factor_confirmed_at'=>now()])->save();`);
const comparisons=[];
const kindFilter=process.argv[2]||process.env.NEXORA_PARITY_KINDS;
const reportFile=kindFilter?(process.argv[3]||'comparison-partial.json'):'comparison.json';
assert(/^[a-z0-9-]+\.json$/i.test(reportFile));
const ownerKinds=['owner-customers','owner-orders','owner-reports','owner-dashboard','owner-settings','owner-malls','owner-mall-add','owner-mall-edit','owner-mall-detail','owner-mall-state'];
const managerWork=['manager-promotions','manager-offer-review','manager-dashboard','manager-settings','manager-stores','manager-store-add','manager-store-edit','manager-store-detail','manager-floors','manager-floor-add','manager-floor-edit','manager-contracts','manager-contract-add','manager-contract-edit','manager-contract-renew','manager-contract-detail','manager-finance'];
const managerKinds=['manager-login','manager-user','manager-password',...managerWork];
const managerHash=kind=>['manager-promotions','manager-offer-review'].includes(kind)?'promotions':kind==='manager-finance'?'finance':kind.startsWith('manager-contract')?'contracts':kind==='manager-settings'?'settings':kind==='manager-floors'||kind.startsWith('manager-floor-')?'floors':kind==='manager-stores'||kind.startsWith('manager-store-')?'stores':'qa-dashboard';
runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=App\\Models\\Admin::create(['name'=>'Parity Manager','email'=>'manager-parity@example.test','password'=>'Parity-manager-123','status'=>'active','mall_id'=>App\\Models\\Mall::firstOrFail()->id]);$u->forceFill(['version'=>1])->save();$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','mall_manager')->value('id')]);app(Laravel\\Fortify\\Actions\\EnableTwoFactorAuthentication::class)($u);$u->forceFill(['two_factor_confirmed_at'=>now()])->save();`);
const mallFixture=JSON.parse(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo json_encode(App\\Models\\Mall::firstOrFail()->ownerData(),JSON_UNESCAPED_UNICODE);`));
const spatialFixture=JSON.parse(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$mall=App\\Models\\Mall::firstOrFail();$f=$mall->floors()->create(['name'=>'الطابق الأرضي','capacity'=>5]);$s=$mall->stores()->create(['name'=>'متجر المقارنة','slug'=>'parity-store','floor_id'=>$f->id,'unit'=>'G-101','category'=>'fashion','description'=>'وصف المتجر','status'=>'active']);echo json_encode(['floors'=>[$f->fresh()->managerData()],'stores'=>[$s->fresh()->managerData()]],JSON_UNESCAPED_UNICODE);`));
const managerFixture={d:{version:1,revision:0,stores:{},floors:{},contracts:{},reviews:{},defaults:[],accounts:[],settings:{name:mallFixture.name,contact:'',review:false,alerts:true,low:3}},stores:spatialFixture.stores,floors:spatialFixture.floors,orders:[],goods:[],offers:[],vendors:Object.fromEntries(spatialFixture.stores.map(st=>[st.id,{rates:[],settings:{},offers:{}}]))};
const vendorWork=['vendor-offers','vendor-offer-add','vendor-offer-edit','vendor-qr','vendor-order-detail','vendor-wallet','vendor-dashboard','vendor-products','vendor-inventory','vendor-orders','vendor-settings','vendor-product-add','vendor-product-edit','vendor-product-stock','vendor-product-delete','vendor-simple-stock'];
const vendorKinds=['vendor-login','vendor-email','vendor-password',...vendorWork];
const vendorHash=kind=>kind.startsWith('vendor-offer')?'offers':kind==='vendor-qr'?'orders':kind==='vendor-order-detail'?'orders':kind==='vendor-dashboard'?'overview':kind==='vendor-product-stock'||kind==='vendor-simple-stock'?'inventory':kind.startsWith('vendor-product-')?'products':kind.slice(7);
const vendorFixture=JSON.parse(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$s=App\\Models\\Store::firstOrFail();$u=App\\Models\\User::create(['name'=>'Parity Vendor','email'=>'vendor-parity@example.test','password'=>'Parity-vendor-123','status'=>'active','store_id'=>$s->id]);$u->forceFill(['version'=>1])->save();$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','vendor')->value('id')]);app(Laravel\\Fortify\\Actions\\EnableTwoFactorAuthentication::class)($u);$u->forceFill(['two_factor_confirmed_at'=>now()])->save();$image='../assets/category-fashion.jpg';echo json_encode(['account'=>$u->vendorData(),'store'=>['id'=>(string)$s->id,'name'=>$s->name,'description'=>$s->description??'','category'=>$s->category,'floor'=>(string)$s->floor_id,'unit'=>$s->unit,'mallName'=>$s->mall->name,'monogram'=>'NX','image'=>$image,'hero'=>$image,'logo'=>'','contact'=>'','hours'=>'','compact'=>'no']],JSON_UNESCAPED_UNICODE);`));
vendorFixture.products=JSON.parse(runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$s=App\\Models\\Store::firstOrFail();$p=new App\\Models\\Product(['name'=>'قميص المقارنة','category'=>'ملابس','price'=>'89.10','description'=>'وصف المنتج']);$p->store()->associate($s);$p->save();$p->syncOptions([['name'=>'أحمر','hex'=>'#ff0000'],['name'=>'أسود','hex'=>'#000000']],['S','M'],11);$p->save();$plain=new App\\Models\\Product(['name'=>'منتج بسيط','category'=>'أدوات','price'=>'0.01','description'=>'']);$plain->store()->associate($s);$plain->save();$plain->syncOptions([],[],4);$plain->save();echo json_encode($s->products()->with(['store','colors','variants'])->latest('id')->get()->map->vendorData(),JSON_UNESCAPED_UNICODE);`));
const optionProduct=vendorFixture.products.find(p=>p.colors.length),simpleProduct=vendorFixture.products.find(p=>!p.colors.length);
// The store-detail comparison must use the same SQL products in both versions.
managerFixture.goods=vendorFixture.products.map(product=>({...product,storeId:spatialFixture.stores[0].id}));
managerFixture.d.accounts=[vendorFixture.account];
const orderKinds=['catalog-checkout-0','catalog-checkout-1','catalog-checkout-2','catalog-checkout-3','catalog-orders','catalog-order-detail','catalog-tracking','catalog-success'];
const shoppingKinds=['catalog-saved-cart','catalog-account-favorites','catalog-cart-dialog','catalog-favorites-dialog'];
const catalogKinds=[...orderKinds,...shoppingKinds,'catalog-home','catalog-mall','catalog-store','catalog-product','catalog-quick','catalog-zero'];
if(kindFilter?.includes('catalog-'))runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();App\\Models\\Product::where('id',${simpleProduct.id})->update(['stock'=>0]);`);
if(kindFilter?.includes('catalog-'))simpleProduct.stock=0;
let catalogFixture=JSON.parse(runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo json_encode(App\\Models\\Mall::catalogData(App\\Models\\Mall::published()->firstOrFail()),JSON_UNESCAPED_UNICODE);`));
const catalogOption=catalogFixture.products.find(p=>p.colors.length),catalogSimple=catalogFixture.products.find(p=>!p.colors.length);
const catalogPath=kind=>orderKinds.includes(kind)?(kind.startsWith('catalog-checkout-')?'/customer/checkout.html':'/customer/'+({'catalog-orders':'orders','catalog-order-detail':'orders','catalog-tracking':'tracking','catalog-success':'success'}[kind])+'.html'+(kind==='catalog-orders'?'':'?id=NX-PARITY-ORDER')):kind==='catalog-saved-cart'?'/customer/cart.html':kind==='catalog-account-favorites'?'/customer/account.html?tab=favorites':kind==='catalog-home'?'/index.html':kind==='catalog-mall'?'/mall/index.html?mall='+catalogFixture.mall.id:['catalog-product','catalog-zero'].includes(kind)?'/mall/product.html?id='+(kind==='catalog-zero'?catalogSimple.id:catalogOption.id):'/mall/store.html?id='+catalogOption.storeId;
const orderFixture=kindFilter?.split(',').some(k=>orderKinds.includes(k))?JSON.parse(runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$u=App\\Models\\User::where('email','browser-check@example.com')->firstOrFail();$p=App\\Models\\Product::with('store.mall','colors','variants')->findOrFail(${catalogOption.id});$o=$u->orders()->create(['reference'=>'NX-PARITY-ORDER','checkout_token'=>Illuminate\\Support\\Str::uuid(),'request_hash'=>str_repeat('a',64),'currency'=>'USD','method'=>'delivery','payment_method'=>'cash_on_delivery','customer_name'=>'Parity Customer','customer_phone'=>'+963912345678','customer_city'=>'حلب','customer_area'=>'الفرقان','customer_address'=>'عنوان التوصيل بالتفصيل','items_total'=>'178.20','delivery_fee'=>'1.00','total'=>'179.20']);$g=$o->subOrders()->create(['reference'=>'NX-PARITY-ORDER-1','mall_id'=>$p->store->mall_id,'store_id'=>$p->store_id,'mall_name'=>$p->store->mall->name,'store_name'=>$p->store->name,'items_total'=>'178.20']);$g->items()->create(['product_id'=>$p->id,'product_variant_id'=>$p->variants->first()->id,'name'=>$p->name,'category'=>$p->category,'color_key'=>$p->colors->first()->public_key,'color_name'=>$p->colors->first()->name,'size'=>'S','image_category'=>'fashion','unit_price'=>'89.10','quantity'=>2,'line_total'=>'178.20']);echo json_encode($o->load('subOrders.items')->customerData());`)):null;
const fulfillmentKinds=['fulfillment-login','fulfillment-home','fulfillment-orders','fulfillment-scanner','fulfillment-assembly','fulfillment-packed','fulfillment-events','fulfillment-pickup-ready','fulfillment-dispatched','fulfillment-pickup-delivered','fulfillment-delivery-delivered'];
const fulfillmentFixture=kindFilter?.includes('fulfillment-')?JSON.parse(runPhp(['tools/fulfillment-parity-fixture.php',...(reportFile==='delivery-comparison.json'?['delivery']:[])])):null;
const fulfillmentHash=kind=>({ 'fulfillment-home':'home','fulfillment-orders':'orders','fulfillment-scanner':'scanner?id='+fulfillmentFixture?.active,'fulfillment-assembly':'assembly?id='+fulfillmentFixture?.active,'fulfillment-packed':'assembly?id='+fulfillmentFixture?.packed,'fulfillment-events':'events','fulfillment-pickup-ready':'pickup?id='+fulfillmentFixture?.pickupReady,'fulfillment-dispatched':'delivery?id='+fulfillmentFixture?.dispatched,'fulfillment-pickup-delivered':'pickup?id='+fulfillmentFixture?.pickupDelivered,'fulfillment-delivery-delivered':'delivery?id='+fulfillmentFixture?.deliveryDelivered}[kind]||'');
const vendorOrderFixture=orderFixture?{...structuredClone(orderFixture.subOrders[0]),createdAt:orderFixture.createdAt,method:orderFixture.method,customer:orderFixture.customer.name,delivered:false}:(fulfillmentFixture?.vendorOrder||null);
if(vendorOrderFixture){vendorOrderFixture.total=Number(vendorOrderFixture.total);for(const item of vendorOrderFixture.items)item.price=Number(item.price);if(orderFixture)managerFixture.orders=[orderFixture];}
const financialFixture=reportFile.startsWith('finance-')?JSON.parse(runPhp(['tools/finance-parity-fixture.php'])):null;
const operationsFixture=(reportFile.startsWith('operations-')||reportFile.startsWith('translation-'))?JSON.parse(runPhp(['tools/operations-parity-fixture.php',...(kindFilter?.includes('catalog-')?['catalog']:[])])):null;
if(operationsFixture){Object.assign(managerFixture,operationsFixture.manager);catalogFixture=JSON.parse(runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo json_encode(App\\Models\\Mall::catalogData(App\\Models\\Mall::published()->firstOrFail()),JSON_UNESCAPED_UNICODE);`));}
if(financialFixture)Object.assign(managerFixture,financialFixture.manager);
if(fulfillmentFixture){vendorFixture.products=fulfillmentFixture.products;managerFixture.orders=fulfillmentFixture.managerOrders;managerFixture.d.accounts.push(fulfillmentFixture.officer);}
const selectors={
 login:['body','main','#authCard','.login-panel','.signup-panel','.logo','h1','.subtitle','#loginForm','#loginEmail','#loginPassword','.options','#loginForm .main-btn','.switch-area','.brand-link'],
 signup:['body','main','#authCard','.signup-panel','.signup-panel .logo','.signup-panel h1','#signupForm','#signupName','#signupEmail','#signupPassword','#confirmPassword','#signupForm .main-btn'],
 account:['body','header','nav','main','.hero','.accountLayout','.accountNav','.accountNav h2','.accountNav small','#profile','#profile .fields','#profile [name=name]','#profile [name=phone]','#profile [name=city]','#profile [name=area]','#profile button','[data-tab=profile]','[data-tab=addresses]','[data-tab=favorites]','[data-logout]','footer'],
 cart:['body','header','nav','main','.hero','#app','.empty','footer'],
 'owner-entry':['body','main','#ownerNeonFrame'],
 'owner-off':['body','main','.lamp-stage','.lamp-svg','.quick-controls','#cordBead','#loginCard'],
 'owner-on':['body','main','.lamp-stage','.lamp-svg','.quick-controls','#cordBead','#loginCard','.card-header','.card-title','.card-subtitle','#ownerUser','#ownerPin','.owner-hint','#submitBtn','.owner-home'],
 'owner-dashboard':['body','.shell','#rail','nav','header','#page','.hero','.metrics'],
 'owner-settings':['body','.shell','#rail','nav','header','#page','#settings','#settings [name=name]','#settings [name=contact]','#settings [name=order]','#settings button.primary'],
 'owner-malls':['body','.shell','#rail','nav','header','#page','.heading','.heading h1','.heading button','.filters','[name=mallQ]','[name=mallState]','.cards','.mall','.cover','.mall-body','.mall .actions'],
 'owner-mall-add':['body','#dialog','#sheet','#dialogTitle','#mallForm','#mallForm [name=name]','#mallForm [name=city]','#mallForm [name=description]','#mallForm [name=state]','#mallForm [name=cover]','#mallForm [name=file]','#mallForm .actions','#mallForm button.primary','#sheet .error'],
 'owner-mall-edit':['body','#dialog','#sheet','#dialogTitle','#mallForm','#mallForm [name=name]','#mallForm [name=city]','#mallForm [name=description]','#mallForm [name=state]','#mallForm [name=cover]','#mallForm [name=file]','#mallForm .actions','#mallForm button.primary','#sheet .error'],
 'owner-mall-detail':['body','#dialog','#sheet','#dialogTitle','.detail-image','#sheet .badge','#sheet p','#sheet .line','#sheet [data-act=editMall]'],
 'owner-mall-state':['body','#dialog','#sheet','#dialogTitle','#sheet p','#sheet .hint','#sheet .actions','#sheet [data-act=commit]','#sheet .error'],
 'manager-login':['body','main','.panda-login','.container','form[data-form=login]','#username','#password','.panda-login button','.panda-warning','.panda-face','.ear-l','.ear-r','.eye-l','.eye-r','.hand-l','.hand-r','.paw-l','.paw-r'],
 'manager-user':['body','main','.container','#username','#password','.panda-face','.eye-l','.eye-r','.eyeball-l','.eyeball-r','.hand-l','.hand-r'],
 'manager-password':['body','main','.container','#username','#password','.panda-face','.eye-l','.eye-r','.eyeball-l','.eyeball-r','.hand-l','.hand-r'],
 'manager-dashboard':['body','.rail','nav','.rail-foot','.workspace','header','.content','.page-head','#section','.mast','.stats','.two'],
 'manager-settings':['body','.rail','nav','.workspace','header','.content','#section','.settings','.settings .fields','.settings [name=name]','.settings [name=contact]','.settings button.primary'],
 home:['body','header','nav','main','#menuToggle','.header-actions > .icon-btn:not(.user-account-btn)'],
};
const spatialBase=['body','.workspace','.content','.page-head','#action','#section'];
selectors['manager-stores']=[...spatialBase,'.filters','.record','.record .actions'];
selectors['manager-floors']=[...spatialBase,'.spatial','.floor-grid','.floor-grid .card','.floor-grid .card-head','.floor-grid progress'];
for(const kind of ['manager-store-add','manager-store-edit'])selectors[kind]=['body','#panel','#panel-body','.dialog-head','#panel-title','form[data-form=store]','[name=name]','[name=category]','[name=floor]','[name=unit]','[name=description]','[name=state]','#panel .actions','#panel button.primary'];
for(const kind of ['manager-floor-add','manager-floor-edit'])selectors[kind]=['body','#panel','#panel-body','.dialog-head','#panel-title','form[data-form=floor]','[name=name]','[name=capacity]','#panel .actions','#panel button.primary'];
selectors['manager-store-detail']=['body','#panel','#panel-body','.dialog-head','.facts','.datum','#panel .actions'];
for(const kind of ['vendor-login','vendor-email','vendor-password'])selectors[kind]=['body','main','.entry','.square','.square i:nth-child(1)','.square i:nth-child(2)','.square i:nth-child(3)','.login','.login h2','#vendor-store','#vendor-merchant','#vendor-password','.password-toggle','input[type=submit]','.links','.entry-demo-note'];
for(const kind of vendorWork)selectors[kind]=['body','.rail','.identity','.rail nav','.rail-foot','.workspace','header','.header-utilities','.content','.page-head','#action','#section'];
selectors['vendor-dashboard'].push('.cover','.stats','.two');
selectors['vendor-order-detail']=['body','#drawer','#dialog-body','.dialog-head','.ticket-meta','#drawer p','#drawer .timeline','#drawer .item-row','#drawer .card-head','#drawer .actions','#drawer [data-act=advance]'];
selectors['manager-contracts']=[...spatialBase,'.filters','.record','.record .actions'];
for(const kind of ['manager-contract-add','manager-contract-edit','manager-contract-renew'])selectors[kind]=['body','#panel','#panel-body','.dialog-head','#panel-title','#panel .fields','#panel [name=store]','#panel [name=start]','#panel [name=end]','#panel [name=rate]','#panel [name=note]','#panel .actions','#panel button.primary'];
selectors['manager-contract-detail']=['body','#panel','#panel-body','.dialog-head','#panel .audit','#panel .actions'];
// The cash-settlement entry point extends the last summary card. Compare existing report positions above it.
selectors['manager-finance']=['.rail','nav','header','.page-head','#action','.datebar','.finance-stats','.finance-row','.plot'];
selectors['vendor-wallet']=[...selectors['vendor-orders'],'.stats','.card-head','.filters'];
selectors['vendor-products'].push('.filters','#product-list','.empty');
selectors['vendor-inventory'].push('.stats','.card','.empty');
selectors['vendor-orders'].push('.card','.empty');
selectors['vendor-settings'].push('.settings','.settings .fields','.settings [name=name]','.settings [name=description]','.settings [name=compact]','.settings button.primary');
for(const kind of ['vendor-product-add','vendor-product-edit'])selectors[kind]=['body','#drawer','#dialog-body','.dialog-head','#dialog-title','form[data-form=product]','.preview','.preview img','.preview strong','.preview b','#drawer .fields','#drawer [name=name]','#drawer [name=category]','#drawer [name=price]','#drawer [name=stock]','#drawer [name=description]','#drawer [name=photo]','#drawer [name=colors]','#swatches','#drawer [name=sizes]','#drawer [name=state]','.form-actions','.form-actions button.primary'];
for(const kind of ['vendor-product-stock','vendor-simple-stock'])selectors[kind]=['body','#drawer','#dialog-body','.dialog-head','form[data-form=stock]','#drawer p','#drawer .fields','#drawer input[type=number]','.form-actions','.form-actions button.primary'];
selectors['vendor-product-delete']=['body','#drawer','#dialog-body','.dialog-head','#drawer p','#drawer [data-act=deleteProduct]','#drawer [data-act=close]'];
selectors['vendor-order-detail']=['body','#drawer','#dialog-body','.dialog-head','.ticket-meta','#drawer p','#drawer .timeline','#drawer .item-row','#drawer .card-head','#drawer .actions','#drawer [data-act=advance]'];
selectors['vendor-wallet']=[...selectors['vendor-orders'],'.stats','.card-head','.filters'];
selectors['vendor-products'].push('.item-row','.item-row .thumb','.item-row .grow');
selectors['catalog-home']=['body','.site-header','.main-nav','.header-actions','.hero','.hero-content','.hero-image','#malls','.mall-chips','.nx-home-mall-actions','#featured-stores','.featured-stores-grid','.featured-store-card','.featured-store-image','.featured-store-info','.featured-store-visit'];
selectors['catalog-mall']=['body','.nx-mall-header','.nx-mall-hero','.nx-mall-hero-copy','.nx-mall-hero-frame','#nx-mall-title','.nx-mall-statistics','.nx-mall-categories','#nx-mall-filters','#nx-mall-store-grid','.nx-mall-store-card','.nx-mall-store-card .circle','.nx-mall-store-card .content','.nx-mall-store-card .content h2'];
selectors['catalog-store']=['body','#nxp-header','.nxp-nav','.nxp-breadcrumb','.nxp-hero','.nxp-hero-inner','#nxp-store-title','.nxp-hero-headline','.nxp-hero-meta','.nxp-signature','#collection','.nxp-toolbar','.nxp-layout','.nxp-filters','#nxp-product-grid','.nxp-card','.nxp-card-media','.nxp-card-info','#nxp-footer'];
for(const k of ['catalog-product','catalog-zero'])selectors[k]=['body','#nxp-header','.nxp-nav','.nxp-breadcrumb','.nxp-product-container','.nxp-product-view','.nxp-gallery','.nxp-gallery-stage','.nxp-product-info','#nxp-product-title','.nxp-product-price','.nxp-product-description','.nxp-purchase','.nxp-purchase-row','.nxp-add-button','.nxp-related','#nxp-footer'];
selectors['catalog-quick']=['body','#nxp-quick-dialog','#nxp-quick-body','.nxp-is-quick','.nxp-is-quick .nxp-gallery','.nxp-is-quick .nxp-product-info','.nxp-is-quick .nxp-purchase','.nxp-is-quick .nxp-add-button'];
selectors['catalog-saved-cart']=['body','header','nav','main','.hero','.layout','.group','.groupHead','.line','.lineActions','.quantity','.subtotal','.receipt','.receiptTitle','.receipt .grand','[data-total]','[data-clear]','footer'];
selectors['catalog-account-favorites']=['body','header','nav','main','.hero','.accountLayout','.accountNav','.accountNav h2','[data-tab=favorites]','.accountLayout>section','.accountLayout>section h2','.line','.line img','.itemName','[data-unfav]','footer'];
selectors['catalog-cart-dialog']=['body','#nxp-cart-dialog','.nxp-dialog-heading','#nxp-cart-body','.nxp-cart-line','.nxp-cart-line img','.nxp-cart-line-bottom','.nxp-stepper','.nxp-cart-total','.nxp-demo-note'];
selectors['catalog-favorites-dialog']=['body','#nxp-favorites-dialog','.nxp-dialog-heading','#nxp-favorites-body','.nxp-saved-line','.nxp-saved-line img','.nxp-saved-line .nxp-favorite'];
for(const kind of orderKinds){selectors[kind]=['body','header','nav','main','.hero','#app','.layout','.panel','.group','.groupHead','.line','.line img','.lineActions','.subtotal','.receipt','.receiptTitle','.receipt .grand','[data-total]','.actions','footer'];if(kind.startsWith('catalog-checkout-'))selectors[kind].push('.steps','.steps li.active','#checkout','.fields','.field','.choice','.review','#checkout .actions','#checkout button.primary');else selectors[kind].push('.facts','.subLabel','.success','.seal','.timeline','.timeline li');}
selectors['vendor-qr']=['body','#drawer','#dialog-body','.dialog-head','.ticket','.ticket .word','.ticket h3','.ticket canvas','.ticket strong','.ticket small','#drawer .actions','#drawer [data-act=downloadQR]'];
selectors['fulfillment-login']=['body','.fulfillment-template-login','.fulfillment-glass-wrapper','#login','#login h1','.input-box','[name=officer]','#fulfillment-credential','.remember-forgot','#login .btn','.register-link'];
for(const kind of fulfillmentKinds.filter(k=>k!=='fulfillment-login'))selectors[kind]=['body','.workspace','aside','nav','header','.logout','.page','h1','.hero','.metrics','.metric','.split','.card','.records','.record','#filters','.picker','.scanframe','video','.reticle','#camera-state','#scan','#scan textarea','#scan button','.progress','.actions','progress'];
for(const kind of ['owner-customers','owner-orders','owner-reports'])selectors[kind]=['body','#rail','#main','header','#page','.title','.filters','.panel','.row','.metrics','.charts'];
selectors['manager-promotions']=[...spatialBase,'.filters','.record','.record .actions'];
selectors['manager-offer-review']=['body','#panel','#panel-body','.dialog-head','form[data-form=review]','[name=decision]','[name=reason]','#panel .actions','#panel button.primary'];
selectors['vendor-offers']=[...selectors['vendor-orders'],'.item-row'];
for(const kind of ['vendor-offer-add','vendor-offer-edit'])selectors[kind]=['body','#drawer','#dialog-body','.dialog-head','form[data-form=offer]','[name=productId]','[name=type]','[name=value]','[name=start]','[name=end]','.form-actions'];
if(reportFile.startsWith('translation-'))selectors['vendor-settings']=selectors['vendor-settings'].filter(selector=>selector!=='#action');
let parityNavigationSequence=0;
async function openPage(url){
 const target=new URL(url);target.searchParams.set('__qa_navigation',String(++parityNavigationSequence));url=target.href;
 await evaluate(`window.__parityNavigation=true`);
 await cdp('Page.navigate',{url});
 await until(()=>evaluate(`!window.__parityNavigation && document.readyState!=='loading' && !!document.body`),'page DOM',25000);
 await evaluate(`Promise.race([document.fonts.ready,new Promise(r=>setTimeout(r,8000))])`);
 await delay(400);
}
async function snapshot(kind){
 await evaluate(`new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))`);
 return evaluate(`(()=>{
 const rules=['fontSize','fontFamily','fontWeight','lineHeight','color','backgroundColor','borderRadius','padding','margin','display'];
 const result={};
 for(const selector of ${JSON.stringify(selectors[kind])}){
  const e=document.querySelector(selector);if(!e){result[selector]=null;continue;}
   const r=e.getBoundingClientRect(),s=getComputedStyle(e);
   // CSSOM can transiently resolve auto margins differently despite identical boxes.
   // Typed OM retains 'auto'; positions and dimensions are still checked separately.
   const margin=e.computedStyleMap?['top','right','bottom','left'].map(side=>e.computedStyleMap().get('margin-'+side).toString()).join(' '):s.margin;
   result[selector]={x:r.x,y:r.y,width:r.width,height:r.height,...Object.fromEntries(rules.map(k=>[k,k==='margin'?margin:s[k]]))};
 }
 return result;
 })()`);
}
try {
 await until(async () => (await fetch(origin + '/up')).ok, 'PHP server');
 const target = await until(async () => (await (await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x => x.type === 'page'), 'Chrome');
 ws = new WebSocket(target.webSocketDebuggerUrl);
 await new Promise((r,reject)=>{ws.addEventListener('open',r,{once:true});ws.addEventListener('error',reject,{once:true});});
 ws.addEventListener('message',event=>{
  const m=JSON.parse(event.data),p=pending.get(m.id);
  if(p){clearTimeout(p.timer);pending.delete(m.id);m.error?p.reject(Error(m.error.message)):p.resolve(m.result);}
 });
 await cdp('Page.enable');await cdp('Runtime.enable');await cdp('Network.enable');
 await cdp('Page.bringToFront');
 // Compare layout without waiting for third-party animation libraries.
 await cdp('Network.setBlockedURLs',{urls:['*unpkg.co*','*s3-us-west-2.amazonaws.com*']});
 await cdp('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
 await cdp('Page.addScriptToEvaluateOnNewDocument',{source:`
  if(location.origin===${JSON.stringify(originalOrigin)}){
   localStorage.removeItem('nexora.phase4.session');
    localStorage.setItem('nexora.phase3.cart.v1',JSON.stringify({version:1,items:[]}));localStorage.setItem('nexora.phase3.favorites.v1','[]');
   sessionStorage.removeItem('nexora.phase8.owner-session');
   if(location.pathname==='/owner/index.html'&&['#qa-dashboard','#settings','#malls','#customers','#orders','#reports'].includes(location.hash)){
    sessionStorage.setItem('nexora.phase8.owner-session','demo');
    localStorage.setItem('nexora.phase8.owner.v1',JSON.stringify({version:1,revision:0,malls:{alhamra:${JSON.stringify(mallFixture)}},customers:{},settings:{name:'NEXORA',logo:'',contact:'',showPaused:false,alerts:true,order:'name'}}));
   }
   if(['/customer/account.html','/customer/checkout.html','/customer/orders.html','/customer/tracking.html','/customer/success.html'].includes(location.pathname)){
    localStorage.setItem('nexora.phase4.profiles',JSON.stringify([{id:'parity',name:'Parity Customer',email:'browser-check@example.com',phone:'+963912345678',city:'حلب',area:'الفرقان',addresses:[]} ]));
    localStorage.setItem('nexora.phase4.session',JSON.stringify('parity'));
   }
   if(location.pathname==='/admin/index.html'){
    sessionStorage.removeItem('nexora.phase6.admin-session');
    if(['#qa-dashboard','#settings','#stores','#floors','#contracts','#finance','#promotions'].includes(location.hash))sessionStorage.setItem('nexora.phase6.admin-session','demo');
   }
  }
  if(location.origin===${JSON.stringify(originalOrigin)}&&location.pathname==='/fulfillment/index.html'){
   if(location.hash)sessionStorage.setItem('nexora.phase7.officer',${JSON.stringify(fulfillmentFixture?.officer.name||'موظف المقارنة')});else sessionStorage.removeItem('nexora.phase7.officer');
  }
  document.addEventListener('DOMContentLoaded',()=>{
   if(location.origin===${JSON.stringify(originalOrigin)}&&location.pathname==='/fulfillment/index.html'&&location.hash){
    const orders=structuredClone(${JSON.stringify(fulfillmentFixture?.orders||[])});for(const o of orders){o.total=Number(o.total);for(const g of o.subOrders){g.total=89.10;for(const i of g.items){i.storeId=g.storeId;i.price=89.10;}}}VendorOrders.read=()=>structuredClone(orders);dispatchEvent(new Event('hashchange'));
   }

   if(location.origin===${JSON.stringify(originalOrigin)}&&location.pathname==='/owner/index.html'&&${!!operationsFixture}){PlatformOwner.snapshot=()=>structuredClone(${JSON.stringify(operationsFixture?.owner||{})});dispatchEvent(new Event('hashchange'));}
   const s=document.createElement('style');s.textContent='*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}';document.head.append(s);
   if(location.origin===${JSON.stringify(originalOrigin)}&&location.pathname==='/admin/index.html'&&sessionStorage.getItem('nexora.phase6.admin-session')){
    MallAdminData.floors=structuredClone(${JSON.stringify(spatialFixture.floors)});AdminMetrics.snapshot=()=>structuredClone(${JSON.stringify(managerFixture)});render();
   }
   if(location.origin===${JSON.stringify(originalOrigin)}&&location.pathname==='/vendor/index.html'&&['#overview','#products','#inventory','#orders','#settings','#wallet','#offers'].includes(location.hash)){
    const fixture=${JSON.stringify(vendorFixture.store)};
    VendorData.original.stores=[fixture];VendorData.original.getStore=id=>String(id)===fixture.id?fixture:undefined;VendorData.original.forStore=()=>structuredClone(${JSON.stringify(vendorFixture.products)});
    VendorData.load=()=>({version:1,revision:0,products:{},offers:${JSON.stringify(operationsFixture?.offers||{})},settings:{},rates:[]});VendorData.settings=s=>s;VendorData.inventory=()=>structuredClone(${JSON.stringify(vendorFixture.products)});
    VendorOrders.current=()=>fixture.id;VendorOrders.rows=()=>structuredClone(${JSON.stringify(financialFixture?financialFixture.vendorOrders.map(g=>({...g,total:Number(g.total),items:g.items.map(i=>({...i,price:Number(i.price)}))})):fulfillmentFixture?fulfillmentFixture.vendorOrders.map(g=>({...g,total:Number(g.total),items:g.items.map(i=>({...i,price:Number(i.price)}))})):(vendorOrderFixture?[vendorOrderFixture]:[]))});VendorOrders.read=()=>[];
    ${financialFixture?`VendorOrders.wallet=()=>structuredClone(${JSON.stringify(financialFixture.prototypeWallet)});`:''}
    ${vendorOrderFixture&&orderFixture?`VendorOrders.wallet=()=>({gross:${Number(orderFixture.itemsTotal)},pending:${Number(orderFixture.itemsTotal)},commission:0,net:0,entries:[]});`:''}
    sessionStorage.setItem('nexora.phase5.vendor-session',fixture.id);sessionStorage.setItem('nexora.phase5.merchant','Parity Vendor');render();
   }
  });
 `});
 const allKinds=['login','signup','account','cart','home','owner-entry','owner-off','owner-on',...ownerKinds,...managerKinds,...vendorKinds,...catalogKinds,...fulfillmentKinds];
 // Catalog comparisons opt into equal SQL fixtures; keep the historical default suite intact.
 const chosenKinds=kindFilter?kindFilter.split(','):allKinds.filter(kind=>!kind.startsWith('catalog-')&&!kind.startsWith('fulfillment-')&&kind!=='vendor-qr');
 assert(chosenKinds.every(kind=>allKinds.includes(kind)));
 for(const width of [1365,390]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width===390});
  for(const kind of chosenKinds){
   const path=kind.startsWith('fulfillment-')?'/fulfillment/index.html'+(fulfillmentHash(kind)?'#'+fulfillmentHash(kind):''):kind.startsWith('catalog-')?catalogPath(kind):kind.startsWith('vendor-')?'/vendor/index.html'+(vendorWork.includes(kind)?'#'+vendorHash(kind):''):kind.startsWith('manager-')?'/admin/index.html'+(managerWork.includes(kind)?'#'+managerHash(kind):''):kind.startsWith('owner-') ? (ownerKinds.includes(kind)?'/owner/index.html'+(kind==='owner-settings'?'#settings':kind==='owner-dashboard'?'#qa-dashboard':['owner-customers','owner-orders','owner-reports'].includes(kind)?'#'+kind.slice(6):'#malls'):kind==='owner-entry'?'/owner/index.html':'/owner/neon-login.html') : kind==='home'?'/index.html':`/customer/${kind==='login'||kind==='signup'?'auth':kind}.html`;
   const results={},fontEvidence={};
   let catalogContent;
   for(const version of (kind.startsWith('fulfillment-')||kind.startsWith('catalog-')||!!financialFixture||((orderFixture||fulfillmentFixture)&&kind.startsWith('vendor-'))?['current','original']:['original','current'])){
    await cdp('Network.clearBrowserCookies');
    if(version==='current'&&(orderFixture||fulfillmentFixture||financialFixture))runPhp(['artisan','cache:clear','--no-ansi']);
    if(version==='current'&&(kind==='account'||kind==='catalog-account-favorites'||orderKinds.includes(kind))){
     await openPage(origin+'/customer/auth.html');
     await evaluate(`NexoraCustomerClient.request('/auth/customer/login','POST',{email:'browser-check@example.com',password:'Browser-private-123'})`);
    }
    if(version==='current'&&kind.startsWith('fulfillment-')&&kind!=='fulfillment-login'){
     await openPage(origin+'/fulfillment/index.html');await until(()=>evaluate(`!!window.NexoraFulfillmentClient`),'officer session bridge');
     await evaluate(`NexoraFulfillmentClient.request('/auth/fulfillment/login','POST',{email:'officer-parity@example.test',password:'Parity-officer-123'},false)`);
     const recovery=runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo App\\Models\\Admin::where('email','officer-parity@example.test')->firstOrFail()->recoveryCodes()[0];`);
     await evaluate(`NexoraFulfillmentClient.request('/auth/fulfillment/two-factor-challenge','POST',${JSON.stringify({recovery_code:recovery})},false)`);
    }
    if(version==='current'&&ownerKinds.includes(kind)){
     // This isolated geometry fixture repeats logins; rate limiting is covered by the functional tests.
     runPhp(['artisan','cache:clear','--no-ansi']);
     await openPage(origin+'/owner/neon-login.html');
     await until(()=>evaluate(`!!window.NexoraOwnerClient`),'owner session bridge');
     await evaluate(`NexoraOwnerClient.request('/auth/owner/login','POST',{email:'owner-parity@example.test',password:'Parity-owner-123'})`);
     const recovery=runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo App\\Models\\Admin::firstOrFail()->recoveryCodes()[0];`);
     await evaluate(`NexoraOwnerClient.request('/auth/owner/two-factor-challenge','POST',${JSON.stringify({recovery_code:recovery})})`);
    }
    if(version==='current'&&managerWork.includes(kind)){
     runPhp(['artisan','cache:clear','--no-ansi']);
     await openPage(origin+'/admin/index.html');await until(()=>evaluate(`!!window.NexoraAdminClient`),'manager session bridge');
     await evaluate(`NexoraAdminClient.request('/auth/admin/login','POST',{email:'manager-parity@example.test',password:'Parity-manager-123'})`);
     const recovery=runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo App\\Models\\Admin::where('email','manager-parity@example.test')->firstOrFail()->recoveryCodes()[0];`);
     await evaluate(`NexoraAdminClient.request('/auth/admin/two-factor-challenge','POST',${JSON.stringify({recovery_code:recovery})})`);
    }
    if(version==='current'&&vendorWork.includes(kind)){
     runPhp(['artisan','cache:clear','--no-ansi']);await openPage(origin+'/vendor/index.html');
     await until(()=>evaluate(`!!window.NexoraVendorClient`),'vendor bridge');
     await evaluate(`NexoraVendorClient.request('/auth/vendor/login','POST',{email:'vendor-parity@example.test',password:'Parity-vendor-123'})`);
     const recovery=runPhp([], `<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo App\\Models\\User::where('email','vendor-parity@example.test')->firstOrFail()->recoveryCodes()[0];`);
     await evaluate(`NexoraVendorClient.request('/auth/vendor/two-factor-challenge','POST',${JSON.stringify({recovery_code:recovery})})`);
    }
    let shoppingScript;
    if(shoppingKinds.includes(kind)||orderKinds.includes(kind)){
     if(version==='current'){
      await openPage(origin+'/mall/product.html?id='+catalogOption.id);await until(()=>evaluate(`!!window.NexoraState?.isServer`),'SQL shopping state');
      await evaluate(`(async()=>{await NexoraState.ready;await NexoraState.clear();for(const id of NexoraState.favorites())await NexoraState.toggleFavorite(id);const result=await NexoraState.add(${JSON.stringify(catalogOption.id)},${JSON.stringify(catalogOption.colors[0].id)},'S',2);if(!result.ok)throw Error(result.message);await NexoraState.toggleFavorite(${JSON.stringify(catalogOption.id)});})()`);
     }else{
      shoppingScript=(await cdp('Page.addScriptToEvaluateOnNewDocument',{source:`if(location.origin===${JSON.stringify(originalOrigin)}){localStorage.setItem('nexora.phase3.cart.v1',JSON.stringify({version:1,items:[{productId:${JSON.stringify(catalogOption.id)},color:${JSON.stringify(catalogOption.colors[0].id)},size:'S',quantity:2}]}));localStorage.setItem('nexora.phase3.favorites.v1',JSON.stringify([${JSON.stringify(catalogOption.id)}]));}`})).identifier;
     }
    }
    let orderScript;
    if(version==='original'&&orderKinds.includes(kind)&&orderFixture){
     const legacy=structuredClone(orderFixture);legacy.owner='parity';legacy.total=Number(legacy.total);legacy.itemsTotal=Number(legacy.itemsTotal);legacy.delivery=Number(legacy.delivery);for(const g of legacy.subOrders){g.total=Number(g.total);for(const i of g.items)i.price=Number(i.price);}
     orderScript=(await cdp('Page.addScriptToEvaluateOnNewDocument',{source:`if(location.origin===${JSON.stringify(originalOrigin)}){localStorage.setItem('nexora.phase4.orders',JSON.stringify([${JSON.stringify(legacy)}]));sessionStorage.removeItem('nexora.phase4.draft.parity');}`})).identifier;
    }
    const destination=version==='current'&&kind.startsWith('fulfillment-')&&kind!=='fulfillment-login'?'/fulfillment/dashboard#'+fulfillmentHash(kind):version==='current'&&vendorWork.includes(kind)?'/vendor/dashboard#'+vendorHash(kind):version==='current'&&managerWork.includes(kind)?'/admin/dashboard#'+managerHash(kind):version==='current'&&ownerKinds.includes(kind)?'/owner/dashboard'+(kind==='owner-settings'?'#settings':kind==='owner-dashboard'?'':['owner-customers','owner-orders','owner-reports'].includes(kind)?'#'+kind.slice(6):'#malls'):version==='current'&&(kind==='home'||kind==='catalog-home')?'/':path;
    await openPage((version==='original'?originalOrigin:origin)+destination);
    if(orderScript)await cdp('Page.removeScriptToEvaluateOnNewDocument',{identifier:orderScript});
    if(shoppingScript)await cdp('Page.removeScriptToEvaluateOnNewDocument',{identifier:shoppingScript});
    if(kind.startsWith('catalog-')){
     const ready=orderKinds.includes(kind)?(kind.startsWith('catalog-checkout-')?`!!document.querySelector('#checkout')`:`!!document.querySelector('.facts')`):kind==='catalog-saved-cart'?`!!document.querySelector('.line')`:kind==='catalog-account-favorites'?`!!document.querySelector('[data-tab=favorites]')`:kind==='catalog-cart-dialog'||kind==='catalog-favorites-dialog'?`!!document.querySelector('.nxp-card')`:kind==='catalog-home'?`!!window.NexoraCatalog`:kind==='catalog-mall'?`!!document.querySelector('[data-nx-open-store]')`:kind==='catalog-store'||kind==='catalog-quick'?`!!document.querySelector('.nxp-card')`:`!!document.querySelector('.nxp-purchase')`;
     await until(()=>evaluate(ready),'catalog renderer');
     if(kind.startsWith('catalog-checkout-')){
      await evaluate(`(async()=>{Object.assign(d,{name:'Parity Customer',phone:'+963912345678',city:'حلب',area:'الفرقان',address:'عنوان التوصيل بالتفصيل',method:'delivery',step:${Number(kind.slice(-1))}});${version==='current'?"selectedGroups();if(d.step===3)await reviewQuote();":""}checkout();})()`);
     }
     if(kind==='catalog-account-favorites'){await evaluate(`document.querySelector('[data-tab=favorites]').click()`);await until(()=>evaluate(`!!document.querySelector('[data-unfav]')`),'saved favorites');}
     if(kind==='catalog-cart-dialog'||kind==='catalog-favorites-dialog'){const action=kind==='catalog-cart-dialog'?'cart':'favorites';await evaluate(`document.querySelector('[data-open-${action}]').click()`);await until(()=>evaluate(`document.querySelector('#nxp-${action}-dialog').open`),'shopping dialog');}
     if(kind==='catalog-quick'){await evaluate(`NexoraUI.quick(${JSON.stringify(catalogOption.id)})`);await until(()=>evaluate(`document.querySelector('#nxp-quick-dialog').open`),'quick dialog');}
     if(version==='current'){
      // Equal text content, never CSS or component markup, for geometry comparison.
      catalogContent=await evaluate(`(()=>{function path(e){if(e.id)return '#'+CSS.escape(e.id);if(!e.parentElement)return e.tagName.toLowerCase();return path(e.parentElement)+'>'+e.tagName.toLowerCase()+':nth-child('+([...e.parentElement.children].indexOf(e)+1)+')';}const rows=[];for(const e of document.body.querySelectorAll('*')){if(e.closest('script,style,svg'))continue;const texts=[...e.childNodes].filter(n=>n.nodeType===3);texts.forEach((n,i)=>{if(n.textContent.trim())rows.push({path:path(e),i,text:n.textContent});});}return rows;})()`);
     }else{
      if(kind==='catalog-home')await evaluate(`(()=>{const cards=[...document.querySelectorAll('.featured-store-card')],count=${catalogFixture.stores.length};while(cards.length>count)cards.pop().remove();const chips=document.querySelector('.mall-chips');chips.innerHTML=${JSON.stringify(catalogFixture.malls.map(m=>'<span>'+m.name+' <small>'+m.city+'</small></span>').join(''))};})()`);
      await evaluate(`(()=>{for(const row of ${JSON.stringify(catalogContent)}){const e=document.querySelector(row.path);if(!e)continue;const n=[...e.childNodes].filter(n=>n.nodeType===3)[row.i];if(n)n.textContent=row.text;}})()`);
     }
     await evaluate(`Promise.race([document.fonts.ready,new Promise(r=>setTimeout(r,8000))])`);
    }
    if(kind==='owner-entry')await until(()=>evaluate(`!!document.querySelector('#ownerNeonFrame')`),'owner frame');
    if(kind==='owner-off'||kind==='owner-on'){
     await until(()=>evaluate(`!!document.querySelector('#cordBead')`),'lamp');
     if(kind==='owner-on'){
      await evaluate(`document.querySelector('#soundToggle').click();document.querySelector('#cordBead').dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',bubbles:true}))`);
      await until(()=>evaluate(`document.body.dataset.on==='true'`),'lamp on');
     }
    }
    if(ownerKinds.includes(kind))await until(()=>evaluate(`!!document.querySelector('.shell #rail')`),'owner dashboard');
    if(managerWork.includes(kind))await until(()=>evaluate(`!!document.querySelector('.workspace')`),'manager dashboard');
    if(kind.startsWith('manager-')&&!managerWork.includes(kind)){
     await until(()=>evaluate(`!!document.querySelector('.panda-login #username')`),'Panda login');
     if(version==='original')await evaluate(`(()=>{document.querySelector('label[for=username]').textContent='البريد الإلكتروني:';document.querySelector('label[for=password]').textContent='كلمة المرور:';document.querySelector('#username').type='email';document.querySelector('#username').placeholder='البريد الإلكتروني';document.querySelector('#password').placeholder='كلمة المرور';document.querySelector('.panda-warning').textContent='أدخل بيانات حساب مدير المول الذي أنشأه المالك.';})()`);
     if(kind==='manager-user')await evaluate(`document.querySelector('#username').focus()`);
     if(kind==='manager-password')await evaluate(`document.querySelector('#password').focus()`);
    }
    if(kind==='manager-settings'&&version==='original')await evaluate(`(()=>{const card=document.querySelector('#section > section.card');card.querySelector('h2').textContent='حسابات الأدوار';card.querySelector('p').textContent='حسابات التجار مرتبطة بمتاجر هذا المول. حساب مدير المول ينشئه المالك، وينشئ المدير حساب موظف التجميع لموله.';const e=card.querySelector('.empty p');if(e)e.textContent='أضف حساب تاجر بعد إنشاء متجره.';const record=card.querySelector('.record small');if(record)record.textContent=${JSON.stringify('تاجر · '+vendorFixture.account.storeName+' · '+vendorFixture.account.email+' · نشط')};})()`);
    if(vendorWork.includes(kind))await until(()=>evaluate(`!!document.querySelector('.workspace')`),'vendor dashboard');
    if(['vendor-product-add','vendor-product-edit','vendor-product-stock','vendor-product-delete','vendor-simple-stock'].includes(kind)){
     const act={'vendor-product-add':'product','vendor-product-edit':'product','vendor-product-stock':'stock','vendor-product-delete':'remove','vendor-simple-stock':'stock'}[kind];
     const record=kind==='vendor-simple-stock'?simpleProduct:optionProduct;
     await until(()=>evaluate(`!!document.querySelector('#section .item-row')`),'product list rendered');
     await evaluate(`handlers[${JSON.stringify(act)}](${JSON.stringify(kind==='vendor-product-add'?'':record.id)})`);
     await until(()=>evaluate(`document.querySelector('#drawer').open`),'product dialog');
    }
    if(kind==='vendor-qr'){
     await evaluate(`handlers.qr(${JSON.stringify(vendorOrderFixture?.id)})`);await until(()=>evaluate(`!!document.querySelector('#code')`),'collection QR');
    }
    if(kind==='vendor-order-detail'){
     await evaluate(`handlers.order(${JSON.stringify(vendorOrderFixture?.id)})`);await until(()=>evaluate(`document.querySelector('#drawer').open`),'vendor order dialog');
    }
    if(kind.startsWith('vendor-')&&!vendorWork.includes(kind)){
     await until(()=>evaluate(`!!document.querySelector('#vendor-merchant')`),'vendor login');
     if(version==='original')await evaluate(`(()=>{const select=document.querySelector('#vendor-store');select.innerHTML='<option value="account" selected>المتجر المرتبط بحسابك</option>';select.setAttribute('aria-label','المتجر المرتبط بحسابك');const input=document.querySelector('#vendor-merchant');input.type='email';input.placeholder='البريد الإلكتروني';document.querySelector('.entry-demo-note').textContent='NEXORA ✦ أدخل بيانات حساب التاجر الذي أنشأته إدارة المول.';})()`);
     if(kind==='vendor-email')await evaluate(`document.querySelector('#vendor-merchant').focus()`);
     if(kind==='vendor-password')await evaluate(`document.querySelector('#vendor-password').focus()`);
    }
    if(vendorWork.includes(kind)&&version==='original')await evaluate(`(()=>{const e=document.querySelector('.rail [data-act=logout]');e.innerHTML=e.innerHTML.replace('تغيير المتجر','تسجيل الخروج');})()`);
    if(['manager-stores','manager-floors','manager-store-add','manager-store-edit','manager-store-detail','manager-floor-add','manager-floor-edit'].includes(kind)){
     await until(()=>evaluate(`!!document.querySelector('#action button')`),'manager spatial list');
     if(kind==='manager-floors'&&version==='original')await evaluate(`document.querySelectorAll('.floor-grid .card p').forEach(e=>e.textContent=e.textContent.replace('الإشغال التجريبي','الإشغال'))`);
     const action={'manager-store-add':['store',''],'manager-store-edit':['store',spatialFixture.stores[0].id],'manager-store-detail':['storeDetail',spatialFixture.stores[0].id],'manager-floor-add':['floor',''],'manager-floor-edit':['floor',spatialFixture.floors[0].id]}[kind];
     if(action){
      await evaluate(`actions[${JSON.stringify(action[0])}](${JSON.stringify(action[1])})`);
      await until(()=>evaluate(`document.querySelector('#panel').open`),'manager spatial dialog');
      if(version==='original'&&kind.includes('floor-'))await evaluate(`(()=>{const f=document.querySelector('[name=capacity]');f.parentElement.firstChild.textContent='إجمالي الوحدات (٠ لغير محدد)';})()`);
      if(version==='original'&&kind==='manager-store-detail')await evaluate(`document.querySelectorAll('.facts .datum')[2].querySelector('strong').textContent=${JSON.stringify(spatialFixture.floors[0].name)}`);
     }
    }
    if(kind==='manager-offer-review'){await evaluate(`actions.review(${JSON.stringify(spatialFixture.stores[0].id+'/'+operationsFixture.offer)})`);await until(()=>evaluate(`document.querySelector('#panel').open`),'offer review dialog');}
    if(['vendor-offer-add','vendor-offer-edit'].includes(kind)){await evaluate(`handlers.offer(${JSON.stringify(kind==='vendor-offer-edit'?operationsFixture.offer:'')})`);await until(()=>evaluate(`document.querySelector('#drawer').open`),'offer edit dialog');}
    if(kind.startsWith('manager-contract-')){
     const act={'manager-contract-add':'contract','manager-contract-edit':'contract','manager-contract-renew':'renew','manager-contract-detail':'contractDetail'}[kind];
     await evaluate(`actions[${JSON.stringify(act)}](${JSON.stringify(kind==='manager-contract-add'?'':financialFixture.contract)})`);
     await until(()=>evaluate(`document.querySelector('#panel').open`),'contract dialog');
    }
    if(financialFixture&&kind.startsWith('manager-')){
     if(version==='current')catalogContent=await evaluate(`(()=>{function path(e){if(e.id)return '#'+CSS.escape(e.id);if(!e.parentElement)return e.tagName.toLowerCase();return path(e.parentElement)+'>'+e.tagName.toLowerCase()+':nth-child('+([...e.parentElement.children].indexOf(e)+1)+')';}const rows=[];for(const e of document.body.querySelectorAll('*')){if(e.closest('script,style,svg'))continue;[...e.childNodes].filter(n=>n.nodeType===3).forEach((n,i)=>{if(n.textContent.trim())rows.push({path:path(e),i,text:n.textContent});});}return rows;})()`);
     else await evaluate(`(()=>{for(const row of ${JSON.stringify(catalogContent)}){const e=document.querySelector(row.path);if(!e)continue;const node=[...e.childNodes].filter(n=>n.nodeType===3)[row.i];if(node)node.textContent=row.text;}})()`);
    }
    if(kind.startsWith('owner-mall-')){
     const action={'owner-mall-add':'addMall','owner-mall-edit':'editMall','owner-mall-detail':'detailMall','owner-mall-state':'mall-paused'}[kind];
     await evaluate(`document.querySelector('[data-act="${action}"]').click()`);
     await until(()=>evaluate(`document.querySelector('#dialog').open`),'mall dialog');
     if(kind==='owner-mall-state'&&version==='original')await evaluate(`document.querySelector('#sheet .hint').textContent='يُحفظ هذا الإجراء في قاعدة بيانات المنصة.'`);
    }
    if(version==='current'&&kind==='home'){
     assert.equal(await evaluate(`!!document.querySelector('.header-actions button[aria-label="المفضلة"] svg path')`),true,'Favorite control must display its heart SVG.');
    }
    if(kind==='signup'){await evaluate('flipCard()');await delay(200);}
    if(kind==='account')await until(()=>evaluate(`!!document.querySelector('#profile')`),'account form');
    if((orderFixture||fulfillmentFixture||financialFixture)&&kind.startsWith('vendor-')){
     if(version==='current')catalogContent=await evaluate(`(()=>{function path(e){if(e.id)return '#'+CSS.escape(e.id);if(!e.parentElement)return e.tagName.toLowerCase();return path(e.parentElement)+'>'+e.tagName.toLowerCase()+':nth-child('+([...e.parentElement.children].indexOf(e)+1)+')';}const rows=[];for(const e of document.body.querySelectorAll('*')){if(e.closest('script,style,svg'))continue;[...e.childNodes].filter(n=>n.nodeType===3).forEach((n,i)=>{if(n.textContent.trim())rows.push({path:path(e),i,text:n.textContent});});}return rows;})()`);
     else await evaluate(`(()=>{for(const row of ${JSON.stringify(catalogContent)}){const e=document.querySelector(row.path);if(!e)continue;const n=[...e.childNodes].filter(n=>n.nodeType===3)[row.i];if(n)n.textContent=row.text;}})()`);
    }
    if(kind.startsWith('fulfillment-')){
     await until(()=>evaluate(kind==='fulfillment-login'?`!!document.querySelector('#login')`:`!!document.querySelector('.workspace')`),'fulfillment renderer');
     if(version==='current')catalogContent=await evaluate(`(()=>{function path(e){if(e.id)return '#'+CSS.escape(e.id);if(!e.parentElement)return e.tagName.toLowerCase();return path(e.parentElement)+'>'+e.tagName.toLowerCase()+':nth-child('+([...e.parentElement.children].indexOf(e)+1)+')';}const rows=[];for(const e of document.body.querySelectorAll('*')){if(e.closest('script,style,svg'))continue;[...e.childNodes].filter(n=>n.nodeType===3).forEach((n,i)=>{if(n.textContent.trim())rows.push({path:path(e),i,text:n.textContent});});}return rows;})()`);
     else{
      if(kind==='fulfillment-login')await evaluate(`(()=>{const f=document.querySelector('#login');f.elements.officer.type='email';f.elements.officer.value='';f.elements.officer.placeholder='البريد الإلكتروني';f.elements.credential.placeholder='كلمة المرور';document.querySelector('.register-link p').textContent='حساب الموظف ينشئه مدير المول · التحقق بخطوتين إلزامي';})()`);
      await evaluate(`(()=>{for(const row of ${JSON.stringify(catalogContent)}){const e=document.querySelector(row.path);if(!e)continue;const n=[...e.childNodes].filter(n=>n.nodeType===3)[row.i];if(n)n.textContent=row.text;}})()`);
     }
    }
    fontEvidence[version]=await evaluate(`({family:getComputedStyle(document.body).fontFamily,arabicCheck:document.fonts.check('16px Cairo','مرحبا'),faces:[...document.fonts].filter(f=>f.status==='loaded').map(f=>({family:f.family,weight:f.weight,status:f.status}))})`);
    results[version]=await snapshot(kind);
    if(kind.startsWith('fulfillment-')||kind.startsWith('catalog-')||['login','account','owner-on','owner-dashboard','owner-malls','owner-mall-add','owner-mall-edit','owner-mall-detail','owner-mall-state',...managerKinds,...vendorKinds].includes(kind))await screenshot(`${reportFile==='finance-wallet-comparison.json'?'finance-final-wallet-':reportFile==='finance-comparison.json'?'finance-':reportFile==='delivery-comparison.json'?'delivery-':reportFile==='fulfillment-comparison.json'?'fulfillment-':reportFile==='orders-comparison.json'?'orders-':reportFile==='shopping-comparison.json'?'shopping-':kind.startsWith('catalog-')?'catalog-':reportFile==='products-comparison.json'?'products-':''}${version}-${kind}-${width}.png`);
   }
   if(kind==='catalog-account-favorites')runPhp([],`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();$cart=App\\Models\\User::where('email','browser-check@example.com')->firstOrFail()->shoppingCart;if($cart){$cart->items()->delete();$cart->favorites()->delete();$cart->bump();}`);
   const differences=[];
   for(const [selector,original] of Object.entries(results.original)){
    const current=results.current[selector];
    if(!original||!current){if(original!==current)differences.push({selector,original,current});continue;}
    for(const [property,value] of Object.entries(original)){
     if(typeof value==='number'?Math.abs(value-current[property])>.5:value!==current[property])differences.push({selector,property,original:value,current:current[property]});
    }
   }
   comparisons.push({kind,width,differences,fonts:fontEvidence,measurements:results});
   writeFileSync(resolve(reports,reportFile),JSON.stringify({date:reportFile.startsWith('final-')?'2026-11-28':operationsFixture?'2026-11-27':(orderFixture||fulfillmentFixture||financialFixture)?'2026-11-26':'2026-11-25',note:'Same Chrome, viewport, content fixture and loaded fonts. Motion paused in QA only.',comparisons},null,2)+'\n');
   console.log(`${kind} ${width}: ${differences.length} measured differences`);
  }
 }
 writeFileSync(resolve(reports,reportFile),JSON.stringify({date:reportFile.startsWith('final-')?'2026-11-28':operationsFixture?'2026-11-27':(orderFixture||fulfillmentFixture||financialFixture)?'2026-11-26':'2026-11-25',note:'Same Chrome, viewport, content fixture and loaded fonts. Motion paused in QA only.',comparisons},null,2)+'\n');
 assert.equal(comparisons.length,chosenKinds.length*2);
 assert.deepEqual(comparisons.filter(c=>c.differences.length).map(c=>({kind:c.kind,width:c.width,differences:c.differences})),[], 'Existing frontend geometry or computed styles differ from the approved source.');
}catch(error){try{console.error(JSON.stringify(await evaluate(`({url:location.href,body:document.body.innerText.slice(-700)})`)));}catch{}console.error(error.stack);process.exitCode=1;}
finally{
 staticServer.closeAllConnections();staticServer.close();
 if(ws?.readyState===WebSocket.OPEN){try{await cdp('Browser.close');}catch{}ws.close();}
 chrome.kill();server.kill();for(const p of pending.values())clearTimeout(p.timer);
}
