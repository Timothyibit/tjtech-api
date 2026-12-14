<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable();
                }
                if (!Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                    $table->text('two_factor_recovery_codes')->nullable();
                }
                if (!Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                    $table->timestamp('two_factor_confirmed_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'two_factor_failed_attempts')) {
                    $table->unsignedInteger('two_factor_failed_attempts')->default(0);
                }
                if (!Schema::hasColumn('users', 'two_factor_locked_until')) {
                    $table->timestamp('two_factor_locked_until')->nullable();
                }
                if (!Schema::hasColumn('users', 'pending_email')) {
                    $table->string('pending_email')->nullable();
                }
                if (!Schema::hasColumn('users', 'pending_email_token')) {
                    $table->string('pending_email_token')->nullable()->index();
                }
                if (!Schema::hasColumn('users', 'pending_email_expires_at')) {
                    $table->timestamp('pending_email_expires_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'notification_preferences')) {
                    $table->json('notification_preferences')->nullable();
                }
            });
        }

        if (!Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->json('value')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');

        if (Schema::hasTable('users')) {
            $cols = array_filter([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'two_factor_failed_attempts',
                'two_factor_locked_until',
                'pending_email',
                'pending_email_token',
                'pending_email_expires_at',
                'notification_preferences',
            ], fn (string $c) => Schema::hasColumn('users', $c));

            if (!empty($cols)) {
                Schema::table('users', function (Blueprint $table) use ($cols) {
                    $table->dropColumn(array_values($cols));
                });
            }
        }
    }
};
