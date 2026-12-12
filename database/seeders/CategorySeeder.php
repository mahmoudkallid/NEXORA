<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'fashion' => 'الألبسة والموضة',
            'electronics' => 'الإلكترونيات',
            'beauty' => 'العطور والتجميل',
            'food' => 'المطاعم والمقاهي',
            'home' => 'المنزل والمفروشات',
            'kids' => 'الأطفال',
        ];

        $order = 1;

        foreach ($categories as $code => $name) {
            Category::withTrashed()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'sort_order' => $order,
                    'is_visible' => true,
                ]
            );

            $order++;
        }
    }
}
