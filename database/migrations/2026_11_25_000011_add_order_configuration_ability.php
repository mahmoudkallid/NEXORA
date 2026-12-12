<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Upgrade only this new default capability; retain existing grants and denies.
        $role = DB::table('roles')->where('name', 'mall_manager')->first();
        if ($role && ! DB::table('role_abilities')->where('role_id', $role->id)->where('ability', 'order.configure')->exists()) {
            DB::table('role_abilities')->insert(['role_id' => $role->id, 'ability' => 'order.configure', 'type' => 'allow']);
        }
    }

    public function down(): void
    {
        // Permission choices may have been customized after installation; keep them.
    }
};
