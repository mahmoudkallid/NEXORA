# بنية المشروع ومرجع طريقة الأستاذ

المرجع هو [PROFESSOR_STYLE.md](../review/PROFESSOR_STYLE.md) ونسخة Balqis المحلية. الاعتماديات المقفلة لم تُستبدل: Laravel 12 وFortify وحزمتا Multira وRole Permession للأستاذ. الواجهة المعتمدة HTML/CSS/JavaScript صارت Blade مع جسور خادمية؛ لا ثيم جديد أو React/Vue أو طبقة عامة Services/Repositories.

| المجال | المتحكمات والمسارات | النماذج والعرض |
| --- | --- | --- |
| الدخول و2FA والاستعادة | `Auth/*`، `routes/auth.php` ومسارات صفحات الأطراف | `Admin` و`User` وFortify، قوالب البوابات الأصلية |
| المالك والمولات والمدراء | `Dashboard/Owner*` و`MallManagerController`، `routes/owner.php` | `Mall` و`Admin`، `dashboard/pages/owner` |
| المول والطوابق والمتاجر والمواقع | `Dashboard/FloorController`, `StoreController`, `StoreMapController`، `routes/dashboard.php` | `Floor`, `Store`، نماذج Blade مشتركة وحوار تعيين مستقل |
| المنتجات والمخزون والعروض | `User/ProductController` ومتحكمات العروض والإعدادات، `routes/user.php` | `Product`, `ProductColor`, `ProductVariant`, `Offer`, `OfferReview` |
| الكتالوج والترجمة والسلة والطلب | `Front/CatalogController`, `TranslationController`, `ShoppingController`, `CheckoutController` | علاقات Eloquent ولقطات الطلب، `front/catalog` و`front/customer` |
| التجميع والتحصيل | `Dashboard/FulfillmentController` ومساراته | `Order`, `SubOrder`, `OrderItem`, `FulfillmentReceipt`, `OrderCashReceipt`, `OrderEvent` |
| العقود والعمولة والتسويات | متحكمات العقود والمالية | `StoreContract`, `ContractRevision`, `CommissionRate`, `VendorEarning`, `VendorPayout` |
| الإشعارات | Laravel Events/listeners ومتحكمات الإشعارات | `OperationEvent`, `PortalNotice` مع عزل المستلم وقدراته |

## قواعد مشتركة

كل طلب يتحقق من الحارس، وحالة الحساب وإصداره، وصلاحية Gate، ونطاق المول والمتجر، و2FA عند لزومه. ليس إخفاء الزر بديلًا عن تفويض الخادم. المالك والموظف ملزمان بـ2FA، والمدير والتاجر والزبون اختياريون حتى التفعيل؛ الأدوار المختلطة لا تتجاوز إلزام أي بوابة متاحة لها.

التحقق من المدخلات داخل المتحكمات وفق أنماط الكورس، مع حقول معتمدة ومعاملات وأقفال وإصدارات عند الحاجة. المبالغ decimal في SQL وحسابات سنت صحيحة في القرارات المالية. تُثبت أسماء البنود والأسعار والنسب والرسوم في الطلب، ولا تستخرج من الكتالوج الحالي لتغيير التاريخ.

تُحفظ الصور في تخزين خاص، وتخدمها مسارات تتحقق من النشر أو الصلاحية. الحذف منطقي مع حفظ تاريخ الطلبات والمخزون المحجوز والديون. قواعد QA وتخزينها وجلساتها SQLite منفصلة؛ التطبيق المحلي MySQL فقط.

## الترجمة والخريطة

Multira تدير اللغة وواجهة `getTranslation()` المعروفة من الكورس. ترجمة المحتوى معزولة في `content_translations` بالسجل والحقل واللغة وبصمة المصدر؛ لا تكتب طلبات المستخدمين في JSON عالمي يتشارك نصوص متاجر متطابقة. القاموس الثابت في `lang/en.json` يترجم UI دون تغيير قيم المدخلات والأسماء الشخصية.

`GenerateTranslation` يشغل عملية Node قصيرة لاستدلال النموذج فقط، مع قفل وحد وقت ومخرجات نصية محددة. Laravel يقرر النصوص المخولة ويحفظ الترجمة بعد المراجعة؛ لا منطق تجارة أو مصادقة داخل Node.

خريطة الـ3D الأصلية ملف ثابت محفوظ كما أرسله المستخدم. `MallMapController` يقرأه ويضيف بيانات منشورة وسكربت DOM منفصلًا؛ لا يعيد كتابة CSS أو Three.js أو مواقع المجسمات أو كاميراتها أو خاماتها. `Store.map_slot` يحدد أي متجر يشغل نقطة أصلية معروفة، مع قيد فريد داخل المول وإصدار عند التعديل. دليل الطوابق والوحدات في SQL أوسع من مواقع المجسم الخمسة؛ لا نخترع هندسة جديدة أو نستنتج إحداثيات من المعرفات.

هذه تطبيقات جديدة لمتطلبات NEXORA باستخدام طريقة Laravel الخاصة بالكورس، وليست ادعاء بوجود نظام الطلبات والتجميع والدفتر المالي كاملًا في مشروع Balqis التعليمي.
