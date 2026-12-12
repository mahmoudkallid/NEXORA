/* Phase 3 fixtures. Every price, quantity, material and availability is illustrative.
   The existing mall directory is read, never mutated. No network/API is required. */
(() => {
  'use strict';
  if(window.NexoraPublicState){
    const d=window.NexoraPublicState;
    // Recheck timed prices only on public pages, after the shopper finishes interacting.
    if(d.nextPricingAt&&typeof location!=='undefined'&&!location.pathname.startsWith('/customer/')){
      const ms=Date.parse(d.nextPricingAt)-Date.parse(d.serverTime);
      function refreshWhenIdle(){
        if(document.visibilityState==='visible'&&!document.querySelector('input:focus,textarea:focus,select:focus,dialog[open]'))location.reload();
        else setTimeout(refreshWhenIdle,1000);
      }
      if(Number.isFinite(ms))setTimeout(refreshWhenIdle,Math.min(2147483647,Math.max(100,ms+100)));
    }
    window.NexoraCatalog={version:1,isDemo:false,products:d.products,stores:d.stores,categories:d.categories,getProduct:id=>d.products.find(p=>p.id===id),getStore:id=>d.stores.find(s=>s.id===id),forStore:id=>d.products.filter(p=>p.storeId===id)};return;
  }
  const asset = (name) => `../store-experience/assets/${name}.webp`;
  const legacy = (name) => `../assets/${name}`;
  const color = (id, name, hex, image, back) => ({ id, name, hex, image, back });
  const wine = color('wine', 'عنّابي', '#741d35', asset('blazer-wine'), asset('blazer-back'));
  const cream = color('cream', 'كريمي', '#eee0c9', asset('blazer-cream'));
  const sizes = ['S', 'M', 'L', 'XL'];
  const products = [];
  function add(id, storeId, name, category, image, price, extra = {}) {
    const p = { id, storeId, name, category, image, price, currency: 'USD', oldPrice: null,
      description: 'اختيار من تشكيلة المتجر، بتفاصيل مدروسة ولمسة أنيقة تناسب يومك.',
      details: ['تصميم توضيحي من مجموعة NEXORA', 'الصورة والمواصفات لأغراض العرض'],
      colors: [], sizes: [], sizeLabel: 'المقاس', stock: 12, variantStock: {},
      badge: '', createdAt: `2026-11-${String(16 - products.length % 12).padStart(2, '0')}`,
      isDemo: true, ...extra };
    p.discount = p.oldPrice ? Math.round((1 - p.price / p.oldPrice) * 100) : 0;
    p.onSale = p.discount > 0;
    p.gallery = extra.gallery || [{ src: image, label: 'الصورة الرئيسية' }, { src: image, label: 'تفاصيل الخامة', detail: true }];
    products.push(p); return p;
  }
  add('royal-blazer', 'royal-fashion', 'بليزر رويال بأزرار ذهبية', 'بليزرات ومعاطف', asset('blazer-wine'), 89, {
    oldPrice: 120, badge: 'اختيار رويال', sizes, colors: [wine, cream], variantStock: { 'cream|XL': 0 },
    description: 'قصّة متوازنة، لون عميق، وأزرار ذهبية تصنع الفرق. بليزر يرافق إطلالتك من يوم العمل إلى أمسية خاصة.',
    details: ['قصّة مزدوجة الأزرار مع ياقة محددة', 'ملمس صوفي ناعم وبطانة مريحة — مواصفات توضيحية', 'ألوان عنّابية وكريمية مع صور مستقلة'],
    gallery: [{ src: asset('blazer-wine'), label: 'الواجهة الأمامية' }, { src: asset('blazer-back'), label: 'الجهة الخلفية' }, { src: asset('blazer-wine'), label: 'تفاصيل النسيج', detail: true }]
  });
  add('royal-trench', 'royal-fashion', 'معطف كاميـل بحزام', 'بليزرات ومعاطف', asset('coat-camel'), 145, { oldPrice: 180, sizes, colors: [color('camel', 'جملي', '#b18758')], description: 'طبقة دافئة بقصّة طويلة وحزام يحدد الخصر. لون جملي هادئ ينسجم مع القطع اليومية.', details: ['قصّة طويلة مع حزام قابل للربط', 'نسيج صوفي توضيحي · ياقة عريضة'], badge: 'تشكيلة الموسم' });
  add('royal-knit', 'royal-fashion', 'كنزة آيفوري بضفائر', 'كنزات', asset('knit-ivory'), 54, { sizes, colors: [color('ivory', 'عاجي', '#eee0c9')], description: 'نسيج غني بضفائر واضحة وملمس دافئ. قطعة هادئة لإطلالات الشتاء المريحة.' });
  add('royal-satin', 'royal-fashion', 'فستان أوليف ساتان', 'فساتين وتنانير', asset('dress-olive'), 110, { sizes, colors: [color('olive', 'زيتوني', '#626344')], description: 'انسيابية ناعمة ولمعة خفيفة، مع أكمام طويلة وحزام يضبط الإطلالة.', badge: 'وصل حديثاً' });
  add('royal-bag', 'royal-fashion', 'حقيبة سيغنتشر العنّابية', 'حقائب وإكسسوارات', asset('bag-burgundy'), 75, { oldPrice: 95, colors: [color('wine', 'عنّابي', '#741d35')], description: 'شكل هندسي متزن، ملمس جلدي غني، وقفل ذهبي صغير. كل التفاصيل في قطعة واحدة.', gallery: [{src:asset('bag-burgundy'),label:'زاوية أمامية'}, {src:asset('bag-back'),label:'زاوية خلفية'}, {src:asset('bag-burgundy'),label:'تفاصيل الجلد',detail:true}] });
  add('royal-city-bag', 'royal-fashion', 'حقيبة المدينة الحمراء', 'حقائب وإكسسوارات', legacy('category-fashion.jpg'), 62, { colors: [color('red', 'أحمر', '#ba2027')], description: 'لمسة حمراء جريئة لإطلالتك اليومية. صورة توضيحية من أصول NEXORA الأصلية.' });
  add('royal-sneaker', 'royal-fashion', 'حذاء موشن الرياضي', 'أحذية', 'parallax-shoes/green.png', 68, { oldPrice: 85, sizes: ['36','37','38','39','40','41'], colors: [color('green','أسود وزمردي','#176c50','parallax-shoes/green.png'), color('blue','أزرق','#36649b','parallax-shoes/blue.png'), color('red','أبيض وأحمر','#c13035','parallax-shoes/red.png')], description: 'خطوط رياضية مع تفاصيل لونية واضحة. جرّب الألوان الثلاثة وشاهد الصورة تتغير مع اختيارك.' });
  add('royal-skirt', 'royal-fashion', 'تنورة شامبين بليسيه', 'فساتين وتنانير', asset('skirt-satin'), 59, { sizes, colors: [color('champagne','شامبين','#d3ba8e')], description: 'ثنيات متناسقة تتحرك بانسيابية ولمعة ساتان هادئة.', oldPrice: 72 });
  add('royal-loafers', 'royal-fashion', 'لوفر كلاسيك العنّابي', 'أحذية', asset('loafers'), 82, { sizes: ['36','37','38','39','40'], colors: [color('wine','عنّابي','#581b28')], description: 'أناقة يومية بقصّة كلاسيكية وتفصيل معدني ذهبي.' });
  add('royal-scarf', 'royal-fashion', 'وشاح رويال الحريري', 'حقائب وإكسسوارات', asset('scarf'), 29, { colors: [color('pattern','عنّابي وذهبي','#a57a40')], description: 'نقشة هندسية بألوان المجموعة، تُكمل الحقيبة أو تضيف لمسة إلى الياقة.', stock: 0, badge: 'نفد تجريبياً' });

  add('tech-studio','nexora-tech','سماعات استوديو لاسلكية','الصوتيات',legacy('category-electronics.jpg'),79,{oldPrice:99,colors:[color('black','أسود','#272526')],details:['تصميم محيطي للأذن — نموذج توضيحي','خصائص الاتصال والبطارية غير معتمدة تجارياً']});
  add('tech-work','nexora-tech','سماعات يوم العمل','الصوتيات',legacy('category-electronics.jpg'),49,{badge:'اختيار المتجر',colors:[color('black','أسود','#272526')],description:'نموذج لسماعات يومية للعمل والاستماع. الصورة مشتركة لتوضيح فئة المنتج.'});
  add('tech-desk','nexora-tech','مجموعة المكتب الذكي','مجموعات تقنية',legacy('category-electronics.jpg'),129,{description:'تشكيلة توضيحية للإكسسوارات التقنية؛ الصورة تمثل المجموعة ولا تحدد طرازاً تجارياً.'});
  for (const [storeId,prefix] of [['addana-cafe','cafe'],['alsham-gourmet','sham']]) {
    add(`${prefix}-coffee`,storeId,'قهوة اليوم','مشروبات',legacy('category-food.jpg'),4,{sizes:['صغير','وسط','كبير'],sizeLabel:'الحجم',description:'استراحة صغيرة بنكهة القهوة. الأحجام والسعر في هذه القائمة تجريبية.'});
    add(`${prefix}-breakfast`,storeId,'استراحة قهوة ومخبوزات','وجبات خفيفة',legacy('category-food.jpg'),9,{oldPrice:12,description:'نموذج لقائمة القهوة والمخبوزات، بصور توضيحية من مجموعة المول.'});
    add(`${prefix}-gathering`,storeId,'مجموعة الضيافة','مجموعات',legacy('category-food.jpg'),24,{description:'تشكيلة تجريبية للمشاركة. المكونات والكمية تمثل سيناريو عرض فقط.'});
  }
  for (const [storeId,prefix] of [['nukhba-jewelry','nukhba'],['aura-beauty','aura']]) {
    add(`${prefix}-rose`,storeId,'عطر روز بإحساس زهري','عطور',legacy('category-beauty.jpg'),55,{oldPrice:70,sizes:['50 ml','100 ml'],sizeLabel:'السعة',description:'نموذج لعطر بلمسات زهرية، بتصميم زجاجة وردية. التركيبة والسعات توضيحية.'});
    add(`${prefix}-signature`,storeId,'عطر سيغنتشر','عطور',legacy('category-beauty.jpg'),72,{sizes:['50 ml','100 ml'],sizeLabel:'السعة',description:'تشكيلة عطرية توضيحية للمناسبات؛ الصور لا تمثل علامة تجارية معتمدة.'});
    add(`${prefix}-gift`,storeId,'اختيارات الجمال للهدايا','مجموعات هدايا',legacy('store-beauty.jpg'),115,{description:'مجموعة هدايا تجريبية. الصورة تعرض أجواء المتجر، وتفاصيل محتويات المجموعة لم تُعتمد.'});
  }
  add('home-sofa','home-style','أريكة ساند الدافئة','أثاث',legacy('category-home.jpg'),320,{oldPrice:380,colors:[color('sand','رملي','#bc916b')],sizes:['مقعدان','ثلاثة مقاعد'],sizeLabel:'الحجم'});
  add('home-living','home-style','زاوية معيشة هادئة','مجموعات',legacy('store-home.jpg'),590,{description:'مجموعة أثاث توضيحية، بصورتها الكاملة لتصور الإحساس بالمكان.'});
  add('home-details','home-style','تفاصيل منزلية دافئة','ديكور',legacy('category-home.jpg'),65,{description:'اختيارات ديكور مصوّرة ضمن مشهد منزلي توضيحي.',stock:0});
  add('kids-teddy','little-steps','دبدوب العناق','دمى',legacy('category-kids.jpg'),18,{oldPrice:24,sizes:['صغير','كبير'],sizeLabel:'الحجم',description:'دمية دب لطيفة من صور المشروع. المقاسات والخامات بيانات عرض وليست إرشادات سلامة معتمدة.'});
  add('kids-gift','little-steps','هدية صغيرة سعيدة','هدايا',legacy('category-kids.jpg'),35,{description:'تشكيلة هدايا توضيحية من عالم خطوات صغيرة.'});
  add('kids-bear','little-steps','دبدوب بحجم كبير','دمى',legacy('category-kids.jpg'),29,{description:'نموذج لحجم أكبر من الدمية، باستخدام صورة الفئة التوضيحية نفسها.'});
  for(const [source,id] of [['royal-knit','studio-knit'],['royal-skirt','studio-skirt'],['royal-loafers','studio-loafers'],['royal-city-bag','studio-bag']]) {
    const p=products.find(p=>p.id===source);
    add(id,'studio-fashion',p.name,p.category,p.image,p.price,{...p,id,storeId:'studio-fashion',badge:'',stock:8});
  }
  const themes = {
    'royal-fashion':{eyebrow:'THE ROYAL EDIT · 2026',headline:'تفاصيل تُشبهك.\nأناقة تُحكى.',intro:'قطع نختارها بعناية، لإطلالة لا تحتاج إلى الكثير.',hero:asset('royal-editorial'),tone:'#761c35'},
    'nexora-tech':{eyebrow:'THE EVERYDAY UPGRADE',headline:'تفاصيل أذكى.\nليوم أسهل.',intro:'صوت، اتصال، واختيارات تواكب إيقاعك.',tone:'#293e51'},
    'addana-cafe':{eyebrow:'A MOMENT FOR YOURSELF',headline:'خذ وقتك.\nواختر مزاجك.',intro:'استراحة دافئة في قلب جولتك.',tone:'#71513b'},
    'nukhba-jewelry':{eyebrow:'THE GIFT EDIT',headline:'لمسات صغيرة.\nأثر لا يُنسى.',intro:'اكتشف نماذج العطور والهدايا في دليل النخبة.',tone:'#695039'},
    'alsham-gourmet':{eyebrow:'MADE TO SHARE',headline:'لِلَمّة الحلوة.\nولحظة ألذ.',intro:'اختيارات توضيحية تستكمل وقتك في المول.',tone:'#6a4435'},
    'home-style':{eyebrow:'THE WARM LIVING EDIT',headline:'بيتك، بطريقتك.\nتفصيل بعد تفصيل.',intro:'ألوان دافئة ومساحات تستحق أن تعيشها.',tone:'#5f634f'},
    'little-steps':{eyebrow:'SMALL THINGS, BIG JOY',headline:'فرحة صغيرة.\nوعالم كبير.',intro:'دمى وهدايا تجريبية لعالم مليء بالألوان.',tone:'#9a574c'},
    'aura-beauty':{eyebrow:'THE BEAUTY RITUAL',headline:'لكِ لحظتك.\nولها عطرك.',intro:'لمسات عطرية وتفاصيل تضيف شيئاً من الجمال.',tone:'#8b5364'},
    'studio-fashion':{eyebrow:'THE DAILY WARDROBE',headline:'كل يوم.\nإطلالة جديدة.',intro:'قطع يومية تنسجم مع أسلوبك الخاص.',tone:'#615047'}
  };
  const stores=(window.NexoraMallData?.stores || []).map(s=>({...s,...themes[s.id],hero:themes[s.id]?.hero || s.image}));
  window.NexoraCatalog={ version:1, isDemo:true, products, stores, categories:window.NexoraMallData?.categories || [],
    getProduct:id=>products.find(p=>p.id===id), getStore:id=>stores.find(s=>s.id===id),
    forStore:id=>products.filter(p=>p.storeId===id), asset };
})();
