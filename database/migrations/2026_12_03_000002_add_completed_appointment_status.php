<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointments') || ! Schema::hasColumn('appointments', 'status')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE appointments MODIFY status
                 ENUM('pending', 'scheduled', 'cancelled', 'rejected', 'completed') NOT NULL DEFAULT 'scheduled'"
            );
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_status_check');
            DB::statement(
                "ALTER TABLE appointments ADD CONSTRAINT appointments_status_check
                 CHECK (status IN ('pending', 'scheduled', 'cancelled', 'rejected', 'completed'))"
            );
        } elseif ($driver === 'sqlite') {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->enum('status', ['pending', 'scheduled', 'cancelled', 'rejected', 'completed'])
                    ->default('scheduled')
                    ->change();
            });
        }
    }

    public function down(): void
    {
        // Keep completed appointment records valid if this migration is rolled back.
    }
};
