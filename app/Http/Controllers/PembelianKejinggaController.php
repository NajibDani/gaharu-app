<?php

namespace App\Http\Controllers;

use App\Models\MasterBarang;
use App\Models\MasterGudang;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Supplier;
use App\Models\StokGudang;
use App\Models\StokGudangBatch;
use App\Models\TransaksiStok;
use App\Services\StockService;
use App\Services\FifoService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PembelianKejinggaController extends Controller
{
    protected StockService $stockService;
    protected FifoService $fifoService;

    public function __construct(
        StockService $stockService,
        FifoService $fifoService
    ) {
        $this->stockService = $stockService;
        $this->fifoService  = $fifoService;
    }

    private function authorizeAccess()
    {
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Anda belum login.');
        }

        $roleName = $user->role->nama ?? '';
        $allowedRoles = ['Super Admin', 'Superadmin', 'Administrator', 'Kepala Outlet Kejingga', 'Operasional Kejingga'];
        if (!$user->isSuperAdmin() && !in_array($roleName, $allowedRoles)) {
            abort(403, 'Akses terbatas. Hanya User Kejingga dan Super Admin yang diizinkan mengelola pembelian Kejingga.');
        }
    }

    /**
     * Pastikan selalu ada valid supplier_id untuk tabel pembelian induk
     * agar terhindar dari constraint NOT NULL di level database MySQL.
     */
    private function resolveSupplierId($supplierId = null)
    {
        if (!empty($supplierId)) {
            return (int) $supplierId;
        }

        try {
            $defaultSupplier = Supplier::firstOrCreate(
                ['nama' => 'Supplier Luar / Umum (KeJingga)'],
                [
                    'kode'      => 'SUP-KJG-GEN',
                    'telepon'   => '-',
                    'alamat'    => 'KeJingga Outlet',
                    'is_active' => true,
                ]
            );
            return $defaultSupplier->id;
        } catch (\Throwable $e) {
            return Supplier::first()?->id ?? 1;
        }
    }

    private function getItemTaxes(Pembelian $pembelian): array
    {
        $taxMeta = [];
        if (!empty($pembelian->keterangan)) {
            $decoded = json_decode($pembelian->keterangan, true);
            if (is_array($decoded) && isset($decoded['item_taxes']) && is_array($decoded['item_taxes'])) {
                $taxMeta = $decoded['item_taxes'];
            }
        }
        return $taxMeta;
    }

    private function setItemTaxes(Pembelian $pembelian, array $itemTaxes, ?string $note = null): void
    {
        $meta = [];
        if (!empty($pembelian->keterangan)) {
            $decoded = json_decode($pembelian->keterangan, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            } elseif (!empty($pembelian->keterangan) && !str_starts_with(trim($pembelian->keterangan), '{')) {
                $meta['note'] = $pembelian->keterangan;
            }
        }
        if ($note !== null) {
            $meta['note'] = $note;
        }
        $meta['item_taxes'] = $itemTaxes;
        $pembelian->keterangan = json_encode($meta);
    }

    /**
     * Parse numeric string safely for quantity supporting decimal commas and dots.
     */
    private function parseQty($value, float $default = 0.0): float
    {
        if ($value === null || $value === '') return $default;
        if (is_int($value) || is_float($value)) return (float) $value;
        $str = trim((string) $value);
        $str = preg_replace('/[^0-9,\.\-]/', '', $str);
        if ($str === '' || $str === '-') return $default;
        if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (strpos($str, ',') !== false) {
            $str = str_replace(',', '.', $str);
        } elseif (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $str)) {
            $str = str_replace('.', '', $str);
        }
        return is_numeric($str) ? (float) $str : $default;
    }

    /**
     * Parse numeric string safely for harga / currency supporting Indonesian (147.900 / 473.740) and standard formats.
     */
    private function parseHarga($value, float $default = 0.0): float
    {
        if ($value === null || $value === '') return $default;
        if (is_int($value) || is_float($value)) return (float) $value;
        $str = trim((string) $value);
        $str = preg_replace('/[^0-9,\.\-]/', '', $str);
        if ($str === '' || $str === '-') return $default;
        if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (strpos($str, ',') !== false) {
            $str = str_replace(',', '.', $str);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $str) || substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
        }
        return is_numeric($str) ? (float) $str : $default;
    }

    /**
     * Sinkronkan atau buat record TransaksiStok untuk detail pembelian Kejingga (mencakup source_type pembelian_kejingga, pembelian, & penerimaan_pembelian).
     */
    private function syncDetailTransaksiStok(
        Pembelian $pembelian,
        int $barangId,
        float $qtyMasukStok,
        float $totalHarga,
        string $targetTxDateTime,
        ?int $targetDivisiId,
        bool $createIfMissing = true
    ): void {
        $penerimaanIds = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->pluck('id')->toArray();

        $txList = \App\Models\TransaksiStok::where('barang_id', $barangId)
            ->where(function ($q) use ($pembelian, $penerimaanIds) {
                $q->where(function ($q1) use ($pembelian) {
                    $q1->where('source_id', $pembelian->id)
                       ->whereIn('source_type', ['pembelian_kejingga', 'pembelian', 'penerimaan_pembelian']);
                });
                if (!empty($penerimaanIds)) {
                    $q->orWhere(function ($q2) use ($penerimaanIds) {
                        $q2->whereIn('source_id', $penerimaanIds)
                           ->where('source_type', 'penerimaan_pembelian');
                    });
                }
            })
            ->get();

        if ($txList->isNotEmpty()) {
            foreach ($txList as $tx) {
                $upData = [
                    'qty'              => $qtyMasukStok,
                    'total_harga'      => $totalHarga,
                    'tanggal'          => $targetTxDateTime,
                    'gudang_tujuan_id' => 5,
                ];
                if ($targetDivisiId) {
                    $upData['divisi_tujuan_id'] = $targetDivisiId;
                }
                $tx->update($upData);
            }
        } elseif ($createIfMissing && $qtyMasukStok > 0) {
            $this->stockService->stockIn([
                'barang_id'        => $barangId,
                'gudang_tujuan_id' => 5,
                'divisi_tujuan_id' => $targetDivisiId,
                'qty'              => $qtyMasukStok,
                'total_harga'      => $totalHarga,
                'source_type'      => 'pembelian_kejingga',
                'source_id'        => $pembelian->id,
                'user_id'          => auth()->id() ?? 1,
                'tanggal'          => $targetTxDateTime,
            ]);
        }
    }

    /**
     * Hapus record TransaksiStok milik item tertentu pada PO Kejingga (saat barang dihapus atau diganti).
     */
    private function deleteDetailTransaksiStok(Pembelian $pembelian, int $barangId): void
    {
        $penerimaanIds = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->pluck('id')->toArray();

        \App\Models\TransaksiStok::where('barang_id', $barangId)
            ->where(function ($q) use ($pembelian, $penerimaanIds) {
                $q->where(function ($q1) use ($pembelian) {
                    $q1->where('source_id', $pembelian->id)
                       ->whereIn('source_type', ['pembelian_kejingga', 'pembelian', 'penerimaan_pembelian']);
                });
                if (!empty($penerimaanIds)) {
                    $q->orWhere(function ($q2) use ($penerimaanIds) {
                        $q2->whereIn('source_id', $penerimaanIds)
                           ->where('source_type', 'penerimaan_pembelian');
                    });
                }
            })
            ->delete();
    }

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $search            = $request->query('search');
        $sort              = $request->query('sort', 'terbaru');
        $statusPembayaran  = $request->query('status_pembayaran');
        $statusPenerimaan  = $request->query('status_penerimaan');
        $dari              = $request->query('dari');
        $sampai            = $request->query('sampai');

        $query = Pembelian::with(['supplier', 'gudang', 'user', 'details.barang', 'details.supplier'])
            ->where('gudang_id', 5); // Khusus Gudang Kejingga (ID 5)

        if ($search) {
            $hasKeterangan = Schema::hasColumn('pembelian', 'keterangan');
            $query->where(function($q) use ($search, $hasKeterangan) {
                $q->where('kode_pembelian', 'like', '%' . $search . '%');
                if ($hasKeterangan) {
                    $q->orWhere('keterangan', 'like', '%' . $search . '%');
                }
                $q->orWhereHas('supplier', function($sq) use ($search) {
                    $sq->where('nama', 'like', '%' . $search . '%');
                })
                  ->orWhereHas('details.supplier', function($sq) use ($search) {
                      $sq->where('nama', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('details.barang', function($bq) use ($search) {
                      $bq->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('kode_barang', 'like', '%' . $search . '%');
                  });
            });
        }

        // Filter status pembayaran
        if ($statusPembayaran === 'belum_dicatat') {
            $query->whereNull('metode_pembayaran');
        } elseif ($statusPembayaran === 'cod') {
            $query->where('metode_pembayaran', 'cod');
        } elseif ($statusPembayaran === 'belum_lunas') {
            $query->whereNotNull('metode_pembayaran')
                  ->where('metode_pembayaran', '!=', 'cod')
                  ->where('is_lunas', false);
        } elseif ($statusPembayaran === 'lunas') {
            $query->where(function($q) {
                $q->where('metode_pembayaran', 'cod')
                  ->orWhere('is_lunas', true);
            });
        }

        // Filter status penerimaan
        if ($statusPenerimaan === 'belum_diterima') {
            $query->where('is_diterima', false);
        } elseif ($statusPenerimaan === 'diterima') {
            $query->where('is_diterima', true);
        }

        // Filter tanggal
        if ($dari) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        // Urutan
        if ($sort === 'terlama') {
            $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc');
        }

        // Hitung total belanja sesuai filter
        $totalBelanja = (float) (clone $query)->sum('total');

        $pembelian = $query->paginate(10)->withQueryString();

        // High efficiency fetch of stok gudang Kejingga (ID 5)
        $stokKejinggaMap = StokGudang::where('gudang_id', 5)
            ->groupBy('barang_id')
            ->select('barang_id', DB::raw('SUM(jumlah) as total_stok'))
            ->pluck('total_stok', 'barang_id');

        $dataPembayaran = $pembelian->mapWithKeys(function ($item) use ($stokKejinggaMap) {
            $total = (float) $item->total;
            
            return [$item->id => [
                'id'                  => $item->id,
                'kode'                => $item->kode_pembelian,
                'supplier_id'         => $item->supplier_id,
                'supplier_nama'       => $item->supplier->nama ?? 'Multi Supplier / Per Item',
                'gudang_id'           => $item->gudang_id,
                'gudang_nama'         => $item->gudang->nama ?? 'Gudang KeJingga',
                'divisi_id'           => $item->divisi_id ?? 5,
                'tanggal'             => \Carbon\Carbon::parse($item->tanggal)->format('d M Y'),
                'tanggal_raw'         => \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d'),
                'tax_service'         => (float) ($item->tax_service ?? 0),
                'total'               => $total,
                'is_lunas'            => (bool) $item->is_lunas,
                'is_diterima'         => (bool) $item->is_diterima,
                'is_terkunci'         => (bool) $item->isTerkunci(),
                'user_nama'           => $item->user->nama ?? ($item->user->username ?? 'Staff Operasional'),
                'details'             => (function() use ($item, $stokKejinggaMap) {
                    $itemTaxes = $this->getItemTaxes($item);
                    return $item->details->map(function ($d, $idx) use ($stokKejinggaMap, $item, $itemTaxes) {
                        $bItem = $d->barang;
                        $sPembelian = $d->satuan_pembelian ?: ($bItem->satuan_pembelian ?? '');
                        $konv = floatval($d->konversi_pembelian ?: ($bItem->konversi_pembelian ?? 1));
                        $sUtama = $bItem->satuan ?? 'Pcs';
                        $hasKonv = ($sPembelian && $konv > 1 && $sPembelian !== $sUtama);
                        $stokTerkini = (float) ($stokKejinggaMap[$d->barang_id] ?? 0);

                        $qtyDetail = (float) $d->qty;
                        $qtyDiterimaDetail = (float) ($d->qty_diterima ?? 0);
                        $hargaDetail = (float) $d->harga;

                        if (isset($itemTaxes[$d->id])) {
                            $taxDetail = (float) $itemTaxes[$d->id];
                        } elseif (empty($itemTaxes) && (float)($item->tax_service ?? 0) > 0 && $idx === 0) {
                            $taxDetail = (float) $item->tax_service;
                        } else {
                            $taxDetail = 0;
                        }

                        $totalItemWithTax = $hargaDetail + $taxDetail;

                    // Kekurangan per detail item
                    $kekuranganDetail = 0;
                    if ($d->metode_pembayaran === 'dp') {
                        $nominalDp = (float) ($d->nominal_dp ?? 0);
                        $kekuranganDetail = max(0, $totalItemWithTax - $nominalDp);
                    } elseif ($d->metode_pembayaran === 'termin') {
                        $kekuranganDetail = $d->is_lunas ? 0 : $totalItemWithTax;
                    }

                    $labelMetodeDetail = match($d->metode_pembayaran) {
                        'cod'    => 'COD',
                        'termin' => 'Termin',
                        'dp'     => $d->nominal_dp && $d->nominal_dp > 0 
                                    ? 'DP Rp ' . number_format((float) $d->nominal_dp, 0, ',', '.')
                                    : 'DP ' . $d->persen_dp . '%',
                        default  => '-',
                    };

                    return [
                        'id'                 => $d->id,
                        'barang_id'          => $d->barang_id,
                        'nama'               => $bItem->nama ?? 'Barang',
                        'kode_barang'        => $bItem->kode_barang ?? '',
                        'supplier_id'         => $d->supplier_id,
                        'supplier_nama'       => $d->supplier->nama ?? 'Belum Ditentukan (Draft)',
                        'satuan'             => $sPembelian ?: $sUtama,
                        'satuan_pembelian'   => $sPembelian,
                        'satuan_utama'       => $sUtama,
                        'konversi_pembelian' => $konv,
                        'has_konversi'       => $hasKonv,
                        'stok_kejingga'      => $stokTerkini,
                        'qty'                => $qtyDetail,
                        'qty_diterima'       => $qtyDiterimaDetail,
                        'is_diterima_item'   => ($qtyDiterimaDetail >= $qtyDetail && $qtyDetail > 0),
                        'tanggal_diterima'   => $d->tanggal_diterima ? \Carbon\Carbon::parse($d->tanggal_diterima)->format('d M Y') : null,
                        'tanggal_diterima_raw'=> $d->tanggal_diterima ? \Carbon\Carbon::parse($d->tanggal_diterima)->format('Y-m-d') : null,
                        'harga'              => $hargaDetail,
                        'harga_per_qty'      => (float) $d->harga_per_qty,
                        'tax_service'        => $taxDetail,
                        'total_dengan_tax'   => $totalItemWithTax,
                        'metode_pembayaran'   => $d->metode_pembayaran,
                        'label_pembayaran'   => $labelMetodeDetail,
                        'persen_dp'           => $d->persen_dp,
                        'nominal_dp'          => (float) $d->nominal_dp,
                        'kekurangan'          => $kekuranganDetail,
                        'is_lunas'            => (bool) $d->is_lunas,
                        'tanggal_jatuh_tempo' => $d->tanggal_jatuh_tempo ? \Carbon\Carbon::parse($d->tanggal_jatuh_tempo)->format('d M Y') : null,
                        'bukti_pembayaran'     => $d->bukti_pembayaran,
                        'bukti_pembayaran_url' => $d->bukti_pembayaran ? asset('storage/' . $d->bukti_pembayaran) : null,
                    ];
                });
            })(),
        ]];
    });

        $suppliers = Supplier::orderBy('nama')->get();
        $barangs   = MasterBarang::where('is_active', true)->orderBy('nama')->get();
        $gudangs   = MasterGudang::all();
        $gudangKejingga = MasterGudang::find(5);
        $divisiList = \App\Models\GudangDivisi::where('gudang_id', 5)->orderBy('nama')->get();

        return view('pembelian-kejingga.index', compact('pembelian', 'dataPembayaran', 'suppliers', 'barangs', 'gudangs', 'gudangKejingga', 'divisiList', 'totalBelanja'));
    }

    public function create()
    {
        $this->authorizeAccess();

        $suppliers = Supplier::orderBy('nama')->get();
        
        $stokKejinggaMap = StokGudang::where('gudang_id', 5)
            ->groupBy('barang_id')
            ->select('barang_id', DB::raw('SUM(jumlah) as total_stok'))
            ->pluck('total_stok', 'barang_id');

        $barangs = MasterBarang::where('is_active', true)
            ->with(['minimumStocks'])
            ->orderBy('nama')
            ->get()
            ->map(function ($b) use ($stokKejinggaMap) {
                $b->stok_kejingga = (float) ($stokKejinggaMap[$b->id] ?? 0);
                return $b;
            });

        $gudangKejingga = MasterGudang::find(5);
        $divisiList = \App\Models\GudangDivisi::where('gudang_id', 5)->orderBy('nama')->get();

        return view('pembelian-kejingga.create', compact('suppliers', 'barangs', 'gudangKejingga', 'divisiList'));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();

        $request->validate([
            'tanggal'                 => 'required|date',
            'divisi_id'               => 'nullable|exists:gudang_divisi,id',
            'items'                   => 'required|array|min:1',
            'items.*.barang_id'       => 'required|exists:master_barang,id',
            'items.*.supplier_id'     => 'nullable|exists:suppliers,id',
            'items.*.qty'             => 'required',
            'items.*.harga'           => 'nullable',
        ]);

        if (\App\Models\Journal::isPeriodClosed($request->tanggal)) {
            return back()->with('error', 'Periode akuntansi tanggal ' . date('d/m/Y', strtotime($request->tanggal)) . ' sudah ditutup buku.')->withInput();
        }

        $gudangId = 5; // Gudang Kejingga
        $targetDivisiId = $request->filled('divisi_id') ? (int) $request->divisi_id : null;

        DB::beginTransaction();
        try {
            $taxService = 0;
            if (!empty($request->tax_service)) {
                $taxService = (float) str_replace('.', '', $request->tax_service);
            }

            $prefix = 'PB-KJG-' . date('Ymd', strtotime($request->tanggal)) . '-';
            $last = Pembelian::where('kode_pembelian', 'like', $prefix . '%')->orderBy('id', 'desc')->first();
            $next = 1;
            if ($last) {
                $next = ((int) substr($last->kode_pembelian, strlen($prefix))) + 1;
            }
            $kodePembelian = $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);

            $totalItems = 0;
            $parsedItems = [];
            foreach ($request->items as $it) {
                $qtyRaw   = str_replace('.', '', $it['qty']);
                $qtyVal   = (float) str_replace(',', '.', $qtyRaw);

                $hargaVal = 0;
                if (!empty($it['harga'])) {
                    $hargaRaw = str_replace('.', '', $it['harga']);
                    $hargaVal = (float) str_replace(',', '.', $hargaRaw);
                }

                $totalItems += $hargaVal;
                $parsedItems[] = [
                    'barang_id'          => $it['barang_id'],
                    'supplier_id'        => !empty($it['supplier_id']) ? $it['supplier_id'] : null,
                    'satuan_pembelian'   => $it['satuan_pembelian'] ?? null,
                    'konversi_pembelian' => isset($it['konversi_pembelian']) ? (float) $it['konversi_pembelian'] : 1.00,
                    'qty'                => $qtyVal,
                    'harga'              => $hargaVal,
                ];
            }

            $grandTotal = $totalItems + $taxService;

            // Set main supplier_id from first item if available, or fallback to default supplier
            $firstSupplierId = null;
            foreach ($parsedItems as $pit) {
                if ($pit['supplier_id']) {
                    $firstSupplierId = $pit['supplier_id'];
                    break;
                }
            }
            $resolvedSupplierId = $this->resolveSupplierId($firstSupplierId);

            $pembelian = Pembelian::create([
                'kode_pembelian'    => $kodePembelian,
                'supplier_id'       => $resolvedSupplierId,
                'gudang_id'         => $gudangId,
                'divisi_id'         => $targetDivisiId,
                'tanggal'           => $request->tanggal,
                'total'             => $grandTotal,
                'tax_service'       => $taxService,
                'metode_pembayaran' => null,
                'is_diterima'       => true,
                'diterima_at'       => now(),
                'diterima_oleh'     => auth()->id() ?? 1,
                'is_lunas'          => false,
                'created_by'        => auth()->id() ?? 1,
            ]);

            $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
            while (DB::table('penerimaan_pembelian')->where('no_penerimaan', $noPenerimaan)->exists()) {
                $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
            }
            $penerimaan = \App\Models\PenerimaanPembelian::create([
                'pembelian_id'  => $pembelian->id,
                'no_penerimaan' => $noPenerimaan,
                'tanggal'       => $request->tanggal,
                'created_by'    => auth()->id() ?? 1
            ]);

            $divisiUtamaId = DB::table('gudang_divisi')->where('gudang_id', $gudangId)->where('nama', 'Gudang Utama')->value('id');
            if (!$divisiUtamaId) {
                $divisiUtamaId = DB::table('gudang_divisi')->insertGetId([
                    'gudang_id'   => $gudangId,
                    'nama'        => 'Gudang Utama',
                    'keterangan'  => 'Divisi Gudang Utama untuk Gudang KeJingga',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            $parsedCount = count($parsedItems);
            $runningStoreTax = 0;
            $storeIdx = 0;

            $itemTaxes = [];
            foreach ($parsedItems as $it) {
                $storeIdx++;
                $barang = MasterBarang::withoutGlobalScopes()->find($it['barang_id']);
                $hargaPerQty = $it['qty'] > 0 ? $it['harga'] / $it['qty'] : 0;
                $satuan = $it['satuan_pembelian'] ?: ($barang->satuan_pembelian ?: ($barang->satuan ?: 'pcs'));
                $konversi = $it['konversi_pembelian'] > 0 ? $it['konversi_pembelian'] : ($barang->konversi_pembelian ?? 1.00);

                $itemTax = 0;
                if ($taxService > 0) {
                    if ($parsedCount === 1) {
                        $itemTax = $taxService;
                    } elseif ($storeIdx === $parsedCount) {
                        $itemTax = max(0, round($taxService - $runningStoreTax, 2));
                    } else {
                        if ($totalItems > 0) {
                            $itemTax = round($taxService * ($it['harga'] / $totalItems), 2);
                        } else {
                            $itemTax = round($taxService / $parsedCount, 2);
                        }
                        $runningStoreTax += $itemTax;
                    }
                }

                $detailData = [
                    'pembelian_id'       => $pembelian->id,
                    'barang_id'          => $it['barang_id'],
                    'supplier_id'        => $it['supplier_id'],
                    'satuan_pembelian'   => $satuan,
                    'konversi_pembelian' => $konversi,
                    'qty'                => $it['qty'],
                    'qty_diterima'       => $it['qty'],
                    'harga'              => $it['harga'],
                    'harga_per_qty'      => $hargaPerQty,
                    'batch_number'       => date('Ymd') . '-PBKJG' . rand(100, 999),
                ];
                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $detailData['tanggal_diterima'] = $request->tanggal;
                }
                $detail = PembelianDetail::create($detailData);

                $penerimaan->details()->create([
                    'pembelian_detail_id' => $detail->id,
                    'barang_id'           => $detail->barang_id,
                    'qty'                 => $detail->qty,
                    'harga_per_qty'       => floatval($detail->harga_per_qty)
                ]);

                $totalHargaDiterima = round(floatval($detail->qty) * floatval($detail->harga_per_qty), 2);
                $qtyMasukStok = floatval($detail->qty) * $konversi;
                $hargaPerQtyStok = floatval($detail->harga_per_qty) / $konversi;

                // Tentukan divisi tujuan stok: Gunakan divisi yang dipilih user, atau fallback resolveDivisiIdForBarang
                $itemDivisiId = $targetDivisiId ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang($gudangId, $detail->barang_id) ?: $divisiUtamaId);

                StokGudangBatch::create([
                    'gudang_id'           => $gudangId,
                    'divisi_id'           => $itemDivisiId,
                    'supplier_id'         => $detail->supplier_id ?: $pembelian->supplier_id,
                    'barang_id'           => $detail->barang_id,
                    'pembelian_id'        => $pembelian->id,
                    'pembelian_detail_id' => $detail->id,
                    'batch_number'        => $detail->batch_number . '-RCV-' . rand(10, 99),
                    'qty_masuk'           => $qtyMasukStok,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $qtyMasukStok,
                    'harga_per_qty'       => $hargaPerQtyStok,
                    'is_habis'            => false,
                    'created_at'          => $request->tanggal ? date('Y-m-d H:i:s', strtotime($request->tanggal)) : now(),
                ]);

                $this->stockService->stockIn([
                    'barang_id'       => $detail->barang_id,
                    'gudang_tujuan_id'=> $gudangId,
                    'divisi_tujuan_id'=> $itemDivisiId,
                    'qty'             => $qtyMasukStok,
                    'total_harga'     => $totalHargaDiterima,
                    'source_type'     => 'pembelian_kejingga',
                    'source_id'       => $pembelian->id,
                    'user_id'         => auth()->id() ?? 1,
                    'tanggal'         => $request->tanggal ?: now(),
                ]);

                app(\App\Services\FifoService::class)->syncBarangHpp((int) $detail->barang_id);

                if ($itemTax > 0) {
                    $itemTaxes[$detail->id] = $itemTax;
                }
            }

            if (!empty($itemTaxes)) {
                $this->setItemTaxes($pembelian, $itemTaxes);
                $pembelian->save();
            }

            DB::commit();

            return redirect()->route('pembelian-kejingga.index')->with('success', "Pembelian Kejingga ({$kodePembelian}) berhasil disimpan.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan pembelian Kejingga: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $this->authorizeAccess();

        $pembelian = Pembelian::with(['supplier', 'gudang', 'user', 'penerimaDiterima', 'details.barang', 'details.supplier'])
            ->where('gudang_id', 5)
            ->findOrFail($id);

        $stokKejinggaMap = StokGudang::where('gudang_id', 5)
            ->groupBy('barang_id')
            ->select('barang_id', DB::raw('SUM(jumlah) as total_stok'))
            ->pluck('total_stok', 'barang_id');

        $itemTaxes = $this->getItemTaxes($pembelian);
        
        $keteranganNote = null;
        if (!empty($pembelian->keterangan)) {
            $decoded = json_decode($pembelian->keterangan, true);
            if (is_array($decoded)) {
                $keteranganNote = $decoded['note'] ?? null;
            } elseif (!str_starts_with(trim($pembelian->keterangan), '{')) {
                $keteranganNote = $pembelian->keterangan;
            }
        }

        return view('pembelian-kejingga.show', compact('pembelian', 'stokKejinggaMap', 'itemTaxes', 'keteranganNote'));
    }

    public function edit($id)
    {
        $this->authorizeAccess();

        $pembelian = Pembelian::with(['details.barang', 'details.supplier'])->where('gudang_id', 5)->findOrFail($id);

        $suppliers = Supplier::orderBy('nama')->get();

        $stokKejinggaMap = StokGudang::where('gudang_id', 5)
            ->groupBy('barang_id')
            ->select('barang_id', DB::raw('SUM(jumlah) as total_stok'))
            ->pluck('total_stok', 'barang_id');

        $barangs = MasterBarang::where('is_active', true)
            ->with(['minimumStocks'])
            ->orderBy('nama')
            ->get()
            ->map(function ($b) use ($stokKejinggaMap) {
                $b->stok_kejingga = (float) ($stokKejinggaMap[$b->id] ?? 0);
                return $b;
            });

        $gudangKejingga = MasterGudang::find(5);
        $divisiList = \App\Models\GudangDivisi::where('gudang_id', 5)->orderBy('nama')->get();

        return view('pembelian-kejingga.edit', compact('pembelian', 'suppliers', 'barangs', 'gudangKejingga', 'divisiList'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $pembelian = Pembelian::where('gudang_id', 5)->findOrFail($id);

        $request->validate([
            'tanggal'                 => 'required|date',
            'divisi_id'               => 'nullable|exists:gudang_divisi,id',
            'items'                   => 'required|array|min:1',
            'items.*.barang_id'       => 'required|exists:master_barang,id',
            'items.*.supplier_id'     => 'nullable|exists:suppliers,id',
            'items.*.qty'             => 'required',
            'items.*.harga'           => 'nullable',
        ]);

        if (\App\Models\Journal::isPeriodClosed($request->tanggal)) {
            return back()->with('error', 'Periode akuntansi tanggal ' . date('d/m/Y', strtotime($request->tanggal)) . ' sudah ditutup buku.')->withInput();
        }

        $targetDivisiId = $request->filled('divisi_id') 
            ? (int) $request->divisi_id 
            : ($pembelian->divisi_id ?: (\App\Models\GudangDivisi::where('gudang_id', 5)->value('id') ?: null));

        DB::beginTransaction();
        try {
            $taxService = 0;
            if (!empty($request->tax_service)) {
                $taxService = $this->parseHarga($request->tax_service);
            }

            $totalItems = 0;
            $parsedItems = [];
            foreach ($request->items as $it) {
                $qtyVal   = $this->parseQty($it['qty'] ?? 0);
                $hargaVal = !empty($it['harga']) ? $this->parseHarga($it['harga']) : 0;

                $totalItems += $hargaVal;
                $parsedItems[] = [
                    'barang_id'          => (int) $it['barang_id'],
                    'supplier_id'        => !empty($it['supplier_id']) ? $it['supplier_id'] : null,
                    'satuan_pembelian'   => $it['satuan_pembelian'] ?? null,
                    'konversi_pembelian' => isset($it['konversi_pembelian']) ? (float) $it['konversi_pembelian'] : 1.00,
                    'qty'                => $qtyVal,
                    'harga'              => $hargaVal,
                ];
            }

            $grandTotal = $totalItems + $taxService;

            $firstSupplierId = null;
            foreach ($parsedItems as $pit) {
                if ($pit['supplier_id']) {
                    $firstSupplierId = $pit['supplier_id'];
                    break;
                }
            }
            $resolvedSupplierId = $this->resolveSupplierId($firstSupplierId);

            $pembelian->update([
                'supplier_id' => $resolvedSupplierId,
                'divisi_id'   => $targetDivisiId,
                'tanggal'     => $request->tanggal,
                'total'       => $grandTotal,
                'tax_service' => $taxService,
            ]);

            $existingDetails = PembelianDetail::where('pembelian_id', $pembelian->id)->get()->keyBy('barang_id');
            $submittedBarangIds = collect($parsedItems)->pluck('barang_id')->map(fn($id) => (int)$id)->toArray();
            $allAffectedBarangIds = $existingDetails->pluck('barang_id')->merge($submittedBarangIds)->unique()->map(fn($id) => (int)$id)->toArray();
            $oldItemTaxes = $this->getItemTaxes($pembelian);

            // 1. Rollback & hapus item yang dihilangkan
            foreach ($existingDetails as $oldBarangId => $oldDet) {
                if (!in_array((int)$oldBarangId, $submittedBarangIds)) {
                    $batches = \App\Models\StokGudangBatch::where('pembelian_detail_id', $oldDet->id)->get();
                    $oldDivIds = [];
                    foreach ($batches as $batch) {
                        $oldDivIds[] = $batch->divisi_id;
                        if ($batch->qty_masuk > 0) {
                            $stokGudang = \App\Models\StokGudang::where('barang_id', $batch->barang_id)
                                ->where('gudang_id', $batch->gudang_id)
                                ->when($batch->divisi_id, fn($q) => $q->where('divisi_id', $batch->divisi_id), fn($q) => $q->whereNull('divisi_id'))
                                ->lockForUpdate()
                                ->first();
                            if ($stokGudang) {
                                $stokGudang->decrement('jumlah', (float) $batch->qty_masuk);
                            }
                        }
                        $batch->delete();
                    }
                    $this->deleteDetailTransaksiStok($pembelian, (int) $oldBarangId);
                    \App\Models\PenerimaanPembelianDetail::where('pembelian_detail_id', $oldDet->id)->delete();
                    $oldDet->delete();
                    foreach (array_unique($oldDivIds ?: [null]) as $od) {
                        \App\Models\StokGudang::reconcileStockSummary((int) $oldBarangId, 5, $od);
                    }
                }
            }

            // 2. Perbarui atau buat item baru
            $parsedCount = count($parsedItems);
            $runningUpdateTax = 0;
            $updateIdx = 0;
            $newItemTaxes = [];

            foreach ($parsedItems as $it) {
                $updateIdx++;
                $barangId = (int) $it['barang_id'];
                $barang = MasterBarang::withoutGlobalScopes()->find($barangId);
                $qtyInput = (float) $it['qty'];
                $hargaInput = (float) $it['harga'];
                $hargaPerQty = $qtyInput > 0 ? $hargaInput / $qtyInput : 0;
                $satuan = $it['satuan_pembelian'] ?: ($barang->satuan_pembelian ?: ($barang->satuan ?: 'pcs'));
                $konversi = $it['konversi_pembelian'] > 0 ? $it['konversi_pembelian'] : ($barang->konversi_pembelian ?? 1.00);

                $oldDet = $existingDetails->get($barangId);

                $itemTax = 0;
                if ($taxService > 0) {
                    if ($parsedCount === 1) {
                        $itemTax = $taxService;
                    } elseif ($updateIdx === $parsedCount) {
                        $itemTax = max(0, round($taxService - $runningUpdateTax, 2));
                    } else {
                        if ($totalItems > 0) {
                            $itemTax = round($taxService * ($hargaInput / $totalItems), 2);
                        } else {
                            $itemTax = round($taxService / $parsedCount, 2);
                        }
                        $runningUpdateTax += $itemTax;
                    }
                } elseif ($oldDet && isset($oldItemTaxes[$oldDet->id])) {
                    $itemTax = (float) $oldItemTaxes[$oldDet->id];
                }

                $qtyMasukStok = $qtyInput * $konversi;
                $hargaPerQtyStok = $hargaPerQty / $konversi;

                $itemDivisiId = $targetDivisiId ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $barangId) ?: 4);

                if ($oldDet) {
                    $oldQty = (float) $oldDet->qty;
                    $diffQty = $qtyInput - $oldQty;
                    $diffQtyKonv = $diffQty * $konversi;

                    $oldDet->update([
                        'supplier_id'        => $it['supplier_id'],
                        'satuan_pembelian'   => $satuan,
                        'konversi_pembelian' => $konversi,
                        'qty'                => $qtyInput,
                        'qty_diterima'       => $qtyInput,
                        'harga'              => $hargaInput,
                        'harga_per_qty'      => $hargaPerQty,
                    ]);

                    $targetDetailId = $oldDet->id;

                    $batch = \App\Models\StokGudangBatch::where('pembelian_detail_id', $oldDet->id)->first();
                    if ($batch) {
                        $oldBatchDivisiId = $batch->divisi_id;
                        if ($diffQty != 0) {
                            $batch->qty_masuk = max(0, (float)$batch->qty_masuk + $diffQtyKonv);
                            $batch->qty_sisa  = max(0, (float)$batch->qty_sisa + $diffQtyKonv);
                            $batch->is_habis  = ($batch->qty_sisa <= 0);
                        }
                        $batch->harga_per_qty = $hargaPerQtyStok;
                        $batch->supplier_id   = $it['supplier_id'] ?: $resolvedSupplierId;
                        if ($targetDivisiId && $batch->divisi_id != $targetDivisiId) {
                            $batch->divisi_id = $targetDivisiId;
                        }
                        $batch->save();

                        // Update stok gudang per divisi jika divisi berubah atau qty berubah
                        if ($targetDivisiId && $oldBatchDivisiId != $targetDivisiId) {
                            // Pindahkan qty_masuk lama ke divisi baru
                            $stokLama = \App\Models\StokGudang::where('barang_id', $barangId)->where('gudang_id', 5)
                                ->when($oldBatchDivisiId, fn($q) => $q->where('divisi_id', $oldBatchDivisiId), fn($q) => $q->whereNull('divisi_id'))
                                ->lockForUpdate()->first();
                            if ($stokLama) {
                                $stokLama->decrement('jumlah', (float) ($batch->qty_masuk - $diffQtyKonv));
                            }
                            $stokBaru = \App\Models\StokGudang::firstOrCreate(
                                ['barang_id' => $barangId, 'gudang_id' => 5, 'divisi_id' => $targetDivisiId],
                                ['jumlah' => 0]
                            );
                            $stokBaru->increment('jumlah', (float) $batch->qty_masuk);
                        } elseif ($diffQty != 0) {
                            $stokGudang = \App\Models\StokGudang::where('barang_id', $barangId)
                                ->where('gudang_id', 5)
                                ->when($batch->divisi_id, fn($q) => $q->where('divisi_id', $batch->divisi_id), fn($q) => $q->whereNull('divisi_id'))
                                ->lockForUpdate()
                                ->first();

                            if ($stokGudang) {
                                if ($diffQtyKonv > 0) {
                                    $stokGudang->increment('jumlah', $diffQtyKonv);
                                } else {
                                    $stokGudang->decrement('jumlah', abs($diffQtyKonv));
                                }
                            }
                        }
                    } else {
                        \App\Models\StokGudangBatch::create([
                            'gudang_id'           => 5,
                            'divisi_id'           => $itemDivisiId,
                            'supplier_id'         => $it['supplier_id'] ?: $resolvedSupplierId,
                            'barang_id'           => $barangId,
                            'pembelian_id'        => $pembelian->id,
                            'pembelian_detail_id' => $oldDet->id,
                            'batch_number'        => ($oldDet->batch_number ?: date('Ymd') . '-PBKJG' . rand(100, 999)) . '-RCV-' . rand(10, 99),
                            'qty_masuk'           => $qtyMasukStok,
                            'qty_keluar'          => 0,
                            'qty_sisa'            => $qtyMasukStok,
                            'harga_per_qty'       => $hargaPerQtyStok,
                            'is_habis'            => false,
                        ]);

                        $stokGudang = \App\Models\StokGudang::firstOrCreate(
                            ['barang_id' => $barangId, 'gudang_id' => 5, 'divisi_id' => $itemDivisiId],
                            ['jumlah' => 0]
                        );
                        $stokGudang->increment('jumlah', $qtyMasukStok);
                    }

                    $penerimaanDet = \App\Models\PenerimaanPembelianDetail::where('pembelian_detail_id', $oldDet->id)->first();
                    if ($penerimaanDet) {
                        $penerimaanDet->update([
                            'qty'           => $qtyInput,
                            'harga_per_qty' => $hargaPerQty,
                        ]);
                    }
                } else {
                    $batchNumber = date('Ymd') . '-PBKJG' . rand(100, 999);
                    $newDet = PembelianDetail::create([
                        'pembelian_id'       => $pembelian->id,
                        'barang_id'          => $barangId,
                        'supplier_id'        => $it['supplier_id'],
                        'satuan_pembelian'   => $satuan,
                        'konversi_pembelian' => $konversi,
                        'qty'                => $qtyInput,
                        'qty_diterima'       => $qtyInput,
                        'harga'              => $hargaInput,
                        'harga_per_qty'      => $hargaPerQty,
                        'batch_number'       => $batchNumber,
                    ]);

                    $targetDetailId = $newDet->id;

                    \App\Models\StokGudangBatch::create([
                        'gudang_id'           => 5,
                        'divisi_id'           => $itemDivisiId,
                        'supplier_id'         => $it['supplier_id'] ?: $resolvedSupplierId,
                        'barang_id'           => $barangId,
                        'pembelian_id'        => $pembelian->id,
                        'pembelian_detail_id' => $newDet->id,
                        'batch_number'        => $batchNumber . '-RCV-' . rand(10, 99),
                        'qty_masuk'           => $qtyMasukStok,
                        'qty_keluar'          => 0,
                        'qty_sisa'            => $qtyMasukStok,
                        'harga_per_qty'       => $hargaPerQtyStok,
                        'is_habis'            => false,
                    ]);

                    $stokGudang = \App\Models\StokGudang::firstOrCreate(
                        ['barang_id' => $barangId, 'gudang_id' => 5, 'divisi_id' => $itemDivisiId],
                        ['jumlah' => 0]
                    );
                    $stokGudang->increment('jumlah', $qtyMasukStok);

                    $penerimaan = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->first();
                    if ($penerimaan) {
                        $penerimaan->details()->create([
                            'pembelian_detail_id' => $newDet->id,
                            'barang_id'           => $barangId,
                            'qty'                 => $qtyInput,
                            'harga_per_qty'       => $hargaPerQty,
                        ]);
                    }
                }

                if ($itemTax > 0) {
                    $newItemTaxes[$targetDetailId] = $itemTax;
                }
            }

            $this->setItemTaxes($pembelian, $newItemTaxes);
            $pembelian->save();

            // SINKRONISASI HPP FIFO untuk semua barang yang terdampak
            $fifoService = app(\App\Services\FifoService::class);
            foreach ($allAffectedBarangIds as $bId) {
                $fifoService->syncBarangHpp((int) $bId);
            }

            // Sinkronisasi tanggal penerimaan, batch FIFO, dan transaksi_stok sesuai tanggal pembelian
            $targetTxDate = date('Y-m-d', strtotime($pembelian->tanggal));
            $targetTxDateTime = $targetTxDate . ' 08:00:00';

            // Sinkronisasi header penerimaan pembelian jika ada
            \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->update([
                'tanggal'    => $targetTxDate,
                'created_at' => $targetTxDateTime,
                'updated_at' => $targetTxDateTime,
            ]);

            foreach ($pembelian->details()->get() as $pDet) {
                $targetDivId = $targetDivisiId ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $pDet->barang_id) ?: 4);

                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $pDet->update(['tanggal_diterima' => $targetTxDate]);
                }

                \App\Models\StokGudangBatch::where('pembelian_detail_id', $pDet->id)->update([
                    'created_at' => $targetTxDateTime,
                    'updated_at' => $targetTxDateTime,
                    'divisi_id'  => $targetDivId,
                ]);

                $konv = (float) ($pDet->konversi_pembelian ?: 1);
                $effectiveQty = (float) ($pDet->qty_diterima > 0 ? $pDet->qty_diterima : $pDet->qty);
                $txQty = round($effectiveQty * $konv, 4);

                $this->syncDetailTransaksiStok(
                    $pembelian,
                    (int) $pDet->barang_id,
                    $txQty,
                    (float) $pDet->harga,
                    $targetTxDateTime,
                    $targetDivId,
                    $effectiveQty > 0
                );

                \App\Models\StokGudang::reconcileStockSummary($pDet->barang_id, 5, $targetDivId);
            }

            DB::commit();

            return redirect()->back()
                ->with('success', "Pembelian Kejingga ({$pembelian->kode_pembelian}) berhasil diperbarui dan stok/HPP telah disinkronkan.")
                ->with('reopen_po_id', $pembelian->id);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui pembelian Kejingga: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $this->authorizeAccess();

        $pembelian = Pembelian::where('gudang_id', 5)->findOrFail($id);

        DB::transaction(function() use ($pembelian) {
            $pembelian->load(['details.barang']);
            $penerimaanList = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->get();
            $batchList = \App\Models\StokGudangBatch::where('pembelian_id', $pembelian->id)->get();

            $affectedBarangIds = $pembelian->details->pluck('barang_id')
                ->merge($batchList->pluck('barang_id'))
                ->filter()
                ->unique()
                ->map(fn($id) => (int)$id)
                ->toArray();

            // Kembalikan stok gudang jika pernah diterima
            foreach ($batchList as $batch) {
                if ($batch->qty_masuk > 0) {
                    $stokGudang = \App\Models\StokGudang::where('barang_id', $batch->barang_id)
                        ->where('gudang_id', $batch->gudang_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stokGudang) {
                        $stokGudang->decrement('jumlah', (float) $batch->qty_masuk);
                    }

                    \App\Models\TransaksiStok::create([
                        'tanggal'        => now(),
                        'tipe'           => 'keluar',
                        'source_type'    => 'pembelian_batal',
                        'source_id'      => $pembelian->id,
                        'gudang_asal_id' => $batch->gudang_id,
                        'barang_id'      => $batch->barang_id,
                        'qty'            => (float) $batch->qty_masuk,
                        'total_harga'    => (float) ($batch->qty_masuk * $batch->harga_per_qty),
                        'created_by'     => auth()->id() ?? 1,
                    ]);
                }
            }

            \App\Models\StokGudangBatch::where('pembelian_id', $pembelian->id)->delete();

            foreach ($penerimaanList as $penerimaan) {
                $penerimaan->details()->delete();
                $penerimaan->delete();
            }

            \App\Models\PembelianDetail::where('pembelian_id', $pembelian->id)->delete();
            $pembelian->delete();

            // SINKRONISASI HPP BARANG SESUAI FIFO SETELAH PEMBELIAN DIHAPUS
            $fifoService = app(\App\Services\FifoService::class);
            foreach ($affectedBarangIds as $barangId) {
                $fifoService->syncBarangHpp($barangId);
            }
        });

        return redirect()->route('pembelian-kejingga.index')->with('success', 'Purchase Order Kejingga berhasil dihapus dan HPP barang telah disesuaikan kembali sesuai FIFO.');
    }

    // ==========================================
    // PEMBAYARAN PER ITEM DETAIL (SUPER ADMIN ONLY)
    // ==========================================
    public function catatPembayaranDetail(Request $request, $detailId)
    {
        $user = auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan untuk mencatat pembayaran.');
        }

        $detail = PembelianDetail::with('pembelian')->findOrFail($detailId);

        // Check if price and supplier are entered by Purchasing
        if ((float) $detail->harga <= 0 || empty($detail->supplier_id)) {
            return back()->with('error', '⚠️ Pembayaran tidak dapat dicatat! Nama supplier dan harga barang wajib diisi oleh tim Purchasing terlebih dahulu dengan mengedit PO.');
        }

        $validated = $request->validate([
            'metode_pembayaran'   => 'required|in:cod,dp,termin',
            'tanggal_jatuh_tempo' => 'nullable|date',
            'persen_dp'           => 'nullable|integer|min:1|max:99',
            'nominal_dp'          => 'nullable|numeric|min:0',
            'tanggal_pelunasan'   => 'required_if:metode_pembayaran,dp|nullable|date',
            'catatan_pembayaran'  => 'nullable|string|max:500',
            'bukti_pembayaran'    => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
        ]);

        if ($validated['metode_pembayaran'] === 'dp') {
            if (empty($validated['persen_dp']) && empty($validated['nominal_dp'])) {
                return back()->withErrors(['persen_dp' => 'Persentase DP atau Nominal DP wajib diisi.'])->withInput();
            }

            $total = (float) $detail->harga;
            if (!empty($validated['persen_dp']) && empty($validated['nominal_dp'])) {
                $validated['nominal_dp'] = round($total * $validated['persen_dp'] / 100, 2);
            } elseif (!empty($validated['nominal_dp']) && empty($validated['persen_dp'])) {
                $validated['persen_dp'] = (int) round(($validated['nominal_dp'] / $total) * 100);
            }
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti_pembayaran_kejingga', 'public');
        }

        DB::transaction(function() use ($validated, $detail, $buktiPath) {
            $isLunas = ($validated['metode_pembayaran'] === 'cod');
            $updateData = [
                'metode_pembayaran'   => $validated['metode_pembayaran'],
                'persen_dp'           => $validated['persen_dp'] ?? null,
                'nominal_dp'          => $validated['nominal_dp'] ?? null,
                'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'] ?? null,
                'tanggal_pelunasan'   => $validated['tanggal_pelunasan'] ?? null,
                'catatan_pembayaran'  => $validated['catatan_pembayaran'] ?? null,
                'is_lunas'            => $isLunas,
                'lunas_at'            => $isLunas ? now() : null,
            ];
            if ($buktiPath) {
                $updateData['bukti_pembayaran'] = $buktiPath;
            }

            $detail->update($updateData);

            // Check if all details in PO are paid
            $pembelian = $detail->pembelian;
            $allPaid = $pembelian->details()->where('is_lunas', false)->count() === 0;
            if ($allPaid) {
                $pembelian->update([
                    'metode_pembayaran' => 'mix',
                    'is_lunas'          => true,
                    'lunas_at'          => now(),
                ]);
            }
        });

        return redirect()->route('pembelian-kejingga.index')->with('success', 'Pembayaran item barang berhasil dicatat.');
    }

    public function lunasiDetail(Request $request, $detailId)
    {
        if (!auth()->user() || !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan untuk melunasi pembayaran.');
        }

        $detail = PembelianDetail::with('pembelian')->findOrFail($detailId);

        if ((float) $detail->harga <= 0 || empty($detail->supplier_id)) {
            return back()->with('error', '⚠️ Pelunasan tidak dapat dicatat! Nama supplier dan harga barang wajib diisi oleh tim Purchasing terlebih dahulu dengan mengedit PO.');
        }

        if ($detail->is_lunas) {
            return back()->with('error', 'Item barang ini sudah lunas.');
        }

        $request->validate([
            'bukti_pembayaran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti_pembayaran_kejingga', 'public');
        }

        DB::transaction(function() use ($detail, $buktiPath) {
            $updateData = [
                'is_lunas' => true,
                'lunas_at' => now(),
            ];
            if ($buktiPath) {
                $updateData['bukti_pembayaran'] = $buktiPath;
            }
            $detail->update($updateData);

            $pembelian = $detail->pembelian;
            $allPaid = $pembelian->details()->where('is_lunas', false)->count() === 0;
            if ($allPaid) {
                $pembelian->update([
                    'is_lunas' => true,
                    'lunas_at' => now(),
                ]);
            }
        });

        return redirect()->route('pembelian-kejingga.index')->with('success', 'Pelunasan item barang berhasil dicatat.');
    }

    public function bayarMassalDetail(Request $request)
    {
        if (!auth()->user() || !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan untuk memproses pembayaran/pelunasan.');
        }

        $request->validate([
            'detail_ids'       => 'required|array|min:1',
            'detail_ids.*'     => 'required|integer|exists:pembelian_detail,id',
            'bukti_pembayaran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
            'catatan'          => 'nullable|string|max:500',
        ]);

        $details = PembelianDetail::with(['pembelian', 'supplier', 'barang'])
            ->whereIn('id', $request->detail_ids)
            ->get();

        if ($details->isEmpty()) {
            return back()->with('error', 'Tidak ada item barang yang dipilih.');
        }

        // 1. Validasi: Semua item harus memiliki supplier_id yang sama
        $supplierIds = $details->pluck('supplier_id')->filter()->unique();
        if ($supplierIds->count() > 1) {
            return back()->with('error', '⚠️ Gagal! Item yang dipilih harus berasal dari supplier yang sama untuk dapat dibayarkan dalam 1 nota.');
        }

        // 2. Validasi: Pastikan semua item sudah memiliki harga > 0 dan supplier_id terisi
        foreach ($details as $d) {
            if ((float)$d->harga <= 0 || empty($d->supplier_id)) {
                return back()->with('error', "⚠️ Item '{$d->barang->nama}' belum memiliki nama supplier atau harga barang yang valid. Lengkapi terlebih dahulu.");
            }
        }

        // 3. Upload bukti pembayaran / nota jika ada (1 nota untuk semua item terpilih)
        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti_pembayaran_kejingga', 'public');
        }

        DB::transaction(function() use ($details, $buktiPath, $request) {
            $pembelianIds = [];

            foreach ($details as $detail) {
                $updateData = [
                    'is_lunas' => true,
                    'lunas_at' => now(),
                ];

                // Jika metode pembayaran belum diset sebelumnya, set default ke COD/Lunas Langsung
                if (empty($detail->metode_pembayaran)) {
                    $updateData['metode_pembayaran'] = 'cod';
                }

                if ($buktiPath) {
                    $updateData['bukti_pembayaran'] = $buktiPath;
                }

                if (!empty($request->catatan)) {
                    $updateData['catatan_pembayaran'] = $request->catatan;
                }

                $detail->update($updateData);
                $pembelianIds[] = $detail->pembelian_id;
            }

            // Periksa dan update status PO jika seluruh detail di PO tersebut sudah lunas
            $uniquePembelianIds = array_unique($pembelianIds);
            foreach ($uniquePembelianIds as $pId) {
                $po = Pembelian::find($pId);
                if ($po) {
                    $unpaidCount = $po->details()->where('is_lunas', false)->count();
                    if ($unpaidCount === 0) {
                        $po->update([
                            'is_lunas' => true,
                            'lunas_at' => now(),
                        ]);
                    }
                }
            }
        });

        $count = $details->count();
        $supplierName = $details->first()->supplier->nama ?? 'Supplier';
        return redirect()->route('pembelian-kejingga.index')->with('success', "Berhasil melunasi {$count} item barang dari {$supplierName} dalam 1 nota pembayaran.");
    }

    public function inputBarangTerpilih(Request $request, $id)
    {
        $this->authorizeAccess();

        $pembelian = Pembelian::where('gudang_id', 5)->findOrFail($id);

        $request->validate([
            'detail_ids'          => 'required|array|min:1',
            'detail_ids.*'        => 'required|integer|exists:pembelian_detail,id',
            'supplier_id'         => 'nullable|exists:suppliers,id',
            'tanggal_diterima'    => 'nullable|date',
            'items'               => 'required|array',
            'items.*.harga'       => 'nullable',
            'items.*.qty'         => 'nullable',
            'tax_service'         => 'nullable',
            'nomor_nota'          => 'nullable|string|max:100',
            'metode_pembayaran'   => 'nullable|in:cod,termin,dp',
            'is_lunas'            => 'nullable',
            'bukti_pembayaran'    => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti_pembayaran_kejingga', 'public');
        }

        $taxService = 0;
        if ($request->filled('tax_service')) {
            $taxService = $this->parseHarga($request->tax_service);
            if ($taxService < 0) $taxService = 0;
        }

        DB::transaction(function () use ($request, $pembelian, $buktiPath, $taxService) {
            $isLunas = $request->has('is_lunas') && ($request->is_lunas == '1' || $request->is_lunas == 'true' || $request->is_lunas === true);
            $metode = $request->metode_pembayaran ?: ($isLunas ? 'cod' : 'termin');
            $nomorNota = $request->nomor_nota;
            $tanggalDiterima = $request->filled('tanggal_diterima') ? $request->tanggal_diterima : null;

            $changedOldBarangIds = [];

            // Hitung total harga item terpilih untuk alokasi tax_service secara proporsional
            $selectedDetailIds = (array) $request->detail_ids;
            $totalSelectedCount = count($selectedDetailIds);
            $totalSelectedHarga = 0;
            foreach ($selectedDetailIds as $dId) {
                $rawH = $request->items[$dId]['harga'] ?? null;
                $hVal = $this->parseHarga($rawH);
                $totalSelectedHarga += max(0, $hVal);
            }

            $runningTaxAllocated = 0;
            $itemIdx = 0;

            // Kelola item_taxes metadata pada pembelian.keterangan
            $itemTaxes = $this->getItemTaxes($pembelian);
            // Hapus tax lama untuk detail yang sedang diupdate
            foreach ($selectedDetailIds as $dId) {
                unset($itemTaxes[$dId]);
            }

            foreach ($selectedDetailIds as $detailId) {
                $detail = PembelianDetail::where('pembelian_id', $pembelian->id)->find($detailId);
                if (!$detail) continue;
                $itemIdx++;

                $itemInput = $request->items[$detailId] ?? [];

                $qty = isset($itemInput['qty']) ? $this->parseQty($itemInput['qty'], (float) $detail->qty) : (float) $detail->qty;
                if ($qty <= 0) $qty = (float) $detail->qty;

                $rawHarga = isset($itemInput['harga']) ? $itemInput['harga'] : $detail->harga;
                $harga = $this->parseHarga($rawHarga, (float) $detail->harga);
                $hargaPerQty = $qty > 0 ? ($harga / $qty) : 0;

                // Alokasi tax_service spesifik hanya untuk item terpilih
                $itemTax = 0;
                if ($taxService > 0) {
                    if ($totalSelectedCount === 1) {
                        $itemTax = $taxService;
                    } elseif ($itemIdx === $totalSelectedCount) {
                        // Item terakhir menyerap sisa selisih pembulatan
                        $itemTax = max(0, round($taxService - $runningTaxAllocated, 2));
                    } else {
                        if ($totalSelectedHarga > 0) {
                            $itemTax = round($taxService * ($harga / $totalSelectedHarga), 2);
                        } else {
                            $itemTax = round($taxService / $totalSelectedCount, 2);
                        }
                        $runningTaxAllocated += $itemTax;
                    }
                }

                if ($itemTax > 0) {
                    $itemTaxes[$detail->id] = $itemTax;
                }

                $qtyDiterimaInput = isset($itemInput['qty_diterima']) && $itemInput['qty_diterima'] !== '' 
                    ? $this->parseQty($itemInput['qty_diterima'], $qty) 
                    : ((float) $detail->qty_diterima > 0 ? (float) $detail->qty_diterima : $qty);

                $selectedSupplierId = $request->filled('supplier_id') ? (int) $request->supplier_id : ($detail->supplier_id ?: $pembelian->supplier_id);

                $updateData = [
                    'supplier_id'         => $selectedSupplierId ?: $detail->supplier_id,
                    'qty'                 => $qty,
                    'qty_diterima'        => $qtyDiterimaInput,
                    'harga'               => $harga,
                    'harga_per_qty'       => $hargaPerQty,
                    'metode_pembayaran'   => $metode,
                ];

                if ($tanggalDiterima) {
                    $updateData['tanggal_diterima'] = $tanggalDiterima;
                }

                $oldBarangIdBeforeUpdate = (int) $detail->barang_id;

                // Penyesuaian fleksibel ganti barang jika barang diubah
                if (!empty($itemInput['barang_id']) && (int) $itemInput['barang_id'] !== $oldBarangIdBeforeUpdate) {
                    $newBarang = MasterBarang::withoutGlobalScopes()->find($itemInput['barang_id']);
                    if ($newBarang) {
                        $changedOldBarangIds[] = $oldBarangIdBeforeUpdate;
                        $updateData['barang_id']          = $newBarang->id;
                        $updateData['satuan_pembelian']   = $newBarang->satuan_pembelian ?: ($newBarang->satuan ?: 'pcs');
                        $updateData['konversi_pembelian'] = $newBarang->konversi_pembelian > 0 ? (float) $newBarang->konversi_pembelian : 1.00;
                    }
                }

                if (!empty($nomorNota)) {
                    $updateData['catatan_pembayaran'] = $nomorNota;
                }

                if ($buktiPath) {
                    $updateData['bukti_pembayaran'] = $buktiPath;
                }

                if ($isLunas) {
                    $updateData['is_lunas'] = true;
                    $updateData['lunas_at'] = now();
                } else {
                    $updateData['is_lunas'] = false;
                    $updateData['lunas_at'] = null;
                }

                $detail->update($updateData);

                // Jika barang_id diganti, hapus mutasi transaksi_stok barang lama milik PO ini
                if ($oldBarangIdBeforeUpdate !== (int) $detail->barang_id) {
                    $this->deleteDetailTransaksiStok($pembelian, $oldBarangIdBeforeUpdate);
                }

                // Sinkronisasi batch dan transaksi stok penerimaan jika item ini telah diterima di Gudang Kejingga
                $konversi = floatval($detail->konversi_pembelian ?? 1);
                if ($konversi <= 0) $konversi = 1.0;
                $effectiveQty = $qtyDiterimaInput > 0 ? $qtyDiterimaInput : $qty;
                $qtyMasukStok = round($effectiveQty * $konversi, 4);
                $hargaPerQtyStok = ($qtyMasukStok > 0 && $harga > 0) ? round($harga / $qtyMasukStok, 4) : ($konversi > 0 ? round($hargaPerQty / $konversi, 4) : $hargaPerQty);

                $targetTxTanggal = $tanggalDiterima ?: ($detail->tanggal_diterima ?: $pembelian->tanggal);
                $targetTxDateTime = $targetTxTanggal
                    ? (date('Y-m-d', strtotime((string) $targetTxTanggal)) . ' 08:00:00')
                    : now()->format('Y-m-d H:i:s');
                $targetDivisiId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $detail->barang_id) ?: (\App\Models\GudangDivisi::where('gudang_id', 5)->value('id') ?: null));

                // Sinkronkan atau buat transaksi_stok penerimaan / pembelian_kejingga
                $this->syncDetailTransaksiStok(
                    $pembelian,
                    (int) $detail->barang_id,
                    $qtyMasukStok,
                    $harga,
                    $targetTxDateTime,
                    $targetDivisiId,
                    $effectiveQty > 0
                );

                // Update atau sinkronkan batch di stok_gudang_batch
                $batches = \App\Models\StokGudangBatch::where('pembelian_detail_id', $detail->id)->get();
                if ($batches->isEmpty()) {
                    $batches = \App\Models\StokGudangBatch::where('pembelian_id', $pembelian->id)
                        ->where('barang_id', $detail->barang_id)
                        ->get();
                }

                if ($batches->isNotEmpty()) {
                    foreach ($batches as $batch) {
                        $newSisa = max(0, $qtyMasukStok - (float)$batch->qty_keluar);
                        $bUp = [
                            'barang_id'     => $detail->barang_id,
                            'supplier_id'   => $selectedSupplierId ?: $batch->supplier_id,
                            'qty_masuk'     => $qtyMasukStok,
                            'qty_sisa'      => $newSisa,
                            'harga_per_qty' => $hargaPerQtyStok,
                            'is_habis'      => ($newSisa <= 0),
                            'created_at'    => $targetTxDateTime,
                        ];
                        if ($targetDivisiId) {
                            $bUp['divisi_id'] = $targetDivisiId;
                        }
                        $batch->update($bUp);
                    }
                } elseif ($effectiveQty > 0) {
                    \App\Models\StokGudangBatch::create([
                        'gudang_id'           => 5,
                        'divisi_id'           => $targetDivisiId,
                        'supplier_id'         => $selectedSupplierId ?: $pembelian->supplier_id,
                        'barang_id'           => $detail->barang_id,
                        'pembelian_id'        => $pembelian->id,
                        'pembelian_detail_id' => $detail->id,
                        'batch_number'        => ($detail->batch_number ?: date('Ymd') . '-PBKJG' . rand(100, 999)) . '-RCV-' . rand(10, 99),
                        'qty_masuk'           => $qtyMasukStok,
                        'qty_keluar'          => 0,
                        'qty_sisa'            => $qtyMasukStok,
                        'harga_per_qty'       => $hargaPerQtyStok,
                        'is_habis'            => false,
                        'created_at'          => $targetTxDateTime,
                    ]);
                }

                // Update penerimaan_pembelian_detail jika ada
                $rcvDet = \App\Models\PenerimaanPembelianDetail::where('pembelian_detail_id', $detail->id)->first();
                if ($rcvDet) {
                    $rcvDet->update([
                        'barang_id'     => $detail->barang_id,
                        'qty'           => $effectiveQty,
                        'harga_per_qty' => $hargaPerQty,
                    ]);
                }
            }

            // Sinkronisasi ringkasan stok & HPP FIFO untuk semua item yang diperbarui
            $fifoService = app(\App\Services\FifoService::class);
            foreach ($selectedDetailIds as $detailId) {
                $det = PembelianDetail::find($detailId);
                if ($det) {
                    $detDivId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $det->barang_id) ?: (\App\Models\GudangDivisi::where('gudang_id', 5)->value('id') ?: null));
                    \App\Models\StokGudang::reconcileStockSummary($det->barang_id, 5, $detDivId);
                    $fifoService->syncBarangHpp((int) $det->barang_id);
                }
            }

            // Sinkronisasi stok & HPP jika ada barang yang diganti
            foreach (array_unique($changedOldBarangIds) as $oldBId) {
                $oldDivId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $oldBId) ?: null);
                \App\Models\StokGudang::reconcileStockSummary($oldBId, 5, $oldDivId);
                $fifoService->syncBarangHpp($oldBId);
            }

            // Simpan mapping item_taxes ke metadata pembelian
            $this->setItemTaxes($pembelian, $itemTaxes);

            // Hitung akumulasi total tax_service dari seluruh item
            $pembelian->tax_service = (float) array_sum($itemTaxes);

            // Total PO = total harga seluruh detail + total tax_service seluruh detail
            $totalDetails = (float) $pembelian->details()->sum('harga');
            $pembelian->total = $totalDetails + $pembelian->tax_service;

            if (empty($pembelian->supplier_id) && !empty($selectedSupplierId)) {
                $pembelian->supplier_id = $selectedSupplierId;
            }

            $unpaidCount = $pembelian->details()->where('is_lunas', false)->count();
            if ($unpaidCount === 0 && $pembelian->details()->count() > 0) {
                $pembelian->is_lunas = true;
                $pembelian->lunas_at = now();
            } else {
                $pembelian->is_lunas = false;
                $pembelian->lunas_at = null;
            }

            $pembelian->save();
        });

        $count = count($request->detail_ids);
        return redirect()->back()
            ->with('success', "Berhasil memperbarui data {$count} barang terpilih untuk PO {$pembelian->kode_pembelian}.")
            ->with('reopen_po_id', $pembelian->id);
    }

    public function destroyDetail($detailId)
    {
        $this->authorizeAccess();

        $detail = PembelianDetail::with('pembelian.details.barang')->findOrFail($detailId);
        $pembelian = $detail->pembelian;

        if ($pembelian->isTerkunci() && !(auth()->user() && auth()->user()->isSuperAdmin())) {
            return back()->with('error', 'Item tidak dapat dihapus karena PO ' . $pembelian->kode_pembelian . ' sudah dikunci.');
        }

        if ((float) ($detail->qty_diterima ?? 0) > 0) {
            return back()->with('error', 'Item ' . ($detail->barang->nama ?? '') . ' sudah pernah diterima fisiknya dan tidak dapat dihapus.');
        }

        if ($pembelian->details->count() <= 1) {
            return back()->with('error', 'PO harus memiliki minimal 1 item barang. Jika ingin membatalkan seluruh PO, silakan gunakan tombol Hapus PO.');
        }

        $barangId = (int) $detail->barang_id;
        $barangNama = $detail->barang->nama ?? 'Barang';

        DB::transaction(function () use ($detail, $pembelian, $barangId) {
            $deletedDetailId = $detail->id;
            $detail->delete();

            // Bersihkan tax detail dari metadata
            $itemTaxes = $this->getItemTaxes($pembelian);
            unset($itemTaxes[$deletedDetailId]);
            $this->setItemTaxes($pembelian, $itemTaxes);

            // Hitung ulang total PO dan tax_service
            $totalDetails = (float) $pembelian->details()->sum('harga');
            $pembelian->tax_service = (float) array_sum($itemTaxes);
            $pembelian->total = $totalDetails + $pembelian->tax_service;
            $pembelian->save();

            // Sinkronisasi HPP barang sesuai FIFO
            app(\App\Services\FifoService::class)->syncBarangHpp($barangId);
        });

        return redirect()->route('pembelian-kejingga.index')
            ->with('success', "Barang {$barangNama} berhasil dihapus dari PO {$pembelian->kode_pembelian}.");
    }

    public function uploadBuktiDetail(Request $request, $detailId)
    {
        if (!auth()->user() || !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan mengunggah bukti pembayaran.');
        }

        $detail = PembelianDetail::findOrFail($detailId);

        $request->validate([
            'bukti_pembayaran' => 'required|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
        ]);

        if ($request->hasFile('bukti_pembayaran')) {
            $path = $request->file('bukti_pembayaran')->store('bukti_pembayaran_kejingga', 'public');
            $detail->update(['bukti_pembayaran' => $path]);
        }

        return redirect()->route('pembelian-kejingga.index')->with('success', 'Bukti pembayaran / nota berhasil diunggah.');
    }

    // ==========================================
    // TERIMA BARANG PER ITEM DETAIL & PENYELARASAN (SUPER ADMIN)
    // ==========================================
    public function terimaDetail(Request $request, $detailId)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');
        if (!$isSuperAdmin) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan untuk mengonfirmasi atau menyelaraskan penerimaan barang.');
        }

        $detail = PembelianDetail::with(['pembelian', 'barang'])->findOrFail($detailId);
        $pembelian = $detail->pembelian;

        // Auto-assign metode_pembayaran jika kosong agar tidak memblokir penyelarasan
        if (empty($detail->metode_pembayaran)) {
            $detail->update([
                'metode_pembayaran' => $pembelian->metode_pembayaran ?: 'cod',
            ]);
            $detail->refresh();
        }

        $request->validate([
            'qty_diterima'     => 'required|numeric|min:0.01',
            'tanggal_diterima' => 'nullable|date',
        ]);

        $qtyBaruInput    = floatval($request->qty_diterima);
        $oldQtyDiterima  = floatval($detail->qty_diterima ?? 0);
        $isEditMode      = ($oldQtyDiterima > 0);
        $tglDiterima     = $request->tanggal_diterima ? \Carbon\Carbon::parse($request->tanggal_diterima) : ($pembelian->tanggal ? \Carbon\Carbon::parse($pembelian->tanggal) : now());
        $tglDiterimaDate = $tglDiterima->toDateString();
        $targetTxDateTime = $tglDiterimaDate . ' ' . date('H:i:s');

        DB::transaction(function () use ($detail, $pembelian, $qtyBaruInput, $oldQtyDiterima, $isEditMode, $tglDiterimaDate, $targetTxDateTime) {
            $konversi = floatval($detail->konversi_pembelian ?? 1);
            if ($konversi <= 0) $konversi = 1.0;

            $targetDivisiId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $detail->barang_id) ?: 4);

            if ($isEditMode) {
                // ==========================================
                // 1. MODE EDIT / PENYELARASAN TANGGAL & QTY
                // ==========================================
                $newQtyDiterima     = $qtyBaruInput;
                $diffQty            = $newQtyDiterima - $oldQtyDiterima;
                $diffQtyStok        = $diffQty * $konversi;
                $newQtyMasukStok    = $newQtyDiterima * $konversi;
                $hargaPerQtyStok    = floatval($detail->harga_per_qty) / $konversi;
                $totalHargaDiterima = round($newQtyDiterima * floatval($detail->harga_per_qty), 2);

                // Update detail pembelian
                $detailUpdateData = [
                    'qty_diterima' => $newQtyDiterima,
                ];
                if ($newQtyDiterima > floatval($detail->qty)) {
                    $detailUpdateData['qty']   = $newQtyDiterima;
                    $detailUpdateData['harga'] = $totalHargaDiterima;
                }
                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $detailUpdateData['tanggal_diterima'] = $tglDiterimaDate;
                }
                $detail->update($detailUpdateData);

                // Update batch FIFO yang ada atau buat baru jika belum ada
                $batch = StokGudangBatch::where('pembelian_detail_id', $detail->id)->first();
                if ($batch) {
                    if ($diffQty != 0) {
                        $batch->qty_masuk = max(0, floatval($batch->qty_masuk) + $diffQtyStok);
                        $batch->qty_sisa  = max(0, floatval($batch->qty_sisa) + $diffQtyStok);
                        $batch->is_habis  = ($batch->qty_sisa <= 0);
                    }
                    $batch->created_at = $targetTxDateTime;
                    $batch->updated_at = $targetTxDateTime;
                    $batch->divisi_id  = $targetDivisiId;
                    $batch->save();
                } else {
                    StokGudangBatch::create([
                        'gudang_id'           => 5,
                        'divisi_id'           => $targetDivisiId,
                        'supplier_id'         => $detail->supplier_id ?: $pembelian->supplier_id,
                        'barang_id'           => $detail->barang_id,
                        'pembelian_id'        => $pembelian->id,
                        'pembelian_detail_id' => $detail->id,
                        'batch_number'        => ($detail->batch_number ?: date('Ymd') . '-PBKJG' . rand(100, 999)) . '-RCV-' . rand(10, 99),
                        'qty_masuk'           => $newQtyMasukStok,
                        'qty_keluar'          => 0,
                        'qty_sisa'            => $newQtyMasukStok,
                        'harga_per_qty'       => $hargaPerQtyStok,
                        'is_habis'            => false,
                        'created_at'          => $targetTxDateTime,
                        'updated_at'          => $targetTxDateTime,
                    ]);
                }

                // Update stok fisik gudang jika terjadi perubahan kuantitas
                if ($diffQtyStok != 0) {
                    $stokGudang = StokGudang::firstOrCreate(
                        ['barang_id' => $detail->barang_id, 'gudang_id' => 5, 'divisi_id' => $targetDivisiId],
                        ['jumlah' => 0]
                    );
                    if ($diffQtyStok > 0) {
                        $stokGudang->increment('jumlah', $diffQtyStok);
                    } else {
                        $stokGudang->decrement('jumlah', abs($diffQtyStok));
                    }
                }

                // Sinkronkan atau buat transaksi_stok
                $this->syncDetailTransaksiStok(
                    $pembelian,
                    (int) $detail->barang_id,
                    $newQtyMasukStok,
                    $totalHargaDiterima,
                    $targetTxDateTime,
                    $targetDivisiId,
                    true
                );

                // Update penerimaan_pembelian header & detail
                $penerimaan = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->first();
                if ($penerimaan) {
                    $penerimaan->update([
                        'tanggal'    => $tglDiterimaDate,
                        'updated_at' => $targetTxDateTime,
                    ]);
                    $rcvDet = \App\Models\PenerimaanPembelianDetail::where('penerimaan_pembelian_id', $penerimaan->id)
                        ->where('pembelian_detail_id', $detail->id)
                        ->first();
                    if ($rcvDet) {
                        $rcvDet->update([
                            'qty'           => $newQtyDiterima,
                            'harga_per_qty' => floatval($detail->harga_per_qty),
                        ]);
                    }
                }
            } else {
                // ==========================================
                // 2. MODE TERIMA AWAL
                // ==========================================
                $newQtyDiterima     = $qtyBaruInput;
                $newQtyMasukStok    = $newQtyDiterima * $konversi;
                $hargaPerQtyStok    = floatval($detail->harga_per_qty) / $konversi;
                $totalHargaDiterima = round($newQtyDiterima * floatval($detail->harga_per_qty), 2);

                $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
                while (DB::table('penerimaan_pembelian')->where('no_penerimaan', $noPenerimaan)->exists()) {
                    $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
                }

                $penerimaan = \App\Models\PenerimaanPembelian::create([
                    'pembelian_id'  => $pembelian->id,
                    'no_penerimaan' => $noPenerimaan,
                    'tanggal'       => $tglDiterimaDate,
                    'created_by'    => auth()->id() ?? 1,
                    'created_at'    => $targetTxDateTime,
                    'updated_at'    => $targetTxDateTime,
                ]);

                $detailUpdateData = [
                    'qty_diterima' => $newQtyDiterima,
                ];
                if ($newQtyDiterima > floatval($detail->qty)) {
                    $detailUpdateData['qty']   = $newQtyDiterima;
                    $detailUpdateData['harga'] = $totalHargaDiterima;
                }
                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $detailUpdateData['tanggal_diterima'] = $tglDiterimaDate;
                }
                $detail->update($detailUpdateData);

                $penerimaan->details()->create([
                    'pembelian_detail_id' => $detail->id,
                    'barang_id'           => $detail->barang_id,
                    'qty'                 => $newQtyDiterima,
                    'harga_per_qty'       => floatval($detail->harga_per_qty)
                ]);

                StokGudangBatch::create([
                    'gudang_id'           => 5,
                    'divisi_id'           => $targetDivisiId,
                    'supplier_id'         => $detail->supplier_id ?: $pembelian->supplier_id,
                    'barang_id'           => $detail->barang_id,
                    'pembelian_id'        => $pembelian->id,
                    'pembelian_detail_id' => $detail->id,
                    'batch_number'        => ($detail->batch_number ?: date('Ymd') . '-PBKJG' . rand(100, 999)) . '-RCV-' . rand(10, 99),
                    'qty_masuk'           => $newQtyMasukStok,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $newQtyMasukStok,
                    'harga_per_qty'       => $hargaPerQtyStok,
                    'is_habis'            => false,
                    'created_at'          => $targetTxDateTime,
                    'updated_at'          => $targetTxDateTime,
                ]);

                $this->stockService->stockIn([
                    'barang_id'        => $detail->barang_id,
                    'gudang_tujuan_id' => 5,
                    'divisi_tujuan_id' => $targetDivisiId,
                    'qty'              => $newQtyMasukStok,
                    'total_harga'      => $totalHargaDiterima,
                    'source_type'      => 'pembelian_kejingga',
                    'source_id'        => $pembelian->id,
                    'user_id'          => auth()->id() ?? 1,
                    'tanggal'          => $targetTxDateTime,
                ]);
            }

            // Rekonsiliasi saldo fisik dan sinkronisasi HPP FIFO
            StokGudang::reconcileStockSummary($detail->barang_id, 5, $targetDivisiId);
            app(\App\Services\FifoService::class)->syncBarangHpp((int) $detail->barang_id);

            // Cek apakah seluruh item di PO sudah diterima penuh
            $allFullyReceived = true;
            foreach ($pembelian->details()->get() as $det) {
                if (floatval($det->qty_diterima) < floatval($det->qty)) {
                    $allFullyReceived = false;
                    break;
                }
            }

            $pembelian->update([
                'is_diterima'   => $allFullyReceived,
                'diterima_at'   => $allFullyReceived ? $targetTxDateTime : $pembelian->diterima_at,
                'diterima_oleh' => auth()->id() ?? 1,
            ]);
        });

        $actionWord = $isEditMode ? 'diselaraskan' : 'diterima';
        return redirect()->route('pembelian-kejingga.index')->with('success', "Penerimaan barang {$detail->barang->nama} berhasil {$actionWord} ke tanggal {$tglDiterimaDate} (Qty: {$qtyBaruInput}).");
    }

    // ==========================================
    // SINKRONISASI TANGGAL PENERIMAAN SEMUA ITEM KE TANGGAL PO (1-CLICK SUPER ADMIN)
    // ==========================================
    public function syncTanggalTerima(Request $request, $id)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');
        if (!$isSuperAdmin) {
            return back()->with('error', 'Hanya Super Admin yang diizinkan untuk menyelaraskan tanggal penerimaan.');
        }

        $pembelian = Pembelian::with(['details.barang'])->where('gudang_id', 5)->findOrFail($id);

        $targetDate = $request->input('tanggal', $pembelian->tanggal);
        if (!$targetDate) {
            $targetDate = date('Y-m-d');
        }
        $targetDateStr = date('Y-m-d', strtotime($targetDate));
        $targetDateTime = $targetDateStr . ' 08:00:00';

        DB::transaction(function () use ($pembelian, $targetDateStr, $targetDateTime) {
            $targetDivisiId = $pembelian->divisi_id ?: 5;

            $pembelian->update([
                'is_diterima'   => true,
                'diterima_at'   => $targetDateTime,
                'diterima_oleh' => auth()->id() ?? ($pembelian->diterima_oleh ?: 1),
            ]);

            // Header penerimaan pembelian
            $penerimaan = \App\Models\PenerimaanPembelian::where('pembelian_id', $pembelian->id)->first();
            if ($penerimaan) {
                $penerimaan->update([
                    'tanggal'    => $targetDateStr,
                    'created_at' => $targetDateTime,
                    'updated_at' => $targetDateTime,
                ]);
            }

            foreach ($pembelian->details as $detail) {
                $itemDivisiId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang(5, $detail->barang_id) ?: (\App\Models\GudangDivisi::where('gudang_id', 5)->value('id') ?: null));

                $detailUpdate = [];
                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $detailUpdate['tanggal_diterima'] = $targetDateStr;
                }
                if (floatval($detail->qty_diterima) < floatval($detail->qty)) {
                    $detailUpdate['qty_diterima'] = $detail->qty;
                }
                if (!empty($detailUpdate)) {
                    $detail->update($detailUpdate);
                }

                // Batch FIFO
                $batches = StokGudangBatch::where('pembelian_detail_id', $detail->id)->get();
                foreach ($batches as $b) {
                    $b->created_at = $targetDateTime;
                    $b->updated_at = $targetDateTime;
                    $b->divisi_id  = $itemDivisiId;
                    $b->save();
                }

                $konv = floatval($detail->konversi_pembelian ?: 1);
                $effectiveQty = floatval($detail->qty_diterima > 0 ? $detail->qty_diterima : $detail->qty);
                $txQty = round($effectiveQty * $konv, 4);

                // Transaksi stok
                $this->syncDetailTransaksiStok(
                    $pembelian,
                    (int) $detail->barang_id,
                    $txQty,
                    (float) $detail->harga,
                    $targetDateTime,
                    $itemDivisiId,
                    $effectiveQty > 0
                );

                // Reconcile
                StokGudang::reconcileStockSummary($detail->barang_id, 5, $itemDivisiId);
                app(\App\Services\FifoService::class)->syncBarangHpp((int) $detail->barang_id);
            }
        });

        return redirect()->route('pembelian-kejingga.index')->with('success', "Seluruh item penerimaan PO {$pembelian->kode_pembelian} berhasil diselaraskan ke tanggal {$targetDateStr}.");
    }

    // ==========================================
    // TERIMA SEMUA BARANG DALAM PURCHASE ORDER KEJINGGA (DARI HALAMAN DEPAN)
    // ==========================================
    public function terima(Request $request, $id)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');
        $roleName = $user?->role?->nama ?? '';
        $isKejinggaUser = in_array($roleName, ['Kepala Outlet Kejingga', 'Operasional Kejingga', 'Super Admin', 'Superadmin', 'Administrator']);

        if (!$isKejinggaUser) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk menerima barang pembelian Kejingga.');
        }

        $pembelian = Pembelian::with('details.barang')->findOrFail($id);
        $tglDiterima = $request->filled('tanggal_diterima') ? \Carbon\Carbon::parse($request->tanggal_diterima) : now();
        $qtyDiterimaMap = $request->input('qty_diterima', []);

        DB::transaction(function () use ($pembelian, $tglDiterima, $qtyDiterimaMap) {
            $gudangId = $pembelian->gudang_id ?: (\App\Models\MasterGudang::where('nama', 'like', '%Kejingga%')->value('id') ?? 5);

            $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
            while (DB::table('penerimaan_pembelian')->where('no_penerimaan', $noPenerimaan)->exists()) {
                $noPenerimaan = 'RCV-KJG-' . date('Ymd') . '-' . rand(100, 999);
            }

            $penerimaan = \App\Models\PenerimaanPembelian::create([
                'pembelian_id'  => $pembelian->id,
                'no_penerimaan' => $noPenerimaan,
                'tanggal'       => $tglDiterima,
                'created_by'    => auth()->id() ?? 1
            ]);

            foreach ($pembelian->details as $detail) {
                $sisaPesanan = max(0, floatval($detail->qty) - floatval($detail->qty_diterima));
                if ($sisaPesanan <= 0) {
                    continue;
                }

                if (!empty($qtyDiterimaMap) && isset($qtyDiterimaMap[$detail->id])) {
                    $qtyBaruInput = floatval($qtyDiterimaMap[$detail->id]);
                } else {
                    $qtyBaruInput = $sisaPesanan;
                }

                if ($qtyBaruInput <= 0) {
                    continue;
                }

                $qtyBaruInput = min($qtyBaruInput, $sisaPesanan);

                $accReceived = floatval($detail->qty_diterima ?? 0);
                $detailUpdateData = [
                    'qty_diterima' => $accReceived + $qtyBaruInput,
                ];
                if (Schema::hasColumn('pembelian_detail', 'tanggal_diterima')) {
                    $detailUpdateData['tanggal_diterima'] = $tglDiterima;
                }
                $detail->update($detailUpdateData);

                $penerimaan->details()->create([
                    'pembelian_detail_id' => $detail->id,
                    'barang_id'           => $detail->barang_id,
                    'qty'                 => $qtyBaruInput,
                    'harga_per_qty'       => floatval($detail->harga_per_qty)
                ]);

                $totalHargaDiterima = round($qtyBaruInput * floatval($detail->harga_per_qty), 2);
                $konversi = floatval($detail->konversi_pembelian ?? 1);
                if ($konversi <= 0) $konversi = 1;

                $qtyMasukStok = $qtyBaruInput * $konversi;
                $hargaPerQtyStok = floatval($detail->harga_per_qty) / $konversi;

                $targetDivisiId = $pembelian->divisi_id ?: (\App\Models\MasterGudang::resolveDivisiIdForBarang($gudangId, $detail->barang_id) ?: 4);
                $targetTxTanggal = $tglDiterima ?: ($detail->tanggal_diterima ?: $pembelian->tanggal);

                StokGudangBatch::create([
                    'gudang_id'           => $gudangId,
                    'divisi_id'           => $targetDivisiId,
                    'supplier_id'         => $detail->supplier_id ?: $pembelian->supplier_id,
                    'barang_id'           => $detail->barang_id,
                    'pembelian_id'        => $pembelian->id,
                    'pembelian_detail_id' => $detail->id,
                    'batch_number'        => $detail->batch_number . '-RCV-' . rand(10, 99),
                    'qty_masuk'           => $qtyMasukStok,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $qtyMasukStok,
                    'harga_per_qty'       => $hargaPerQtyStok,
                    'is_habis'            => false,
                    'created_at'          => $targetTxTanggal ? date('Y-m-d H:i:s', strtotime($targetTxTanggal)) : now(),
                ]);

                $this->stockService->stockIn([
                    'barang_id'       => $detail->barang_id,
                    'gudang_tujuan_id'=> $gudangId,
                    'divisi_tujuan_id'=> $targetDivisiId,
                    'qty'             => $qtyMasukStok,
                    'total_harga'     => $totalHargaDiterima,
                    'source_type'     => 'pembelian_kejingga',
                    'source_id'       => $pembelian->id,
                    'user_id'         => auth()->id() ?? 1,
                    'tanggal'         => $targetTxTanggal,
                ]);

                // Sinkronisasi HPP barang sesuai FIFO
                app(\App\Services\FifoService::class)->syncBarangHpp((int) $detail->barang_id);
            }

            // Check if all items in PO are fully received
            $allFullyReceived = true;
            foreach ($pembelian->details()->get() as $det) {
                if (floatval($det->qty_diterima) < floatval($det->qty)) {
                    $allFullyReceived = false;
                    break;
                }
            }

            $pembelian->update([
                'is_diterima'   => $allFullyReceived,
                'diterima_at'   => $allFullyReceived ? now() : $pembelian->diterima_at,
                'diterima_oleh' => auth()->id() ?? 1
            ]);
        });

        return redirect()->route('pembelian-kejingga.index')->with('success', "Barang Purchase Order {$pembelian->kode_pembelian} berhasil diterima dan stok telah masuk ke Gudang Kejingga.");
    }
}
