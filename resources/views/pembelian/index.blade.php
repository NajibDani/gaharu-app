<x-app-layout>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

    <style>
        .ts-dropdown {
            z-index: 99999 !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
            border: 1px solid #dcd3cb !important;
            border-radius: 0.5rem !important;
        }
        .ts-wrapper.form-select {
            padding: 0 !important;
            border: none !important;
        }
        .ts-control {
            border-radius: 0.375rem !important;
            min-height: 31px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
        }
        .ts-dropdown .option {
            padding: 8px 12px !important;
            font-size: 13px !important;
        }
        .ts-dropdown .active {
            background-color: #DE8958 !important;
            color: #ffffff !important;
        }
    </style>

    <x-slot name="header">Pembelian</x-slot>

    <div class="container-fluid px-2 px-md-4 py-3">

        <h4 class="fw-bold text-dark mb-3">Data Pembelian</h4>

        @if(session('success'))
            <div class="alert alert-success rounded-3 shadow-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger rounded-3 shadow-sm d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger rounded-3 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Gagal menyimpan:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ALERT SARAN RESTOCK BAHAN BAKU GUDANG UTAMA --}}
        @if(!empty($countLowStockUtama) && $countLowStockUtama > 0)
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border-left: 5px solid #DE8958 !important;">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px; background-color: #DE8958;">
                                <i class="bi bi-lightbulb-fill"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-1">
                                    Saran Restock Bahan Baku Gudang Utama
                                </h6>
                                <p class="text-muted small mb-0">
                                    Terdapat <strong>{{ $countLowStockUtama }} item</strong> bahan baku yang stoknya di Gudang Utama sudah atau hampir mencapai batas minimum stok.
                                </p>
                            </div>
                        </div>
                        <button type="button" class="btn text-white fw-bold shadow-sm d-inline-flex align-items-center" id="btn-open-saran-modal" data-bs-toggle="modal" data-bs-target="#modalTambahPembelian" data-expand-saran="true" style="background-color: #DE8958;">
                            <i class="bi bi-plus-circle-fill me-1"></i> Buat Pembelian &amp; Lihat Saran
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <button type="button" class="btn text-white mb-0 shadow-sm fw-semibold d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahPembelian" style="background-color: #DE8958; border-radius: 8px;">
                <i class="bi bi-plus-lg"></i> Tambah Pembelian
            </button>
        </div>

        {{-- FILTER BAR --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="border: 1px solid #DCD3CB !important;">
            <div class="card-body py-3">
                <form action="{{ route('pembelian.index') }}" method="GET" id="form-filter-pembelian">
                    <div class="row g-2 align-items-end">

                        {{-- CARI --}}
                        <div class="col-lg-3 col-md-4">
                            <label class="form-label fw-semibold small mb-1">Cari Kode / Keterangan</label>
                            <input type="text" name="search" class="form-control form-control-sm"
                                   placeholder="Cari kode, supplier, keterangan..."
                                   value="{{ request('search') }}">
                        </div>

                        {{-- URUTAN --}}
                        <div class="col-lg-2 col-md-3">
                            <label class="form-label fw-semibold small mb-1">Urutan</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                                <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                            </select>
                        </div>

                        {{-- STATUS PEMBAYARAN --}}
                        <div class="col-lg-2 col-md-3">
                            <label class="form-label fw-semibold small mb-1">Status Pembayaran</label>
                            <select name="status_pembayaran" class="form-select form-select-sm">
                                <option value="">-- Semua Status --</option>
                                <option value="belum_dicatat" {{ request('status_pembayaran') === 'belum_dicatat' ? 'selected' : '' }}>Belum Dicatat</option>
                                <option value="cod"           {{ request('status_pembayaran') === 'cod'           ? 'selected' : '' }}>COD</option>
                                <option value="belum_lunas"   {{ request('status_pembayaran') === 'belum_lunas'   ? 'selected' : '' }}>Belum Lunas</option>
                                <option value="lunas"         {{ request('status_pembayaran') === 'lunas'         ? 'selected' : '' }}>Lunas</option>
                            </select>
                        </div>

                        {{-- STATUS PENERIMAAN --}}
                        <div class="col-lg-2 col-md-3">
                            <label class="form-label fw-semibold small mb-1">Status Penerimaan</label>
                            <select name="status_penerimaan" class="form-select form-select-sm">
                                <option value="">-- Semua Status --</option>
                                <option value="belum_diterima" {{ request('status_penerimaan') === 'belum_diterima' ? 'selected' : '' }}>Belum Diterima</option>
                                <option value="diterima"       {{ request('status_penerimaan') === 'diterima'       ? 'selected' : '' }}>Sudah Diterima</option>
                            </select>
                        </div>

                        {{-- FILTER TANGGAL --}}
                        <div class="col-lg-2 col-md-3 position-relative">
                            <label class="form-label fw-semibold small mb-1">Filter Tanggal</label>
                            <input type="hidden" name="dari"   id="pb_filter_dari"   value="{{ request('dari') }}">
                            <input type="hidden" name="sampai" id="pb_filter_sampai" value="{{ request('sampai') }}">

                            <button type="button" class="btn btn-sm btn-outline-secondary bg-white text-dark w-100 d-flex align-items-center justify-content-between py-1 px-2 rounded-3 shadow-none border"
                                    id="pb-btn-date-trigger" style="min-height: 31px;">
                                <span id="pb-date-range-label" class="small text-truncate">
                                    <i class="bi bi-calendar3 me-1 text-primary"></i>
                                    <span id="pb-text-date-display">Semua Tanggal</span>
                                </span>
                                <i class="bi bi-chevron-down small text-muted ms-1"></i>
                            </button>

                            {{-- POPOVER DATE RANGE --}}
                            <div id="pb-date-range-popover" class="card border-0 shadow-lg rounded-4 p-3 position-absolute"
                                 style="display:none; z-index:1060; width:680px; max-width:90vw; top:105%; right:0; background:#fff; border:1px solid #e2e8f0 !important;">
                                <div class="d-flex gap-3">
                                    {{-- Presets --}}
                                    <div class="d-flex flex-column gap-1 flex-shrink-0" style="width:130px;">
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="today">Hari Ini</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="yesterday">Kemarin</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="this_week">Minggu Ini</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="last_week">Minggu Lalu</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="this_month">Bulan Ini</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="last_month">Bulan Lalu</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="this_year">Tahun Ini</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-start fw-medium pb-btn-preset py-1 px-2" style="font-size:.78rem;" data-preset="last_year">Tahun Lalu</button>
                                    </div>

                                    {{-- Calendar --}}
                                    <div class="flex-grow-1 px-2 border-start border-end">
                                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                            <button type="button" class="btn btn-xs btn-light border rounded-circle p-1" id="pb-cal-prev" title="Bulan Sebelumnya">
                                                <i class="bi bi-chevron-left"></i>
                                            </button>
                                            <div class="fw-bold text-dark font-monospace" id="pb-cal-title" style="font-size:.9rem;"></div>
                                            <button type="button" class="btn btn-xs btn-light border rounded-circle p-1" id="pb-cal-next" title="Bulan Selanjutnya">
                                                <i class="bi bi-chevron-right"></i>
                                            </button>
                                        </div>
                                        <div class="d-grid mb-1 text-center fw-bold text-muted" style="grid-template-columns:repeat(7,1fr);font-size:.7rem;">
                                            <div>MIN</div><div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div><div>SAB</div>
                                        </div>
                                        <div class="d-grid text-center" id="pb-cal-days" style="grid-template-columns:repeat(7,1fr);gap:2px;"></div>
                                    </div>

                                    {{-- Summary & Actions --}}
                                    <div class="d-flex flex-column justify-content-between flex-shrink-0" style="width:140px;">
                                        <div>
                                            <div class="mb-2">
                                                <label class="form-label text-muted small mb-1" style="font-size:.72rem;">Mulai</label>
                                                <input type="text" id="pb-display-start" class="form-control form-control-sm text-center bg-light fw-bold" style="font-size:.75rem;" readonly placeholder="dd/mm/yyyy">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small mb-1" style="font-size:.72rem;">Selesai</label>
                                                <input type="text" id="pb-display-end" class="form-control form-control-sm text-center bg-light fw-bold" style="font-size:.75rem;" readonly placeholder="dd/mm/yyyy">
                                            </div>
                                        </div>
                                        <div class="d-grid gap-1">
                                            <button type="button" class="btn btn-primary btn-sm fw-bold shadow-sm py-1" id="pb-btn-apply-date">Apply</button>
                                            <button type="button" class="btn btn-light btn-sm text-muted py-1" id="pb-btn-reset-date" style="font-size:.75rem;">Reset</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TOMBOL FILTER & RESET --}}
                        <div class="col-lg-1 col-md-4 d-flex gap-1">
                            <button type="submit" class="btn btn-sm fw-semibold flex-fill text-white" style="background-color:#DE8958;" title="Terapkan Filter">
                                <i class="bi bi-funnel-fill"></i> Filter
                            </button>
                            @if(request('search') || (request('sort') && request('sort') !== 'terbaru') || request('status_pembayaran') || request('status_penerimaan') || request('dari') || request('sampai'))
                                <a href="{{ route('pembelian.index') }}" class="btn btn-sm btn-secondary" title="Reset Filter">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            @endif
                        </div>

                    </div>
                </form>
            </div>
        </div>


        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-custom-header">
                        <tr>
                            <th style="background-color: #715745 !important;">Kode</th>
                            <th style="background-color: #715745 !important;">Tanggal</th>
                            <th style="background-color: #715745 !important;">Supplier</th>
                            <th style="background-color: #715745 !important;">Gudang</th>
                            <th style="background-color: #715745 !important; min-width: 140px;">Keterangan</th>
                            <th class="text-end" style="background-color: #715745 !important;">Total</th>
                            <th class="text-end" style="background-color: #715745 !important;">Kekurangan</th>
                            <th class="text-center" style="background-color: #715745 !important;">Pembayaran</th>
                            <th class="text-center" style="background-color: #715745 !important;">Barang Diterima</th>
                            <th class="text-center" style="min-width:160px; background-color: #715745 !important;">Aksi</th>
                        </tr>
                    </thead>
                <tbody>
                    @forelse($pembelian as $item)
                        @php
                            // Hitung sisa/kekurangan pembayaran
                            $total      = (float) $item->total;
                            if ($item->metode_pembayaran === 'dp') {
                                if ($item->nominal_dp && $item->nominal_dp > 0) {
                                    $nominalDp = (float) $item->nominal_dp;
                                } else {
                                    $persenDp   = (int) ($item->persen_dp ?? 0);
                                    $nominalDp  = $persenDp > 0 ? round($total * $persenDp / 100) : 0;
                                }
                            } else {
                                $nominalDp = 0;
                            }
    
                            $kekurangan = match(true) {
                                // Cash, petty cash, transfer, COD atau sudah lunas → tidak ada kekurangan
                                in_array($item->metode_pembayaran, ['cod', 'cash', 'petty_cash', 'transfer_bca', 'transfer_bri']) => 0,
                                $item->is_lunas                    => 0,
                                // DP: sisa = total - nominal DP - nominal pelunasan
                                $item->metode_pembayaran === 'dp'  => max(0, $total - $nominalDp - (float)($item->nominal_pelunasan ?? 0)),
                                // Tempo / Termin: full amount - nominal pelunasan
                                in_array($item->metode_pembayaran, ['termin', 'tempo']) => max(0, $total - (float)($item->nominal_pelunasan ?? 0)),
                                // Belum dicatat
                                default => 0,
                            };
    
                            $adaKekurangan = $kekurangan > 0 && !$item->is_lunas;
                        @endphp
                        <tr class="{{ $item->is_deleted ? 'table-danger bg-danger-subtle' : '' }}" style="{{ $item->is_deleted ? 'background-color: #fdf2f2 !important; opacity: 0.9;' : '' }}">
                            <td class="font-monospace" style="font-size:12px;">
                                @if($item->is_deleted)
                                    <span class="text-danger text-decoration-line-through fw-bold">{{ $item->kode_pembelian }}</span>
                                    <div class="mt-1">
                                        <span class="badge bg-danger shadow-sm" style="font-size:10px;">
                                            <i class="bi bi-x-circle me-1"></i>Dihapus
                                        </span>
                                    </div>
                                @else
                                    {{ $item->kode_pembelian }}
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</td>
                            @php
                                $isKejingga = str_starts_with($item->kode_pembelian ?? '', 'PB-KJG-');
                                $suppliersInPo = $item->details->map(fn($d) => $d->supplier->nama ?? null)->filter()->unique()->values();
                                $ketBersih = $item->keterangan_bersih;
                                $divisiItem = $item->divisi;
                            @endphp
                            <td>
                                @if($suppliersInPo->count() > 1)
                                    <span class="badge bg-info text-white" style="font-size:10.5px;" title="{{ $suppliersInPo->implode(', ') }}">
                                        Multi Supplier ({{ $suppliersInPo->count() }})
                                    </span>
                                    <div class="text-muted small mt-1" style="font-size:11px; line-height:1.25;">
                                        {{ \Illuminate\Support\Str::limit($suppliersInPo->implode(', '), 32) }}
                                    </div>
                                @elseif($suppliersInPo->count() === 1)
                                    {{ $suppliersInPo->first() }}
                                @elseif($item->supplier)
                                    {{ $item->supplier->nama }}
                                @elseif($isKejingga)
                                    <span class="badge bg-secondary" style="font-size:10.5px;">Draft Permintaan</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $item->gudang->nama ?? '-' }}</td>
                            <td>
                                @if($divisiItem)
                                    <div class="{{ $ketBersih ? 'mb-1' : '' }}">
                                        <span class="badge bg-light text-dark border" style="font-size:10.5px;">
                                            <i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $divisiItem->nama }}
                                        </span>
                                    </div>
                                @endif
                                @if($ketBersih)
                                    <span class="text-dark small" title="{{ $ketBersih }}">{{ \Illuminate\Support\Str::limit($ketBersih, 35) }}</span>
                                @elseif(!$divisiItem)
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
    
                            {{-- TOTAL --}}
                            <td class="text-end fw-semibold">
                                @if($item->is_deleted)
                                    <span class="text-decoration-line-through text-muted">Rp {{ number_format($item->total, 0, ',', '.') }}</span>
                                @else
                                    Rp {{ number_format($item->total, 0, ',', '.') }}
                                @endif
                            </td>
    
                            {{-- KEKURANGAN --}}
                            <td class="text-end">
                                @if($item->is_deleted)
                                    <span class="badge bg-secondary" style="font-size:10px;">Dibatalkan</span>
                                @elseif(!$item->metode_pembayaran)
                                    <span class="text-muted" style="font-size:11px;">—</span>
                                @elseif(in_array($item->metode_pembayaran, ['cod', 'cash', 'petty_cash', 'transfer_bca', 'transfer_bri']) || $item->is_lunas)
                                    <span class="badge bg-success" style="font-size:11px;">Lunas</span>
                                @elseif($adaKekurangan)
                                    <span class="fw-semibold text-danger">
                                        Rp {{ number_format($kekurangan, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted" style="font-size:11px;">—</span>
                                @endif
                            </td>
    
                            {{-- PEMBAYARAN (Hanya Super Admin yang berhak bayar / lunasi) --}}
                            <td class="text-center">
                                @php
                                    $user = auth()->user();
                                    $isSuperAdmin = $user && $user->isSuperAdmin();
                                @endphp

                                @if($item->is_deleted)
                                    <span class="badge bg-secondary" style="font-size:11px;">Dibatalkan</span>
                                @elseif($item->metode_pembayaran)
                                    @php
                                        $metodeAktual = $item->metode_pembayaran_aktual;
                                        $labelMetode = match($metodeAktual) {
                                            'cash', 'cod'          => ['text' => 'Cash', 'class' => 'bg-success text-white'],
                                            'petty_cash'           => ['text' => 'Petty Cash', 'class' => 'bg-success text-white'],
                                            'transfer_bca'         => ['text' => 'Transfer BCA', 'class' => 'bg-primary text-white'],
                                            'transfer_bri'         => ['text' => 'Transfer BRI', 'class' => 'bg-info text-dark'],
                                            'tempo', 'termin'      => ['text' => 'Tempo' . ($item->tanggal_jatuh_tempo ? ' (' . \Carbon\Carbon::parse($item->tanggal_jatuh_tempo)->format('d M') . ')' : ''), 'class' => 'bg-warning text-dark'],
                                            'dp'                   => ['text' => ($item->nominal_dp && $item->nominal_dp > 0 ? 'DP Rp ' . number_format($item->nominal_dp, 0, ',', '.') : 'DP ' . $item->persen_dp . '%'), 'class' => 'bg-info text-white'],
                                            default                => ['text' => '-', 'class' => 'bg-secondary text-white'],
                                        };
                                    @endphp
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        <span class="badge {{ $labelMetode['class'] }}"
                                              style="cursor:pointer;"
                                              onclick="lihatDetailPembayaran({{ $item->id }})">
                                            {{ $labelMetode['text'] }} ℹ️
                                        </span>
    
                                        {{-- Tombol Lunasi (Hanya Super Admin) --}}
                                        @if($adaKekurangan)
                                            @if($isSuperAdmin)
                                                <button type="button"
                                                        class="btn btn-sm mt-1"
                                                        style="background:#dd7045; color:#fff; font-size:11px; padding:2px 10px; border-radius:6px;"
                                                        onclick="bukaModalLunasi(
                                                            {{ $item->id }},
                                                            '{{ $item->kode_pembelian }}',
                                                            {{ $kekurangan }},
                                                            '{{ addslashes($item->supplier->nama ?? '') }}',
                                                            '{{ $item->metode_pembayaran }}'
                                                        )">
                                                    <i class="bi bi-cash me-1"></i>Lunasi
                                                </button>
                                            @else
                                                <button type="button"
                                                        class="btn btn-sm mt-1"
                                                        disabled
                                                        title="Hanya Super Admin yang berhak melunasi pembayaran."
                                                        style="background:#d0d0d0; color:#888; font-size:11px; padding:2px 10px; cursor:not-allowed;">
                                                    <i class="bi bi-lock-fill me-1"></i>Lunasi
                                                </button>
                                            @endif
                                        @elseif($item->is_lunas && !in_array($item->metode_pembayaran, ['cod', 'cash', 'petty_cash', 'transfer_bca', 'transfer_bri']))
                                            <span class="badge bg-success" style="font-size:10px;">✓ Lunas</span>
                                        @endif
                                    </div>
                                @else
                                    {{-- Tombol Catat Pembayaran (Hanya Super Admin) --}}
                                    @if($isSuperAdmin)
                                        <button type="button"
                                                class="btn btn-sm"
                                                style="background:#DE8958; color:#fff; font-size:11px; padding:3px 12px; border-radius:6px;"
                                                onclick="bukaPembayaran({{ $item->id }}, '{{ $item->kode_pembelian }}', {{ $item->total }})">
                                            + Bayar
                                        </button>
                                    @else
                                        <span class="badge bg-secondary-subtle text-muted border" style="font-size:10px;" title="Pembayaran hanya dapat dilakukan oleh Super Admin">
                                            <i class="bi bi-shield-lock me-1"></i>Super Admin
                                        </span>
                                    @endif
                                @endif
                            </td>
    
                            {{-- BARANG DITERIMA (Di-klik oleh User Gudang atau Super Admin) --}}
                            <td class="text-center">
                                @if($item->is_deleted)
                                    <span class="badge bg-secondary" style="font-size:11px;">Dibatalkan</span>
                                @elseif($item->is_diterima)
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="badge bg-success shadow-sm" style="font-size:11px;">✓ Diterima</span>
                                        <small class="text-muted mt-1" style="font-size:10px;">
                                            {{ \Carbon\Carbon::parse($item->diterima_at ?: $item->tanggal)->format('d M Y') }}
                                        </small>
                                    </div>
                                @else
                                    @php
                                        $isGudangUser = $user && ($user->isGudang() || ($user->role->nama ?? '') === 'Kepala Gudang');
                                        $canReceive = $isSuperAdmin || $isGudangUser;
                                        $hasPartial = false;
                                        if ($item->details) {
                                            foreach ($item->details as $det) {
                                                if (floatval($det->qty_diterima ?? 0) > 0) {
                                                    $hasPartial = true;
                                                    break;
                                                }
                                            }
                                        }
                                    @endphp
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        @if($hasPartial)
                                            <span class="badge bg-warning text-dark" style="font-size:10px;">Sebagian Diterima</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border" style="font-size:10px;">Belum Diterima</span>
                                        @endif

                                        @if($canReceive)
                                            <button type="button"
                                                    class="btn btn-sm mt-1"
                                                    style="background:#28a745; color:#fff; font-size:11px; padding:3px 10px; border-radius:6px;"
                                                    onclick="bukaModalTerimaBarang({{ $item->id }})">
                                                <i class="bi bi-box-arrow-in-down me-1"></i>{{ $hasPartial ? 'Terima Sisa' : 'Terima Barang' }}
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm mt-1"
                                                    disabled
                                                    title="Hanya User Gudang atau Super Admin yang dapat menerima barang"
                                                    style="background:#e2e8f0; color:#94a3b8; font-size:11px; padding:2px 10px; cursor:not-allowed;">
                                                <i class="bi bi-box-arrow-in-down me-1"></i>User Gudang
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
    
                            {{-- AKSI --}}
                            <td class="text-center" style="width: 140px; white-space: nowrap;">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                    {{-- Detail (Selalu aktif sebagai dasar informasi histori) --}}
                                    <button type="button"
                                            class="btn btn-sm btn-info text-white rounded-2 px-2 py-1"
                                            onclick="bukaModalDetail({{ $item->id }})"
                                            title="Lihat Detail Pembelian">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    @if($item->is_deleted)
                                        {{-- JIKA SUDAH DIHAPUS: DISABLE SELURUH AKSI --}}
                                        <button type="button"
                                                class="btn btn-sm btn-secondary text-white rounded-2 px-2 py-1"
                                                disabled
                                                title="Aksi dinonaktifkan karena transaksi pembelian ini telah dihapus.">
                                            <i class="bi bi-slash-circle"></i>
                                        </button>
                                    @else
                                        {{-- Cetak PO --}}
                                        <a href="{{ route('pembelian.cetak-pdf', $item->id) }}"
                                           class="btn btn-sm btn-danger text-white rounded-2 px-2 py-1"
                                           target="_blank" title="Cetak PO (PDF)">
                                            <i class="bi bi-printer"></i>
                                        </a>

                                        @php
                                            $user = auth()->user();
                                            $isSuperAdmin = $user && $user->isSuperAdmin();
                                            $isGudangUser = $user && $user->isGudang();
                                            $bisaEditHapusBelumTerkunci = $isSuperAdmin || $isGudangUser;
                                        @endphp

                                        @if(!$item->isTerkunci())
                                            {{-- JIKA BELUM DITERIMA / DIBAYAR (User Gudang & Super Admin) --}}
                                            @if($bisaEditHapusBelumTerkunci)
                                                {{-- Edit --}}
                                                <button type="button"
                                                        class="btn btn-sm btn-warning text-white rounded-2 px-2 py-1"
                                                        onclick="bukaModalEdit({{ $item->id }})"
                                                        title="Edit Pembelian">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                {{-- Hapus --}}
                                                <form action="{{ route('pembelian.destroy', $item->id) }}"
                                                      method="POST" class="d-inline"
                                                      onsubmit="return confirm('yakin untuk menghapus pembelian {{ $item->kode_pembelian }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1"
                                                            title="Hapus Pembelian">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            {{-- JIKA SUDAH DIBAYAR ATAU DITERIMA (KHUSUS SUPER ADMIN) --}}
                                            @if($isSuperAdmin)
                                                {{-- Edit (Khusus Super Admin) --}}
                                                <button type="button"
                                                        class="btn btn-sm btn-warning text-white rounded-2 px-2 py-1"
                                                        onclick="bukaModalEdit({{ $item->id }})"
                                                        title="Edit Pembelian (Khusus Super Admin)">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                {{-- Hapus & Rollback (Khusus Super Admin) --}}
                                                <form action="{{ route('pembelian.destroy', $item->id) }}"
                                                      method="POST" class="d-inline"
                                                      onsubmit="return confirm('PERINGATAN SUPER ADMIN:\n\nTransaksi {{ $item->kode_pembelian }} sudah diterima/lunas. Menghapus transaksi ini akan ME-ROLLBACK / MENGURANGI stok gudang, menghapus batch FIFO terkait, dan membatalkan status pembelian.\n\nApakah Anda yakin untuk menghapus pembelian?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1"
                                                            title="Hapus & Rollback Stok (Super Admin)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">Belum ada data pembelian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $pembelian->links() }}</div>

    </div>

    {{-- ══════════════════ MODAL: DETAIL PEMBAYARAN ══════════════════ --}}
    <div class="modal fade" id="modalDetailPembayaran" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="40%">Kode Pembelian</td><td><strong id="dp_kode"></strong></td></tr>
                        <tr><td class="text-muted">Total</td><td id="dp_total"></td></tr>
                        <tr><td class="text-muted">Metode</td><td id="dp_metode_badge"></td></tr>
                        <tr id="row_jatuh_tempo" class="d-none"><td class="text-muted">Jatuh Tempo</td><td id="dp_jatuh_tempo"></td></tr>
                        <tr id="row_nominal_dp" class="d-none"><td class="text-muted">Nominal DP</td><td id="dp_nominal"></td></tr>
                        <tr id="row_sisa_dp" class="d-none"><td class="text-muted">Sisa Pelunasan</td><td id="dp_sisa" class="fw-semibold text-danger"></td></tr>
                        <tr id="row_pelunasan_tgl" class="d-none"><td class="text-muted">Est. Pelunasan</td><td id="dp_pelunasan"></td></tr>
                        <tr id="row_catatan" class="d-none"><td class="text-muted">Catatan</td><td id="dp_catatan" class="fst-italic"></td></tr>
                        <tr><td class="text-muted">Dicatat Pada</td><td id="dp_dicatat_pada" class="text-muted small"></td></tr>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════ MODAL: CATAT PEMBAYARAN ══════════════════ --}}
    <div class="modal fade" id="modalPembayaran" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formPembayaran" method="POST" action="" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="p-2 px-3 mb-3 rounded-3" style="background:#f8f9fa; border:1px solid #e9ecef;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark font-monospace" id="infoPembelianKode">—</span>
                                <span class="fw-bold fs-6 text-primary" id="infoPembelianTotal">—</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase mb-2">Pilih Metode Pembayaran <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_cash" value="cash" onchange="toggleFieldPembayaran('cash')" required>
                                    <label class="btn btn-outline-success w-100 text-start py-2 px-3 rounded-3" for="opt_cash" style="font-size:12.5px;">
                                        <div class="fw-bold"><i class="bi bi-cash-stack me-1"></i> Cash / Tunai</div>
                                        <small class="text-muted" style="font-size:10px;">Langsung lunas</small>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_petty_cash" value="petty_cash" onchange="toggleFieldPembayaran('petty_cash')">
                                    <label class="btn btn-outline-success w-100 text-start py-2 px-3 rounded-3" for="opt_petty_cash" style="font-size:12.5px;">
                                        <div class="fw-bold"><i class="bi bi-wallet2 me-1"></i> Cash (Petty Cash)</div>
                                        <small class="text-muted" style="font-size:10px;">Kas kecil kafe</small>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_bca" value="transfer_bca" onchange="toggleFieldPembayaran('transfer_bca')">
                                    <label class="btn btn-outline-primary w-100 text-start py-2 px-3 rounded-3" for="opt_bca" style="font-size:12.5px;">
                                        <div class="fw-bold"><i class="bi bi-bank me-1"></i> Transfer BCA</div>
                                        <small class="text-muted" style="font-size:10px;">Bank BCA</small>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_bri" value="transfer_bri" onchange="toggleFieldPembayaran('transfer_bri')">
                                    <label class="btn btn-outline-info w-100 text-start py-2 px-3 rounded-3" for="opt_bri" style="font-size:12.5px;">
                                        <div class="fw-bold text-dark"><i class="bi bi-bank2 me-1 text-info"></i> Transfer BRI</div>
                                        <small class="text-muted" style="font-size:10px;">Bank BRI</small>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_tempo" value="tempo" onchange="toggleFieldPembayaran('tempo')">
                                    <label class="btn btn-outline-warning w-100 text-start py-2 px-3 rounded-3" for="opt_tempo" style="font-size:12.5px;">
                                        <div class="fw-bold text-dark"><i class="bi bi-calendar-event me-1 text-warning"></i> Tempo</div>
                                        <small class="text-muted" style="font-size:10px;">Jatuh tempo & buku utang</small>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_pembayaran" id="opt_dp" value="dp" onchange="toggleFieldPembayaran('dp')">
                                    <label class="btn btn-outline-secondary w-100 text-start py-2 px-3 rounded-3" for="opt_dp" style="font-size:12.5px;">
                                        <div class="fw-bold"><i class="bi bi-pie-chart me-1"></i> DP / Uang Muka</div>
                                        <small class="text-muted" style="font-size:10px;">Bayar sebagian di awal</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Info Langsung Lunas --}}
                        <div id="info_langsung_lunas" class="alert alert-success py-2 px-3 d-none mb-3" style="font-size:12px;">
                            <i class="bi bi-check-circle-fill me-1"></i> Transaksi akan dicatat sebagai <strong>Lunas</strong> dan mengurangi saldo kas/bank terkait.
                        </div>

                        {{-- Field Khusus Tempo --}}
                        <div id="field_termin" class="d-none">
                            <div class="card bg-warning-subtle border-warning-subtle p-3 mb-3 rounded-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold text-dark mb-0" style="font-size:13px;">
                                        <i class="bi bi-calendar-check me-1"></i> Tanggal Jatuh Tempo <span class="text-danger">*</span>
                                    </label>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="checkbox" name="tanpa_jatuh_tempo" id="checkTanpaJatuhTempo" onchange="toggleTanpaJatuhTempo(this.checked)">
                                        <label class="form-check-label text-muted small" for="checkTanpaJatuhTempo" style="font-size:11px;">Fleksibel</label>
                                    </div>
                                </div>
                                <input type="date" name="tanggal_jatuh_tempo" id="inputJatuhTempoTermin" class="form-control form-control-sm mb-2">
                                <div class="d-flex gap-1" id="quickDaysJatuhTempo">
                                    <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" style="font-size:10.5px;" onclick="setJatuhTempoDays(7)">+7 Hari</button>
                                    <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" style="font-size:10.5px;" onclick="setJatuhTempoDays(14)">+14 Hari</button>
                                    <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" style="font-size:10.5px;" onclick="setJatuhTempoDays(30)">+30 Hari</button>
                                </div>
                                <small class="text-muted mt-2" id="hintTanpaJatuhTempo" style="display:none; font-size:11px;">
                                    Tempo fleksibel. Transaksi akan tetap masuk ke <strong>Buku Pembantu Utang</strong>.
                                </small>
                            </div>
                        </div>

                        {{-- Field Khusus DP --}}
                        <div id="field_dp" class="d-none">
                            <div class="card bg-info-subtle border-info-subtle p-3 mb-3 rounded-3">
                                <div class="row g-2">
                                    <div class="col-6 mb-2">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size:12px;">Persentase DP</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="persen_dp" id="inputPersenDP" class="form-control" min="1" max="99" placeholder="cth: 30" oninput="updateDariPersen()">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size:12px;">Nominal DP</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="nominal_dp" id="inputNominalDP" class="form-control" min="1" placeholder="cth: 150000" oninput="updateDariNominal()">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <small id="keteranganDP" class="fw-semibold text-dark" style="font-size:11.5px;"></small>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label fw-bold text-dark mb-1" style="font-size:12px;">Estimasi Pelunasan</label>
                                    <input type="date" name="tanggal_pelunasan" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Catatan Pembayaran <span class="text-muted">(opsional)</span></label>
                            <textarea name="catatan_pembayaran" class="form-control form-control-sm" rows="2" placeholder="Nomor referensi / keterangan pembayaran..."></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small mb-1">Upload Bukti Pembayaran <span class="text-muted">(opsional, bisa >1 gambar)</span></label>
                            <input type="file" name="bukti_file[]" class="form-control form-control-sm" accept="image/*" multiple>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════ MODAL: LUNASI (Hanya Super Admin) ══════════════════ --}}
    <div class="modal fade" id="modalLunasi" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header py-3" style="background:#fff8f5; border-bottom:1px solid #f0ddd4;">
                    <h5 class="modal-title fw-bold" style="color:#dd7045; font-size:16px;">
                        <i class="bi bi-cash-coin me-2"></i>Catat Pelunasan Pembelian
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formLunasi" method="POST" action="" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">

                        {{-- Info ringkas --}}
                        <div class="p-3 mb-3 rounded-3" style="background:#f8f4f0; border:1px solid #eadfd4;">
                            <div class="row g-2" style="font-size:13px;">
                                <div class="col-6">
                                    <div class="text-muted" style="font-size:11px;">KODE PEMBELIAN</div>
                                    <div class="fw-semibold font-monospace" id="lunasi_kode">—</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted" style="font-size:11px;">SUPPLIER</div>
                                    <div class="fw-semibold" id="lunasi_supplier">—</div>
                                </div>
                                <div class="col-12 mt-2 pt-2 border-top">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted small">SISA KEKURANGAN:</span>
                                        <span class="fw-bold text-danger fs-6" id="lunasi_sisa">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Metode Pelunasan (Disesuaikan otomatis sesuai jenis Tempo vs DP) --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase mb-2">Metode Pelunasan <span class="text-danger">*</span></label>
                            <div id="containerOpsiPelunasan" class="d-flex flex-wrap gap-2">
                                <!-- Diisi secara dinamis oleh JS -->
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small mb-1">Tanggal Pelunasan <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_pelunasan" id="inputTanggalPelunasan" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small mb-1">Nominal Pelunasan <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" name="nominal_pelunasan" id="inputNominalLunasi" class="form-control" min="1" placeholder="0" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small mb-1">Catatan Pelunasan <span class="text-muted">(opsional)</span></label>
                            <textarea name="catatan_pelunasan" class="form-control form-control-sm" rows="2" placeholder="Nomor ref transfer / catatan pelunasan..."></textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold small mb-1">Upload Bukti Pelunasan <span class="text-muted">(opsional)</span></label>
                            <input type="file" name="bukti_file[]" class="form-control form-control-sm" accept="image/*" multiple>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success px-3 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Simpan & Tandai Lunas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    {{-- ══════════════════ MODAL TERIMA BARANG (QTY INPUT & VERIFIKASI GUDANG) ══════════════════ --}}
    <div class="modal fade" id="modalTerimaBarang" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="formTerimaBarang" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fs-6 fw-bold">
                            <i class="bi bi-box-seam me-2 text-success"></i> Verifikasi Penerimaan Barang Gudang — <span id="terima_kode" class="text-primary"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="font-size:13px;">
                        <div class="alert alert-success bg-success-subtle border-success-subtle py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="font-size:12px;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-shield-check text-success fs-5"></i>
                                <div>
                                    <strong>Verifikasi Manual oleh User Gudang:</strong><br>
                                    Periksa dan hitung fisik barang yang tiba di gudang. Masukkan jumlah riil yang diterima pada kolom <strong>Qty Diterima Baru</strong>.
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1 mt-md-0">
                                <button type="button" class="btn btn-xs btn-outline-success bg-white fw-semibold" onclick="setSemuaTerimaSisa()" title="Isi semua dengan sisa yang belum diterima">
                                    <i class="bi bi-check-all me-1"></i> Penuhi Semua Sisa
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary bg-white fw-semibold" onclick="setSemuaTerimaNol()" title="Reset semua input ke 0 untuk verifikasi manual">
                                    <i class="bi bi-x-circle me-1"></i> Kosongkan
                                </button>
                            </div>
                        </div>
                        <table class="table table-bordered align-middle mb-0" style="font-size:13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Barang</th>
                                    <th class="text-center" style="width:110px;">Qty Dipesan</th>
                                    <th class="text-center" style="width:110px;">Diterima Seb.</th>
                                    <th class="text-center" style="width:110px;">Sisa</th>
                                    <th class="text-center" style="width:160px;">Qty Diterima Baru</th>
                                    <th class="text-end" style="width:120px;">Harga/Unit</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyTerimaBarang">
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success px-3 fw-bold">
                            <i class="bi bi-check-lg me-1"></i> Konfirmasi Penerimaan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════ MODAL: DETAIL PEMBELIAN (MINIMALIST POP UP) ══════════════════ --}}
    <div class="modal fade" id="modalDetailPembelian" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-light py-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-receipt fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="detail_modal_title">Detail Pembelian</h5>
                            <small class="text-muted" id="detail_modal_subtitle">Rincian pesanan dan status transaksi</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" id="modalDetailPembelianBody">
                    {{-- Diisi secara dinamis via JS --}}
                </div>
                <div class="modal-footer bg-light py-2 border-top d-flex justify-content-between">
                    <div id="modalDetailLeftActions">
                        <a href="#" id="detail_btn_cetak_po" target="_blank" class="btn btn-sm btn-danger text-white">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak PO (PDF)
                        </a>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════ MODAL: TAMBAH PEMBELIAN (MINIMALIST & MODERN POP UP) ══════════════════ --}}
    <div class="modal fade" id="modalTambahPembelian" tabindex="-1" aria-labelledby="modalTambahPembelianLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="formTambahPembelian" method="POST" action="{{ route('pembelian.store') }}" class="modal-content rounded-4 border-0 shadow">
                @csrf
                <div class="modal-header py-3 border-bottom d-flex align-items-center justify-content-between" style="background: #ffffff;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 42px; height: 42px; background: linear-gradient(135deg, #DE8958 0%, #c47141 100%); font-size: 18px;">
                            <i class="bi bi-cart-plus-fill"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Tambah Pembelian Bahan Baku</h5>
                            <small class="text-muted">Form pencatatan pengadaan &amp; pesanan barang ke Gudang Utama</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-sm text-white fw-bold px-3 shadow-sm d-none d-sm-inline-flex align-items-center" style="background-color: #DE8958; border-radius: 8px;">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Pembelian
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-4">
                    {{-- 1. INFORMASI TRANSAKSI --}}
                    <div class="card border-0 rounded-3 p-3 mb-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0 !important;">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-secondary small mb-1">
                                    <i class="bi bi-truck me-1 text-primary"></i> Supplier <span class="text-danger">*</span>
                                </label>
                                <select name="supplier_id" id="tambah_supplier_id" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" data-nama="{{ strtoupper($supplier->nama) }}">
                                            {{ $supplier->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-secondary small mb-1">
                                    <i class="bi bi-building me-1 text-primary"></i> Gudang Tujuan <span class="text-danger">*</span>
                                </label>
                                @php
                                    $gudangUtama = $gudangs->firstWhere('nama', 'Gudang Utama') ?? $gudangs->first();
                                @endphp
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-muted"><i class="bi bi-geo-alt-fill text-danger"></i></span>
                                    <input type="text" class="form-control form-control-sm bg-white fw-semibold text-dark" value="{{ $gudangUtama?->nama ?? 'Gudang Utama' }}" readonly>
                                </div>
                                <input type="hidden" name="gudang_id" value="{{ $gudangUtama?->id ?? \App\Models\MasterGudang::getGudangUtamaId() }}">
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-secondary small mb-1">
                                    <i class="bi bi-calendar3 me-1 text-primary"></i> Tanggal Transaksi <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="tanggal" id="tambah_tanggal" class="form-control form-control-sm bg-white" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary small mb-1">
                                    Keterangan / Catatan Pembelian <span class="text-muted fw-normal">(Opsional)</span>
                                </label>
                                <input type="text" name="keterangan" id="tambah_keterangan" class="form-control form-control-sm bg-white" placeholder="Contoh: Pengadaan bahan baku mingguan, kebutuhan mendesak, dll.">
                            </div>
                        </div>
                    </div>

                    {{-- 2. SARAN RESTOCK (CONDITIONAL / EXPANDABLE) --}}
                    <div id="modal-suggestion-wrapper" class="mb-3" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-bold rounded-pill shadow-xs" id="btn-modal-toggle-suggestions">
                                <i class="bi bi-lightbulb-fill text-warning me-1"></i>
                                <span id="modal-suggestion-btn-text">Tampilkan Saran Restock</span>
                                <span class="badge bg-warning text-dark ms-1 rounded-pill" id="modal-suggestion-badge">0</span>
                            </button>
                            <button type="button" class="btn btn-xs btn-warning text-dark fw-bold shadow-xs rounded-pill px-3 py-1" id="btn-modal-apply-all-suggestions" style="display: none;">
                                <i class="bi bi-plus-circle-fill me-1"></i> Gunakan Semua Saran Restock
                            </button>
                        </div>

                        <div id="modal-suggestion-box" class="card p-3 bg-light border-warning shadow-xs rounded-3" style="display: none; border-left: 4px solid #f59e0b !important;">
                            <p class="text-muted small mb-2" style="font-size: 0.78rem;">
                                Bahan baku di Gudang Utama yang stoknya sudah atau hampir mencapai batas minimum:
                            </p>
                            <div id="modal-suggestion-list" class="d-flex flex-wrap gap-2">
                                <!-- Dynamic suggestion pills -->
                            </div>
                        </div>
                    </div>

                    {{-- 3. DAFTAR BARANG PEMBELIAN --}}
                    <div class="d-flex justify-content-between align-items-center mb-2 pt-1 border-top">
                        <h6 class="fw-bold mb-0 text-dark small">
                            <i class="bi bi-boxes me-1 text-primary"></i> Daftar Barang Pembelian
                        </h6>
                    </div>

                    <div class="table-responsive border rounded-3 mb-3" style="max-height: 380px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 text-center" id="table-create-items" style="font-size: 13px;">
                            <thead class="table-light sticky-top" style="z-index: 2;">
                                <tr>
                                    <th class="text-start" style="min-width: 220px;">Nama Barang <span class="text-danger">*</span></th>
                                    <th style="width: 110px;">Qty Input <span class="text-danger">*</span></th>
                                    <th style="width: 140px;">Satuan</th>
                                    <th style="width: 140px;">Total Qty</th>
                                    <th style="width: 150px;">Total Harga (Rp) <span class="text-danger">*</span></th>
                                    <th style="width: 130px;">Harga / Qty</th>
                                    <th style="width: 150px;">Batch Preview</th>
                                    <th style="width: 45px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCreateItems">
                                {{-- Diisi via JS --}}
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold rounded-3" id="btn-add-item-create">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Baris Barang
                        </button>
                    </div>

                    {{-- 4. BIAYA TAMBAHAN & GRAND TOTAL --}}
                    <div class="row justify-content-between align-items-center g-3">
                        <div class="col-12 col-md-6">
                            <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 bg-light border text-muted small" style="font-size: 0.78rem;">
                                <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0"></i>
                                <span>Penerimaan barang, stok gudang, dan kartu mutasi FIFO akan <strong>otomatis langsung dicatat tepat pada tanggal transaksi pembelian</strong> tanpa perlu konfirmasi manual lagi.</span>
                            </div>
                        </div>

                        <div class="col-12 col-md-5">
                            <div class="card border-0 rounded-3 p-3 bg-light shadow-xs" style="border: 1px solid #e2e8f0 !important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-secondary small fw-medium">Subtotal Barang:</span>
                                    <span class="fw-bold text-dark small" id="tambah_subtotal_display">Rp 0</span>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Biaya Tambahan (Tax / Service / Ongkir)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white fw-semibold text-muted">Rp</span>
                                        <input type="text" name="tax_service" id="tambah_tax_service" class="form-control mask-number fw-bold text-end bg-white" placeholder="0">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-dark small">Grand Total Pembelian:</span>
                                    <span class="fw-bold text-success fs-5" id="tambah_grand_total">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-light border px-3 rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm text-white px-4 fw-bold shadow-sm rounded-3" style="background-color: #DE8958;">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Pembelian
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════════════ MODAL: EDIT PEMBELIAN (MINIMALIST POP UP) ══════════════════ --}}
    <div class="modal fade" id="modalEditPembelian" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="formEditPembelian" method="POST" action="" class="modal-content rounded-4 border-0 shadow">
                @csrf
                @method('PUT')
                <div class="modal-header bg-light py-3 border-bottom d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-pencil-square fs-5 text-dark"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Edit Pembelian — <span id="edit_modal_kode" class="text-primary"></span></h5>
                            <small class="text-muted">Perbarui informasi supplier, tanggal, atau rincian item barang</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-sm btn-success fw-bold px-3 shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold text-dark small">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="edit_supplier_id" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Supplier --</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold text-dark small">Gudang Tujuan <span class="text-danger">*</span></label>
                            <select name="gudang_id" id="edit_gudang_id" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Gudang --</option>
                                @foreach($gudangs as $gudang)
                                    <option value="{{ $gudang->id }}">{{ $gudang->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold text-dark small">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="edit_tanggal" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold text-dark small">Keterangan / Catatan Pembelian <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="keterangan" id="edit_keterangan" class="form-control form-control-sm" placeholder="Contoh: Pengadaan bahan baku mingguan, kebutuhan mendesak, dll.">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
                        <h6 class="fw-bold mb-0 text-dark small"><i class="bi bi-boxes me-1 text-primary"></i> Daftar Barang Pembelian</h6>
                    </div>

                    <div class="table-responsive border rounded-3 mb-3" style="max-height: 380px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 text-center" id="table-items-modal" style="font-size: 13px;">
                            <thead class="table-light sticky-top" style="z-index: 2;">
                                <tr>
                                    <th class="text-start" style="min-width: 220px;">Barang <span class="text-danger">*</span></th>
                                    <th style="width: 110px;">Qty Input <span class="text-danger">*</span></th>
                                    <th style="width: 140px;">Satuan</th>
                                    <th style="width: 140px;">Total Qty</th>
                                    <th style="width: 150px;">Harga Total Item (Rp) <span class="text-danger">*</span></th>
                                    <th style="width: 150px;">Nomor Batch</th>
                                    <th style="width: 45px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyEditItems">
                                {{-- Diisi via JS --}}
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-item-modal">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Baris Barang
                        </button>
                    </div>

                    <div class="row justify-content-end">
                        <div class="col-12 col-md-5">
                            <div class="card border-0 rounded-3 p-3 bg-light">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Biaya Tambahan (Tax / Service / Ongkir)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white fw-semibold text-muted">Rp</span>
                                        <input type="text" name="tax_service" id="edit_tax_service" class="form-control mask-number fw-bold text-end bg-white" placeholder="0">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-dark small">Grand Total Estimasi:</span>
                                    <span class="fw-bold text-success fs-6" id="edit_grand_total">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 border-top">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success px-4 fw-bold shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════════════ SCRIPT ══════════════════ --}}
    <script>
        const dataPembayaran = @json($dataPembayaran);
        const masterBarangs = @json($barangs);
        let totalAktif = 0;
        let editRowIndex = 0;
        let modalTomSelectInstances = [];

        // ── Modal Detail Pembelian ──
        function bukaModalDetail(id) {
            const data = dataPembayaran[id];
            if (!data) return;

            document.getElementById('detail_modal_title').textContent = data.kode;
            document.getElementById('detail_btn_cetak_po').href = '/pembelian/' + id + '/cetak-pdf';

            const container = document.getElementById('modalDetailPembelianBody');
            
            let paymentStatusBadge = data.is_lunas 
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check2-circle me-1"></i>Lunas</span>'
                : '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="bi bi-clock me-1"></i>Belum Lunas</span>';
            
            let receiveStatusBadge = data.is_diterima
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-box-seam me-1"></i>Diterima</span>'
                : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Menunggu Diterima</span>';

            let metodeDisplay = data.label || 'Belum Dicatat';
            let infoPayment = '';
            if (data.metode === 'dp') {
                infoPayment = `<div class="text-muted small mt-1">DP: Rp ${Number(data.nominal_dp || 0).toLocaleString('id-ID')} (${data.persen_dp}%) | Est. Pelunasan: ${data.tanggal_pelunasan || '-'}</div>`;
            } else if (data.metode === 'termin') {
                infoPayment = `<div class="text-muted small mt-1">Jatuh Tempo: ${data.tanggal_jatuh_tempo || 'Fleksibel'}</div>`;
            }

            let itemsTableRows = '';
            let subtotalItems = 0;
            if (data.details && data.details.length > 0) {
                data.details.forEach((det, idx) => {
                    const hasKonv = det.has_konversi;
                    const konv = Number(det.konversi_pembelian || 1);
                    const sUtama = det.satuan_utama || det.satuan;
                    const sPembelian = det.satuan_pembelian || det.satuan;
                    const totalUtama = det.qty * konv;
                    const hargaPerUnit = Number(det.harga_per_qty || 0);
                    const subtotal = det.qty * hargaPerUnit;
                    subtotalItems += subtotal;

                    itemsTableRows += `
                        <tr>
                            <td class="text-center text-muted">${idx + 1}</td>
                            <td class="text-start">
                                <div class="fw-semibold text-dark">${det.nama}</div>
                                <small class="text-muted font-monospace">${det.kode_barang || ''}</small>
                                ${hasKonv ? `<div class="text-muted" style="font-size:10.5px;">1 ${sPembelian} = ${konv.toLocaleString('id-ID')} ${sUtama}</div>` : ''}
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-dark">${Number(det.qty).toLocaleString('id-ID')} ${det.satuan}</span>
                                ${hasKonv ? `<div class="text-primary small" style="font-size:11px;">= ${Number(totalUtama).toLocaleString('id-ID')} ${sUtama}</div>` : ''}
                            </td>
                            <td class="text-end">
                                Rp ${Number(hargaPerUnit).toLocaleString('id-ID')}
                                ${hasKonv && konv > 0 ? `<div class="text-muted small" style="font-size:10.5px;">(~Rp ${Number(hargaPerUnit / konv).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2})} / ${sUtama})</div>` : ''}
                            </td>
                            <td class="text-end fw-semibold text-dark">
                                Rp ${Number(subtotal).toLocaleString('id-ID')}
                            </td>
                            <td class="text-center font-monospace small text-muted">
                                <span class="badge bg-light text-dark border">${det.batch_number || '-'}</span>
                            </td>
                        </tr>
                    `;
                });
            }

            let taxServiceVal = Number(data.tax_service || 0);
            let grandTotalVal = Number(data.total || (subtotalItems + taxServiceVal));

            container.innerHTML = `
                <!-- Ringkasan Info Header -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1">Supplier</span>
                            <span class="fs-6 fw-bold text-dark d-block">${data.supplier_nama}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1">Gudang Tujuan</span>
                            <span class="fs-6 fw-bold text-dark d-block">${data.gudang_nama}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1">Tanggal Transaksi</span>
                            <span class="fs-6 fw-bold text-dark d-block">${data.tanggal}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1">Status Transaksi</span>
                            <div class="d-flex flex-column gap-1 align-items-start">
                                ${paymentStatusBadge}
                                ${receiveStatusBadge}
                            </div>
                        </div>
                    </div>
                    ${data.keterangan ? `
                    <div class="col-12 mt-2">
                        <div class="p-2 px-3 bg-light rounded-3 border d-flex align-items-center gap-2">
                            <span class="text-muted small text-uppercase fw-bold flex-shrink-0"><i class="bi bi-info-circle me-1 text-primary"></i>Keterangan:</span>
                            <span class="small text-dark fw-medium">${data.keterangan}</span>
                        </div>
                    </div>` : ''}
                </div>

                <!-- Tabel Detail Barang -->
                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-box-seam me-1 text-primary"></i> Rincian Barang</h6>
                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;" class="text-center">No</th>
                                <th class="text-start">Barang</th>
                                <th class="text-center" style="width: 140px;">Qty Dipesan</th>
                                <th class="text-end" style="width: 140px;">Harga Satuan</th>
                                <th class="text-end" style="width: 140px;">Subtotal</th>
                                <th class="text-center" style="width: 150px;">Batch Number</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsTableRows}
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="4" class="text-end">Subtotal Barang</th>
                                <th class="text-end">Rp ${Number(subtotalItems).toLocaleString('id-ID')}</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end text-muted font-normal">Biaya Tambahan (Tax / Service / Ongkir)</th>
                                <th class="text-end">Rp ${Number(taxServiceVal).toLocaleString('id-ID')}</th>
                                <th></th>
                            </tr>
                            <tr class="table-primary fw-bold">
                                <th colspan="4" class="text-end">Grand Total</th>
                                <th class="text-end text-primary fs-6">Rp ${Number(grandTotalVal).toLocaleString('id-ID')}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Info Pembayaran -->
                <div class="card border rounded-3 p-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block">Metode Pembayaran</span>
                            <span class="fw-bold text-dark">${metodeDisplay}</span>
                            ${infoPayment}
                        </div>
                        <div class="text-end">
                            <span class="text-muted small fw-semibold text-uppercase d-block">Kekurangan / Sisa Bayar</span>
                            <span class="fw-bold ${data.is_lunas ? 'text-success' : 'text-danger'} fs-6">
                                ${data.is_lunas ? 'Lunas (Rp 0)' : 'Rp ' + Number(data.kekurangan || 0).toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>
                </div>
            `;

            new bootstrap.Modal(document.getElementById('modalDetailPembelian')).show();
        }

        // ── Helper TomSelect Modal Edit ──
        function initModalBarangSelect(selectEl) {
            if (!selectEl || selectEl.tomselect) return;
            const ts = new TomSelect(selectEl, {
                create: false,
                placeholder: '-- Pilih Barang --',
                allowEmptyOption: true,
                dropdownParent: 'body',
                maxOptions: 5000,
                searchField: ['text'],
                onChange: function(value) {
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            modalTomSelectInstances.push(ts);
        }

        function destroyModalTomSelects() {
            modalTomSelectInstances.forEach(ts => {
                if (ts) ts.destroy();
            });
            modalTomSelectInstances = [];
        }

        function updateModalQtyHint(row) {
            const select = row.querySelector('.barang-select');
            const qtyUserInput = row.querySelector('.qty-user-input');
            const qtyFinalInput = row.querySelector('.qty-input');
            const satuanSelect = row.querySelector('.satuan-select');
            const totalQtyDisplay = row.querySelector('.total-qty-display');
            if (!select || !qtyUserInput || !qtyFinalInput || !satuanSelect) return;

            const opt = select.querySelector(`option[value="${select.value}"]`);
            if (!opt || select.value === '') {
                satuanSelect.innerHTML = '<option value="pembelian">Satuan</option>';
                if (totalQtyDisplay) totalQtyDisplay.innerHTML = '<span class="text-muted small">-</span>';
                qtyFinalInput.value = 0;
                return;
            }

            const satuanPembelian = opt.dataset.satuanPembelian || '';
            const konversi = parseFloat(opt.dataset.konversiPembelian) || 1.00;
            const satuanUtama = opt.dataset.satuanUtama || 'Pcs';
            const currentSelectedSatuan = satuanSelect.dataset.initialSatuan || satuanSelect.value || 'pembelian';
            delete satuanSelect.dataset.initialSatuan;

            // Generate options untuk dropdown satuan jika options belum ada atau barang berubah
            if (satuanSelect.dataset.lastBarangId !== select.value) {
                let optsHtml = '';
                if (satuanPembelian && konversi > 1 && satuanPembelian !== satuanUtama) {
                    optsHtml += `<option value="pembelian" ${currentSelectedSatuan === 'pembelian' ? 'selected' : ''}>${satuanPembelian}</option>`;
                    optsHtml += `<option value="utama" ${currentSelectedSatuan === 'utama' ? 'selected' : ''}>${satuanUtama}</option>`;
                } else {
                    optsHtml += `<option value="pembelian" selected>${satuanPembelian || satuanUtama}</option>`;
                }
                satuanSelect.innerHTML = optsHtml;
                satuanSelect.dataset.lastBarangId = select.value;
            }

            let userQtyVal = getCleanNumber(qtyUserInput.value);

            // Jika user baru saja mengubah dropdown satuan dari pembelian -> utama atau sebaliknya,
            // lakukan konversi otomatis pada nilai yang tampil di input agar konsisten
            if (satuanSelect.dataset.currentSatuan && satuanSelect.dataset.currentSatuan !== satuanSelect.value && konversi > 1) {
                if (satuanSelect.value === 'utama' && satuanSelect.dataset.currentSatuan === 'pembelian' && userQtyVal > 0) {
                    userQtyVal = Math.round(userQtyVal * konversi);
                    qtyUserInput.value = formatNumberIndonesian(String(userQtyVal));
                } else if (satuanSelect.value === 'pembelian' && satuanSelect.dataset.currentSatuan === 'utama' && userQtyVal > 0) {
                    userQtyVal = Number((userQtyVal / konversi).toFixed(2));
                    qtyUserInput.value = formatNumberIndonesian(String(userQtyVal).replace('.', ','));
                }
            }
            satuanSelect.dataset.currentSatuan = satuanSelect.value;

            const isSatuanUtama = satuanSelect.value === 'utama';
            
            let finalQtyForPurchase = userQtyVal;
            let totalUtamaVal = userQtyVal;

            if (satuanPembelian && konversi > 1 && satuanPembelian !== satuanUtama) {
                if (isSatuanUtama) {
                    finalQtyForPurchase = konversi > 0 ? (userQtyVal / konversi) : userQtyVal;
                    totalUtamaVal = userQtyVal;
                    if (totalQtyDisplay) {
                        totalQtyDisplay.innerHTML = `
                            <div class="small fw-bold text-dark">${formatNumberIndonesian(Number(totalUtamaVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</div>
                            <small class="text-muted" style="font-size:10px;">(1 ${satuanPembelian} = ${Number(konversi).toLocaleString('id-ID')} ${satuanUtama})</small>
                        `;
                    }
                } else {
                    finalQtyForPurchase = userQtyVal;
                    totalUtamaVal = userQtyVal * konversi;
                    if (totalQtyDisplay) {
                        totalQtyDisplay.innerHTML = `
                            <div class="small fw-bold text-primary">${formatNumberIndonesian(Number(totalUtamaVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</div>
                            <small class="text-muted" style="font-size:10px;">(1 ${satuanPembelian} = ${Number(konversi).toLocaleString('id-ID')} ${satuanUtama})</small>
                        `;
                    }
                }
            } else {
                finalQtyForPurchase = userQtyVal;
                totalUtamaVal = userQtyVal;
                if (totalQtyDisplay) {
                    totalQtyDisplay.innerHTML = userQtyVal > 0 
                        ? `<span class="small fw-semibold text-dark">${formatNumberIndonesian(Number(userQtyVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</span>`
                        : '<span class="text-muted small">-</span>';
                }
            }

            qtyFinalInput.value = finalQtyForPurchase > 0 ? Number(finalQtyForPurchase.toFixed(4)) : 0;
        }

        function calcModalGrandTotal() {
            let total = 0;
            document.querySelectorAll('#tbodyEditItems .harga-input').forEach(input => {
                total += getCleanNumber(input.value);
            });
            const taxService = getCleanNumber(document.getElementById('edit_tax_service').value);
            total += taxService;
            document.getElementById('edit_grand_total').textContent = 'Rp ' + Number(total).toLocaleString('id-ID');
        }

        function generateBarangOptionsHtml(selectedId = '') {
            let html = '<option value="">-- Pilih Barang --</option>';
            masterBarangs.forEach(b => {
                const selected = String(b.id) === String(selectedId) ? 'selected' : '';
                html += `
                    <option value="${b.id}"
                        data-kode="${b.kode_barang}"
                        data-satuan-pembelian="${b.satuan_pembelian || ''}"
                        data-konversi-pembelian="${b.konversi_pembelian || 1}"
                        data-satuan-utama="${b.satuan || 'Pcs'}"
                        ${selected}>
                        ${b.kode_barang} - ${b.nama}
                    </option>
                `;
            });
            return html;
        }

        function addModalItemRow(barangId = '', qty = '', harga = '', batch = '', satuanTipe = 'pembelian') {
            const tbody = document.getElementById('tbodyEditItems');
            const tr = document.createElement('tr');
            tr.className = 'item-row';

            tr.innerHTML = `
                <td class="text-start">
                    <select name="items[${editRowIndex}][barang_id]" class="form-select form-select-sm barang-select" required>
                        ${generateBarangOptionsHtml(barangId)}
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm text-center qty-user-input mask-number fw-bold" value="${qty}" required placeholder="0">
                    <input type="hidden" name="items[${editRowIndex}][qty]" class="qty-input" value="${qty}">
                </td>
                <td>
                    <select class="form-select form-select-sm satuan-select fw-semibold text-center" style="border-radius:6px; font-size:12px;">
                        <option value="pembelian">Satuan</option>
                    </select>
                </td>
                <td class="total-qty-display text-center">
                    <span class="text-muted small">-</span>
                </td>
                <td>
                    <input type="text" name="items[${editRowIndex}][harga]" class="form-control form-control-sm text-end harga-input mask-number fw-bold" value="${harga}" required placeholder="0">
                </td>
                <td>
                    <input type="text" name="items[${editRowIndex}][batch_number]" class="form-control form-control-sm font-monospace text-center" style="font-size:11px;" value="${batch}" placeholder="Otomatis">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-danger p-1 border-0 btn-remove-item" title="Hapus">
                        <i class="bi bi-x-circle fs-5"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            const selectEl = tr.querySelector('.barang-select');
            const satuanSelectEl = tr.querySelector('.satuan-select');
            satuanSelectEl.dataset.initialSatuan = satuanTipe;
            satuanSelectEl.value = satuanTipe;

            initModalBarangSelect(selectEl);
            updateModalQtyHint(tr);

            satuanSelectEl.addEventListener('change', function() {
                updateModalQtyHint(tr);
            });

            editRowIndex++;
            calcModalGrandTotal();
        }

        // ── Modal Edit Pembelian ──
        function bukaModalEdit(id) {
            const data = dataPembayaran[id];
            if (!data) return;

            destroyModalTomSelects();

            document.getElementById('edit_modal_kode').textContent = data.kode;
            document.getElementById('formEditPembelian').action = '/pembelian/' + id;

            document.getElementById('edit_supplier_id').value = data.supplier_id || '';
            document.getElementById('edit_gudang_id').value = data.gudang_id || '';
            document.getElementById('edit_tanggal').value = data.tanggal_raw || '';
            document.getElementById('edit_keterangan').value = data.keterangan || '';
            document.getElementById('edit_tax_service').value = Number(data.tax_service || 0).toLocaleString('id-ID');

            const tbody = document.getElementById('tbodyEditItems');
            tbody.innerHTML = '';
            editRowIndex = 0;

            if (data.details && data.details.length > 0) {
                data.details.forEach(det => {
                    const formattedQty = Number(det.qty).toLocaleString('id-ID');
                    const formattedHarga = Number(det.harga || (det.qty * det.harga_per_qty)).toLocaleString('id-ID');
                    let satuanTipe = 'pembelian';
                    if (det.has_konversi) {
                        // Jika det.satuan sama dengan satuan_utama, gunakan 'utama'
                        if (det.satuan && det.satuan_utama && det.satuan.toLowerCase() === det.satuan_utama.toLowerCase()) {
                            satuanTipe = 'utama';
                        }
                    }
                    addModalItemRow(det.barang_id, formattedQty, formattedHarga, det.batch_number || '', satuanTipe);
                });
            } else {
                addModalItemRow();
            }

            new bootstrap.Modal(document.getElementById('modalEditPembelian')).show();
        }

        function reindexEditRows() {
            document.querySelectorAll('#tbodyEditItems tr.item-row').forEach((row, i) => {
                const bSelect = row.querySelector('.barang-select');
                const qInput = row.querySelector('.qty-input');
                const hInput = row.querySelector('.harga-input');
                const btInput = row.querySelector('[name*="[batch_number]"]');
                if (bSelect) bSelect.name = `items[${i}][barang_id]`;
                if (qInput) qInput.name = `items[${i}][qty]`;
                if (hInput) hInput.name = `items[${i}][harga]`;
                if (btInput) btInput.name = `items[${i}][batch_number]`;
            });
            editRowIndex = document.querySelectorAll('#tbodyEditItems tr.item-row').length;
        }

        document.getElementById('btn-add-item-modal').addEventListener('click', function () {
            addModalItemRow();
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.btn-remove-item')) {
                const rows = document.querySelectorAll('#tbodyEditItems .item-row');
                if (rows.length > 1) {
                    e.target.closest('.item-row').remove();
                    reindexEditRows();
                    calcModalGrandTotal();
                } else {
                    alert('Minimal harus ada 1 barang pada pesanan.');
                }
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('barang-select')) {
                const row = e.target.closest('.item-row');
                if (row) updateModalQtyHint(row);
            }
        });

        document.getElementById('edit_tax_service').addEventListener('input', calcModalGrandTotal);

        // ── Number Masking (Indonesian Format) ──
        function getCleanNumber(val) {
            if (!val) return 0;
            let clean = String(val).replace(/\./g, '').replace(/,/g, '.');
            return parseFloat(clean) || 0;
        }

        function formatNumberIndonesian(value) {
            let parts = value.replace(/[^0-9,]/g, '').split(',');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            if (parts.length > 2) {
                parts = [parts[0], parts.slice(1).join('')];
            }
            return parts.join(',');
        }

        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('mask-number')) {
                let cursorPosition = e.target.selectionStart;
                let originalLength = e.target.value.length;
                
                let formatted = formatNumberIndonesian(e.target.value);
                e.target.value = formatted;
                
                let newLength = formatted.length;
                e.target.selectionStart = cursorPosition + (newLength - originalLength);
                e.target.selectionEnd = cursorPosition + (newLength - originalLength);

                if (e.target.classList.contains('harga-input')) {
                    if (e.target.closest('#modalTambahPembelian')) {
                        calcCreateGrandTotal();
                        const row = e.target.closest('.item-row');
                        if (row) calculateCreateHargaPerQty(row);
                    } else {
                        calcModalGrandTotal();
                    }
                }
            }

            if (e.target.classList.contains('qty-user-input') || e.target.classList.contains('qty-input')) {
                const row = e.target.closest('.item-row');
                if (row) {
                    if (row.closest('#modalTambahPembelian')) {
                        updateCreateQtyHint(row);
                    } else if (row.closest('#modalEditPembelian')) {
                        updateModalQtyHint(row);
                    }
                }
            }
        });

        document.getElementById('formEditPembelian').addEventListener('submit', function (e) {
            try {
                reindexEditRows();
                document.querySelectorAll('#tbodyEditItems tr.item-row').forEach(row => {
                    try { updateModalQtyHint(row); } catch(err) {}
                });
            } catch(e) {}
            document.querySelectorAll('#formEditPembelian .mask-number, #tbodyEditItems .harga-input, #formEditPembelian input[name*="[harga]"]').forEach(input => {
                input.value = getCleanNumber(input.value);
            });
        });

        document.getElementById('formTambahPembelian').addEventListener('submit', function (e) {
            reindexCreateRows();
            document.querySelectorAll('#tbodyCreateItems tr.item-row').forEach(row => {
                updateCreateQtyHint(row);
            });
            document.querySelectorAll('#modalTambahPembelian .mask-number').forEach(input => {
                input.value = getCleanNumber(input.value);
            });
        });

        // ── Modal Tambah Pembelian (Modern & Minimalist Pop Up) ──
        let createRowIndex = 0;
        let createTomSelectInstances = [];
        let createSuggestions = [];
        let supplierTomSelectInstance = null;

        function initCreateBarangSelect(selectEl) {
            if (!selectEl || selectEl.tomselect) return;
            const ts = new TomSelect(selectEl, {
                create: false,
                placeholder: '-- Pilih Barang --',
                allowEmptyOption: true,
                dropdownParent: 'body',
                maxOptions: 5000,
                searchField: ['text'],
                onChange: function(value) {
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            createTomSelectInstances.push(ts);
        }

        function destroyCreateTomSelects() {
            createTomSelectInstances.forEach(ts => {
                if (ts) ts.destroy();
            });
            createTomSelectInstances = [];
        }

        function updateCreateQtyHint(row) {
            const select = row.querySelector('.barang-select');
            const qtyUserInput = row.querySelector('.qty-user-input');
            const qtyFinalInput = row.querySelector('.qty-input');
            const satuanSelect = row.querySelector('.satuan-select');
            const totalQtyDisplay = row.querySelector('.total-qty-display');
            if (!select || !qtyUserInput || !qtyFinalInput || !satuanSelect) return;

            const opt = select.querySelector(`option[value="${select.value}"]`);
            if (!opt || select.value === '') {
                satuanSelect.innerHTML = '<option value="pembelian">Satuan</option>';
                if (totalQtyDisplay) totalQtyDisplay.innerHTML = '<span class="text-muted small">-</span>';
                qtyFinalInput.value = 0;
                calculateCreateHargaPerQty(row);
                return;
            }

            const satuanPembelian = opt.dataset.satuanPembelian || '';
            const konversi = parseFloat(opt.dataset.konversiPembelian) || 1.00;
            const satuanUtama = opt.dataset.satuanUtama || 'Pcs';
            const currentSelectedSatuan = satuanSelect.value || 'pembelian';

            // Generate options untuk dropdown satuan
            let optsHtml = '';
            if (satuanPembelian && konversi > 1 && satuanPembelian !== satuanUtama) {
                optsHtml += `<option value="pembelian" ${currentSelectedSatuan === 'pembelian' ? 'selected' : ''}>${satuanPembelian}</option>`;
                optsHtml += `<option value="utama" ${currentSelectedSatuan === 'utama' ? 'selected' : ''}>${satuanUtama}</option>`;
            } else {
                optsHtml += `<option value="pembelian" selected>${satuanPembelian || satuanUtama}</option>`;
            }
            satuanSelect.innerHTML = optsHtml;

            const userQtyVal = getCleanNumber(qtyUserInput.value);
            const isSatuanUtama = satuanSelect.value === 'utama';
            
            let finalQtyForPurchase = userQtyVal;
            let totalUtamaVal = userQtyVal;

            if (satuanPembelian && konversi > 1 && satuanPembelian !== satuanUtama) {
                if (isSatuanUtama) {
                    // User input satuan dasar (GR) -> converted to purchase unit (LOAFT)
                    finalQtyForPurchase = konversi > 0 ? (userQtyVal / konversi) : userQtyVal;
                    totalUtamaVal = userQtyVal;
                    if (totalQtyDisplay) {
                        totalQtyDisplay.innerHTML = `
                            <div class="small fw-bold text-dark">${formatNumberIndonesian(Number(totalUtamaVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</div>
                            <small class="text-muted" style="font-size:10px;">(1 ${satuanPembelian} = ${Number(konversi).toLocaleString('id-ID')} ${satuanUtama})</small>
                        `;
                    }
                } else {
                    // User input satuan pembelian (LOAFT)
                    finalQtyForPurchase = userQtyVal;
                    totalUtamaVal = userQtyVal * konversi;
                    if (totalQtyDisplay) {
                        totalQtyDisplay.innerHTML = `
                            <div class="small fw-bold text-primary">${formatNumberIndonesian(Number(totalUtamaVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</div>
                            <small class="text-muted" style="font-size:10px;">(1 ${satuanPembelian} = ${Number(konversi).toLocaleString('id-ID')} ${satuanUtama})</small>
                        `;
                    }
                }
            } else {
                finalQtyForPurchase = userQtyVal;
                totalUtamaVal = userQtyVal;
                if (totalQtyDisplay) {
                    totalQtyDisplay.innerHTML = userQtyVal > 0 
                        ? `<span class="small fw-semibold text-dark">${formatNumberIndonesian(Number(userQtyVal).toFixed(2).replace(/\.00$/, '').replace('.', ','))} ${satuanUtama}</span>`
                        : '<span class="text-muted small">-</span>';
                }
            }

            qtyFinalInput.value = finalQtyForPurchase > 0 ? Number(finalQtyForPurchase.toFixed(4)) : 0;
            calculateCreateHargaPerQty(row);
        }

        function generateCreateBatchNumber(row) {
            const tanggalInput = document.getElementById('tambah_tanggal');
            const supplierSelect = document.getElementById('tambah_supplier_id');
            const tanggal = tanggalInput ? tanggalInput.value : '';
            const selectedSupplierId = supplierSelect ? supplierSelect.value : '';
            const supplierOption = supplierSelect ? supplierSelect.querySelector(`option[value="${selectedSupplierId}"]`) : null;
            const supplier = supplierOption ? (supplierOption.dataset.nama ?? '') : '';

            const barangSelect = row.querySelector('.barang-select');
            const barangOption = barangSelect ? barangSelect.querySelector(`option[value="${barangSelect.value}"]`) : null;
            const kodeBarang = barangOption ? (barangOption.dataset.kode ?? '') : '';

            const batchInput = row.querySelector('.batch-number');
            if (!batchInput) return;

            if (!tanggal || !supplier || !kodeBarang) {
                batchInput.value = 'Otomatis';
                return;
            }

            const tanggalFormat = tanggal.replaceAll('-', '');
            batchInput.value = `${tanggalFormat}-${supplier}-${kodeBarang}`;
        }

        function calculateCreateHargaPerQty(row) {
            const qtyUserInput = row.querySelector('.qty-user-input');
            const satuanSelect = row.querySelector('.satuan-select');
            const hargaInput = row.querySelector('.harga-input');
            const hargaPerQtyInput = row.querySelector('.harga-per-qty');

            if (!qtyUserInput || !hargaInput || !hargaPerQtyInput) return;

            const qty = getCleanNumber(qtyUserInput.value);
            const harga = getCleanNumber(hargaInput.value);
            const satuanText = satuanSelect && satuanSelect.options[satuanSelect.selectedIndex] ? satuanSelect.options[satuanSelect.selectedIndex].text.split(' ')[0] : '';
            let hasil = 0;

            if (qty > 0) {
                hasil = harga / qty;
            }

            hargaPerQtyInput.value = hasil > 0 ? ('Rp ' + formatNumberIndonesian(hasil.toFixed(2).replace(/\.00$/, '').replace('.', ',')) + (satuanText ? ` / ${satuanText}` : '')) : '—';
        }

        function calcCreateGrandTotal() {
            let subtotal = 0;
            document.querySelectorAll('#tbodyCreateItems .harga-input').forEach(input => {
                subtotal += getCleanNumber(input.value);
            });
            const taxService = getCleanNumber(document.getElementById('tambah_tax_service').value);
            const grandTotal = subtotal + taxService;

            const subtotalEl = document.getElementById('tambah_subtotal_display');
            if (subtotalEl) subtotalEl.textContent = 'Rp ' + Number(subtotal).toLocaleString('id-ID');

            const grandTotalEl = document.getElementById('tambah_grand_total');
            if (grandTotalEl) grandTotalEl.textContent = 'Rp ' + Number(grandTotal).toLocaleString('id-ID');
        }

        function addCreateItemRow(barangId = '', qty = '', harga = '', batch = '', satuanTipe = 'pembelian') {
            const tbody = document.getElementById('tbodyCreateItems');
            const tr = document.createElement('tr');
            tr.className = 'item-row';

            tr.innerHTML = `
                <td class="text-start">
                    <select name="items[${createRowIndex}][barang_id]" class="form-select form-select-sm barang-select" required>
                        ${generateBarangOptionsHtml(barangId)}
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm text-center qty-user-input mask-number fw-bold" value="${qty}" required placeholder="0">
                    <input type="hidden" name="items[${createRowIndex}][qty]" class="qty-input" value="${qty}">
                </td>
                <td>
                    <select class="form-select form-select-sm satuan-select fw-semibold text-center" style="border-radius:6px; font-size:12px;">
                        <option value="pembelian">Satuan</option>
                    </select>
                </td>
                <td class="total-qty-display text-center">
                    <span class="text-muted small">-</span>
                </td>
                <td>
                    <input type="text" name="items[${createRowIndex}][harga]" class="form-control form-control-sm text-end harga-input mask-number fw-bold" value="${harga}" required placeholder="0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm text-end harga-per-qty bg-light" style="font-size:12px;" readonly tabindex="-1" value="—">
                </td>
                <td>
                    <input type="text" name="items[${createRowIndex}][batch_number]" class="form-control form-control-sm text-center font-monospace bg-light batch-number" style="font-size:11px;" value="${batch}" readonly tabindex="-1" placeholder="Otomatis">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-danger p-1 border-0 btn-remove-create-item" title="Hapus Baris">
                        <i class="bi bi-trash3 fs-6"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            const selectEl = tr.querySelector('.barang-select');
            const satuanSelectEl = tr.querySelector('.satuan-select');
            satuanSelectEl.value = satuanTipe;

            initCreateBarangSelect(selectEl);
            updateCreateQtyHint(tr);
            generateCreateBatchNumber(tr);
            calculateCreateHargaPerQty(tr);

            satuanSelectEl.addEventListener('change', function() {
                updateCreateQtyHint(tr);
            });

            createRowIndex++;
            calcCreateGrandTotal();
        }

        function reindexCreateRows() {
            document.querySelectorAll('#tbodyCreateItems tr.item-row').forEach((row, i) => {
                const bSelect = row.querySelector('[name*="[barang_id]"]');
                const qInput = row.querySelector('.qty-input');
                const hInput = row.querySelector('[name*="[harga]"]');
                const btInput = row.querySelector('[name*="[batch_number]"]');
                if (bSelect) bSelect.name = `items[${i}][barang_id]`;
                if (qInput) qInput.name = `items[${i}][qty]`;
                if (hInput) hInput.name = `items[${i}][harga]`;
                if (btInput) btInput.name = `items[${i}][batch_number]`;
            });
            createRowIndex = document.querySelectorAll('#tbodyCreateItems tr.item-row').length;
        }

        function resetModalTambahPembelian() {
            destroyCreateTomSelects();
            const tbody = document.getElementById('tbodyCreateItems');
            if (tbody) tbody.innerHTML = '';
            createRowIndex = 0;

            const form = document.getElementById('formTambahPembelian');
            if (form) {
                form.reset();
                document.getElementById('tambah_tanggal').value = "{{ date('Y-m-d') }}";
                document.getElementById('tambah_tax_service').value = '';
            }

            if (supplierTomSelectInstance) {
                supplierTomSelectInstance.setValue('');
            } else {
                const suppSelect = document.getElementById('tambah_supplier_id');
                if (suppSelect && !suppSelect.tomselect) {
                    supplierTomSelectInstance = new TomSelect(suppSelect, {
                        create: false,
                        placeholder: '-- Pilih Supplier --',
                        allowEmptyOption: true,
                        dropdownParent: 'body',
                        maxOptions: 1000,
                        searchField: ['text'],
                    });
                }
            }

            // Tambah minimal 1 baris kosong awal
            addCreateItemRow();
            calcCreateGrandTotal();
        }

        function fetchModalPembelianSuggestions(autoExpand = false) {
            const wrapper = document.getElementById('modal-suggestion-wrapper');
            const box = document.getElementById('modal-suggestion-box');
            const list = document.getElementById('modal-suggestion-list');
            const badge = document.getElementById('modal-suggestion-badge');
            const btnApplyAll = document.getElementById('btn-modal-apply-all-suggestions');
            const btnToggle = document.getElementById('btn-modal-toggle-suggestions');

            fetch("{{ route('pembelian.suggestions') }}")
                .then(r => r.json())
                .then(data => {
                    createSuggestions = data.suggestions || [];
                    if (createSuggestions.length > 0) {
                        wrapper.style.display = 'block';
                        badge.textContent = createSuggestions.length;
                        list.innerHTML = '';

                        createSuggestions.forEach(item => {
                            const pill = document.createElement('div');
                            pill.className = 'badge bg-white text-dark border p-2 d-flex align-items-center gap-2 shadow-xs rounded-3';
                            pill.dataset.barangId = item.barang_id;
                            pill.innerHTML = `
                                <div class="text-start">
                                    <div class="fw-bold">${item.nama} <span class="text-muted small">(${item.kode_barang})</span></div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        Stok Utama: <span class="text-danger fw-bold">${item.current_stock}</span> / Min: <span class="fw-bold">${item.min_stock}</span> ${item.satuan}
                                        <span class="text-success fw-bold ms-1">&rarr; Saran: ${item.suggested_qty_pembelian} ${item.satuan_pembelian}</span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold btn-add-suggest-to-modal py-1 px-2 rounded-2" style="font-size: 0.72rem;" title="Tambah item ini">
                                    <i class="bi bi-plus-circle-fill"></i> Tambah
                                </button>
                            `;

                            pill.querySelector('.btn-add-suggest-to-modal').addEventListener('click', function () {
                                addSuggestionToModal(item.barang_id, item.suggested_qty_pembelian, item.hpp_referensi);
                                pill.classList.remove('bg-white');
                                pill.classList.add('bg-warning-subtle');
                                this.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                                this.disabled = true;
                            });

                            list.appendChild(pill);
                        });

                        if (autoExpand) {
                            box.style.display = 'block';
                            btnApplyAll.style.display = 'inline-block';
                            btnToggle.classList.remove('btn-outline-warning');
                            btnToggle.classList.add('btn-warning');
                            document.getElementById('modal-suggestion-btn-text').textContent = 'Sembunyikan Saran Restock';
                        }
                    } else {
                        wrapper.style.display = 'none';
                    }
                })
                .catch(() => {
                    wrapper.style.display = 'none';
                });
        }

        function addSuggestionToModal(barangId, qty, hppRef) {
            const tbody = document.getElementById('tbodyCreateItems');
            const rows = tbody.querySelectorAll('tr.item-row');

            let targetRow = null;
            for (let r of rows) {
                let select = r.querySelector('.barang-select');
                let qtyInp = r.querySelector('.qty-input');
                if ((!select.value || select.value === '') && (!qtyInp.value || qtyInp.value === '')) {
                    targetRow = r;
                    break;
                }
            }

            if (!targetRow) {
                addCreateItemRow();
                const updatedRows = tbody.querySelectorAll('tr.item-row');
                targetRow = updatedRows[updatedRows.length - 1];
            }

            const barangSelect = targetRow.querySelector('.barang-select');
            if (barangSelect.tomselect) {
                barangSelect.tomselect.setValue(barangId);
            } else {
                barangSelect.value = barangId;
            }
            updateCreateQtyHint(targetRow);
            generateCreateBatchNumber(targetRow);

            const qtyInput = targetRow.querySelector('.qty-input');
            qtyInput.value = formatNumberIndonesian(String(qty));

            const hargaInput = targetRow.querySelector('.harga-input');
            if (hppRef && hppRef > 0) {
                const opt = barangSelect.querySelector(`option[value="${barangSelect.value}"]`);
                const konversi = opt ? (parseFloat(opt.dataset.konversiPembelian) || 1) : 1;
                const totalHargaEstimasi = qty * hppRef * konversi;
                hargaInput.value = formatNumberIndonesian(String(Math.round(totalHargaEstimasi)));
            }

            calculateCreateHargaPerQty(targetRow);
            calcCreateGrandTotal();
        }

        // Event listeners untuk Modal Tambah
        document.getElementById('btn-add-item-create').addEventListener('click', function () {
            addCreateItemRow();
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.btn-remove-create-item')) {
                const rows = document.querySelectorAll('#tbodyCreateItems tr.item-row');
                if (rows.length > 1) {
                    const row = e.target.closest('tr.item-row');
                    const select = row.querySelector('.barang-select');
                    const barangId = select ? select.value : '';

                    row.remove();
                    reindexCreateRows();
                    calcCreateGrandTotal();

                    if (barangId) {
                        const pill = document.querySelector(`#modal-suggestion-list [data-barang-id="${barangId}"]`);
                        if (pill) {
                            pill.classList.remove('bg-warning-subtle');
                            pill.classList.add('bg-white');
                            const btn = pill.querySelector('.btn-add-suggest-to-modal');
                            if (btn) {
                                btn.innerHTML = '<i class="bi bi-plus-circle-fill"></i> Tambah';
                                btn.disabled = false;
                            }
                        }
                    }
                } else {
                    alert('Minimal harus ada 1 barang pada pesanan.');
                }
            }
        });

        document.getElementById('btn-modal-toggle-suggestions').addEventListener('click', function () {
            const box = document.getElementById('modal-suggestion-box');
            const btnApplyAll = document.getElementById('btn-modal-apply-all-suggestions');
            if (box.style.display === 'none') {
                box.style.display = 'block';
                btnApplyAll.style.display = 'inline-block';
                document.getElementById('modal-suggestion-btn-text').textContent = 'Sembunyikan Saran Restock';
                this.classList.remove('btn-outline-warning');
                this.classList.add('btn-warning');
            } else {
                box.style.display = 'none';
                btnApplyAll.style.display = 'none';
                document.getElementById('modal-suggestion-btn-text').textContent = 'Tampilkan Saran Restock';
                this.classList.remove('btn-warning');
                this.classList.add('btn-outline-warning');
            }
        });

        document.getElementById('btn-modal-apply-all-suggestions').addEventListener('click', function () {
            createSuggestions.forEach(item => {
                addSuggestionToModal(item.barang_id, item.suggested_qty_pembelian, item.hpp_referensi);
            });
            document.querySelectorAll('#modal-suggestion-list .btn-add-suggest-to-modal').forEach(btn => {
                btn.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                btn.disabled = true;
            });
        });

        document.getElementById('tambah_tax_service').addEventListener('input', calcCreateGrandTotal);

        document.addEventListener('change', function(e) {
            if (
                e.target.classList.contains('barang-select') ||
                e.target.id === 'tambah_supplier_id' ||
                e.target.id === 'tambah_tanggal'
            ) {
                document.querySelectorAll('#tbodyCreateItems tr.item-row').forEach(row => {
                    generateCreateBatchNumber(row);
                });
            }

            if (e.target.classList.contains('barang-select')) {
                const row = e.target.closest('#tbodyCreateItems tr.item-row');
                if (row) {
                    updateCreateQtyHint(row);
                    calculateCreateHargaPerQty(row);
                }
            }
        });

        document.addEventListener('input', function(e) {
            const row = e.target.closest('#tbodyCreateItems tr.item-row');
            if (row && (e.target.classList.contains('qty-input') || e.target.classList.contains('harga-input'))) {
                calculateCreateHargaPerQty(row);
                calcCreateGrandTotal();
            }
        });

        document.getElementById('formTambahPembelian').addEventListener('submit', function (e) {
            document.querySelectorAll('#modalTambahPembelian .mask-number').forEach(input => {
                input.value = getCleanNumber(input.value);
            });
        });

        const modalTambahEl = document.getElementById('modalTambahPembelian');
        if (modalTambahEl) {
            modalTambahEl.addEventListener('show.bs.modal', function (event) {
                const button = event ? event.relatedTarget : null;
                const shouldExpandSaran = button && button.getAttribute('data-expand-saran') === 'true';

                resetModalTambahPembelian();
                fetchModalPembelianSuggestions(shouldExpandSaran);
            });
        }

        // Auto open popup jika url mengandung query ?tambah=1 atau ?saran=1
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('tambah') || urlParams.has('saran')) {
                const expandSaran = urlParams.has('saran');
                if (modalTambahEl) {
                    const bsModal = new bootstrap.Modal(modalTambahEl);
                    bsModal.show();
                    if (expandSaran) {
                        setTimeout(() => {
                            fetchModalPembelianSuggestions(true);
                        }, 250);
                    }
                }
            }
        });

        // ── Catat Pembayaran ──
        function bukaPembayaran(id, kode, total) {
            totalAktif = total;
            document.getElementById('formPembayaran').action = '/pembelian/' + id + '/catat-pembayaran';
            
            const elKode = document.getElementById('infoPembelianKode');
            const elTotal = document.getElementById('infoPembelianTotal');
            if (elKode) elKode.textContent = kode;
            if (elTotal) elTotal.textContent = 'Rp ' + Number(total).toLocaleString('id-ID');

            document.querySelectorAll('input[name=metode_pembayaran]').forEach(r => r.checked = false);
            
            const fieldDp = document.getElementById('field_dp');
            if (fieldDp) fieldDp.classList.add('d-none');

            const fieldTermin = document.getElementById('field_termin');
            if (fieldTermin) fieldTermin.classList.add('d-none');

            const infoLunas = document.getElementById('info_langsung_lunas');
            if (infoLunas) infoLunas.classList.add('d-none');
            
            document.getElementById('inputPersenDP').value = '';
            document.getElementById('inputNominalDP').value = '';
            document.getElementById('keteranganDP').textContent = '';
            
            const inputJt = document.getElementById('inputJatuhTempoTermin');
            if (inputJt) {
                // Default 14 hari ke depan
                const d = new Date();
                d.setDate(d.getDate() + 14);
                inputJt.value = d.toISOString().split('T')[0];
                inputJt.disabled = false;
            }
            const checkTjt = document.getElementById('checkTanpaJatuhTempo');
            if (checkTjt) checkTjt.checked = false;
            const hintTjt = document.getElementById('hintTanpaJatuhTempo');
            if (hintTjt) hintTjt.style.display = 'none';

            // Reset required
            const tglPelunasan = document.querySelector('#formPembayaran input[name=tanggal_pelunasan]');
            if (tglPelunasan) tglPelunasan.removeAttribute('required');
            new bootstrap.Modal(document.getElementById('modalPembayaran')).show();
        }

        function setJatuhTempoDays(days) {
            const input = document.getElementById('inputJatuhTempoTermin');
            if (input) {
                const d = new Date();
                d.setDate(d.getDate() + days);
                input.value = d.toISOString().split('T')[0];
                const checkTjt = document.getElementById('checkTanpaJatuhTempo');
                if (checkTjt) checkTjt.checked = false;
                input.disabled = false;
                const hintTjt = document.getElementById('hintTanpaJatuhTempo');
                if (hintTjt) hintTjt.style.display = 'none';
            }
        }

        function toggleTanpaJatuhTempo(checked) {
            const input = document.getElementById('inputJatuhTempoTermin');
            const hint = document.getElementById('hintTanpaJatuhTempo');
            if (input) {
                input.disabled = checked;
                if (checked) input.value = '';
            }
            if (hint) {
                hint.style.display = checked ? 'block' : 'none';
            }
        }

        function toggleFieldPembayaran(metode) {
            const fieldDp = document.getElementById('field_dp');
            const fieldTermin = document.getElementById('field_termin');
            const infoLunas = document.getElementById('info_langsung_lunas');

            if (fieldDp) fieldDp.classList.toggle('d-none', metode !== 'dp');
            if (fieldTermin) fieldTermin.classList.toggle('d-none', (metode !== 'tempo' && metode !== 'termin'));
            if (infoLunas) infoLunas.classList.toggle('d-none', (metode === 'dp' || metode === 'tempo' || metode === 'termin'));
        }

        function updateDariPersen() {
            const persen = parseFloat(document.getElementById('inputPersenDP').value) || 0;
            const nominal = Math.round(totalAktif * persen / 100);
            document.getElementById('inputNominalDP').value = nominal > 0 ? nominal : '';
            hitungKeteranganDP(nominal);
        }

        function updateDariNominal() {
            const nominal = parseFloat(document.getElementById('inputNominalDP').value) || 0;
            const persen = totalAktif > 0 ? Math.round((nominal / totalAktif) * 100) : 0;
            document.getElementById('inputPersenDP').value = persen > 0 ? persen : '';
            hitungKeteranganDP(nominal);
        }

        function hitungKeteranganDP(nominal) {
            const sisa = totalAktif - nominal;
            document.getElementById('keteranganDP').innerHTML =
                'DP = Rp ' + nominal.toLocaleString('id-ID') + ' · Sisa = <strong class="text-danger">Rp ' + sisa.toLocaleString('id-ID') + '</strong>';
        }

        // ── Detail Pembayaran ──
        function lihatDetailPembayaran(id) {
            const data = dataPembayaran[id];
            if (!data) return;
            const total = parseFloat(data.total);
            document.getElementById('dp_kode').textContent         = data.kode;
            document.getElementById('dp_total').textContent        = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('dp_dicatat_pada').textContent = data.dicatat_pada ?? '-';

            const badgeClass = {
                cod: 'bg-success',
                cash: 'bg-success',
                petty_cash: 'bg-success',
                transfer_bca: 'bg-primary',
                transfer_bri: 'bg-info text-dark',
                termin: 'bg-warning text-dark',
                tempo: 'bg-warning text-dark',
                dp: 'bg-info'
            };
            const cls = badgeClass[data.metode] || 'bg-secondary';
            document.getElementById('dp_metode_badge').innerHTML =
                `<span class="badge ${cls}">${data.label}</span>`;

            ['row_jatuh_tempo','row_nominal_dp','row_sisa_dp','row_pelunasan_tgl','row_catatan']
                .forEach(rowId => {
                    const el = document.getElementById(rowId);
                    if (el) el.classList.add('d-none');
                });

            if (data.metode === 'termin' || data.metode === 'tempo') {
                const elJt = document.getElementById('row_jatuh_tempo');
                if (elJt) {
                    elJt.classList.remove('d-none');
                    document.getElementById('dp_jatuh_tempo').textContent = data.tanggal_jatuh_tempo ? data.tanggal_jatuh_tempo : 'Fleksibel / Kesepakatan Personal';
                }
                const elSisa = document.getElementById('row_sisa_dp');
                if (elSisa) {
                    elSisa.classList.remove('d-none');
                    document.getElementById('dp_sisa').textContent = 'Rp ' + (data.is_lunas ? '0 (Sudah Lunas)' : Number(data.kekurangan || total).toLocaleString('id-ID'));
                }
                if (data.tanggal_pelunasan) {
                    const elPel = document.getElementById('row_pelunasan_tgl');
                    if (elPel) {
                        elPel.classList.remove('d-none');
                        document.getElementById('dp_pelunasan').textContent = data.tanggal_pelunasan + (data.metode_pelunasan ? ' via ' + data.metode_pelunasan.toUpperCase() : '');
                    }
                }
            }
            if (data.metode === 'dp') {
                const nominalDP = parseFloat(data.nominal_dp) || Math.round(total * (data.persen_dp || 0) / 100);
                const persenDP = data.persen_dp || (total > 0 ? Math.round((nominalDP / total) * 100) : 0);
                const sisa = data.is_lunas ? 0 : (total - nominalDP);
                
                const elNom = document.getElementById('row_nominal_dp');
                if (elNom) {
                    elNom.classList.remove('d-none');
                    document.getElementById('dp_nominal').textContent = 'Rp ' + nominalDP.toLocaleString('id-ID') + ' (' + persenDP + '%)';
                }
                const elSisa = document.getElementById('row_sisa_dp');
                if (elSisa) {
                    elSisa.classList.remove('d-none');
                    document.getElementById('dp_sisa').textContent   = 'Rp ' + (data.is_lunas ? '0 (Sudah Lunas)' : sisa.toLocaleString('id-ID'));
                }
                if (data.tanggal_pelunasan) {
                    const elPel = document.getElementById('row_pelunasan_tgl');
                    if (elPel) {
                        elPel.classList.remove('d-none');
                        document.getElementById('dp_pelunasan').textContent = data.tanggal_pelunasan + (data.metode_pelunasan ? ' via ' + data.metode_pelunasan.toUpperCase() : '');
                    }
                }
            }
            if (data.catatan) {
                const elCat = document.getElementById('row_catatan');
                if (elCat) {
                    elCat.classList.remove('d-none');
                    document.getElementById('dp_catatan').textContent = data.catatan;
                }
            }
            new bootstrap.Modal(document.getElementById('modalDetailPembayaran')).show();
        }

        // ── Modal Lunasi (Hanya Super Admin) ──
        function bukaModalLunasi(id, kode, kekurangan, supplier, metode) {
            document.getElementById('formLunasi').action = '/pembelian/' + id + '/lunasi';
            document.getElementById('lunasi_kode').textContent     = kode;
            document.getElementById('lunasi_supplier').textContent = supplier;
            document.getElementById('lunasi_sisa').textContent     = 'Rp ' + Number(kekurangan).toLocaleString('id-ID');
            document.getElementById('inputNominalLunasi').value    = kekurangan;

            const containerOpsi = document.getElementById('containerOpsiPelunasan');
            containerOpsi.innerHTML = '';

            const isTempo = (metode === 'tempo' || metode === 'termin');

            if (isTempo) {
                // Untuk Tempo: button pelunasan dengan BRI / BCA
                containerOpsi.innerHTML = `
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_bri" value="transfer_bri" checked required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_bri">
                            <i class="bi bi-bank2 me-1 text-info"></i> Transfer BRI
                        </label>
                    </div>
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_bca" value="transfer_bca" required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_bca">
                            <i class="bi bi-bank me-1 text-primary"></i> Transfer BCA
                        </label>
                    </div>
                `;
            } else {
                // Untuk DP: button pelunasan dengan BRI / BCA / Tunai / Petty cash
                containerOpsi.innerHTML = `
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_bri" value="transfer_bri" checked required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_bri">
                            <i class="bi bi-bank2 me-1 text-info"></i> Transfer BRI
                        </label>
                    </div>
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_bca" value="transfer_bca" required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_bca">
                            <i class="bi bi-bank me-1 text-primary"></i> Transfer BCA
                        </label>
                    </div>
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_tunai" value="cash" required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_tunai">
                            <i class="bi bi-cash-stack me-1 text-success"></i> Tunai (Cash)
                        </label>
                    </div>
                    <div class="form-check form-check-inline border rounded-3 p-2 px-3 m-0 bg-white shadow-sm flex-fill">
                        <input class="form-check-input" type="radio" name="metode_pelunasan" id="lunas_petty" value="petty_cash" required>
                        <label class="form-check-label fw-bold text-dark" for="lunas_petty">
                            <i class="bi bi-wallet2 me-1 text-warning"></i> Petty Cash
                        </label>
                    </div>
                `;
            }

            new bootstrap.Modal(document.getElementById('modalLunasi')).show();
        }

        // ── Helper Quick Action Verifikasi Penerimaan Barang Gudang ──
        function setSemuaTerimaSisa() {
            document.querySelectorAll('#tbodyTerimaBarang input[type="number"]').forEach(input => {
                const max = input.getAttribute('max') || 0;
                input.value = max;
                input.dispatchEvent(new Event('input'));
            });
        }

        function setSemuaTerimaNol() {
            document.querySelectorAll('#tbodyTerimaBarang input[type="number"]').forEach(input => {
                input.value = 0;
                input.dispatchEvent(new Event('input'));
            });
        }

        // ── Modal Terima Barang (Input Qty Diterima Manual Gudang) ──
        function bukaModalTerimaBarang(id) {
            const data = dataPembayaran[id];
            if (!data || !data.details) return;

            const form = document.getElementById('formTerimaBarang');
            form.action = '/pembelian/' + id + '/terima';
            document.getElementById('terima_kode').textContent = data.kode;

            const tbody = document.getElementById('tbodyTerimaBarang');
            tbody.innerHTML = '';

            data.details.forEach(det => {
                const tr = document.createElement('tr');
                const qtyOrdered = Number(det.qty);
                const qtyReceivedSoFar = Number(det.qty_diterima || 0);
                const qtyRemaining = Math.max(0, qtyOrdered - qtyReceivedSoFar);
                const hasKonv = det.has_konversi;
                const konv = Number(det.konversi_pembelian || 1);
                
                let orderedText = `<strong>${qtyOrdered} ${det.satuan}</strong>`;
                if (hasKonv) {
                    orderedText += `<div class="text-primary small" style="font-size:10.5px;">= ${(qtyOrdered * konv).toLocaleString('id-ID')} ${det.satuan_utama}</div>`;
                }

                let receivedText = `<span class="text-success fw-semibold">${qtyReceivedSoFar} ${det.satuan}</span>`;
                if (hasKonv && qtyReceivedSoFar > 0) {
                    receivedText += `<div class="text-muted small" style="font-size:10px;">= ${(qtyReceivedSoFar * konv).toLocaleString('id-ID')} ${det.satuan_utama}</div>`;
                }

                let remainingText = `<span class="text-danger fw-semibold">${qtyRemaining} ${det.satuan}</span>`;
                if (hasKonv && qtyRemaining > 0) {
                    remainingText += `<div class="text-danger small" style="font-size:10px;">= ${(qtyRemaining * konv).toLocaleString('id-ID')} ${det.satuan_utama}</div>`;
                }

                tr.innerHTML = `
                    <td>
                        <strong>${det.nama}</strong>
                        ${hasKonv ? `<div class="text-muted" style="font-size:10px;">1 ${det.satuan_pembelian} = ${konv.toLocaleString('id-ID')} ${det.satuan_utama}</div>` : ''}
                    </td>
                    <td class="text-center">${orderedText}</td>
                    <td class="text-center">${receivedText}</td>
                    <td class="text-center">${remainingText}</td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0" max="${qtyRemaining}" 
                                   class="form-control text-center fw-bold input-qty-rcv" 
                                   name="qty_diterima[${det.id}]" 
                                   value="${qtyRemaining}" 
                                   data-konv="${konv}"
                                   data-satuan-utama="${det.satuan_utama || ''}"
                                   id="input_rcv_${det.id}"
                                   required>
                            <span class="input-group-text">${det.satuan}</span>
                        </div>
                        ${hasKonv ? `<small class="text-muted d-block text-center mt-1" style="font-size:10px;">Stok masuk: <strong id="lbl_stok_masuk_${det.id}">${(qtyRemaining * konv).toLocaleString('id-ID')} ${det.satuan_utama}</strong></small>` : ''}
                    </td>
                    <td class="text-end">Rp ${Number(det.harga_per_qty).toLocaleString('id-ID')}</td>
                `;
                tbody.appendChild(tr);

                if (hasKonv) {
                    const inputEl = tr.querySelector(`#input_rcv_${det.id}`);
                    const lblEl = tr.querySelector(`#lbl_stok_masuk_${det.id}`);
                    inputEl.addEventListener('input', function () {
                        const val = parseFloat(this.value) || 0;
                        lblEl.textContent = (val * konv).toLocaleString('id-ID') + ' ' + (det.satuan_utama || '');
                    });
                }
            });

            form.onsubmit = function (e) {
                let totalInput = 0;
                form.querySelectorAll('.input-qty-rcv').forEach(inp => {
                    totalInput += parseFloat(inp.value) || 0;
                });
                if (totalInput <= 0) {
                    e.preventDefault();
                    alert('Harap masukkan minimal 1 barang dengan jumlah diterima > 0 untuk verifikasi penerimaan.');
                    return false;
                }
            };

            new bootstrap.Modal(document.getElementById('modalTerimaBarang')).show();
        }
    </script>

    {{-- ══════════════════ DATE RANGE PICKER — FILTER PEMBELIAN ══════════════════ --}}
    <script>
    (function () {
        const btnTrigger   = document.getElementById('pb-btn-date-trigger');
        const popover      = document.getElementById('pb-date-range-popover');
        const inputDari    = document.getElementById('pb_filter_dari');
        const inputSampai  = document.getElementById('pb_filter_sampai');
        const textDisplay  = document.getElementById('pb-text-date-display');
        const displayStart = document.getElementById('pb-display-start');
        const displayEnd   = document.getElementById('pb-display-end');
        const calTitle     = document.getElementById('pb-cal-title');
        const calDaysGrid  = document.getElementById('pb-cal-days');
        const btnPrevMonth = document.getElementById('pb-cal-prev');
        const btnNextMonth = document.getElementById('pb-cal-next');
        const btnApply     = document.getElementById('pb-btn-apply-date');
        const btnReset     = document.getElementById('pb-btn-reset-date');

        const monthNames = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];

        let activeYear  = new Date().getFullYear();
        let activeMonth = new Date().getMonth();
        let selStart    = inputDari  ? inputDari.value  : '';
        let selEnd      = inputSampai ? inputSampai.value : '';

        function fmtYMD(d) {
            if (!d) return '';
            return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
        }
        function fmtDMY(ymd) {
            if (!ymd) return '';
            let p = ymd.split('-');
            return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : ymd;
        }

        function updateTriggerDisplay() {
            let d = inputDari  ? inputDari.value  : '';
            let s = inputSampai ? inputSampai.value : '';
            if (d && s) {
                textDisplay.innerText = d === s ? fmtDMY(d) : `${fmtDMY(d)} - ${fmtDMY(s)}`;
            } else if (d) {
                textDisplay.innerText = `Dari ${fmtDMY(d)}`;
            } else {
                textDisplay.innerText = 'Semua Tanggal';
            }
        }

        function updateSummaryInputs() {
            if (displayStart) displayStart.value = fmtDMY(selStart);
            if (displayEnd)   displayEnd.value   = fmtDMY(selEnd || selStart);
        }

        function renderCalendar() {
            if (!calTitle || !calDaysGrid) return;
            calTitle.innerText = `${monthNames[activeMonth]} ${activeYear}`;
            calDaysGrid.innerHTML = '';

            let firstDay   = new Date(activeYear, activeMonth, 1).getDay();
            let totalDays  = new Date(activeYear, activeMonth + 1, 0).getDate();
            let prevTotal  = new Date(activeYear, activeMonth, 0).getDate();

            for (let x = firstDay; x > 0; x--) {
                let el = document.createElement('div');
                el.className = 'py-1 text-muted opacity-25 small';
                el.innerText = prevTotal - x + 1;
                calDaysGrid.appendChild(el);
            }

            for (let i = 1; i <= totalDays; i++) {
                let ymd = `${activeYear}-${String(activeMonth+1).padStart(2,'0')}-${String(i).padStart(2,'0')}`;
                let el  = document.createElement('div');
                el.className = 'py-1 rounded-2 small fw-semibold';
                el.innerText = i;
                el.style.cursor = 'pointer';

                let isStart  = (ymd === selStart);
                let isEnd    = (ymd === (selEnd || selStart));
                let inRange  = selStart && selEnd && ymd > selStart && ymd < selEnd;

                if (isStart || isEnd) {
                    el.classList.add('bg-primary','text-white','shadow-sm');
                } else if (inRange) {
                    el.classList.add('bg-primary-subtle','text-primary-emphasis');
                } else {
                    el.classList.add('text-dark');
                    el.addEventListener('mouseenter', () => el.classList.add('bg-light'));
                    el.addEventListener('mouseleave', () => el.classList.remove('bg-light'));
                }

                el.addEventListener('click', function () {
                    if (!selStart || (selStart && selEnd)) {
                        selStart = ymd; selEnd = '';
                    } else {
                        if (ymd < selStart) { selEnd = selStart; selStart = ymd; }
                        else                 { selEnd = ymd; }
                    }
                    updateSummaryInputs();
                    renderCalendar();
                });
                calDaysGrid.appendChild(el);
            }
        }

        function applyPreset(key) {
            let now = new Date(), y = now.getFullYear(), m = now.getMonth(), d = now.getDate();
            let dow = now.getDay(), s, e;
            switch (key) {
                case 'today':      s = e = new Date(y,m,d); break;
                case 'yesterday':  s = e = new Date(y,m,d-1); break;
                case 'this_week':  let dm = d-(dow===0?6:dow-1); s=new Date(y,m,dm); e=new Date(y,m,dm+6); break;
                case 'last_week':  let dlm = d-(dow===0?6:dow-1)-7; s=new Date(y,m,dlm); e=new Date(y,m,dlm+6); break;
                case 'this_month': s=new Date(y,m,1); e=new Date(y,m+1,0); break;
                case 'last_month': s=new Date(y,m-1,1); e=new Date(y,m,0); break;
                case 'this_year':  s=new Date(y,0,1); e=new Date(y,11,31); break;
                case 'last_year':  s=new Date(y-1,0,1); e=new Date(y-1,11,31); break;
                default: return;
            }
            selStart = fmtYMD(s); selEnd = fmtYMD(e);
            activeYear = s.getFullYear(); activeMonth = s.getMonth();
            document.querySelectorAll('.pb-btn-preset').forEach(b => { b.classList.remove('btn-primary','text-white'); b.classList.add('btn-outline-secondary'); });
            let ab = document.querySelector(`.pb-btn-preset[data-preset="${key}"]`);
            if (ab) { ab.classList.remove('btn-outline-secondary'); ab.classList.add('btn-primary','text-white'); }
            updateSummaryInputs(); renderCalendar();
        }

        if (btnTrigger) {
            btnTrigger.addEventListener('click', function(e) {
                e.stopPropagation();
                let showing = popover.style.display === 'block';
                popover.style.display = showing ? 'none' : 'block';
                if (!showing) { updateSummaryInputs(); renderCalendar(); }
            });
        }
        if (btnPrevMonth) { btnPrevMonth.addEventListener('click', function(e) { e.stopPropagation(); activeMonth--; if (activeMonth<0){activeMonth=11;activeYear--;} renderCalendar(); }); }
        if (btnNextMonth) { btnNextMonth.addEventListener('click', function(e) { e.stopPropagation(); activeMonth++; if (activeMonth>11){activeMonth=0;activeYear++;} renderCalendar(); }); }

        document.querySelectorAll('.pb-btn-preset').forEach(btn => {
            btn.addEventListener('click', function(e) { e.stopPropagation(); applyPreset(this.dataset.preset); });
        });

        if (btnApply) {
            btnApply.addEventListener('click', function() {
                if (inputDari)   inputDari.value   = selStart;
                if (inputSampai) inputSampai.value = selEnd || selStart;
                updateTriggerDisplay();
                popover.style.display = 'none';
                document.getElementById('form-filter-pembelian').submit();
            });
        }
        if (btnReset) {
            btnReset.addEventListener('click', function() {
                selStart = ''; selEnd = '';
                if (inputDari)   inputDari.value   = '';
                if (inputSampai) inputSampai.value = '';
                updateSummaryInputs(); updateTriggerDisplay();
                popover.style.display = 'none';
                document.getElementById('form-filter-pembelian').submit();
            });
        }
        if (popover) { popover.addEventListener('click', e => e.stopPropagation()); }
        document.addEventListener('click', function() { if (popover && popover.style.display==='block') popover.style.display='none'; });

        updateTriggerDisplay();
    })();
    </script>

</x-app-layout>