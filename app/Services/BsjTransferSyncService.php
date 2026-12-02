<?php

namespace App\Services;

use App\Models\MasterGudang;
use App\Models\StokGudang;
use App\Models\StokGudangBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BsjTransferSyncService
{
    /**
     * Resolve warehouse IDs for Central Kitchen, Cold Kitchen, and Operational Outlets.
     */
    public function resolveWarehouseContext(): array
    {
        $gudangs = DB::table('master_gudang')->orderBy('id')->get();

        $gudangCkId = null;
        $gudangColdId = null;
        $outletMap = [];

        foreach ($gudangs as $g) {
            $nama = strtolower(trim($g->nama ?? ''));
            $kat = strtolower(trim($g->kategori ?? ''));

            if ($gudangCkId === null && str_contains($nama, 'central kitchen')) {
                $gudangCkId = (int) $g->id;
            }
            if ($gudangColdId === null && str_contains($nama, 'cold kitchen')) {
                $gudangColdId = (int) $g->id;
            }
            if (
                $kat === 'operasional'
                && !str_contains($nama, 'central kitchen')
                && !str_contains($nama, 'cold kitchen')
                && !str_contains($nama, 'utama')
            ) {
                $outletMap[(int) $g->id] = $g;
            }
        }

        if ($gudangCkId === null) {
            $fallbackCk = $gudangs->first(function ($g) {
                $nama = strtolower($g->nama ?? '');
                return strtolower($g->kategori ?? '') === 'produksi' && !str_contains($nama, 'cold kitchen');
            });
            $gudangCkId = $fallbackCk ? (int) $fallbackCk->id : 1;
        }

        return [
            'gudang_ck_id'   => $gudangCkId,
            'gudang_cold_id' => $gudangColdId,
            'outlets'        => $outletMap,
            'all_gudangs'    => $gudangs->keyBy('id'),
        ];
    }

    /**
     * Strict resolution of target warehouse and division for a Pesanan / Customer.
     * NEVER falls back to Outlet Gaharu for Central Kitchen, Cold Kitchen, or external customers.
     * NEVER returns NULL divisi_id for an operational outlet that has divisions.
     */
    public function resolveTargetForOrder(
        ?string $customerNama,
        $pesananGudangId = null,
        $pesananDivisiId = null,
        $produkId = null,
        ?array $context = null
    ): array {
        $ctx = $context ?? $this->resolveWarehouseContext();
        $gudangCkId = $ctx['gudang_ck_id'];
        $gudangColdId = $ctx['gudang_cold_id'];
        $outlets = $ctx['outlets'];

        $custNama = strtolower(trim($customerNama ?? ''));

        // 1. Explicit guard: Central Kitchen internal stock NEVER goes to an outlet
        if (
            str_contains($custNama, 'central kitchen')
            || str_contains($custNama, 'stok ck')
            || str_contains($custNama, 'internal ck')
            || $custNama === 'ck'
        ) {
            return [
                'is_outlet'              => false,
                'is_internal_production' => true,
                'gudang_id'              => $gudangCkId,
                'divisi_id'              => null,
                'reason'                 => 'central_kitchen_internal',
            ];
        }

        // 2. Explicit guard: Cold Kitchen internal stock NEVER goes to an outlet
        if (
            str_contains($custNama, 'cold kitchen')
            || str_contains($custNama, 'stok cold')
            || str_contains($custNama, 'internal cold')
        ) {
            return [
                'is_outlet'              => false,
                'is_internal_production' => true,
                'gudang_id'              => $gudangColdId,
                'divisi_id'              => null,
                'reason'                 => 'cold_kitchen_internal',
            ];
        }

        // 3. Match operational outlet strictly by customer name first
        $outletGudangId = null;

        if ($custNama !== '') {
            if (str_contains($custNama, 'luar') || str_contains($custNama, 'eksternal') || str_contains($custNama, 'external')) {
                return [
                    'is_outlet'              => false,
                    'is_internal_production' => false,
                    'gudang_id'              => null,
                    'divisi_id'              => null,
                    'reason'                 => 'external_customer',
                ];
            }

            if (str_contains($custNama, 'kejingga') || preg_match('/\bkj\b/', $custNama)) {
                foreach ($outlets as $id => $g) {
                    if (str_contains(strtolower($g->nama), 'kejingga')) {
                        $outletGudangId = $id;
                        break;
                    }
                }
            } elseif (str_contains($custNama, 'gaharu')) {
                foreach ($outlets as $id => $g) {
                    if (str_contains(strtolower($g->nama), 'gaharu')) {
                        $outletGudangId = $id;
                        break;
                    }
                }
            } else {
                // Match against any other configured operational outlet by distinctive keyword
                foreach ($outlets as $id => $g) {
                    $gClean = trim(str_ireplace(['gudang', 'outlet', 'cabang', 'resto', 'cafe'], '', strtolower($g->nama)));
                    if ($gClean !== '' && strlen($gClean) >= 3 && str_contains($custNama, $gClean)) {
                        $outletGudangId = $id;
                        break;
                    }
                }
            }
        } elseif ($pesananGudangId && isset($outlets[(int) $pesananGudangId])) {
            // Only fall back to pesanan.gudang_id if customer name is completely absent
            $outletGudangId = (int) $pesananGudangId;
        }

        if (!$outletGudangId || !isset($outlets[$outletGudangId])) {
            return [
                'is_outlet'              => false,
                'is_internal_production' => false,
                'gudang_id'              => null,
                'divisi_id'              => null,
                'reason'                 => 'non_outlet_customer',
            ];
        }

        // 4. Resolve divisi_id strictly for the matched outlet (no NULL fallback when outlet has divisions)
        $divisiId = null;
        $outletDivisions = DB::table('gudang_divisi')
            ->where('gudang_id', $outletGudangId)
            ->orderBy('id')
            ->get();

        if ($outletDivisions->isNotEmpty()) {
            if ($pesananDivisiId) {
                $matched = $outletDivisions->firstWhere('id', (int) $pesananDivisiId);
                if ($matched) {
                    $divisiId = (int) $matched->id;
                }
            }

            if (!$divisiId) {
                $kitchenDiv = $outletDivisions->first(function ($d) {
                    $n = strtolower($d->nama ?? '');
                    return str_contains($n, 'kitchen') || str_contains($n, 'dapur');
                });
                if ($kitchenDiv) {
                    $divisiId = (int) $kitchenDiv->id;
                }
            }

            if (!$divisiId && $produkId) {
                $resolved = MasterGudang::resolveDivisiIdForBarang($outletGudangId, $produkId);
                if ($resolved && $outletDivisions->firstWhere('id', (int) $resolved)) {
                    $divisiId = (int) $resolved;
                }
            }

            if (!$divisiId) {
                $divisiId = (int) $outletDivisions->first()->id;
            }
        }

        if ($divisiId === null) {
            return [
                'is_outlet'              => false,
                'is_internal_production' => false,
                'gudang_id'              => $outletGudangId,
                'divisi_id'              => null,
                'reason'                 => 'missing_outlet_divisi',
            ];
        }

        return [
            'is_outlet'              => true,
            'is_internal_production' => false,
            'gudang_id'              => $outletGudangId,
            'divisi_id'              => $divisiId,
            'reason'                 => 'outlet_matched',
        ];
    }

    /**
     * Resolve target from a Pesanan model or stdClass row.
     */
    public function resolveTargetForPesanan($pesanan, $produkId = null, ?array $context = null): array
    {
        if (!$pesanan) {
            return [
                'is_outlet'              => false,
                'is_internal_production' => false,
                'gudang_id'              => null,
                'divisi_id'              => null,
                'reason'                 => 'null_pesanan',
            ];
        }

        $custNama = $pesanan->customer_nama ?? null;
        if ($custNama === null && isset($pesanan->customer) && $pesanan->customer) {
            $custNama = $pesanan->customer->nama ?? null;
        }
        if ($custNama === null && !empty($pesanan->customer_id)) {
            $custNama = DB::table('customers')->where('id', $pesanan->customer_id)->value('nama');
        }

        return $this->resolveTargetForOrder(
            $custNama,
            $pesanan->gudang_id ?? null,
            $pesanan->divisi_id ?? null,
            $produkId,
            $context
        );
    }

    /**
     * Build the exact 1:1 expected transfer_ck map from APPROVED WO/Production allocations
     * across BOTH Central Kitchen and Cold Kitchen.
     *
     * Key format: "{produksi_id}:{barang_id}:{gudang_tujuan_id}:{divisi_tujuan_id}"
     */
    public function computeExpectedTransfers(
        ?int $barangId = null,
        ?int $gudangId = null,
        ?int $divisiId = null,
        ?int $produksiId = null,
        ?array $context = null
    ): array {
        $ctx = $context ?? $this->resolveWarehouseContext();
        $gudangCkId = $ctx['gudang_ck_id'];
        $gudangColdId = $ctx['gudang_cold_id'];

        $query = DB::table('alokasi_produksi_pesanan as app')
            ->join('produksi as p', 'p.id', '=', 'app.produksi_id')
            ->join('pesanan as pes', 'pes.id', '=', 'app.pesanan_id')
            ->join('pesanan_detail as pd', function ($j) {
                $j->on('pd.pesanan_id', '=', 'app.pesanan_id')
                  ->on('pd.produk_id', '=', 'app.produk_id');
            })
            ->leftJoin('customers as c', 'c.id', '=', 'pes.customer_id')
            ->join('master_barang as mb', 'mb.id', '=', 'app.produk_id')
            ->whereRaw("LOWER(COALESCE(p.status_produksi, '')) = 'selesai'")
            ->where('app.qty_alokasi', '>', 0)
            ->where('pd.qty', '>', 0)
            ->whereExists(function ($sq) {
                $sq->select(DB::raw(1))
                   ->from('work_order_detail as wod')
                   ->join('work_order as wo', 'wo.id', '=', 'wod.work_order_id')
                   ->whereColumn('wod.pesanan_id', 'app.pesanan_id')
                   ->whereColumn('wod.produk_id', 'app.produk_id')
                   ->whereRaw("LOWER(COALESCE(wo.status_wo, '')) = 'selesai'");
            });

        if ($barangId) {
            $query->where('app.produk_id', $barangId);
        }
        if ($produksiId) {
            $query->where('app.produksi_id', $produksiId);
        }

        $rows = $query->select(
            'app.id as alokasi_id',
            'app.produksi_id',
            'app.pesanan_id',
            'app.produk_id',
            'app.qty_alokasi',
            'app.hpp_per_unit',
            'app.total_hpp_alokasi',
            'pd.qty as pesanan_detail_qty',
            'p.kode_produksi',
            'p.tanggal_selesai',
            'p.tanggal_mulai',
            'p.created_at as produksi_created_at',
            'p.gudang_hasil_id',
            'pes.kode_pesanan',
            'pes.tipe_pesanan',
            'pes.gudang_id as pesanan_gudang_id',
            'pes.divisi_id as pesanan_divisi_id',
            'pes.customer_id',
            'c.nama as customer_nama',
            'mb.kode_barang',
            'mb.nama as barang_nama',
            'mb.is_bahan_setengah_jadi'
        )->orderBy('app.produksi_id')->orderBy('app.id')->get();

        // Deteksi & cegah batch produksi ganda (double/triple click Input & Approve untuk pesanan_id + produk_id yang sama)
        $woCapMap = [];
        $pesananIds = $rows->pluck('pesanan_id')->unique()->values()->toArray();
        if (!empty($pesananIds)) {
            $woCaps = DB::table('work_order_detail as wod')
                ->join('work_order as wo', 'wo.id', '=', 'wod.work_order_id')
                ->whereIn('wod.pesanan_id', $pesananIds)
                ->whereRaw("LOWER(COALESCE(wo.status_wo, '')) = 'selesai'")
                ->select('wod.pesanan_id', 'wod.produk_id', DB::raw('SUM(wod.qty_rencana) as wo_qty'))
                ->groupBy('wod.pesanan_id', 'wod.produk_id')
                ->get();
            foreach ($woCaps as $wc) {
                $woCapMap["{$wc->pesanan_id}:{$wc->produk_id}"] = (float) $wc->wo_qty;
            }
        }

        // Deduplikasi alokasi per (pesanan_id, produk_id):
        // Jika beberapa produksi_id berbeda memiliki qty_alokasi identik atau totalnya melebihi qty WO/pesanan,
        // hanya ambil alokasi sah pertama (batch terawal) hingga batas qty WO/pesanan.
        $filteredRows = [];
        $groupedByOrderItem = $rows->groupBy(fn($r) => "{$r->pesanan_id}:{$r->produk_id}");
        foreach ($groupedByOrderItem as $oiKey => $group) {
            if ($group->count() === 1) {
                $filteredRows[] = $group->first();
                continue;
            }

            $woCap = $woCapMap[$oiKey] ?? 0.0;
            $pdCap = (float) $group->first()->pesanan_detail_qty;
            $maxAllowed = $woCap > 0 ? $woCap : $pdCap;

            // Cek jika ini kasus double/triple-click: semua baris punya qty_alokasi identik dan total > maxAllowed
            $uniqueQtys = $group->map(fn($r) => round((float) $r->qty_alokasi, 2))->unique();
            $totalAlloc = (float) $group->sum('qty_alokasi');

            if ($uniqueQtys->count() === 1 && $maxAllowed > 0 && $totalAlloc > ($maxAllowed + 0.01)) {
                // Ambil hanya 1 batch (pertama) karena sisanya adalah duplikat klik ganda
                $filteredRows[] = $group->first();
                continue;
            }

            // Untuk kasus parsial bertahap yang sah, batasi agar akumulasi tidak melebihi qty approval WO
            $acc = 0.0;
            foreach ($group as $item) {
                $q = (float) $item->qty_alokasi;
                if ($maxAllowed > 0 && ($acc + 0.01) >= $maxAllowed) {
                    break;
                }
                if ($maxAllowed > 0 && ($acc + $q) > ($maxAllowed + 0.01)) {
                    // Jika item melebihi sisa kuota, abaikan bila sama dengan item sebelumnya (duplikat)
                    continue;
                }
                $filteredRows[] = $item;
                $acc += $q;
            }
        }

        $expected = [];

        foreach ($filteredRows as $row) {
            $target = $this->resolveTargetForOrder(
                $row->customer_nama,
                $row->pesanan_gudang_id,
                $row->pesanan_divisi_id,
                $row->produk_id,
                $ctx
            );

            // Strictly skip Central Kitchen internal, Cold Kitchen internal, external B2B, or missing divisi
            if (!$target['is_outlet'] || !$target['gudang_id'] || !$target['divisi_id']) {
                continue;
            }

            $targetGudangId = (int) $target['gudang_id'];
            $targetDivisiId = (int) $target['divisi_id'];

            if ($gudangId && $targetGudangId !== (int) $gudangId) {
                continue;
            }
            if ($divisiId && $targetDivisiId !== (int) $divisiId) {
                continue;
            }

            $sourceGudangId = (int) ($row->gudang_hasil_id ?: ($row->tipe_pesanan === 'central_kitchen' ? $gudangCkId : ($gudangColdId ?: $gudangCkId)));
            // Prevent self-transfer if source == target
            if ($sourceGudangId === $targetGudangId) {
                continue;
            }

            $qty = (float) $row->qty_alokasi;
            $hppTotal = (float) $row->total_hpp_alokasi;
            if ($hppTotal <= 0 && (float) $row->hpp_per_unit > 0) {
                $hppTotal = round($qty * (float) $row->hpp_per_unit, 2);
            }

            // Real approval/completion timestamp (NEVER backdated to old pesanan.tanggal)
            $txDate = $row->tanggal_selesai ?: ($row->tanggal_mulai ?: ($row->produksi_created_at ?: now()->format('Y-m-d H:i:s')));

            $key = "{$row->produksi_id}:{$row->produk_id}:{$targetGudangId}:{$targetDivisiId}";

            if (!isset($expected[$key])) {
                $expected[$key] = [
                    'key'                    => $key,
                    'produksi_id'            => (int) $row->produksi_id,
                    'kode_produksi'          => $row->kode_produksi,
                    'barang_id'              => (int) $row->produk_id,
                    'kode_barang'            => $row->kode_barang,
                    'barang_nama'            => $row->barang_nama,
                    'is_bahan_setengah_jadi' => (int) $row->is_bahan_setengah_jadi,
                    'gudang_asal_id'         => $sourceGudangId,
                    'gudang_tujuan_id'       => $targetGudangId,
                    'divisi_tujuan_id'       => $targetDivisiId,
                    'qty'                    => 0.0,
                    'total_harga'            => 0.0,
                    'tanggal'                => $txDate,
                    'pesanan_ids'            => [],
                    'kode_pesanans'          => [],
                    'customer_nama'          => $row->customer_nama,
                    'tipe_pesanan'           => $row->tipe_pesanan,
                ];
            }

            $expected[$key]['qty'] = round($expected[$key]['qty'] + $qty, 4);
            $expected[$key]['total_harga'] = round($expected[$key]['total_harga'] + $hppTotal, 2);
            $expected[$key]['pesanan_ids'][] = (int) $row->pesanan_id;
            $expected[$key]['kode_pesanans'][] = $row->kode_pesanan;
        }

        return $expected;
    }

    /**
     * Synchronize transfer_ck (both masuk & keluar) and outlet batches for a single Produksi ID.
     * Used immediately on Approve, Edit WO Qty, Destroy WO, and Destroy Produksi (both CK and Cold Kitchen).
     */
    public function syncSingleProduksi(int $produksiId): array
    {
        return $this->auditAndSync([
            'execute'             => true,
            'produksi_id'         => $produksiId,
            'create_backup'       => false,
            'ensure_unique_index' => false,
            'fix_pesanan_gudang'  => false,
        ]);
    }

    /**
     * Install MySQL partial UNIQUE INDEX for transfer_ck idempotency using a stored generated column.
     * Safe for all other source_type rows because their dedup key evaluates to NULL.
     */
    public function ensureUniqueTransferCkIndex(): array
    {
        try {
            $hasColumn = Schema::hasColumn('transaksi_stok', 'transfer_ck_dedup_key');
            $indexes = DB::select("SHOW INDEX FROM transaksi_stok WHERE Key_name = 'uq_transaksi_stok_transfer_ck'");
            $hasIndex = !empty($indexes);

            if ($hasColumn && $hasIndex) {
                return ['installed' => true, 'status' => 'already_exists'];
            }

            // Ensure no duplicates exist before creating the unique index
            $this->deduplicateTransferCkRows();

            if (!$hasColumn) {
                DB::statement("
                    ALTER TABLE transaksi_stok
                    ADD COLUMN transfer_ck_dedup_key VARCHAR(120)
                    GENERATED ALWAYS AS (
                        CASE
                            WHEN source_type = 'transfer_ck' THEN CONCAT(
                                source_type, ':', COALESCE(source_id, 0), ':', tipe, ':',
                                barang_id, ':', COALESCE(gudang_tujuan_id, 0), ':', COALESCE(divisi_tujuan_id, 0)
                            )
                            ELSE NULL
                        END
                    ) STORED
                ");
            }

            if (!$hasIndex) {
                DB::statement("ALTER TABLE transaksi_stok ADD UNIQUE INDEX uq_transaksi_stok_transfer_ck (transfer_ck_dedup_key)");
            }

            return ['installed' => true, 'status' => 'created'];
        } catch (\Throwable $e) {
            Log::warning('ensureUniqueTransferCkIndex warning: ' . $e->getMessage());
            return ['installed' => false, 'status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function deduplicateTransferCkRows(): int
    {
        $deleted = 0;
        $groups = DB::table('transaksi_stok')
            ->where('source_type', 'transfer_ck')
            ->select(
                'source_id',
                'tipe',
                'barang_id',
                DB::raw('COALESCE(gudang_tujuan_id, 0) as g_id'),
                DB::raw('COALESCE(divisi_tujuan_id, 0) as d_id'),
                DB::raw('MIN(id) as keep_id'),
                DB::raw('COUNT(*) as cnt')
            )
            ->groupBy('source_id', 'tipe', 'barang_id', DB::raw('COALESCE(gudang_tujuan_id, 0)'), DB::raw('COALESCE(divisi_tujuan_id, 0)'))
            ->having('cnt', '>', 1)
            ->get();

        foreach ($groups as $g) {
            $q = DB::table('transaksi_stok')
                ->where('source_type', 'transfer_ck')
                ->where('source_id', $g->source_id)
                ->where('tipe', $g->tipe)
                ->where('barang_id', $g->barang_id)
                ->where('id', '!=', $g->keep_id);

            if ((int) $g->g_id === 0) {
                $q->whereNull('gudang_tujuan_id');
            } else {
                $q->where('gudang_tujuan_id', $g->g_id);
            }

            if ((int) $g->d_id === 0) {
                $q->whereNull('divisi_tujuan_id');
            } else {
                $q->where('divisi_tujuan_id', $g->d_id);
            }

            $deleted += $q->delete();
        }

        return $deleted;
    }

    /**
     * Full Audit (Dry-Run) or Execution of transfer_ck 1:1 Synchronization across CK & Cold Kitchen.
     *
     * Options:
     * - execute (bool): false = read-only dry-run, true = apply fixes
     * - barang_id (int|null)
     * - gudang_id (int|null)
     * - divisi_id (int|null)
     * - produksi_id (int|null)
     * - create_backup (bool): create backup table before mutating
     * - ensure_unique_index (bool): install DB unique index after cleaning
     * - fix_pesanan_gudang (bool): repair misassigned pesanan.gudang_id/divisi_id
     */
    public function auditAndSync(array $options = []): array
    {
        $execute = !empty($options['execute']);
        $barangId = !empty($options['barang_id']) ? (int) $options['barang_id'] : null;
        $gudangId = !empty($options['gudang_id']) ? (int) $options['gudang_id'] : null;
        $divisiId = !empty($options['divisi_id']) ? (int) $options['divisi_id'] : null;
        $produksiId = !empty($options['produksi_id']) ? (int) $options['produksi_id'] : null;
        $createBackup = array_key_exists('create_backup', $options) ? (bool) $options['create_backup'] : true;
        $ensureUniqueIndex = !empty($options['ensure_unique_index']);
        $fixPesananGudang = array_key_exists('fix_pesanan_gudang', $options) ? (bool) $options['fix_pesanan_gudang'] : true;

        $ctx = $this->resolveWarehouseContext();
        $reconciliationBefore = $this->buildReconciliationReport($barangId, $gudangId, $divisiId, $ctx);

        // 1. Audit misassigned pesanan.gudang_id / pesanan.divisi_id
        $pesananFixes = [];
        if ($fixPesananGudang && !$produksiId && !$barangId) {
            $pesanans = DB::table('pesanan as pes')
                ->leftJoin('customers as c', 'c.id', '=', 'pes.customer_id')
                ->select('pes.id', 'pes.kode_pesanan', 'pes.tipe_pesanan', 'pes.gudang_id', 'pes.divisi_id', 'c.nama as customer_nama')
                ->get();

            foreach ($pesanans as $pes) {
                $target = $this->resolveTargetForOrder($pes->customer_nama, $pes->gudang_id, $pes->divisi_id, null, $ctx);
                $expectedGudang = $target['gudang_id'];
                $expectedDivisi = $target['divisi_id'];

                $curGudang = $pes->gudang_id ? (int) $pes->gudang_id : null;
                $curDivisi = $pes->divisi_id ? (int) $pes->divisi_id : null;

                if ($curGudang !== $expectedGudang || ($target['is_internal_production'] && $curDivisi !== null) || ($target['is_outlet'] && $curDivisi !== $expectedDivisi)) {
                    $pesananFixes[] = [
                        'pesanan_id'    => (int) $pes->id,
                        'kode_pesanan'  => $pes->kode_pesanan,
                        'customer_nama' => $pes->customer_nama,
                        'old_gudang_id' => $curGudang,
                        'new_gudang_id' => $expectedGudang,
                        'old_divisi_id' => $curDivisi,
                        'new_divisi_id' => $expectedDivisi,
                        'reason'        => $target['reason'],
                    ];
                }
            }
        }

        // 2. Compute expected 1:1 approved transfers
        $expectedMap = $this->computeExpectedTransfers($barangId, $gudangId, $divisiId, $produksiId, $ctx);

        // 3. Fetch existing transfer_ck rows (masuk & keluar) in scope
        $txMasukQuery = DB::table('transaksi_stok as ts')
            ->join('master_barang as mb', 'mb.id', '=', 'ts.barang_id')
            ->leftJoin('produksi as p', 'p.id', '=', 'ts.source_id')
            ->leftJoin('pengiriman as peng', 'peng.id', '=', 'ts.source_id')
            ->where('ts.source_type', 'transfer_ck')
            ->where('ts.tipe', 'masuk');

        if ($barangId) {
            $txMasukQuery->where('ts.barang_id', $barangId);
        }
        if ($gudangId) {
            $txMasukQuery->where('ts.gudang_tujuan_id', $gudangId);
        }
        if ($divisiId) {
            $txMasukQuery->where('ts.divisi_tujuan_id', $divisiId);
        }
        if ($produksiId) {
            $txMasukQuery->where('ts.source_id', $produksiId);
        }

        $actualMasukRows = $txMasukQuery->select(
            'ts.*',
            'mb.kode_barang',
            'mb.nama as barang_nama',
            'mb.is_bahan_setengah_jadi',
            'p.id as prod_exists_id',
            'p.kode_produksi',
            'p.status_produksi',
            'peng.id as peng_exists_id',
            'peng.no_pengiriman'
        )->orderBy('ts.id')->get();

        // Pre-fetch ALL expected keys for productions referenced by actual rows (to distinguish ANOMALI-GUDANG-LAIN vs ANOMALI-BELUM-APPROVE)
        $allProdIds = $actualMasukRows->pluck('source_id')->filter()->unique()->values()->toArray();
        $prodExpectedByProdBarang = [];
        if (!empty($allProdIds)) {
            $allExpectedForProds = DB::table('alokasi_produksi_pesanan as app')
                ->join('produksi as p', 'p.id', '=', 'app.produksi_id')
                ->join('pesanan as pes', 'pes.id', '=', 'app.pesanan_id')
                ->leftJoin('customers as c', 'c.id', '=', 'pes.customer_id')
                ->whereIn('app.produksi_id', $allProdIds)
                ->select('app.produksi_id', 'app.produk_id', 'app.qty_alokasi', 'p.status_produksi', 'pes.gudang_id', 'pes.divisi_id', 'c.nama as customer_nama')
                ->get();

            foreach ($allExpectedForProds as $ae) {
                $t = $this->resolveTargetForOrder($ae->customer_nama, $ae->gudang_id, $ae->divisi_id, $ae->produk_id, $ctx);
                $prodExpectedByProdBarang["{$ae->produksi_id}:{$ae->produk_id}"][] = [
                    'status_produksi' => $ae->status_produksi,
                    'target'          => $t,
                    'qty_alokasi'     => (float) $ae->qty_alokasi,
                    'customer_nama'   => $ae->customer_nama,
                ];
            }
        }

        $seenValidKeys = [];
        $rowsToDelete = [];
        $rowsToUpdate = [];
        $rowsValid = [];
        $rowsToCreate = [];

        foreach ($actualMasukRows as $row) {
            $gTuj = $row->gudang_tujuan_id ? (int) $row->gudang_tujuan_id : 0;
            $dTuj = $row->divisi_tujuan_id ? (int) $row->divisi_tujuan_id : 0;
            $key = "{$row->source_id}:{$row->barang_id}:{$gTuj}:{$dTuj}";

            if (isset($expectedMap[$key])) {
                if (isset($seenValidKeys[$key])) {
                    $rowsToDelete[] = [
                        'id'               => (int) $row->id,
                        'status'           => 'ANOMALI-DUPLIKAT',
                        'source_id'        => (int) $row->source_id,
                        'kode_produksi'    => $row->kode_produksi,
                        'barang_id'        => (int) $row->barang_id,
                        'kode_barang'      => $row->kode_barang,
                        'barang_nama'      => $row->barang_nama,
                        'gudang_tujuan_id' => $row->gudang_tujuan_id,
                        'divisi_tujuan_id' => $row->divisi_tujuan_id,
                        'qty'              => (float) $row->qty,
                        'tanggal'          => $row->tanggal,
                        'detail'           => 'Duplikat dari transaksi ID #' . $seenValidKeys[$key],
                    ];
                    continue;
                }

                $seenValidKeys[$key] = (int) $row->id;
                $exp = $expectedMap[$key];
                $qtyDiff = abs((float) $row->qty - (float) $exp['qty']);
                $hppDiff = abs((float) $row->total_harga - (float) $exp['total_harga']);
                $asalDiff = (int) $row->gudang_asal_id !== (int) $exp['gudang_asal_id'];
                $dateDiff = substr((string) $row->tanggal, 0, 10) !== substr((string) $exp['tanggal'], 0, 10);

                if ($qtyDiff > 0.01 || ($exp['total_harga'] > 0 && $hppDiff > 1.0) || $asalDiff || $dateDiff) {
                    $rowsToUpdate[] = [
                        'id'               => (int) $row->id,
                        'status'           => $qtyDiff > 0.01 ? 'ANOMALI-QTY-BUKAN-APPROVAL' : ($dateDiff ? 'ANOMALI-BACKDATE' : 'ANOMALI-HPP-ASAL'),
                        'source_id'        => (int) $row->source_id,
                        'kode_produksi'    => $exp['kode_produksi'],
                        'barang_id'        => (int) $row->barang_id,
                        'kode_barang'      => $row->kode_barang,
                        'barang_nama'      => $row->barang_nama,
                        'gudang_asal_id'   => (int) $exp['gudang_asal_id'],
                        'gudang_tujuan_id' => $gTuj,
                        'divisi_tujuan_id' => $dTuj,
                        'old_qty'          => (float) $row->qty,
                        'new_qty'          => (float) $exp['qty'],
                        'old_total_harga'  => (float) $row->total_harga,
                        'new_total_harga'  => (float) $exp['total_harga'],
                        'tanggal'          => $row->tanggal,
                        'new_tanggal'      => $exp['tanggal'],
                    ];
                } else {
                    $rowsValid[] = [
                        'id'               => (int) $row->id,
                        'status'           => 'VALID',
                        'source_id'        => (int) $row->source_id,
                        'kode_produksi'    => $exp['kode_produksi'],
                        'barang_id'        => (int) $row->barang_id,
                        'kode_barang'      => $row->kode_barang,
                        'gudang_tujuan_id' => $gTuj,
                        'divisi_tujuan_id' => $dTuj,
                        'qty'              => (float) $row->qty,
                        'tanggal'          => $row->tanggal,
                    ];
                }
            } else {
                // Classify why this row is NOT in expectedMap
                $status = 'ANOMALI-TANPA-SUMBER';
                $detail = 'Tidak ditemukan dokumen produksi approved untuk barang & gudang/divisi ini';

                if ($row->prod_exists_id) {
                    if (strtolower($row->status_produksi ?? '') !== 'selesai') {
                        $status = 'ANOMALI-BELUM-APPROVE';
                        $detail = "Produksi {$row->kode_produksi} berstatus '{$row->status_produksi}' (belum Selesai/Approved)";
                    } else {
                        $pbKey = "{$row->source_id}:{$row->barang_id}";
                        $allocs = $prodExpectedByProdBarang[$pbKey] ?? [];
                        if (!empty($allocs)) {
                            $reasons = array_map(function ($a) {
                                return ($a['customer_nama'] ?: 'Unknown') . ' [' . $a['target']['reason'] . ', g=' . ($a['target']['gudang_id'] ?? 'NULL') . ', d=' . ($a['target']['divisi_id'] ?? 'NULL') . ']';
                            }, $allocs);
                            $status = 'ANOMALI-GUDANG-LAIN';
                            $detail = 'Alokasi sebenarnya untuk: ' . implode('; ', $reasons);
                        } else {
                            $status = 'ANOMALI-TANPA-SUMBER';
                            $detail = "Produksi {$row->kode_produksi} tidak memiliki alokasi approved untuk produk ini (atau stok internal CK)";
                        }
                    }
                } elseif ($row->peng_exists_id) {
                    $status = 'ANOMALI-TANPA-SUMBER';
                    $detail = "source_id={$row->source_id} bentrok dengan pengiriman {$row->no_pengiriman} tanpa alokasi produksi sah";
                }

                if ($dTuj === 0) {
                    $detail .= ' (divisi_tujuan_id NULL)';
                }

                $rowsToDelete[] = [
                    'id'               => (int) $row->id,
                    'status'           => $status,
                    'source_id'        => (int) $row->source_id,
                    'kode_produksi'    => $row->kode_produksi,
                    'barang_id'        => (int) $row->barang_id,
                    'kode_barang'      => $row->kode_barang,
                    'barang_nama'      => $row->barang_nama,
                    'gudang_tujuan_id' => $row->gudang_tujuan_id,
                    'divisi_tujuan_id' => $row->divisi_tujuan_id,
                    'qty'              => (float) $row->qty,
                    'tanggal'          => $row->tanggal,
                    'detail'           => $detail,
                ];
            }
        }

        // 4. Identify missing approved transfers (MUTASI-HILANG)
        foreach ($expectedMap as $key => $exp) {
            if (!isset($seenValidKeys[$key])) {
                $rowsToCreate[] = [
                    'status'           => 'MUTASI-HILANG',
                    'source_id'        => $exp['produksi_id'],
                    'kode_produksi'    => $exp['kode_produksi'],
                    'barang_id'        => $exp['barang_id'],
                    'kode_barang'      => $exp['kode_barang'],
                    'barang_nama'      => $exp['barang_nama'],
                    'gudang_asal_id'   => $exp['gudang_asal_id'],
                    'gudang_tujuan_id' => $exp['gudang_tujuan_id'],
                    'divisi_tujuan_id' => $exp['divisi_tujuan_id'],
                    'qty'              => $exp['qty'],
                    'total_harga'      => $exp['total_harga'],
                    'tanggal'          => $exp['tanggal'],
                    'customer_nama'    => $exp['customer_nama'],
                    'kode_pesanans'    => implode(', ', array_unique($exp['kode_pesanans'])),
                ];
            }
        }

        $backupTable = null;
        $uniqueIndexResult = null;
        $reconciledCount = 0;

        // 5. Execute changes only if execute=true
        if ($execute) {
            if ($createBackup) {
                $backupTable = 'transaksi_stok_backup_transfer_ck_' . date('Ymd_His');
                DB::statement("CREATE TABLE `{$backupTable}` LIKE transaksi_stok");
                DB::statement("INSERT INTO `{$backupTable}` SELECT * FROM transaksi_stok WHERE source_type = 'transfer_ck'");
            }

            $affectedCombos = [];
            $affectedBarangIds = [];

            DB::transaction(function () use (
                $pesananFixes,
                $rowsToDelete,
                $rowsToUpdate,
                $rowsToCreate,
                $expectedMap,
                $barangId,
                $gudangId,
                $divisiId,
                $produksiId,
                &$affectedCombos,
                &$affectedBarangIds
            ) {
                // 5a. Repair misassigned pesanan.gudang_id / pesanan.divisi_id
                foreach ($pesananFixes as $pf) {
                    DB::table('pesanan')->where('id', $pf['pesanan_id'])->update([
                        'gudang_id' => $pf['new_gudang_id'],
                        'divisi_id' => $pf['new_divisi_id'],
                    ]);
                }

                // 5b. Delete anomalous & duplicate transfer_ck masuk rows
                foreach ($rowsToDelete as $del) {
                    DB::table('transaksi_stok')->where('id', $del['id'])->delete();
                    $affectedCombos["{$del['barang_id']}:{$del['gudang_tujuan_id']}:{$del['divisi_tujuan_id']}"] = [
                        $del['barang_id'],
                        $del['gudang_tujuan_id'],
                        $del['divisi_tujuan_id'],
                    ];
                    $affectedBarangIds[$del['barang_id']] = true;
                }

                // 5c. Update mismatched qty / total_harga / gudang_asal_id / backdated tanggal rows
                foreach ($rowsToUpdate as $upd) {
                    $payload = [
                        'gudang_asal_id' => $upd['gudang_asal_id'],
                        'qty'            => $upd['new_qty'],
                        'tanggal'        => $upd['new_tanggal'],
                    ];
                    if ($upd['new_total_harga'] > 0) {
                        $payload['total_harga'] = $upd['new_total_harga'];
                    }
                    DB::table('transaksi_stok')->where('id', $upd['id'])->update($payload);

                    $affectedCombos["{$upd['barang_id']}:{$upd['gudang_tujuan_id']}:{$upd['divisi_tujuan_id']}"] = [
                        $upd['barang_id'],
                        $upd['gudang_tujuan_id'],
                        $upd['divisi_tujuan_id'],
                    ];
                    $affectedCombos["{$upd['barang_id']}:{$upd['gudang_asal_id']}:"] = [
                        $upd['barang_id'],
                        $upd['gudang_asal_id'],
                        null,
                    ];
                    $affectedBarangIds[$upd['barang_id']] = true;
                }

                // 5d. Insert missing approved transfer_ck masuk rows idempotently
                $supplierId = DB::table('suppliers')->value('id') ?? 1;
                foreach ($rowsToCreate as $cr) {
                    $alreadyExists = DB::table('transaksi_stok')
                        ->where('source_type', 'transfer_ck')
                        ->where('source_id', $cr['source_id'])
                        ->where('tipe', 'masuk')
                        ->where('barang_id', $cr['barang_id'])
                        ->where('gudang_tujuan_id', $cr['gudang_tujuan_id'])
                        ->where('divisi_tujuan_id', $cr['divisi_tujuan_id'])
                        ->exists();

                    if (!$alreadyExists) {
                        DB::table('transaksi_stok')->insert([
                            'tanggal'          => $cr['tanggal'],
                            'tipe'             => 'masuk',
                            'source_type'      => 'transfer_ck',
                            'source_id'        => $cr['source_id'],
                            'gudang_asal_id'   => $cr['gudang_asal_id'],
                            'gudang_tujuan_id' => $cr['gudang_tujuan_id'],
                            'divisi_tujuan_id' => $cr['divisi_tujuan_id'],
                            'barang_id'        => $cr['barang_id'],
                            'qty'              => $cr['qty'],
                            'total_harga'      => $cr['total_harga'],
                            'created_by'       => auth()->id() ?? 1,
                        ]);
                    }

                    // Ensure corresponding outlet batch exists
                    $batchNo = 'TRANSFER-CK-' . $cr['kode_produksi'] . '-G' . $cr['gudang_tujuan_id'] . '-D' . $cr['divisi_tujuan_id'];
                    $hppUnit = $cr['qty'] > 0 ? round($cr['total_harga'] / $cr['qty'], 4) : 0;
                    $existsBatch = DB::table('stok_gudang_batch')
                        ->where('gudang_id', $cr['gudang_tujuan_id'])
                        ->where('divisi_id', $cr['divisi_tujuan_id'])
                        ->where('barang_id', $cr['barang_id'])
                        ->where('batch_number', $batchNo)
                        ->exists();

                    if (!$existsBatch) {
                        StokGudangBatch::create([
                            'gudang_id'           => $cr['gudang_tujuan_id'],
                            'divisi_id'           => $cr['divisi_tujuan_id'],
                            'supplier_id'         => $supplierId,
                            'barang_id'           => $cr['barang_id'],
                            'pembelian_id'        => null,
                            'pembelian_detail_id' => null,
                            'batch_number'        => $batchNo,
                            'qty_masuk'           => $cr['qty'],
                            'qty_keluar'          => 0,
                            'qty_sisa'            => $cr['qty'],
                            'harga_per_qty'       => $hppUnit,
                            'is_habis'            => false,
                            'created_at'          => $cr['tanggal'],
                        ]);
                    }

                    $affectedCombos["{$cr['barang_id']}:{$cr['gudang_tujuan_id']}:{$cr['divisi_tujuan_id']}"] = [
                        $cr['barang_id'],
                        $cr['gudang_tujuan_id'],
                        $cr['divisi_tujuan_id'],
                    ];
                    $affectedCombos["{$cr['barang_id']}:{$cr['gudang_asal_id']}:"] = [
                        $cr['barang_id'],
                        $cr['gudang_asal_id'],
                        null,
                    ];
                    $affectedBarangIds[$cr['barang_id']] = true;
                }

                // 5e. Synchronize matching transfer_ck keluar rows from Central Kitchen / Cold Kitchen
                $txKeluarQuery = DB::table('transaksi_stok')
                    ->where('source_type', 'transfer_ck')
                    ->where('tipe', 'keluar');
                if ($barangId) {
                    $txKeluarQuery->where('barang_id', $barangId);
                }
                if ($gudangId) {
                    $txKeluarQuery->where('gudang_tujuan_id', $gudangId);
                }
                if ($divisiId) {
                    $txKeluarQuery->where('divisi_tujuan_id', $divisiId);
                }
                if ($produksiId) {
                    $txKeluarQuery->where('source_id', $produksiId);
                }

                $actualKeluarRows = $txKeluarQuery->orderBy('id')->get();
                $seenKeluar = [];
                foreach ($actualKeluarRows as $kRow) {
                    $gTuj = $kRow->gudang_tujuan_id ? (int) $kRow->gudang_tujuan_id : 0;
                    $dTuj = $kRow->divisi_tujuan_id ? (int) $kRow->divisi_tujuan_id : 0;
                    $kKey = "{$kRow->source_id}:{$kRow->barang_id}:{$gTuj}:{$dTuj}";

                    if (!isset($expectedMap[$kKey]) || isset($seenKeluar[$kKey])) {
                        DB::table('transaksi_stok')->where('id', $kRow->id)->delete();
                        if ($kRow->gudang_asal_id) {
                            $affectedCombos["{$kRow->barang_id}:{$kRow->gudang_asal_id}:"] = [
                                $kRow->barang_id,
                                $kRow->gudang_asal_id,
                                null,
                            ];
                        }
                        continue;
                    }

                    $seenKeluar[$kKey] = true;
                    $exp = $expectedMap[$kKey];
                    if (abs((float) $kRow->qty - (float) $exp['qty']) > 0.01 || (int) $kRow->gudang_asal_id !== (int) $exp['gudang_asal_id']) {
                        DB::table('transaksi_stok')->where('id', $kRow->id)->update([
                            'gudang_asal_id' => $exp['gudang_asal_id'],
                            'qty'            => $exp['qty'],
                            'total_harga'    => $exp['total_harga'],
                        ]);
                        $affectedCombos["{$kRow->barang_id}:{$exp['gudang_asal_id']}:"] = [
                            $kRow->barang_id,
                            $exp['gudang_asal_id'],
                            null,
                        ];
                    }
                }

                foreach ($expectedMap as $kKey => $exp) {
                    if (!isset($seenKeluar[$kKey])) {
                        $existsK = DB::table('transaksi_stok')
                            ->where('source_type', 'transfer_ck')
                            ->where('source_id', $exp['produksi_id'])
                            ->where('tipe', 'keluar')
                            ->where('barang_id', $exp['barang_id'])
                            ->where('gudang_tujuan_id', $exp['gudang_tujuan_id'])
                            ->where('divisi_tujuan_id', $exp['divisi_tujuan_id'])
                            ->exists();

                        if (!$existsK) {
                            DB::table('transaksi_stok')->insert([
                                'tanggal'          => $exp['tanggal'],
                                'tipe'             => 'keluar',
                                'source_type'      => 'transfer_ck',
                                'source_id'        => $exp['produksi_id'],
                                'gudang_asal_id'   => $exp['gudang_asal_id'],
                                'gudang_tujuan_id' => $exp['gudang_tujuan_id'],
                                'divisi_tujuan_id' => $exp['divisi_tujuan_id'],
                                'barang_id'        => $exp['barang_id'],
                                'qty'              => $exp['qty'],
                                'total_harga'      => $exp['total_harga'],
                                'created_by'       => auth()->id() ?? 1,
                            ]);
                            $affectedCombos["{$exp['barang_id']}:{$exp['gudang_asal_id']}:"] = [
                                $exp['barang_id'],
                                $exp['gudang_asal_id'],
                                null,
                            ];
                        }
                    }
                }
            });

            // 5f. Recalculate stok_gudang and HPP for all affected items/warehouses/divisions
            foreach ($affectedCombos as [$bId, $gId, $dId]) {
                if ($bId && $gId) {
                    StokGudang::reconcileStockSummary($bId, $gId, $dId);
                    $reconciledCount++;
                }
            }

            $fifoService = app(FifoService::class);
            foreach (array_keys($affectedBarangIds) as $bId) {
                $fifoService->syncBarangHpp((int) $bId);
            }

            // 5g. Optionally install DB unique index outside transaction (MySQL DDL implicit commit)
            if ($ensureUniqueIndex) {
                $uniqueIndexResult = $this->ensureUniqueTransferCkIndex();
            }
        }

        $reconciliationAfter = $execute
            ? $this->buildReconciliationReport($barangId, $gudangId, $divisiId, $ctx)
            : $reconciliationBefore;

        return [
            'mode'                  => $execute ? 'EXECUTE' : 'DRY_RUN',
            'backup_table'          => $backupTable,
            'unique_index'          => $uniqueIndexResult,
            'reconciled_combos'     => $reconciledCount,
            'summary'               => [
                'pesanan_gudang_fixes' => count($pesananFixes),
                'valid_rows'           => count($rowsValid),
                'to_delete'            => count($rowsToDelete),
                'to_update'            => count($rowsToUpdate),
                'to_create'            => count($rowsToCreate),
            ],
            'pesanan_fixes'         => $pesananFixes,
            'rows_to_delete'        => $rowsToDelete,
            'rows_to_update'        => $rowsToUpdate,
            'rows_to_create'        => $rowsToCreate,
            'rows_valid'            => $rowsValid,
            'reconciliation_before' => $reconciliationBefore,
            'reconciliation_after'  => $reconciliationAfter,
        ];
    }

    /**
     * Build reconciliation summary per (gudang_tujuan_id, divisi_tujuan_id):
     * Total transfer_ck masuk in Buku Pembantu vs Total qty approval WO for that warehouse/division.
     */
    public function buildReconciliationReport(
        ?int $barangId = null,
        ?int $gudangId = null,
        ?int $divisiId = null,
        ?array $context = null
    ): array {
        $ctx = $context ?? $this->resolveWarehouseContext();
        $expectedMap = $this->computeExpectedTransfers($barangId, $gudangId, $divisiId, null, $ctx);

        $expectedByLoc = [];
        foreach ($expectedMap as $exp) {
            $locKey = "{$exp['gudang_tujuan_id']}:{$exp['divisi_tujuan_id']}";
            if (!isset($expectedByLoc[$locKey])) {
                $expectedByLoc[$locKey] = [
                    'gudang_id'       => $exp['gudang_tujuan_id'],
                    'divisi_id'       => $exp['divisi_tujuan_id'],
                    'expected_rows'   => 0,
                    'expected_qty'    => 0.0,
                    'expected_bsj'    => 0.0,
                ];
            }
            $expectedByLoc[$locKey]['expected_rows']++;
            $expectedByLoc[$locKey]['expected_qty'] = round($expectedByLoc[$locKey]['expected_qty'] + $exp['qty'], 4);
            if ($exp['is_bahan_setengah_jadi']) {
                $expectedByLoc[$locKey]['expected_bsj'] = round($expectedByLoc[$locKey]['expected_bsj'] + $exp['qty'], 4);
            }
        }

        $actualQuery = DB::table('transaksi_stok as ts')
            ->join('master_barang as mb', 'mb.id', '=', 'ts.barang_id')
            ->where('ts.source_type', 'transfer_ck')
            ->where('ts.tipe', 'masuk');

        if ($barangId) {
            $actualQuery->where('ts.barang_id', $barangId);
        }
        if ($gudangId) {
            $actualQuery->where('ts.gudang_tujuan_id', $gudangId);
        }
        if ($divisiId) {
            $actualQuery->where('ts.divisi_tujuan_id', $divisiId);
        }

        $actualRows = $actualQuery->select(
            'ts.gudang_tujuan_id',
            'ts.divisi_tujuan_id',
            DB::raw('COUNT(*) as actual_rows'),
            DB::raw('SUM(ts.qty) as actual_qty'),
            DB::raw('SUM(CASE WHEN mb.is_bahan_setengah_jadi = 1 THEN ts.qty ELSE 0 END) as actual_bsj')
        )->groupBy('ts.gudang_tujuan_id', 'ts.divisi_tujuan_id')->get();

        $actualByLoc = [];
        foreach ($actualRows as $ar) {
            $g = $ar->gudang_tujuan_id ? (int) $ar->gudang_tujuan_id : 0;
            $d = $ar->divisi_tujuan_id ? (int) $ar->divisi_tujuan_id : 0;
            $actualByLoc["{$g}:{$d}"] = [
                'gudang_id'   => $ar->gudang_tujuan_id ? (int) $ar->gudang_tujuan_id : null,
                'divisi_id'   => $ar->divisi_tujuan_id ? (int) $ar->divisi_tujuan_id : null,
                'actual_rows' => (int) $ar->actual_rows,
                'actual_qty'  => round((float) $ar->actual_qty, 4),
                'actual_bsj'  => round((float) $ar->actual_bsj, 4),
            ];
        }

        $allKeys = array_unique(array_merge(array_keys($expectedByLoc), array_keys($actualByLoc)));
        sort($allKeys);

        $gudangNames = DB::table('master_gudang')->pluck('nama', 'id')->toArray();
        $divisiNames = DB::table('gudang_divisi')->pluck('nama', 'id')->toArray();

        $report = [];
        foreach ($allKeys as $k) {
            $e = $expectedByLoc[$k] ?? ['gudang_id' => null, 'divisi_id' => null, 'expected_rows' => 0, 'expected_qty' => 0.0, 'expected_bsj' => 0.0];
            $a = $actualByLoc[$k] ?? ['gudang_id' => null, 'divisi_id' => null, 'actual_rows' => 0, 'actual_qty' => 0.0, 'actual_bsj' => 0.0];

            $gId = $a['gudang_id'] ?? $e['gudang_id'];
            $dId = $a['divisi_id'] ?? $e['divisi_id'];

            $report[] = [
                'gudang_id'     => $gId,
                'gudang_nama'   => $gId ? ($gudangNames[$gId] ?? "Gudang #{$gId}") : 'NULL',
                'divisi_id'     => $dId,
                'divisi_nama'   => $dId ? ($divisiNames[$dId] ?? "Divisi #{$dId}") : 'NULL',
                'actual_rows'   => $a['actual_rows'],
                'expected_rows' => $e['expected_rows'],
                'actual_qty'    => $a['actual_qty'],
                'expected_qty'  => $e['expected_qty'],
                'selisih_qty'   => round($a['actual_qty'] - $e['expected_qty'], 4),
                'actual_bsj'    => $a['actual_bsj'],
                'expected_bsj'  => $e['expected_bsj'],
                'selisih_bsj'   => round($a['actual_bsj'] - $e['expected_bsj'], 4),
            ];
        }

        return $report;
    }

    /**
     * Inspektor mendalam (read-only) untuk melacak asal-usul satu kode produksi (misal PRD-CK-BATCH-20261129-D15CCB)
     * beserta alokasi, pesanan, customer, WO, pengiriman, dan mutasi transaksi_stok terkait.
     */
    public function inspectProduksiBatch(string $keyword): array
    {
        $kw = trim($keyword);
        if ($kw === '') {
            return [];
        }

        $ctx = $this->resolveWarehouseContext();

        $prods = DB::table('produksi as p')
            ->leftJoin('pesanan as pes', 'pes.id', '=', 'p.pesanan_id')
            ->leftJoin('customers as c', 'c.id', '=', 'pes.customer_id')
            ->leftJoin('master_gudang as mg_h', 'mg_h.id', '=', 'p.gudang_hasil_id')
            ->where('p.kode_produksi', 'like', '%' . $kw . '%')
            ->select(
                'p.*',
                'mg_h.nama as gudang_hasil_nama',
                'pes.kode_pesanan as main_kode_pesanan',
                'pes.tipe_pesanan as main_tipe_pesanan',
                'pes.gudang_id as main_pesanan_gudang_id',
                'pes.divisi_id as main_pesanan_divisi_id',
                'c.nama as main_customer_nama'
            )
            ->orderBy('p.id')
            ->limit(20)
            ->get();

        $results = [];
        foreach ($prods as $p) {
            $alokasis = DB::table('alokasi_produksi_pesanan as app')
                ->join('master_barang as mb', 'mb.id', '=', 'app.produk_id')
                ->leftJoin('pesanan as pes', 'pes.id', '=', 'app.pesanan_id')
                ->leftJoin('customers as c', 'c.id', '=', 'pes.customer_id')
                ->leftJoin('pesanan_detail as pd', function ($j) {
                    $j->on('pd.pesanan_id', '=', 'app.pesanan_id')->on('pd.produk_id', '=', 'app.produk_id');
                })
                ->where('app.produksi_id', $p->id)
                ->select(
                    'app.*',
                    'mb.kode_barang',
                    'mb.nama as barang_nama',
                    'pes.kode_pesanan',
                    'pes.tipe_pesanan',
                    'pes.status_pesanan',
                    'pes.tanggal as pesanan_tanggal',
                    'pes.gudang_id as pesanan_gudang_id',
                    'pes.divisi_id as pesanan_divisi_id',
                    'c.nama as customer_nama',
                    'pd.qty as pesanan_detail_qty'
                )
                ->get()
                ->map(function ($a) use ($ctx) {
                    $t = $this->resolveTargetForOrder($a->customer_nama, $a->pesanan_gudang_id, $a->pesanan_divisi_id, $a->produk_id, $ctx);
                    $wos = DB::table('work_order_detail as wod')
                        ->join('work_order as wo', 'wo.id', '=', 'wod.work_order_id')
                        ->where('wod.pesanan_id', $a->pesanan_id)
                        ->where('wod.produk_id', $a->produk_id)
                        ->select('wo.kode_wo', 'wo.status_wo', 'wod.qty_rencana')
                        ->get();
                    $pengirimans = DB::table('pengiriman')
                        ->where('pesanan_id', $a->pesanan_id)
                        ->select('no_pengiriman', 'status_pengiriman', 'kurir', 'tanggal_pengiriman')
                        ->get();

                    $a->resolved_target = $t;
                    $a->work_orders = $wos;
                    $a->pengirimans = $pengirimans;
                    return $a;
                });

            $txs = DB::table('transaksi_stok as ts')
                ->join('master_barang as mb', 'mb.id', '=', 'ts.barang_id')
                ->leftJoin('master_gudang as mg_a', 'mg_a.id', '=', 'ts.gudang_asal_id')
                ->leftJoin('master_gudang as mg_t', 'mg_t.id', '=', 'ts.gudang_tujuan_id')
                ->leftJoin('gudang_divisi as gd_t', 'gd_t.id', '=', 'ts.divisi_tujuan_id')
                ->where('ts.source_type', 'transfer_ck')
                ->where('ts.source_id', $p->id)
                ->select(
                    'ts.*',
                    'mb.kode_barang',
                    'mb.nama as barang_nama',
                    'mg_a.nama as gudang_asal_nama',
                    'mg_t.nama as gudang_tujuan_nama',
                    'gd_t.nama as divisi_tujuan_nama'
                )
                ->orderBy('ts.id')
                ->get();

            $results[] = [
                'produksi' => $p,
                'alokasis' => $alokasis,
                'txs'      => $txs,
            ];
        }

        return $results;
    }
}
