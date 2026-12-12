<?php

use App\Models\Floor;
use App\Models\Mall;
use App\Models\Product;
use App\Models\Store;
use App\Models\Category;

return [
    'source' => 'ar',
    'target' => 'en',
    'node' => env('TRANSLATION_NODE', 'node'),
    'timeout' => 90,
    'groups' => [
        'malls' => ['model' => Mall::class, 'fields' => ['name' => 100, 'city' => 100, 'description' => 1500], 'portals' => ['owner' => 'mall.update']],
        'stores' => ['model' => Store::class, 'fields' => ['name' => 100, 'description' => 1500], 'portals' => ['admin' => 'store.update', 'vendor' => 'store.configure']],
        'products' => ['model' => Product::class, 'fields' => ['name' => 100, 'category' => 100, 'description' => 1500], 'portals' => ['vendor' => 'product.update']],
        'floors' => ['model' => Floor::class, 'fields' => ['name' => 100], 'portals' => ['admin' => 'store.update']],

'categories' => [
    'model' => Category::class,
    'fields' => ['name' => 100],
    'portals' => ['owner' => 'platform.configure'],
],

    ],
];
