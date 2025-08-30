<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // Tambah kolom snapshot nama produk jika belum ada
            if (!Schema::hasColumn('sale_items', 'product_name')) {
                $table->string('product_name')->nullable()->after('product_id');
            }
        });

        // Putus FK lama (restrict) jika ada, lalu jadikan kolom nullable dan pasang FK SET NULL
        try {
            DB::statement('ALTER TABLE sale_items DROP FOREIGN KEY sale_items_product_id_foreign');
        } catch (\Throwable $e) {
            // abaikan jika sudah tidak ada
        }

        // Jadikan kolom product_id nullable (MySQL)
        DB::statement('ALTER TABLE sale_items MODIFY product_id BIGINT UNSIGNED NULL');

        // Pasang ulang FK dengan ON DELETE SET NULL
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreign('product_id')
                ->references('id')->on('products')
                ->nullOnDelete();
        });

        // Backfill product_name dari tabel products untuk data lama yang belum terisi
        try {
            DB::statement('
                UPDATE sale_items si
                LEFT JOIN products p ON p.id = si.product_id
                SET si.product_name = COALESCE(si.product_name, p.name)
                WHERE si.product_name IS NULL
            ');
        } catch (\Throwable $e) {
            // abaikan
        }
    }

    public function down(): void
    {
        // Lepas FK SET NULL
        try {
            DB::statement('ALTER TABLE sale_items DROP FOREIGN KEY sale_items_product_id_foreign');
        } catch (\Throwable $e) {}
        // Kembalikan NOT NULL (hati-hati: akan gagal jika ada NULL)
        DB::statement('ALTER TABLE sale_items MODIFY product_id BIGINT UNSIGNED NOT NULL');

        Schema::table('sale_items', function (Blueprint $table) {
            // Pasang kembali FK default (RESTRICT)
            $table->foreign('product_id')
                ->references('id')->on('products')
                ->restrictOnDelete();
            // Hapus snapshot nama
            if (Schema::hasColumn('sale_items', 'product_name')) {
                $table->dropColumn('product_name');
            }
        });
    }
};
