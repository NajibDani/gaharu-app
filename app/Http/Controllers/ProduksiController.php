<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WorkOrder;
use App\Models\WorkOrderDetail;
use App\Models\MasterBarang;
use App\Models\MasterGudang;
use App\Models\ResepBahanBaku;
use App\Models\StokGudang;
use App\Models\StokGudangBatch;
use App\Models\TransaksiStok;
use App\Models\Produksi;
use App\Models\ProduksiDetail;
use App\Models\ProduksiPesanan;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use App\Models\Pengiriman;
use Illuminate\Support\Facades\DB;

class ProduksiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. HALAMAN UNIFIED B2B PRODUKSI (Order Masuk, Work Orders, & Riwayat)
    |--------------------------------------------------------------------------
    */
    public function index(Request $request)
    {
        MasterBarang::syncAllResepIds();

        $search = $request->query('search');
        $customerId = $request->query('customer_id');

        // 1. Pesanan Cold Kitchen yang Pending / Siap dibuatkan WO (belum pernah dibuatkan WO)
        $pesananQuery = \App\Models\Pesanan::where(function($q) {
                $q->where('tipe_pesanan', 'b2b')->orWhereNull('tipe_pesanan');
            })
            ->with(['details.produk', 'customer'])
            ->whereIn('status_pesanan', ['pending', 'Draft', 'Siap diproduksi'])
            ->whereDoesntHave('workOrderDetails');

        if ($customerId) {
            $pesananQuery->where('customer_id', $customerId);
        }

        $pesananB2BPending = $pesananQuery
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'pesanan_page')
            ->withQueryString();

        // Hitung sisa kebutuhan WO per pesanan dan per detail
        $pesananB2BPending->getCollection()->transform(function($p) {
            $totalPesananQty = 0;
            $totalSudahWoQty = 0;

            foreach ($p->details as $detail) {
                $sudahWo = WorkOrderDetail::where('pesanan_id', $p->id)
                    ->where('produk_id', $detail->produk_id)
                    ->sum('qty_rencana');
                
                $detail->qty_sudah_wo = floatval($sudahWo);
                $detail->sisa_wo_qty = max(0, floatval($detail->qty) - floatval($sudahWo));

                $totalPesananQty += floatval($detail->qty);
                $totalSudahWoQty += floatval($sudahWo);
            }

            $p->total_sisa_wo = max(0, $totalPesananQty - $totalSudahWoQty);
            $p->is_fully_wo = ($p->total_sisa_wo <= 0 && $totalPesananQty > 0);
            $p->is_partial_wo = ($totalSudahWoQty > 0 && $p->total_sisa_wo > 0);

            return $p;
        });

        // 2. Filter Work Order Cold Kitchen
        $queryWo = WorkOrder::with(['details.pesanan.customer', 'details.produk.resep.bahan', 'details.produk.resepBtklBop'])
            ->where(function($q) {
                $q->whereHas('details.pesanan', function($pq) {
                    $pq->where('tipe_pesanan', 'b2b')->orWhereNull('tipe_pesanan');
                })->orWhereDoesntHave('details.pesanan');
            });

        if ($customerId) {
            $queryWo->whereHas('details.pesanan', function($pq) use ($customerId) {
                $pq->where('customer_id', $customerId);
            });
        }

        if ($search) {
            $queryWo->where('kode_wo', 'like', '%' . $search . '%');
        }

        $woList = $queryWo->latest()->paginate(10, ['*'], 'wo_page')->withQueryString();

        $gudangCold = MasterGudang::where('nama', 'like', '%Cold Kitchen%')->first();
        $gudangColdId = $gudangCold ? $gudangCold->id : 4;
        $gudangB2BId = $gudangColdId; // Gudang Cold Kitchen
        $fifoService = app(\App\Services\FifoService::class);

        // Hitung progress produksi & ketersediaan bahan baku untuk setiap WO
        $woList->getCollection()->transform(function($wo) use ($gudangB2BId, $fifoService) {
            $firstDetail = $wo->details->first();
            $customer = $firstDetail && $firstDetail->pesanan ? $firstDetail->pesanan->customer : null;
            $wo->customer_nama = $customer ? ($customer->nama ?? $customer->name ?? 'Customer B2B') : 'Customer B2B';
            $wo->pesanan_kode  = $firstDetail && $firstDetail->pesanan ? $firstDetail->pesanan->kode_pesanan : '-';
            $wo->pesanan_catatan = $firstDetail && $firstDetail->pesanan ? $firstDetail->pesanan->catatan : null;

            $totalTarget = 0;
            $totalSelesai = 0;
            $totalSisa = 0;
            $grandTotalHpp = 0;
            $grandTotalHargaJual = 0;
            $grandTotalLaba = 0;

            $itemsProgress = [];
            $agregatKebutuhan = [];
            $rekapBahanMap = [];

            foreach ($wo->details as $wod) {
                $target = floatval($wod->qty_rencana);
                $alokasiRows = DB::table('alokasi_produksi_pesanan')
                    ->where('pesanan_id', $wod->pesanan_id)
                    ->where('produk_id', $wod->produk_id)
                    ->get();
                $sudah = floatval($alokasiRows->sum('qty_alokasi') ?? 0);
                $sisa = max(0, $target - $sudah);

                // Hitung HPP Satuan dari alokasi produksi pesanan atau FIFO Service resep
                $hppSatuan = 0;
                $totalHppAlokasi = floatval($alokasiRows->sum('total_hpp_alokasi') ?? 0);
                if ($sudah > 0 && $totalHppAlokasi > 0) {
                    $hppSatuan = $totalHppAlokasi / $sudah;
                } else {
                    $hppResep = $fifoService->getHppResepBsj($wod->produk_id);
                    if ($hppResep > 0) {
                        $hppSatuan = $hppResep;
                    } else {
                        $hppSatuan = floatval($wod->produk->hpp_referensi ?? 0);
                    }
                }

                // Tentukan Harga Jual B2B
                $customerId = $wod->pesanan ? $wod->pesanan->customer_id : null;
                $customerNama = $wod->pesanan && $wod->pesanan->customer ? ($wod->pesanan->customer->nama ?? '') : '';
                $isCustomerKejingga = stripos($customerNama, 'kejingga') !== false;
                $isMengikutiHpp = \App\Models\HargaBarangB2b::isMengikutiHpp($customerId, $wod->produk_id);

                $hargaJual = 0;
                if ($wod->pesanan_id) {
                    $pesDetailHarga = \App\Models\PesananDetail::where('pesanan_id', $wod->pesanan_id)
                        ->where('produk_id', $wod->produk_id)
                        ->value('harga');
                    if ($pesDetailHarga !== null && floatval($pesDetailHarga) > 0) {
                        $hargaJual = floatval($pesDetailHarga);
                    }
                }
                if ($hargaJual <= 0) {
                    $hargaJual = \App\Models\HargaBarangB2b::getHargaB2b($customerId, $wod->produk_id);
                }

                // Normalisasi jika harga B2B sama dengan HPP atau jika HPP satuan terdistorsi anomali
                if ($isMengikutiHpp || $isCustomerKejingga) {
                    if ($hargaJual > 0) {
                        $hppSatuan = $hargaJual;
                    }
                } elseif ($hargaJual > 0 && $hppSatuan > ($hargaJual * 2)) {
                    $refHpp = $fifoService->getHppResepBsj($wod->produk_id);
                    $hppSatuan = ($refHpp > 0 && $refHpp <= $hargaJual) ? $refHpp : $hargaJual;
                }

                $qtyForHpp = $sudah > 0 ? $sudah : $target;
                $totalHppItem = $hppSatuan * $qtyForHpp;
                $grandTotalHpp += $totalHppItem;

                $totalHargaJualItem = $hargaJual * $qtyForHpp;
                $totalLabaItem = $totalHargaJualItem - $totalHppItem;
                $marginPersenItem = $totalHargaJualItem > 0 ? round(($totalLabaItem / $totalHargaJualItem) * 100, 1) : 0;

                $grandTotalHargaJual += $totalHargaJualItem;
                $grandTotalLaba += $totalLabaItem;

                $totalTarget += $target;
                $totalSelesai += $sudah;
                $totalSisa += $sisa;

                $itemsProgress[] = [
                    'produk_id'        => $wod->produk_id,
                    'kode_barang'      => $wod->produk->kode_barang ?? 'N/A',
                    'nama_produk'      => $wod->produk->nama ?? 'N/A',
                    'satuan'           => $wod->produk->satuan ?? 'pcs',
                    'target'           => $target,
                    'sudah'            => $sudah,
                    'sisa'             => $sisa,
                    'hpp_satuan'       => $hppSatuan,
                    'total_hpp'        => $totalHppItem,
                    'harga_jual'       => $hargaJual,
                    'total_harga_jual' => $totalHargaJualItem,
                    'total_laba'       => $totalLabaItem,
                    'margin_persen'    => $marginPersenItem,
                ];

                // Hitung kebutuhan bahan baku (untuk total target WO, realisasi selesai, dan sisa target)
                if ($wod->produk && $wod->produk->resep && $wod->produk->resep->count() > 0) {
                    $resepBtkl = $wod->produk->resepBtklBop ?: \App\Models\ResepBtklBop::where('produk_id', $wod->produk_id)->first();
                    $outputQtyResep = ($resepBtkl && floatval($resepBtkl->output_qty) > 0) ? floatval($resepBtkl->output_qty) : 1;
                    $batchCountTarget  = $target / $outputQtyResep;
                    $batchCountSisa    = $sisa / $outputQtyResep;
                    $batchCountSelesai = $sudah / $outputQtyResep;

                    foreach ($wod->produk->resep as $resep) {
                        $bahanId = $resep->bahan_id;
                        $qtyPerBatch = floatval($resep->qty_bahan);
                        $qtyPerUnit = $outputQtyResep > 0 ? ($qtyPerBatch / $outputQtyResep) : $qtyPerBatch;
                        $butuhTarget = $qtyPerBatch * $batchCountTarget;
                        $butuhSisa = $qtyPerBatch * $batchCountSisa;
                        $butuhSelesai = $qtyPerBatch * $batchCountSelesai;

                        if (!isset($rekapBahanMap[$bahanId])) {
                            $rekapBahanMap[$bahanId] = [
                                'bahan_id'      => $bahanId,
                                'kode_barang'   => $resep->bahan->kode_barang ?? '-',
                                'nama_bahan'    => $resep->bahan->nama ?? ('Bahan #' . $bahanId),
                                'satuan'        => $resep->bahan->satuan ?? ($resep->satuan ?? 'pcs'),
                                'total_butuh'   => 0,
                                'sisa_butuh'    => 0,
                                'total_selesai' => 0,
                                'breakdown'     => [],
                            ];
                        }

                        $rekapBahanMap[$bahanId]['total_butuh'] += $butuhTarget;
                        $rekapBahanMap[$bahanId]['sisa_butuh'] += $butuhSisa;
                        $rekapBahanMap[$bahanId]['total_selesai'] += $butuhSelesai;

                        $rekapBahanMap[$bahanId]['breakdown'][] = [
                            'nama_produk'      => $wod->produk->nama ?? ('Produk #' . $wod->produk_id),
                            'kode_produk'      => $wod->produk->kode_barang ?? '-',
                            'target_produk'    => $target,
                            'sudah_produk'     => $sudah,
                            'satuan_produk'    => $wod->produk->satuan ?? 'pcs',
                            'qty_per_unit'     => $qtyPerUnit,
                            'subtotal_butuh'   => $butuhTarget,
                            'subtotal_selesai' => $butuhSelesai,
                        ];

                        if ($sisa > 0) {
                            if (!isset($agregatKebutuhan[$bahanId])) {
                                $agregatKebutuhan[$bahanId] = [
                                    'nama'   => $resep->bahan->nama ?? 'Bahan',
                                    'butuh'  => 0,
                                    'satuan' => $resep->bahan->satuan ?? 'pcs',
                                ];
                            }
                            $agregatKebutuhan[$bahanId]['butuh'] += $butuhSisa;
                        }
                    }
                }
            }

            // Ambil stok terkini di Gudang Cold Kitchen untuk seluruh bahan yang direkap
            $bahanIds = array_keys($rekapBahanMap);
            $stokGudangCold = !empty($bahanIds)
                ? StokGudang::where('gudang_id', $gudangB2BId)
                    ->whereIn('barang_id', $bahanIds)
                    ->pluck('jumlah', 'barang_id')
                    ->toArray()
                : [];

            $rekapBahanList = [];
            foreach ($rekapBahanMap as $bahanId => $dataBahan) {
                $stok = floatval($stokGudangCold[$bahanId] ?? 0);
                $dataBahan['stok_gudang'] = $stok;
                $rekapBahanList[] = $dataBahan;
            }

            // Validasi kecukupan bahan baku di Gudang B2B
            $isBahanSufficient = true;
            $defisitBahan = [];

            foreach ($agregatKebutuhan as $bahanId => $dataBahan) {
                $stokGudang = floatval($stokGudangCold[$bahanId] ?? (StokGudang::where('gudang_id', $gudangB2BId)->where('barang_id', $bahanId)->value('jumlah') ?? 0));
                if ($stokGudang < $dataBahan['butuh']) {
                    $isBahanSufficient = false;
                    $defisitBahan[] = [
                        'nama'   => $dataBahan['nama'],
                        'butuh'  => $dataBahan['butuh'],
                        'stok'   => $stokGudang,
                        'kurang' => $dataBahan['butuh'] - $stokGudang,
                        'satuan' => $dataBahan['satuan'],
                    ];
                }
            }

            $wo->total_target = $totalTarget;
            $wo->total_selesai = $totalSelesai;
            $wo->total_sisa = $totalSisa;
            $wo->items_progress = $itemsProgress;
            $wo->rekap_bahan = $rekapBahanList;
            $wo->total_jenis_bahan = count($rekapBahanList);
            $wo->grand_total_hpp = $grandTotalHpp;
            $wo->grand_total_harga_jual = $grandTotalHargaJual;
            $wo->grand_total_laba = $grandTotalLaba;
            $isWoB2bSameAsHpp = true;
            foreach ($itemsProgress as $it) {
                if ($it['harga_jual'] > 0 && abs($it['harga_jual'] - $it['hpp_satuan']) > 50) {
                    $isWoB2bSameAsHpp = false;
                    break;
                }
            }
            $wo->is_b2b_same_as_hpp = $isWoB2bSameAsHpp;

            $wo->is_all_completed = ($totalSisa <= 0 && $totalTarget > 0);
            $wo->is_bahan_sufficient = $isBahanSufficient;
            $wo->defisit_bahan = $defisitBahan;

            $pesananIds = $wo->details->pluck('pesanan_id')->filter()->unique();
            $isTerkirim = false;
            if ($pesananIds->isNotEmpty()) {
                $isTerkirim = Pengiriman::whereIn('pesanan_id', $pesananIds)
                    ->where('status_pengiriman', 'Selesai')
                    ->exists();
            }
            $wo->is_terkirim = $isTerkirim;
            $wo->is_belum_terkirim = !$isTerkirim;

            return $wo;
        });

        // 3. Riwayat Produksi Cold Kitchen
        $queryProduksi = Produksi::with(['details.produk', 'pesanan.customer'])
            ->where(function($q) {
                $q->whereHas('pesanan', function($pq) {
                    $pq->where('tipe_pesanan', 'b2b')->orWhereNull('tipe_pesanan');
                })->orWhereDoesntHave('pesanan');
            });

        $prodCustomerId = $request->query('prod_customer_id') ?: ($request->query('tab') === 'prod' ? $customerId : null);
        if ($prodCustomerId) {
            $queryProduksi->whereHas('pesanan', function($pq) use ($prodCustomerId) {
                $pq->where('customer_id', $prodCustomerId);
            });
        }

        $prodSearch = $request->query('prod_search') ?: ($request->query('tab') === 'prod' ? $search : null);
        if ($prodSearch) {
            $queryProduksi->where(function($q) use ($prodSearch) {
                $q->where('kode_produksi', 'like', '%' . $prodSearch . '%')
                  ->orWhereHas('pesanan', function($pq) use ($prodSearch) {
                      $pq->where('kode_pesanan', 'like', '%' . $prodSearch . '%')
                        ->orWhereHas('customer', function($cq) use ($prodSearch) {
                            $cq->where('nama', 'like', '%' . $prodSearch . '%');
                        });
                  })
                  ->orWhereHas('details.produk', function($dq) use ($prodSearch) {
                      $dq->where('nama', 'like', '%' . $prodSearch . '%')
                        ->orWhere('kode_barang', 'like', '%' . $prodSearch . '%');
                  });
            });
        }

        $prodDateStart = $request->query('prod_date_start');
        $prodDateEnd   = $request->query('prod_date_end');
        if ($prodDateStart && $prodDateEnd) {
            $queryProduksi->whereBetween('tanggal_mulai', [$prodDateStart . ' 00:00:00', $prodDateEnd . ' 23:59:59']);
        } elseif ($prodDateStart) {
            $queryProduksi->whereDate('tanggal_mulai', '>=', $prodDateStart);
        } elseif ($prodDateEnd) {
            $queryProduksi->whereDate('tanggal_mulai', '<=', $prodDateEnd);
        }

        $prodStatus = $request->query('prod_status');
        if ($prodStatus) {
            $queryProduksi->where('status_produksi', $prodStatus);
        }

        $riwayatProduksi = $queryProduksi->orderBy('id', 'desc')->paginate(10, ['*'], 'prod_page')->withQueryString();

        // Normalisasi & perbaikan otomatis jika ada nilai HPP produksi yang terdistorsi anomali
        $riwayatProduksi->getCollection()->transform(function($prod) {
            $customerId = $prod->pesanan ? $prod->pesanan->customer_id : null;
            $customerNama = $prod->pesanan && $prod->pesanan->customer ? ($prod->pesanan->customer->nama ?? '') : '';
            $isCustomerKejingga = stripos($customerNama, 'kejingga') !== false;
            $prodTotalHpp = 0;

            foreach ($prod->details as $d) {
                $qty = floatval($d->qty);
                if ($qty <= 0) continue;

                $b2bPrice = \App\Models\HargaBarangB2b::getHargaB2bKhusus($customerId, $d->produk_id);
                $isMengikutiHpp = \App\Models\HargaBarangB2b::isMengikutiHpp($customerId, $d->produk_id);
                $currentUnitHpp = floatval($d->hpp_total) > 0 ? (floatval($d->hpp_total) / $qty) : 0;

                $refHpp = \App\Models\HargaBarangB2b::getRealtimeHpp($d->produk_id);
                if ($refHpp <= 0 && $d->produk) {
                    $refHpp = floatval($d->produk->hpp_referensi ?? ($d->produk->harga_beli ?? 0));
                }
                if ($refHpp <= 0 && $b2bPrice > 0) {
                    $refHpp = $b2bPrice;
                }

                $isDistorted = ($b2bPrice > 0 && $currentUnitHpp > ($b2bPrice * 2)) || ($refHpp > 0 && $currentUnitHpp > ($refHpp * 3));
                $isSameHppTarget = $isMengikutiHpp || $isCustomerKejingga;

                if ($isDistorted || ($isSameHppTarget && $b2bPrice > 0 && abs($currentUnitHpp - $b2bPrice) > 50)) {
                    $correctedHppUnit = ($b2bPrice > 0) ? $b2bPrice : (($refHpp > 0) ? $refHpp : $currentUnitHpp);
                    $correctedHppTotal = $qty * $correctedHppUnit;
                    $d->hpp_total = $correctedHppTotal;

                    // Update database produksi_detail
                    DB::table('produksi_detail')->where('id', $d->id)->update([
                        'hpp_total'  => $correctedHppTotal,
                        'updated_at' => now(),
                    ]);

                    // Update juga di alokasi_produksi_pesanan jika ada
                    DB::table('alokasi_produksi_pesanan')
                        ->where('produksi_id', $prod->id)
                        ->where('produk_id', $d->produk_id)
                        ->update([
                            'hpp_per_unit'      => $correctedHppUnit,
                            'total_hpp_alokasi' => DB::raw("qty_alokasi * {$correctedHppUnit}"),
                        ]);
                }
            }
            $prod->total_hpp = $prod->details->sum('hpp_total');
            $prod->total_items = $prod->details->count();
            return $prod;
        });

        $totalData = (clone $queryProduksi)->count();
        $totalDraft = (clone $queryProduksi)->where('status_produksi', 'Draft')->count();
        $totalApproved = (clone $queryProduksi)->where('status_produksi', 'Selesai')->count();

        $customers = \App\Models\Customer::orderBy('nama')->get();

        $allProdukCold = MasterBarang::where('is_active', true)
            ->where(function($q) {
                $q->where('is_barang_jadi', true)
                  ->orWhere('is_bahan_setengah_jadi', true);
            })
            ->orderBy('nama', 'asc')
            ->get();

        $isSuperAdmin = auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->username === 'superadmin');

        return view('produksi.index', compact('pesananB2BPending', 'woList', 'riwayatProduksi', 'totalData', 'totalDraft', 'totalApproved', 'customers', 'customerId', 'allProdukCold', 'isSuperAdmin'));
    }

    /**
     * Buat WO B2B Cepat dari Order Masuk
     */
    public function storeWo(Request $request)
    {
        $request->validate([
            'pesanan_id'  => 'required',
            'produk_id'   => 'required|array',
            'qty_rencana' => 'required|array',
        ]);

        $pesanan = \App\Models\Pesanan::findOrFail($request->pesanan_id);

        DB::beginTransaction();
        try {
            $gudangCold = MasterGudang::where('nama', 'like', '%Cold Kitchen%')->first();
            $gudangB2BId = $gudangCold ? $gudangCold->id : 4;

            // Cek ketersediaan bahan baku di Gudang Cold Kitchen
            $isBahanCukup = true;
            foreach ($request->produk_id as $key => $produkId) {
                $qty = floatval($request->qty_rencana[$key] ?? 0);
                if ($qty <= 0) continue;

                $produk = MasterBarang::with(['resep.bahan', 'resepBtklBop'])->find($produkId);
                if ($produk && $produk->resep) {
                    $outputQtyResep = ($produk->resepBtklBop && floatval($produk->resepBtklBop->output_qty) > 0) ? floatval($produk->resepBtklBop->output_qty) : 1;
                    $batchCount = $qty / $outputQtyResep;

                    foreach ($produk->resep as $resep) {
                        $kebutuhan = floatval($resep->qty_bahan) * $batchCount;
                        $stok = floatval(StokGudang::where('gudang_id', $gudangB2BId)->where('barang_id', $resep->bahan_id)->value('jumlah') ?? 0);
                        if ($stok < $kebutuhan) {
                            $isBahanCukup = false;
                            break 2;
                        }
                    }
                }
            }

            $wo = WorkOrder::create([
                'kode_wo'    => 'WO-B2B-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                'tanggal_wo' => now(),
                'status_wo'  => $isBahanCukup ? 'Diproses' : 'Draft',
                'catatan'    => $request->catatan ?: ($pesanan->catatan ?: ($isBahanCukup ? 'Bahan baku mencukupi di Gudang B2B' : 'Bahan baku kurang, menunggu permintaan')),
                'created_by' => auth()->id(),
            ]);

            foreach ($request->produk_id as $key => $produkId) {
                $qty = floatval($request->qty_rencana[$key] ?? 0);
                if ($qty <= 0) continue;

                WorkOrderDetail::create([
                    'work_order_id' => $wo->id,
                    'pesanan_id'    => $pesanan->id,
                    'produk_id'     => $produkId,
                    'qty_rencana'   => $qty,
                ]);
            }

            DB::commit();
            $msg = $isBahanCukup 
                ? 'Work Order B2B (' . $wo->kode_wo . ') berhasil dibuat! Bahan baku mencukupi di Gudang B2B, siap langsung diproduksi.' 
                : 'Work Order B2B (' . $wo->kode_wo . ') berhasil dibuat! Bahan baku belum mencukupi, silakan buat permintaan bahan jika diperlukan.';
            return redirect()->route('produksi.index', ['tab' => 'wo'])->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Work Order: ' . $e->getMessage());
        }
    }

    /**
     * Simpan & Approve Hasil Produksi B2B Sekaligus (Mendukung Parsial & Sisa Target)
     */
    public function storeAndApprove(Request $request)
    {
        $woIdsInput = $request->input('work_order_ids') ?? $request->input('work_order_id');
        if (is_array($woIdsInput)) {
            $woIds = array_filter($woIdsInput);
        } else {
            $woIds = array_filter(explode(',', strval($woIdsInput)));
        }

        if (empty($woIds)) {
            return back()->with('error', 'Gagal: Tidak ada Work Order valid yang dipilih.')->withInput();
        }

        if (\App\Models\Journal::isPeriodClosed($request->tanggal_produksi)) {
            return back()->with('error', 'Gagal: Periode akuntansi untuk tanggal ' . date('d/m/Y', strtotime($request->tanggal_produksi)) . ' sudah ditutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $workOrders = WorkOrder::with('details.produk')->whereIn('id', $woIds)->lockForUpdate()->get();
            if ($workOrders->isEmpty()) {
                throw new \Exception('Work Order yang dipilih tidak ditemukan.');
            }

            if ($request->input('action') !== 'draft') {
                $alreadyDoneWo = $workOrders->first(fn($wo) => strtolower($wo->status_wo ?? '') === 'selesai');
                if ($alreadyDoneWo) {
                    throw new \Exception("Work Order {$alreadyDoneWo->kode_wo} sudah berstatus Selesai dan tidak dapat di-approve ulang (mencegah batch produksi ganda).");
                }
            }

            $pesananIdUtama = $workOrders->pluck('details')->flatten()->pluck('pesanan_id')->filter()->first();
            $pesanan = \App\Models\Pesanan::find($pesananIdUtama);

            $gudangCold = MasterGudang::where('nama', 'like', '%Cold Kitchen%')->first() 
                ?? MasterGudang::where('kategori', 'Produksi')->first();
            $gudangBahanId = $gudangCold ? $gudangCold->id : 4;
            $gudangHasilId = $gudangCold ? $gudangCold->id : 4;

            $hasValidQty = false;
            foreach ($request->produk_id as $key => $pid) {
                if (floatval($request->qty_hasil[$key] ?? 0) > 0) {
                    $hasValidQty = true;
                    break;
                }
            }

            if (!$hasValidQty) {
                throw new \Exception('Harap masukkan minimal 1 produk dengan Qty hasil lebih dari 0.');
            }

            $isOverrideStok = $request->boolean('override_stok') || $request->input('override_stok') == '1';
            $isSuperAdmin = auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->username === 'superadmin');

            if ($isOverrideStok && !$isSuperAdmin) {
                throw new \Exception('Akses ditolak: Persetujuan produksi dengan override stok kurang hanya dapat dilakukan oleh Super Admin.');
            }

            $isDraft = ($request->input('action') === 'draft');

            if ($isDraft) {
                // SIMPAN DRAFT PERUBAHAN QTY (B2B / Cold Kitchen)
                $pesananIdsToRecount = [];
                foreach ($request->produk_id as $key => $produkId) {
                    $qtyHasil = floatval($request->qty_hasil[$key] ?? 0);

                    // Update qty_rencana pada work_order_detail
                    $wodList = DB::table('work_order_detail')
                        ->whereIn('work_order_id', $woIds)
                        ->where('produk_id', $produkId)
                        ->get();

                    foreach ($wodList as $wod) {
                        DB::table('work_order_detail')
                            ->where('id', $wod->id)
                            ->update([
                                'qty_rencana' => $qtyHasil,
                                'updated_at'  => now(),
                            ]);

                        $pesDetail = \App\Models\PesananDetail::where('pesanan_id', $wod->pesanan_id)
                            ->where('produk_id', $produkId)
                            ->first();
                        if ($pesDetail) {
                            $harga = floatval($pesDetail->harga);
                            $pesDetail->update([
                                'qty'      => $qtyHasil,
                                'subtotal' => $qtyHasil * $harga,
                            ]);
                            $pesananIdsToRecount[$wod->pesanan_id] = $wod->pesanan_id;
                        }
                    }
                }

                foreach ($pesananIdsToRecount as $pId) {
                    $newTotal = \App\Models\PesananDetail::where('pesanan_id', $pId)->sum('subtotal');
                    \App\Models\Pesanan::where('id', $pId)->update(['total_pesanan' => $newTotal]);
                }

                WorkOrder::whereIn('id', $woIds)->update(['status_wo' => 'Draft', 'updated_at' => now()]);

                $existingDraftProd = \App\Models\Produksi::where('pesanan_id', $pesananIdUtama)
                    ->where('status_produksi', 'Draft')
                    ->first();

                if ($existingDraftProd) {
                    $existingDraftProd->update([
                        'tanggal_mulai' => $request->tanggal_produksi ?? now(),
                        'updated_at'    => now(),
                    ]);
                    DB::table('produksi_detail')->where('produksi_id', $existingDraftProd->id)->delete();
                    $draftProdId = $existingDraftProd->id;
                } else {
                    $kodeProduksiDraft = 'PRD-DRAFT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    $draftProdId = DB::table('produksi')->insertGetId([
                        'kode_produksi'   => $kodeProduksiDraft,
                        'pesanan_id'      => $pesananIdUtama,
                        'tanggal_mulai'   => $request->tanggal_produksi ?? now(),
                        'tanggal_selesai' => null,
                        'status_produksi' => 'Draft',
                        'gudang_bahan_id' => $gudangBahanId,
                        'gudang_hasil_id' => $gudangHasilId,
                        'created_by'      => auth()->id() ?? 1,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }

                foreach ($request->produk_id as $key => $produkId) {
                    $qtyHasil = floatval($request->qty_hasil[$key] ?? 0);
                    if ($qtyHasil <= 0) continue;

                    DB::table('produksi_detail')->insert([
                        'produksi_id' => $draftProdId,
                        'produk_id'   => $produkId,
                        'qty'         => $qtyHasil,
                        'hpp_total'   => 0,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                DB::commit();
                return redirect()->back()->with('success', 'Draft perubahan kuantitas berhasil disimpan!');
            }

            // Bersihkan draft produksi sebelumnya jika ada untuk pesanan ini agar tidak ada duplikasi draft setelah approve
            $oldDraft = \App\Models\Produksi::where('pesanan_id', $pesananIdUtama)->where('status_produksi', 'Draft')->first();
            if ($oldDraft) {
                DB::table('produksi_detail')->where('produksi_id', $oldDraft->id)->delete();
                $oldDraft->delete();
            }

            $kodeProduksi = 'PRD-BATCH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $produksiId = DB::table('produksi')->insertGetId([
                'kode_produksi'   => $kodeProduksi,
                'pesanan_id'      => $pesananIdUtama,
                'tanggal_mulai'   => $request->tanggal_produksi,
                'tanggal_selesai' => now(),
                'status_produksi' => 'Selesai',
                'gudang_bahan_id' => $gudangBahanId,
                'gudang_hasil_id' => $gudangHasilId,
                'created_by'      => auth()->id() ?? 1,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $fifoService = app(\App\Services\FifoService::class);

            // Validasi formulasi resep & ketersediaan bahan baku jika BUKAN override oleh Super Admin
            if (!$isOverrideStok) {
                foreach ($request->produk_id as $key => $produkId) {
                    $qtyHasil = floatval($request->qty_hasil[$key] ?? 0);
                    if ($qtyHasil <= 0) continue;

                    $produk = MasterBarang::find($produkId);
                    if (!$produk) {
                        throw new \Exception("ID Produk {$produkId} tidak valid.");
                    }

                    $resepBtkl = $produk ? ($produk->resepBtklBop ?: \App\Models\ResepBtklBop::where('produk_id', $produkId)->first()) : null;
                    $outputQtyResep = ($resepBtkl && floatval($resepBtkl->output_qty) > 0) ? floatval($resepBtkl->output_qty) : 1;
                    $batchCount = $qtyHasil / $outputQtyResep;

                    $resepId = $produk->resep_id ?: ($resepBtkl ? $resepBtkl->id : null);
                    if ($resepId) {
                        $resepItems = ResepBahanBaku::where('resep_id', $resepId)->with(['bahan', 'alternatif.bahan'])->get();
                        foreach ($resepItems as $item) {
                            $qtyButuh = floatval($item->qty_bahan) * $batchCount;
                            $avail = $fifoService->checkBahanAvailability($item, $qtyButuh, $gudangBahanId);
                            if (!$avail['sufficient']) {
                                $namaBahan = $avail['nama'];
                                $stokBahan = $avail['stok'];
                                throw new \Exception("Approval belum dapat dilakukan: Stok {$namaBahan} di Gudang Cold Kitchen belum mencukupi (Tersedia: {$stokBahan}, Dibutuhkan: {$qtyButuh}). Silakan lakukan permintaan bahan atau gunakan opsi persetujuan override stok (Super Admin).");
                            }
                        }
                    }
                }
            }

            foreach ($request->produk_id as $key => $produkId) {
                $qtyHasil = floatval($request->qty_hasil[$key] ?? 0);
                if ($qtyHasil <= 0) continue;

                $produk = MasterBarang::find($produkId);
                if (!$produk) {
                    throw new \Exception("ID Produk {$produkId} tidak valid.");
                }

                $totalBbbProduk = 0;
                $resepBtkl = $produk ? ($produk->resepBtklBop ?: \App\Models\ResepBtklBop::where('produk_id', $produkId)->first()) : null;
                $outputQtyResep = ($resepBtkl && floatval($resepBtkl->output_qty) > 0) ? floatval($resepBtkl->output_qty) : 1;
                $batchCount = $qtyHasil / $outputQtyResep;

                $resepId = $produk->resep_id ?: ($resepBtkl ? $resepBtkl->id : null);
                if ($resepId) {
                    $resepItems = ResepBahanBaku::where('resep_id', $resepId)->with(['bahan', 'alternatif.bahan'])->get();
                    foreach ($resepItems as $item) {
                        $qtyButuh = floatval($item->qty_bahan) * $batchCount;
                        
                        // Tentukan bahan yang dipakai (utama atau alternatif)
                        $resolved = $fifoService->resolveAlternativeBahan($item, $qtyButuh, $gudangBahanId);
                        $resolvedBahanId = $resolved['bahan_id'];

                        $fifoResult = $fifoService->consumeFIFO($resolvedBahanId, $qtyButuh, $gudangBahanId, $isOverrideStok);

                        $hppBahan = 0;
                        foreach ($fifoResult as $layer) {
                            $hppBahan += floatval($layer['qty_keluar']) * floatval($layer['harga_per_qty']);
                        }
                        $totalBbbProduk += $hppBahan;

                        $stokBahanGlobal = StokGudang::where('gudang_id', $gudangBahanId)->where('barang_id', $resolvedBahanId)->first();
                        if ($stokBahanGlobal) {
                            $stokBahanGlobal->decrement('jumlah', $qtyButuh);
                        } else {
                            StokGudang::create([
                                'gudang_id' => $gudangBahanId,
                                'barang_id' => $resolvedBahanId,
                                'jumlah'    => -$qtyButuh,
                            ]);
                        }

                        // Catat transaksi keluar bahan baku untuk Buku Pembantu Persediaan
                        TransaksiStok::create([
                            'tanggal'        => $request->tanggal_produksi,
                            'tipe'           => 'keluar',
                            'source_type'    => 'produksi',
                            'source_id'      => $produksiId,
                            'gudang_asal_id' => $gudangBahanId,
                            'barang_id'      => $resolvedBahanId,
                            'qty'            => $qtyButuh,
                            'total_harga'    => $hppBahan,
                            'created_by'     => auth()->id() ?? 1,
                        ]);
                    }
                } else {
                    $totalBbbProduk = floatval($produk->hpp_referensi ?? 0) * $qtyHasil;
                }

                // BTKL & BOP
                $biayaTambahan = DB::table('resep_btkl_bop')->where('produk_id', $produkId)->first();
                if ($biayaTambahan) {
                    $outputQty = floatval($biayaTambahan->output_qty ?? 1) > 0 ? floatval($biayaTambahan->output_qty) : 1;
                    $btklNominal = floatval($biayaTambahan->btkl_per_batch ?? ($biayaTambahan->btkl ?? 0));
                    $bopNominal  = floatval($biayaTambahan->bop_per_batch ?? ($biayaTambahan->bop ?? 0));
                    $btklPerUnit = $btklNominal / $outputQty;
                    $bopPerUnit  = $bopNominal / $outputQty;
                    $totalBtklBop = ($btklPerUnit + $bopPerUnit) * $qtyHasil;
                } else {
                    $totalBtklBop = $totalBbbProduk * 0.30;
                }

                $totalHppProduk = $totalBbbProduk + $totalBtklBop;
                $hppPerUnit = $qtyHasil > 0 ? ($totalHppProduk / $qtyHasil) : 0;

                DB::table('produksi_detail')->insert([
                    'produksi_id' => $produksiId,
                    'produk_id'   => $produkId,
                    'qty'         => $qtyHasil,
                    'hpp_total'   => $totalHppProduk,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // Tambah stok hasil jadi
                $stokJadi = StokGudang::where('gudang_id', $gudangHasilId)->where('barang_id', $produkId)->first();
                if ($stokJadi) {
                    $stokJadi->increment('jumlah', $qtyHasil);
                } else {
                    StokGudang::create([
                        'gudang_id' => $gudangHasilId,
                        'barang_id' => $produkId,
                        'jumlah'    => $qtyHasil,
                    ]);
                }

                // Buat Batch Stok Jadi
                $supplierId  = DB::table('suppliers')->value('id') ?? 1;
                $pembelianId = DB::table('pembelian')->value('id') ?? 1;
                $pemDetailId = DB::table('pembelian_detail')->value('id') ?? 1;

                StokGudangBatch::create([
                    'gudang_id'           => $gudangHasilId,
                    'supplier_id'         => $supplierId,
                    'barang_id'           => $produkId,
                    'pembelian_id'        => null,
                    'pembelian_detail_id' => null,
                    'batch_number'        => 'PROD-' . $kodeProduksi,
                    'qty_masuk'           => $qtyHasil,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $qtyHasil,
                    'harga_per_qty'       => $hppPerUnit,
                    'is_habis'            => false,
                ]);

                // Transaksi stok masuk
                TransaksiStok::create([
                    'tanggal'          => $request->tanggal_produksi,
                    'tipe'             => 'masuk',
                    'source_type'      => 'produksi',
                    'source_id'        => $produksiId,
                    'gudang_tujuan_id' => $gudangHasilId,
                    'barang_id'        => $produkId,
                    'qty'              => $qtyHasil,
                    'total_harga'      => $totalHppProduk,
                    'created_by'       => auth()->id() ?? 1,
                ]);

                // Alokasi pesanan secara fleksibel ke seluruh WO yang dipilih dalam batch ini
                $qtySisaAlokasi = $qtyHasil;
                $wodList = DB::table('work_order_detail')
                    ->whereIn('work_order_id', $woIds)
                    ->where('produk_id', $produkId)
                    ->get();

                $totalWodCount = $wodList->count();
                foreach ($wodList as $wIdx => $wod) {
                    if ($qtySisaAlokasi <= 0) break;

                    // Alokasikan seluruh hasil produksi rill ke WO ini
                    $porsi = ($wIdx === $totalWodCount - 1) ? $qtySisaAlokasi : min($qtySisaAlokasi, floatval($wod->qty_rencana));
                    $porsi = min($porsi, $qtySisaAlokasi);

                    $existingAlokasi = ProduksiPesanan::where('produksi_id', $produksiId)
                        ->where('pesanan_id', $wod->pesanan_id)
                        ->where('produk_id', $produkId)
                        ->first();

                    if ($existingAlokasi) {
                        $existingAlokasi->qty_alokasi += $porsi;
                        $existingAlokasi->hpp_per_unit = $hppPerUnit;
                        $existingAlokasi->total_hpp_alokasi = $existingAlokasi->qty_alokasi * $hppPerUnit;
                        $existingAlokasi->save();
                    } else {
                        ProduksiPesanan::create([
                            'produksi_id'       => $produksiId,
                            'pesanan_id'        => $wod->pesanan_id,
                            'produk_id'         => $produkId,
                            'qty_alokasi'       => $porsi,
                            'qty_terkirim'      => 0,
                            'hpp_per_unit'      => $hppPerUnit,
                            'total_hpp_alokasi' => $hppPerUnit * $porsi,
                        ]);
                    }

                    $totalRealisasi = DB::table('alokasi_produksi_pesanan')
                        ->where('pesanan_id', $wod->pesanan_id)
                        ->where('produk_id', $produkId)
                        ->sum('qty_alokasi') ?? 0;

                    // Update target rencana WO sesuai total rill yang diselesaikan staff
                    DB::table('work_order_detail')
                        ->where('id', $wod->id)
                        ->update(['qty_rencana' => $porsi]);

                    // Update PesananDetail sesuai total produksi rill & HPP
                    PesananDetail::where('pesanan_id', $wod->pesanan_id)
                        ->where('produk_id', $produkId)
                        ->update([
                            'qty'      => $totalRealisasi,
                            'harga'    => $hppPerUnit,
                            'subtotal' => $totalRealisasi * $hppPerUnit,
                        ]);

                    $qtySisaAlokasi -= $porsi;
                }
            }

            // Periksa item-item yang tidak diproduksi (qty_hasil == 0) pada WO ini agar total qty dan HPP akurat
            foreach ($workOrders as $wo) {
                foreach ($wo->details as $wod) {
                    $hasAlokasi = DB::table('alokasi_produksi_pesanan')
                        ->where('pesanan_id', $wod->pesanan_id)
                        ->where('produk_id', $wod->produk_id)
                        ->exists();

                    $inputIdx = array_search($wod->produk_id, $request->produk_id);
                    if ($inputIdx !== false && floatval($request->qty_hasil[$inputIdx] ?? 0) == 0 && !$hasAlokasi) {
                        $wod->update(['qty_rencana' => 0]);
                        PesananDetail::where('pesanan_id', $wod->pesanan_id)
                            ->where('produk_id', $wod->produk_id)
                            ->update([
                                'qty'      => 0,
                                'subtotal' => 0,
                            ]);
                    }
                }

                // Tandai WO sebagai Selesai karena staff sudah menyelesaikan pesanan sesuai produksi rill
                $wo->update(['status_wo' => 'Selesai']);
                
                $pId = $wo->details->pluck('pesanan_id')->first();
                if ($pId) {
                    $pObj = Pesanan::find($pId);
                    if ($pObj) {
                        // Hitung ulang total pesanan berdasarkan HPP & Qty rill yang sudah selesai
                        $newTotalHpp = PesananDetail::where('pesanan_id', $pObj->id)->sum('subtotal');
                        $pObj->update([
                            'total_pesanan'  => $newTotalHpp,
                            'tax_service'    => 0,
                            'status_pesanan' => 'Siap kirim',
                        ]);
                    }
                }
            }

            // Sinkronisasi transfer hasil produksi Cold Kitchen ke outlet tujuan (hanya untuk pesanan outlet, bukan stok internal/eksternal)
            app(\App\Services\BsjTransferSyncService::class)->syncSingleProduksi((int) $produksiId);

            DB::commit();
            $successMsg = $isOverrideStok
                ? 'Hasil Produksi Batch B2B (' . count($workOrders) . ' WO) berhasil disimpan dan di-Approve dengan Override Stok Bahan! HPP dihitung menggunakan harga terakhir bahan baku.'
                : 'Hasil Produksi Batch B2B (' . count($workOrders) . ' WO) berhasil disimpan dan di-Approve! Total kuantitas dan HPP telah diperbarui sesuai hasil rill selesai.';
            return redirect()->route('produksi.index', ['tab' => 'prod'])->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses hasil produksi batch: ' . $e->getMessage());
        }
    }

    /**
     * Edit Qty Work Order (Superadmin & User Gaharu, Hanya untuk WO yang Belum Terkirim)
     */
    public function editQtyWo(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || !$user->canEditWoQty()) {
            abort(403, 'Akses ditolak: Fitur edit kuantitas Work Order hanya dapat diakses oleh Superadmin dan user Gaharu.');
        }

        $request->validate([
            'detail_id'          => 'nullable|array',
            'qty_baru'           => 'nullable|array',
            'satuan_input_edit'  => 'nullable|array',
            'deleted_detail_ids' => 'nullable|array',
            'new_produk_id'      => 'nullable|array',
            'new_qty'            => 'nullable|array',
            'new_satuan_input'   => 'nullable|array',
            'alasan_edit'        => 'nullable|string|max:255',
        ]);

        $wo = WorkOrder::with(['details.produk', 'details.pesanan'])->findOrFail($id);
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');
        if ($wo->isLunas() && !$isSuperAdmin) {
            return back()->with('error', 'Gagal: Work Order ' . $wo->kode_wo . ' sudah berstatus LUNAS. Data yang sudah dibayar harganya tidak boleh berubah dan hanya dapat diubah oleh Super Admin.');
        }

        $pesananIds = $wo->details->pluck('pesanan_id')->filter()->unique();
        $isTerkirim = Pengiriman::whereIn('pesanan_id', $pesananIds)
            ->where('status_pengiriman', 'Selesai')
            ->exists();

        if ($isTerkirim) {
            return back()->with('error', 'Gagal: Work Order ' . $wo->kode_wo . ' sudah memiliki pengiriman berstatus Selesai dan tidak dapat diedit lagi.');
        }

        // Tentukan pesanan ID default dari detail yang ada
        $defaultPesananId = $pesananIds->first() ?? null;

        // Validasi: Pastikan setelah hapus & tambah, WO tidak kosong
        $deletedIds = collect($request->deleted_detail_ids ?? [])->map(fn($v) => intval($v))->filter()->toArray();
        $existingDetailIds = $wo->details->pluck('id')->toArray();
        $remainingCount = count(array_diff($existingDetailIds, $deletedIds));
        $newValidCount = 0;
        if (!empty($request->new_produk_id)) {
            foreach ($request->new_produk_id as $nKey => $nPid) {
                if (!empty($nPid) && floatval($request->new_qty[$nKey] ?? 0) > 0) {
                    $newValidCount++;
                }
            }
        }
        if (($remainingCount + $newValidCount) <= 0) {
            return back()->with('error', 'Gagal: Work Order harus memiliki minimal 1 item produk. Tidak dapat menghapus seluruh item.');
        }

        DB::beginTransaction();
        try {
            $gudangB2B = MasterGudang::where('nama', 'like', '%Cold Kitchen%')->first()
                ?? MasterGudang::where('kategori', 'Produksi')->first()
                ?? MasterGudang::find(4)
                ?? MasterGudang::first();
            $gudangB2BId = $gudangB2B ? $gudangB2B->id : 4;
            $isSelesai = (strtolower($wo->status_wo) === 'selesai');

            // 1. PROSES HAPUS ITEM (DELETED DETAILS)
            if (!empty($deletedIds)) {
                foreach ($deletedIds as $delId) {
                    $delWod = WorkOrderDetail::where('work_order_id', $wo->id)->where('id', $delId)->first();
                    if (!$delWod) continue;

                    $delQty = floatval($delWod->qty_rencana);
                    $delProdukId = $delWod->produk_id;
                    $targetPesananIds = collect([$delWod->pesanan_id, $wo->pesanan_id])
                        ->merge($pesananIds)
                        ->merge($wo->details->pluck('pesanan_id'))
                        ->filter()
                        ->unique();

                    // Hapus dari PesananDetail untuk seluruh pesanan terkait WO ini
                    if ($targetPesananIds->isNotEmpty()) {
                        PesananDetail::whereIn('pesanan_id', $targetPesananIds)
                            ->where('produk_id', $delProdukId)
                            ->delete();

                        // Rekalkulasi total_pesanan
                        foreach ($targetPesananIds as $pId) {
                            $pesModel = Pesanan::with('details')->find($pId);
                            if ($pesModel) {
                                $pesModel->update(['total_pesanan' => $pesModel->details->sum('subtotal')]);
                            }
                        }
                    }

                    // Cari seluruh alokasi produksi terkait produk & pesanan ini
                    $alokasiQuery = ProduksiPesanan::where('produk_id', $delProdukId);
                    if ($targetPesananIds->isNotEmpty()) {
                        $alokasiQuery->whereIn('pesanan_id', $targetPesananIds);
                    }
                    $alokasiList = $alokasiQuery->get();

                    $affectedProdIds = collect();
                    foreach ($alokasiList as $alokasi) {
                        $affectedProdIds->push($alokasi->produksi_id);
                        $alokasi->delete();
                    }

                    // Cari juga Produksi langsung yang terhubung dengan pesanan atau kode WO
                    $directProdIds = Produksi::where(function($q) use ($targetPesananIds, $wo) {
                        if ($targetPesananIds->isNotEmpty()) {
                            $q->whereIn('pesanan_id', $targetPesananIds);
                        }
                        $q->orWhere('kode_produksi', $wo->kode_wo);
                    })->pluck('id');
                    $allAffectedProdIds = $affectedProdIds->merge($directProdIds)->filter()->unique();

                    // Bersihkan produksi_detail dan hitung ulang total_hpp
                    foreach ($allAffectedProdIds as $prodId) {
                        $remainingAlokasiQty = ProduksiPesanan::where('produksi_id', $prodId)
                            ->where('produk_id', $delProdukId)
                            ->sum('qty_alokasi');

                        $prodDetail = DB::table('produksi_detail')
                            ->where('produksi_id', $prodId)
                            ->where('produk_id', $delProdukId)
                            ->first();

                        if ($prodDetail) {
                            if ($remainingAlokasiQty <= 0) {
                                DB::table('produksi_detail')->where('id', $prodDetail->id)->delete();
                            } else {
                                $unitHpp = floatval($prodDetail->qty) > 0 ? (floatval($prodDetail->hpp_total) / floatval($prodDetail->qty)) : 0;
                                DB::table('produksi_detail')
                                    ->where('id', $prodDetail->id)
                                    ->update([
                                        'qty'       => $remainingAlokasiQty,
                                        'hpp_total' => $remainingAlokasiQty * $unitHpp,
                                    ]);
                            }
                        }
                    }

                    // Jika WO sudah Selesai, kurangi stok Gudang Cold Kitchen
                    if ($isSelesai && $delQty > 0) {
                        $stokGudang = StokGudang::where('gudang_id', $gudangB2BId)
                            ->where('barang_id', $delProdukId)
                            ->first();
                        if ($stokGudang) {
                            $stokGudang->decrement('jumlah', min(floatval($stokGudang->jumlah), $delQty));
                        }

                        $batch = StokGudangBatch::where('gudang_id', $gudangB2BId)
                            ->where('barang_id', $delProdukId)
                            ->latest()
                            ->first();
                        if ($batch) {
                            $batch->decrement('qty_masuk', min(floatval($batch->qty_masuk), $delQty));
                            $batch->decrement('qty_sisa', min(floatval($batch->qty_sisa), $delQty));
                        }
                    }

                    // Hapus record WorkOrderDetail
                    $delWod->delete();
                }
            }

            // 2. PROSES UPDATE QTY ITEM EKSISTING
            if (!empty($request->detail_id) && is_array($request->detail_id)) {
                foreach ($request->detail_id as $key => $detailId) {
                    if (in_array(intval($detailId), $deletedIds)) {
                        continue; // Lewati yang sudah dihapus
                    }

                    $wod = WorkOrderDetail::where('work_order_id', $wo->id)->where('id', $detailId)->first();
                    if (!$wod) continue;

                    $oldQty = floatval($wod->qty_rencana);
                    $rawQty = floatval($request->qty_baru[$key] ?? 0);
                    $unitChoice = $request->satuan_input_edit[$key] ?? 'dasar';
                    $newQty = $rawQty;

                    $produk = $wod->produk ?? MasterBarang::find($wod->produk_id);
                    if ($unitChoice === 'konversi' && $produk && floatval($produk->konversi_pembelian) > 1) {
                        $newQty = $rawQty * floatval($produk->konversi_pembelian);
                    }

                    if ($newQty <= 0) {
                        throw new \Exception("Kuantitas produk '{$produk->nama}' harus lebih dari 0. Jika ingin menghapus, gunakan tombol hapus baris.");
                    }

                    $deltaQty = $newQty - $oldQty;

                    // Update WorkOrderDetail
                    $wod->update(['qty_rencana' => $newQty]);

                    // Update PesananDetail
                    $targetPesananIds = collect([$wod->pesanan_id, $wo->pesanan_id])
                        ->merge($pesananIds)
                        ->merge($wo->details->pluck('pesanan_id'))
                        ->filter()
                        ->unique();

                    if ($targetPesananIds->isNotEmpty()) {
                        foreach ($targetPesananIds as $pId) {
                            $pesDetail = PesananDetail::where('pesanan_id', $pId)
                                ->where('produk_id', $wod->produk_id)
                                ->first();
                            if ($pesDetail) {
                                $hargaUnit = floatval($pesDetail->harga);
                                $pesDetail->update([
                                    'qty'      => $newQty,
                                    'subtotal' => $newQty * $hargaUnit,
                                ]);
                            }
                            $pesModel = Pesanan::with('details')->find($pId);
                            if ($pesModel) {
                                $pesModel->update(['total_pesanan' => $pesModel->details->sum('subtotal')]);
                            }
                        }
                    }

                    // Jika WO sudah Selesai (sudah dialokasikan hasil produksinya):
                    if ($isSelesai) {
                        $alokasiList = ProduksiPesanan::where(function($q) use ($targetPesananIds) {
                                if ($targetPesananIds->isNotEmpty()) {
                                    $q->whereIn('pesanan_id', $targetPesananIds);
                                }
                            })
                            ->where('produk_id', $wod->produk_id)
                            ->get();

                        foreach ($alokasiList as $alokasiItem) {
                            $hppPerUnit  = floatval($alokasiItem->hpp_per_unit);
                            $newAlokasiQty = max(0, floatval($alokasiItem->qty_alokasi) + $deltaQty);
                            $alokasiItem->update([
                                'qty_alokasi'       => $newAlokasiQty,
                                'total_hpp_alokasi' => $newAlokasiQty * $hppPerUnit,
                            ]);

                            // Update produksi_detail terkait
                            $prodDetail = DB::table('produksi_detail')
                                ->where('produksi_id', $alokasiItem->produksi_id)
                                ->where('produk_id', $wod->produk_id)
                                ->first();
                            if ($prodDetail) {
                                $newProdQty = max(0, floatval($prodDetail->qty) + $deltaQty);
                                DB::table('produksi_detail')
                                    ->where('id', $prodDetail->id)
                                    ->update([
                                        'qty'       => $newProdQty,
                                        'hpp_total' => $newProdQty * $hppPerUnit,
                                    ]);
                            }
                        }

                        // Sesuaikan stok jadi jika ada selisih
                        if ($deltaQty != 0) {
                            $stokGudang = StokGudang::where('gudang_id', $gudangB2BId)
                                ->where('barang_id', $wod->produk_id)
                                ->first();
                            if ($stokGudang) {
                                if ($deltaQty > 0) {
                                    $stokGudang->increment('jumlah', $deltaQty);
                                } else {
                                    $stokGudang->decrement('jumlah', abs($deltaQty));
                                }
                            }

                            $batch = StokGudangBatch::where('gudang_id', $gudangB2BId)
                                ->where('barang_id', $wod->produk_id)
                                ->latest()
                                ->first();
                            if ($batch) {
                                if ($deltaQty > 0) {
                                    $batch->increment('qty_masuk', $deltaQty);
                                    $batch->increment('qty_sisa', $deltaQty);
                                } else {
                                    $batch->decrement('qty_masuk', min(floatval($batch->qty_masuk), abs($deltaQty)));
                                    $batch->decrement('qty_sisa', min(floatval($batch->qty_sisa), abs($deltaQty)));
                                }
                            }
                        }
                    }
                }
            }

            // 3. PROSES TAMBAH ITEM BARU
            if (!empty($request->new_produk_id) && is_array($request->new_produk_id)) {
                foreach ($request->new_produk_id as $nIdx => $newPid) {
                    if (empty($newPid)) continue;
                    $rawNewQty = floatval($request->new_qty[$nIdx] ?? 0);
                    if ($rawNewQty <= 0) continue;

                    $produkNew = MasterBarang::find($newPid);
                    if (!$produkNew) continue;

                    $unitChoiceNew = $request->new_satuan_input[$nIdx] ?? 'dasar';
                    $finalNewQty = $rawNewQty;
                    if ($unitChoiceNew === 'konversi' && floatval($produkNew->konversi_pembelian) > 1) {
                        $finalNewQty = $rawNewQty * floatval($produkNew->konversi_pembelian);
                    }

                    // Tentukan harga satuan produk
                    $hargaSatuan = floatval($produkNew->harga_jual_b2b ?? 0);
                    if ($hargaSatuan <= 0) {
                        $hargaSatuan = floatval($produkNew->hpp_referensi ?? 0);
                    }

                    // Buat / Update PesananDetail
                    if ($defaultPesananId) {
                        $pesDetail = PesananDetail::where('pesanan_id', $defaultPesananId)
                            ->where('produk_id', $newPid)
                            ->first();

                        if ($pesDetail) {
                            $updatedQty = floatval($pesDetail->qty) + $finalNewQty;
                            $pesDetail->update([
                                'qty'      => $updatedQty,
                                'subtotal' => $updatedQty * floatval($pesDetail->harga ?: $hargaSatuan),
                            ]);
                        } else {
                            PesananDetail::create([
                                'pesanan_id' => $defaultPesananId,
                                'produk_id'  => $newPid,
                                'qty'        => $finalNewQty,
                                'harga'      => $hargaSatuan,
                                'subtotal'   => $finalNewQty * $hargaSatuan,
                            ]);
                        }
                    }

                    // Buat WorkOrderDetail
                    WorkOrderDetail::create([
                        'work_order_id' => $wo->id,
                        'pesanan_id'    => $defaultPesananId,
                        'produk_id'     => $newPid,
                        'qty_rencana'   => $finalNewQty,
                    ]);

                    // Jika WO sudah Selesai, tambahkan stok & alokasi untuk produk baru ini
                    if ($isSelesai) {
                        $lastProduksi = Produksi::where('pesanan_id', $defaultPesananId)
                            ->where('status_produksi', 'Selesai')
                            ->latest()
                            ->first();

                        $hppUnitBaru = floatval($produkNew->hpp_referensi ?? 0);

                        if ($lastProduksi) {
                            // Alokasi produksi pesanan
                            ProduksiPesanan::create([
                                'produksi_id'       => $lastProduksi->id,
                                'pesanan_id'        => $defaultPesananId,
                                'produk_id'         => $newPid,
                                'qty_alokasi'       => $finalNewQty,
                                'hpp_per_unit'      => $hppUnitBaru,
                                'total_hpp_alokasi' => $finalNewQty * $hppUnitBaru,
                            ]);

                            // Detail produksi
                            DB::table('produksi_detail')->insert([
                                'produksi_id' => $lastProduksi->id,
                                'produk_id'   => $newPid,
                                'qty'         => $finalNewQty,
                                'hpp_total'   => $finalNewQty * $hppUnitBaru,
                                'created_at'  => now(),
                                'updated_at'  => now(),
                            ]);
                        }

                        // Tambah ke StokGudang Cold Kitchen
                        $stokGudang = StokGudang::where('gudang_id', $gudangB2BId)
                            ->where('barang_id', $newPid)
                            ->first();
                        if ($stokGudang) {
                            $stokGudang->increment('jumlah', $finalNewQty);
                        } else {
                            StokGudang::create([
                                'gudang_id' => $gudangB2BId,
                                'barang_id' => $newPid,
                                'jumlah'    => $finalNewQty,
                            ]);
                        }

                        $batch = StokGudangBatch::where('gudang_id', $gudangB2BId)
                            ->where('barang_id', $newPid)
                            ->latest()
                            ->first();
                        if ($batch) {
                            $batch->increment('qty_masuk', $finalNewQty);
                            $batch->increment('qty_sisa', $finalNewQty);
                        }
                    }
                }
            }

            // Hitung ulang total pesanan untuk seluruh pesanan terkait
            foreach ($pesananIds as $pId) {
                $pes = Pesanan::find($pId);
                if ($pes) {
                    $newTotal = PesananDetail::where('pesanan_id', $pId)->sum('subtotal');
                    $pes->update(['total_pesanan' => $newTotal]);
                }
            }

            if (!empty($request->alasan_edit)) {
                $wo->update([
                    'catatan' => trim(($wo->catatan ? $wo->catatan . ' | ' : '') . '[Edit Qty Superadmin: ' . $request->alasan_edit . ']')
                ]);
            }

            // Sinkronkan mutasi transfer_ck & stok outlet untuk semua produksi Cold Kitchen terkait jika WO berstatus Selesai
            if ($isSelesai) {
                $syncService = app(\App\Services\BsjTransferSyncService::class);
                $affectedProdIdsForSync = collect();
                if ($pesananIds->isNotEmpty()) {
                    $affectedProdIdsForSync = $affectedProdIdsForSync
                        ->merge(DB::table('alokasi_produksi_pesanan')->whereIn('pesanan_id', $pesananIds)->pluck('produksi_id'))
                        ->merge(DB::table('produksi')->whereIn('pesanan_id', $pesananIds)->pluck('id'));
                }
                foreach ($affectedProdIdsForSync->filter()->unique() as $syncProdId) {
                    $syncService->syncSingleProduksi((int) $syncProdId);
                }
            }

            DB::commit();
            $redirectParams = [
                'tab' => $request->input('tab', 'wo'),
            ];
            if ($request->filled('wo_page') && intval($request->input('wo_page')) > 1) {
                $redirectParams['wo_page'] = $request->input('wo_page');
            }
            if ($request->filled('search')) {
                $redirectParams['search'] = $request->input('search');
            }
            if ($request->filled('customer_id')) {
                $redirectParams['customer_id'] = $request->input('customer_id');
            }

            return redirect()->route('produksi.index', $redirectParams)->with('success', "Detail Work Order {$wo->kode_wo} berhasil diperbarui oleh Superadmin!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui WO: ' . $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 2. HALAMAN FORM INPUT DRAFT PRODUKSI (Mendukung Parsial & Sisa Target)
    |--------------------------------------------------------------------------
    */
    public function create(Request $request)
    {
        $workOrders = WorkOrder::where('status_wo', 'Diproses')->get();
        $gudangs = DB::table('master_gudang')->get();

        $selectedWoId = $request->get('work_order_id');
        $items = collect();

        if ($selectedWoId) {
            $woDetails = WorkOrderDetail::where('work_order_id', $selectedWoId)
                ->with('produk')
                ->get();

            $groupedItems = [];

            // Petakan grup produk & hitung total rencana targetnya
            foreach ($woDetails as $wod) {
                $pid = $wod->produk_id;
                
                if (!isset($groupedItems[$pid])) {
                    $groupedItems[$pid] = [
                        'produk_id'        => $pid,
                        'produk'           => $wod->produk,
                        'total_target'     => 0,
                        'sudah_diproduksi' => 0,
                    ];
                }
                
                $groupedItems[$pid]['total_target'] += $wod->qty_rencana;
            }

            // Hitung akumulasi produksi riil yang sudah tersimpan untuk WO ini
            foreach ($groupedItems as $pid => $data) {
                $currentPesananIds = $woDetails->where('produk_id', $pid)
                    ->pluck('pesanan_id')
                    ->filter()
                    ->toArray();

                $terproduksi = 0;

                if (!empty($currentPesananIds)) {
                    $terproduksi = DB::table('alokasi_produksi_pesanan')
                        ->whereIn('pesanan_id', $currentPesananIds)
                        ->where('produk_id', $pid)
                        ->sum('qty_alokasi');
                } else {
                    $pesananIdsAll = $woDetails->pluck('pesanan_id')->filter()->toArray();
                    $pesananIdUtama = !empty($pesananIdsAll) ? $pesananIdsAll[0] : null;

                    if ($pesananIdUtama) {
                        $terproduksi = DB::table('alokasi_produksi_pesanan')
                            ->join('produksi', 'alokasi_produksi_pesanan.produksi_id', '=', 'produksi.id')
                            ->where('produksi.pesanan_id', $pesananIdUtama)
                            ->where('alokasi_produksi_pesanan.produk_id', $pid)
                            ->whereNull('alokasi_produksi_pesanan.pesanan_id')
                            ->sum('alokasi_produksi_pesanan.qty_alokasi');
                    }
                }

                $groupedItems[$pid]['sudah_diproduksi'] = $terproduksi;
            }

            // Format data sisa target untuk dikirim ke blade view
            $items = collect($groupedItems)->map(function ($item) {
                $sisa = $item['total_target'] - $item['sudah_diproduksi'];
                return (object) [
                    'produk_id'        => $item['produk_id'],
                    'produk'           => $item['produk'],
                    'total_target'     => $item['total_target'],
                    'sudah_diproduksi' => $item['sudah_diproduksi'],
                    'sisa_target'      => $sisa > 0 ? $sisa : 0,
                ];
            })->filter(function($item) {
                return $item->sisa_target > 0; 
            })->values();
        }

        return view('produksi.create', compact('workOrders', 'gudangs', 'selectedWoId', 'items'));
    }

    /*
    |--------------------------------------------------------------------------
    | 3. SIMPAN DRAFT PRODUKSI (Tanpa kolom work_order_id di DB)
    |--------------------------------------------------------------------------
    */
    public function store(Request $request)
    {
        $request->validate([
            'work_order_id'    => 'required',
            'tanggal_produksi' => 'required|date',
            'produk_id'        => 'required|array',
            'qty_hasil'        => 'required|array',
        ]);

        // =========================================================================
        // BLOK VALIDASI CEK SISA TARGET (Mencegah input melebihi sisa WO)
        // =========================================================================
        $woDetails = DB::table('work_order_detail')->where('work_order_id', $request->work_order_id)->get();
        
        foreach ($request->produk_id as $key => $produkId) {
            $qtyInput = floatval($request->qty_hasil[$key]);
            if ($qtyInput <= 0) continue;

            $totalTarget = $woDetails->where('produk_id', $produkId)->sum('qty_rencana');

            $currentPesananIds = $woDetails->where('produk_id', $produkId)
                ->pluck('pesanan_id')->filter()->toArray();

            $terproduksi = 0;
            if (!empty($currentPesananIds)) {
                $terproduksi = DB::table('alokasi_produksi_pesanan')
                    ->whereIn('pesanan_id', $currentPesananIds)
                    ->where('produk_id', $produkId)
                    ->sum('qty_alokasi');
            } else {
                $pesananIdsAll = $woDetails->pluck('pesanan_id')->filter()->toArray();
                $pesananIdUtama = !empty($pesananIdsAll) ? $pesananIdsAll[0] : null;

                if ($pesananIdUtama) {
                    $terproduksi = DB::table('alokasi_produksi_pesanan')
                        ->join('produksi', 'alokasi_produksi_pesanan.produksi_id', '=', 'produksi.id')
                        ->where('produksi.pesanan_id', $pesananIdUtama)
                        ->where('alokasi_produksi_pesanan.produk_id', $produkId)
                        ->whereNull('alokasi_produksi_pesanan.pesanan_id')
                        ->sum('alokasi_produksi_pesanan.qty_alokasi');
                }
            }

            $sisaTarget = $totalTarget - $terproduksi;

            if ($qtyInput > $sisaTarget) {
                $namaProduk = DB::table('master_barang')->where('id', $produkId)->value('nama');
                return redirect()->back()->with('error', "Gagal Simpan! Jumlah produk '{$namaProduk}' ({$qtyInput} unit) melebihi sisa target. Maksimal yang bisa diinput adalah {$sisaTarget} unit.");
            }
        }
        // =========================================================================

        DB::beginTransaction();

        try {
            // Ambil referensi pesanan dari Work Order
            $pesananIds = DB::table('work_order_detail')
                ->where('work_order_id', $request->work_order_id)
                ->pluck('pesanan_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $pesananIdUtama = !empty($pesananIds) ? $pesananIds[0] : null;

            if (!$pesananIdUtama) {
                return redirect()->back()->with('error', 'Tidak dapat membuat Draft: Work Order ini tidak memiliki referensi Pesanan.');
            }

            // Simpan header sebagai DRAFT (HPP = 0, Stok belum dipotong)
            $produksiId = DB::table('produksi')->insertGetId([
                'kode_produksi'   => 'PRD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                'pesanan_id'      => $pesananIdUtama,
                'tanggal_mulai'   => $request->tanggal_produksi,
                'tanggal_selesai' => null, 
                'status_produksi' => 'Draft', 
                'gudang_bahan_id' => 3,
                'gudang_hasil_id' => 3,
                'created_by'      => auth()->id() ?? 1,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            foreach ($request->produk_id as $key => $produkId) {
                $qtyHasil = floatval($request->qty_hasil[$key]);
                if ($qtyHasil <= 0) continue;

                DB::table('produksi_detail')->insert([
                    'produksi_id' => $produksiId,
                    'produk_id'   => $produkId,
                    'qty'         => $qtyHasil,
                    'hpp_total'   => 0, 
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            DB::commit();
            return redirect()->route('produksi.index')->with('success', 'Draft Produksi berhasil disimpan. Data masih bisa diedit sebelum di-Approve.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal Simpan Draft! Pesan: ' . $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 4. HALAMAN EDIT DRAFT
    |--------------------------------------------------------------------------
    */
    public function edit($id)
    {
        $produksi = Produksi::with('details.produk')->findOrFail($id);
        return view('produksi.edit', compact('produksi'));
    }

    /*
    |--------------------------------------------------------------------------
    | 5. UPDATE DRAFT PRODUKSI (Edit qty hasil fisik sebelum approve)
    |--------------------------------------------------------------------------
    */
    public function update(Request $request, $id)
    {
        $produksi = Produksi::findOrFail($id);

        if ($produksi->status_produksi !== 'Draft') {
            return redirect()->back()->with('error', 'Data sudah di-Approve dan tidak dapat diedit.');
        }

        // =========================================================================
        // BLOK VALIDASI CEK SISA TARGET SAAT UPDATE
        // =========================================================================
        $wodUtama = DB::table('work_order_detail')
            ->where('pesanan_id', $produksi->pesanan_id)
            ->orderBy('id', 'desc')
            ->first();

        if ($wodUtama) {
            $workOrderId = $wodUtama->work_order_id;
            $woDetails = DB::table('work_order_detail')->where('work_order_id', $workOrderId)->get();

            foreach ($request->produk_id as $key => $produkId) {
                $qtyInput = floatval($request->qty_hasil[$key]);
                if ($qtyInput <= 0) continue;

                $totalTarget = $woDetails->where('produk_id', $produkId)->sum('qty_rencana');

                $currentPesananIds = $woDetails->where('produk_id', $produkId)
                    ->pluck('pesanan_id')->filter()->toArray();

                $terproduksi = 0;
                if (!empty($currentPesananIds)) {
                    $terproduksi = DB::table('alokasi_produksi_pesanan')
                        ->whereIn('pesanan_id', $currentPesananIds)
                        ->where('produk_id', $produkId)
                        ->sum('qty_alokasi');
                } else {
                    $pesananIdsAll = $woDetails->pluck('pesanan_id')->filter()->toArray();
                    $pesananIdUtamaCek = !empty($pesananIdsAll) ? $pesananIdsAll[0] : null;

                    if ($pesananIdUtamaCek) {
                        $terproduksi = DB::table('alokasi_produksi_pesanan')
                            ->join('produksi', 'alokasi_produksi_pesanan.produksi_id', '=', 'produksi.id')
                            ->where('produksi.pesanan_id', $pesananIdUtamaCek)
                            ->where('alokasi_produksi_pesanan.produk_id', $produkId)
                            ->whereNull('alokasi_produksi_pesanan.pesanan_id')
                            ->sum('alokasi_produksi_pesanan.qty_alokasi');
                    }
                }

                $sisaTarget = $totalTarget - $terproduksi;

                if ($qtyInput > $sisaTarget) {
                    $namaProduk = DB::table('master_barang')->where('id', $produkId)->value('nama');
                    return redirect()->back()->with('error', "Gagal Edit! Jumlah produk '{$namaProduk}' ({$qtyInput} unit) melebihi sisa target. Maksimal yang bisa diinput adalah {$sisaTarget} unit.");
                }
            }
        }
        // =========================================================================

        DB::beginTransaction();
        try {
            DB::table('produksi_detail')->where('produksi_id', $id)->delete();

            foreach ($request->produk_id as $key => $produkId) {
                $qtyHasil = floatval($request->qty_hasil[$key]);
                if ($qtyHasil <= 0) continue;

                DB::table('produksi_detail')->insert([
                    'produksi_id' => $id,
                    'produk_id'   => $produkId,
                    'qty'         => $qtyHasil,
                    'hpp_total'   => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            $produksi->update(['tanggal_mulai' => $request->tanggal_produksi]);

            DB::commit();
            return redirect()->route('produksi.index')->with('success', 'Draft Produksi berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal update draft: ' . $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 6. HAPUS DRAFT PRODUKSI
    |--------------------------------------------------------------------------
    */
    public function destroy($id)
    {
        $produksi = Produksi::findOrFail($id);
        $user = auth()->user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');

        if ($produksi->isLunas() && !$isSuperAdmin) {
            return redirect()->back()->with('error', 'Gagal: Produksi ' . $produksi->kode_produksi . ' sudah berstatus LUNAS. Data yang sudah dibayar harganya tidak boleh berubah dan tidak dapat dihapus oleh pengguna non-Super Admin.');
        }

        if ($produksi->status_produksi !== 'Draft') {
            return redirect()->back()->with('error', 'Tidak dapat menghapus produksi yang sudah di-Approve (Terkunci).');
        }

        DB::table('produksi_detail')->where('produksi_id', $id)->delete();
        $produksi->delete();

        return redirect()->route('produksi.index')->with('success', 'Draft Produksi berhasil dihapus secara permanen.');
    }

    /*
    |--------------------------------------------------------------------------
    | 7. APPROVE PRODUKSI (Tahap Final - Hitung FIFO HPP, Potong Stok, Jembatan WO)
    |--------------------------------------------------------------------------
    */
    public function approve(Request $request, $id)
    {
        // Ambil data draft produksi beserta item detail fisiknya
        $produksi = Produksi::with('details')->findOrFail($id);

        if ($produksi->status_produksi !== 'Draft') {
            return redirect()->back()->with('error', 'Data ini sudah disetujui sebelumnya dan terkunci.');
        }

        $isOverrideStok = $request->boolean('override_stok') || $request->input('override_stok') == '1';
        $isSuperAdmin = auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->username === 'superadmin');

        if ($isOverrideStok && !$isSuperAdmin) {
            return redirect()->back()->with('error', 'Akses ditolak: Persetujuan produksi dengan override stok kurang hanya dapat dilakukan oleh Super Admin.');
        }

        DB::beginTransaction();

        try {
            $gudangBahanId = $produksi->gudang_bahan_id;
            $gudangHasilId = $produksi->gudang_hasil_id;
            $fifoService   = app(\App\Services\FifoService::class);

            // Validasi formulasi resep & ketersediaan bahan baku jika BUKAN override oleh Super Admin
            if (!$isOverrideStok) {
                foreach ($produksi->details as $detail) {
                    $produk = MasterBarang::with('resep.bahan')->find($detail->produk_id);
                    if (!$produk) continue;

                    $resepBtkl = $produk ? ($produk->resepBtklBop ?: \App\Models\ResepBtklBop::where('produk_id', $detail->produk_id)->first()) : null;
                    $outputQty = ($resepBtkl && floatval($resepBtkl->output_qty) > 0) ? floatval($resepBtkl->output_qty) : 1;
                    $batchCount = floatval($detail->qty) / $outputQty;

                    $resepId = $produk->resep_id ?: ($resepBtkl ? $resepBtkl->id : null);
                    if ($resepId) {
                        $resepItems = ResepBahanBaku::where('resep_id', $resepId)->with(['bahan', 'alternatif.bahan'])->get();
                        foreach ($resepItems as $item) {
                            $qtyButuh = floatval($item->qty_bahan) * $batchCount;
                            $avail = $fifoService->checkBahanAvailability($item, $qtyButuh, $gudangBahanId);
                            if (!$avail['sufficient']) {
                                $namaBahan = $avail['nama'];
                                $stokBahan = $avail['stok'];
                                throw new \Exception("Approval belum dapat dilakukan: Stok {$namaBahan} di Gudang Cold Kitchen belum mencukupi (Tersedia: {$stokBahan}, Dibutuhkan: {$qtyButuh}). Silakan lakukan permintaan bahan atau gunakan opsi persetujuan override stok (Super Admin).");
                            }
                        }
                    }
                }
            }

            // --- LOGIKA JEMBATAN PELACAK WORK ORDER ID ---
            $wodUtama = DB::table('work_order_detail')
                ->where('pesanan_id', $produksi->pesanan_id)
                ->orderBy('id', 'desc')
                ->first();
                
            if (!$wodUtama) {
                throw new \Exception('Tidak dapat menemukan Work Order yang terkait dengan pesanan ini.');
            }
            $workOrderId = $wodUtama->work_order_id;
            // ----------------------------------------------

            // Ambil semua pesanan yang tergabung dalam Work Order tersebut
            $pesananIds = DB::table('work_order_detail')
                ->where('work_order_id', $workOrderId)
                ->pluck('pesanan_id')
                ->unique()
                ->values()
                ->toArray();

            // Eksekusi perhitungan per item produk hasil produksi
            foreach ($produksi->details as $detail) {
                $produkId = $detail->produk_id;
                $qtyHasil = floatval($detail->qty);
                $produk   = MasterBarang::find($produkId);

                if (!$produk) {
                    throw new \Exception("ID Produk {$produkId} tidak valid.");
                }

                $resepId = $produk->resep_id ?: ($produk->resepBtklBop ? $produk->resepBtklBop->id : null);
                if (is_null($resepId)) {
                    throw new \Exception("Produk '{$produk->nama}' belum memiliki resep.");
                }

                $totalBbbProduk = 0;

                $biayaTambahan = DB::table('resep_btkl_bop')->where('produk_id', $produkId)->first();
                $outputQty = ($biayaTambahan && floatval($biayaTambahan->output_qty) > 0) ? floatval($biayaTambahan->output_qty) : 1;
                $batchCount = $qtyHasil / $outputQty;

                // A. FIFO BAHAN BAKU
                $resepItems = ResepBahanBaku::where('resep_id', $resepId)->with(['bahan', 'alternatif.bahan'])->get();

                foreach ($resepItems as $item) {
                    $qtyButuh = floatval($item->qty_bahan) * $batchCount;

                    // Tentukan bahan yang dipakai (utama atau alternatif)
                    $resolved = $fifoService->resolveAlternativeBahan($item, $qtyButuh, $gudangBahanId);
                    $resolvedBahanId = $resolved['bahan_id'];

                    $fifoResult = $fifoService->consumeFIFO(
                        $resolvedBahanId,
                        $qtyButuh,
                        $gudangBahanId,
                        $isOverrideStok
                    );

                    $hppBahan = 0;
                    foreach ($fifoResult as $layer) {
                        $hppBahan += floatval($layer['qty_keluar']) * floatval($layer['harga_per_qty']);
                    }
                    $totalBbbProduk += $hppBahan;

                    $stokBahanGlobal = StokGudang::where('gudang_id', $gudangBahanId)
                        ->where('barang_id', $resolvedBahanId)
                        ->first();

                    if ($stokBahanGlobal) {
                        $stokBahanGlobal->decrement('jumlah', $qtyButuh);
                    } else {
                        StokGudang::create([
                            'gudang_id' => $gudangBahanId,
                            'barang_id' => $resolvedBahanId,
                            'jumlah'    => 0 - $qtyButuh,
                        ]);
                    }

                    // Catat transaksi keluar bahan baku untuk Buku Pembantu Persediaan
                    TransaksiStok::create([
                        'tanggal'        => now(),
                        'tipe'           => 'keluar',
                        'source_type'    => 'produksi',
                        'source_id'      => $produksi->id,
                        'gudang_asal_id' => $gudangBahanId,
                        'barang_id'      => $resolvedBahanId,
                        'qty'            => $qtyButuh,
                        'total_harga'    => $hppBahan,
                        'created_by'     => auth()->id() ?? 1,
                    ]);
                }

                // B. HITUNG BTKL & BOP (30% dari Total BBB)
                $totalBtklBop = $totalBbbProduk * 0.30;

                // C. HITUNG TOTAL HPP & UPDATE KE DETAIL PRODUKSI
                $hppKeseluruhan = $totalBbbProduk + $totalBtklBop;
                $hppPerUnit     = $qtyHasil > 0 ? ($hppKeseluruhan / $qtyHasil) : 0;

                // Pengaman terhadap anomali perbanyakan batch resep
                $customerId = $produksi->pesanan ? $produksi->pesanan->customer_id : null;
                $b2bPriceCheck = \App\Models\HargaBarangB2b::getHargaB2bKhusus($customerId, $produkId);
                $refHppCheck = \App\Models\HargaBarangB2b::getRealtimeHpp($produkId);
                $standardUnitHpp = $b2bPriceCheck ?: $refHppCheck;

                if ($standardUnitHpp > 0 && $hppPerUnit > ($standardUnitHpp * 2.5)) {
                    $hppPerUnit = $standardUnitHpp;
                    $hppKeseluruhan = $hppPerUnit * $qtyHasil;
                }

                DB::table('produksi_detail')
                    ->where('id', $detail->id)
                    ->update([
                        'hpp_total'  => $hppKeseluruhan,
                        'updated_at' => now()
                    ]);

                // D. TAMBAH STOK BARANG JADI KE GUDANG HASIL (STOK, BATCH & LOG TRANSAKSI)
                $stokBarangJadi = StokGudang::where('gudang_id', $gudangHasilId)
                    ->where('barang_id', $produkId)
                    ->first();

                if ($stokBarangJadi) {
                    $stokBarangJadi->increment('jumlah', $qtyHasil);
                } else {
                    StokGudang::create([
                        'gudang_id' => $gudangHasilId,
                        'barang_id' => $produkId,
                        'jumlah'    => $qtyHasil,
                    ]);
                }

                $defaultSupplierId  = DB::table('suppliers')->value('id') ?? 1;
                $defaultPembelianId = DB::table('pembelian')->value('id') ?? 1;
                $defaultPemDetailId = DB::table('pembelian_detail')->value('id') ?? 1;

                StokGudangBatch::create([
                    'gudang_id'           => $gudangHasilId,
                    'supplier_id'         => $defaultSupplierId,
                    'barang_id'           => $produkId,
                    'pembelian_id'        => null,
                    'pembelian_detail_id' => null,
                    'batch_number'        => 'PROD-' . $produksi->kode_produksi,
                    'qty_masuk'           => $qtyHasil,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $qtyHasil,
                    'harga_per_qty'       => $hppPerUnit,
                    'is_habis'            => false,
                ]);

                TransaksiStok::create([
                    'tanggal'          => now(),
                    'tipe'             => 'masuk',
                    'source_type'      => 'produksi',
                    'source_id'        => $produksi->id,
                    'gudang_tujuan_id' => $gudangHasilId,
                    'barang_id'        => $produkId,
                    'qty'              => $qtyHasil,
                    'total_harga'      => $hppKeseluruhan,
                    'created_by'       => auth()->id() ?? 1,
                ]);

                // E. DISTRIBUSI ALOKASI PESANAN DALAM WO
                // Prioritas: pesanan dengan estimasi_kirim PALING DEKAT/sudah lewat
                // dialokasikan lebih dulu. Detail tanpa relasi pesanan (mis. WO
                // gabungan tanpa referensi pesanan spesifik) ditaruh paling akhir.
                //
                // Sisa kebutuhan dihitung dari (qty_rencana - qty yang SUDAH
                // teralokasi dari batch produksi sebelumnya), bukan qty_rencana
                // mentah. Ini penting untuk input produksi parsial/bertahap:
                // batch baru tidak boleh menumpuk alokasi ke pesanan yang qty
                // rencananya sudah terpenuhi di batch-batch sebelumnya.
                $sisaBarangSiapBagi = $qtyHasil;

                $detailPesananWO = WorkOrderDetail::with('pesanan')
                    ->where('work_order_id', $workOrderId)
                    ->where('produk_id', $produkId)
                    ->get()
                    ->sort(function ($a, $b) {
                        $tglA = optional($a->pesanan)->estimasi_kirim;
                        $tglB = optional($b->pesanan)->estimasi_kirim;

                        if (is_null($tglA) && is_null($tglB)) {
                            return $a->id <=> $b->id;
                        }
                        if (is_null($tglA)) return 1;  // tanpa pesanan -> ke belakang
                        if (is_null($tglB)) return -1;

                        return $tglA <=> $tglB ?: $a->id <=> $b->id;
                    })
                    ->values();

                foreach ($detailPesananWO as $detailWO) {
                    if ($sisaBarangSiapBagi <= 0) break;

                    $qtyRencanaWO = floatval($detailWO->qty_rencana);

                    // Qty yang sudah teralokasi ke pesanan+produk ini dari
                    // batch-batch produksi sebelumnya (jika ada).
                    $sudahTeralokasi = DB::table('alokasi_produksi_pesanan')
                        ->where('pesanan_id', $detailWO->pesanan_id)
                        ->where('produk_id', $produkId)
                        ->sum('qty_alokasi');

                    $sisaKebutuhanDetail = $qtyRencanaWO - $sudahTeralokasi;
                    if ($sisaKebutuhanDetail <= 0) continue;

                    $qtyAlokasi = min($sisaKebutuhanDetail, $sisaBarangSiapBagi);

                    if ($qtyAlokasi > 0) {
                        ProduksiPesanan::create([
                            'produksi_id'       => $produksi->id,
                            'pesanan_id'        => $detailWO->pesanan_id,
                            'produk_id'         => $produkId,
                            'qty_alokasi'       => $qtyAlokasi,
                            'qty_terkirim'      => 0,
                            'hpp_per_unit'      => $hppPerUnit,
                            'total_hpp_alokasi' => $qtyAlokasi * $hppPerUnit,
                        ]);

                        $sisaBarangSiapBagi -= $qtyAlokasi;
                    }
                }
            }

            // F. VALIDASI STATUS AKUMULASI KETERPENUHAN (WO & PESANAN)
            $semuaWODetail = DB::table('work_order_detail')->where('work_order_id', $workOrderId)->get();
            $woSelesaiSempurna = true;

            foreach ($semuaWODetail as $wod) {
                $totalAlokasiTercatat = DB::table('alokasi_produksi_pesanan')
                    ->where('produk_id', $wod->produk_id)
                    ->where('pesanan_id', $wod->pesanan_id)
                    ->sum('qty_alokasi');

                if ($totalAlokasiTercatat < $wod->qty_rencana) {
                    $woSelesaiSempurna = false;
                }
            }

            DB::table('work_order')
                ->where('id', $workOrderId)
                ->update([
                    'status_wo'  => $woSelesaiSempurna ? 'Selesai' : 'Diproses',
                    'updated_at' => now(),
                ]);

            if (!empty($pesananIds)) {
                foreach ($pesananIds as $pesananId) {
                    $detailPesanan = DB::table('pesanan_detail')->where('pesanan_id', $pesananId)->get();
                    $pesananSelesaiSempurna = true;

                    foreach ($detailPesanan as $dp) {
                        $totalAlokasiPesanan = DB::table('alokasi_produksi_pesanan')
                            ->where('pesanan_id', $pesananId)
                            ->where('produk_id', $dp->produk_id)
                            ->sum('qty_alokasi');

                        if ($totalAlokasiPesanan < $dp->qty) {
                            $pesananSelesaiSempurna = false;
                            break; 
                        }
                    }

                    DB::table('pesanan')
                        ->where('id', $pesananId)
                        ->update([
                            'status_pesanan' => $pesananSelesaiSempurna ? 'Siap kirim' : 'Diproses',
                            'updated_at'     => now(),
                        ]);
                }
            }

            // G. UPDATE DATA UTAMA PRODUKSI DARI DRAFT MENJADI SELESAI
            DB::table('produksi')
                ->where('id', $produksi->id)
                ->update([
                    'status_produksi' => 'Selesai',
                    'tanggal_selesai' => now(),
                    'updated_at'      => now(),
                ]);

            // H. Sinkronisasi transfer hasil produksi Cold Kitchen ke outlet tujuan (hanya untuk pesanan outlet)
            app(\App\Services\BsjTransferSyncService::class)->syncSingleProduksi((int) $produksi->id);

            DB::commit();
            return redirect()->route('produksi.index')->with('success', 'Produksi berhasil disetujui! Seluruh stok gudang, FIFO, HPP, dan status pesanan telah diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal Approve! Pesan: ' . $e->getMessage());
        }
    }

/*
    |--------------------------------------------------------------------------
    | HALAMAN DETAIL PRODUKSI
    |--------------------------------------------------------------------------
    */
    public function show($id)
    {
        // Pastikan relasi ke detail, produk, pesanan, dan customer dimuat
        $produksi = Produksi::with(['details.produk', 'pesanan.customer'])->findOrFail($id);
        
        // Ambil nama gudang hasil secara manual agar tidak perlu repot mengubah Model
        $gudangHasil = DB::table('master_gudang')->where('id', $produksi->gudang_hasil_id)->first();
        $namaGudang = $gudangHasil ? $gudangHasil->nama : 'Gudang Tidak Diketahui';

        $customerId = $produksi->pesanan ? $produksi->pesanan->customer_id : null;
        $customerNama = $produksi->pesanan && $produksi->pesanan->customer ? ($produksi->pesanan->customer->nama ?? '') : '';
        $isCustomerKejingga = stripos($customerNama, 'kejingga') !== false;

        foreach ($produksi->details as $d) {
            $qty = floatval($d->qty);
            if ($qty <= 0) continue;

            $b2bPrice = \App\Models\HargaBarangB2b::getHargaB2bKhusus($customerId, $d->produk_id);
            $isMengikutiHpp = \App\Models\HargaBarangB2b::isMengikutiHpp($customerId, $d->produk_id);
            $currentUnitHpp = floatval($d->hpp_total) > 0 ? (floatval($d->hpp_total) / $qty) : 0;

            $refHpp = \App\Models\HargaBarangB2b::getRealtimeHpp($d->produk_id);
            if ($refHpp <= 0 && $d->produk) {
                $refHpp = floatval($d->produk->hpp_referensi ?? ($d->produk->harga_beli ?? 0));
            }
            if ($refHpp <= 0 && $b2bPrice > 0) {
                $refHpp = $b2bPrice;
            }

            $isDistorted = ($b2bPrice > 0 && $currentUnitHpp > ($b2bPrice * 2)) || ($refHpp > 0 && $currentUnitHpp > ($refHpp * 3));
            $isSameHppTarget = $isMengikutiHpp || $isCustomerKejingga;

            if ($isDistorted || ($isSameHppTarget && $b2bPrice > 0 && abs($currentUnitHpp - $b2bPrice) > 50)) {
                $correctedHppUnit = ($b2bPrice > 0) ? $b2bPrice : (($refHpp > 0) ? $refHpp : $currentUnitHpp);
                $correctedHppTotal = $qty * $correctedHppUnit;
                $d->hpp_total = $correctedHppTotal;

                DB::table('produksi_detail')->where('id', $d->id)->update([
                    'hpp_total'  => $correctedHppTotal,
                    'updated_at' => now(),
                ]);
            }
        }
        
        return view('produksi.show', compact('produksi', 'namaGudang'));
    }

    public function cetakPdf($id)
    {
        $produksi = Produksi::with(['details.produk', 'pesanan.customer'])->findOrFail($id);
        $gudangHasil = DB::table('master_gudang')->where('id', $produksi->gudang_hasil_id)->first();
        $namaGudang = $gudangHasil ? $gudangHasil->nama : 'Gudang Tidak Diketahui';

        $customerId = $produksi->pesanan ? $produksi->pesanan->customer_id : null;
        $customerNama = $produksi->pesanan && $produksi->pesanan->customer ? ($produksi->pesanan->customer->nama ?? '') : '';
        $isCustomerKejingga = stripos($customerNama, 'kejingga') !== false;

        foreach ($produksi->details as $d) {
            $qty = floatval($d->qty);
            if ($qty <= 0) continue;

            $b2bPrice = \App\Models\HargaBarangB2b::getHargaB2bKhusus($customerId, $d->produk_id);
            $isMengikutiHpp = \App\Models\HargaBarangB2b::isMengikutiHpp($customerId, $d->produk_id);
            $currentUnitHpp = floatval($d->hpp_total) > 0 ? (floatval($d->hpp_total) / $qty) : 0;

            $refHpp = \App\Models\HargaBarangB2b::getRealtimeHpp($d->produk_id);
            if ($refHpp <= 0 && $d->produk) {
                $refHpp = floatval($d->produk->hpp_referensi ?? ($d->produk->harga_beli ?? 0));
            }
            if ($refHpp <= 0 && $b2bPrice > 0) {
                $refHpp = $b2bPrice;
            }

            $isDistorted = ($b2bPrice > 0 && $currentUnitHpp > ($b2bPrice * 2)) || ($refHpp > 0 && $currentUnitHpp > ($refHpp * 3));
            $isSameHppTarget = $isMengikutiHpp || $isCustomerKejingga;

            if ($isDistorted || ($isSameHppTarget && $b2bPrice > 0 && abs($currentUnitHpp - $b2bPrice) > 50)) {
                $correctedHppUnit = ($b2bPrice > 0) ? $b2bPrice : (($refHpp > 0) ? $refHpp : $currentUnitHpp);
                $correctedHppTotal = $qty * $correctedHppUnit;
                $d->hpp_total = $correctedHppTotal;

                DB::table('produksi_detail')->where('id', $d->id)->update([
                    'hpp_total'  => $correctedHppTotal,
                    'updated_at' => now(),
                ]);
            }
        }

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('produksi.show-pdf', compact('produksi', 'namaGudang'));
        return $pdf->download('produksi-' . $produksi->kode_produksi . '.pdf');
    }

    /**
     * Minta / Mutasi Bahan Baku Kurang dari Gudang Utama ke Gudang Cold Kitchen
     */
    public function kirimBahanBaku($woId)
    {
        $wo = WorkOrder::with(['details.produk.resep.bahan', 'details.produk.resepBtklBop'])->findOrFail($woId);

        DB::beginTransaction();
        try {
            $gudangCold = MasterGudang::where('nama', 'like', '%Cold Kitchen%')->first()
                ?? MasterGudang::where('kategori', 'Produksi')->first();

            if (!$gudangCold) {
                throw new \Exception('Gudang Cold Kitchen belum tersedia di Master Gudang.');
            }

            $agregatBahan = [];
            foreach ($wo->details as $detail) {
                if (!$detail->produk || !$detail->produk->resep) continue;

                $sudah = DB::table('alokasi_produksi_pesanan')
                    ->where('pesanan_id', $detail->pesanan_id)
                    ->where('produk_id', $detail->produk_id)
                    ->sum('qty_alokasi') ?? 0;
                $sisaQty = max(0, floatval($detail->qty_rencana) - floatval($sudah));
                if ($sisaQty <= 0) $sisaQty = floatval($detail->qty_rencana);

                $outputQtyResep = ($detail->produk->resepBtklBop && floatval($detail->produk->resepBtklBop->output_qty) > 0) ? floatval($detail->produk->resepBtklBop->output_qty) : 1;
                $batchCount = $sisaQty / $outputQtyResep;

                foreach ($detail->produk->resep as $resep) {
                    $qtyKebutuhan = floatval($resep->qty_bahan) * $batchCount;
                    if (!isset($agregatBahan[$resep->bahan_id])) {
                        $agregatBahan[$resep->bahan_id] = [
                            'nama'   => $resep->bahan->nama ?? 'Bahan',
                            'butuh'  => 0,
                            'satuan' => $resep->bahan->satuan ?? '-',
                        ];
                    }
                    $agregatBahan[$resep->bahan_id]['butuh'] += $qtyKebutuhan;
                }
            }

            $bahanKurang = [];
            foreach ($agregatBahan as $bahanId => $data) {
                $stokDiCold = floatval(StokGudang::where('gudang_id', $gudangCold->id)->where('barang_id', $bahanId)->value('jumlah') ?? 0);
                $kurang = max(0, $data['butuh'] - $stokDiCold);
                if ($kurang > 0) {
                    $bahanKurang[$bahanId] = [
                        'qty'    => $kurang,
                        'satuan' => $data['satuan'],
                    ];
                }
            }

            if (empty($bahanKurang)) {
                return redirect()->back()->with('info', 'Seluruh bahan baku di Gudang Cold Kitchen sudah mencukupi. Tidak ada bahan yang perlu diminta.');
            }

            $gudangUtama = MasterGudang::where('nama', 'like', '%Utama%')->first()
                ?? MasterGudang::where('kategori', 'Utama')->first()
                ?? MasterGudang::first();

            if (!$gudangUtama) {
                throw new \Exception('Gudang Utama pengirim belum tersedia di Master Gudang.');
            }

            $kodePermintaan = 'REQ-COLD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            if (\Illuminate\Support\Facades\Schema::hasTable('permintaan_bahan_baku')) {
                $permintaanId = DB::table('permintaan_bahan_baku')->insertGetId([
                    'kode_permintaan'  => $kodePermintaan,
                    'gudang_asal_id'   => $gudangUtama->id,
                    'gudang_tujuan_id' => $gudangCold->id,
                    'tanggal'          => now(),
                    'status'           => 'Disetujui',
                    'catatan'          => 'Permintaan otomatis bahan baku untuk Work Order Cold Kitchen #' . $wo->kode_wo,
                    'created_by'       => auth()->id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);

                foreach ($bahanKurang as $bId => $d) {
                    DB::table('permintaan_bahan_baku_detail')->insert([
                        'permintaan_bahan_baku_id' => $permintaanId,
                        'barang_id'                => $bId,
                        'qty_minta'                => $d['qty'],
                        'qty_disetujui'            => $d['qty'],
                        'satuan'                   => $d['satuan'],
                        'created_at'               => now(),
                        'updated_at'               => now(),
                    ]);
                }
            }

            $fifoService = app(\App\Services\FifoService::class);
            $itemsTransferred = 0;

            foreach ($bahanKurang as $bId => $d) {
                $qtyMinta = $d['qty'];
                $layers = $fifoService->consumeFIFO($bId, $qtyMinta, $gudangUtama->id, null, true);

                $hppSubtotal = 0;
                foreach ($layers as $layer) {
                    $hppSubtotal += floatval($layer['qty_keluar']) * floatval($layer['harga_per_qty']);
                }

                // Kurangi stok di Gudang Utama
                $stokUtama = StokGudang::where('gudang_id', $gudangUtama->id)->where('barang_id', $bId)->first();
                if ($stokUtama) {
                    $stokUtama->decrement('jumlah', $qtyMinta);
                }

                // Catat transaksi stok keluar Gudang Utama
                TransaksiStok::create([
                    'tanggal'          => now(),
                    'tipe'             => 'keluar',
                    'source_type'      => 'mutasi_antar_gudang',
                    'source_id'        => $wo->id,
                    'gudang_asal_id'   => $gudangUtama->id,
                    'gudang_tujuan_id' => $gudangCold->id,
                    'barang_id'        => $bId,
                    'qty'              => $qtyMinta,
                    'total_harga'      => $hppSubtotal,
                    'created_by'       => auth()->id() ?? 1,
                ]);

                // Tambahkan stok ke Gudang Cold Kitchen
                $stokCold = StokGudang::where('gudang_id', $gudangCold->id)->where('barang_id', $bId)->first();
                if ($stokCold) {
                    $stokCold->increment('jumlah', $qtyMinta);
                } else {
                    StokGudang::create([
                        'gudang_id' => $gudangCold->id,
                        'barang_id' => $bId,
                        'jumlah'    => $qtyMinta,
                    ]);
                }

                // Buat batch baru di Gudang Cold Kitchen
                $supplierId  = DB::table('suppliers')->value('id') ?? 1;
                $pembelianId = DB::table('pembelian')->value('id') ?? 1;
                $pemDetailId = DB::table('pembelian_detail')->value('id') ?? 1;
                $hargaPerUnit = $qtyMinta > 0 ? ($hppSubtotal / $qtyMinta) : 0;

                StokGudangBatch::create([
                    'gudang_id'           => $gudangCold->id,
                    'supplier_id'         => $supplierId,
                    'barang_id'           => $bId,
                    'pembelian_id'        => null,
                    'pembelian_detail_id' => null,
                    'batch_number'        => 'MUTASI-COLD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
                    'qty_masuk'           => $qtyMinta,
                    'qty_keluar'          => 0,
                    'qty_sisa'            => $qtyMinta,
                    'harga_per_qty'       => $hargaPerUnit,
                    'is_habis'            => false,
                ]);

                // Catat transaksi stok masuk Gudang Cold Kitchen
                TransaksiStok::create([
                    'tanggal'          => now(),
                    'tipe'             => 'masuk',
                    'source_type'      => 'mutasi_antar_gudang',
                    'source_id'        => $wo->id,
                    'gudang_asal_id'   => $gudangUtama->id,
                    'gudang_tujuan_id' => $gudangCold->id,
                    'barang_id'        => $bId,
                    'qty'              => $qtyMinta,
                    'total_harga'      => $hppSubtotal,
                    'created_by'       => auth()->id() ?? 1,
                ]);

                $itemsTransferred++;
            }

            $wo->update([
                'status_wo' => 'Diproses',
                'catatan'   => ($wo->catatan ? $wo->catatan . ' | ' : '') . 'Bahan baku telah dimutasi dari Gudang Utama (' . date('d/m/Y H:i') . ')',
            ]);

            DB::commit();
            return redirect()->back()->with('success', "Berhasil meminta {$itemsTransferred} jenis bahan baku dari Gudang Utama ke Gudang Cold Kitchen untuk WO #{$wo->kode_wo}. Status WO telah diperbarui menjadi 'Diproses'.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses permintaan bahan ke Gudang Utama: ' . $e->getMessage());
        }
    }

    /**
     * Hapus seluruh data transaksi Cold Kitchen (Permintaan B2B, Work Order, dan Hasil Produksi)
     */
    public function resetColdKitchen(Request $request)
    {
        $user = auth()->user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->username === 'superadmin');
        if (!$isSuperAdmin) {
            return redirect()->back()->with('error', 'Akses ditolak: Hanya Super Admin yang memiliki kewenangan mereset seluruh transaksi.');
        }

        try {
            $result = \App\Services\ColdKitchenResetService::resetAll();

            return redirect()->route('produksi.index')->with('success', "Seluruh transaksi Cold Kitchen berhasil dibersihkan ({$result['pesanan_deleted']} pesanan, {$result['wo_deleted']} WO, {$result['produksi_deleted']} produksi). Kini Anda dapat memulai WO pertama kali dengan bersih.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mereset transaksi Cold Kitchen: ' . $e->getMessage());
        }
    }
}