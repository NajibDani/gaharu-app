<?php

namespace App\Http\Controllers;

use App\Models\Keterlambatan;
use App\Models\Karyawan;
use App\Models\Penggajian;
use App\Models\MasterShift;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class KeterlambatanController extends Controller
{
    private function getOutlet(Request $request): string
    {
        $user = auth()->user();
        $role = $user->role->nama ?? '';

        if ($role === 'Kepala Outlet Gaharu') {
            return 'Gaharu';
        }
        if ($role === 'Kepala Outlet Kejingga') {
            return 'Kejingga';
        }

        return $request->query('outlet', 'Gaharu');
    }

    /**
     * TAMPILAN UTAMA DATA KETERLAMBATAN (Mirip Spreadsheet Gambar 1 & Gambar 2)
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $periode = $request->query('periode', date('Y-m'));
        $selectedOutlet = $this->getOutlet($request);

        $query = Keterlambatan::with('karyawan')
            ->whereHas('karyawan', function ($q) use ($selectedOutlet) {
                $q->where('outlet', $selectedOutlet);
            });

        // Filter berdasarkan bulan & tahun (misal 2026-02)
        if ($periode) {
            $query->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$periode]);
        }

        if ($search) {
            $query->whereHas('karyawan', function ($q) use ($search) {
                $q->where('nama_karyawan', 'like', '%' . $search . '%');
            });
        }

        $listKeterlambatan = $query->orderBy('karyawan_id', 'asc')
            ->orderBy('tanggal', 'asc')
            ->get();

        // Self-heal data lama yang potongannya masih dibatasi gaji pokok lama, bukan tarif harian total
        foreach ($listKeterlambatan as $item) {
            if ($item->karyawan && $item->jam_shift && $item->jam_datang) {
                $kalkulasi = Keterlambatan::hitungPotongan($item->jam_shift, $item->jam_datang);
                $gajiHarian = $item->karyawan->getGajiHarianForDate($item->tanggal);
                $potonganSeharusnya = min((float)$kalkulasi['potongan'], (float)$gajiHarian);
                if ($potonganSeharusnya > 0 && abs((float)$item->potongan - $potonganSeharusnya) > 0.01) {
                    $item->update(['potongan' => $potonganSeharusnya]);
                    $item->potongan = $potonganSeharusnya;
                    $this->syncKePenggajian($item->karyawan_id, $item->tanggal);
                }
            }
        }

        // Hitung Akumulasi Potongan Per Karyawan & Per Periode Gaji Spesifik
        // PENTING: Hanya akumulasikan potongan dari periode yang BELUM TERBAYAR (status_jurnal = false).
        // Potongan dari periode yang sudah terbayar tetap tampil di tabel sebagai riwayat.
        $akumulasiPerKaryawanPeriode = [];
        $lastRowPerKaryawanPeriode   = [];
        $totalKejadian               = $listKeterlambatan->count();
        $carbonPeriodeEnd            = $periode ? Carbon::parse($periode . '-01')->endOfMonth()->format('Y-m-d') : date('Y-m-t');

        // Pre-load status pembayaran (status_jurnal) per karyawan per periode dari tabel penggajian
        // Key: "{karyawan_id}_{periode_bulan_tahun}_{pilihan_periode}" => bool (true = sudah terbayar)
        $karyawanIds = $listKeterlambatan->pluck('karyawan_id')->unique()->values()->toArray();
        $paidStatusCache = [];
        if (!empty($karyawanIds)) {
            $payrollRecords = Penggajian::whereIn('karyawan_id', $karyawanIds)->get();
            foreach ($payrollRecords as $pr) {
                $cacheKey = $pr->karyawan_id . '_' . $pr->periode_bulan_tahun . '_' . ($pr->pilihan_periode ?? 1);
                $paidStatusCache[$cacheKey] = (bool) $pr->status_jurnal;
            }
        }

        // Helper: Cek apakah suatu item keterlambatan berada di periode penggajian yang sudah terbayar
        $isItemPeriodPaid = function ($item, $pInfo) use ($paidStatusCache, $periode) {
            $kId = $item->karyawan_id;
            $pKey = $pInfo['key'] ?? 'REG';

            // Tentukan pilihan_periode berdasarkan key periode
            $pilihanPeriode = ($pKey === 'P2') ? 2 : 1;

            // Cek di cache: cocokkan berdasarkan periode bulan/tahun yang sedang ditampilkan
            // Untuk periode lintas bulan, cek semua periode yang mungkin terkait
            $periodesToCheck = [$periode];

            // Jika item punya rentang spesifik yang lintas bulan, tambahkan periode bulan sebelumnya
            if (!empty($pInfo['mulai'])) {
                $periodeStart = Carbon::parse($pInfo['mulai'])->format('Y-m');
                if (!in_array($periodeStart, $periodesToCheck)) {
                    $periodesToCheck[] = $periodeStart;
                }
            }
            if (!empty($pInfo['selesai'])) {
                $periodeEnd = Carbon::parse($pInfo['selesai'])->format('Y-m');
                if (!in_array($periodeEnd, $periodesToCheck)) {
                    $periodesToCheck[] = $periodeEnd;
                }
            }

            // Tambahkan juga periode berdasarkan tanggal item itu sendiri
            $periodeItem = Carbon::parse($item->tanggal)->format('Y-m');
            if (!in_array($periodeItem, $periodesToCheck)) {
                $periodesToCheck[] = $periodeItem;
            }

            foreach ($periodesToCheck as $prd) {
                $cacheKey = $kId . '_' . $prd . '_' . $pilihanPeriode;
                if (isset($paidStatusCache[$cacheKey]) && $paidStatusCache[$cacheKey]) {
                    return true;
                }
            }

            return false;
        };

        // Variabel akumulasi: total potongan bulan ini HANYA dari periode yang belum terbayar
        $totalPotonganBulanIni = 0;

        foreach ($listKeterlambatan as $item) {
            $karyawan = $item->karyawan;
            $pInfo = $karyawan ? $karyawan->getPeriodeGajiLabelForDate($item->tanggal) : [
                'key'         => 'REG',
                'label'       => 'Reguler',
                'badge_class' => 'bg-light text-secondary border',
                'mulai'       => null,
                'selesai'     => null,
            ];
            $item->periode_info = $pInfo;

            $kId = $item->karyawan_id;
            $pKey = $pInfo['key'];

            // Cek apakah item ini berada di periode yang sudah terbayar
            $isPaid = $isItemPeriodPaid($item, $pInfo);
            $item->is_period_paid = $isPaid;

            if (!isset($akumulasiPerKaryawanPeriode[$kId])) {
                $akumulasiPerKaryawanPeriode[$kId] = [];
            }

            // Hanya akumulasikan jika periode BELUM terbayar
            if (!$isPaid) {
                // Jika periode memiliki rentang tanggal spesifik (misal Periode A lintas bulan 21/10 - 21/11),
                // akumulasi subtotal periode harus mencakup seluruh keterlambatan dalam rentang periode aktual s.d. bulan aktif
                // TETAPI hanya jika periode tersebut belum terbayar
                if (!empty($pInfo['mulai']) && !empty($pInfo['selesai']) && $pKey !== 'REG') {
                    $akumulasiPerKaryawanPeriode[$kId][$pKey] = (float) Keterlambatan::where('karyawan_id', $kId)
                        ->whereBetween('tanggal', [$pInfo['mulai'], $pInfo['selesai']])
                        ->where('tanggal', '<=', $carbonPeriodeEnd)
                        ->sum('potongan');
                } else {
                    if (!isset($akumulasiPerKaryawanPeriode[$kId][$pKey])) {
                        $akumulasiPerKaryawanPeriode[$kId][$pKey] = 0;
                    }
                    $akumulasiPerKaryawanPeriode[$kId][$pKey] += $item->potongan;
                }

                $totalPotonganBulanIni += $item->potongan;
            } else {
                // Periode sudah terbayar: set akumulasi 0 (sudah terbayar, tidak perlu ditagih lagi)
                if (!isset($akumulasiPerKaryawanPeriode[$kId][$pKey])) {
                    $akumulasiPerKaryawanPeriode[$kId][$pKey] = 0;
                }
            }

            $lastRowPerKaryawanPeriode[$kId][$pKey] = $item->id;
        }

        $karyawans = Karyawan::where('outlet', $selectedOutlet)->orderBy('nama_karyawan', 'asc')->get();

        // Daftar Periode Tersedia
        $periodes = Keterlambatan::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as periode")
            ->groupBy('periode')
            ->orderBy('periode', 'desc')
            ->pluck('periode')
            ->toArray();

        if (!in_array(date('Y-m'), $periodes)) {
            array_unshift($periodes, date('Y-m'));
        }

        MasterShift::ensureTableExists();
        $shifts = MasterShift::orderBy('jam_shift', 'asc')->get();

        return view('keterlambatan.index', compact(
            'listKeterlambatan',
            'karyawans',
            'shifts',
            'periode',
            'periodes',
            'search',
            'akumulasiPerKaryawanPeriode',
            'lastRowPerKaryawanPeriode',
            'totalKejadian',
            'totalPotonganBulanIni',
            'selectedOutlet'
        ));
    }

    /**
     * MENYIMPAN DATA KETERLAMBATAN BARU
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawan,id',
            'tanggal'     => 'required|date',
            'shift'       => 'nullable|string|max:100',
            'jam_shift'   => 'required',
            'jam_datang'  => 'required',
            'keterangan'  => 'nullable|string',
        ]);

        $jamShift = strlen($request->jam_shift) == 5 ? $request->jam_shift . ':00' : $request->jam_shift;
        $jamDatang = strlen($request->jam_datang) == 5 ? $request->jam_datang . ':00' : $request->jam_datang;

        $kalkulasi = Keterlambatan::hitungPotongan($jamShift, $jamDatang);

        $karyawan = Karyawan::findOrFail($request->karyawan_id);
        $gajiHarian = $karyawan->getGajiHarianForDate($request->tanggal);
        
        $potongan = $kalkulasi['potongan'];
        if ($potongan > $gajiHarian) {
            $potongan = $gajiHarian;
        }

        $shiftName = $request->shift;
        if ($shiftName === 'Custom' && $request->filled('custom_shift')) {
            $shiftName = trim($request->custom_shift);
        } elseif ($shiftName === 'Custom') {
            $shiftName = 'Custom ' . substr($jamShift, 0, 5);
        }

        $keterlambatan = Keterlambatan::create([
            'karyawan_id'  => $request->karyawan_id,
            'tanggal'      => $request->tanggal,
            'shift'        => $shiftName,
            'jam_shift'    => $jamShift,
            'jam_datang'   => $jamDatang,
            'durasi_menit' => $kalkulasi['durasi_menit'],
            'potongan'     => $potongan,
            'keterangan'   => $request->keterangan,
        ]);

        // Otomatis Sync / Linked ke Penggajian Karyawan
        $this->syncKePenggajian($request->karyawan_id, $request->tanggal);

        return redirect()->back()->with('success', "Data keterlambatan {$karyawan->nama_karyawan} berhasil dicatat (Potongan: Rp " . number_format($potongan, 0, ',', '.') . ") dan otomatis terhubung ke Penggajian.");
    }

    /**
     * UPDATE DATA KETERLAMBATAN
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawan,id',
            'tanggal'     => 'required|date',
            'shift'       => 'nullable|string|max:100',
            'jam_shift'   => 'required',
            'jam_datang'  => 'required',
            'keterangan'  => 'nullable|string',
        ]);

        $keterlambatan = Keterlambatan::findOrFail($id);
        $oldKaryawanId = $keterlambatan->karyawan_id;
        $oldTanggal    = $keterlambatan->tanggal;

        $jamShift = strlen($request->jam_shift) == 5 ? $request->jam_shift . ':00' : $request->jam_shift;
        $jamDatang = strlen($request->jam_datang) == 5 ? $request->jam_datang . ':00' : $request->jam_datang;

        $kalkulasi = Keterlambatan::hitungPotongan($jamShift, $jamDatang);

        $karyawan = Karyawan::findOrFail($request->karyawan_id);
        $gajiHarian = $karyawan->getGajiHarianForDate($request->tanggal);
        
        $potongan = $kalkulasi['potongan'];
        if ($potongan > $gajiHarian) {
            $potongan = $gajiHarian;
        }

        $shiftName = $request->shift;
        if ($shiftName === 'Custom' && $request->filled('custom_shift')) {
            $shiftName = trim($request->custom_shift);
        } elseif ($shiftName === 'Custom') {
            $shiftName = 'Custom ' . substr($jamShift, 0, 5);
        }

        $keterlambatan->update([
            'karyawan_id'  => $request->karyawan_id,
            'tanggal'      => $request->tanggal,
            'shift'        => $shiftName,
            'jam_shift'    => $jamShift,
            'jam_datang'   => $jamDatang,
            'durasi_menit' => $kalkulasi['durasi_menit'],
            'potongan'     => $potongan,
            'keterangan'   => $request->keterangan,
        ]);

        // Sync ke penggajian karyawan baru & lama
        $this->syncKePenggajian($request->karyawan_id, $request->tanggal);
        if ($oldKaryawanId != $request->karyawan_id || $oldTanggal != $request->tanggal) {
            $this->syncKePenggajian($oldKaryawanId, $oldTanggal);
        }

        return redirect()->back()->with('success', 'Data keterlambatan berhasil diperbarui dan otomatis disinkronkan ke Penggajian.');
    }

    /**
     * HAPUS DATA KETERLAMBATAN
     */
    public function destroy($id): RedirectResponse
    {
        $keterlambatan = Keterlambatan::findOrFail($id);
        $karyawanId = $keterlambatan->karyawan_id;
        $tanggal = $keterlambatan->tanggal;

        $keterlambatan->delete();

        // Sync ke penggajian
        $this->syncKePenggajian($karyawanId, $tanggal);

        return redirect()->back()->with('success', 'Data keterlambatan berhasil dihapus dan potongan penggajian diperbarui.');
    }

    /**
     * AJAX HITUNG DURASI & POTONGAN SECARA LIVE
     */
    public function hitungAjax(Request $request): JsonResponse
    {
        $jamShift = $request->query('jam_shift');
        $jamDatang = $request->query('jam_datang');
        $karyawanId = $request->query('karyawan_id');
        $tanggal = $request->query('tanggal');

        if (!$jamShift || !$jamDatang) {
            return response()->json(['durasi_menit' => 0, 'potongan' => 0, 'potongan_formatted' => 'Rp 0']);
        }

        $res = Keterlambatan::hitungPotongan($jamShift, $jamDatang);
        
        if ($karyawanId && $tanggal) {
            $karyawan = Karyawan::find($karyawanId);
            if ($karyawan) {
                $gajiHarian = $karyawan->getGajiHarianForDate($tanggal);
                if ($res['potongan'] > $gajiHarian) {
                    $res['potongan'] = $gajiHarian;
                }
            }
        }
        
        $res['potongan_formatted'] = 'Rp ' . number_format($res['potongan'], 0, ',', '.');

        return response()->json($res);
    }

    /**
     * HELPER METHOD: Sinkronkan Akumulasi Potongan Keterlambatan ke Penggajian Karyawan secara terpisah per periode
     */
    private function syncKePenggajian($karyawanId, $tanggal): void
    {
        $carbonTgl = Carbon::parse($tanggal);
        $tglStr = $carbonTgl->format('Y-m-d');
        $periodeStr = $carbonTgl->format('Y-m');

        // Cari semua record penggajian karyawan ini yang BELUM dijurnal
        $payrolls = Penggajian::where('karyawan_id', $karyawanId)
            ->where('status_jurnal', false)
            ->get();

        foreach ($payrolls as $payroll) {
            $kw = $payroll->karyawan;
            $pNum = (int)($payroll->pilihan_periode ?? 1);

            $range = Penggajian::getDateRangeForPayroll($kw ?: $karyawanId, $payroll->periode_bulan_tahun, $pNum, $payroll);

            // Jika tanggal presensi berada dalam rentang aktual slip gaji ini, atau bulan sama
            if (($tglStr >= $range['start'] && $tglStr <= $range['end']) || $payroll->periode_bulan_tahun === $periodeStr) {
                // Hitung total potongan keterlambatan akurat dari tabel Keterlambatan secara dinamis
                $potonganPeriode = Penggajian::hitungPotonganTerlambat($kw ?: $karyawanId, $payroll->periode_bulan_tahun, $pNum);

                $totalDeductions = floatval($potonganPeriode) +
                                   floatval($payroll->potongan_inventaris ?? 0) +
                                   floatval($payroll->potongan_kasbon ?? 0) +
                                   floatval($payroll->potongan_deposit ?? 0) +
                                   floatval($payroll->potongan_dll ?? 0);

                $totalEarnings = floatval($payroll->total_earnings ?? (
                    ($payroll->gaji_utama ?? 0) + ($payroll->lembur ?? 0) + ($payroll->bonus_target ?? 0) +
                    ($payroll->bonus_tanggal_merah ?? 0) + ($payroll->bonus_birthday ?? 0) + ($payroll->pengembalian_deposit ?? 0) + ($payroll->bonus_dll ?? 0)
                ));

                $totalGajiBersih = $totalEarnings - $totalDeductions;

                $payroll->update([
                    'potongan_terlambat' => $potonganPeriode,
                    'total_deductions'   => $totalDeductions,
                    'total_gaji_bersih'  => $totalGajiBersih,
                ]);
            }
        }
    }

    /**
     * AJAX: Get all master shifts
     */
    public function getShifts(): JsonResponse
    {
        MasterShift::ensureTableExists();
        $shifts = MasterShift::orderBy('jam_shift', 'asc')->get();
        return response()->json($shifts);
    }

    /**
     * AJAX: Tambah Master Shift baru
     */
    public function storeShift(Request $request): JsonResponse
    {
        $request->validate([
            'nama'      => 'required|string|max:100',
            'jam_shift' => 'required',
        ]);

        $jamShift = strlen($request->jam_shift) == 5 ? $request->jam_shift . ':00' : $request->jam_shift;

        MasterShift::ensureTableExists();
        $shift = MasterShift::create([
            'nama'      => trim($request->nama),
            'jam_shift' => $jamShift,
            'urutan'    => (int) ($request->urutan ?? 0),
        ]);

        $allShifts = MasterShift::orderBy('jam_shift', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Pilihan shift baru berhasil ditambahkan.',
            'shift'   => $shift,
            'shifts'  => $allShifts,
        ]);
    }

    /**
     * AJAX: Edit Master Shift
     */
    public function updateShift(Request $request, $id): JsonResponse
    {
        $request->validate([
            'nama'      => 'required|string|max:100',
            'jam_shift' => 'required',
        ]);

        $jamShift = strlen($request->jam_shift) == 5 ? $request->jam_shift . ':00' : $request->jam_shift;

        $shift = MasterShift::findOrFail($id);
        $shift->update([
            'nama'      => trim($request->nama),
            'jam_shift' => $jamShift,
        ]);

        $allShifts = MasterShift::orderBy('jam_shift', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Pilihan shift berhasil diperbarui.',
            'shift'   => $shift,
            'shifts'  => $allShifts,
        ]);
    }

    /**
     * AJAX: Hapus Master Shift
     */
    public function deleteShift($id): JsonResponse
    {
        $shift = MasterShift::findOrFail($id);
        $shift->delete();

        $allShifts = MasterShift::orderBy('jam_shift', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Pilihan shift berhasil dihapus.',
            'shifts'  => $allShifts,
        ]);
    }
}
