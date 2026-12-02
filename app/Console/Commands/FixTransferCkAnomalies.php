<?php

namespace App\Console\Commands;

use App\Services\BsjTransferSyncService;
use Illuminate\Console\Command;

class FixTransferCkAnomalies extends Command
{
    protected $signature = 'stok:fix-transfer-ck
        {--execute : Jalankan backup dan koreksi data (default adalah dry-run)}
        {--install-index : Pasang partial unique index uq_transaksi_stok_transfer_ck setelah pembersihan}
        {--barang= : Filter barang_id tertentu}
        {--gudang= : Filter gudang_tujuan_id tertentu}
        {--divisi= : Filter divisi_tujuan_id tertentu}';

    protected $description = 'Audit (dry-run), backup, koreksi anomali transfer_ck (Central Kitchen & Cold Kitchen), hitung ulang saldo/HPP, pasang unique index, dan laporan rekonsiliasi.';

    public function handle(BsjTransferSyncService $syncService)
    {
        $execute = (bool) $this->option('execute');
        $installIndex = (bool) $this->option('install-index');

        $this->info($execute
            ? '=== MODE: EXECUTE (BACKUP + KOREKSI + REKONSILIASI) ==='
            : '=== MODE: DRY-RUN READ-ONLY (gunakan --execute untuk menerapkan perubahan) ===');

        $report = $syncService->auditAndSync([
            'execute'             => $execute,
            'barang_id'           => $this->option('barang') ? (int) $this->option('barang') : null,
            'gudang_id'           => $this->option('gudang') ? (int) $this->option('gudang') : null,
            'divisi_id'           => $this->option('divisi') ? (int) $this->option('divisi') : null,
            'create_backup'       => $execute,
            'ensure_unique_index' => $execute && $installIndex,
            'fix_pesanan_gudang'  => true,
        ]);

        if (!empty($report['backup_table'])) {
            $this->info("Backup tersimpan pada tabel: {$report['backup_table']}");
        }

        $sum = $report['summary'];
        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Pesanan salah gudang/divisi', $sum['pesanan_gudang_fixes']],
                ['Mutasi transfer_ck VALID', $sum['valid_rows']],
                ['Anomali / Duplikat (Hapus)', $sum['to_delete']],
                ['Qty/HPP Beda Approval (Koreksi)', $sum['to_update']],
                ['Mutasi Hilang Approved (Buat)', $sum['to_create']],
                ['Kombinasi Stok Direkonsiliasi', $report['reconciled_combos']],
            ]
        );

        if (!empty($report['rows_to_delete'])) {
            $this->warn('--- Contoh Baris Dihapus (maks 30) ---');
            foreach (array_slice($report['rows_to_delete'], 0, 30) as $d) {
                $this->line("  [{$d['status']}] tx#{$d['id']} {$d['kode_barang']} src#{$d['source_id']} G:{$d['gudang_tujuan_id']} D:{$d['divisi_tujuan_id']} qty={$d['qty']} | {$d['detail']}");
            }
        }

        if (!empty($report['rows_to_update'])) {
            $this->warn('--- Contoh Baris Dikoreksi Qty (maks 30) ---');
            foreach (array_slice($report['rows_to_update'], 0, 30) as $u) {
                $this->line("  [KOREKSI] tx#{$u['id']} {$u['kode_barang']} ({$u['kode_produksi']}) G:{$u['gudang_tujuan_id']} D:{$u['divisi_tujuan_id']} qty {$u['old_qty']} -> {$u['new_qty']}");
            }
        }

        if (!empty($report['rows_to_create'])) {
            $this->info('--- Contoh Mutasi Hilang Dibuat (maks 30) ---');
            foreach (array_slice($report['rows_to_create'], 0, 30) as $c) {
                $this->line("  [BUAT] {$c['kode_barang']} ({$c['kode_produksi']}) G:{$c['gudang_asal_id']}->G:{$c['gudang_tujuan_id']}/D:{$c['divisi_tujuan_id']} qty={$c['qty']}");
            }
        }

        if (!empty($report['unique_index'])) {
            $this->info('Status Unique Index: ' . json_encode($report['unique_index']));
        }

        $this->info('=== LAPORAN REKONSILIASI PER GUDANG & DIVISI ===');
        $rekonRows = array_map(function ($r) {
            return [
                "[{$r['gudang_id']}] {$r['gudang_nama']}",
                "[{$r['divisi_id']}] {$r['divisi_nama']}",
                $r['actual_rows'],
                $r['expected_rows'],
                $r['actual_qty'],
                $r['expected_qty'],
                $r['selisih_qty'],
                $r['selisih_bsj'],
            ];
        }, $report['reconciliation_after']);

        $this->table(
            ['Gudang', 'Divisi', 'Rows Aktual', 'Rows Approved', 'Qty Aktual', 'Qty Approved', 'Selisih Qty', 'Selisih BSJ'],
            $rekonRows
        );

        return 0;
    }
}
