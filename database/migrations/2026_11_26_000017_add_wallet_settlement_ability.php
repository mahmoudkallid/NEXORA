<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('roles')->where('name', 'mall_manager')->pluck('id') as $id) {
            if (! DB::table('role_abilities')->where('role_id', $id)->where('ability', 'wallet.settle')->exists()) {
                DB::table('role_abilities')->insert(['role_id' => $id, 'ability' => 'wallet.settle', 'type' => 'allow']);
            }
        }
    }

    public function down(): void
    {
        // Keep subsequent customized permission decisions.
    }
};
