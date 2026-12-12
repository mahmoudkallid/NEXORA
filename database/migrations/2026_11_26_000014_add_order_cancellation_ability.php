<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('roles')->where('name', 'mall_manager')->pluck('id') as $roleId) {
            if (! DB::table('role_abilities')->where('role_id', $roleId)->where('ability', 'order.cancel')->exists()) {
                DB::table('role_abilities')->insert(['role_id' => $roleId, 'ability' => 'order.cancel', 'type' => 'allow']);
            }
        }
    }

    public function down(): void
    {
        // Do not erase role decisions that may have been customized after this migration.
    }
};
