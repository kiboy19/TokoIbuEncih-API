<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // PRODUCTS: tambah cost_price & sell_price
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 12, 2)->default(0)->after('barcode');
            }
            if (!Schema::hasColumn('products', 'sell_price')) {
                $table->decimal('sell_price', 12, 2)->default(0)->after('cost_price');
            }
        });

        // Backfill sell_price dari price lama (jika kolom price masih ada)
        try {
            DB::statement('UPDATE products SET sell_price = COALESCE(sell_price, 0) + (CASE WHEN sell_price = 0 THEN COALESCE(price,0) ELSE 0 END)');
        } catch (\Throwable $e) {
            // abaikan jika kolom price tidak ada
        }

        // SALE_ITEMS: tambah snapshot cost_price (harga modal per item saat transaksi)
        Schema::table('sale_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_items', 'cost_price')) {
                $table->decimal('cost_price', 12, 2)->default(0)->after('price');
            }
        });

        // SALES: tambah kolom profit
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'profit')) {
                $table->decimal('profit', 12, 2)->default(0)->after('discount_value');
            }
        });
    }

    public function down(): void {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'cost_price')) {
                $table->dropColumn('cost_price');
            }
        });
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'profit')) {
                $table->dropColumn('profit');
            }
        });
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'sell_price')) {
                $table->dropColumn('sell_price');
            }
            if (Schema::hasColumn('products', 'cost_price')) {
                $table->dropColumn('cost_price');
            }
        });
    }
};
