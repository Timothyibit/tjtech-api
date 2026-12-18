<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'allow_quantity')) {
                    $table->boolean('allow_quantity')->nullable();
                }
                if (!Schema::hasColumn('products', 'stock_quantity')) {
                    $table->integer('stock_quantity')->nullable();
                }
                if (!Schema::hasColumn('products', 'sku')) {
                    $table->string('sku')->nullable();
                }
                if (!Schema::hasColumn('products', 'highlights')) {
                    $table->json('highlights')->nullable();
                }
            });
        }

        if (Schema::hasTable('orders')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
                DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status::text IN ('pending', 'paid', 'processing', 'shipped', 'cancelled', 'refunded', 'failed'))");
            }

            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'payment_gateway')) {
                    $table->string('payment_gateway')->nullable();
                }
                if (!Schema::hasColumn('orders', 'gateway_reference')) {
                    $table->string('gateway_reference')->nullable();
                }
                if (!Schema::hasColumn('orders', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable();
                }
                if (!Schema::hasColumn('orders', 'cancelled_reason')) {
                    $table->text('cancelled_reason')->nullable();
                }
                if (!Schema::hasColumn('orders', 'cancelled_by')) {
                    $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('orders', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable();
                }
                if (!Schema::hasColumn('orders', 'refund_amount')) {
                    $table->decimal('refund_amount', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('orders', 'refund_reason')) {
                    $table->text('refund_reason')->nullable();
                }
                if (!Schema::hasColumn('orders', 'refund_reference')) {
                    $table->string('refund_reference')->nullable();
                }
                if (!Schema::hasColumn('orders', 'refunded_by')) {
                    $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('orders', 'admin_note')) {
                    $table->text('admin_note')->nullable();
                }
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                if (!Schema::hasColumn('reviews', 'helpful_count')) {
                    $table->unsignedInteger('helpful_count')->default(0);
                }
                if (!Schema::hasColumn('reviews', 'not_helpful_count')) {
                    $table->unsignedInteger('not_helpful_count')->default(0);
                }
                if (!Schema::hasColumn('reviews', 'admin_reply')) {
                    $table->text('admin_reply')->nullable();
                }
                if (!Schema::hasColumn('reviews', 'admin_replied_at')) {
                    $table->timestamp('admin_replied_at')->nullable();
                }
                if (!Schema::hasColumn('reviews', 'is_verified_purchase')) {
                    $table->boolean('is_verified_purchase')->default(false);
                }
            });
        }

        if (!Schema::hasTable('review_votes')) {
            Schema::create('review_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('visitor_key', 128)->nullable();
                $table->string('vote', 20);
                $table->timestamps();

                $table->unique(['review_id', 'user_id']);
                $table->unique(['review_id', 'visitor_key']);
            });
        }

        if (!Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('review_votes');
    }
};
