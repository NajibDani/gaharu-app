<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_stok')) {
            return;
        }

        app(\App\Services\BsjTransferSyncService::class)->ensureUniqueTransferCkIndex();
    }

    public function down(): void
    {
        if (!Schema::hasTable('transaksi_stok')) {
            return;
        }

        $indexes = DB::select("SHOW INDEX FROM transaksi_stok WHERE Key_name = 'uq_transaksi_stok_transfer_ck'");
        if (!empty($indexes)) {
            DB::statement('ALTER TABLE transaksi_stok DROP INDEX uq_transaksi_stok_transfer_ck');
        }

        if (Schema::hasColumn('transaksi_stok', 'transfer_ck_dedup_key')) {
            DB::statement('ALTER TABLE transaksi_stok DROP COLUMN transfer_ck_dedup_key');
        }
    }
};
