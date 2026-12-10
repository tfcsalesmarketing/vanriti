<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'expiry_info')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('expiry_info')->nullable();
            });
        }

        if (Schema::hasTable('product_variants')) {
            Schema::table('product_variants', function (Blueprint $table) {
                if (! Schema::hasColumn('product_variants', 'dimensions')) {
                    $table->string('dimensions')->nullable();
                }
                if (! Schema::hasColumn('product_variants', 'image')) {
                    $table->string('image')->nullable();
                }
                if (! Schema::hasColumn('product_variants', 'barcode')) {
                    $table->string('barcode')->nullable();
                }
                if (! Schema::hasColumn('product_variants', 'hsn_code')) {
                    $table->string('hsn_code')->nullable();
                }
            });
        }

        if (Schema::hasTable('return_requests') && ! Schema::hasColumn('return_requests', 'customer_note')) {
            Schema::table('return_requests', function (Blueprint $table) {
                $table->text('customer_note')->nullable();
            });
        }

        if (Schema::hasTable('banners') && ! Schema::hasColumn('banners', 'subtitle')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->string('subtitle')->nullable();
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'guest_name')) {
                    $table->string('guest_name')->nullable();
                }
                if (! Schema::hasColumn('orders', 'guest_email')) {
                    $table->string('guest_email')->nullable();
                }
                if (! Schema::hasColumn('orders', 'guest_mobile')) {
                    $table->string('guest_mobile', 20)->nullable();
                }
                if (! Schema::hasColumn('orders', 'guest_session_id')) {
                    $table->string('guest_session_id', 100)->nullable();
                }
                if (! Schema::hasColumn('orders', 'access_token')) {
                    $table->string('access_token', 64)->nullable();
                }
            });
        }

        Schema::dropIfExists('category_reference');
        Schema::dropIfExists('import_notes');
        Schema::dropIfExists('migrations_backup_20260928');
    }

    public function down(): void
    {
        // Additive schema synchronization; intentionally non-destructive on rollback.
    }
};
