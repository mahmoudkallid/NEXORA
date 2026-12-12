/* NEXORA Al-Hamra: presentation fixtures, not verified trading information.
   Replace this data source with the same shape when Laravel is connected. */
(() => {
  'use strict';
  if(window.NexoraPublicState){const d=window.NexoraPublicState;window.NexoraMallData={...d,stores:d.mall?d.stores.filter(s=>s.mallId===d.mall.id):d.stores};return;}
  window.NexoraMallData = {
    isDemo: true,
    mall: { name: 'مول الحمرا', city: 'الدانا، سوريا', image: '../assets/mall-hero.jpg' },
    floors: [ { id: 'GF', name: 'الطابق الأرضي', short: 'الأرضي' }, { id: 'F1', name: 'الطابق الأول', short: 'الأول' } ],
    categories: [
      { id: 'fashion', name: 'الألبسة والموضة', icon: 'bag', image: '../assets/category-fashion.jpg' },
      { id: 'electronics', name: 'الإلكترونيات', icon: 'device', image: '../assets/category-electronics.jpg' },
      { id: 'beauty', name: 'العطور والتجميل', icon: 'spark', image: '../assets/category-beauty.jpg' },
      { id: 'food', name: 'المطاعم والمقاهي', icon: 'cup', image: '../assets/category-food.jpg' },
      { id: 'home', name: 'المنزل والمفروشات', icon: 'home', image: '../assets/category-home.jpg' },
      { id: 'kids', name: 'الأطفال', icon: 'smile', image: '../assets/category-kids.jpg' }
    ],
    stores: [
      {
        id: 'royal-fashion', mapId: 'royal-fashion', name: 'أزياء الحمرا الملكية', english: 'ROYAL FASHION', category: 'fashion', floor: 'GF', unit: 'GF-101', status: 'open', featured: 1,
        monogram: 'RF', image: '../assets/store-fashion.jpg', gallery: ['../assets/store-fashion.jpg', '../assets/category-fashion.jpg'],
        description: 'تفاصيل أنيقة وإطلالات تختارينها على ذوقك. اكتشف تشكيلة توضيحية من الأزياء والإكسسوارات، من القطع اليومية إلى المناسبات الخاصة.',
        location: 'الطابق الأرضي، قرب البهو الرئيسي. الوحدة مستندة إلى نموذج الخريطة، وليست موقعاً موثقاً.',
        products: [ { name: 'بدلة رسمية كلاسيكية', image: '../assets/store-fashion.jpg', note: 'تشكيلة توضيحية' }, { name: 'حقيبة جلدية', image: '../assets/category-fashion.jpg', note: 'ألوان متعددة · نموذج' } ]
      },
      {
        id: 'nexora-tech', mapId: 'nexora-tech', name: 'نيكسورا تك للإلكترونيات', english: 'NEXORA TECH', category: 'electronics', floor: 'GF', unit: 'GF-105', status: 'open', featured: 2,
        monogram: 'NT', image: '../assets/store-tech.jpg', gallery: ['../assets/store-tech.jpg', '../assets/category-electronics.jpg'],
        description: 'عالم من الأجهزة والتقنيات في مكان واحد. نموذج لمتجر يقدم الحواسيب والهواتف والإكسسوارات الذكية لتجربة يومية أكثر سهولة.',
        location: 'الطابق الأرضي، مقابل منطقة البهو في نموذج الخريطة.',
        products: [ { name: 'سماعات لاسلكية', image: '../assets/category-electronics.jpg', note: 'منتج توضيحي' }, { name: 'أجهزة ذكية', image: '../assets/store-tech.jpg', note: 'تشكيلة توضيحية' } ]
      },
      {
        id: 'addana-cafe', mapId: 'addana-cafe', name: 'كافيه الدانا المختص', english: 'AD-DANA CAFÉ', category: 'food', floor: 'GF', unit: 'GF-109', status: 'open', featured: 3,
        monogram: 'DC', image: '../assets/category-food.jpg', gallery: ['../assets/category-food.jpg'],
        description: 'خذ استراحة على مزاجك بين جولات التسوق. نموذج لمقهى يجمع القهوة المختصة مع المخبوزات الطازجة والجلسات الهادئة.',
        location: 'الطابق الأرضي، إلى يمين النافورة في نموذج الخريطة.',
        products: [ { name: 'قهوة ومخبوزات', image: '../assets/category-food.jpg', note: 'قائمة تجريبية' } ]
      },
      {
        id: 'nukhba-jewelry', mapId: 'nukhba-jewelry', name: 'مجوهرات وساعات النخبة', english: 'AL-NUKHBA', category: 'beauty', floor: 'F1', unit: 'F1-201', status: 'closed', featured: 4,
        monogram: 'AN', image: '../assets/store-beauty.jpg', gallery: ['../assets/store-beauty.jpg', '../assets/category-beauty.jpg'],
        description: 'لمسات صغيرة تترك أثراً جميلاً. نموذج من دليل الخريطة للمجوهرات والساعات والعطور الشرقية، بتشكيلة مناسبة للهدايا والمناسبات.',
        location: 'الطابق الأول، الجناح الأيمن في نموذج الخريطة. حالة الإغلاق في الدليل تجريبية ومستقلة عن حالة الخريطة.',
        products: [ { name: 'عطر شرقي', image: '../assets/category-beauty.jpg', note: 'منتج توضيحي' } ]
      },
      {
        id: 'alsham-gourmet', mapId: 'alsham-gourmet', name: 'سوق ومطعم الشام الكبير', english: 'AL-SHAM GOURMET', category: 'food', floor: 'F1', unit: 'F1-204', status: 'open', featured: 5,
        monogram: 'SG', image: '../assets/category-food.jpg', gallery: ['../assets/category-food.jpg', '../assets/mall-discovery-feature.jpg'],
        description: 'اجمع العائلة حول نكهات شامية محببة بعد يوم من التسوق. نموذج لمطعم مع جلسات مطلة على البهو وركن للمأكولات والمنتجات المحلية.',
        location: 'الطابق الأول، قرب الجسر في نموذج الخريطة.',
        products: [ { name: 'جلسة عائلية ووجبات شامية', image: '../assets/category-food.jpg', note: 'صورة وقائمة توضيحية' } ]
      },
      {
        id: 'home-style', mapId: null, name: 'هوم ستايل', english: 'HOME STYLE', category: 'home', floor: 'F1', unit: 'F1-DEMO-01', status: 'open', featured: 6,
        monogram: 'HS', image: '../assets/store-home.jpg', gallery: ['../assets/store-home.jpg', '../assets/category-home.jpg'],
        description: 'مساحات تشبهك، وتفاصيل تجعل البيت أجمل. اكتشف نموذجاً لتشكيلات الأثاث والإضاءة والديكور بلمسات معاصرة ودافئة.',
        location: 'موضع افتراضي في الطابق الأول لغرض تجربة الدليل. هذا المتجر غير مرسوم في الخريطة الحالية.',
        products: [ { name: 'زاوية معيشة عصرية', image: '../assets/store-home.jpg', note: 'تشكيلة توضيحية' }, { name: 'أريكة بتفاصيل دافئة', image: '../assets/category-home.jpg', note: 'منتج توضيحي' } ]
      },
      {
        id: 'little-steps', mapId: null, name: 'خطوات صغيرة', english: 'LITTLE STEPS', category: 'kids', floor: 'F1', unit: 'F1-DEMO-02', status: 'closed', featured: 7,
        monogram: 'LS', image: '../assets/category-kids.jpg', gallery: ['../assets/category-kids.jpg'],
        description: 'عالم صغير من الألوان والمرح. نموذج لمتجر ألعاب وهدايا للأطفال، يساعد على استكشاف فلترة الدليل وتجربة تفاصيل المتاجر.',
        location: 'موضع افتراضي في الطابق الأول. لم تتم إضافة هذا النموذج إلى الخريطة الأصلية.',
        products: [ { name: 'دمية دب ناعمة', image: '../assets/category-kids.jpg', note: 'منتج توضيحي' } ]
      },
      {
        id: 'aura-beauty', mapId: null, name: 'أورا للعطور والجمال', english: 'AURA BEAUTY', category: 'beauty', floor: 'GF', unit: 'GF-DEMO-01', status: 'open', featured: 8,
        monogram: 'AB', image: '../assets/store-beauty.jpg', gallery: ['../assets/store-beauty.jpg', '../assets/category-beauty.jpg'],
        description: 'اكتشف عطرك المفضل ولمساتك الخاصة. نموذج لمتجر عطور ومستحضرات عناية مع صور توضيحية من أصول NEXORA.',
        location: 'موضع افتراضي في الطابق الأرضي، غير موجود ضمن متاجر الخريطة الخمسة.',
        products: [ { name: 'عطر بلمسات زهرية', image: '../assets/category-beauty.jpg', note: 'منتج توضيحي' } ]
      },
      {
        id: 'studio-fashion', mapId: null, name: 'ستوديو للأزياء', english: 'STUDIO FASHION', category: 'fashion', floor: 'F1', unit: 'F1-DEMO-03', status: 'open', featured: 9,
        monogram: 'SF', image: '../assets/store-fashion.jpg', gallery: ['../assets/store-fashion.jpg', '../assets/category-fashion.jpg'],
        description: 'إطلالات يومية بروح عصرية. نموذج إضافي لمتجر أزياء لتجربة دمج البحث مع التصنيفات والطوابق وحالات المتاجر.',
        location: 'موضع افتراضي في الطابق الأول. لا توجد نقطة لهذا المتجر على الخريطة الحالية.',
        products: [ { name: 'حقيبة يومية', image: '../assets/category-fashion.jpg', note: 'منتج توضيحي' } ]
      }
    ],
    /* Promotions are explicitly marked sample scenarios. No invented countdown,
       stock, prices, opening hours or live availability are presented as facts. */
    offers: [
      { id: 'royal-season', storeId: 'royal-fashion', title: 'إطلالة جديدة، بسعر ألطف', description: 'تخفيض توضيحي على قطع مختارة من تشكيلة الموسم.', percent: 50, image: '../assets/store-fashion.jpg', label: 'عرض تجريبي · غير متاح للشراء', featured: true },
      { id: 'tech-picks', storeId: 'nexora-tech', title: 'ترقية صغيرة ليومك', description: 'نموذج لعرض على مجموعة من الإكسسوارات التقنية.', percent: 20, image: '../assets/category-electronics.jpg', label: 'عرض تجريبي · غير متاح للشراء', featured: true },
      { id: 'sham-family', storeId: 'alsham-gourmet', title: 'للّمة العائلة طعم آخر', description: 'عرض توضيحي على الوجبات العائلية المختارة.', percent: 25, image: '../assets/category-food.jpg', label: 'عرض تجريبي · غير متاح للشراء', featured: true },
      { id: 'home-refresh', storeId: 'home-style', title: 'جدّد ركنك المفضل', description: 'نموذج لخصم على قطع الديكور والإكسسوارات المنزلية.', percent: 15, image: '../assets/store-home.jpg', label: 'عرض تجريبي · غير متاح للشراء', featured: false }
    ]
  };
})();
