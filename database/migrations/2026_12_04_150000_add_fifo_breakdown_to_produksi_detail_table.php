<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('produksi_detail') && !Schema::hasColumn('produksi_detail', 'fifo_breakdown')) {
            Schema::table('produksi_detail', function (Blueprint $table) {
                $table->json('fifo_breakdown')->nullable()->after('hpp_total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('produksi_detail') && Schema::hasColumn('produksi_detail', 'fifo_breakdown')) {
            Schema::table('produksi_detail', function (Blueprint $table) {
                $table->dropColumn('fifo_breakdown');
            });
        }
    }
};
