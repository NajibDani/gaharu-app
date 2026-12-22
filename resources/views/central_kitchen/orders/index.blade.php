<x-app-layout>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        .ts-dropdown {
            z-index: 999999 !important;
            max-height: 250px !important;
            min-width: 300px !important;
            max-width: 90vw !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18) !important;
            border-radius: 10px !important;
        }
        .ts-dropdown .option {
            padding: 0.6rem 0.85rem !important;
            font-size: 0.85rem !important;
            line-height: 1.35 !important;
            white-space: normal !important;
            word-break: break-word !important;
            border-bottom: 1px solid #f3f0ec;
        }
        .ts-dropdown .ts-dropdown-content {
            max-height: 230px !important;
            overflow-y: auto !important;
        }
        #modalCreateCkOrder .table-responsive {
            overflow: visible !important;
        }
        @media (max-width: 991.98px) {
            #modalCreateCkOrder .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
            }
        }
        #modalCreateCkOrder .modal-body {
            overflow-y: visible !important;
            min-height: 380px;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F9F7F5; }

        .table-custom-header th {
            background-color: #715745 !important;
            color: #ffffff !important;
            font-weight: 600;
            border-bottom: none;
            font-size: 0.8rem;
            padding: 12px 10px;
            white-space: nowrap;
        }
        .table-custom-body td {
            font-size: 0.82rem;
            padding: 10px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            line-height: 1.4;
        }
        .table-custom-body tr:hover td { background-color: #fcfbfa; }

        .btn-custom-orange { background-color: #DE8958; color: white; border: none; font-weight: 600; font-size: 0.85rem; padding: 9px 18px; border-radius: 8px; transition: all 0.2s; }
        .btn-custom-orange:hover { background-color: #C87443; color: white; }
        .summary-card { border-radius: 12px; border: 1px solid #DCD3CB; background: #ffffff; padding: 16px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }

        .badge-subtle { border-radius: 6px; padding: 4px 10px; font-weight: 600; font-size: 0.72rem; display: inline-block; text-transform: capitalize; line-height: 1.4; }
        .badge-status-pending { background-color: #FFF8E1; color: #E65100; }
        .badge-status-proses { background-color: #E3F2FD; color: #0D47A1; }
        .badge-status-ready { background-color: #EDE7F6; color: #4A148C; }
        .badge-status-selesai { background-color: #E8F5E9; color: #1B5E20; }
        .badge-status-batal { background-color: #FFEBEE; color: #B71C1C; }

        .action-btn-group { display: inline-flex; justify-content: center; align-items: center; gap: 5px; flex-wrap: nowrap; }
        .btn-action-base {
            border-radius: 7px; width: 32px; height: 32px; font-size: 0.82rem;
            border: 1px solid transparent; display: inline-flex; align-items: center; justify-content: center;
            text-decoration: none; transition: all 0.15s ease-in-out; background-color: transparent; flex-shrink: 0;
        }

        .btn-action-eye { background-color: #f0f9ff; color: #0369a1 !important; border-color: #e0f2fe; }
        .btn-action-eye:hover { background-color: #0284c7; color: white !important; border-color: #0284c7; }

        .btn-action-edit { background-color: #fffbec; color: #b45309 !important; border-color: #fef3c7; cursor: pointer; }
        .btn-action-edit:hover { background-color: #b45309; color: white !important; border-color: #b45309; }

        .btn-action-delete { background-color: #fef2f2; color: #b91c1c !important; border-color: #fee2e2; cursor: pointer; }
        .btn-action-delete:hover { background-color: #b91c1c; color: white !important; border-color: #b91c1c; }

        .btn-action-pdf { background-color: #fef2f2; color: #b91c1c !important; border-color: #fee2e2; }
        .btn-action-pdf:hover { background-color: #dc2626; color: white !important; border-color: #dc2626; }

        .btn-action-more { background-color: #f8fafc; color: #64748b !important; border-color: #e2e8f0; }
        .btn-action-more:hover, .btn-action-more.show { background-color: #475569; color: white !important; border-color: #475569; }

        .dropdown-menu-actions {
            min-width: 195px;
            padding: 6px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
            z-index: 1080;
        }
        .dropdown-menu-actions .dropdown-item {
            border-radius: 6px;
            font-size: 0.81rem;
            padding: 7px 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.15s;
        }
        .dropdown-menu-actions .dropdown-item i {
            font-size: 0.9rem;
            width: 18px;
            text-align: center;
            flex-shrink: 0;
        }
        .dropdown-menu-actions .dropdown-item:hover:not(.disabled) {
            background-color: #f1f5f9;
        }
        .dropdown-menu-actions .dropdown-item.text-danger:hover:not(.disabled) {
            background-color: #fef2f2;
            color: #dc2626 !important;
        }
        .dropdown-menu-actions .dropdown-item.text-success:hover:not(.disabled) {
            background-color: #f0fdf4;
            color: #16a34a !important;
        }
        .dropdown-menu-actions .dropdown-item.disabled {
            opacity: 0.65;
            cursor: not-allowed;
            background-color: transparent;
        }
    </style>

    <div class="container-fluid px-2 px-md-4 py-3">

        {{-- ALERT MESSAGES --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 text-sm mb-3" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-3 text-sm mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- HEADER SECTION --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark mb-1">Central Kitchen Orders</h4>
                <p class="text-muted small mb-0">Kelola permintaan barang & bahan setengah jadi dari Outlet (Gaharu & KeJingga)</p>
            </div>
            <div class="w-100 w-sm-auto">
                <button type="button" class="btn btn-custom-orange shadow-sm d-inline-flex align-items-center justify-content-center w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#modalCreateCkOrder">
                    <i class="bi bi-plus-circle me-2"></i> Buat Pesanan CK
                </button>
            </div>
        </div>

        {{-- ALERT STOK KRITIS OUTLET BANNER (JIKA ADA BAHAN SETENGAH JADI DI BAWAH MINIMUM) --}}
        @if(!empty($outletSuggestionsSummary))
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border-left: 5px solid #f97316 !important;">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                                <i class="bi bi-shield-exclamation"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-1">
                                    Saran Restock Bahan Setengah Jadi di Outlet
                                </h6>
                                <p class="text-muted small mb-0">
                                    Terdapat stok Bahan Setengah Jadi yang berada di bawah batas minimum stock. Klik tombol outlet untuk langsung membuat order restock:
                                </p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($outletSuggestionsSummary as $sum)
                                <button type="button" class="btn btn-sm btn-outline-dark bg-white fw-bold shadow-sm d-inline-flex align-items-center gap-2 btn-quick-suggest-order"
                                        data-customer-id="{{ $sum['customer_id'] }}"
                                        data-customer-name="{{ $sum['customer_nama'] }}">
                                    <i class="bi bi-cart-plus-fill text-warning"></i>
                                    <span>{{ $sum['customer_nama'] }}</span>
                                    <span class="badge bg-danger text-white rounded-pill">{{ $sum['count'] }} item</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- SUMMARY CARDS --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-md-4">
                <div class="summary-card">
                    <span class="text-muted small d-block mb-1 fw-semibold">Total Order CK</span>
                    <h4 class="fw-bold text-dark mb-0">{{ number_format($totalPesanan) }}</h4>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <div class="summary-card">
                    <span class="text-muted small d-block mb-1 fw-semibold">Dalam Proses / Production</span>
                    <h4 class="fw-bold text-warning mb-0">{{ number_format($totalProses) }}</h4>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <div class="summary-card">
                    <span class="text-muted small d-block mb-1 fw-semibold">Selesai / Terkirim</span>
                    <h4 class="fw-bold text-success mb-0">{{ number_format($totalSelesai) }}</h4>
                </div>
            </div>
        </div>

        {{-- FILTER BAR CARD (SESUAI DESAIN LAMPIRAN USER) --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #ffffff; border: 1px solid #eae6e1 !important;">
            <div class="card-body p-3 p-md-4">
                <form method="GET" action="{{ route('ck-orders.index') }}" id="filterFormCk">
                    <div class="row g-3 align-items-end">
                        {{-- 1. Outlet Pemesan --}}
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-bold text-secondary mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="bi bi-shop text-primary"></i> Outlet Pemesan
                            </label>
                            <select name="customer_id" class="form-select form-select-sm py-2 px-3 rounded-3" style="border-color: #dcd3cb; font-size: 0.84rem;" onchange="this.form.submit()">
                                <option value="">-- Semua Outlet Pemesan --</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 2. Urutan (Sort) --}}
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-bold text-secondary mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="bi bi-arrow-down-up text-primary"></i> Urutan (Sort)
                            </label>
                            <select name="sort" class="form-select form-select-sm py-2 px-3 rounded-3" style="border-color: #dcd3cb; font-size: 0.84rem;" onchange="this.form.submit()">
                                <option value="latest" {{ request('sort', 'latest') == 'latest' ? 'selected' : '' }}>Terbaru (Default)</option>
                                <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Terlama</option>
                                <option value="code_asc" {{ request('sort') == 'code_asc' ? 'selected' : '' }}>Kode Order (A-Z)</option>
                                <option value="code_desc" {{ request('sort') == 'code_desc' ? 'selected' : '' }}>Kode Order (Z-A)</option>
                            </select>
                        </div>

                        {{-- 3. Tanggal Permintaan / WO --}}
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-bold text-secondary mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="bi bi-calendar3 text-primary"></i> Tanggal Permintaan / WO
                            </label>
                            <select name="tanggal_filter" id="tanggalFilterSelect" class="form-select form-select-sm py-2 px-3 rounded-3" style="border-color: #dcd3cb; font-size: 0.84rem;" onchange="handleTanggalFilterChange(this.value)">
                                <option value="semua" {{ request('tanggal_filter', 'semua') == 'semua' ? 'selected' : '' }}>Semua Tanggal</option>
                                <option value="hari_ini" {{ request('tanggal_filter') == 'hari_ini' ? 'selected' : '' }}>Hari Ini</option>
                                <option value="7_hari" {{ request('tanggal_filter') == '7_hari' ? 'selected' : '' }}>7 Hari Terakhir</option>
                                <option value="bulan_ini" {{ request('tanggal_filter') == 'bulan_ini' ? 'selected' : '' }}>Bulan Ini</option>
                                <option value="custom" {{ (request('tanggal_filter') == 'custom' || request('start_date')) ? 'selected' : '' }}>Custom Tanggal...</option>
                            </select>
                        </div>

                        {{-- 4. Cari Data & Filter Button --}}
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-bold text-secondary mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="bi bi-search text-primary"></i> Cari Data
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control py-2 px-3 border-end-0" style="border-color: #dcd3cb; border-top-left-radius: 8px; border-bottom-left-radius: 8px; font-size: 0.84rem;" placeholder="No. WO, Order, Menu..." value="{{ request('search') }}">
                                <button type="submit" class="btn text-white px-3 fw-bold d-flex align-items-center gap-1.5" style="background-color: #DE8958; border-color: #DE8958; border-top-right-radius: 8px; border-bottom-right-radius: 8px; font-size: 0.84rem;">
                                    <i class="bi bi-funnel-fill"></i> Filter
                                </button>
                            </div>
                        </div>

                        {{-- Input Rentang Tanggal jika Custom Tanggal Dipilih --}}
                        <div class="col-12 {{ (request('tanggal_filter') == 'custom' || request('start_date')) ? '' : 'd-none' }}" id="customDateRangeRow">
                            <div class="p-2.5 rounded-3 bg-light border d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.82rem;">
                                <span class="fw-semibold text-muted ms-1"><i class="bi bi-calendar-range me-1 text-primary"></i> Rentang Tanggal Custom:</span>
                                <input type="date" name="start_date" class="form-control form-control-sm w-auto rounded-2" value="{{ request('start_date') }}">
                                <span class="text-muted">s/d</span>
                                <input type="date" name="end_date" class="form-control form-control-sm w-auto rounded-2" value="{{ request('end_date') }}">
                                <button type="submit" class="btn btn-sm text-white py-1 px-3 rounded-2 fw-semibold" style="background-color: #DE8958;">Terapkan Tanggal</button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Status Filter Aktif & Reset --}}
                @if(request('customer_id') || (request('sort') && request('sort') != 'latest') || (request('tanggal_filter') && request('tanggal_filter') != 'semua') || request('search') || request('start_date'))
                    <div class="d-flex align-items-center gap-2 mt-3 pt-2 border-top flex-wrap" style="font-size: 0.78rem;">
                        <span class="text-muted fw-semibold">Filter Aktif:</span>
                        @if(request('customer_id'))
                            @php $selCust = $customers->firstWhere('id', request('customer_id')); @endphp
                            <span class="badge bg-light text-dark border"><i class="bi bi-shop me-1 text-primary"></i> {{ $selCust->nama ?? 'Outlet #'.request('customer_id') }}</span>
                        @endif
                        @if(request('sort') && request('sort') != 'latest')
                            <span class="badge bg-light text-dark border"><i class="bi bi-arrow-down-up me-1 text-primary"></i> Sort: {{ request('sort') }}</span>
                        @endif
                        @if(request('tanggal_filter') && request('tanggal_filter') != 'semua')
                            <span class="badge bg-light text-dark border"><i class="bi bi-calendar3 me-1 text-primary"></i> {{ ucfirst(str_replace('_', ' ', request('tanggal_filter'))) }}</span>
                        @endif
                        @if(request('search'))
                            <span class="badge bg-light text-dark border"><i class="bi bi-search me-1 text-primary"></i> "{{ request('search') }}"</span>
                        @endif
                        <a href="{{ route('ck-orders.index') }}" class="text-danger fw-bold ms-auto text-decoration-none">
                            <i class="bi bi-x-circle-fill me-1"></i> Reset Filter
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- TABLE CARD --}}
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom border-light d-flex justify-content-between align-items-center flex-row gap-2">
                <div class="d-flex align-items-center justify-content-between w-100 gap-2 flex-wrap">
                    <h6 class="fw-bold mb-0 text-dark text-nowrap">Daftar Central Kitchen Orders</h6>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-danger btn-sm d-none align-items-center gap-1 shadow-sm" id="btnBulkHapusCk" data-bs-toggle="modal" data-bs-target="#modalBulkHapusCk" style="border-radius: 8px; font-weight: 600; padding: 6px 14px; font-size: 0.8rem;">
                            <i class="bi bi-trash3"></i> Hapus Terpilih (<span id="countSelectedHapusCk">0</span>)
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm d-none align-items-center gap-1 shadow-sm" id="btnBulkBayarCk" data-bs-toggle="modal" data-bs-target="#modalBulkBayarCk" style="border-radius: 8px; font-weight: 600; padding: 6px 14px; font-size: 0.8rem;">
                            <i class="bi bi-wallet2"></i> Bayar Terpilih (<span id="countSelectedCk">0</span>)
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-custom-header">
                        <tr>
                            <th class="text-center" style="width: 40px;">
                                <input type="checkbox" id="checkAllCk" class="form-check-input" title="Pilih Semua">
                            </th>
                            <th class="text-center" style="width: 45px;">NO</th>
                            <th class="text-nowrap" style="min-width: 145px;">KODE ORDER</th>
                            <th class="text-nowrap">OUTLET PEMESAN</th>
                            <th class="text-nowrap">DIVISI CK</th>
                            <th class="text-nowrap">TANGGAL ORDER</th>
                            <th class="text-nowrap">ESTIMASI KIRIM</th>
                            <th class="text-end text-nowrap">TOTAL HPP</th>
                            <th class="text-center text-nowrap">STATUS PRODUKSI</th>
                            <th class="text-center text-nowrap">STATUS BAYAR</th>
                            <th class="text-center text-nowrap" style="width: 125px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="table-custom-body">
                        @forelse($pesanan as $index => $p)
                            @php
                                // HPP dihitung dinamis via FifoService di controller
                                $totalNilaiItem = (float)($p->computed_hpp ?? $p->total_harga ?? $p->total_pesanan ?? 0);
                                $sudahBayarItem = isset($p->pembayaran) ? (float)$p->pembayaran->sum('jumlah_bayar') : 0;
                                $sisaTagihanItem = max(0, $totalNilaiItem - $sudahBayarItem);
                                $isLunasOrBatal = ($p->status_pembayaran == 'Lunas' || in_array(strtolower($p->status_pesanan ?? ''), ['batal', 'dibatalkan']));

                                $orderItemsList = $p->details->map(function($d) {
                                    return [
                                        'barang_id'   => $d->produk_id,
                                        'kode_barang' => $d->produk->kode_barang ?? '-',
                                        'nama_barang' => $d->produk->nama ?? 'N/A',
                                        'qty'         => (float)$d->qty,
                                        'satuan'      => $d->produk->satuan ?? '',
                                        'harga'       => (float)($d->harga ?? 0),
                                        'subtotal'    => (float)($d->subtotal ?? 0),
                                    ];
                                })->values();
                            @endphp
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input check-ck-order" 
                                           value="{{ $p->id }}" 
                                           data-kode="{{ $p->kode_pesanan }}" 
                                           data-customer="{{ $p->customer->nama ?? '-' }}" 
                                           data-tanggal="{{ date('d M Y', strtotime($p->tanggal)) }}"
                                           data-status-produksi="{{ ucfirst($p->status_pesanan) }}"
                                           data-total="{{ $totalNilaiItem }}" 
                                           data-sisa="{{ $sisaTagihanItem }}"
                                           data-items="{{ json_encode($orderItemsList) }}"
                                           data-lunas="{{ $isLunasOrBatal ? '1' : '0' }}">
                                </td>
                                <td class="text-center fw-semibold text-muted">{{ $pesanan->firstItem() + $index }}</td>
                                <td class="fw-bold text-dark text-nowrap" style="font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 0.82rem; letter-spacing: -0.2px;">{{ $p->kode_pesanan }}</td>
                                <td class="text-nowrap">
                                    <span class="badge bg-light text-dark border">{{ $p->customer->nama ?? '-' }}</span>
                                </td>
                                <td class="text-nowrap">
                                    @if($p->divisi)
                                        <span class="badge rounded-pill" style="background:#ede9fe;color:#6d28d9;font-size:0.72rem;font-weight:600;">
                                             <i class="bi bi-layers-half me-1"></i>{{ $p->divisi->nama }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ date('d M Y', strtotime($p->tanggal)) }}</td>
                                <td class="text-nowrap">
                                    <span class="fw-medium {{ strtotime($p->estimasi_kirim) < strtotime(date('Y-m-d')) ? 'text-danger' : 'text-dark' }}">
                                        {{ date('d M Y', strtotime($p->estimasi_kirim)) }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-dark text-nowrap">
                                    Rp {{ number_format($totalNilaiItem, 0, ',', '.') }}
                                </td>
                                <td class="text-center text-nowrap">
                                    @php
                                        $statusClass = 'badge-status-pending';
                                        if (in_array(strtolower($p->status_pesanan), ['proses', 'diproses', 'ready', 'siap kirim'])) {
                                            $statusClass = 'badge-status-proses';
                                        } elseif (strtolower($p->status_pesanan) == 'selesai') {
                                            $statusClass = 'badge-status-selesai';
                                        } elseif (strtolower($p->status_pesanan) == 'dibatalkan') {
                                            $statusClass = 'badge-status-batal';
                                        }
                                    @endphp
                                    <span class="badge-subtle {{ $statusClass }}">
                                        {{ ucfirst($p->status_pesanan) }}
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($p->status_pembayaran == 'Lunas')
                                        <span class="badge-subtle badge-status-selesai">Lunas</span>
                                    @elseif($p->status_pembayaran == 'DP')
                                        <span class="badge-subtle badge-status-pending">DP</span>
                                    @else
                                        <span class="badge-subtle badge-status-batal">Belum Bayar</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="action-btn-group">
                                        {{-- 1. Tombol Detail --}}
                                        <button type="button" class="btn-action-base btn-action-eye" data-bs-toggle="modal" data-bs-target="#modalDetailCkOrder{{ $p->id }}" title="Lihat Detail Pesanan">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        {{-- 2. Tombol Cetak PDF --}}
                                        <a href="{{ route('ck-orders.cetak-pdf', $p->id) }}" target="_blank" class="btn-action-base btn-action-pdf" title="Cetak PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>

                                        {{-- 3. Dropdown Menu Opsi (Edit, Hapus, Bayar, Status WO) --}}
                                        <div class="dropdown">
                                            <button class="btn-action-base btn-action-more" type="button" data-bs-toggle="dropdown" data-bs-strategy="fixed" data-bs-boundary="viewport" aria-expanded="false" title="Menu Opsi">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-actions">
                                                @if(!$p->wo_status)
                                                    <li>
                                                        <a class="dropdown-item text-dark" href="{{ route('ck-orders.edit', $p->id) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}">
                                                            <i class="bi bi-pencil-square text-warning"></i> Edit Pesanan
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <span class="dropdown-item disabled text-muted py-2" title="Terkunci: sudah masuk Work Order">
                                                            <i class="bi bi-lock text-secondary"></i>
                                                            <span>
                                                                Edit Terkunci
                                                                <small class="d-block text-muted" style="font-size: 0.68rem;">WO: {{ ucfirst($p->wo_status) }}</small>
                                                            </span>
                                                        </span>
                                                    </li>
                                                @endif

                                                @if(isset($p->customer) && !str_contains(strtolower($p->customer->nama), 'gaharu'))
                                                    <li>
                                                        <a class="dropdown-item text-success" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalBayarCk{{ $p->id }}">
                                                            <i class="bi bi-cash-stack"></i> Input Pembayaran
                                                        </a>
                                                    </li>
                                                @endif

                                                <li><hr class="dropdown-divider my-1"></li>

                                                @php
                                                    $isSuperAdmin = auth()->user() && auth()->user()->isSuperAdmin();
                                                    $isSent = $p->is_sent ?? false;
                                                @endphp

                                                @if(!$p->wo_status)
                                                    <li>
                                                        <form action="{{ route('ck-orders.destroy', $p->id) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan #{{ $p->kode_pesanan }}?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger w-100">
                                                                <i class="bi bi-trash"></i> Hapus Pesanan
                                                            </button>
                                                        </form>
                                                    </li>
                                                @elseif($isSuperAdmin && !$isSent)
                                                    <li>
                                                        <form action="{{ route('ck-orders.destroy', $p->id) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('PERHATIAN (Superadmin):\nApakah Anda yakin ingin menghapus Purchase Order #{{ $p->kode_pesanan }}?\n\nSemua relasi Work Order dan data produksi terkait yang belum terkirim akan dibatalkan/dihapus secara bersih.')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger w-100 fw-semibold">
                                                                <i class="bi bi-trash3-fill text-danger"></i> Hapus PO (Superadmin)
                                                            </button>
                                                        </form>
                                                    </li>
                                                @else
                                                    <li>
                                                        <span class="dropdown-item disabled text-muted py-2" title="{{ $isSent ? 'Terkunci: pesanan sudah dikirim' : 'Terkunci: sudah masuk Work Order' }}">
                                                            <i class="bi bi-lock text-secondary"></i>
                                                            <span>
                                                                Hapus Terkunci
                                                                <small class="d-block text-muted" style="font-size: 0.68rem;">{{ $isSent ? 'Sudah Terkirim' : 'WO aktif' }}</small>
                                                            </span>
                                                        </span>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>

                                    {{-- MODAL BAYAR CK (jika customer non-Gaharu) --}}
                                    @if(isset($p->customer) && !str_contains(strtolower($p->customer->nama), 'gaharu'))
                                    <div class="modal fade text-start" id="modalBayarCk{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form action="{{ route('ck-orders.bayar', $p->id) }}" method="POST" class="w-100" enctype="multipart/form-data">
                                                @csrf
                                                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                    <div class="modal-header text-white border-0 p-4" style="background-color: #715745;">
                                                        <h5 class="modal-title fw-bold d-flex align-items-center gap-2"><i class="bi bi-shield-check"></i> Form Input Pembayaran &amp; Upload Bukti</h5>
                                                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4 bg-white">
                                                        @php
                                                            $totalNilai = $p->total_harga ?? $p->total_pesanan ?? 0;
                                                            $sudahDibayar = isset($p->pembayaran) ? $p->pembayaran->sum('jumlah_bayar') : 0;
                                                            $sisaTagihan = max(0, $totalNilai - $sudahDibayar);
                                                        @endphp

                                                        <div class="p-3 rounded-3 mb-4" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                                            <span class="text-muted d-block small mb-1">Invoice / Pesanan: <strong class="text-dark">#{{ $p->kode_pesanan }}</strong></span>
                                                            <span class="text-muted d-block small mb-1">Pelanggan: <strong class="text-dark">{{ $p->customer->nama }}</strong></span>
                                                            <span class="text-muted d-block small">Total Tagihan:</span>
                                                            <h3 class="fw-bold text-dark mb-2">Rp {{ number_format($totalNilai, 0, ',', '.') }}</h3>
                                                            <div class="text-muted small">Sisa Tagihan: <strong class="text-success">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</strong></div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Jumlah Bayar (Rp)</label>
                                                            <div class="input-group">
                                                                <span class="input-group-text bg-light border-end-0 fw-semibold text-muted">Rp</span>
                                                                <input type="number" name="jumlah_bayar" class="form-control border-start-0" min="1" placeholder="Masukkan nominal pembayaran" required style="outline: none; box-shadow: none;">
                                                            </div>
                                                        </div>

                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label fw-semibold small text-secondary">Tanggal Bayar</label>
                                                                <input type="date" name="tanggal_bayar" class="form-control" value="{{ date('Y-m-d') }}" required>
                                                                <div class="d-flex gap-1 flex-wrap mt-1">
                                                                    <button type="button" class="btn btn-xs btn-outline-primary btn-quick-akhir-bulan py-0 px-2" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'ini')">
                                                                        <i class="bi bi-calendar-check me-1"></i> Akhir Bulan Ini
                                                                    </button>
                                                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'depan')">
                                                                        <i class="bi bi-calendar-plus me-1"></i> Akhir Bulan Depan
                                                                    </button>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label fw-semibold small text-secondary">Metode Pembayaran</label>
                                                                <select name="metode_pembayaran" class="form-select text-secondary" required onchange="handleMetodePembayaranChange(this)">
                                                                    <option value="Cash">Cash / Tunai</option>
                                                                    <option value="Transfer">Transfer Bank</option>
                                                                    <option value="QRIS">QRIS</option>
                                                                    <option value="COD">COD (Cash on Delivery)</option>
                                                                    <option value="Termin">Termin / Piutang</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Catatan Tambahan</label>
                                                            <textarea name="catatan" class="form-control" rows="2" placeholder="Nomor referensi, catatan pembayaran..."></textarea>
                                                        </div>

                                                        <div class="mb-0">
                                                            <label class="form-label fw-semibold small text-secondary">Upload Bukti Pembayaran <span class="text-muted">(bisa &gt;1 file)</span></label>
                                                            <input type="file" name="bukti_file[]" class="form-control" accept="image/*" multiple>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 p-4 pt-0 bg-white">
                                                        <button type="button" class="btn btn-light px-4 rounded-3 text-secondary" data-bs-dismiss="modal" style="font-size:0.85rem; font-weight:600;">Kembali</button>
                                                        <button type="submit" class="btn btn-custom-orange px-4 rounded-3 fw-semibold border-0" style="background-color: #715745; color: white;">Simpan Pembayaran</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- MODAL DETAIL PESANAN CK --}}
                                    <div class="modal fade text-start" id="modalDetailCkOrder{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                <div class="modal-header bg-dark text-white">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-receipt me-2"></i> Detail Pesanan CK: {{ $p->kode_pesanan }}
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3 p-md-4">
                                                    <div id="po-doc-container-{{ $p->id }}" class="p-3 p-md-4 bg-white rounded-3 border">
                                                         {{-- HEADER BLOCK - WARNA BIRU (PRODUKSI / CENTRAL KITCHEN) --}}
                                                         <div class="p-3 rounded-3 mb-3 text-white" style="background-color: #1d4ed8;">
                                                             <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                                 <div>
                                                                     <div class="fw-bold fs-5 text-uppercase" style="letter-spacing: 0.5px;">CV GAHARU AGUNG SEJAHTERA</div>
                                                                     <div class="small opacity-75">Central Kitchen Production &amp; Internal Order Management</div>
                                                                 </div>
                                                                 <div class="text-end">
                                                                     <div class="fw-bold fs-6 text-uppercase">PURCHASE ORDER CENTRAL KITCHEN</div>
                                                                     <div class="font-monospace fw-bold fs-5">#{{ $p->kode_pesanan }}</div>
                                                                 </div>
                                                             </div>
                                                         </div>

                                                         {{-- STANDAR INFO GRID METADATA --}}
                                                         <div class="table-responsive mb-3">
                                                             <table class="table table-bordered align-middle mb-0" style="font-size: 12px; background-color: #f8fafc;">
                                                                 <tbody>
                                                                     <tr>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="width: 18%; font-size: 11px;">Judul Dokumen</td>
                                                                         <td class="fw-bold text-dark" style="width: 32%;">PURCHASE ORDER CENTRAL KITCHEN</td>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="width: 18%; font-size: 11px;">Tanggal Order</td>
                                                                         <td class="fw-bold text-dark" style="width: 32%;">{{ \Carbon\Carbon::parse($p->tanggal)->format('d F Y') }}</td>
                                                                     </tr>
                                                                     <tr>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Outlet Pemesan</td>
                                                                         <td><strong class="text-primary fs-6">{{ $p->customer->nama ?? '-' }}</strong></td>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Gudang Sumber</td>
                                                                         <td><strong>{{ $p->divisi->nama ?? 'Gudang Central Kitchen' }}</strong> <span class="text-muted small">(Penyedia)</span></td>
                                                                     </tr>
                                                                     <tr>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Status Dokumen</td>
                                                                         <td>
                                                                             <span class="badge-subtle {{ $statusClass }} text-uppercase">
                                                                                 {{ $p->status_pesanan }}
                                                                             </span>
                                                                         </td>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Estimasi Kirim</td>
                                                                         <td><strong>{{ \Carbon\Carbon::parse($p->estimasi_kirim)->format('d F Y') }}</strong></td>
                                                                     </tr>
                                                                     @if(!empty($p->catatan))
                                                                     <tr>
                                                                         <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Catatan Order</td>
                                                                         <td colspan="3" class="text-dark fw-bold text-start" style="background-color: #fffbeb;">
                                                                             <i class="bi bi-sticky-fill text-warning me-1"></i> {{ $p->catatan }}
                                                                         </td>
                                                                     </tr>
                                                                     @endif
                                                                 </tbody>
                                                             </table>
                                                         </div>

                                                        <h6 class="fw-bold text-dark mb-2 small text-uppercase">Daftar Bahan Setengah Jadi / Barang</h6>
                                                        <div class="table-responsive mb-3">
                                                            <table class="table table-bordered align-middle text-center mb-0" style="font-size: 12px;">
                                                                <thead class="table-dark">
                                                                    <tr>
                                                                        <th style="width: 40px;">No</th>
                                                                        <th style="width: 110px;">Kode Item</th>
                                                                        <th class="text-start">Nama Bahan Setengah Jadi</th>
                                                                        <th style="width: 200px;">Konversi Resep / Batch</th>
                                                                        <th style="width: 140px;" class="text-end">Total Target Qty</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($p->details as $idx => $d)
                                                                        @php
                                                                            $resepObj = $d->produk->resepBtklBop ?? null;
                                                                            $outQty = floatval($resepObj->output_qty ?? 0);
                                                                            $outSatuan = $resepObj->satuan_output ?? ($d->produk->satuan ?? '');
                                                                            $resepText = '-';
                                                                            if ($outQty > 0) {
                                                                                $resepCount = $d->qty / $outQty;
                                                                                $resepCountFmt = (fmod($resepCount, 1) == 0) ? number_format($resepCount, 0) : number_format($resepCount, 2, ',', '.');
                                                                                $resepText = $resepCountFmt . ' Resep (@ ' . number_format($outQty, 0, ',', '.') . ' ' . $outSatuan . ')';
                                                                            }
                                                                        @endphp
                                                                        <tr>
                                                                            <td>{{ $idx + 1 }}</td>
                                                                            <td class="font-monospace fw-bold">{{ $d->produk->kode_barang ?? '-' }}</td>
                                                                            <td class="text-start fw-bold text-dark">
                                                                                {{ $d->produk->nama ?? 'N/A' }}
                                                                            </td>
                                                                            <td>
                                                                                @if($outQty > 0)
                                                                                    <span class="badge bg-warning-subtle text-dark border px-2 py-1">
                                                                                        <i class="bi bi-journal-bookmark me-1"></i>{{ $resepText }}
                                                                                    </span>
                                                                                @else
                                                                                    <span class="text-muted small">Standard (Non-Resep)</span>
                                                                                @endif
                                                                            </td>
                                                                            <td class="text-end fw-bold text-dark">
                                                                                {{ (fmod($d->qty, 1) == 0) ? number_format($d->qty, 0, ',', '.') : number_format($d->qty, 2, ',', '.') }} {{ $d->produk->satuan ?? '-' }}
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>

                                                        <div class="row text-center mt-4 pt-3 border-top" style="font-size: 11px;">
                                                            <div class="col-4">
                                                                <div class="text-muted">Pemesan (Outlet):</div>
                                                                <div style="height: 35px;"></div>
                                                                <div class="fw-bold text-dark">({{ $p->customer->nama ?? 'Kepala Outlet' }})</div>
                                                            </div>
                                                            <div class="col-4">
                                                                <div class="text-muted">Central Kitchen:</div>
                                                                <div style="height: 35px;"></div>
                                                                <div class="fw-bold text-dark">( Dapur Pusat CV Gaharu )</div>
                                                            </div>
                                                            <div class="col-4">
                                                                <div class="text-muted">Gudang &amp; Logistik:</div>
                                                                <div style="height: 35px;"></div>
                                                                <div class="fw-bold text-dark">( Tim Warehouse CK )</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light py-2 justify-content-between flex-wrap gap-2">
                                                    <div class="d-flex gap-2 flex-wrap">
                                                        <button type="button" class="btn btn-success btn-sm px-3 fw-bold" onclick="downloadCkOrderJpg({{ $p->id }}, '{{ $p->kode_pesanan }}')">
                                                            <i class="bi bi-file-image me-1"></i> Download JPG
                                                        </button>
                                                        <a href="{{ route('ck-orders.cetak-pdf', $p->id) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3 fw-bold">
                                                            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                                                        </a>
                                                        @if(!$p->wo_status)
                                                            <a href="{{ route('ck-orders.edit', $p->id) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-warning btn-sm px-3 fw-bold text-dark">
                                                                <i class="bi bi-pencil-square me-1"></i> Edit Pesanan
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        @if(!$p->wo_status)
                                                            <form action="{{ route('ck-orders.destroy', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan #{{ $p->kode_pesanan }}?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-outline-danger btn-sm px-3 fw-bold">
                                                                    <i class="bi bi-trash me-1"></i> Hapus Pesanan
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada data Central Kitchen Orders.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pesanan->hasPages())
                <div class="card-footer bg-white py-3 border-top border-light">
                    {{ $pesanan->links() }}
                </div>
            @endif
        </div>

        {{-- MODAL HAPUS MASSAL CKO --}}
        <div class="modal fade text-start" id="modalBulkHapusCk" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('ck-orders.hapus-massal') }}" method="POST" id="formBulkHapusCk" class="w-100">
                    @csrf
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="modal-header bg-danger text-white border-0 p-3 px-4">
                            <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0">
                                <i class="bi bi-trash3-fill"></i> Hapus CKO Terpilih
                            </h5>
                            <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 bg-white">
                            <div class="alert alert-warning border-0 d-flex gap-2 align-items-start mb-3">
                                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0 mt-1"></i>
                                <div class="small">
                                    Apakah Anda yakin ingin menghapus <strong id="bulkHapusCountText">0</strong> pesanan Central Kitchen (CKO) yang dipilih?
                                    <br><small class="text-muted">Relasi Work Order, alokasi produksi, dan data pembayaran yang belum selesai akan dibersihkan secara aman.</small>
                                </div>
                            </div>

                            {{-- Container hidden inputs pesanan_ids --}}
                            <div id="bulkHapusHiddenInputs"></div>

                            {{-- Daftar Kode Order Terpilih --}}
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Daftar CKO yang akan dihapus:</label>
                                <div id="bulkHapusOrdersList" class="p-2 border rounded-3 bg-light font-monospace small" style="max-height: 160px; overflow-y: auto;">
                                    <!-- Diisi via Javascript -->
                                </div>
                            </div>

                            <div class="form-check p-3 bg-light rounded-3 border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="confirmBulkHapusCheck" required>
                                <label class="form-check-label small fw-semibold text-dark" for="confirmBulkHapusCheck">
                                    Saya yakin dan mengonfirmasi penghapusan seluruh CKO yang dipilih di atas.
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-secondary px-4 rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger px-4 rounded-3 fw-bold d-inline-flex align-items-center gap-1 shadow-sm">
                                <i class="bi bi-trash3-fill me-1"></i> Ya, Hapus Sekarang
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL BAYAR MASSAL CK --}}
        <div class="modal fade text-start" id="modalBulkBayarCk" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                <form action="{{ route('ck-orders.pembayaran-massal') }}" method="POST" enctype="multipart/form-data" class="w-100">
                    @csrf
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="modal-header text-white border-0 p-3 px-4" style="background-color: #715745;">
                            <div>
                                <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0">
                                    <i class="bi bi-wallet2"></i> Pelunasan Central Kitchen Order (Outlet KeJingga)
                                </h5>
                                <small class="text-white-50">Pelunasan multi-nota CKO beserta rincian akumulasi barang yang diminta</small>
                            </div>
                            <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-3 p-md-4 bg-white">
                            {{-- BANNER RINGKASAN --}}
                            <div class="p-3 rounded-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 20px;">
                                        <i class="bi bi-receipt-cutoff"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <span id="bulkSelectedCountCk">0</span> Nota CKO Terpilih
                                        </div>
                                        <div class="text-muted small">
                                            Total <span id="bulkTotalItemsSummary" class="fw-semibold text-dark">0 Jenis Barang</span> (<span id="bulkTotalQtySummary" class="fw-semibold text-dark">0</span> total kuantitas)
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block">Total Pelunasan HPP:</span>
                                    <h4 class="fw-bold text-success mb-0" id="bulkTotalBayarDisplayCk">Rp 0</h4>
                                </div>
                            </div>

                            <div id="bulkCkHiddenInputs"></div>

                            {{-- NAV TABS: RINCIAN NOTA vs REKAP BARANG --}}
                            <ul class="nav nav-tabs nav-fill mb-3" id="bulkCkTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold py-2" id="tab-orders-link" data-bs-toggle="tab" data-bs-target="#tab-orders-content" type="button" role="tab" aria-selected="true">
                                        <i class="bi bi-receipt me-1"></i> 1. Rincian Nota CKO &amp; Harga (<span id="bulkTabOrderCount">0</span>)
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold py-2" id="tab-items-link" data-bs-toggle="tab" data-bs-target="#tab-items-content" type="button" role="tab" aria-selected="false">
                                        <i class="bi bi-boxes me-1"></i> 2. Total Barang yang Diminta (<span id="bulkTabItemCount">0</span> Jenis)
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content mb-4" id="bulkCkTabContent">
                                {{-- TAB 1: TABEL DAFTAR CKO TERPILIH --}}
                                <div class="tab-pane fade show active" id="tab-orders-content" role="tabpanel">
                                    <div class="table-responsive rounded-3 border" style="max-height: 260px; overflow-y: auto;">
                                        <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: 12px;">
                                            <thead class="table-light text-secondary sticky-top">
                                                <tr>
                                                    <th width="40">No</th>
                                                    <th class="text-start">Kode Order</th>
                                                    <th>Tanggal Order</th>
                                                    <th>Outlet Pemesan</th>
                                                    <th>Status Produksi</th>
                                                    <th class="text-end" width="130">Total HPP</th>
                                                    <th class="text-end" width="140">Sisa Pelunasan</th>
                                                </tr>
                                            </thead>
                                            <tbody id="bulkCkTableBody">
                                            </tbody>
                                            <tfoot class="table-light fw-bold sticky-bottom">
                                                <tr>
                                                    <td colspan="5" class="text-end text-uppercase">Total Keseluruhan Pelunasan:</td>
                                                    <td class="text-end" id="bulkTfootTotalHpp">Rp 0</td>
                                                    <td class="text-end text-success fs-6" id="bulkTfootTotalSisa">Rp 0</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>

                                {{-- TAB 2: TABEL REKAPITULASI TOTAL BARANG YANG DIMINTA --}}
                                <div class="tab-pane fade" id="tab-items-content" role="tabpanel">
                                    <div class="table-responsive rounded-3 border" style="max-height: 260px; overflow-y: auto;">
                                        <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: 12px;">
                                            <thead class="table-light text-secondary sticky-top">
                                                <tr>
                                                    <th width="40">No</th>
                                                    <th width="110">Kode Barang</th>
                                                    <th class="text-start">Nama Bahan Setengah Jadi / Barang</th>
                                                    <th width="80">Satuan</th>
                                                    <th width="130" class="text-end">Total Qty Diminta</th>
                                                    <th class="text-start" width="220">Rincian per Nota CKO</th>
                                                    <th width="120" class="text-end">Subtotal HPP</th>
                                                </tr>
                                            </thead>
                                            <tbody id="bulkCkItemsTableBody">
                                            </tbody>
                                            <tfoot class="table-light fw-bold sticky-bottom">
                                                <tr>
                                                    <td colspan="4" class="text-end text-uppercase">Total Akumulasi Barang:</td>
                                                    <td class="text-end text-primary" id="bulkTfootTotalQty">0</td>
                                                    <td class="text-start text-muted small"><span id="bulkTfootItemTypes">0</span> jenis barang</td>
                                                    <td class="text-end text-success" id="bulkTfootTotalItemHpp">Rp 0</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {{-- SEKSI FORM PEMBAYARAN --}}
                            <div class="card border rounded-3 p-3 bg-light">
                                <h6 class="fw-bold text-dark small text-uppercase mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-credit-card"></i> Form Pelunasan Pembayaran
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-secondary">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_bayar" class="form-control rounded-3" value="{{ date('Y-m-d') }}" required>
                                        <div class="d-flex gap-1 flex-wrap mt-1">
                                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'ini')">
                                                <i class="bi bi-calendar-check me-1"></i> Akhir Bulan Ini
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'depan')">
                                                <i class="bi bi-calendar-plus me-1"></i> Akhir Bulan Depan
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-secondary">Metode Pembayaran <span class="text-danger">*</span></label>
                                        <select name="metode_pembayaran" class="form-select rounded-3 text-secondary" required>
                                            <option value="Transfer">Transfer Bank</option>
                                            <option value="Cash">Cash / Tunai</option>
                                            <option value="QRIS">QRIS</option>
                                            <option value="Termin">Termin / Piutang</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-secondary">Catatan Pembayaran</label>
                                        <textarea name="catatan" class="form-control rounded-3" rows="2" placeholder="Contoh: Pelunasan biaya HPP CK KeJingga periode akhir bulan..."></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-secondary">Upload Bukti Pembayaran <span class="text-muted">(bisa &gt;1 gambar)</span></label>
                                        <input type="file" name="bukti_file[]" class="form-control rounded-3" accept="image/*" multiple>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-secondary px-4 rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success px-4 rounded-3 fw-bold d-inline-flex align-items-center gap-1 shadow-sm">
                                <i class="bi bi-check-circle-fill"></i> Proses Pelunasan (<span id="bulkSubmitTotalText">Rp 0</span>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL BUAT PESANAN CK BARU --}}
    <div class="modal fade text-start" id="modalCreateCkOrder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-custom-orange text-white" style="background-color: #db7946;">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i> Buat Central Kitchen Order Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form action="{{ route('ck-orders.store') }}" method="POST" id="modal-form-ck-order">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label class="form-label fw-bold small text-secondary">Outlet Pemesan <span class="text-danger">*</span></label>
                                <select name="customer_id" id="modal-select-customer" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Outlet Pemesan --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" data-gudang-id="{{ $c->gudang_id ?? '' }}">
                                            {{ $c->nama }} ({{ $c->gudang_nama ?? $c->nama }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-secondary">Tanggal Order <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control rounded-3" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-secondary">Estimasi Kirim <span class="text-danger">*</span></label>
                                <input type="date" name="estimasi_kirim" class="form-control rounded-3" value="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold small text-secondary">Catatan Permintaan (Opsional)</label>
                                <textarea name="catatan" class="form-control rounded-3" rows="2" placeholder="Catatan khusus untuk tim produksi (cth: jangan terlalu manis, request batch baru, kirim pagi, dsb)..."></textarea>
                            </div>
                            <input type="hidden" name="divisi_id" value="1">
                        </div>

                        {{-- SUGGESTION RESTOCK BOX --}}
                        <div id="modal-suggestion-box" class="mb-4 p-3 rounded-3 border bg-light" style="display: none; border-left: 4px solid #f59e0b !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div>
                                    <strong class="text-dark small d-flex align-items-center">
                                        <i class="bi bi-lightbulb-fill text-warning fs-6 me-2"></i>
                                        Saran Restock Bahan Setengah Jadi (<span id="modal-suggest-outlet-name"></span>)
                                    </strong>
                                    <span class="text-muted small" style="font-size: 0.75rem;">Item di bawah batas minimum stock gudang outlet</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold shadow-sm" id="modal-btn-apply-all-suggestions">
                                    <i class="bi bi-plus-circle-fill me-1"></i> Gunakan Semua Saran Restock
                                </button>
                            </div>
                            <div id="modal-suggestion-list" class="d-flex flex-wrap gap-2 pt-1">
                                <!-- Dynamic suggestion pills -->
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0 small text-uppercase">Daftar Barang / Item Pesanan</h6>
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-bordered align-middle text-center mb-0" id="modal-table-items">
                                <thead class="bg-light font-weight-bold">
                                    <tr>
                                        <th class="text-start" style="min-width: 220px; width: 32%;">Nama Bahan</th>
                                        <th style="min-width: 80px; width: 15%;">Qty</th>
                                        <th style="min-width: 135px; width: 20%;">Satuan</th>
                                        <th style="min-width: 140px; width: 28%;">Total Qty (Konversi)</th>
                                        <th style="min-width: 55px; width: 5%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-item-rows">
                                    <tr>
                                        <td class="text-start">
                                            <select name="produk_id[]" class="form-select form-select-sm modal-select-produk" required>
                                                <option value="">-- Cari / Pilih Barang BSJ --</option>
                                                @foreach($produk as $item)
                                                    @php
                                                        $outQty = floatval($item->resepBtklBop->output_qty ?? 0);
                                                        $outSatuan = $item->resepBtklBop->satuan_output ?? ($item->satuan ?? '');
                                                        $satuanKonversi = $item->satuan_pembelian ? strtoupper($item->satuan_pembelian) : '';
                                                        $konversiVal = floatval($item->konversi_pembelian ?? 1);
                                                    @endphp
                                                    <option value="{{ $item->id }}" 
                                                            data-satuan="{{ $item->satuan }}"
                                                            data-output-qty="{{ $outQty }}"
                                                            data-satuan-output="{{ $outSatuan }}"
                                                            data-satuan-konversi="{{ $satuanKonversi }}"
                                                            data-konversi="{{ $konversiVal }}">
                                                        {{ $item->kode_barang }} - {{ $item->nama }}
                                                        @if($satuanKonversi && $konversiVal > 1)
                                                            (1 {{ $satuanKonversi }} = {{ number_format($konversiVal, 0, ',', '.') }} {{ $item->satuan }})
                                                        @elseif($outQty > 0)
                                                            (1 Resep = {{ number_format($outQty, 0, ',', '.') }} {{ $outSatuan }})
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0.01" name="qty[]" class="form-control form-control-sm text-end modal-input-qty fw-bold" placeholder="0" required>
                                        </td>
                                        <td>
                                            <select name="order_mode[]" class="form-select form-select-sm modal-select-mode text-center fw-bold">
                                                <option value="resep">Resep</option>
                                                <option value="satuan">Satuan</option>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="modal-konversi-info small text-start p-1 px-2 bg-light rounded border">
                                                <span class="text-muted">-</span>
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-danger modal-btn-remove-row" disabled>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3" id="modal-btn-add-item">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-3">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-custom-orange px-4 fw-bold shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Pesanan CK
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function downloadCkOrderJpg(id, kode) {
            const el = document.getElementById('po-doc-container-' + id);
            if (!el) return;
            html2canvas(el, { scale: 2, useCORS: true, backgroundColor: '#ffffff' }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'PO-CentralKitchen-' + kode + '.jpg';
                link.href = canvas.toDataURL('image/jpeg', 0.95);
                link.click();
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const tableBody = document.getElementById('modal-item-rows');
            const btnAdd = document.getElementById('modal-btn-add-item');
            const customerSelect = document.getElementById('modal-select-customer');
            const suggestionBox = document.getElementById('modal-suggestion-box');
            const suggestionList = document.getElementById('modal-suggestion-list');
            const suggestionOutletName = document.getElementById('modal-suggest-outlet-name');
            const btnApplyAll = document.getElementById('modal-btn-apply-all-suggestions');

            let currentSuggestions = [];

            // TomSelect instances map
            const tomSelectInstances = new Map();

            function initTomSelectOnSelect(selectEl) {
                if (!selectEl) return null;
                if (tomSelectInstances.has(selectEl)) {
                    return tomSelectInstances.get(selectEl);
                }
                if (typeof TomSelect === 'undefined') return null;

                // Clean up TomSelect attributes if cloned from an existing row
                delete selectEl.tomselect;
                selectEl.classList.remove('tomselected', 'ts-hidden-accessible');
                selectEl.removeAttribute('id');
                selectEl.removeAttribute('tabindex');
                selectEl.removeAttribute('aria-hidden');
                selectEl.style.display = '';

                const ts = new TomSelect(selectEl, {
                    create: false,
                    placeholder: '-- Cari / Pilih Barang BSJ --',
                    allowEmptyOption: true,
                    dropdownParent: 'body',
                    onChange: function() {
                        const row = selectEl.closest('tr');
                        updateModeOptions(row);
                        updateKonversi(row);
                    }
                });
                tomSelectInstances.set(selectEl, ts);
                return ts;
            }

            function updateModeOptions(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk');
                const modeEl = row.querySelector('.modal-select-mode');
                if (!selectEl || !modeEl) return;

                const selected = selectEl.options[selectEl.selectedIndex];
                const satuanUtama = (selected && selectEl.value) ? (selected.getAttribute('data-satuan') || 'Satuan') : 'Satuan';
                const outputQty = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-output-qty') || 0) : 0;
                const satuanKonversi = (selected && selectEl.value) ? (selected.getAttribute('data-satuan-konversi') || '') : '';
                const konversiVal = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-konversi') || 1) : 1;

                const currentVal = modeEl.value;
                modeEl.innerHTML = '';

                // Opsi Satuan Konversi / Pack / Porsi jika ada
                if (satuanKonversi && konversiVal > 1) {
                    const optKonversi = new Option(satuanKonversi + ' (' + konversiVal.toLocaleString('id-ID') + ' ' + satuanUtama + ')', 'konversi');
                    modeEl.add(optKonversi);
                }

                if (outputQty > 0) {
                    const optResep = new Option('Resep', 'resep');
                    modeEl.add(optResep);
                }

                const optSatuan = new Option(satuanUtama.toUpperCase(), 'satuan');
                modeEl.add(optSatuan);

                if (currentVal === 'konversi' && satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else if (currentVal === 'resep' && outputQty > 0) {
                    modeEl.value = 'resep';
                } else if (satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else {
                    modeEl.value = 'satuan';
                }
            }

            function updateKonversi(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk');
                const modeEl = row.querySelector('.modal-select-mode');
                const qtyEl = row.querySelector('.modal-input-qty');
                const infoEl = row.querySelector('.modal-konversi-info');

                if (!selectEl || !modeEl || !qtyEl || !infoEl) return;

                const selected = selectEl.options[selectEl.selectedIndex];
                if (!selected || !selectEl.value) {
                    infoEl.innerHTML = '<span class="text-muted">-</span>';
                    return;
                }

                const outputQty = parseFloat(selected.getAttribute('data-output-qty') || 0);
                const outputSatuan = selected.getAttribute('data-satuan-output') || '';
                const satuanUtama = selected.getAttribute('data-satuan') || '';
                const satuanKonversi = selected.getAttribute('data-satuan-konversi') || '';
                const konversiVal = parseFloat(selected.getAttribute('data-konversi') || 1);
                const mode = modeEl.value;
                const qtyInput = parseFloat(qtyEl.value || 0);

                if (mode === 'konversi' && konversiVal > 1) {
                    const totalGramasi = qtyInput > 0 ? (qtyInput * konversiVal) : 0;
                    infoEl.innerHTML = `
                        <div class="fw-bold text-primary" style="font-size: 0.85rem;">${totalGramasi.toLocaleString('id-ID')} ${satuanUtama}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">(1 ${satuanKonversi} = ${konversiVal.toLocaleString('id-ID')} ${satuanUtama})</div>
                    `;
                } else if (mode === 'resep' && outputQty > 0) {
                    const totalTarget = qtyInput > 0 ? (qtyInput * outputQty) : 0;
                    infoEl.innerHTML = `
                        <div class="fw-bold text-success" style="font-size: 0.85rem;">${totalTarget.toLocaleString('id-ID')} ${outputSatuan}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">(1 Resep = ${outputQty.toLocaleString('id-ID')} ${outputSatuan})</div>
                    `;
                } else {
                    let helperText = '';
                    if (satuanKonversi && konversiVal > 1 && qtyInput > 0) {
                        const packEquivalent = qtyInput / konversiVal;
                        const packFmt = (packEquivalent % 1 === 0) ? packEquivalent.toFixed(0) : packEquivalent.toFixed(2);
                        helperText = `<div class="text-primary" style="font-size: 0.72rem;">(= ${packFmt} ${satuanKonversi})</div>`;
                    } else if (outputQty > 0 && qtyInput > 0) {
                        const resepEquivalent = qtyInput / outputQty;
                        const resepFmt = (resepEquivalent % 1 === 0) ? resepEquivalent.toFixed(0) : resepEquivalent.toFixed(2);
                        helperText = `<div class="text-primary" style="font-size: 0.72rem;">(= ${resepFmt} Resep)</div>`;
                    }
                    infoEl.innerHTML = `
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">${qtyInput.toLocaleString('id-ID')} ${satuanUtama || '-'}</div>
                        ${helperText}
                    `;
                }
            }

            // Delegasi Event untuk Hapus Baris & Update Dynamic Info
            tableBody.addEventListener('click', function(e) {
                const btnRemove = e.target.closest('.modal-btn-remove-row');
                if (btnRemove && !btnRemove.disabled) {
                    const row = btnRemove.closest('tr');
                    if (row) {
                        const selectEl = row.querySelector('.modal-select-produk');
                        if (selectEl && tomSelectInstances.has(selectEl)) {
                            tomSelectInstances.get(selectEl).destroy();
                            tomSelectInstances.delete(selectEl);
                        }
                        row.remove();
                        checkRows();
                    }
                }
            });

            tableBody.addEventListener('change', function(e) {
                if (e.target.classList.contains('modal-select-produk') || e.target.classList.contains('modal-select-mode')) {
                    updateKonversi(e.target.closest('tr'));
                }
            });

            tableBody.addEventListener('input', function(e) {
                if (e.target.classList.contains('modal-input-qty')) {
                    updateKonversi(e.target.closest('tr'));
                }
            });

            function checkRows() {
                const rows = tableBody.querySelectorAll('tr');
                rows.forEach(r => {
                    const btnRemove = r.querySelector('.modal-btn-remove-row');
                    if (btnRemove) {
                        btnRemove.disabled = (rows.length === 1);
                    }
                });
            }

            // Tambah baris item baru
            function addItemRow(produkId = '', qty = '', satuan = '') {
                const rows = tableBody.querySelectorAll('tr');
                let targetRow = null;

                if (rows.length === 1) {
                    const firstSelect = rows[0].querySelector('.modal-select-produk');
                    const firstQty = rows[0].querySelector('.modal-input-qty');
                    if (!firstSelect.value && !firstQty.value) {
                        targetRow = rows[0];
                    }
                }

                if (!targetRow) {
                    const firstRow = rows[0];
                    targetRow = firstRow.cloneNode(true);
                    
                    // Cleanup TomSelect artifacts if cloned
                    const tsWrapper = targetRow.querySelector('.ts-wrapper');
                    if (tsWrapper) tsWrapper.remove();
                    const oldSelect = targetRow.querySelector('select.modal-select-produk');
                    if (oldSelect) {
                        delete oldSelect.tomselect;
                        oldSelect.classList.remove('tomselected', 'ts-hidden-accessible');
                        oldSelect.removeAttribute('id');
                        oldSelect.removeAttribute('tabindex');
                        oldSelect.removeAttribute('aria-hidden');
                        oldSelect.style.display = '';
                        oldSelect.value = '';
                    }

                    targetRow.querySelector('.modal-btn-remove-row').removeAttribute('disabled');
                    
                    // Reset values for the new row
                    const modeSelect = targetRow.querySelector('.modal-select-mode');
                    if (modeSelect) modeSelect.value = 'resep';
                    const qtyInput = targetRow.querySelector('.modal-input-qty');
                    if (qtyInput) qtyInput.value = '';
                    const infoBox = targetRow.querySelector('.modal-konversi-info');
                    if (infoBox) infoBox.innerHTML = '<span class="text-muted">-</span>';

                    tableBody.appendChild(targetRow);
                }

                const select = targetRow.querySelector('.modal-select-produk');
                const inputQty = targetRow.querySelector('.modal-input-qty');

                if (inputQty && qty !== '') {
                    inputQty.value = qty;
                }

                const ts = initTomSelectOnSelect(select);
                if (ts) {
                    if (produkId) {
                        ts.setValue(produkId);
                    } else {
                        ts.setValue('', true);
                    }
                } else if (select) {
                    select.value = produkId || '';
                }
                updateModeOptions(targetRow);
                updateKonversi(targetRow);

                checkRows();
                return targetRow;
            }

            // Init TomSelect di baris pertama
            document.querySelectorAll('.modal-select-produk').forEach(select => {
                initTomSelectOnSelect(select);
            });

            // Fetch suggestions saat customer dipilih
            function fetchSuggestions(customerId, autoApply = false) {
                if (!customerId) {
                    suggestionBox.style.display = 'none';
                    suggestionList.innerHTML = '';
                    currentSuggestions = [];
                    return;
                }

                fetch("{{ route('ck-orders.suggestions') }}?customer_id=" + customerId)
                    .then(res => res.json())
                    .then(data => {
                        currentSuggestions = data.suggestions || [];
                        suggestionOutletName.innerText = data.outlet_name || '';

                        if (currentSuggestions.length > 0) {
                            suggestionBox.style.display = 'block';
                            suggestionList.innerHTML = '';

                            currentSuggestions.forEach(item => {
                                const pill = document.createElement('div');
                                pill.className = 'badge bg-white text-dark border p-2 d-flex align-items-center gap-2 shadow-sm rounded-3';
                                pill.innerHTML = `
                                    <div class="text-start">
                                        <div class="fw-bold">${item.nama}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            Stok: <span class="text-danger fw-bold">${item.current_stock}</span> / Min: <span class="fw-bold">${item.min_stock}</span> ${item.satuan}
                                            <span class="text-success fw-bold ms-1">(Saran: ${item.suggested_qty} ${item.satuan})</span>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold btn-add-single-suggest py-1 px-2" style="font-size: 0.75rem;" title="Tambah item ini">
                                        <i class="bi bi-plus-circle-fill"></i> Tambah
                                    </button>
                                `;

                                pill.querySelector('.btn-add-single-suggest').addEventListener('click', function() {
                                    addItemRow(item.barang_id, item.suggested_qty, item.satuan);
                                    pill.classList.remove('bg-white');
                                    pill.classList.add('bg-warning-subtle');
                                    this.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                                    this.disabled = true;
                                });

                                suggestionList.appendChild(pill);
                            });

                            if (autoApply) {
                                applyAllSuggestions();
                            }
                        } else {
                            suggestionBox.style.display = 'none';
                            suggestionList.innerHTML = '';
                        }
                    })
                    .catch(() => {
                        suggestionBox.style.display = 'none';
                    });
            }

            function applyAllSuggestions() {
                if (!currentSuggestions.length) return;
                
                const rows = tableBody.querySelectorAll('tr');
                rows.forEach((r, idx) => {
                    if (idx > 0) r.remove();
                });
                const firstRow = tableBody.querySelector('tr');
                const firstSelect = firstRow.querySelector('.modal-select-produk');
                if (tomSelectInstances.has(firstSelect)) {
                    tomSelectInstances.get(firstSelect).setValue('');
                } else {
                    firstSelect.value = '';
                }
                firstRow.querySelector('.modal-input-qty').value = '';

                currentSuggestions.forEach(item => {
                    addItemRow(item.barang_id, item.suggested_qty, item.satuan);
                });

                suggestionList.querySelectorAll('.btn-add-single-suggest').forEach(btn => {
                    btn.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                    btn.disabled = true;
                });
            }

            customerSelect.addEventListener('change', function() {
                fetchSuggestions(this.value);
            });

            btnApplyAll.addEventListener('click', applyAllSuggestions);

            if (btnAdd) {
                btnAdd.addEventListener('click', function() {
                    addItemRow();
                });
            }

            // Handler tombol quick suggestion di banner atas
            document.querySelectorAll('.btn-quick-suggest-order').forEach(btn => {
                btn.addEventListener('click', function() {
                    const custId = this.getAttribute('data-customer-id');
                    customerSelect.value = custId;
                    const modalEl = document.getElementById('modalCreateCkOrder');
                    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modalInstance.show();
                    fetchSuggestions(custId, true);
                });
            });

            // Bulk Selection, Delete & Payment Logic for Central Kitchen
            var checkAllCk = document.getElementById('checkAllCk');
            var checkboxesCk = document.querySelectorAll('.check-ck-order');
            var btnBulkCk = document.getElementById('btnBulkBayarCk');
            var btnBulkHapusCk = document.getElementById('btnBulkHapusCk');
            var countBadgeCk = document.getElementById('countSelectedCk');
            var countBadgeHapusCk = document.getElementById('countSelectedHapusCk');

            function updateBulkCkState() {
                var selected = document.querySelectorAll('.check-ck-order:checked');
                var count = selected.length;
                if (countBadgeHapusCk) countBadgeHapusCk.textContent = count;
                if (countBadgeCk) countBadgeCk.textContent = count;

                if (count > 0) {
                    if (btnBulkHapusCk) {
                        btnBulkHapusCk.classList.remove('d-none');
                        btnBulkHapusCk.classList.add('d-inline-flex');
                    }
                    if (btnBulkCk) {
                        btnBulkCk.classList.remove('d-none');
                        btnBulkCk.classList.add('d-inline-flex');
                    }
                } else {
                    if (btnBulkHapusCk) {
                        btnBulkHapusCk.classList.add('d-none');
                        btnBulkHapusCk.classList.remove('d-inline-flex');
                    }
                    if (btnBulkCk) {
                        btnBulkCk.classList.add('d-none');
                        btnBulkCk.classList.remove('d-inline-flex');
                    }
                }

                if (checkAllCk) {
                    var enabledCount = document.querySelectorAll('.check-ck-order:not([disabled])').length;
                    checkAllCk.checked = (enabledCount > 0 && count === enabledCount);
                }
            }

            if (checkAllCk) {
                checkAllCk.addEventListener('change', function() {
                    var isChecked = this.checked;
                    checkboxesCk.forEach(function(cb) {
                        if (!cb.disabled) {
                            cb.checked = isChecked;
                        }
                    });
                    updateBulkCkState();
                });
            }

            checkboxesCk.forEach(function(cb) {
                cb.addEventListener('change', updateBulkCkState);
            });

            // Handler Modal Hapus Massal CKO
            var modalBulkHapusCk = document.getElementById('modalBulkHapusCk');
            if (modalBulkHapusCk) {
                modalBulkHapusCk.addEventListener('show.bs.modal', function() {
                    var selected = document.querySelectorAll('.check-ck-order:checked');
                    var containerInputs = document.getElementById('bulkHapusHiddenInputs');
                    var listContainer = document.getElementById('bulkHapusOrdersList');
                    var countText = document.getElementById('bulkHapusCountText');
                    var confirmCheck = document.getElementById('confirmBulkHapusCheck');

                    if (confirmCheck) confirmCheck.checked = false;
                    if (containerInputs) containerInputs.innerHTML = '';
                    if (listContainer) listContainer.innerHTML = '';
                    if (countText) countText.textContent = selected.length;

                    selected.forEach(function(cb, idx) {
                        var id = cb.value;
                        var kode = cb.getAttribute('data-kode');
                        var customer = cb.getAttribute('data-customer') || '-';
                        var tanggal = cb.getAttribute('data-tanggal') || '-';

                        if (containerInputs) {
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'pesanan_ids[]';
                            input.value = id;
                            containerInputs.appendChild(input);
                        }

                        if (listContainer) {
                            var itemDiv = document.createElement('div');
                            itemDiv.className = 'py-1 border-bottom border-light d-flex justify-content-between align-items-center';
                            itemDiv.innerHTML = `
                                <span><strong>${idx + 1}. #${kode}</strong> <span class="text-muted">(${customer})</span></span>
                                <span class="badge bg-secondary-subtle text-dark">${tanggal}</span>
                            `;
                            listContainer.appendChild(itemDiv);
                        }
                    });
                });
            }

            var modalBulkCk = document.getElementById('modalBulkBayarCk');
            if (modalBulkCk) {
                modalBulkCk.addEventListener('show.bs.modal', function() {
                    var selected = document.querySelectorAll('.check-ck-order:checked');
                    var containerInputs = document.getElementById('bulkCkHiddenInputs');
                    var tbodyOrders = document.getElementById('bulkCkTableBody');
                    var tbodyItems = document.getElementById('bulkCkItemsTableBody');
                    var countEl = document.getElementById('bulkSelectedCountCk');
                    var totalEl = document.getElementById('bulkTotalBayarDisplayCk');
                    var tabOrderCount = document.getElementById('bulkTabOrderCount');
                    var tabItemCount = document.getElementById('bulkTabItemCount');
                    var totalItemsSummary = document.getElementById('bulkTotalItemsSummary');
                    var totalQtySummary = document.getElementById('bulkTotalQtySummary');
                    var tfootTotalHpp = document.getElementById('bulkTfootTotalHpp');
                    var tfootTotalSisa = document.getElementById('bulkTfootTotalSisa');
                    var tfootTotalQty = document.getElementById('bulkTfootTotalQty');
                    var tfootItemTypes = document.getElementById('bulkTfootItemTypes');
                    var tfootTotalItemHpp = document.getElementById('bulkTfootTotalItemHpp');
                    var submitTotalText = document.getElementById('bulkSubmitTotalText');

                    containerInputs.innerHTML = '';
                    tbodyOrders.innerHTML = '';
                    tbodyItems.innerHTML = '';

                    var totalHppKeseluruhan = 0;
                    var totalSisaKeseluruhan = 0;
                    var aggregatedItems = {};
                    var totalQtyKeseluruhan = 0;
                    var totalItemHppKeseluruhan = 0;

                    selected.forEach(function(cb, index) {
                        var id = cb.value;
                        var kode = cb.getAttribute('data-kode');
                        var customer = cb.getAttribute('data-customer');
                        var tanggal = cb.getAttribute('data-tanggal') || '-';
                        var statusProduksi = cb.getAttribute('data-status-produksi') || 'Pending';
                        var totalHpp = parseFloat(cb.getAttribute('data-total')) || 0;
                        var sisa = parseFloat(cb.getAttribute('data-sisa')) || 0;
                        var items = [];
                        try {
                            items = JSON.parse(cb.getAttribute('data-items') || '[]');
                        } catch(e) {
                            items = [];
                        }

                        totalHppKeseluruhan += totalHpp;
                        totalSisaKeseluruhan += sisa;

                        // Hidden input for form submission
                        var hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'pesanan_ids[]';
                        hidden.value = id;
                        containerInputs.appendChild(hidden);

                        // Render Tab 1: Orders Row
                        var trOrder = document.createElement('tr');
                        trOrder.innerHTML = `
                            <td class="text-muted">${index + 1}</td>
                            <td class="text-start">
                                <span class="font-monospace fw-bold text-dark">#${kode}</span>
                            </td>
                            <td>${tanggal}</td>
                            <td><span class="badge bg-light text-dark border">${customer}</span></td>
                            <td><span class="badge bg-secondary-subtle text-dark">${statusProduksi}</span></td>
                            <td class="text-end fw-semibold">Rp ${totalHpp.toLocaleString('id-ID')}</td>
                            <td class="text-end text-success fw-bold">Rp ${sisa.toLocaleString('id-ID')}</td>
                        `;
                        tbodyOrders.appendChild(trOrder);

                        // Aggregate items for Tab 2
                        items.forEach(function(it) {
                            var key = it.barang_id || (it.kode_barang + '_' + it.nama_barang);
                            if (!aggregatedItems[key]) {
                                aggregatedItems[key] = {
                                    kode_barang: it.kode_barang || '-',
                                    nama_barang: it.nama_barang || 'N/A',
                                    satuan: it.satuan || '',
                                    total_qty: 0,
                                    total_subtotal: 0,
                                    orders: []
                                };
                            }
                            var q = parseFloat(it.qty) || 0;
                            var sub = parseFloat(it.subtotal) || 0;
                            aggregatedItems[key].total_qty += q;
                            aggregatedItems[key].total_subtotal += sub;
                            aggregatedItems[key].orders.push({
                                kode: kode,
                                qty: q,
                                satuan: it.satuan || ''
                            });

                            totalQtyKeseluruhan += q;
                            totalItemHppKeseluruhan += sub;
                        });
                    });

                    // Render Tab 2: Items Rows
                    var itemKeys = Object.keys(aggregatedItems);
                    var itemIndex = 1;
                    itemKeys.forEach(function(k) {
                        var it = aggregatedItems[k];
                        var formattedQty = (it.total_qty % 1 === 0) ? it.total_qty.toLocaleString('id-ID') : it.total_qty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        
                        var breakdownBadges = it.orders.map(function(o) {
                            var qFmt = (o.qty % 1 === 0) ? o.qty.toLocaleString('id-ID') : o.qty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            return `<span class="badge bg-white text-dark border me-1 mb-1 font-monospace" style="font-size: 11px;">#${o.kode}: <strong>${qFmt} ${o.satuan}</strong></span>`;
                        }).join('');

                        var trItem = document.createElement('tr');
                        trItem.innerHTML = `
                            <td class="text-muted">${itemIndex++}</td>
                            <td class="font-monospace fw-semibold text-secondary">${it.kode_barang}</td>
                            <td class="text-start fw-bold text-dark">${it.nama_barang}</td>
                            <td><span class="badge bg-light text-secondary border">${it.satuan}</span></td>
                            <td class="text-end fw-bold text-primary fs-6">${formattedQty} ${it.satuan}</td>
                            <td class="text-start">${breakdownBadges}</td>
                            <td class="text-end fw-semibold text-dark">${it.total_subtotal > 0 ? 'Rp ' + it.total_subtotal.toLocaleString('id-ID') : '-'}</td>
                        `;
                        tbodyItems.appendChild(trItem);
                    });

                    // Update Summaries & Displays
                    var totalQtyFmt = (totalQtyKeseluruhan % 1 === 0) ? totalQtyKeseluruhan.toLocaleString('id-ID') : totalQtyKeseluruhan.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    
                    if (countEl) countEl.textContent = selected.length;
                    if (tabOrderCount) tabOrderCount.textContent = selected.length;
                    if (tabItemCount) tabItemCount.textContent = itemKeys.length;
                    if (totalItemsSummary) totalItemsSummary.textContent = itemKeys.length + ' Jenis Barang';
                    if (totalQtySummary) totalQtySummary.textContent = totalQtyFmt;
                    if (totalEl) totalEl.textContent = 'Rp ' + totalSisaKeseluruhan.toLocaleString('id-ID');
                    
                    if (tfootTotalHpp) tfootTotalHpp.textContent = 'Rp ' + totalHppKeseluruhan.toLocaleString('id-ID');
                    if (tfootTotalSisa) tfootTotalSisa.textContent = 'Rp ' + totalSisaKeseluruhan.toLocaleString('id-ID');
                    if (tfootTotalQty) tfootTotalQty.textContent = totalQtyFmt;
                    if (tfootItemTypes) tfootItemTypes.textContent = itemKeys.length;
                    if (tfootTotalItemHpp) tfootTotalItemHpp.textContent = totalItemHppKeseluruhan > 0 ? 'Rp ' + totalItemHppKeseluruhan.toLocaleString('id-ID') : 'Rp ' + totalHppKeseluruhan.toLocaleString('id-ID');
                    if (submitTotalText) submitTotalText.textContent = 'Rp ' + totalSisaKeseluruhan.toLocaleString('id-ID');
                });
            }
        });

        function setTanggalAkhirBulan(btn, mode) {
            var container = btn.closest('.modal-body') || btn.closest('form');
            if (!container) return;
            var input = container.querySelector('input[name="tanggal_bayar"]');
            if (!input) return;

            var now = new Date();
            var year = now.getFullYear();
            var month = now.getMonth() + (mode === 'depan' ? 1 : 0);
            var lastDay = new Date(year, month + 1, 0);

            var yyyy = lastDay.getFullYear();
            var mm = String(lastDay.getMonth() + 1).padStart(2, '0');
            var dd = String(lastDay.getDate()).padStart(2, '0');
            input.value = yyyy + '-' + mm + '-' + dd;
        }

        function handleMetodePembayaranChange(selectEl) {
            var container = selectEl.closest('.modal-body') || selectEl.closest('form');
            var inputBayar = container ? container.querySelector('input[name="jumlah_bayar"]') : null;

            if (selectEl.value === 'Termin' || selectEl.value === 'COD') {
                if (inputBayar) {
                    inputBayar.min = "0";
                    inputBayar.required = false;
                    if (!inputBayar.value || inputBayar.value === "") {
                        inputBayar.value = "0";
                    }
                    inputBayar.placeholder = "0 (Termin / Piutang)";
                }

                if (selectEl.value === 'Termin') {
                    var btnQuick = container ? container.querySelector('.btn-quick-akhir-bulan') : null;
                    if (btnQuick) {
                        btnQuick.click();
                    } else {
                        setTanggalAkhirBulan(selectEl, 'ini');
                    }
                }
            } else {
                if (inputBayar) {
                    inputBayar.min = "1";
                    inputBayar.required = true;
                    if (inputBayar.value === "0") {
                        inputBayar.value = "";
                    }
                    inputBayar.placeholder = "Masukkan nominal pembayaran";
                }
            }
        }

        function handleTanggalFilterChange(val) {
            var row = document.getElementById('customDateRangeRow');
            if (val === 'custom') {
                if (row) row.classList.remove('d-none');
            } else {
                if (row) row.classList.add('d-none');
                var form = document.getElementById('filterFormCk');
                if (form) form.submit();
            }
        }
    </script>
</x-app-layout>
