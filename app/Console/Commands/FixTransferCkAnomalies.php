<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\StokGudang;
use App\Models\TransaksiStok;

class FixTransferCkAnomalies extends Command
{
    protected $signature = 'stok:fix-transfer-ck {--execute : Jalankan koreksi data (default adalah dry-run)}';
    protected $description = 'Audit, backup, koreksi anomali transaksi_stok transfer_ck, hitung ulang stok_gudang, dan laporan rekonsiliasi.';

    public function handle()
    {
        $execute = (bool) $this->option('execute');
        $this->info($execute ? '=== MODE: EXECUTE ===' : '=== MODE: DRY-RUN (gunakan --execute untuk menerapkan perubahan) ===');

        $affectedKeys = [];

        // 1. Backup jika mode execute
        if ($execute) {
            DB::statement('CREATE TABLE IF NOT EXISTS transaksi_stok_backup_transfer_ck LIKE transaksi_stok');
            $alreadyBackedUp = DB::table('transaksi_stok_backup_transfer_ck')->count();
            if ($alreadyBackedUp === 0) {
                DB::statement("INSERT INTO transaksi_stok_backup_transfer_ck SELECT * FROM transaksi_stok WHERE source_type = 'transfer_ck'");
                $this->info('Backup transaksi_stok (transfer_ck) berhasil dibuat ke tabel transaksi_stok_backup_transfer_ck.');
            } else {
                $this->warn('Tabel transaksi_stok_backup_transfer_ck sudah berisi data (' . $alreadyBackedUp . ' baris), backup dilewati.');
            }
        }

        // 2. Identifikasi transfer_ck masuk tanpa sumber produksi Selesai / pengiriman Selesai, atau tujuan sebenarnya Central Kitchen / gudang lain
        $orphans = DB::table('transaksi_stok as ts')
            ->leftJoin('produksi as p', 'ts.source_id', '=', 'p.id')
            ->leftJoin('pesanan as pes', 'p.pesanan_id', '=', 'pes.id')
            ->leftJoin('customers as c', 'pes.customer_id', '=', 'c.id')
            ->leftJoin('pengiriman as peng', 'ts.source_id', '=', 'peng.id')
            ->where('ts.source_type', 'transfer_ck')
            ->where('ts.tipe', 'masuk')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('p.id')->whereNull('peng.id');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('p.id')->whereRaw("LOWER(COALESCE(p.status_produksi, '')) != 'selesai'");
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('c.id')->whereRaw("LOWER(c.nama) LIKE '%central kitchen%'");
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('pes.gudang_id')->whereColumn('pes.gudang_id', '!=', 'ts.gudang_tujuan_id');
                });
            })
            ->select('ts.id', 'ts.barang_id', 'ts.gudang_tujuan_id', 'ts.divisi_tujuan_id', 'ts.qty', 'ts.source_id')
            ->get();

        $this->info("Anomali tanpa sumber / belum approve ditemukan: {$orphans->count()} baris.");
        foreach ($orphans as $o) {
            $this->line("  - [HAPUS] ts.id={$o->id}, barang={$o->barang_id}, gudang={$o->gudang_tujuan_id}, divisi={$o->divisi_tujuan_id}, qty={$o->qty}, source_id={$o->source_id}");
            $affectedKeys["{$o->barang_id}-{$o->gudang_tujuan_id}-{$o->divisi_tujuan_id}"] = [$o->barang_id, $o->gudang_tujuan_id, $o->divisi_tujuan_id];
            if ($execute) {
                DB::table('transaksi_stok')->where('id', $o->id)->delete();
            }
        }

        // 3. Identifikasi duplikat transfer_ck masuk
        $dups = DB::table('transaksi_stok')
            ->where('source_type', 'transfer_ck')
            ->where('tipe', 'masuk')
            ->select('source_id', 'barang_id', 'gudang_tujuan_id', 'divisi_tujuan_id', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('source_id', 'barang_id', 'gudang_tujuan_id', 'divisi_tujuan_id')
            ->having('cnt', '>', 1)
            ->get();

        $this->info("Grup duplikat transfer_ck masuk ditemukan: {$dups->count()} grup.");
        foreach ($dups as $d) {
            $delIds = DB::table('transaksi_stok')
                ->where('source_type', 'transfer_ck')
                ->where('tipe', 'masuk')
                ->where('source_id', $d->source_id)
                ->where('barang_id', $d->barang_id)
                ->where('gudang_tujuan_id', $d->gudang_tujuan_id)
                ->where('divisi_tujuan_id', $d->divisi_tujuan_id)
                ->where('id', '!=', $d->keep_id)
                ->pluck('id');

            $this->line("  - [DEDUP] source_id={$d->source_id}, barang={$d->barang_id}, keep_id={$d->keep_id}, hapus_ids=" . $delIds->implode(','));
            $affectedKeys["{$d->barang_id}-{$d->gudang_tujuan_id}-{$d->divisi_tujuan_id}"] = [$d->barang_id, $d->gudang_tujuan_id, $d->divisi_tujuan_id];
            if ($execute && $delIds->isNotEmpty()) {
                DB::table('transaksi_stok')->whereIn('id', $delIds)->delete();
            }
        }

        // 4. Sinkronkan qty dengan qty_alokasi pada dokumen approved
        $mismatches = DB::table('transaksi_stok as ts')
            ->join('produksi as p', 'ts.source_id', '=', 'p.id')
            ->join('alokasi_produksi_pesanan as app', function ($j) {
                $j->on('app.produksi_id', '=', 'p.id')->on('app.produk_id', '=', 'ts.barang_id');
            })
            ->where('ts.source_type', 'transfer_ck')
            ->where('ts.tipe', 'masuk')
            ->whereRaw("LOWER(p.status_produksi) = 'selesai'")
            ->whereRaw('ABS(ts.qty - app.qty_alokasi) > 0.01')
            ->select('ts.id', 'ts.barang_id', 'ts.gudang_tujuan_id', 'ts.divisi_tujuan_id', 'ts.qty as old_qty', 'app.qty_alokasi as new_qty')
            ->get();

        $this->info("Qty tidak sesuai approval ditemukan: {$mismatches->count()} baris.");
        foreach ($mismatches as $m) {
            $this->line("  - [UPDATE QTY] ts.id={$m->id}, old={$m->old_qty}, new={$m->new_qty}");
            $affectedKeys["{$m->barang_id}-{$m->gudang_tujuan_id}-{$m->divisi_tujuan_id}"] = [$m->barang_id, $m->gudang_tujuan_id, $m->divisi_tujuan_id];
            if ($execute) {
                DB::table('transaksi_stok')->where('id', $m->id)->update(['qty' => $m->new_qty]);
            }
        }

        // 5. Reconcile stok_gudang untuk semua item terdampak
        if ($execute && !empty($affectedKeys)) {
            $this->info('Menghitung ulang stok_gudang untuk ' . count($affectedKeys) . ' kombinasi barang/gudang/divisi...');
            foreach ($affectedKeys as [$bId, $gId, $dId]) {
                if ($bId && $gId) {
                    StokGudang::reconcileStockSummary($bId, $gId, $dId);
                }
            }
        }

        // 6. Laporan rekonsiliasi per gudang_tujuan_id & divisi_tujuan_id
        $this->info('=== LAPORAN REKONSILIASI TRANSFER_CK MASUK ===');
        $rekon = DB::table('transaksi_stok as ts')
            ->leftJoin('master_gudang as mg', 'mg.id', '=', 'ts.gudang_tujuan_id')
            ->leftJoin('gudang_divisi as gd', 'gd.id', '=', 'ts.divisi_tujuan_id')
            ->where('ts.source_type', 'transfer_ck')
            ->where('ts.tipe', 'masuk')
            ->groupBy('ts.gudang_tujuan_id', 'mg.nama', 'ts.divisi_tujuan_id', 'gd.nama')
            ->select(
                'ts.gudang_tujuan_id',
                'mg.nama as gudang',
                'ts.divisi_tujuan_id',
                'gd.nama as divisi',
                DB::raw('COUNT(*) as total_rows'),
                DB::raw('SUM(ts.qty) as total_qty')
            )
            ->get();

        foreach ($rekon as $r) {
            $this->line("  Gudang {$r->gudang_tujuan_id} ({$r->gudang}) | Divisi {$r->divisi_tujuan_id} ({$r->divisi}): {$r->total_rows} baris, Total Qty = {$r->total_qty}");
        }

        return 0;
    }
}
