<?php

namespace App\Http\Controllers;

use App\Models\Pembelian;
use App\Models\StokGudang;
use App\Models\StokGudangBatch;
use App\Models\PengeluaranBahanBaku;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\MasterGudang;
use App\Models\MasterBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LaporanPersediaanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LAPORAN PEMBELIAN
    |--------------------------------------------------------------------------
    */
    public function pembelian(Request $request)
    {
        $user = auth()->user();
        $roleName = $user->role->nama ?? '';
        $isSuperAdmin = $user && $user->isSuperAdmin();

        $suppliers = Supplier::orderBy('nama')->get();
        $kategoris = \App\Models\Kategori::orderBy('nama')->get();

        // Handle alias outlet_id
        if ($request->filled('outlet_id') && !$request->filled('gudang_id')) {
            $request->merge(['gudang_id' => $request->outlet_id]);
        }

        // Auto filter warehouse based on role
        if ($roleName === 'Kepala Outlet Kejingga') {
            $gKejinggaId = MasterGudang::where('nama', 'like', '%KeJingga%')->first()?->id ?? 5;
            $request->merge(['gudang_id' => $gKejinggaId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gKejinggaId)->get();
            $divisis = \App\Models\GudangDivisi::with('gudang')->where('gudang_id', $gKejinggaId)->orderBy('nama')->get();
        } elseif ($roleName === 'Kepala Outlet Gaharu') {
            $gGaharuId = MasterGudang::where('nama', 'like', '%Gaharu%')->first()?->id ?? 3;
            $request->merge(['gudang_id' => $gGaharuId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gGaharuId)->get();
            $divisis = \App\Models\GudangDivisi::with('gudang')->where('gudang_id', $gGaharuId)->orderBy('nama')->get();
        } elseif (!$isSuperAdmin && ($user?->isGudang() || $roleName === 'Kepala Gudang')) {
            $gUtamaId = MasterGudang::getGudangUtamaId();
            $request->merge(['gudang_id' => $gUtamaId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gUtamaId)->get();
            $divisis = \App\Models\GudangDivisi::with('gudang')->where('gudang_id', $gUtamaId)->orderBy('nama')->get();
        } else {
            $gudangs = MasterGudang::with('divisi')->orderBy('nama')->get();
            $divisis = \App\Models\GudangDivisi::with('gudang')->orderBy('gudang_id')->orderBy('nama')->get();
        }

        $query = Pembelian::with(['supplier', 'gudang', 'details.barang'])
            ->orderBy('tanggal', 'desc');

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('gudang_id')) {
            $query->where('gudang_id', $request->gudang_id);
        }
        if ($request->filled('divisi_id')) {
            $divId = (int) $request->divisi_id;
            $query->where(function ($q) use ($divId) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('pembelian', 'divisi_id')) {
                    $q->where('divisi_id', $divId);
                }
                $q->orWhere('keterangan', 'like', '%"divisi_id":' . $divId . '%')
                  ->orWhere('keterangan', 'like', '%"divisi_id": "' . $divId . '"%')
                  ->orWhere('keterangan', 'like', '%"divisi_id":' . $divId . ',%')
                  ->orWhereExists(function ($sq) use ($divId) {
                      $sq->select(DB::raw(1))
                         ->from('stok_gudang_batch')
                         ->whereColumn('stok_gudang_batch.pembelian_id', 'pembelian.id')
                         ->where('stok_gudang_batch.divisi_id', $divId);
                  })
                  ->orWhereExists(function ($sq) use ($divId) {
                      $sq->select(DB::raw(1))
                         ->from('transaksi_stok')
                         ->whereColumn('transaksi_stok.source_id', 'pembelian.id')
                         ->where('transaksi_stok.source_type', 'pembelian')
                         ->where('transaksi_stok.divisi_tujuan_id', $divId);
                  });
            });
        }
        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->metode_pembayaran);
        }
        if ($request->filled('kategori_id')) {
            $kategoriId = (int) $request->kategori_id;
            $query->whereHas('details.barang', function ($q) use ($kategoriId) {
                $q->where('kategori_id', $kategoriId);
            });
        }

        $data = $query->get();

        if ($data->isNotEmpty()) {
            $batchDivisiMap = DB::table('stok_gudang_batch')
                ->whereIn('pembelian_id', $data->pluck('id'))
                ->whereNotNull('divisi_id')
                ->pluck('divisi_id', 'pembelian_id');

            foreach ($data as $row) {
                if (!isset($row->attributes['divisi_id']) && isset($batchDivisiMap[$row->id])) {
                    $row->runtime_divisi_id = (int) $batchDivisiMap[$row->id];
                }
            }
        }

        $totalNilai     = $data->sum('total');
        $totalTransaksi = $data->count();
        $totalCod       = $data->where('metode_pembayaran', 'cod')->count();
        $totalTermin    = $data->where('metode_pembayaran', 'termin')->count();
        $totalDp        = $data->where('metode_pembayaran', 'dp')->count();
        $belumDicatat   = $data->whereNull('metode_pembayaran')->count();

        $bySupplier = $data->groupBy('supplier_id')->map(fn($g) => [
            'nama'  => $g->first()->supplier->nama ?? '-',
            'total' => $g->sum('total'),
            'count' => $g->count(),
        ])->values();

        if ($request->format === 'pdf') {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('laporanpersediaan.pembelian-pdf', compact(
                'data', 'totalNilai', 'totalTransaksi', 'request'
            ));
            return $pdf->download('laporan-pembelian-' . now()->format('Ymd') . '.pdf');
        }

        if ($request->format === 'excel') {
            return $this->exportExcelPembelian($data, $request);
        }

        return view('laporanpersediaan.pembelian', compact(
            'data', 'suppliers', 'gudangs', 'divisis', 'kategoris',
            'totalNilai', 'totalTransaksi',
            'totalCod', 'totalTermin', 'totalDp', 'belumDicatat',
            'bySupplier', 'request'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN POSISI STOK GUDANG
    |--------------------------------------------------------------------------
    */
    public function stokGudang(Request $request)
    {
        $user = auth()->user();
        $roleName = $user->role->nama ?? '';

        // Auto filter warehouse based on role
        $gGaharuId = MasterGudang::where('nama', 'like', '%Gaharu%')->first()?->id ?? 3;
        $gKejinggaId = MasterGudang::where('nama', 'like', '%KeJingga%')->first()?->id ?? 5;
        $gUtamaId = MasterGudang::getGudangUtamaId();

        if ($roleName === 'Kepala Outlet Kejingga') {
            $request->merge(['gudang_id' => $gKejinggaId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gKejinggaId)->get();
        } elseif ($roleName === 'Kepala Outlet Gaharu') {
            $request->merge(['gudang_id' => $gGaharuId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gGaharuId)->get();
        } elseif ($roleName === 'Kepala Gudang') {
            $request->merge(['gudang_id' => $gUtamaId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gUtamaId)->get();
        } else {
            $gudangs = MasterGudang::with('divisi')->orderBy('nama')->get();
        }
        $kategoris = DB::table('kategori')->orderBy('nama')->get();

        $query = StokGudang::with(['barang.kategori', 'gudang', 'divisi'])
            ->join('master_barang', 'stok_gudang.barang_id', '=', 'master_barang.id')
            ->join('master_gudang', 'stok_gudang.gudang_id', '=', 'master_gudang.id')
            ->leftJoin('gudang_divisi', 'stok_gudang.divisi_id', '=', 'gudang_divisi.id')
            ->select(
                'stok_gudang.*',
                'master_barang.nama as nama_barang',
                'master_barang.kode_barang',
                'master_barang.satuan',
                'master_barang.satuan_pembelian',
                'master_barang.konversi_pembelian',
                'master_barang.is_bahan_baku',
                'master_barang.is_bahan_setengah_jadi',
                'master_barang.is_barang_jadi',
                'master_barang.is_operational',
                'master_barang.hpp_referensi',
                'master_barang.harga_jual_pos',
                'master_barang.harga_jual_b2b',
                'master_gudang.nama as nama_gudang',
                'gudang_divisi.nama as nama_divisi',
                'master_barang.minimum_stock',
                'master_barang.minimum_stock_ck',
                'master_barang.minimum_stock_kejingga',
                'master_barang.minimum_stock_gaharu'
            )
            ->orderBy('master_barang.nama');

        if ($request->filled('gudang_id')) {
            $query->where('stok_gudang.gudang_id', $request->gudang_id);
        }
        if ($request->filled('divisi_id')) {
            $query->where('stok_gudang.divisi_id', $request->divisi_id);
        }
        if ($request->filled('kategori_id')) {
            $query->where('master_barang.kategori_id', $request->kategori_id);
        }
        if ($request->filled('jenis_utama')) {
            $kolom = match($request->jenis_utama) {
                'bahan_baku'          => 'master_barang.is_bahan_baku',
                'bahan_setengah_jadi' => 'master_barang.is_bahan_setengah_jadi',
                'barang_jadi'         => 'master_barang.is_barang_jadi',
                'operational'         => 'master_barang.is_operational',
                default               => null,
            };
            if ($kolom) {
                $query->where($kolom, true);
            }
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('master_barang.nama', 'like', "%{$search}%")
                  ->orWhere('master_barang.kode_barang', 'like', "%{$search}%");
            });
        }

        // --- MENGAMBIL DATA UTAMA (TABEL) ---
        $data = $query->get();

        // 1. FILTER TANGGAL (POSISI STOK HISTORIS PER TANGGAL)
        $targetDate = $request->tanggal ?? $request->sampai ?? $request->dari;
        if (!empty($targetDate)) {
            $cutoff = date('Y-m-d', strtotime($targetDate)) . ' 23:59:59';
            if ($cutoff < date('Y-m-d 23:59:59')) {
                $inAfterCutoff = DB::table('transaksi_stok')
                    ->where('tipe', 'masuk')
                    ->where('tanggal', '>', $cutoff)
                    ->select(
                        'barang_id',
                        'gudang_tujuan_id as gudang_id',
                        DB::raw('COALESCE(divisi_tujuan_id, 0) as divisi_id'),
                        DB::raw('SUM(qty) as total_qty')
                    )
                    ->groupBy('barang_id', 'gudang_tujuan_id', DB::raw('COALESCE(divisi_tujuan_id, 0)'))
                    ->get()
                    ->keyBy(fn($item) => "{$item->barang_id}_{$item->gudang_id}_{$item->divisi_id}");

                $outAfterCutoff = DB::table('transaksi_stok')
                    ->where('tipe', 'keluar')
                    ->where('tanggal', '>', $cutoff)
                    ->select(
                        'barang_id',
                        'gudang_asal_id as gudang_id',
                        DB::raw('COALESCE(divisi_asal_id, 0) as divisi_id'),
                        DB::raw('SUM(qty) as total_qty')
                    )
                    ->groupBy('barang_id', 'gudang_asal_id', DB::raw('COALESCE(divisi_asal_id, 0)'))
                    ->get()
                    ->keyBy(fn($item) => "{$item->barang_id}_{$item->gudang_id}_{$item->divisi_id}");

                foreach ($data as $row) {
                    $key = "{$row->barang_id}_{$row->gudang_id}_" . ($row->divisi_id ?: 0);
                    $inQty = (float) ($inAfterCutoff[$key]->total_qty ?? 0);
                    $outQty = (float) ($outAfterCutoff[$key]->total_qty ?? 0);
                    $row->jumlah = (float)$row->jumlah - $inQty + $outQty;
                }
            }
        }

        // 2. HITUNG HARGA SATUAN DAN TOTAL HARGA PERSERDIAAN
        $barangIds = $data->pluck('barang_id')->unique()->filter()->values();
        $latestBatchPrices = collect();
        if ($barangIds->isNotEmpty()) {
            $latestBatchPrices = DB::table('stok_gudang_batch as sgb')
                ->join(DB::raw('(SELECT barang_id, MAX(id) as max_id FROM stok_gudang_batch WHERE harga_per_qty > 0 GROUP BY barang_id) as latest'), function($join) {
                    $join->on('sgb.id', '=', 'latest.max_id');
                })
                ->whereIn('sgb.barang_id', $barangIds)
                ->pluck('sgb.harga_per_qty', 'sgb.barang_id');
        }

        foreach ($data as $row) {
            $hppRef = (float) ($row->hpp_referensi ?? 0);
            $batchPrice = (float) ($latestBatchPrices[$row->barang_id] ?? 0);

            if ($batchPrice > 0) {
                if ($hppRef > 0 && $batchPrice > ($hppRef * 20)) {
                    $hargaSatuan = $hppRef;
                } else {
                    $hargaSatuan = $batchPrice;
                }
            } elseif ($hppRef > 0) {
                $hargaSatuan = $hppRef;
            } elseif ((float)($row->harga_jual_pos ?? 0) > 0) {
                $hargaSatuan = (float) $row->harga_jual_pos;
            } elseif ((float)($row->harga_jual_b2b ?? 0) > 0) {
                $hargaSatuan = (float) $row->harga_jual_b2b;
            } else {
                $hargaSatuan = 0.0;
            }

            $row->harga_satuan = $hargaSatuan;
            $row->total_harga = round((float)$row->jumlah * $hargaSatuan, 2);
        }

        $totalItem = $data->count();
        $totalNilaiStok = (float) $data->where('jumlah', '>', 0)->sum('total_harga');

        // --- MENGAMBIL 5 DATA STOK KRITIS ---
        $stokKritis = $data->filter(function($row) {
            $minStock = $row->minimum_stock;
            if ($row->is_bahan_setengah_jadi) {
                $gudangName = strtolower($row->nama_gudang ?? '');
                if (str_contains($gudangName, 'central kitchen')) {
                    $minStock = $row->minimum_stock_ck;
                } elseif (str_contains($gudangName, 'kejingga')) {
                    $minStock = $row->minimum_stock_kejingga;
                } elseif (str_contains($gudangName, 'gaharu')) {
                    $minStock = $row->minimum_stock_gaharu;
                }
            }
            return $minStock !== null && $row->jumlah <= $minStock;
        })->take(5);

        if ($request->format === 'pdf') {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('laporanpersediaan.stock-gudang-pdf', compact('data', 'request', 'totalItem', 'totalNilaiStok'));
            return $pdf->download('laporan-stock-gudang-' . now()->format('Ymd') . '.pdf');
        }

        if ($request->format === 'excel') {
            return $this->exportExcelStok($data, $request);
        }

        $hasPurchaseAccess = in_array($roleName, ['Kepala Outlet Gaharu', 'Kepala Gudang', 'Direktur Keuangan', 'Super Admin', 'Administrator']);

        return view('laporanpersediaan.stock-gudang', compact(
            'data', 'gudangs', 'kategoris',
            'totalItem', 'totalNilaiStok', 'stokKritis',
            'request', 'hasPurchaseAccess'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN PENGELUARAN BAHAN BAKU
    |--------------------------------------------------------------------------
    */
    public function pengeluaranBahanBaku(Request $request)
    {
        $user = auth()->user();
        $roleName = $user->role->nama ?? '';

        // Auto filter warehouse based on role
        if ($roleName === 'Kepala Outlet Kejingga') {
            $request->merge(['gudang_id' => 4]);
        } elseif ($roleName === 'Kepala Outlet Gaharu') {
            $request->merge(['gudang_id' => 2]);
        } elseif ($roleName === 'Kepala Gudang') {
            $request->merge(['gudang_id' => 1]);
        }

        if ($roleName === 'Kepala Outlet Kejingga') {
            $gudangs = MasterGudang::with('divisi')->where('id', 4)->get();
        } elseif ($roleName === 'Kepala Outlet Gaharu') {
            $gudangs = MasterGudang::with('divisi')->where('id', 2)->get();
        } elseif ($roleName === 'Kepala Gudang') {
            $gudangs = MasterGudang::with('divisi')->where('id', 1)->get();
        } else {
            $gudangs = MasterGudang::with('divisi')->orderBy('nama')->get();
        }

        $query = PengeluaranBahanBaku::with(['gudang', 'divisi', 'details.barang'])
            ->orderBy('tanggal', 'desc');

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }
        if ($request->filled('gudang_id')) {
            $query->where('gudang_id', $request->gudang_id);
        }
        if ($request->filled('divisi_id')) {
            $query->where('divisi_id', $request->divisi_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis_pengeluaran')) {
            if ($request->jenis_pengeluaran === 'wasted') {
                $query->where(function ($q) {
                    $q->where('jenis_pengeluaran', 'wasted')
                      ->orWhere('kode_pengeluaran', 'like', 'PBK-WST-%');
                });
            } elseif ($request->jenis_pengeluaran === 'transfer') {
                $query->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->whereNull('jenis_pengeluaran')
                          ->orWhere('jenis_pengeluaran', 'transfer');
                    })
                    ->where('kode_pengeluaran', 'not like', 'PBK-SO-%')
                    ->where('kode_pengeluaran', 'not like', 'PBK-WST-%');
                });
            } elseif ($request->jenis_pengeluaran === 'opname') {
                $query->where('kode_pengeluaran', 'like', 'PBK-SO-%');
            }
        }

        $data = $query->get();

        $totalTransaksi = $data->count();
        $totalNilaiHpp  = $data->sum(function($d) {
            $isOpname = ($d->jenis_pengeluaran === 'stock_opname' || str_starts_with($d->kode_pengeluaran, 'PBK-SO-'));
            if ($isOpname) {
                $so = $d->findAssociatedStockOpname();
                if ($so) {
                    $map = [];
                    foreach ($so->details as $sod) $map[$sod->barang_id] = (float)$sod->selisih;
                    $net = 0;
                    foreach ($d->details as $det) {
                        $hpp = (float)($det->hpp_total ?? 0);
                        if (($map[$det->barang_id] ?? 0) > 0) {
                            $net -= $hpp;
                        } else {
                            $net += $hpp;
                        }
                    }
                    return $net;
                }
            }
            return $d->details->sum('hpp_total');
        });
        $totalQty       = $data->sum(fn($d) => $d->details->sum('qty'));
        $totalApproved  = $data->whereIn('status', ['approved', 'disetujui'])->count();

        $wastedData = $data->filter(fn($d) => $d->jenis_pengeluaran === 'wasted' || str_starts_with($d->kode_pengeluaran, 'PBK-WST-'));
        $totalWastedTransaksi = $wastedData->count();
        $totalWastedNilaiHpp  = $wastedData->sum(fn($d) => $d->details->sum('hpp_total'));
        $totalWastedQty       = $wastedData->sum(fn($d) => $d->details->sum('qty'));

        $topBahan = $data->flatMap->details
            ->groupBy('barang_id')
            ->map(fn($g) => [
                'nama'  => $g->first()->barang->nama ?? '-',
                'qty'   => $g->sum('qty'),
                'nilai' => $g->sum('hpp_total'),
            ])
            ->sortByDesc('qty')
            ->take(5)
            ->values();

        if ($request->format === 'pdf') {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('laporanpersediaan.pengeluaran-bahan-baku-pdf', compact('data', 'request'));
            return $pdf->download('laporan-pengeluaran-bb-' . now()->format('Ymd') . '.pdf');
        }

        if ($request->format === 'excel') {
            return $this->exportExcelPengeluaran($data, $request);
        }

        // Siapkan data detail untuk modal JavaScript
        $detailData = $data->mapWithKeys(function ($row) {
            return [$row->id => [
                'kode'    => $row->kode_pengeluaran,
                'tanggal' => \Carbon\Carbon::parse($row->tanggal)->format('d M Y'),
                'gudang'  => $row->gudang->nama ?? '-',
                'divisi'  => $row->divisi->nama ?? '-',
                'status'  => $row->status,
                'total'   => $row->details->sum('hpp_total'),
                'items'   => $row->details->map(function ($d) {
                    return [
                        'nama'   => $d->barang->nama ?? '-',
                        'qty'    => $d->qty,
                        'satuan' => $d->satuan,
                        'hpp'    => $d->hpp_total,
                    ];
                })->values(),
            ]];
        });

        return view('laporanpersediaan.pengeluaran-bahan-baku', compact(
            'data', 'gudangs',
            'totalTransaksi', 'totalNilaiHpp', 'totalQty', 'totalApproved',
            'totalWastedTransaksi', 'totalWastedNilaiHpp', 'totalWastedQty',
            'topBahan', 'detailData', 'request'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN STOCK OPNAME
    |--------------------------------------------------------------------------
    */
    public function stockOpname(Request $request)
    {
        @ini_set('memory_limit', '512M');

        $user = auth()->user();
        $roleName = $user->role->nama ?? '';

        // Auto filter warehouse based on role
        if ($roleName === 'Kepala Outlet Kejingga') {
            $gId = MasterGudang::where('nama', 'like', '%KeJingga%')->first()?->id ?? 4;
            $request->merge(['gudang_id' => $gId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gId)->get();
        } elseif ($roleName === 'Kepala Outlet Gaharu') {
            $gId = MasterGudang::where('nama', 'like', '%Gaharu%')->first()?->id ?? 2;
            $request->merge(['gudang_id' => $gId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gId)->get();
        } elseif ($roleName === 'Kepala Gudang') {
            $gId = MasterGudang::getGudangUtamaId() ?: 1;
            $request->merge(['gudang_id' => $gId]);
            $gudangs = MasterGudang::with('divisi')->where('id', $gId)->get();
        } else {
            $gudangs = MasterGudang::with('divisi')->orderBy('nama')->get();
        }

        $baseQuery = StockOpname::query();

        if ($request->filled('dari')) {
            $baseQuery->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $baseQuery->whereDate('tanggal', '<=', $request->sampai);
        }
        if ($request->filled('gudang_id')) {
            $baseQuery->where('gudang_id', $request->gudang_id);
        }
        if ($request->filled('divisi_id')) {
            $baseQuery->where('divisi_id', $request->divisi_id);
        }
        if ($request->filled('status')) {
            $baseQuery->where('status', $request->status);
        }

        $hanyaSelisih = $request->filled('hanya_selisih') && $request->hanya_selisih == '1';
        if ($hanyaSelisih) {
            $baseQuery->whereHas('details', function ($q) {
                $q->where('selisih', '!=', 0);
            });
        }

        // Hitung statistik ringkasan via SQL agregat langsung (hemat memori PHP & sangat cepat)
        $totalOpname   = (clone $baseQuery)->count();
        $totalApproved = (clone $baseQuery)->where('status', 'approved')->count();

        $matchingOpnameIds   = (clone $baseQuery)->pluck('id');
        $priceMap            = [];
        $totalSelisih        = 0.0;
        $totalNilaiSelisih   = 0.0;
        $totalNominalSistem  = 0.0;
        $totalNominalRiil    = 0.0;
        $totalNominalSelisih = 0.0;

        if ($matchingOpnameIds->isNotEmpty()) {
            $allDetailsQuery = DB::table('stock_opname_detail')
                ->whereIn('stock_opname_id', $matchingOpnameIds);
            if ($hanyaSelisih) {
                $allDetailsQuery->where('selisih', '!=', 0);
            }
            $allDetails = $allDetailsQuery->get();

            $totalSelisih      = (float) $allDetails->sum(fn($d) => abs($d->selisih));
            $totalNilaiSelisih = (float) $allDetails->sum('nilai_selisih');

            $nomTotals = $this->resolveNominalOpnameDetails($allDetails, $priceMap);
            $totalNominalSistem  = $nomTotals['total_nominal_sistem'];
            $totalNominalRiil    = $nomTotals['total_nominal_riil'];
            $totalNominalSelisih = $nomTotals['total_nominal_selisih'];
        }

        if ($request->format === 'pdf') {
            $data = (clone $baseQuery)
                ->with([
                    'gudang',
                    'divisi',
                    'user',
                    'details.barang:id,nama,kode_barang,satuan,satuan_pembelian,konversi_pembelian',
                ])
                ->orderBy('tanggal', 'desc')
                ->get();

            $pdfDetails = $data->pluck('details')->flatten();
            $this->resolveNominalOpnameDetails($pdfDetails, $priceMap);

            $pdf = app('dompdf.wrapper');
            $pdf->loadView('laporanpersediaan.stock-opname-pdf', compact(
                'data', 'request',
                'totalOpname', 'totalApproved', 'totalSelisih', 'totalNilaiSelisih',
                'totalNominalSistem', 'totalNominalRiil', 'totalNominalSelisih'
            ));
            return $pdf->download('laporan-stock-opname-' . now()->format('Ymd') . '.pdf');
        }

        if ($request->format === 'excel') {
            $data = (clone $baseQuery)
                ->with(['gudang', 'divisi', 'details'])
                ->orderBy('tanggal', 'desc')
                ->get();

            return $this->exportExcelOpname($data, $request, $priceMap);
        }

        // Tampilkan data dengan paginasi 10 dokumen per halaman untuk mencegah memory exhausted
        $query = (clone $baseQuery)
            ->with([
                'gudang',
                'divisi',
                'user',
                'details' => function ($q) use ($hanyaSelisih) {
                    if ($hanyaSelisih) {
                        $q->where('selisih', '!=', 0);
                    }
                },
                'details.barang:id,nama,kode_barang,satuan,satuan_pembelian,konversi_pembelian',
            ])
            ->orderBy('tanggal', 'desc');

        $data = $query->paginate(10)->withQueryString();

        $pageDetails = $data->pluck('details')->flatten();
        $this->resolveNominalOpnameDetails($pageDetails, $priceMap);

        return view('laporanpersediaan.stock-opname', compact(
            'data', 'gudangs',
            'totalOpname', 'totalSelisih', 'totalNilaiSelisih', 'totalApproved',
            'totalNominalSistem', 'totalNominalRiil', 'totalNominalSelisih',
            'request'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT EXCEL (CSV)
    |--------------------------------------------------------------------------
    */
    private function exportExcelPembelian($data, $request)
    {
        $filename = 'laporan-pembelian-' . now()->format('Ymd') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['Kode', 'Tanggal', 'Supplier', 'Outlet / Gudang', 'Divisi', 'Total', 'Metode Bayar', 'Jatuh Tempo', 'Status Lunas', 'Tanggal Pelunasan', 'Dicatat Pada']);
            foreach ($data as $row) {
                $statusLunas = $row->is_lunas ? 'Lunas' : 'Belum Lunas';
                $tglPelunasan = $row->is_lunas && $row->lunas_at 
                    ? Carbon::parse($row->lunas_at)->format('d/m/Y') 
                    : ($row->tanggal_pelunasan ? Carbon::parse($row->tanggal_pelunasan)->format('d/m/Y') : '-');

                fputcsv($f, [
                    $row->kode_pembelian,
                    Carbon::parse($row->tanggal)->format('d/m/Y'),
                    $row->supplier->nama ?? '-',
                    $row->gudang->nama ?? '-',
                    $row->divisi->nama ?? '-',
                    $row->total,
                    strtoupper($row->metode_pembayaran ?? 'Belum dicatat'),
                    ($row->tanggal_jatuh_tempo ?? $row->tanggal_pelunasan) ? Carbon::parse($row->tanggal_jatuh_tempo ?? $row->tanggal_pelunasan)->format('d/m/Y') : '-',
                    $statusLunas,
                    $tglPelunasan,
                    $row->dicatat_pada ? Carbon::parse($row->dicatat_pada)->format('d/m/Y H:i:s') : '-',
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportExcelStok($data, $request)
    {
        $filename = 'laporan-stock-gudang-' . now()->format('Ymd') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['Kode Barang', 'Nama Barang', 'Jenis', 'Satuan', 'Gudang', 'Divisi', 'Stok Utama', 'Harga Satuan', 'Total Harga', 'Satuan Pembelian', 'Faktor Konversi', 'Stok Konversi', 'Status']);
            foreach ($data as $row) {
                $jenis  = $row->is_bahan_baku  ? 'Bahan Baku'
                        : ($row->is_bahan_setengah_jadi ? 'Bahan Setengah Jadi'
                        : ($row->is_barang_jadi ? 'Barang Jadi'
                        : ($row->is_operational ? 'Operational' : '-')));
                $status = $row->jumlah == 0 ? 'Habis' : 'Tersedia';
                $konversi = (float) ($row->konversi_pembelian ?? 1);
                $hasKonversi = !empty($row->satuan_pembelian) && $konversi > 1;
                $stokKonv = $hasKonversi ? ($row->jumlah / $konversi) : '-';

                fputcsv($f, [
                    $row->kode_barang,
                    $row->nama_barang,
                    $jenis,
                    $row->satuan,
                    $row->nama_gudang,
                    $row->nama_divisi ?? '-',
                    $row->jumlah,
                    $row->harga_satuan ?? 0,
                    $row->total_harga ?? 0,
                    $row->satuan_pembelian ?? '-',
                    $hasKonversi ? $konversi : '-',
                    $stokKonv,
                    $status,
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportExcelPengeluaran($data, $request)
    {
        $filename = 'laporan-pengeluaran-bb-' . now()->format('Ymd') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['Kode', 'Tanggal', 'Gudang', 'Status', 'Total HPP', 'Keterangan']);
            foreach ($data as $row) {
                fputcsv($f, [
                    $row->kode_pengeluaran,
                    Carbon::parse($row->tanggal)->format('d/m/Y'),
                    $row->gudang->nama ?? '-',
                    ucfirst($row->status),
                    $row->details->sum('hpp_total'),
                    $row->keterangan ?? '-',
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportExcelOpname($data, $request, array &$priceMap = [])
    {
        @ini_set('memory_limit', '512M');
        $filename = 'laporan-stock-opname-' . now()->format('Ymd') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $allDetails = $data->pluck('details')->flatten();
        $this->resolveNominalOpnameDetails($allDetails, $priceMap);

        $callback = function () use ($data) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, [
                'Kode Opname',
                'Tanggal',
                'Gudang',
                'Divisi',
                'Status',
                'Total Item',
                'Total Selisih Qty',
                'Total Nominal Sistem (Rp)',
                'Total Nominal Riil (Rp)',
                'Nominal Selisih (Rp)',
            ]);

            $grandNomSistem = 0;
            $grandNomRiil = 0;
            $grandNomSelisih = 0;

            foreach ($data as $row) {
                $nomSistem  = (float) $row->details->sum('nominal_sistem');
                $nomRiil    = (float) $row->details->sum('nominal_fisik');
                $nomSelisih = (float) $row->details->sum('nominal_selisih');

                $grandNomSistem  += $nomSistem;
                $grandNomRiil    += $nomRiil;
                $grandNomSelisih += $nomSelisih;

                fputcsv($f, [
                    $row->kode_opname,
                    Carbon::parse($row->tanggal)->format('d/m/Y'),
                    $row->gudang->nama ?? '-',
                    $row->divisi->nama ?? '-',
                    ucfirst($row->status),
                    $row->details->count(),
                    $row->details->sum(fn($d) => abs($d->selisih)),
                    $nomSistem,
                    $nomRiil,
                    $nomSelisih,
                ]);
            }

            fputcsv($f, [
                'TOTAL',
                '',
                '',
                '',
                '',
                $data->sum(fn($r) => $r->details->count()),
                $data->sum(fn($r) => $r->details->sum(fn($d) => abs($d->selisih))),
                $grandNomSistem,
                $grandNomRiil,
                $grandNomSelisih,
            ]);

            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Hitung harga satuan dan total nominal (sistem, riil, selisih) untuk stock opname details
     */
    private function resolveNominalOpnameDetails($details, array &$priceMap = []): array
    {
        $neededBarangIds = [];
        foreach ($details as $d) {
            $hasHargaInput  = !empty($d->harga_satuan) && (float)$d->harga_satuan > 0;
            $hasSelisihNilai = (float)$d->selisih != 0 && (float)$d->nilai_selisih > 0;
            if (!$hasHargaInput && !$hasSelisihNilai && !isset($priceMap[$d->barang_id])) {
                $neededBarangIds[$d->barang_id] = $d->barang_id;
            }
        }

        if (!empty($neededBarangIds)) {
            $batchPrices = DB::table('stok_gudang_batch as sgb')
                ->join(DB::raw('(SELECT barang_id, MAX(id) as max_id FROM stok_gudang_batch WHERE harga_per_qty > 0 GROUP BY barang_id) as latest'), function($join) {
                    $join->on('sgb.id', '=', 'latest.max_id');
                })
                ->whereIn('sgb.barang_id', $neededBarangIds)
                ->pluck('sgb.harga_per_qty', 'sgb.barang_id');

            $masterBarangs = DB::table('master_barang')
                ->whereIn('id', $neededBarangIds)
                ->select('id', 'hpp_referensi', 'harga_satuan_terkecil', 'harga_jual_pos', 'harga_jual_b2b', 'is_bahan_setengah_jadi')
                ->get()
                ->keyBy('id');

            $fifoService = null;
            foreach ($neededBarangIds as $bId) {
                $bPrice = (float) ($batchPrices[$bId] ?? 0);
                $mb     = $masterBarangs[$bId] ?? null;
                $hppRef = (float) ($mb->hpp_referensi ?? 0);

                if ($bPrice > 0 && $hppRef > 0 && $bPrice > ($hppRef * 20)) {
                    $price = $hppRef;
                } elseif ($bPrice > 0) {
                    $price = $bPrice;
                } elseif ($hppRef > 0) {
                    $price = $hppRef;
                } elseif ($mb && (float)($mb->harga_satuan_terkecil ?? 0) > 0) {
                    $price = (float) $mb->harga_satuan_terkecil;
                } else {
                    if (!$fifoService) {
                        $fifoService = app(\App\Services\FifoService::class);
                    }
                    $price = (float) $fifoService->getHargaTerakhirBahan((int)$bId);
                }

                $priceMap[$bId] = max(0.0, (float)$price);
            }
        }

        $totSistem  = 0.0;
        $totRiil    = 0.0;
        $totSelisih = 0.0;

        foreach ($details as $d) {
            $selisih      = (float) $d->selisih;
            $nilaiSelisih = (float) $d->nilai_selisih;
            $stokSistem   = (float) $d->stok_sistem;
            $stokFisik    = (float) $d->stok_fisik;

            if (!empty($d->harga_satuan) && (float)$d->harga_satuan > 0) {
                $unitPrice = (float) $d->harga_satuan;
            } elseif ($selisih != 0 && $nilaiSelisih > 0) {
                $unitPrice = abs($nilaiSelisih / $selisih);
            } else {
                $unitPrice = (float) ($priceMap[$d->barang_id] ?? 0);
            }

            $nomSistem  = round($stokSistem * $unitPrice, 2);
            $nomRiil    = round($stokFisik * $unitPrice, 2);
            $nomSelisih = round(($stokFisik - $stokSistem) * $unitPrice, 2);

            $d->unit_price      = $unitPrice;
            $d->nominal_sistem  = $nomSistem;
            $d->nominal_fisik   = $nomRiil;
            $d->nominal_selisih = $nomSelisih;

            $totSistem  += $nomSistem;
            $totRiil    += $nomRiil;
            $totSelisih += $nomSelisih;
        }

        return [
            'total_nominal_sistem'  => $totSistem,
            'total_nominal_riil'    => $totRiil,
            'total_nominal_selisih' => $totSelisih,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN WASTED / PEMBOROSAN BAHAN BAKU
    |--------------------------------------------------------------------------
    */
    public function wasted(Request $request)
    {
        $roleName = auth()->user()->role->nama ?? '';

        $dari   = $request->filled('dari') ? $request->dari : date('Y-m-01');
        $sampai = $request->filled('sampai') ? $request->sampai : date('Y-m-d');

        // Master dropdowns
        $gudangs   = MasterGudang::with('divisi')->orderBy('nama')->get();
        $divisis   = \App\Models\GudangDivisi::with('gudang')->orderBy('nama')->get();
        $kategoris = \App\Models\Kategori::orderBy('nama')->get();

        $gudangId   = $request->gudang_id;
        $divisiId   = $request->divisi_id;
        $kategoriId = $request->kategori_id;
        $search     = $request->search;
        $status     = $request->filled('status') ? $request->status : 'approved'; // default approved

        // 1. Query Dokumen PBK Wasted
        $wastedQuery = PengeluaranBahanBaku::where(function($q) {
                $q->where('jenis_pengeluaran', 'wasted')
                  ->orWhere('kode_pengeluaran', 'like', 'PBK-WST-%');
            })
            ->whereBetween('tanggal', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->with(['gudang', 'divisi', 'details.barang.kategori']);

        if ($status !== 'all') {
            if ($status === 'draft') {
                $wastedQuery->where('status', 'draft');
            } else {
                $wastedQuery->whereIn('status', ['approved', 'disetujui']);
            }
        }

        if ($gudangId) {
            $wastedQuery->where('gudang_id', $gudangId);
        }
        if ($divisiId) {
            $wastedQuery->where('divisi_id', $divisiId);
        }

        $wastedDocs = $wastedQuery->get();

        // 2. Agregasi Wasted per Barang
        $itemsMap = [];
        foreach ($wastedDocs as $doc) {
            $lokasiNama = ($doc->gudang->nama ?? 'Tanpa Gudang') . ($doc->divisi ? ' - ' . $doc->divisi->nama : '');
            
            foreach ($doc->details as $d) {
                $b = $d->barang;
                if (!$b) continue;

                // Filter kategori jika ada
                if ($kategoriId && $b->kategori_id != $kategoriId) {
                    continue;
                }

                // Filter search jika ada
                if ($search) {
                    $sLower = strtolower($search);
                    $matchName = str_contains(strtolower($b->nama ?? ''), $sLower);
                    $matchCode = str_contains(strtolower($b->kode_barang ?? ''), $sLower);
                    if (!$matchName && !$matchCode) {
                        continue;
                    }
                }

                $bId = $b->id;
                if (!isset($itemsMap[$bId])) {
                    $itemsMap[$bId] = [
                        'barang_id'              => $bId,
                        'kode_barang'            => $b->kode_barang ?? '-',
                        'nama_barang'            => $b->nama ?? 'Unknown',
                        'kategori'               => $b->kategori->nama ?? '-',
                        'is_bahan_setengah_jadi' => (bool) ($b->is_bahan_setengah_jadi ?? false),
                        'satuan'                 => $b->satuan ?: 'pcs',
                        'satuan_pembelian'       => $b->satuan_pembelian ?: $b->satuan,
                        'konversi_pembelian'     => (float)($b->konversi_pembelian ?: 1),
                        'total_qty_wasted'       => 0,
                        'total_nominal_wasted'   => 0,
                        'alokasi'                => [],
                        'transaksi_list'         => [],
                    ];
                }

                $qty = (float) $d->qty;
                $nominal = (float) ($d->hpp_total ?: ($d->total_harga ?: ($qty * (float) $d->harga_satuan)));

                if ($nominal <= 0 && $qty > 0) {
                    // Fallback jika nominal wasted belum terhitung di PBK detail
                    $fallbackPrice = (float) ($b->hpp_referensi ?: 0);
                    if ($fallbackPrice <= 0 && $b->is_bahan_setengah_jadi) {
                        $fallbackPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                    }
                    if ($fallbackPrice <= 0) {
                        $fallbackPrice = (float) (DB::table('stok_gudang_batch')
                            ->where('barang_id', $bId)
                            ->where('harga_per_qty', '>', 0)
                            ->orderBy('id', 'desc')
                            ->value('harga_per_qty') ?: 0);
                    }
                    $nominal = $qty * $fallbackPrice;
                }

                $itemsMap[$bId]['total_qty_wasted'] += $qty;
                $itemsMap[$bId]['total_nominal_wasted'] += $nominal;

                // Alokasi per lokasi (Gudang / Divisi)
                if (!isset($itemsMap[$bId]['alokasi'][$lokasiNama])) {
                    $itemsMap[$bId]['alokasi'][$lokasiNama] = [
                        'lokasi'    => $lokasiNama,
                        'gudang_id' => $doc->gudang_id,
                        'divisi_id' => $doc->divisi_id,
                        'qty'       => 0,
                        'nominal'   => 0,
                        'count'     => 0,
                    ];
                }
                $itemsMap[$bId]['alokasi'][$lokasiNama]['qty'] += $qty;
                $itemsMap[$bId]['alokasi'][$lokasiNama]['nominal'] += $nominal;
                $itemsMap[$bId]['alokasi'][$lokasiNama]['count']++;

                // Simpan transaksi untuk rincian modal
                $itemsMap[$bId]['transaksi_list'][] = [
                    'kode'         => $doc->kode_pengeluaran,
                    'tanggal'      => Carbon::parse($doc->tanggal)->format('d/m/Y H:i'),
                    'lokasi'       => $lokasiNama,
                    'qty'          => $qty,
                    'harga_satuan' => (float) ($d->harga_satuan ?: ($qty > 0 ? $nominal / $qty : 0)),
                    'nominal'      => $nominal,
                    'keterangan'   => $doc->keterangan ?: '-',
                ];
            }
        }

        // 3. Ambil data Pembelian untuk barang-barang ini
        $barangIds = array_keys($itemsMap);
        
        $pembelianAgg = [];
        foreach ($barangIds as $bId) {
            $pembelianAgg[$bId] = [
                'qty'     => 0,
                'nominal' => 0,
            ];
        }

        // 3a. Pembelian Eksternal (Supplier) melalui tabel pembelian & pembelian_detail
        $pembelianQuery = DB::table('pembelian_detail as pd')
            ->join('pembelian as p', 'p.id', '=', 'pd.pembelian_id')
            ->whereBetween('p.tanggal', [$dari . ' 00:00:00', $sampai . ' 23:59:59']);

        if (!empty($barangIds)) {
            $pembelianQuery->whereIn('pd.barang_id', $barangIds);
        }

        $pembelianRows = $pembelianQuery->select(
            'pd.barang_id',
            'pd.qty',
            'pd.konversi_pembelian',
            'pd.harga',
            'pd.harga_per_qty'
        )->get();

        foreach ($pembelianRows as $pr) {
            $bId = $pr->barang_id;
            if (!isset($pembelianAgg[$bId])) {
                $pembelianAgg[$bId] = ['qty' => 0, 'nominal' => 0];
            }
            $konv = (float) ($pr->konversi_pembelian ?: 1);
            $qtyDasar = (float) $pr->qty * $konv;
            $nom = (float) ($pr->harga ?: ($pr->qty * $pr->harga_per_qty));

            $pembelianAgg[$bId]['qty'] += $qtyDasar;
            $pembelianAgg[$bId]['nominal'] += $nom;
        }

        // 3b. Pengadaan / Pembelian dari Central Kitchen (CK Transfers & Orders)
        try {
            \App\Http\Controllers\StokGudangController::autoHealApprovedCkProductionTransfers();
        } catch (\Throwable $e) {
            // Silently continue
        }

        $gudangCkId = DB::table('master_gudang')
            ->where(function($q) {
                $q->where('kategori', 'Produksi')
                  ->orWhere('nama', 'like', '%Central Kitchen%');
            })
            ->value('id');

        // Ambil transaksi stok masuk dari Central Kitchen (transfer_ck dan pengiriman)
        $ckQuery = DB::table('transaksi_stok as ts')
            ->where('ts.tipe', 'masuk')
            ->whereIn('ts.source_type', ['transfer_ck', 'pengiriman'])
            ->whereBetween('ts.tanggal', [$dari . ' 00:00:00', $sampai . ' 23:59:59']);

        if (!empty($barangIds)) {
            $ckQuery->whereIn('ts.barang_id', $barangIds);
        }

        if ($gudangId) {
            $ckQuery->where('ts.gudang_tujuan_id', $gudangId);
        } elseif ($gudangCkId) {
            $ckQuery->where('ts.gudang_tujuan_id', '!=', $gudangCkId);
        }

        if ($divisiId) {
            $ckQuery->where('ts.divisi_tujuan_id', $divisiId);
        }

        $ckTransfers = $ckQuery->select(
            'ts.id',
            'ts.barang_id',
            'ts.qty',
            'ts.total_harga',
            'ts.source_id',
            'ts.source_type',
            'ts.gudang_tujuan_id'
        )->get();

        // Cari harga B2B per customer / outlet jika relevan
        $b2bPrices = [];
        if ($gudangId) {
            $outletName = DB::table('master_gudang')->where('id', $gudangId)->value('nama') ?? '';
            $custKeyword = str_contains(strtolower($outletName), 'kejingga') ? 'kejingga' : (str_contains(strtolower($outletName), 'gaharu') ? 'gaharu' : null);
            if ($custKeyword) {
                $matchedCustIds = DB::table('customers')->where('nama', 'like', "%{$custKeyword}%")->pluck('id')->toArray();
                if (!empty($matchedCustIds)) {
                    $b2bPrices = DB::table('harga_barang_b2b')
                        ->whereIn('customer_id', $matchedCustIds)
                        ->whereIn('barang_id', $barangIds)
                        ->where('harga_b2b', '>', 0)
                        ->pluck('harga_b2b', 'barang_id')
                        ->toArray();
                }
            }
        }

        foreach ($ckTransfers as $ct) {
            $bId = $ct->barang_id;
            $qty = (float) $ct->qty;
            if ($qty <= 0) continue;

            $nom = (float) $ct->total_harga;

            // Jika total_harga pada transfer_ck belum terisi / 0, tentukan harga beli dari CK
            if ($nom <= 0) {
                $unitPrice = (float) ($b2bPrices[$bId] ?? 0);

                if ($unitPrice <= 0) {
                    $unitPrice = (float) (DB::table('stok_gudang_batch')
                        ->where('barang_id', $bId)
                        ->where(function($q) {
                            $q->where('batch_number', 'like', 'TRANSFER-CK-%')
                              ->orWhere('batch_number', 'like', 'CK-%');
                        })
                        ->where('harga_per_qty', '>', 0)
                        ->orderBy('id', 'desc')
                        ->value('harga_per_qty') ?: 0);
                }

                if ($unitPrice <= 0) {
                    $itemMaster = MasterBarang::withoutGlobalScopes()->find($bId);
                    $unitPrice = (float) ($itemMaster->hpp_referensi ?: 0);
                    if ($unitPrice <= 0 && ($itemMaster->is_bahan_setengah_jadi ?? false)) {
                        $unitPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                    }
                }

                $nom = $qty * $unitPrice;
            }

            if (!isset($pembelianAgg[$bId])) {
                $pembelianAgg[$bId] = ['qty' => 0, 'nominal' => 0];
            }

            $pembelianAgg[$bId]['qty'] += $qty;
            $pembelianAgg[$bId]['nominal'] += $nom;
        }

        // 3c. Fallback untuk pesanan Central Kitchen & batch jika belum tercatat di transaksi_stok
        foreach ($barangIds as $bId) {
            if (($pembelianAgg[$bId]['qty'] ?? 0) > 0) continue;

            $itemMaster = MasterBarang::withoutGlobalScopes()->find($bId);
            $isBsj = $itemMaster ? (bool)$itemMaster->is_bahan_setengah_jadi : false;

            // Query pesanan CK untuk barang ini pada rentang tanggal
            $pesananCkQuery = DB::table('pesanan_detail as pd')
                ->join('pesanan as p', 'p.id', '=', 'pd.pesanan_id')
                ->where('p.tipe_pesanan', 'central_kitchen')
                ->where('pd.produk_id', $bId)
                ->whereBetween('p.tanggal', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
                ->where(function($q) {
                    $q->whereNotIn('p.status_pesanan', ['batal', 'cancelled', 'rejected'])
                      ->orWhereNull('p.status_pesanan');
                });

            if ($gudangId) {
                $pesananCkQuery->where(function($q) use ($gudangId) {
                    $q->where('p.gudang_id', $gudangId)
                      ->orWhereNull('p.gudang_id');
                });
            }

            $pesananCkRows = $pesananCkQuery->select(
                'pd.qty',
                'pd.harga',
                'pd.subtotal'
            )->get();

            foreach ($pesananCkRows as $pcr) {
                $qty = (float) $pcr->qty;
                if ($qty <= 0) continue;

                $nom = (float) ($pcr->subtotal ?: ($qty * (float) $pcr->harga));
                if ($nom <= 0) {
                    $unitPrice = (float) ($b2bPrices[$bId] ?? 0);
                    if ($unitPrice <= 0) {
                        $unitPrice = (float) ($itemMaster->hpp_referensi ?: 0);
                    }
                    if ($unitPrice <= 0 && $isBsj) {
                        $unitPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                    }
                    if ($unitPrice <= 0) {
                        $unitPrice = (float) (DB::table('stok_gudang_batch')
                            ->where('barang_id', $bId)
                            ->where('harga_per_qty', '>', 0)
                            ->orderBy('id', 'desc')
                            ->value('harga_per_qty') ?: 0);
                    }
                    $nom = $qty * $unitPrice;
                }

                $pembelianAgg[$bId]['qty'] += $qty;
                $pembelianAgg[$bId]['nominal'] += $nom;
            }

            // 3d. Fallback batch CK jika ada batch yang dibuat pada periode ini
            if (($pembelianAgg[$bId]['qty'] ?? 0) <= 0) {
                $batchCkQuery = DB::table('stok_gudang_batch')
                    ->where('barang_id', $bId)
                    ->where(function($q) {
                        $q->where('batch_number', 'like', 'TRANSFER-CK-%')
                          ->orWhere('batch_number', 'like', 'CK-%')
                          ->orWhere('batch_number', 'like', 'PRODUKSI-%');
                    })
                    ->whereBetween('created_at', [$dari . ' 00:00:00', $sampai . ' 23:59:59']);

                if ($gudangId) {
                    $batchCkQuery->where('gudang_id', $gudangId);
                }

                $batchRows = $batchCkQuery->select('qty_masuk', 'harga_per_qty')->get();
                foreach ($batchRows as $br) {
                    $bQty = (float) $br->qty_masuk;
                    if ($bQty <= 0) continue;

                    $bPrice = (float) $br->harga_per_qty;
                    if ($bPrice <= 0) {
                        $bPrice = (float) ($b2bPrices[$bId] ?? 0);
                    }
                    if ($bPrice <= 0) {
                        $bPrice = (float) ($itemMaster->hpp_referensi ?: 0);
                    }
                    if ($bPrice <= 0 && $isBsj) {
                        $bPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                    }
                    $pembelianAgg[$bId]['qty'] += $bQty;
                    $pembelianAgg[$bId]['nominal'] += ($bQty * $bPrice);
                }
            }

            // 3e. Khusus Bahan Setengah Jadi (BSJ): Jika pada periode ini tidak ada pengiriman baru,
            // namun barang terbuang (wasted) dari stok CK sebelumnya, ambil data pembelian / batch CK terakhir
            if ($isBsj && ($pembelianAgg[$bId]['qty'] ?? 0) <= 0) {
                $lastCkTransfer = DB::table('transaksi_stok')
                    ->where('barang_id', $bId)
                    ->where('tipe', 'masuk')
                    ->whereIn('source_type', ['transfer_ck', 'pengiriman'])
                    ->where('tanggal', '<=', $sampai . ' 23:59:59')
                    ->when($gudangId, fn($q) => $q->where('gudang_tujuan_id', $gudangId))
                    ->orderBy('tanggal', 'desc')
                    ->first();

                if ($lastCkTransfer && (float)$lastCkTransfer->qty > 0) {
                    $lastQty = (float) $lastCkTransfer->qty;
                    $lastNom = (float) $lastCkTransfer->total_harga;
                    if ($lastNom <= 0) {
                        $uPrice = (float) ($b2bPrices[$bId] ?? 0);
                        if ($uPrice <= 0) $uPrice = (float) ($itemMaster->hpp_referensi ?: 0);
                        if ($uPrice <= 0) $uPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                        $lastNom = $lastQty * $uPrice;
                    }
                    $pembelianAgg[$bId]['qty'] += $lastQty;
                    $pembelianAgg[$bId]['nominal'] += $lastNom;
                } else {
                    $lastBatch = DB::table('stok_gudang_batch')
                        ->where('barang_id', $bId)
                        ->where(function($q) {
                            $q->where('batch_number', 'like', 'TRANSFER-CK-%')
                              ->orWhere('batch_number', 'like', 'CK-%')
                              ->orWhere('batch_number', 'like', 'PRODUKSI-%');
                        })
                        ->where('created_at', '<=', $sampai . ' 23:59:59')
                        ->when($gudangId, fn($q) => $q->where('gudang_id', $gudangId))
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($lastBatch && (float)$lastBatch->qty_masuk > 0) {
                        $bQty = (float) $lastBatch->qty_masuk;
                        $bPrice = (float) $lastBatch->harga_per_qty;
                        if ($bPrice <= 0) $bPrice = (float) ($b2bPrices[$bId] ?? 0);
                        if ($bPrice <= 0) $bPrice = (float) ($itemMaster->hpp_referensi ?: 0);
                        if ($bPrice <= 0) $bPrice = app(\App\Services\FifoService::class)->getHppResepBsj($bId);
                        $pembelianAgg[$bId]['qty'] += $bQty;
                        $pembelianAgg[$bId]['nominal'] += ($bQty * $bPrice);
                    }
                }
            }
        }

        // 4. Hitung persentase wasted dan siapkan list akhir
        $items = collect($itemsMap)->map(function ($item) use ($pembelianAgg) {
            $bId = $item['barang_id'];
            $totalBeliQty = (float) ($pembelianAgg[$bId]['qty'] ?? 0);
            $totalBeliNom = (float) ($pembelianAgg[$bId]['nominal'] ?? 0);

            $item['total_qty_beli']     = $totalBeliQty;
            $item['total_nominal_beli'] = $totalBeliNom;

            $item['persen_qty'] = $totalBeliQty > 0
                ? round(($item['total_qty_wasted'] / $totalBeliQty) * 100, 2)
                : null;

            $item['persen_nominal'] = $totalBeliNom > 0
                ? round(($item['total_nominal_wasted'] / $totalBeliNom) * 100, 2)
                : null;

            return $item;
        });

        // 4b. Pengurutan data (Sort) berdasarkan request
        $sort = $request->get('sort', 'nominal_desc');
        $sorted = match ($sort) {
            'nominal_asc' => $items->sortBy('total_nominal_wasted'),
            'qty_desc'    => $items->sortByDesc('total_qty_wasted'),
            'qty_asc'     => $items->sortBy('total_qty_wasted'),
            'persen_desc' => $items->sortByDesc(fn($i) => $i['persen_nominal'] ?? -1),
            'persen_asc'  => $items->sortBy(fn($i) => $i['persen_nominal'] ?? 999999),
            default       => $items->sortByDesc('total_nominal_wasted'),
        };
        $items = $sorted->values();

        // 5. Hitung Summary Cards / KPI
        $summary = [
            'total_items_wasted'   => $items->count(),
            'total_qty_wasted'     => $items->sum('total_qty_wasted'),
            'total_nominal_wasted' => $items->sum('total_nominal_wasted'),
            'total_nominal_beli'   => $items->sum('total_nominal_beli'),
            'global_persen_nominal'=> $items->sum('total_nominal_beli') > 0
                ? round(($items->sum('total_nominal_wasted') / $items->sum('total_nominal_beli')) * 100, 2)
                : 0,
            'total_dokumen'        => $wastedDocs->count(),
        ];

        // Format PDF
        if ($request->format === 'pdf') {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('laporanpersediaan.wasted-pdf', compact('items', 'summary', 'request', 'dari', 'sampai'));
            return $pdf->download('laporan-wasted-' . now()->format('Ymd') . '.pdf');
        }

        // Format Excel / CSV
        if ($request->format === 'excel') {
            return $this->exportExcelWasted($items, $summary, $request);
        }

        return view('laporanpersediaan.wasted', compact(
            'items', 'summary', 'gudangs', 'divisis', 'kategoris',
            'dari', 'sampai', 'request'
        ));
    }

    public function wastedExportExcel(Request $request)
    {
        $request->merge(['format' => 'excel']);
        return $this->wasted($request);
    }

    public function wastedPdf(Request $request)
    {
        $request->merge(['format' => 'pdf']);
        return $this->wasted($request);
    }

    private function exportExcelWasted($items, $summary, $request)
    {
        $filename = 'laporan-wasted-' . now()->format('Ymd') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($items) {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, [
                'No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan Dasar',
                'Total Qty Wasted', 'Total Nilai Wasted (Rp)', 'Alokasi Outlet & Divisi',
                'Total Qty Beli', 'Total Nilai Beli (Rp)', '% Wasted (Qty)', '% Wasted (Nilai)'
            ]);

            $no = 1;
            foreach ($items as $item) {
                $alokasiStr = collect($item['alokasi'])->map(function($a) use ($item) {
                    return $a['lokasi'] . ': ' . number_format($a['qty'], 2, ',', '.') . ' ' . $item['satuan'] . ' (Rp ' . number_format($a['nominal'], 0, ',', '.') . ')';
                })->implode(' | ');

                fputcsv($f, [
                    $no++,
                    $item['kode_barang'],
                    $item['nama_barang'],
                    $item['kategori'],
                    $item['satuan'],
                    $item['total_qty_wasted'],
                    $item['total_nominal_wasted'],
                    $alokasiStr,
                    $item['total_qty_beli'],
                    $item['total_nominal_beli'],
                    $item['persen_qty'] !== null ? $item['persen_qty'] . '%' : 'Tanpa Pembelian',
                    $item['persen_nominal'] !== null ? $item['persen_nominal'] . '%' : 'Tanpa Pembelian',
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }
}