<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Mahmoud chose manager-only cancellation while this stage was being implemented.
        DB::table('role_abilities')->whereIn('role_id', DB::table('roles')->where('name', 'customer')->pluck('id'))
            ->where('ability', 'order.cancel')->delete();
    }

    public function down(): void
    {
        // Do not re-enable customer cancellation on rollback.
    }
};
