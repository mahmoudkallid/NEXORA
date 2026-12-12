<?php

namespace Database\Seeders;

use App\Models\Mall;
use Illuminate\Database\Seeder;

class MallSeeder extends Seeder
{
    public function run(): void
    {
        Mall::withTrashed()->firstOrCreate(['slug' => 'alhamra'], [
            'name' => 'مول الحمرا',
            'city' => 'الدانا',
            'status' => 'active',
        ]);
    }
}
