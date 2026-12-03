<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('name', 120);
                $table->string('email', 190)->unique();
                $table->string('password_hash');
                $table->enum('role', ['admin', 'worker'])->default('worker');
                $table->boolean('active')->default(true);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('category', 80);
                $table->string('name', 180);
                $table->decimal('price', 12, 2)->default(0);
                $table->boolean('active')->default(true);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('worker_specialties')) {
            Schema::create('worker_specialties', function (Blueprint $table): void {
                $table->unsignedInteger('user_id');
                $table->string('category', 80);
                $table->boolean('is_primary')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->primary(['user_id', 'category']);
                $table->index('category', 'idx_worker_specialty_category');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('work_logs')) {
            Schema::create('work_logs', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('service_id')->nullable();
                $table->string('service_name', 180);
                $table->dateTime('happened_at');
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('notes', 500)->nullable();
                $table->softDeletes();
                $table->timestamps();
                $table->foreign('user_id')->references('id')->on('users');
                $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
                $table->index('happened_at', 'idx_work_happened_at');
                $table->index(['user_id', 'happened_at'], 'idx_work_user_date');
            });
        }

        if (! Schema::hasTable('appointments')) {
            Schema::create('appointments', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('service_id')->nullable();
                $table->string('service_name', 180);
                $table->string('client_name', 120);
                $table->string('client_phone', 30)->nullable();
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('extra_charge', 12, 2)->default(0);
                $table->enum('status', ['pending', 'scheduled', 'cancelled', 'rejected'])->default('scheduled');
                $table->timestamps();
                $table->foreign('user_id')->references('id')->on('users');
                $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
                $table->index(['starts_at', 'ends_at', 'status'], 'idx_appointment_time');
                $table->index(['user_id', 'starts_at', 'status'], 'idx_appointment_user_time');
            });
        } else {
            if (! Schema::hasColumn('appointments', 'client_phone')) {
                Schema::table('appointments', function (Blueprint $table): void {
                    $table->string('client_phone', 30)->nullable()->after('client_name');
                });
            }
            if (! Schema::hasColumn('appointments', 'extra_charge')) {
                Schema::table('appointments', function (Blueprint $table): void {
                    $table->decimal('extra_charge', 12, 2)->default(0)->after('amount');
                });
            }
            if (DB::getDriverName() === 'mysql') {
                DB::statement(
                    "ALTER TABLE appointments MODIFY status
                     ENUM('pending', 'scheduled', 'cancelled', 'rejected') NOT NULL DEFAULT 'scheduled'"
                );
            }
        }

        if (! Schema::hasTable('audit_events')) {
            Schema::create('audit_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('actor_id')->nullable();
                $table->string('event_type', 60);
                $table->string('entity_type', 40)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
                $table->index('created_at', 'idx_audit_created_at');
                $table->index(['actor_id', 'created_at'], 'idx_audit_actor');
            });
        }
    }

    public function down(): void
    {
        // This baseline migration may adopt tables containing existing spa data.
    }
};
