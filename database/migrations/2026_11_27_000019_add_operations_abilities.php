<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['owner' => ['platform.configure', 'platform.report'], 'mall_manager' => ['offer.review'], 'vendor' => ['store.configure']] as $name => $abilities) {
            foreach (DB::table('roles')->where('name', $name)->pluck('id') as $id) {
                foreach ($abilities as $ability) {
                    if (! DB::table('role_abilities')->where('role_id', $id)->where('ability', $ability)->exists()) {
                        DB::table('role_abilities')->insert(['role_id' => $id, 'ability' => $ability, 'type' => 'allow']);
                    }
                }
            }
        }
    }

    public function down(): void {}
};
