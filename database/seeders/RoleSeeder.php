<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Melbedran\RolePermession\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (config('nexora.role_abilities') as $name => $abilities) {
                $role = Role::firstOrCreate(['name' => $name]);
                if (! $role->wasRecentlyCreated) {
                    continue;
                }
                $role->updateWithAbilities([
                    'name' => $name,
                    'abilities' => array_fill_keys($abilities, 'allow'),
                ]);
            }
        });
    }
}
