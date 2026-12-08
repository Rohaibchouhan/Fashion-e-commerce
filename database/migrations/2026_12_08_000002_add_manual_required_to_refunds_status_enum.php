<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE `refunds` MODIFY COLUMN `status` ENUM('pending', 'approved', 'processed', 'rejected', 'failed', 'manual_required') NOT NULL DEFAULT 'pending'"
            );
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // Map manual_required rows back to pending before narrowing the enum to avoid data truncation on rollback.
            DB::table('refunds')
                ->where('status', 'manual_required')
                ->update(['status' => 'pending']);

            DB::statement(
                "ALTER TABLE `refunds` MODIFY COLUMN `status` ENUM('pending', 'approved', 'processed', 'rejected', 'failed') NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
