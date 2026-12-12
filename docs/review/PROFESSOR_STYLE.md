# مرجع طريقة الأستاذ محمد بدران في بلقيس

المرجع التطبيقي لباك NEXORA هو نسخة الكورس التي أرسلها محمود. أسلوبها Laravel MVC مع Eloquent وواجهات Blade، وتقسيم الملفات حسب مساحة الاستخدام. نطبق هذه البنية على واجهة NEXORA المعتمدة مع استكمال متطلبات مشروع التخرج.

## النسخة المرجعية

جذر الكورس داخل مساحة العمل هو `reference/balqis-course/balqis-main/balqis-main`. الإصدارات التالية من `composer.lock` المحلي، وليست افتراضًا عن أحدث إصدار:

| المكوّن | الإصدار المقفل |
| --- | --- |
| Laravel | 12.62.0 |
| Breeze | 2.4.2 |
| Fortify | 1.39.0 |
| Sanctum | 4.3.3 |
| Multira | 1.0.0 |
| Role Permession | 1.2.0 |

يتطلب المشروع PHP `^8.2`. النسخة تحتوي SQLite وتجهيزات MySQL؛ تقرير NEXORA يطلب MySQL. وجود Sanctum ومساعدات Vue في الحزم لا يجعل واجهة الكورس تطبيق Vue أو SPA.

## تقسيم المشروع

```text
app/Http/Controllers/
  Dashboard/                 إدارة الموقع والفئات والمتاجر والمنتجات والموظفين
    Hr/                      المكافآت والخصومات والرواتب
  User/                      لوحة صاحب المتجر ومنتجاته وفريقه
  Front/                     صفحات المتجر العامة
  RolePermession/            إدارة الأدوار وإسنادها
  Auth/                     ملفات المصادقة المولدة والمعدلة
  Api/V1/                    مثال API مستقل للمنتجات
app/Models/                  العلاقات والحقول المسموحة وحسابات قابلة لإعادة الاستخدام
app/Http/Middleware/         شروط الدخول إلى مساحة معينة
app/Actions/Fortify/          إجراءات المصادقة
app/View/Components/          مكونات تحتاج تجهيز بيانات
routes/                      web وdashboard وuser وauth وrole-permession وapi وconsole
resources/views/
  layouts/dashboard/         قالب الإدارة وقالب المستخدم
  layouts/website/           القالب العام
  dashboard/pages/           CRUD الإدارة والموارد البشرية والأدوار
  user/pages/                متجر المستخدم ومنتجاته وفريقه
  front/                     صفحات الموقع والمصادقة العامة
  components/form/           input وselect
config/                      الإعدادات وقوائم التنقل وكتالوج الصلاحيات
database/                    migrations وseeders وfactories
lang/                        نصوص الواجهة وترجمات المحتوى
```

في العينة لا توجد طبقة عامة باسم Services أو Repositories، ولا مجلدات مخصصة لطلبات التجارة أو أحداثها. إجراءات Fortify تأتي مع نمط الحزمة. لا نستنتج أن كل ميزة جديدة تستلزم طبقات إضافية.

## المسارات والمصادقة

`routes/web.php:14` يضع الصفحات العامة داخل `Multira::routes(...)`، ثم يضم ملفات المسارات الأخرى بـ`require`. الإدارة تستخدم `/admin/dashboard` واسم `dashboard.` ووسيط `auth:admin` في `routes/dashboard.php:17`. مساحة المستخدم تستخدم `/user` واسم `user.` و`auth:web` في `routes/user.php:10`.

الأستاذ يكتب المسارات يدويًا أحيانًا، كما في الفئات والفريق، ويستخدم `Route::resource` في المنتجات والمتاجر والموارد البشرية. الحالتان موجودتان؛ لا نفرض أسلوبًا واحدًا باعتباره الوحيد الذي درّسه. الـAPI يستخدم `Route::apiResource` في `routes/api.php:11`.

الحارس `admin` مرتبط بجدول `admins` ونموذج `Admin`، والحارس `web` بجدول `users` ونموذج `User`. `UserHasStore` يوجّه المستخدم إلى إنشاء متجر إذا كان `store_id` فارغًا. هذا شرط امتلاك متجر، وتبقى مطابقة السجل المطلوب لمتجر المستخدم مسؤولية مستقلة.

## كتابة المتحكمات

أفعال CRUD هي `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`. يستعمل نماذج جاهزة عند الإنشاء، مثل `new HrDepartment`، حتى تشترك صفحة الإضافة والتعديل بالنموذج نفسه. تمرير البيانات إلى Blade يأتي بمصفوفة مسماة، وأحيانًا بـ`compact`.

العينة الأوضح للعمليات المحمية هي `Dashboard/CategoriesController.php:13` و`Dashboard/ProductsController.php:15`: تفويض العملية، إعداد الاستعلام والفلاتر، جلب العلاقات، ثم `return view(...)`. البحث عبر query string و`where(..., 'like', ...)`، والخيارات بـ`pluck('name', 'id')`، والصفحات بـ`latest()->paginate(10)`.

في الدروس المتقدمة يجمع قواعد الإدخال في دالة `protected validated(...)` ويعيد المصفوفة المتحقق منها. أمثلتها `HrDepartmentsController.php:25` و`HrLeaveRequestController.php:30` و`HrPayrollsController.php:31` و`RoleController.php:100`. نستعمل هذا النمط في CRUD الجديد. بعض الدروس المبكرة تستخدم `$request->all()` بعد التحقق؛ وجود النمط اللاحق يتيح الالتزام بطريقة الأستاذ مع حفظ الحقول المسموحة فقط.

يوجد Route Model Binding مثل `update(Request $request, Store $store)`، ويوجد أيضًا `findOrFail($id)` في الفئات. حفظ البيانات يأتي بـ`Model::create($data)` أو `update($data)` أو `fill(...); save()` أو تعيين الخصائص مباشرة. إعادة التوجيه عبر أسماء المسارات، ورسائل عربية محفوظة في الجلسة تحت `success` أو `error`.

مثال موجز مستمد من نمط الأقسام، مع تكييفه للعملية المطلوبة:

```php
protected function validated(Request $request)
{
    return $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'status' => 'required|in:active,inactive',
    ]);
}

public function store(Request $request)
{
    Gate::authorize('category.create');
    Category::create($this->validated($request));

    return redirect()->route('dashboard.categories.index')
        ->with('success', 'تمت الإضافة بنجاح.');
}
```

هذا مثال توضيحي مركّب من الأنماط الموجودة، وليس نسخًا حرفيًا لمتحكم واحد. تسمية الصلاحية والمسار والنموذج تتبع المجال الذي ننفذه.

## النماذج وقاعدة البيانات

حقول الحفظ في `$fillable`. الفئة والمتجر لهما `hasMany(Product::class)`، والمنتج له `belongsTo` للفئة والمتجر، والمستخدم يرتبط بمتجر. تستخدم النماذج أسماء الجداول الافتراضية غالبًا، ويحدد `$table` عند الحاجة. العلاقات تُحمّل مسبقًا بـ`with`، والأعداد بـ`withCount`.

`HrLeaveRequest::calculateDays()` مثال حساب مشترك داخل النموذج. `HrPayroll::totalsFor()` يجمع مكافآت وخصومات فترة ويعيد مصفوفة جاهزة للحفظ، مع دوال عرض مثل `period()` و`isPaid()`. نحافظ على هذه البساطة في الحسابات المشتركة المناسبة.

الترحيلات anonymous classes، وتتضمن `foreignId`, `constrained`, `nullable`, `cascadeOnDelete`, `nullOnDelete`, `enum`, `timestamps` وقيود `unique`. الحالات النصية واضحة مثل `active/inactive` و`pending/approved/rejected`. العلاقة المالية في NEXORA تحتاج دقة ثابتة ومراعاة التاريخ المحفوظ؛ لدينا سابقة `decimal` في جداول HR، ولا يلزم نقل `float` المستخدم في منتج المثال إلى المال الحقيقي.

الـSeeders منفصلة للكيانات وتستدعى من `DatabaseSeeder`. هي بيانات تعليمية؛ لا ننقل حساباتها أو قاعدة بياناتها إلى المشروع الجديد.

## صفحات Blade والمكونات

الصفحة تمتد قالبًا بـ`@extends`، وتملأ `@section('content')`. القالب يضع `@yield`, `@stack('styles')`, `@stack('scripts')`. لكل CRUD ملفات `index`, `create`, `edit`, `show`, `_form` بحسب الحاجة. تشترك صفحتا الإضافة والتعديل في `_form`؛ الاختلاف هو route و`@method('PUT')`.

النماذج تستعمل `@csrf`, `@error`, `$errors->any()`, `old(...)`, `@selected` و`@checked`. توجد مكونات `<x-form.input>`, `<x-form.select>`, `<x-flash-message>`, `<x-nav>` و`<x-user-nav>`. قوائم البيانات بـ`@forelse` وحالة فراغ و`links()` للصفحات. JavaScript البسيط يُضاف بـ`@push('scripts')`.

`config/nav.php` يحدد العنوان والأيقونة والمسار والصلاحية. `App/View/Components/Nav.php:18` يمرر القائمة والمستخدم الإداري إلى `AbilityManager::filterNav`. قائمة المستخدم في `config/user-nav.php` منفصلة.

هذه طريقة توزيع الكود؛ نركّبها على DOM وCSS وJavaScript الخاص بـNEXORA. قالب AdminLTE والألوان البنية في الكورس لا يحلان محل الواجهة المعتمدة.

## الأدوار والصلاحيات

الحزمة هي `melbedran/role-permession` بالتهجئة الموجودة فعلًا. `Admin` يستخدم `HasRoles`، والجداول `roles`, `role_abilities`, `role_user`، والإسناد polymorphic باسم `authorizable`. الكتالوج في `config/role-permession.php`، وأسماء القدرات من نمط `category.view` و`product.create` و`roles.update`.

الحماية الخادمية بـ`Gate::authorize(...)`، وإظهار الأزرار بـ`@canAbility(...)`. `super_admin` يمنح جميع القدرات. حفظ إسناد الأدوار بـ`roles()->sync(...)`، وحفظ الدور عبر `Role::createWithAbilities()` و`updateWithAbilities()`.

واجهة الحزمة تعرض `allow`, `deny`, `inherit`؛ `inherit` لا يُخزن. التنفيذ في `HasRoles::hasAbility()` يبحث عن وجود `allow` في أي دور، ولا يعطي `deny` أولوية على `allow` من دور آخر. يجب اعتماد هذا المعنى بوعي عند تصميم مصفوفة NEXORA.

## الترجمة والتحقق بخطوتين

Multira تضبط اللغة والروابط واتجاه الصفحة. نصوص الواجهة عبر `__('website.home')` وملفات `lang/ar/website.php` و`lang/en/website.php`. حقول قاعدة البيانات تستخدم `Translatable`, `getTranslatableAttributes()`, `getTranslation('name')` والمكوّن `<x-multira-translations ... />`. الفئات تترجم الاسم والوصف في تعريف النموذج، والمنتجات الاسم فقط في النسخة المرسلة.

العربية هي مصدر المحتوى في `config/multira.php`. اللغة الأخرى محفوظة في `lang/en.json` بمفتاح النص الأصلي. هذه ترجمة يدوية؛ إضافة AI تتطلب مسارًا جديدًا متفقًا عليه، ولا يحقق تثبيت الحزمة هذا الشرط وحده. [مستودع Multira للأستاذ](https://github.com/muhammed-bedran/Multira).

Fortify يوفر `TwoFactorAuthenticatable` في `Admin` و`User`، وحقول السر وأكواد الاسترداد وتاريخ التأكيد. صفحات `two-factor-auth` تعرض تفعيل وتعطيل وQR وأكواد الاسترداد، و`two-factor-challenge` يقبل TOTP أو recovery code. الإعداد الحالي `confirm=false` و`confirmPassword=true`، والتحقق بالبريد معلّق؛ تأكيد البريد ليس بديلًا عن 2FA.

`FortifyServiceProvider` يبدل الحارس والـprefix والـbroker وقالب العرض بحسب المسار. عند التنفيذ نختبر فعليًا تسجيل الدخول والتحدي والاسترداد والخروج لكل مساحة، وتعارض مسارات Breeze/Fortify وroute cache. راجع الملاحظات المحددة في `COURSE_FINDINGS.md` قبل نقل هذه الأجزاء.
