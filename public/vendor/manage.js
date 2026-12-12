'use strict';
const findProduct=id=>products.find(p=>p.id===id);
const liveProducts=()=>window.NexoraVendorClient?.state.authenticated===true;
const canProduct=operation=>!liveProducts()||NexoraVendorClient.state.abilities.includes('product.'+operation);
let deletionVersion;
async function productSaved(path,method,data){
 await NexoraVendorClient.request(path,method,data);
 sessionStorage.setItem('nx.vendor.notice','حُفظ التحديث');location.reload();
}
function serverProductForm(id,p){
 if(!canProduct(id?'update':'create'))throw Error('لا تملك صلاحية هذه العملية.');
 if(id&&!p)throw Error('المنتج غير متاح. حدّث الصفحة.');
 modal(p?'تعديل المنتج':'منتج جديد',document.querySelector('#vendorProductFields').innerHTML,'product',p&&canProduct('delete')?btn('حذف المنتج','remove',p.id,'danger'):'');
 chosenSwatches=new Map((p?.colors||[]).map(c=>[c.name,c.hex]));
 const form=dialog.querySelector('form');
 for(const key of ['name','category','stock','description'])if(p)form.elements[key].value=p[key];
 form.elements.price.value=p?.basePrice??'';form.elements.colors.value=p?.colors.map(c=>c.name).join('، ')||'';form.elements.sizes.value=p?.sizes.join('، ')||'';
 form.elements.state.value=p?.state||'active';form.elements.version.value=p?.version||'';
 if(p&&(p.colors.length||p.sizes.length))form.elements.stock.title='إجمالي كميات الخيارات؛ لتغييره استخدم ضبط الكمية في قسم المخزون.';
 const preview=dialog.querySelector('.preview');preview.querySelector('img').src=p?.image||store.image;
 preview.querySelector('[data-preview-name]').textContent=p?.name||'اسم المنتج';preview.querySelector('[data-preview-price]').innerHTML=money(p?.basePrice||0);
 showSwatches();
}
async function saveServerProduct(form,data){
 const old=findProduct(editorProduct),colors=splitList(data.colors),sizes=splitList(data.sizes);
 if(colors.length>15||sizes.length>20)throw Error('الحد 15 لونًا و20 مقاسًا.');
 const fields=new FormData(form);fields.set('colors',JSON.stringify(colors.map(name=>({...(old?.colors.find(c=>c.name===name)?.id?{id:old.colors.find(c=>c.name===name).id}:{}),name,hex:chosenSwatches.get(name)||initialSwatch(name)}))));fields.set('sizes',JSON.stringify(sizes));
 fields.delete('photo');if(data.photo?.size){const photo=await imageFile(data.photo);const blob=await(await fetch(photo)).blob();fields.set('photo',blob,'product.webp');}
 if(old)fields.set('_method','PUT');else fields.delete('version');
 return productSaved('/user/products'+(old?'/'+old.id:''),'POST',fields);
}
const splitList=s=>[...new Set(s.split(/[,،\n]/).map(x=>x.trim()).filter(Boolean))];
const newid=()=>crypto.randomUUID?.()||Array.from(crypto.getRandomValues(new Uint32Array(3)),x=>x.toString(16)).join('-');
const stockName=p=>p.stock===0?'نافد':p.stock<=3?'منخفض':'متوفر';
const stockTag=p=>tag(stockName(p),p.stock<=3?'amber':'green');
let chosenSwatches=new Map();
let filters={q:'',category:'',state:''},editorProduct,editorOffer;
function patchOf(p){
 return {id:p.id,storeId,name:p.name,category:p.category,description:p.description,price:p.basePrice,image:p.image,stock:p.stock,variantStock:{...p.variantStock},colors:p.colors.map(({id,name,hex})=>({id,name,hex})),sizes:p.sizes.slice(),state:p.state};
}
function picks(name,label,choices,current){return `<label class="field">${label}<select name="${name}">${choices.map(([v,t])=>option(v,t,current)).join('')}</select></label>`;}
function productRows(){
 const chosen=products.filter(p=>p.name.includes(filters.q)&&(!filters.category||p.category===filters.category)&&(!filters.state||p.state===filters.state));
 return chosen.length?chosen.map(p=>`<div class="item-row">${img(p.image,'thumb',p.name)}<div class="grow"><strong data-no-localization>${esc(p.name)}</strong><small>${esc(p.category)}</small></div><div>${money(p.price)}<small>${num(p.stock)} قطعة</small></div>${tag(p.state==='active'?'نشط':'متوقف',p.state==='active'?'green':'')}${canProduct('update')?btn('تعديل','product',p.id):''}</div>`).join(''):blank('لا توجد منتجات مطابقة','جرّب فئة أخرى أو أضف منتجاً جديداً.','products');
}
screens.products=()=>{
 action(canProduct('create')?btn(ic('plus')+' إضافة منتج','product','','primary'):'');
 return `<section class="card"><div class="filters">${field('search','بحث',filters.q,'type="search" placeholder="اسم المنتج"')}${picks('category','الفئة',[['','كل الفئات'],...[...new Set(products.map(p=>p.category))].map(x=>[x,x])],filters.category)}${picks('state','الحالة',[['','كل الحالات'],['active','نشط'],['paused','متوقف']],filters.state)}</div><div id="product-list">${productRows()}</div></section>`;
};
root.addEventListener('input',e=>{if(tab!=='products'||!e.target.closest('.filters'))return;
 filters[e.target.name==='search'?'q':e.target.name]=e.target.value;document.querySelector('#product-list').innerHTML=productRows();});
const fileField=(name,label)=>`<label class="field">${label}<input type="file" name="${name}" accept="image/png,image/jpeg,image/webp"></label>`;
async function imageFile(file,fallback){
 if(!file?.size)return fallback;
 if(file.size>8e6||!['image/png','image/jpeg','image/webp'].includes(file.type))throw Error('اختر صورة PNG أو JPEG أو WebP بحجم أقل من 8 ميغابايت.');
 const bitmap=await createImageBitmap(file),ratio=Math.min(1,750/Math.max(bitmap.width,bitmap.height)),canvas=document.createElement('canvas');
 canvas.width=Math.max(1,Math.round(bitmap.width*ratio));canvas.height=Math.max(1,Math.round(bitmap.height*ratio));canvas.getContext('2d').drawImage(bitmap,0,0,canvas.width,canvas.height);bitmap.close();
 return canvas.toDataURL('image/webp',.78);
}
handlers.product=id=>{
 editorProduct=id||null;const p=findProduct(id);
 chosenSwatches=new Map((p?.colors||[]).map(c=>[c.name,c.hex]));
 if(liveProducts())return serverProductForm(id,p);
 modal(p?'تعديل المنتج':'منتج جديد',`<div class="preview">${img(p?.image||store.image,'thumb')}<div><small>معاينة المنتج</small><strong data-preview-name>${esc(p?.name||'اسم المنتج')}</strong><b data-preview-price>${money(p?.basePrice||0)}</b></div></div>
 <div class="fields">${field('name','اسم المنتج',p?.name,'required maxlength="100"')}${field('category','الفئة',p?.category,'required maxlength="60"')}${field('price','السعر بالدولار',p?.basePrice,'required type="number" min="0.01" max="1000000" step=".01"')}${field('stock','الكمية الأساسية',p?.stock??0,'required type="number" min="0" max="100000" step="1"')}</div>
 <label class="field">الوصف<textarea name="description" maxlength="1500">${esc(p?.description)}</textarea></label>${fileField('photo','صورة المنتج')}
 ${field('colors','الألوان (افصل بينها بفاصلة)',p?.colors.map(c=>c.name).join('، '),'maxlength="250"')}<div id="swatches" class="swatches"></div>${field('sizes','المقاسات (افصل بينها بفاصلة)',p?.sizes.join('، '),'maxlength="250"')}
 ${picks('state','العرض في المتجر',[['active','نشط'],['paused','متوقف']],p?.state||'active')}`,'product',p?btn('حذف المنتج','remove',p.id,'danger'):'');showSwatches();
};
// Names establish the initial swatch; an explicit color-picker choice remains authoritative.
const swatchName=name=>String(name).trim().toLowerCase().normalize('NFKD').replace(/[\u064b-\u065f\u0670\u0640]/g,'').replace(/[أإآٱ]/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').replace(/\s+/g,' ');
const namedSwatches=new Map([
 [['احمر','red'],'#dc2626'],[['ازرق','blue'],'#2563eb'],[['اخضر','green'],'#16a34a'],[['اصفر','yellow'],'#eab308'],
 [['اسود','black'],'#111827'],[['ابيض','white'],'#ffffff'],[['برتقالي','orange'],'#f97316'],[['وردي','pink'],'#ec4899'],
 [['بنفسجي','purple','violet'],'#9333ea'],[['بني','brown'],'#92400e'],[['رمادي','رصاصي','gray','grey'],'#6b7280'],
 [['ذهبي','gold','golden'],'#d1a45b'],[['فضي','silver'],'#c0c0c0'],[['بيج','beige'],'#d6c2a2'],[['كحلي','navy'],'#1e3a5f'],
 [['خمري','نبيذي','burgundy'],'#761c35'],[['زيتي','olive'],'#65743a'],[['تركواز','فيروزي','turquoise','teal'],'#0d9488']
].flatMap(([names,hex])=>names.map(name=>[swatchName(name),hex])));
const initialSwatch=name=>namedSwatches.get(swatchName(name))||'#6b7280';
function showSwatches(){
 const colors=splitList(dialog.querySelector('[name=colors]').value);
 dialog.querySelector('#swatches').innerHTML=(colors.length?'<button type="button" class="btn light" data-match-swatches>مطابقة الألوان مع أسمائها</button>':'')+colors.slice(0,15).map((name,i)=>{
 if(!chosenSwatches.has(name))chosenSwatches.set(name,initialSwatch(name));
 return `<label><input type="color" data-swatch="${esc(name)}" value="${esc(chosenSwatches.get(name))}">${esc(name)}</label>`;
 }).join('');
}
dialog.addEventListener('click',e=>{
 if(!e.target.closest('[data-match-swatches]'))return;
 for(const name of splitList(dialog.querySelector('[name=colors]').value))if(namedSwatches.has(swatchName(name)))chosenSwatches.set(name,initialSwatch(name));
 showSwatches();
});
dialog.addEventListener('input',async e=>{
 const f=e.target.form;if(f?.dataset.form!=='product')return;
 if(e.target.name==='colors')showSwatches();
 if(e.target.hasAttribute('data-swatch'))chosenSwatches.set(e.target.dataset.swatch,e.target.value);
 const preview=dialog.querySelector('.preview');preview.querySelector('[data-preview-name]').textContent=f.elements.name.value||'اسم المنتج';preview.querySelector('[data-preview-price]').innerHTML=money(Number(f.elements.price.value));
 if(e.target.name==='photo'&&e.target.files[0])try{preview.querySelector('img').src=await imageFile(e.target.files[0]);}catch(err){issue(err);}
});
forms.product=async(f,data)=>{
 if(liveProducts())return saveServerProduct(f,data);
 const old=findProduct(editorProduct),id=old?.id||'v-'+storeId+'-'+newid(),colors=splitList(data.colors),sizes=splitList(data.sizes);
 if(!data.name.trim()||!data.category.trim())throw Error('أدخل اسم المنتج وفئته.');
 if(colors.length>15||sizes.length>20||sizes.some(s=>s.includes('|')))throw Error('الحد 15 لوناً و20 مقاساً. احذف علامة | من أسماء المقاسات.');
 const colorList=colors.map(name=>({name,id:old?.colors.find(c=>c.name===name)?.id||'c-'+newid(),hex:chosenSwatches.get(name)||initialSwatch(name)}));
 const stock=Number(data.stock),variantStock={};
 for(const c of colorList.length?colorList:[null])for(const size of sizes.length?sizes:['']){
 const key=(c?.id||'')+'|'+size;if(old?.variantStock[key]!==undefined)variantStock[key]=Math.min(stock,old.variantStock[key]);}
 const p={id,storeId,name:data.name.trim(),category:data.category.trim(),description:data.description.trim(),price:Number(data.price),stock,variantStock,
 image:await imageFile(data.photo,old?.image||store.image),colors:colorList.map(({id,name,hex})=>({id,name,hex})),sizes,state:data.state};
 await mutate(d=>d.products[id]=p);
};
handlers.remove=id=>{const p=findProduct(id);deletionVersion=p.version;modal('حذف المنتج من المتجر',`<p>هل تريد إزالة «${esc(p.name)}» من قائمة التاجر وواجهة المتجر؟ ستبقى نسخة المنتج في الطلبات السابقة.</p>${btn('تأكيد الحذف','deleteProduct',id,'primary')}${btn('إلغاء','close')}`);};
handlers.deleteProduct=id=>liveProducts()?productSaved('/user/products/'+id,'DELETE',{version:deletionVersion}):mutate(d=>{d.products[id]={...patchOf(findProduct(id)),state:'deleted'};});
screens.inventory=()=>`<div class="stats three">${stat('منتجات متوفرة',products.filter(p=>p.stock>3).length,'inventory')}${stat('مخزون منخفض · حتى 3',products.filter(p=>p.stock>0&&p.stock<=3).length,'clock')}${stat('منتجات نافدة',products.filter(p=>!p.stock).length,'products')}</div><section class="card"><h2>كميات المنتجات</h2>${products.map(p=>`<div class="item-row">${img(p.image,'thumb',p.name)}<div class="grow"><strong data-no-localization>${esc(p.name)}</strong><small>${esc(p.category)}</small></div><div class="meter"><b>${num(p.stock)} قطعة</b><progress value="${p.stock}" max="${Math.max(15,p.stock)}"></progress></div>${stockTag(p)}${canProduct('update')?btn('ضبط الكمية','stock',p.id):''}</div>`).join('')||blank('المخزون فارغ','ابدأ بإضافة منتج.','inventory')}</section>`;
let stockKeys=[];
handlers.stock=id=>{editorProduct=id;const p=findProduct(id);stockKeys=[];
 for(const c of p.colors.length?p.colors:[null])for(const s of p.sizes.length?p.sizes:[''])if(c||s)stockKeys.push({key:(c?.id||'')+'|'+s,label:[c?.name,s].filter(Boolean).join(' · ')});
 if(liveProducts()&&!canProduct('update'))throw Error('لا تملك صلاحية تعديل المخزون.');
 modal('مخزون '+p.name,(liveProducts()?document.querySelector('#vendorStockFields').innerHTML:'')+(stockKeys.length?'<p>اضبط كمية كل خيار. مجموع الخيارات هو مخزون المنتج المعروض.</p>':'')+(stockKeys.length?'<div class="fields">'+stockKeys.map((v,i)=>field('v'+i,v.label,p.variantStock[v.key]??p.stock,'required type="number" min="0" max="100000"')).join('')+'</div>':field('stock','الكمية المتاحة',p.stock,'required type="number" min="0" max="100000"')),'stock');
 if(liveProducts())dialog.querySelector('form [name=version]').value=p.version;
};
forms.stock=async(f,data)=>{if(liveProducts()){const payload={version:Number(f.elements.version.value)};if(stockKeys.length)payload.quantities=Object.fromEntries(stockKeys.map((v,i)=>[v.key,Number(data['v'+i])]));else payload.stock=Number(data.stock);return productSaved('/user/products/'+editorProduct+'/stock','PATCH',payload);}
 const p=patchOf(findProduct(editorProduct));
 if(stockKeys.length){p.variantStock=Object.fromEntries(stockKeys.map((v,i)=>[v.key,Number(data['v'+i])]));p.stock=Object.values(p.variantStock).reduce((a,b)=>a+b,0);}else p.stock=Number(data.stock);
 await mutate(d=>d.products[p.id]=p);
};
const offerLabels={invalid:'راجع قيمة الخصم',pending:'بانتظار الإدارة',rejected:'مرفوض',stopped:'موقوف إدارياً',active:'نشط',upcoming:'قادم',ended:'منتهٍ',paused:'متوقف'};
const localTime=n=>{const d=new Date(n);return new Date(n-d.getTimezoneOffset()*60000).toISOString().slice(0,16);};
screens.offers=()=>{
 action(btn(ic('plus')+' إنشاء عرض','offer','','primary'));
 return `<section class="card"><h2>عروض المتجر</h2><p>يسري السعر الأقل بين العروض النشطة على السعر الأساسي. تحتفظ الطلبات المؤكدة بأسعارها.</p>${Object.values(db.offers).map(o=>{const p=findProduct(o.productId);return `<div class="item-row">${p?img(p.image,'thumb'):ic('offers')}<div class="grow"><strong>${esc(p?.name||'منتج محذوف')}</strong><small>${date(o.start)} — ${date(o.end)}</small></div><b>${o.type==='percent'?num(o.value)+'٪':money(o.value)}</b>${tag(offerLabels[V.offerState(o)],V.offerState(o)==='active'?'green':'')}${p?btn('تعديل','offer',o.id):''}${btn(o.enabled?'إيقاف':'تفعيل','toggleOffer',o.id)}</div>`;}).join('')||blank('لا توجد عروض بعد','اختر منتجاً وحدد فترة الخصم.','offers')}</section>`;
};
handlers.offer=id=>{if(!products.length)throw Error('أضف منتجاً أولاً.');editorOffer=id||null;const o=db.offers[id];
 modal('تفاصيل العرض',(window.NexoraVendorClient?'<input type="hidden" name="'+(o?'version':'token')+'" value="'+(o?o.version:crypto.randomUUID())+'">':'')+picks('productId','المنتج',products.map(p=>[p.id,p.name]),o?.productId)+picks('type','نوع الخصم',[['percent','نسبة مئوية'],['fixed','قيمة بالدولار']],o?.type)+field('value','قيمة الخصم',o?.value??10,'required type="number" min=".01" step=".01"')+field('start','بداية العرض',localTime(o?.start??Date.now()),'required type="datetime-local"')+field('end','نهاية العرض',localTime(o?.end??Date.now()+86400000),'required type="datetime-local"')+'<p id="offer-preview"></p>','offer');previewOffer();
};
function previewOffer(){const f=dialog.querySelector('form[data-form=offer]');if(!f)return;const p=findProduct(f.elements.productId.value);
 document.querySelector('#offer-preview').innerHTML='السعر الأساسي '+money(p.basePrice)+' ← سعر العرض '+money(V.amount(p.basePrice,{type:f.elements.type.value,value:Number(f.elements.value.value)}));}
dialog.addEventListener('input',previewOffer);
forms.offer=async(f,data)=>{if(window.NexoraVendorClient){const payload={productId:Number(data.productId),type:data.type,value:data.value,start:new Date(data.start).toISOString(),end:new Date(data.end).toISOString()};if(editorOffer)payload.version=Number(data.version);else payload.token=data.token;await NexoraVendorClient.request('/user/offers'+(editorOffer?'/'+encodeURIComponent(editorOffer):''),editorOffer?'PUT':'POST',payload,false);sessionStorage.setItem('nx.vendor.notice','حُفظ العرض حسب سياسة المول.');location.reload();return;}const id=editorOffer||'offer-'+newid(),o={id,productId:data.productId,type:data.type,value:Number(data.value),start:Date.parse(data.start),end:Date.parse(data.end),enabled:db.offers[id]?.enabled??true};
 if(o.end<=o.start)throw Error('يجب أن تكون نهاية العرض بعد بدايته.');if(o.value>(o.type==='percent'?100:findProduct(o.productId).basePrice))throw Error('تجاوز الخصم الحد المسموح.');await mutate(d=>d.offers[id]=o);
};
handlers.toggleOffer=async id=>{if(window.NexoraVendorClient){await NexoraVendorClient.request('/user/offers/'+encodeURIComponent(id)+'/enabled','PATCH',{version:db.offers[id].version,enabled:!db.offers[id].enabled},false);location.reload();return;}return mutate(d=>d.offers[id].enabled=!d.offers[id].enabled,db.revision);};
screens.settings=()=>`<form class="card settings" data-form="settings"><h2>هوية المتجر</h2><p>معرّف المتجر <bdi>${esc(storeId)}</bdi></p><div class="fields">${field('name','اسم المتجر',store.name,'required maxlength="100"')}${picks('category','الفئة',V.original.categories.map(c=>[c.id,c.name]),store.category)}${fileField('logo','شعار المتجر داخل الدائرة')}${fileField('hero','صورة العرض الكبيرة للمتجر')}</div><label class="field">وصف المتجر<textarea name="description" maxlength="1500" data-no-localization>${esc(store.description)}</textarea></label><div class="fields">${field('contact','معلومات التواصل',store.contact,'maxlength="160"')}${field('hours','ساعات العمل',store.hours,'maxlength="160"')}${picks('compact','عرض صفوف اللوحة',[['no','مريح'],['yes','مضغوط']],store.compact)}</div><button class="btn primary" ${window.NexoraVendorClient&&!NexoraVendorClient.state.abilities.includes('store.configure')?'disabled':''}>حفظ الإعدادات</button></form>`;
forms.settings=async(f,data)=>{if(window.NexoraVendorClient){const payload=new FormData();for(const name of ['name','category','description','contact','hours','compact'])payload.set(name,String(data[name]||''));for(const kind of ['logo','hero']){const file=f.elements[kind].files[0];if(file)payload.set(kind+'_file',file);}payload.set('version',String(NexoraVendorClient.state.store.version));payload.set('_method','PUT');await NexoraVendorClient.request('/user/store-settings','POST',payload,false);sessionStorage.setItem('nx.vendor.notice','حُفظت هوية المتجر.');location.reload();return;}const previous=db.revision;
 const logo=await imageFile(data.logo,store.logo),hero=await imageFile(data.hero,store.hero);
 if(!data.name.trim())throw Error('أدخل اسم المتجر.');
 await mutate(d=>{d.settings={name:data.name.trim(),category:data.category,contact:data.contact.trim(),hours:data.hours.trim(),description:data.description.trim(),compact:data.compact,hero};if(logo)d.settings.logo=logo;},previous);};
