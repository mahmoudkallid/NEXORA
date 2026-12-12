<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Abilities catalog (code => label)
    |--------------------------------------------------------------------------
    */
    'abilities' => [
        'platform.view' => 'إدارة منصة NEXORA',
        'mall.dashboard' => 'لوحة مدير المول',
        'mall.view' => 'عرض المولات',
        'mall.create' => 'إضافة مول',
        'mall.update' => 'تعديل مول',
        'admin.manage' => 'إدارة الحسابات الإدارية',
        'staff.manage' => 'إدارة موظفي المول',
        'customer.manage' => 'إدارة الزبائن',
        'roles.view' => 'عرض الأدوار',
        'roles.update' => 'تعديل الصلاحيات وإسناد الأدوار',
        'store.view' => 'عرض المتاجر',
        'store.create' => 'إضافة متجر',
        'store.update' => 'تعديل متجر',
        'vendor.dashboard' => 'لوحة التاجر',
        'product.view' => 'عرض المنتجات',
        'product.create' => 'إضافة منتج',
        'product.update' => 'تعديل منتج',
        'product.delete' => 'حذف منتج',
        'suborder.view' => 'عرض طلبات المتجر',
        'suborder.prepare' => 'تجهيز طلب المتجر',
        'wallet.settle' => 'تسجيل صرف مستحقات التاجر',
        'wallet.view' => 'عرض المحفظة',
        'offer.review' => 'مراجعة عروض المول',
        'store.configure' => 'إعدادات المتجر الخاص',
        'platform.configure' => 'إعدادات المنصة',
        'platform.report' => 'تقارير المنصة',
        'offer.manage' => 'إدارة العروض',
        'fulfillment.view' => 'مركز التجميع والتوصيل',
        'suborder.scan' => 'مسح رموز الطرود',
        'order.view' => 'عرض الطلبات',
        'order.cancel' => 'إلغاء الطلب وفق السياسة',
        'order.configure' => 'تعديل رسوم طلبات المول',
        'order.assemble' => 'تجميع الطلب',
        'order.deliver' => 'تسليم الطلب',
        'contract.manage' => 'إدارة العقود',
        'report.view' => 'عرض التقارير',
        'customer.account' => 'حساب الزبون',
        'cart.manage' => 'إدارة السلة',
        'checkout.create' => 'إتمام الشراء',
        'customer.orders' => 'طلبات الزبون',
    ],

    /*
    |--------------------------------------------------------------------------
    | Super-admin column on the user model (null = disabled)
    |--------------------------------------------------------------------------
    */
    'super_admin_column' => 'super_admin',

    'models' => [
        'role' => Melbedran\RolePermession\Models\Role::class,
        'role_ability' => Melbedran\RolePermession\Models\RoleAbility::class,
    ],

    'tables' => [
        'roles' => 'roles',
        'role_abilities' => 'role_abilities',
        'role_user' => 'role_user',
    ],

    'morph' => 'authorizable',

    'register_gates' => true,

    /*
    |--------------------------------------------------------------------------
    | Load package migrations automatically
    |--------------------------------------------------------------------------
    */
    'load_migrations' => false,

    'blade' => [
        'enabled' => true,
        'can' => 'canAbility',
        'cannot' => 'cannotAbility',
        'canAny' => 'canAnyAbility',
        'canAll' => 'canAllAbility',
    ],

    /*
    |--------------------------------------------------------------------------
    | Built-in admin UI (Blade)
    |--------------------------------------------------------------------------
    */
    'ui' => [
        'enabled' => false,
        'prefix' => 'admin/dashboard',
        'middleware' => ['web', 'auth:admin'],
        'route_name_prefix' => 'role-permession.',
    ],

];
