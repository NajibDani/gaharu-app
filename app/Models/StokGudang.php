<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokGudang extends Model
{
    protected $table = 'stok_gudang';

    public $timestamps = false;

    protected $fillable = [
        'gudang_id',
        'divisi_id',
        'barang_id',
        'jumlah',
    ];

    public function gudang()
    {
        return $this->belongsTo(MasterGudang::class, 'gudang_id');
    }

    public function divisi()
    {
        return $this->belongsTo(GudangDivisi::class, 'divisi_id');
    }

    public function barang()
    {
        return $this->belongsTo(MasterBarang::class, 'barang_id');
    }

    /**
     * Hitung stok real-time barang berdasarkan buku pembantu persediaan (transaksi_stok).
     */
    public static function getStokBukuPembantu($barangId, $gudangId = null, $divisiId = null, $date = null): float
    {
        $res = self::getBulkStokBukuPembantu([(int) $barangId], $gudangId, $divisiId, $date);
        return (float) ($res[(int) $barangId] ?? 0);

        // 1. Cari tanggal cut-off persediaan awal gudang/divisi disetujui terbaru pada atau sebelum cutoff
        $paCutoffQuery = \Illuminate\Support\Facades\DB::table('persediaan_awal')
            ->whereIn('status', ['approved', 'posted'])
            ->where('tanggal', '<=', $date);

        if ($gudangId && $divisiId) {
            $paCutoffQuery->where('gudang_id', $gudangId)->where('divisi_id', $divisiId);
        } elseif ($gudangId) {
            $paCutoffQuery->where('gudang_id', $gudangId)->whereNull('divisi_id');
        } elseif ($divisiId) {
            $paCutoffQuery->where('divisi_id', $divisiId);
        }

        $latestPa = $paCutoffQuery->max('tanggal');
        $minGudangTanggal = $latestPa ? date('Y-m-d', strtotime($latestPa)) . ' 00:00:00' : null;

        // 2. Cari tanggal persediaan awal disetujui terbaru untuk barang ini pada gudang/divisi ini
        $saQuery = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->where('barang_id', $barangId)
            ->whereIn('source_type', ['saldo_awal', 'persediaan_awal'])
            ->where('tanggal', '<=', $cutoff);

        if ($gudangId && $divisiId) {
            $saQuery->where('gudang_tujuan_id', $gudangId)->where('divisi_tujuan_id', $divisiId);
        } elseif ($gudangId) {
            $saQuery->where('gudang_tujuan_id', $gudangId);
        } elseif ($divisiId) {
            $saQuery->where('divisi_tujuan_id', $divisiId);
        }

        $latestSa = $saQuery->max('tanggal');
        $minBarangTanggal = $latestSa ? date('Y-m-d', strtotime($latestSa)) . ' 00:00:00' : null;

        $minTanggal = null;
        if ($minGudangTanggal && $minBarangTanggal) {
            $minTanggal = max($minGudangTanggal, $minBarangTanggal);
        } elseif ($minGudangTanggal) {
            $minTanggal = $minGudangTanggal;
        } else {
            $minTanggal = $minBarangTanggal;
        }

        $qIn = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->where('barang_id', $barangId)
            ->where('tipe', 'masuk')
            ->where('tanggal', '<=', $cutoff);

        $qOut = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->where('barang_id', $barangId)
            ->where('tipe', 'keluar')
            ->where('tanggal', '<=', $cutoff);

        if ($minTanggal) {
            $qIn->where('tanggal', '>=', $minTanggal);
            $qOut->where('tanggal', '>=', $minTanggal);
        }

        if ($gudangId && $divisiId) {
            $qIn->where('gudang_tujuan_id', $gudangId)->where('divisi_tujuan_id', $divisiId);
            $qOut->where('gudang_asal_id', $gudangId)->where('divisi_asal_id', $divisiId);
        } elseif ($gudangId) {
            $qIn->where('gudang_tujuan_id', $gudangId);
            $qOut->where('gudang_asal_id', $gudangId);
        } elseif ($divisiId) {
            $qIn->where('divisi_tujuan_id', $divisiId);
            $qOut->where('divisi_asal_id', $divisiId);
        }

        $totalIn = (float) $qIn->sum('qty');
        $totalOut = (float) $qOut->sum('qty');

        return (float) ($totalIn - $totalOut);
    }

    /**
     * Bulk hitung stok real-time untuk banyak barang sekaligus dalam 1-2 query database.
     */
    public static function getBulkStokBukuPembantu(array $barangIds, $gudangId = null, $divisiId = null, $date = null): array
    {
        if (empty($barangIds)) return [];

        $date = $date ?: date('Y-m-d');
        $cutoff = strlen($date) <= 10 ? ($date . ' 23:59:59') : $date;

        // Ambil baseline tanggal persediaan awal per barang jika ada yang lebih spesifik
        $saMapQuery = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->whereIn('barang_id', $barangIds)
            ->whereIn('source_type', ['saldo_awal', 'persediaan_awal'])
            ->where('tanggal', '<=', $cutoff);

        if ($gudangId && $divisiId) {
            $saMapQuery->where('gudang_tujuan_id', $gudangId)->where('divisi_tujuan_id', $divisiId);
        } elseif ($gudangId) {
            $saMapQuery->where('gudang_tujuan_id', $gudangId);
        } elseif ($divisiId) {
            $saMapQuery->where('divisi_tujuan_id', $divisiId);
        }

        $saMap = $saMapQuery->select('barang_id', \Illuminate\Support\Facades\DB::raw('MAX(tanggal) as max_tanggal'))
            ->groupBy('barang_id')
            ->pluck('max_tanggal', 'barang_id')
            ->toArray();

        $paCutoffQuery = \Illuminate\Support\Facades\DB::table('persediaan_awal')
            ->whereIn('status', ['approved', 'posted'])
            ->where('tanggal', '<=', $date);

        if ($gudangId && $divisiId) {
            $paCutoffQuery->where('gudang_id', $gudangId)->where('divisi_id', $divisiId);
        } elseif ($gudangId) {
            $paCutoffQuery->where('gudang_id', $gudangId)->whereNull('divisi_id');
        } elseif ($divisiId) {
            $paCutoffQuery->where('divisi_id', $divisiId);
        }

        $latestPa = $paCutoffQuery->max('tanggal');
        $minGudangTanggal = $latestPa ? date('Y-m-d', strtotime($latestPa)) . ' 00:00:00' : 'none';

        // Kelompokkan barang_id berdasarkan minTanggal per barang. Jika barang tidak punya SA, gunakan minGudangTanggal cut-off
        $groupedBarangs = [];
        foreach ($barangIds as $bId) {
            $minBarangTgl = isset($saMap[$bId]) ? (date('Y-m-d', strtotime($saMap[$bId])) . ' 00:00:00') : null;
            if ($minGudangTanggal !== 'none' && $minBarangTgl) {
                $effectiveMin = max($minGudangTanggal, $minBarangTgl);
            } elseif ($minGudangTanggal !== 'none') {
                $effectiveMin = $minGudangTanggal;
            } else {
                $effectiveMin = $minBarangTgl ?: 'none';
            }
            $groupedBarangs[$effectiveMin][] = $bId;
        }

        $result = [];

        foreach ($groupedBarangs as $minTanggal => $subIds) {
            $qIn = \Illuminate\Support\Facades\DB::table('transaksi_stok')
                ->whereIn('barang_id', $subIds)
                ->where('tipe', 'masuk')
                ->where('tanggal', '<=', $cutoff)
                ->select('barang_id', \Illuminate\Support\Facades\DB::raw('SUM(qty) as total_in'))
                ->groupBy('barang_id');

            $qOut = \Illuminate\Support\Facades\DB::table('transaksi_stok')
                ->whereIn('barang_id', $subIds)
                ->where('tipe', 'keluar')
                ->where('tanggal', '<=', $cutoff)
                ->select('barang_id', \Illuminate\Support\Facades\DB::raw('SUM(qty) as total_out'))
                ->groupBy('barang_id');

            if ($minTanggal !== 'none') {
                $qIn->where('tanggal', '>=', $minTanggal);
                $qOut->where('tanggal', '>=', $minTanggal);
            }

            if ($gudangId && $divisiId) {
                $qIn->where('gudang_tujuan_id', $gudangId)->where('divisi_tujuan_id', $divisiId);
                $qOut->where('gudang_asal_id', $gudangId)->where('divisi_asal_id', $divisiId);
            } elseif ($gudangId) {
                $qIn->where('gudang_tujuan_id', $gudangId);
                $qOut->where('gudang_asal_id', $gudangId);
            } elseif ($divisiId) {
                $qIn->where('divisi_tujuan_id', $divisiId);
                $qOut->where('divisi_asal_id', $divisiId);
            }

            $ins = $qIn->pluck('total_in', 'barang_id');
            $outs = $qOut->pluck('total_out', 'barang_id');

            foreach ($subIds as $id) {
                $result[$id] = (float) (($ins[$id] ?? 0) - ($outs[$id] ?? 0));
            }
        }

        // Anchor ke Stock Opname (approved) terakhir pada/sebelum $date jika ada
        $soDateCutoff = date('Y-m-d', strtotime($cutoff));
        $soQuery = \Illuminate\Support\Facades\DB::table('stock_opname_detail as sod')
            ->join('stock_opname as so', 'so.id', '=', 'sod.stock_opname_id')
            ->whereIn('sod.barang_id', $barangIds)
            ->where('so.status', 'approved')
            ->whereDate('so.tanggal', '<=', $soDateCutoff);

        if ($gudangId && $divisiId) {
            $soQuery->where('so.gudang_id', $gudangId)->where('so.divisi_id', $divisiId);
        } elseif ($gudangId) {
            $soQuery->where('so.gudang_id', $gudangId);
        } elseif ($divisiId) {
            $soQuery->where('so.divisi_id', $divisiId);
        }

        $soRows = $soQuery->select('sod.barang_id', 'sod.stok_fisik', 'so.tanggal', 'so.id as so_id')
            ->orderBy('so.tanggal', 'desc')
            ->orderBy('so.id', 'desc')
            ->get()
            ->unique('barang_id');

        if ($soRows->isNotEmpty()) {
            foreach ($soRows as $soRow) {
                $bId = $soRow->barang_id;
                $soAfterStart = date('Y-m-d', strtotime($soRow->tanggal)) . ' 23:59:59';

                $qAfterIn = \Illuminate\Support\Facades\DB::table('transaksi_stok')
                    ->where('barang_id', $bId)
                    ->where('tipe', 'masuk')
                    ->where('tanggal', '>', $soAfterStart)
                    ->where('tanggal', '<=', $cutoff);

                $qAfterOut = \Illuminate\Support\Facades\DB::table('transaksi_stok')
                    ->where('barang_id', $bId)
                    ->where('tipe', 'keluar')
                    ->where('tanggal', '>', $soAfterStart)
                    ->where('tanggal', '<=', $cutoff);

                if ($gudangId && $divisiId) {
                    $qAfterIn->where('gudang_tujuan_id', $gudangId)->where('divisi_tujuan_id', $divisiId);
                    $qAfterOut->where('gudang_asal_id', $gudangId)->where('divisi_asal_id', $divisiId);
                } elseif ($gudangId) {
                    $qAfterIn->where('gudang_tujuan_id', $gudangId);
                    $qAfterOut->where('gudang_asal_id', $gudangId);
                } elseif ($divisiId) {
                    $qAfterIn->where('divisi_tujuan_id', $divisiId);
                    $qAfterOut->where('divisi_asal_id', $divisiId);
                }

                $afterIn = (float) $qAfterIn->sum('qty');
                $afterOut = (float) $qAfterOut->sum('qty');
                $result[$bId] = (float) $soRow->stok_fisik + $afterIn - $afterOut;
            }
        }

        return $result;
    }

    /**
     * Rekonsiliasi ringkasan stok stok_gudang dengan performa tinggi (bulk aggregated queries).
     */
    public static function reconcileStockSummary($barangId = null, $gudangId = null, $divisiId = null)
    {
        $inQuery = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->where('tipe', 'masuk')
            ->whereNotNull('gudang_tujuan_id')
            ->whereRaw("transaksi_stok.tanggal >= COALESCE(
                (SELECT DATE_FORMAT(MAX(pa.tanggal), '%Y-%m-%d 00:00:00')
                 FROM persediaan_awal pa
                 WHERE pa.status IN ('approved', 'posted')
                   AND pa.gudang_id = transaksi_stok.gudang_tujuan_id
                   AND COALESCE(pa.divisi_id, 0) = COALESCE(transaksi_stok.divisi_tujuan_id, 0)),
                (SELECT DATE_FORMAT(MAX(sa.tanggal), '%Y-%m-%d 00:00:00')
                 FROM transaksi_stok sa
                 WHERE sa.source_type IN ('saldo_awal', 'persediaan_awal')
                   AND sa.barang_id = transaksi_stok.barang_id
                   AND sa.gudang_tujuan_id = transaksi_stok.gudang_tujuan_id
                   AND COALESCE(sa.divisi_tujuan_id, 0) = COALESCE(transaksi_stok.divisi_tujuan_id, 0)),
                '1970-01-01 00:00:00'
            )")
            ->select(
                'gudang_tujuan_id as gudang_id',
                \Illuminate\Support\Facades\DB::raw('COALESCE(divisi_tujuan_id, 0) as divisi_id'),
                'barang_id',
                \Illuminate\Support\Facades\DB::raw('SUM(qty) as total_in')
            )
            ->groupBy('gudang_tujuan_id', \Illuminate\Support\Facades\DB::raw('COALESCE(divisi_tujuan_id, 0)'), 'barang_id');

        $outQuery = \Illuminate\Support\Facades\DB::table('transaksi_stok')
            ->where('tipe', 'keluar')
            ->whereNotNull('gudang_asal_id')
            ->whereRaw("transaksi_stok.tanggal >= COALESCE(
                (SELECT DATE_FORMAT(MAX(pa.tanggal), '%Y-%m-%d 00:00:00')
                 FROM persediaan_awal pa
                 WHERE pa.status IN ('approved', 'posted')
                   AND pa.gudang_id = transaksi_stok.gudang_asal_id
                   AND COALESCE(pa.divisi_id, 0) = COALESCE(transaksi_stok.divisi_asal_id, 0)),
                (SELECT DATE_FORMAT(MAX(sa.tanggal), '%Y-%m-%d 00:00:00')
                 FROM transaksi_stok sa
                 WHERE sa.source_type IN ('saldo_awal', 'persediaan_awal')
                   AND sa.barang_id = transaksi_stok.barang_id
                   AND sa.gudang_tujuan_id = transaksi_stok.gudang_asal_id
                   AND COALESCE(sa.divisi_tujuan_id, 0) = COALESCE(transaksi_stok.divisi_asal_id, 0)),
                '1970-01-01 00:00:00'
            )")
            ->select(
                'gudang_asal_id as gudang_id',
                \Illuminate\Support\Facades\DB::raw('COALESCE(divisi_asal_id, 0) as divisi_id'),
                'barang_id',
                \Illuminate\Support\Facades\DB::raw('SUM(qty) as total_out')
            )
            ->groupBy('gudang_asal_id', \Illuminate\Support\Facades\DB::raw('COALESCE(divisi_asal_id, 0)'), 'barang_id');

        if ($barangId) {
            $inQuery->where('barang_id', $barangId);
            $outQuery->where('barang_id', $barangId);
        }
        if ($gudangId) {
            $inQuery->where('gudang_tujuan_id', $gudangId);
            $outQuery->where('gudang_asal_id', $gudangId);
        }
        if ($divisiId) {
            $inQuery->where('divisi_tujuan_id', $divisiId);
            $outQuery->where('divisi_asal_id', $divisiId);
        }

        $ins = $inQuery->get();
        $outs = $outQuery->get();

        $stockMap = [];
        foreach ($ins as $row) {
            $key = "{$row->gudang_id}_{$row->divisi_id}_{$row->barang_id}";
            $stockMap[$key] = [
                'gudang_id' => $row->gudang_id,
                'divisi_id' => $row->divisi_id == 0 ? null : $row->divisi_id,
                'barang_id' => $row->barang_id,
                'jumlah'    => (float) $row->total_in,
            ];
        }

        foreach ($outs as $row) {
            $key = "{$row->gudang_id}_{$row->divisi_id}_{$row->barang_id}";
            if (!isset($stockMap[$key])) {
                $stockMap[$key] = [
                    'gudang_id' => $row->gudang_id,
                    'divisi_id' => $row->divisi_id == 0 ? null : $row->divisi_id,
                    'barang_id' => $row->barang_id,
                    'jumlah'    => -(float) $row->total_out,
                ];
            } else {
                $stockMap[$key]['jumlah'] -= (float) $row->total_out;
            }
        }

        // Ambil existing stok_gudang
        $sgQuery = \Illuminate\Support\Facades\DB::table('stok_gudang');
        if ($barangId) $sgQuery->where('barang_id', $barangId);
        if ($gudangId) $sgQuery->where('gudang_id', $gudangId);
        if ($divisiId) $sgQuery->where('divisi_id', $divisiId);
        $existingRows = $sgQuery->get();

        $existingMap = [];
        foreach ($existingRows as $er) {
            $dKey = $er->divisi_id ? $er->divisi_id : 0;
            $existingMap["{$er->gudang_id}_{$dKey}_{$er->barang_id}"] = $er;
        }

        // Update beda nilai atau insert baru
        foreach ($stockMap as $key => $target) {
            if (isset($existingMap[$key])) {
                $current = $existingMap[$key];
                if (abs((float)$current->jumlah - $target['jumlah']) > 0.0001) {
                    \Illuminate\Support\Facades\DB::table('stok_gudang')
                        ->where('id', $current->id)
                        ->update(['jumlah' => $target['jumlah']]);
                }
            } else {
                if (abs($target['jumlah']) > 0.0001) {
                    \Illuminate\Support\Facades\DB::table('stok_gudang')->insert([
                        'gudang_id' => $target['gudang_id'],
                        'divisi_id' => $target['divisi_id'],
                        'barang_id' => $target['barang_id'],
                        'jumlah'    => $target['jumlah'],
                    ]);
                }
            }
        }

        // Jika baris stok_gudang ada tapi di stockMap tidak ada sama sekali mutasinya
        foreach ($existingMap as $key => $current) {
            if (!isset($stockMap[$key]) && abs((float)$current->jumlah) > 0.0001) {
                \Illuminate\Support\Facades\DB::table('stok_gudang')
                    ->where('id', $current->id)
                    ->update(['jumlah' => 0]);
            }
        }
    }
}