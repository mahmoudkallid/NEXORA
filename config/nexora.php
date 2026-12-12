<?php

return [
    'portals' => [
        'owner' => ['guard' => 'admin', 'ability' => 'platform.view', 'two_factor_required' => true],
        'admin' => ['guard' => 'admin', 'ability' => 'mall.dashboard', 'two_factor_required' => false],
        'fulfillment' => ['guard' => 'admin', 'ability' => 'fulfillment.view', 'two_factor_required' => false],
        'vendor' => ['guard' => 'web', 'ability' => 'vendor.dashboard', 'two_factor_required' => false],
        'customer' => ['guard' => 'web', 'ability' => 'customer.account', 'two_factor_required' => false],
    ],

    'role_abilities' => [
        'owner' => ['platform.configure', 'platform.report', 'platform.view', 'mall.view', 'mall.create', 'mall.update', 'admin.manage', 'roles.view', 'roles.update', 'customer.manage'],
        'mall_manager' => ['mall.dashboard', 'mall.view', 'store.view', 'store.create', 'store.update', 'staff.manage', 'order.view', 'order.cancel', 'order.configure', 'contract.manage', 'report.view', 'wallet.settle', 'offer.review'],
        'vendor' => ['store.configure', 'vendor.dashboard', 'store.view', 'product.view', 'product.create', 'product.update', 'product.delete', 'suborder.view', 'suborder.prepare', 'wallet.view', 'offer.manage'],
        'officer' => ['fulfillment.view', 'suborder.scan', 'order.assemble', 'order.deliver'],
        'customer' => ['customer.account', 'cart.manage', 'checkout.create', 'customer.orders'],
    ],
];
