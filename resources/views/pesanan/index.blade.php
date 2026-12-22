<x-app-layout>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <style>
        /* Select2 Bootstrap-5 adjustments inside Modal Create & Edit */
        #modalCreateColdOrder span.select2.select2-container,
        #modalEditColdOrder span.select2.select2-container {
            width: 100% !important;
            position: relative !important;
            top: auto !important;
            left: auto !important;
            display: block !important;
        }
        .select2-container {
            width: 100% !important;
        }
        .select2-container--bootstrap-5 {
            width: 100% !important;
        }
        .select2-container--bootstrap-5 .select2-selection {
            font-size: 0.84rem !important;
            min-height: 38px !important;
            height: 38px !important;
            padding: 0.35rem 0.65rem !important;
            border-radius: 0.375rem !important;
            border-color: #dee2e6 !important;
            display: flex !important;
            align-items: center !important;
            background-color: #ffffff !important;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            padding-left: 0 !important;
            line-height: 1.5 !important;
            color: #212529 !important;
            font-weight: 500;
        }
        .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: #db7946 !important;
            box-shadow: 0 0 0 0.2rem rgba(219, 121, 70, 0.25) !important;
        }
        .select2-dropdown {
            border-color: #db7946 !important;
            z-index: 1065 !important;
            font-size: 0.84rem !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.16) !important;
            border-radius: 6px !important;
            overflow: hidden;
            background-color: #ffffff !important;
        }

        /* Dropdown Customer di Modal Cold */
        .select2-dropdown-customer-cold {
            z-index: 99999 !important;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.22) !important;
            border-radius: 8px !important;
            border: 1.5px solid #db7946 !important;
            background-color: #ffffff !important;
        }

        /* Dropdown Produk Cold di Tabel Modal (Melayang Portal ke Body dengan Z-Index Tinggi & Scroll Bebas) */
        .cold-select-wrapper {
            position: relative !important;
            width: 100% !important;
        }

        .select2-dropdown-produk-cold {
            z-index: 99999 !important;
            min-width: 320px !important;
            max-width: 92vw !important;
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.25) !important;
            border-radius: 8px !important;
            border: 1.5px solid #db7946 !important;
            background-color: #ffffff !important;
        }

        /* Daftar hasil pencarian (tinggi leluasa, scroll internal lancar tanpa terpotong batas tabel/modal) */
        .select2-dropdown-produk-cold .select2-results__options {
            max-height: 280px !important;
            overflow-y: auto !important;
            padding: 4px 0 !important;
            -webkit-overflow-scrolling: touch;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option {
            padding: 6px 10px !important;
            border-bottom: 1px solid #f3f4f6;
            transition: background-color 0.1s ease;
            font-size: 0.82rem !important;
            line-height: 1.3 !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option:last-child {
            border-bottom: none !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option--highlighted {
            background-color: #db7946 !important;
            color: #ffffff !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option--highlighted .badge {
            background-color: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option--highlighted .text-dark,
        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option--highlighted .text-muted {
            color: #ffffff !important;
        }

        /* Compact search input */
        .select2-dropdown-produk-cold .select2-search--dropdown,
        .select2-dropdown-customer-cold .select2-search--dropdown {
            padding: 6px 8px !important;
            background-color: #fbf9f7;
            border-bottom: 1px solid #ede8e3;
        }
        .select2-dropdown-produk-cold .select2-search--dropdown .select2-search__field,
        .select2-dropdown-customer-cold .select2-search--dropdown .select2-search__field {
            height: 34px !important;
            min-height: 34px !important;
            padding: 4px 10px !important;
            border-radius: 5px !important;
            border: 1px solid #ced4da !important;
            font-size: 0.84rem !important;
            background-color: #ffffff !important;
            pointer-events: auto !important;
            user-select: text !important;
            -webkit-user-select: text !important;
        }
        .select2-dropdown-produk-cold .select2-search--dropdown .select2-search__field:focus,
        .select2-dropdown-customer-cold .select2-search--dropdown .select2-search__field:focus {
            border-color: #db7946 !important;
            outline: none !important;
            box-shadow: 0 0 0 2px rgba(219, 121, 70, 0.2) !important;
        }
        .select2-container--open {
            z-index: 99999 !important;
        }
        .select2-dropdown-produk-cold,
        .select2-dropdown-customer-cold {
            z-index: 99999 !important;
        }

        #modalCreateColdOrder .table-responsive,
        #modalEditColdOrder .table-responsive {
            overflow: visible !important;
        }
        #modalCreateColdOrder .modal-body,
        #modalEditColdOrder .modal-body {
            overflow-y: auto !important;
            min-height: 480px;
            padding-bottom: 140px !important;
        }

        /* Responsive Styles untuk Mobile (layar < 768px) */
        @media (max-width: 767.98px) {
            #modalCreateColdOrder .table-responsive,
            #modalEditColdOrder .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
            }
            #modalCreateColdOrder .modal-body,
            #modalEditColdOrder .modal-body {
                min-height: auto;
                padding-bottom: 25px !important;
            }
            #modalCreateColdOrder table,
            #modalEditColdOrder table {
                min-width: 620px;
            }
            .form-control, .form-select {
                min-height: 40px;
            }
            .select2-container--bootstrap-5 .select2-selection {
                min-height: 40px !important;
                height: 40px !important;
            }
            .cold-order-card {
                border: 1px solid #e2e8f0;
                transition: box-shadow 0.2s ease;
            }
            .cold-order-card:active {
                box-shadow: 0 6px 16px rgba(0,0,0,0.08) !important;
            }
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F9F7F5; }

        /* ===== TABLE ===== */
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

        /* ===== BADGE ===== */
        .badge-subtle { border-radius: 6px; padding: 4px 10px; font-weight: 600; font-size: 0.72rem; display: inline-block; text-transform: capitalize; line-height: 1.4; }
        .badge-status-pending { background-color: #FFF8E1; color: #E65100; }
        .badge-status-proses { background-color: #E3F2FD; color: #0D47A1; }
        .badge-status-ready { background-color: #EDE7F6; color: #4A148C; }
        .badge-status-selesai { background-color: #E8F5E9; color: #1B5E20; }
        .badge-status-batal { background-color: #FFEBEE; color: #B71C1C; }

        /* ===== ACTION BUTTONS ===== */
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

        .btn-action-pdf { background-color: #fee2e2; color: #b91c1c !important; border-color: #fee2e2; }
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
        .dropdown-menu-actions .dropdown-item:hover:not(.disabled) { background-color: #f1f5f9; }
        .dropdown-menu-actions .dropdown-item.text-danger:hover:not(.disabled) { background-color: #fef2f2; color: #dc2626 !important; }
        .dropdown-menu-actions .dropdown-item.text-success:hover:not(.disabled) { background-color: #f0fdf4; color: #16a34a !important; }
        .dropdown-menu-actions .dropdown-item.disabled { opacity: 0.65; cursor: not-allowed; background-color: transparent; }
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
        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 text-sm mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- HEADER SECTION --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark mb-1">Cold Kitchen Orders</h4>
                <p class="text-muted small mb-0">Kelola permintaan barang &amp; bahan setengah jadi dari Outlet &amp; Konsumen Cold Kitchen</p>
            </div>
            <div class="w-100 w-sm-auto d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->username === 'superadmin'))
                    <button type="button" class="btn btn-outline-danger shadow-sm d-inline-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#modalCleanColdBeforeDate" style="border-radius: 8px; font-weight: 600;">
                        <i class="bi bi-trash3 me-1"></i> Bersihkan Data &lt; 20 Nov
                    </button>
                @endif
                <button type="button" class="btn btn-custom-orange shadow-sm d-inline-flex align-items-center justify-content-center w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#modalCreateColdOrder">
                    <i class="bi bi-plus-circle me-2"></i> Buat Pesanan Cold Kitchen
                </button>
            </div>
        </div>

        {{-- ALERT STOK KRITIS OUTLET BANNER (JIKA ADA BAHAN SETENGAH JADI / BARANG JADI DI BAWAH MINIMUM) --}}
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
                                    Saran Restock Produk / Bahan Cold Kitchen di Outlet
                                </h6>
                                <p class="text-muted small mb-0">
                                    Terdapat stok Bahan Setengah Jadi / Barang Jadi yang berada di bawah batas minimum stock. Klik tombol outlet untuk langsung membuat order restock:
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
                    <span class="text-muted small d-block mb-1 fw-semibold">Total Order Cold Kitchen</span>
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

        {{-- TABLE CARD --}}
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
            <div class="card-header bg-white py-3 px-3 px-md-4 border-bottom border-light">
                {{-- HEADER TITLE & ACTION BUTTONS --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-dark">Daftar Permintaan Cold Kitchen</h6>
                        <span class="badge bg-secondary-subtle text-secondary small fw-normal">{{ number_format($pesanan->total()) }} Order</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-danger btn-sm d-none align-items-center gap-1 shadow-sm" id="btnBulkHapusPesanan" data-bs-toggle="modal" data-bs-target="#modalBulkHapusPesanan" style="border-radius: 8px; font-weight: 600; padding: 6px 14px; font-size: 0.8rem;">
                            <i class="bi bi-trash3"></i> Hapus Terpilih (<span id="countSelectedHapusPesanan">0</span>)
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm d-none align-items-center gap-1 shadow-sm" id="btnBulkBayarPesanan" data-bs-toggle="modal" data-bs-target="#modalBulkBayarPesanan" style="border-radius: 8px; font-weight: 600; padding: 6px 14px; font-size: 0.8rem;">
                            <i class="bi bi-wallet2"></i> Bayar Terpilih (<span id="countSelectedPesanan">0</span>)
                        </button>
                    </div>
                </div>

                {{-- FILTER TOOLBAR ROW (RAPI & TIDAK BERTUMPUK) --}}
                <form method="GET" action="{{ route('pesanan.index') }}" class="p-2.5 p-md-3 rounded-3 bg-light border border-light-subtle">
                    <div class="row g-2 align-items-end">
                        {{-- 1. Konsumen / Outlet --}}
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-bold text-secondary mb-1 d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                <i class="bi bi-shop text-primary"></i> Konsumen / Outlet
                            </label>
                            <select name="customer_id" class="form-select form-select-sm" style="border-radius: 8px; border: 1px solid #DCD3CB; height: 36px;" onchange="this.form.submit()">
                                <option value="">-- Semua Konsumen / Outlet --</option>
                                @if(isset($customers))
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->nama }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        {{-- 2. Filter Rentang Tanggal --}}
                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-bold text-secondary mb-1 d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                <i class="bi bi-calendar-range text-primary"></i> Rentang Tanggal Permintaan
                            </label>
                            <div class="d-flex align-items-center gap-1">
                                <input type="date" name="date_start" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #DCD3CB; height: 36px; font-size: 0.82rem;" value="{{ request('date_start') }}" title="Dari Tanggal" onchange="this.form.submit()">
                                <span class="text-muted small px-1">s/d</span>
                                <input type="date" name="date_end" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #DCD3CB; height: 36px; font-size: 0.82rem;" value="{{ request('date_end') }}" title="Sampai Tanggal" onchange="this.form.submit()">
                            </div>
                        </div>

                        {{-- 3. Search Input Group --}}
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-bold text-secondary mb-1 d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                <i class="bi bi-search text-primary"></i> Cari Data
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control border-end-0" placeholder="Cari Kode / Pemesan..." value="{{ request('search') }}" style="border-radius: 8px 0 0 8px; border: 1px solid #DCD3CB; height: 36px;">
                                <button class="btn btn-outline-secondary border-start-0 bg-white" type="submit" style="border-radius: 0 8px 8px 0; border: 1px solid #DCD3CB; height: 36px;">
                                    <i class="bi bi-search"></i>
                                </button>
                                @if(request('search') || request('customer_id') || request('date_start') || request('date_end'))
                                    <a href="{{ route('pesanan.index') }}" class="btn btn-outline-danger ms-1 d-inline-flex align-items-center justify-content-center" style="border-radius: 8px; height: 36px; width: 36px;" title="Reset Filter">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- DESKTOP TABLE VIEW (Tampil di Tablet & PC >= 768px) --}}
            <div class="table-responsive d-none d-lg-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-custom-header">
                        <tr>
                            <th class="text-center" style="width: 40px;">
                                <input type="checkbox" id="checkAllPesanan" class="form-check-input" title="Pilih Semua">
                            </th>
                            <th class="text-center" style="width: 45px;">NO</th>
                            <th class="text-nowrap" style="min-width: 145px;">KODE ORDER</th>
                            <th class="text-nowrap">OUTLET / KONSUMEN PEMESAN</th>
                            <th class="text-nowrap">TANGGAL PERMINTAAN</th>
                            <th class="text-nowrap">TANGGAL ORDER</th>
                            <th class="text-nowrap">ESTIMASI KIRIM</th>
                            <th class="text-end text-nowrap">TOTAL HPP</th>
                            <th class="text-center text-nowrap">STATUS PRODUKSI</th>
                            <th class="text-center text-nowrap">STATUS BAYAR</th>
                            <th class="text-center text-nowrap" style="width: 125px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="table-custom-body">
                        @forelse($pesanan as $index => $item)
                            @php
                                $totalNilaiItem = $item->total_pesanan > 0 ? (float)$item->total_pesanan : (float)$item->details->sum('subtotal');
                                $sudahBayarItem = isset($item->pembayaran) ? $item->pembayaran->sum('jumlah_bayar') : 0;
                                $sisaTagihanItem = max(0, $totalNilaiItem - $sudahBayarItem);
                                $isLunasOrBatal = ($item->status_pembayaran == 'Lunas' || in_array(strtolower($item->status_pesanan ?? ''), ['batal', 'dibatalkan']));

                                $orderItemsList = $item->details->map(function($d) {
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
                                    <input type="checkbox" class="form-check-input check-pesanan" 
                                           value="{{ $item->id }}" 
                                           data-kode="{{ $item->kode_pesanan }}" 
                                           data-customer="{{ $item->customer->nama ?? '-' }}" 
                                           data-tanggal="{{ date('d M Y', strtotime($item->tanggal ?? $item->created_at)) }}"
                                           data-status-produksi="{{ ucfirst($item->status_pesanan) }}"
                                           data-total="{{ $totalNilaiItem }}" 
                                           data-sisa="{{ $sisaTagihanItem }}"
                                           data-items="{{ json_encode($orderItemsList) }}"
                                           data-lunas="{{ ($isLunasOrBatal || $sisaTagihanItem <= 0) ? '1' : '0' }}">
                                </td>
                                <td class="text-center fw-semibold text-muted">{{ $pesanan->firstItem() + $index }}</td>
                                <td class="fw-bold text-dark text-nowrap" style="font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 0.82rem; letter-spacing: -0.2px;">
                                    #{{ $item->kode_pesanan }}
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-light text-dark border">{{ $item->customer->nama ?? '-' }}</span>
                                    @if($item->divisi)
                                        <div class="mt-1">
                                            <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.7rem; font-weight: 500;">
                                                <i class="bi bi-diagram-3 me-1"></i>{{ $item->divisi->nama }}
                                            </span>
                                        </div>
                                    @endif
                                    @if(isset($item->customer->no_hp) && $item->customer->no_hp !== '-')
                                        <div class="text-muted small" style="font-size: 0.7rem;">
                                            <i class="bi bi-telephone"></i> {{ $item->customer->no_hp }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    {{ date('d M Y', strtotime($item->created_at ?? $item->tanggal)) }}
                                </td>
                                <td class="text-nowrap">{{ date('d M Y', strtotime($item->tanggal)) }}</td>
                                <td class="text-nowrap">
                                    <span class="fw-medium {{ $item->estimasi_kirim && strtotime($item->estimasi_kirim) < strtotime(date('Y-m-d')) ? 'text-danger' : 'text-dark' }}">
                                        {{ $item->estimasi_kirim ? date('d M Y', strtotime($item->estimasi_kirim)) : '-' }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-dark text-nowrap">
                                    Rp {{ number_format($totalNilaiItem, 0, ',', '.') }}
                                </td>
                                <td class="text-center text-nowrap">
                                    @php
                                        $statusClass = 'badge-status-pending';
                                        if (in_array(strtolower($item->status_pesanan), ['proses', 'diproses', 'ready', 'siap kirim'])) {
                                            $statusClass = 'badge-status-proses';
                                        } elseif (strtolower($item->status_pesanan) == 'selesai') {
                                            $statusClass = 'badge-status-selesai';
                                        } elseif (in_array(strtolower($item->status_pesanan), ['batal', 'dibatalkan'])) {
                                            $statusClass = 'badge-status-batal';
                                        }
                                    @endphp
                                    <span class="badge-subtle {{ $statusClass }}">
                                        {{ ucfirst($item->status_pesanan) }}
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($item->status_pembayaran == 'Lunas')
                                        <span class="badge-subtle badge-status-selesai">Lunas</span>
                                    @elseif($item->status_pembayaran == 'DP')
                                        <span class="badge-subtle badge-status-pending">DP</span>
                                    @else
                                        <span class="badge-subtle badge-status-batal">Belum Bayar</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="action-btn-group">
                                        {{-- 1. Tombol Detail --}}
                                        <button type="button" class="btn-action-base btn-action-eye" data-bs-toggle="modal" data-bs-target="#modalDetailCold{{ $item->id }}" title="Lihat Detail Pesanan">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        {{-- 2. Tombol Cetak PDF --}}
                                        <a href="{{ route('pesanan.cetak-pdf', $item->id) }}" target="_blank" class="btn-action-base btn-action-pdf" title="Cetak PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>

                                        {{-- 3. Dropdown Menu Opsi --}}
                                        <div class="dropdown">
                                            <button class="btn-action-base btn-action-more" type="button" data-bs-toggle="dropdown" data-bs-strategy="fixed" data-bs-boundary="viewport" aria-expanded="false" title="Menu Opsi">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-actions">
                                                @php
                                                    $isWoApproved = isset($item->wo_status) && in_array(strtolower($item->wo_status), ['selesai', 'approved', 'disetujui']);
                                                @endphp

                                                @if(!$isWoApproved)
                                                    <li>
                                                        <a class="dropdown-item text-dark" href="{{ route('pesanan.edit', $item->id) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}">
                                                            <i class="bi bi-pencil-square text-warning"></i> Edit Pesanan
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <span class="dropdown-item disabled text-muted py-2" title="Terkunci: sudah masuk Work Order yang di-approve">
                                                            <i class="bi bi-lock text-secondary"></i>
                                                            <span>
                                                                Edit Terkunci
                                                                <small class="d-block text-muted" style="font-size: 0.68rem;">WO: {{ ucfirst($item->wo_status) }}</small>
                                                            </span>
                                                        </span>
                                                    </li>
                                                @endif

                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalSetHarga{{ $item->id }}">
                                                        <i class="bi bi-tag-fill text-success"></i> Input / Ubah Harga
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('pesanan.kwitansi', $item->id) }}" target="_blank">
                                                        <i class="bi bi-printer-fill text-primary"></i> Cetak Kwitansi
                                                    </a>
                                                </li>

                                                @if(isset($item->status_pembayaran) && $item->status_pembayaran != 'Lunas' && strtolower($item->status_pesanan ?? '') != 'dibatalkan' && strtolower($item->status_pesanan ?? '') != 'batal')
                                                    <li>
                                                        <a class="dropdown-item text-success" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalBayar{{ $item->id }}">
                                                            <i class="bi bi-cash-stack"></i> Input Pembayaran
                                                        </a>
                                                    </li>
                                                @endif

                                                <li><hr class="dropdown-divider my-1"></li>

                                                @if(strtolower($item->status_pesanan ?? '') !== 'dibatalkan' && strtolower($item->status_pesanan ?? '') !== 'batal')
                                                    @if(!isset($item->wo_status) || $item->wo_status === null || $item->wo_status === 'draft')
                                                        <li>
                                                            <form action="{{ route('pesanan.batal', $item->id) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('Batalkan pesanan ini?')">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-danger w-100">
                                                                    <i class="bi bi-x-circle"></i> Batalkan Transaksi
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                @endif

                                                @php
                                                    $isSuperAdmin = auth()->user() && auth()->user()->isSuperAdmin();
                                                    $isSent = $item->is_sent ?? false;
                                                @endphp

                                                @if(!isset($item->wo_status) || $item->wo_status === null)
                                                    <li>
                                                        <form action="{{ route('pesanan.destroy', $item->id) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger w-100">
                                                                <i class="bi bi-trash"></i> Hapus Pesanan
                                                            </button>
                                                        </form>
                                                    </li>
                                                @elseif($isSuperAdmin && !$isSent)
                                                    <li>
                                                        <form action="{{ route('pesanan.destroy', $item->id) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('PERHATIAN (Superadmin):\nApakah Anda yakin ingin menghapus Permintaan #{{ $item->kode_pesanan }}?\n\nSemua relasi Work Order dan data produksi terkait yang belum terkirim akan dibatalkan/dihapus secara bersih.')">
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

                                    {{-- MODAL DETAIL LENGKAP NOTA COLD KITCHEN --}}
                                    <div class="modal fade text-start" id="modalDetailCold{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                <div class="modal-header bg-dark text-white">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="bi bi-receipt me-2"></i> Detail Pesanan Cold Kitchen: {{ $item->kode_pesanan }}
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-3 p-md-4 bg-white">
                                                    <div id="capture-cold-order-{{ $item->id }}" class="p-3 p-md-4 bg-white rounded-3 border">
                                                        {{-- HEADER BLOCK - COLD KITCHEN --}}
                                                        <div class="p-3 rounded-3 mb-3 text-white" style="background-color: #715745;">
                                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                                <div>
                                                                    <div class="fw-bold fs-5 text-uppercase" style="letter-spacing: 0.5px;">CV GAHARU AGUNG SEJAHTERA</div>
                                                                    <div class="small opacity-75">Cold Kitchen Production &amp; Internal Order Management</div>
                                                                </div>
                                                                <div class="text-end">
                                                                    <div class="fw-bold fs-6 text-uppercase">PURCHASE ORDER COLD KITCHEN</div>
                                                                    <div class="font-monospace fw-bold fs-5">#{{ $item->kode_pesanan }}</div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        {{-- STANDAR INFO GRID METADATA --}}
                                                        <div class="table-responsive mb-3">
                                                            <table class="table table-bordered align-middle mb-0" style="font-size: 12px; background-color: #f8fafc;">
                                                                <tbody>
                                                                    <tr>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="width: 18%; font-size: 11px;">Judul Dokumen</td>
                                                                        <td class="fw-bold text-dark" style="width: 32%;">PURCHASE ORDER COLD KITCHEN</td>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="width: 18%; font-size: 11px;">Tanggal Order</td>
                                                                        <td class="fw-bold text-dark" style="width: 32%;">{{ \Carbon\Carbon::parse($item->tanggal)->format('d F Y') }}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Outlet Pemesan</td>
                                                                        <td>
                                                                            <strong class="text-primary fs-6">{{ $item->customer->nama ?? '-' }}</strong>
                                                                            @if($item->divisi)
                                                                                <span class="badge bg-info-subtle text-info border border-info-subtle ms-2 py-1 px-2" style="font-size: 0.72rem;">
                                                                                    <i class="bi bi-diagram-3-fill me-1"></i>Divisi: {{ $item->divisi->nama }}
                                                                                </span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Gudang Sumber</td>
                                                                        <td><strong>Gudang Cold Kitchen</strong> <span class="text-muted small">(Penyedia)</span></td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Status Dokumen</td>
                                                                        <td>
                                                                            <span class="badge-subtle {{ $statusClass }} text-uppercase">
                                                                                {{ $item->status_pesanan }}
                                                                            </span>
                                                                        </td>
                                                                        <td class="fw-bold text-secondary text-uppercase" style="font-size: 11px;">Estimasi Kirim</td>
                                                                        <td><strong>{{ $item->estimasi_kirim ? \Carbon\Carbon::parse($item->estimasi_kirim)->format('d F Y') : '-' }}</strong></td>
                                                                    </tr>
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
                                                                        <th class="text-start">Nama Bahan / Barang</th>
                                                                        <th style="width: 200px;">Konversi Resep / Batch</th>
                                                                        <th style="width: 140px;" class="text-end">Total Target Qty</th>
                                                                        <th style="width: 130px;" class="text-end">Subtotal HPP</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($item->details as $idx => $d)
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
                                                                            <td class="text-end fw-bold text-dark">
                                                                                Rp {{ number_format($d->subtotal ?? 0, 0, ',', '.') }}
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                                <tfoot class="table-light fw-bold">
                                                                    <tr>
                                                                        <td colspan="5" class="text-end">Total HPP Tagihan:</td>
                                                                        <td class="text-end text-success">Rp {{ number_format($totalNilaiItem, 0, ',', '.') }}</td>
                                                                    </tr>
                                                                </tfoot>
                                                            </table>
                                                        </div>

                                                        <div class="row text-center mt-4 pt-3 border-top" style="font-size: 11px;">
                                                            <div class="col-4">
                                                                <div class="text-muted">Pemesan:</div>
                                                                <div style="height: 35px;"></div>
                                                                <div class="fw-bold text-dark">({{ $item->customer->nama ?? 'Konsumen / Outlet' }})</div>
                                                            </div>
                                                            <div class="col-4">
                                                                <div class="text-muted">Cold Kitchen:</div>
                                                                <div style="height: 35px;"></div>
                                                                <div class="fw-bold text-dark">( Dapur Cold Kitchen CV Gaharu )</div>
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
                                                        <button type="button" class="btn btn-success btn-sm px-3 fw-bold" onclick="downloadColdOrderJpg({{ $item->id }}, '{{ $item->kode_pesanan }}')">
                                                            <i class="bi bi-file-image me-1"></i> Download JPG
                                                        </button>
                                                        <a href="{{ route('pesanan.cetak-pdf', $item->id) }}" target="_blank" class="btn btn-outline-danger btn-sm px-3 fw-bold">
                                                            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                                                        </a>
                                                        @if(!$isWoApproved)
                                                            <a href="{{ route('pesanan.edit', $item->id) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-warning btn-sm px-3 fw-bold text-dark">
                                                                <i class="bi bi-pencil-square me-1"></i> Edit Pesanan
                                                            </a>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        @if(!isset($item->wo_status) || $item->wo_status === null)
                                                            <form action="{{ route('pesanan.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan #{{ $item->kode_pesanan }}?')">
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

                                    {{-- MODAL SET HARGA --}}
                                    <div class="modal fade text-start" id="modalSetHarga{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <form action="{{ route('pesanan.update-harga', $item->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                    <div class="modal-header text-white border-0" style="background-color: #715745;">
                                                        <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                                                            <i class="bi bi-tag-fill"></i> Input / Ubah Harga Jual Permintaan #{{ $item->kode_pesanan }}
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4 bg-white">
                                                        <div class="alert alert-info py-2 px-3 small mb-3">
                                                            <i class="bi bi-info-circle me-1"></i> Masukkan harga jual per pcs untuk pesanan Cold Kitchen ini. Total tagihan akan otomatis diperbarui sesuai harga yang diinput.
                                                        </div>
                                                        <div class="table-responsive rounded-3 border mb-3">
                                                            <table class="table table-sm align-middle mb-0" style="font-size: 13px;">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Nama Produk</th>
                                                                        <th class="text-center" width="100">Qty</th>
                                                                        <th class="text-center" width="160">Harga Jual (Rp)</th>
                                                                        <th class="text-end" width="150">Subtotal</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($item->details as $det)
                                                                        <tr>
                                                                            <td class="fw-semibold">
                                                                                <input type="hidden" name="detail_id[]" value="{{ $det->id }}">
                                                                                {{ $det->produk->nama ?? 'Produk' }}
                                                                                <small class="text-muted d-block font-monospace">{{ $det->produk->kode_barang ?? '-' }}</small>
                                                                            </td>
                                                                            <td class="text-center fw-bold">{{ number_format($det->qty, 0, ',', '.') }} {{ $det->produk->satuan ?? 'pcs' }}</td>
                                                                            <td>
                                                                                <div class="input-group input-group-sm">
                                                                                    <span class="input-group-text">Rp</span>
                                                                                    <input type="number" step="any" min="0" name="harga[]" class="form-control text-end fw-bold input-modal-harga" 
                                                                                           value="{{ $det->harga > 0 ? (float)$det->harga : 0 }}" 
                                                                                           data-qty="{{ (float)$det->qty }}" 
                                                                                           oninput="recalcModalSubtotal(this)">
                                                                                </div>
                                                                            </td>
                                                                            <td class="text-end fw-bold subtotal-cell">
                                                                                Rp {{ number_format($det->subtotal > 0 ? $det->subtotal : 0, 0, ',', '.') }}
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                                <tfoot class="table-light fw-bold">
                                                                    <tr>
                                                                        <td colspan="3" class="text-end">Total Tagihan Baru:</td>
                                                                        <td class="text-end text-success modal-total-preview">
                                                                            Rp {{ number_format($totalNilaiItem, 0, ',', '.') }}
                                                                        </td>
                                                                    </tr>
                                                                </tfoot>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light py-2 justify-content-between">
                                                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                                                            <i class="bi bi-check-circle me-1"></i> Simpan Harga Jual
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- MODAL BAYAR SATUAN --}}
                                    <div class="modal fade text-start" id="modalBayar{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form action="{{ route('pesanan.simpan-pembayaran', $item->id) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                    <div class="modal-header text-white border-0" style="background-color: #715745;">
                                                        <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                                                            <i class="bi bi-wallet2"></i> Catat Pembayaran #{{ $item->kode_pesanan }}
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4 bg-white">
                                                        <div class="p-3 bg-light rounded-3 mb-3 d-flex justify-content-between align-items-center">
                                                            <span class="text-secondary small">Sisa Tagihan:</span>
                                                            <h5 class="fw-bold text-danger mb-0">Rp {{ number_format($sisaTagihanItem, 0, ',', '.') }}</h5>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Tanggal Pembayaran</label>
                                                            <input type="date" name="tanggal_bayar" class="form-control" value="{{ date('Y-m-d') }}" required>
                                                            <div class="d-flex gap-1 flex-wrap mt-1">
                                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-quick-akhir-bulan" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'ini')">
                                                                    <i class="bi bi-calendar-check me-1"></i> Akhir Bulan Ini
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem; border-radius: 6px;" onclick="setTanggalAkhirBulan(this, 'depan')">
                                                                    <i class="bi bi-calendar-plus me-1"></i> Akhir Bulan Depan
                                                                </button>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Metode Pembayaran</label>
                                                            <select name="metode_pembayaran" class="form-select text-secondary" required onchange="handleMetodePembayaranChange(this)">
                                                                <option value="Transfer">Transfer Bank</option>
                                                                <option value="Cash">Cash / Tunai</option>
                                                                <option value="QRIS">QRIS</option>
                                                                <option value="Termin">Termin / Piutang</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Jumlah Bayar (Rp)</label>
                                                            <input type="number" step="any" min="1" max="{{ $sisaTagihanItem }}" name="jumlah_bayar" class="form-control fw-bold text-success" value="{{ $sisaTagihanItem }}" required>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-secondary">Catatan</label>
                                                            <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan pembayaran..."></textarea>
                                                        </div>

                                                        <div class="mb-0">
                                                            <label class="form-label fw-semibold small text-secondary">Upload Bukti Pembayaran <span class="text-muted">(bisa &gt;1 gambar)</span></label>
                                                            <input type="file" name="bukti_file[]" class="form-control" accept="image/*" multiple>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light py-2 justify-content-between">
                                                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                                                            <i class="bi bi-check-circle me-1"></i> Simpan Pembayaran
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    <span class="fw-semibold text-dark d-block">Belum Ada Data Permintaan Cold Kitchen</span>
                                    <small>Silakan buat permintaan baru menggunakan tombol "+ Buat Pesanan Cold Kitchen" di atas.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- MOBILE CARD VIEW (Tampil di Layar Kecil & HP < 768px) --}}
            <div class="d-block d-lg-none bg-light p-2.5 p-sm-3">
                {{-- Header Bar Kartu Mobile: Pilih Semua & Info Total --}}
                <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="form-check mb-0 d-flex align-items-center">
                            <input type="checkbox" id="checkAllPesananMobile" class="form-check-input me-2" style="transform: scale(1.15);">
                            <label class="form-check-label fw-bold small text-dark" for="checkAllPesananMobile" style="font-size: 0.82rem;">Pilih Semua</label>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary small fw-normal">{{ number_format($pesanan->total()) }} Order</span>
                    </div>
                </div>

                @forelse($pesanan as $index => $item)
                    @php
                        $totalNilaiItem = $item->total_pesanan > 0 ? (float)$item->total_pesanan : (float)$item->details->sum('subtotal');
                        $sudahBayarItem = isset($item->pembayaran) ? $item->pembayaran->sum('jumlah_bayar') : 0;
                        $sisaTagihanItem = max(0, $totalNilaiItem - $sudahBayarItem);
                        $isLunasOrBatal = ($item->status_pembayaran == 'Lunas' || in_array(strtolower($item->status_pesanan ?? ''), ['batal', 'dibatalkan']));
                        $isSent = $item->is_sent ?? false;
                        $isWoApprovedMobile = isset($item->wo_status) && in_array(strtolower($item->wo_status), ['selesai', 'approved', 'disetujui']);
                        $sudahMasukWO = $isWoApprovedMobile;

                        $orderItemsList = $item->details->map(function($d) {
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

                        $statusClass = 'badge-status-pending';
                        if (in_array(strtolower($item->status_pesanan), ['proses', 'diproses', 'ready', 'siap kirim'])) {
                            $statusClass = 'badge-status-proses';
                        } elseif (strtolower($item->status_pesanan) == 'selesai') {
                            $statusClass = 'badge-status-selesai';
                        } elseif (in_array(strtolower($item->status_pesanan), ['batal', 'dibatalkan'])) {
                            $statusClass = 'badge-status-batal';
                        }
                    @endphp
                    <div class="card border-0 shadow-sm rounded-4 mb-3 bg-white overflow-hidden cold-order-card">
                        <div class="card-body p-3">
                            {{-- Header Kartu: Checkbox, Kode Order, Status Badges --}}
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="checkbox" class="form-check-input check-pesanan check-pesanan-mobile"
                                           value="{{ $item->id }}"
                                           data-kode="{{ $item->kode_pesanan }}"
                                           data-customer="{{ $item->customer->nama ?? '-' }}"
                                           data-tanggal="{{ date('d M Y', strtotime($item->tanggal ?? $item->created_at)) }}"
                                           data-status-produksi="{{ ucfirst($item->status_pesanan) }}"
                                           data-total="{{ $totalNilaiItem }}"
                                           data-sisa="{{ $sisaTagihanItem }}"
                                           data-items="{{ json_encode($orderItemsList) }}"
                                           data-lunas="{{ ($isLunasOrBatal || $sisaTagihanItem <= 0) ? '1' : '0' }}"
                                           style="transform: scale(1.15);">
                                    <div>
                                        <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.7rem;">#{{ $pesanan->firstItem() + $index }}</span>
                                        <span class="fw-bold text-dark font-monospace ms-1" style="font-size: 0.88rem;">#{{ $item->kode_pesanan }}</span>
                                    </div>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-1">
                                    <span class="badge-subtle {{ $statusClass }}" style="font-size: 0.7rem;">
                                        {{ ucfirst($item->status_pesanan) }}
                                    </span>
                                    @if($item->status_pembayaran == 'Lunas')
                                        <span class="badge-subtle badge-status-selesai" style="font-size: 0.7rem;">Lunas</span>
                                    @elseif($item->status_pembayaran == 'DP')
                                        <span class="badge-subtle badge-status-pending" style="font-size: 0.7rem;">DP</span>
                                    @else
                                        <span class="badge-subtle badge-status-batal" style="font-size: 0.7rem;">Belum Bayar</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Detail Outlet & Divisi --}}
                            <div class="mb-2">
                                <div class="fw-bold text-dark d-flex align-items-center gap-1" style="font-size: 0.92rem;">
                                    <i class="bi bi-shop text-primary"></i>
                                    <span>{{ $item->customer->nama ?? '-' }}</span>
                                </div>
                                @if($item->divisi)
                                    <div class="mt-1">
                                        <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.72rem; font-weight: 500;">
                                            <i class="bi bi-diagram-3 me-1"></i>{{ $item->divisi->nama }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            {{-- Metadata Tanggal & Estimasi Kirim --}}
                            <div class="bg-light rounded-3 p-2 mb-2" style="font-size: 0.78rem;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted"><i class="bi bi-calendar3 me-1"></i> Tanggal Order:</span>
                                    <span class="fw-semibold text-dark">{{ date('d M Y', strtotime($item->tanggal)) }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted"><i class="bi bi-truck me-1"></i> Estimasi Kirim:</span>
                                    <span class="fw-semibold {{ $item->estimasi_kirim && strtotime($item->estimasi_kirim) < strtotime(date('Y-m-d')) ? 'text-danger' : 'text-dark' }}">
                                        {{ $item->estimasi_kirim ? date('d M Y', strtotime($item->estimasi_kirim)) : '-' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Ringkasan Item Barang --}}
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small fw-semibold" style="font-size: 0.75rem;">Item Pesanan ({{ count($item->details) }} item):</span>
                                    <span class="fw-bold text-dark" style="font-size: 0.88rem;">Rp {{ number_format($totalNilaiItem, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($item->details->take(3) as $d)
                                        <span class="badge bg-white border text-dark font-monospace" style="font-size: 0.7rem; font-weight: normal;">
                                            {{ $d->produk->nama ?? 'Item' }} ({{ number_format($d->qty, 0, ',', '.') }} {{ $d->produk->satuan ?? '' }})
                                        </span>
                                    @endforeach
                                    @if(count($item->details) > 3)
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">+{{ count($item->details) - 3 }} lainnya</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Action Buttons Row untuk Mobile --}}
                            <div class="d-flex gap-2 align-items-center pt-2 border-top">
                                {{-- Tombol Detail --}}
                                <button type="button" class="btn btn-outline-info btn-sm flex-fill fw-semibold d-inline-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#modalDetailCold{{ $item->id }}" style="height: 38px; border-radius: 8px; font-size: 0.8rem;">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </button>

                                {{-- Tombol Cetak PDF --}}
                                <a href="{{ route('pesanan.cetak-pdf', $item->id) }}" target="_blank" class="btn btn-outline-danger btn-sm flex-fill fw-semibold d-inline-flex align-items-center justify-content-center" style="height: 38px; border-radius: 8px; font-size: 0.8rem;">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                                </a>

                                {{-- Tombol Edit Permintaan --}}
                                @if(!$isWoApprovedMobile)
                                    <a href="{{ route('pesanan.edit', $item->id) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-warning btn-sm flex-fill fw-bold text-dark d-inline-flex align-items-center justify-content-center" style="height: 38px; border-radius: 8px; font-size: 0.8rem;">
                                        <i class="bi bi-pencil-square me-1"></i> Edit
                                    </a>
                                @endif

                                {{-- Dropdown More Options --}}
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="height: 38px; width: 38px; border-radius: 8px;">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a class="dropdown-item py-2" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalSetHarga{{ $item->id }}">
                                                <i class="bi bi-tag-fill text-success me-2"></i> Input / Ubah Harga
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('pesanan.kwitansi', $item->id) }}" target="_blank">
                                                <i class="bi bi-printer-fill text-primary me-2"></i> Cetak Kwitansi
                                            </a>
                                        </li>
                                        @if(isset($item->status_pembayaran) && $item->status_pembayaran != 'Lunas' && strtolower($item->status_pesanan ?? '') != 'dibatalkan' && strtolower($item->status_pesanan ?? '') != 'batal')
                                            <li>
                                                <a class="dropdown-item py-2" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalPelunasan{{ $item->id }}">
                                                    <i class="bi bi-cash-stack text-success me-2"></i> Pelunasan Nota
                                                </a>
                                            </li>
                                        @endif
                                        @if(!$sudahMasukWO && !$isSent)
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('pesanan.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan #{{ $item->kode_pesanan }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 text-danger">
                                                        <i class="bi bi-trash me-2"></i> Hapus Permintaan
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center bg-white">
                        <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
                        <h6 class="fw-bold text-secondary mb-1">Belum Ada Permintaan Cold Kitchen</h6>
                        <p class="text-muted small mb-0">Klik tombol "Buat Pesanan Cold Kitchen" untuk membuat permintaan baru.</p>
                    </div>
                @endforelse
            </div>

            @if($pesanan->hasPages())
                <div class="card-footer bg-white py-3 border-top border-light">
                    {{ $pesanan->links() }}
                </div>
            @endif
        </div>

        {{-- MODAL HAPUS MASSAL COLD KITCHEN ORDER --}}
        <div class="modal fade text-start" id="modalBulkHapusPesanan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('pesanan.hapus-massal') }}" method="POST" id="formBulkHapusPesanan" class="w-100">
                    @csrf
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="modal-header bg-danger text-white border-0 p-3 px-4">
                            <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0">
                                <i class="bi bi-trash3-fill"></i> Hapus Permintaan Terpilih
                            </h5>
                            <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 bg-white">
                            <div class="alert alert-warning border-0 d-flex gap-2 align-items-start mb-3">
                                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0 mt-1"></i>
                                <div class="small">
                                    Apakah Anda yakin ingin menghapus <strong id="bulkHapusPesananCountText">0</strong> Permintaan Cold Kitchen yang dipilih?
                                    <br><small class="text-muted">Data permintaan, detail item, alokasi produksi, dan relasi terkait akan dibersihkan secara aman.</small>
                                </div>
                            </div>

                            {{-- Container hidden inputs pesanan_ids --}}
                            <div id="bulkHapusPesananHiddenInputs"></div>

                            {{-- Daftar Kode Order Terpilih --}}
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Daftar Order yang akan dihapus:</label>
                                <div id="bulkHapusPesananOrdersList" class="p-2 border rounded-3 bg-light font-monospace small" style="max-height: 160px; overflow-y: auto;">
                                    <!-- Diisi via Javascript -->
                                </div>
                            </div>

                            <div class="form-check p-3 bg-light rounded-3 border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="confirmBulkHapusPesananCheck" required>
                                <label class="form-check-label small fw-semibold text-dark" for="confirmBulkHapusPesananCheck">
                                    Saya yakin dan mengonfirmasi penghapusan seluruh permintaan yang dipilih di atas.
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

        {{-- MODAL BAYAR MASSAL DUAL TAB (COLD KITCHEN) --}}
        <div class="modal fade text-start" id="modalBulkBayarPesanan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                <form action="{{ route('pesanan.pembayaran-massal') }}" method="POST" enctype="multipart/form-data" class="w-100">
                    @csrf
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="modal-header text-white border-0 p-3 px-4" style="background-color: #715745;">
                            <div>
                                <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0">
                                    <i class="bi bi-wallet2"></i> Pelunasan Massal Multi-Nota (Cold Kitchen)
                                </h5>
                                <small class="text-white-50">Pelunasan multi-nota permintaan Cold Kitchen beserta rincian akumulasi barang yang diminta</small>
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
                                            <span id="bulkSelectedCountCold">0</span> Nota Terpilih
                                        </div>
                                        <div class="text-muted small">
                                            Total <span id="bulkTotalItemsSummaryCold" class="fw-semibold text-dark">0 Jenis Barang</span> (<span id="bulkTotalQtySummaryCold" class="fw-semibold text-dark">0</span> total kuantitas)
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block">Total Pelunasan HPP:</span>
                                    <h4 class="fw-bold text-success mb-0" id="bulkTotalBayarDisplayCold">Rp 0</h4>
                                </div>
                            </div>

                            <div id="bulkColdHiddenInputs"></div>

                            {{-- NAV TABS: RINCIAN NOTA vs REKAP BARANG --}}
                            <ul class="nav nav-tabs nav-fill mb-3" id="bulkColdTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold py-2" id="tab-cold-orders-link" data-bs-toggle="tab" data-bs-target="#tab-cold-orders-content" type="button" role="tab" aria-selected="true">
                                        <i class="bi bi-receipt me-1"></i> 1. Rincian Nota &amp; Tagihan (<span id="bulkTabColdOrderCount">0</span>)
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold py-2" id="tab-cold-items-link" data-bs-toggle="tab" data-bs-target="#tab-cold-items-content" type="button" role="tab" aria-selected="false">
                                        <i class="bi bi-boxes me-1"></i> 2. Total Barang yang Diminta (<span id="bulkTabColdItemCount">0</span> Jenis)
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content mb-4" id="bulkColdTabContent">
                                {{-- TAB 1: TABEL DAFTAR PERMINTAAN TERPILIH --}}
                                <div class="tab-pane fade show active" id="tab-cold-orders-content" role="tabpanel">
                                    <div class="table-responsive rounded-3 border" style="max-height: 260px; overflow-y: auto;">
                                        <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: 12px;">
                                            <thead class="table-light text-secondary sticky-top">
                                                <tr>
                                                    <th width="40">No</th>
                                                    <th class="text-start">Kode Permintaan</th>
                                                    <th>Tanggal Order</th>
                                                    <th>Outlet / Pemesan</th>
                                                    <th>Status Produksi</th>
                                                    <th class="text-end" width="130">Total Tagihan</th>
                                                    <th class="text-end" width="140">Sisa Pelunasan</th>
                                                </tr>
                                            </thead>
                                            <tbody id="bulkColdOrdersTableBody">
                                            </tbody>
                                            <tfoot class="table-light fw-bold sticky-bottom">
                                                <tr>
                                                    <td colspan="5" class="text-end text-uppercase">Total Keseluruhan Pelunasan:</td>
                                                    <td class="text-end" id="bulkColdTfootTotalTagihan">Rp 0</td>
                                                    <td class="text-end text-success fs-6" id="bulkColdTfootTotalSisa">Rp 0</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>

                                {{-- TAB 2: TABEL REKAPITULASI TOTAL BARANG YANG DIMINTA --}}
                                <div class="tab-pane fade" id="tab-cold-items-content" role="tabpanel">
                                    <div class="table-responsive rounded-3 border" style="max-height: 260px; overflow-y: auto;">
                                        <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: 12px;">
                                            <thead class="table-light text-secondary sticky-top">
                                                <tr>
                                                    <th width="40">No</th>
                                                    <th width="110">Kode Barang</th>
                                                    <th class="text-start">Nama Produk / Barang</th>
                                                    <th width="80">Satuan</th>
                                                    <th width="130" class="text-end">Total Qty Diminta</th>
                                                    <th class="text-start" width="220">Rincian per Nota Permintaan</th>
                                                    <th width="120" class="text-end">Subtotal Tagihan</th>
                                                </tr>
                                            </thead>
                                            <tbody id="bulkColdItemsTableBody">
                                            </tbody>
                                            <tfoot class="table-light fw-bold sticky-bottom">
                                                <tr>
                                                    <td colspan="4" class="text-end text-uppercase">Total Akumulasi Barang:</td>
                                                    <td class="text-end text-primary" id="bulkColdTfootTotalQty">0</td>
                                                    <td class="text-start text-muted small"><span id="bulkColdTfootItemTypes">0</span> jenis barang</td>
                                                    <td class="text-end text-success" id="bulkColdTfootTotalItemSubtotal">Rp 0</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {{-- FORM INPUT PEMBAYARAN --}}
                            <div class="card border rounded-3 p-3 bg-light">
                                <h6 class="fw-bold text-dark small text-uppercase mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-credit-card"></i> Form Pelunasan Pembayaran
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-secondary small">Tanggal Pembayaran <span class="text-danger">*</span></label>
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
                                        <label class="form-label fw-bold text-secondary small">Metode Pembayaran <span class="text-danger">*</span></label>
                                        <select name="metode_pembayaran" class="form-select rounded-3 text-secondary" required>
                                            <option value="Transfer">Transfer Bank</option>
                                            <option value="Cash">Cash / Tunai</option>
                                            <option value="QRIS">QRIS</option>
                                            <option value="Termin">Termin / Piutang</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-secondary small">Catatan Pelunasan</label>
                                        <textarea name="catatan" class="form-control rounded-3" rows="2" placeholder="Contoh: Pelunasan biaya HPP Cold Kitchen periode akhir bulan..."></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-secondary small">Upload Bukti Pembayaran <span class="text-muted fw-normal">(bisa &gt;1 gambar)</span></label>
                                        <input type="file" name="bukti_file[]" class="form-control rounded-3" accept="image/*" multiple>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-secondary px-4 rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success px-4 rounded-3 fw-bold d-inline-flex align-items-center gap-1 shadow-sm">
                                <i class="bi bi-check-circle-fill"></i> Proses Pelunasan (<span id="bulkColdSubmitTotalText">Rp 0</span>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL BERSIHKAN DATA SEBELUM TANGGAL TERTENTU (SUPER ADMIN ONLY) --}}
    @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->username === 'superadmin'))
    <div class="modal fade text-start" id="modalCleanColdBeforeDate" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Bersihkan Permintaan Cold Kitchen
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('pesanan.clean-before-date') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-0 d-flex gap-2 align-items-start mb-3">
                            <i class="bi bi-shield-exclamation fs-4 flex-shrink-0 text-warning"></i>
                            <div class="small">
                                <strong>Perhatian:</strong> Aksi ini akan menghapus permanen data permintaan Cold Kitchen (kode <code>CK-</code>), detail pesanan, Work Order terkait Cold Kitchen, dan alokasi yang dibuat <strong>sebelum tanggal batas yang ditentukan</strong>. Data Central Kitchen aman dan tidak akan terhapus.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-secondary">Hapus Data Sebelum Tanggal:</label>
                            <input type="date" name="cutoff_date" class="form-control" value="2026-11-20" required>
                            <small class="text-muted d-block mt-1">Default: <code>2026-11-20</code> (Data sebelum tanggal 20 November 2026 akan dibersihkan, data tanggal 20 Nov ke atas tetap dipertahankan).</small>
                        </div>

                        <div class="form-check p-3 bg-light rounded-3 border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" id="confirmCleanBefore" required>
                            <label class="form-check-label small fw-semibold text-dark" for="confirmCleanBefore">
                                Saya mengerti dan yakin ingin membersihkan data lama Cold Kitchen sebelum tanggal tersebut.
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-secondary px-4 rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger px-4 rounded-3 fw-bold d-inline-flex align-items-center gap-1 shadow-sm">
                            <i class="bi bi-trash3-fill me-1"></i> Ya, Bersihkan Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL BUAT PESANAN COLD KITCHEN BARU --}}
    <div class="modal fade text-start" id="modalCreateColdOrder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-custom-orange text-white" style="background-color: #db7946;">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i> Buat Pesanan Cold Kitchen Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form action="{{ route('pesanan.store') }}" method="POST" id="modal-form-cold-order">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-md-12" id="modal-cold-customer-col">
                                <label class="form-label fw-bold small text-secondary">Outlet / Konsumen Pemesan <span class="text-danger">*</span></label>
                                <select name="customer_id" id="modal-select-customer-cold" class="form-select rounded-3" required style="width: 100%;">
                                    <option value="">-- Pilih Outlet / Konsumen Pemesan --</option>
                                    @if(isset($customers))
                                        @foreach($customers as $c)
                                            <option value="{{ $c->id }}"
                                                    data-gudang-id="{{ $c->gudang_id }}"
                                                    data-has-divisi="{{ isset($c->has_divisi) && $c->has_divisi ? '1' : '0' }}"
                                                    data-divisis='@json($c->divisis ?? [])'>
                                                {{ $c->nama }} @if(isset($c->jenis_customer) && $c->jenis_customer) ({{ $c->jenis_customer }}) @endif
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-6" id="modal-cold-divisi-wrapper" style="display: none;">
                                <label class="form-label fw-bold small text-secondary">
                                    Divisi Pemesan <span class="text-danger">*</span>
                                </label>
                                <select name="divisi_id" id="modal-select-divisi-cold" class="form-select rounded-3" style="min-height: 38px; height: 38px; font-size: 0.84rem;">
                                    <option value="">-- Pilih Divisi Outlet --</option>
                                </select>
                                <small class="text-muted" style="font-size: 0.72rem;">Divisi internal pemesan di outlet ini</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-secondary">Tanggal Order <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control rounded-3" value="{{ old('tanggal', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-secondary">Estimasi Kirim <span class="text-danger">*</span></label>
                                <input type="date" name="estimasi_kirim" class="form-control rounded-3" value="{{ old('estimasi_kirim', date('Y-m-d', strtotime('+1 day'))) }}" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold small text-secondary">Catatan Permintaan (Opsional)</label>
                                <textarea name="catatan" class="form-control rounded-3" rows="2" placeholder="Catatan khusus untuk tim produksi (cth: jangan terlalu manis, request batch baru, kirim pagi, dsb)..."></textarea>
                            </div>
                        </div>

                        {{-- SUGGESTION RESTOCK BOX DI DALAM MODAL --}}
                        <div id="modal-cold-suggestion-box" class="card p-3 mb-3 bg-light border-warning" style="display: none; border-left: 4px solid #f59e0b !important; border-radius: 10px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div>
                                    <strong class="text-dark small d-flex align-items-center">
                                        <i class="bi bi-lightbulb-fill text-warning fs-6 me-1"></i>
                                        Saran Restock Cold Kitchen (<span id="modal-cold-suggest-outlet-name"></span>)
                                    </strong>
                                    <span class="text-muted" style="font-size: 0.72rem;">Item di bawah batas minimum stock gudang outlet</span>
                                </div>
                                <button type="button" class="btn btn-xs btn-warning text-dark fw-bold shadow-sm py-1 px-2" id="modal-cold-btn-apply-all-suggestions" style="font-size: 0.75rem; border-radius: 6px;">
                                    <i class="bi bi-plus-circle-fill me-1"></i> Gunakan Semua Saran Restock
                                </button>
                            </div>
                            <div id="modal-cold-suggestion-list" class="d-flex flex-wrap gap-2 pt-1">
                                <!-- Dynamic suggestion pills -->
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0 small text-uppercase">Daftar Barang / Item Pesanan Cold Kitchen</h6>
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-bordered align-middle text-center mb-0" id="modal-table-cold-items">
                                <thead class="bg-light font-weight-bold">
                                    <tr>
                                        <th class="text-start" style="min-width: 220px; width: 44%;">Nama Bahan / Barang</th>
                                        <th style="min-width: 80px; width: 13%;">Qty</th>
                                        <th style="min-width: 135px; width: 17%;">Satuan / Mode</th>
                                        <th style="min-width: 140px; width: 21%;">Total Qty (Konversi)</th>
                                        <th style="min-width: 55px; width: 5%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-cold-item-rows">
                                    <tr>
                                        <td class="text-start position-relative">
                                            <div class="cold-select-wrapper position-relative w-100">
                                                <select name="produk_id[]" class="form-select form-select-sm modal-select-produk-cold" required style="width: 100%;">
                                                    <option value="">-- Pilih Outlet / Konsumen Pemesan terlebih dahulu --</option>
                                                </select>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0.01" name="qty[]" class="form-control form-control-sm text-end modal-input-cold-qty fw-bold" placeholder="0" required>
                                        </td>
                                        <td>
                                            <select name="order_mode[]" class="form-select form-select-sm modal-select-cold-mode text-center fw-bold">
                                                <option value="resep">Resep</option>
                                                <option value="satuan">Satuan</option>
                                                <option value="konversi">Konversi</option>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="modal-cold-konversi-info small text-start p-1 px-2 bg-light rounded border">
                                                <span class="text-muted">-</span>
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-danger modal-btn-remove-cold-row" disabled>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3" id="modal-btn-add-cold-item">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-3">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-custom-orange px-4 fw-bold shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Pesanan Cold Kitchen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT PERMINTAAN COLD KITCHEN (POP-UP SERAGAM SECARA STRUKTUR & DESAIN) --}}
    <div class="modal fade text-start" id="modalEditColdOrder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-custom-orange text-white" style="background-color: #db7946;">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-pencil-square me-2"></i> Edit Permintaan Cold Kitchen: <span id="modal-edit-cold-badge-kode" class="font-monospace"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form action="" method="POST" id="modal-form-edit-cold-order">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-3 p-md-4">
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold small text-secondary">Kode Permintaan</label>
                                <input type="text" id="modal-edit-cold-kode-input" class="form-control rounded-3 bg-light fw-bold text-dark" readonly style="min-height: 40px;">
                            </div>

                            <div class="col-12 col-md-4" id="modal-edit-cold-customer-col">
                                <label class="form-label fw-bold small text-secondary">Outlet / Pemesan <span class="text-danger">*</span></label>
                                <select name="customer_id" id="modal-select-customer-edit-cold" class="form-select rounded-3" required style="width: 100%;">
                                    <option value="">-- Pilih Outlet / Pemesan --</option>
                                    @if(isset($customers))
                                        @foreach($customers as $c)
                                            <option value="{{ $c->id }}"
                                                    data-gudang-id="{{ $c->gudang_id }}"
                                                    data-has-divisi="{{ isset($c->has_divisi) && $c->has_divisi ? '1' : '0' }}"
                                                    data-divisis='@json($c->divisis ?? [])'>
                                                {{ $c->nama }} @if(isset($c->jenis_customer) && $c->jenis_customer) ({{ $c->jenis_customer }}) @endif
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-12 col-md-4" id="modal-edit-cold-divisi-wrapper" style="display: none;">
                                <label class="form-label fw-bold small text-secondary">
                                    Divisi Pemesan <span class="text-danger">*</span>
                                </label>
                                <select name="divisi_id" id="modal-select-divisi-edit-cold" class="form-select rounded-3" style="min-height: 40px; height: 40px; font-size: 0.84rem;">
                                    <option value="">-- Pilih Divisi Outlet --</option>
                                </select>
                                <small class="text-muted" style="font-size: 0.72rem;">Divisi internal pemesan di outlet ini</small>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold small text-secondary">Tanggal Permintaan <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="modal-edit-cold-tanggal" class="form-control rounded-3" required style="min-height: 40px;">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold small text-secondary">Estimasi Kirim <span class="text-danger">*</span></label>
                                <input type="date" name="estimasi_kirim" id="modal-edit-cold-estimasi" class="form-control rounded-3" required style="min-height: 40px;">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold small text-secondary">Catatan Permintaan (Opsional)</label>
                                <textarea name="catatan" id="modal-edit-cold-catatan" class="form-control rounded-3" rows="2" placeholder="Catatan khusus untuk tim produksi (cth: jangan terlalu manis, request batch baru, kirim pagi, dsb)..."></textarea>
                            </div>
                        </div>

                        {{-- SUGGESTION RESTOCK BOX DI DALAM MODAL EDIT --}}
                        <div id="modal-edit-cold-suggestion-box" class="card p-3 mb-3 bg-light border-warning" style="display: none; border-left: 4px solid #f59e0b !important; border-radius: 10px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div>
                                    <strong class="text-dark small d-flex align-items-center">
                                        <i class="bi bi-lightbulb-fill text-warning fs-6 me-1"></i>
                                        Saran Restock Cold Kitchen (<span id="modal-edit-cold-suggest-outlet-name"></span>)
                                    </strong>
                                    <span class="text-muted" style="font-size: 0.72rem;">Item di bawah batas minimum stock gudang outlet</span>
                                </div>
                                <button type="button" class="btn btn-xs btn-warning text-dark fw-bold shadow-sm py-1 px-2" id="modal-edit-cold-btn-apply-all-suggestions" style="font-size: 0.75rem; border-radius: 6px;">
                                    <i class="bi bi-plus-circle-fill me-1"></i> Gunakan Semua Saran Restock
                                </button>
                            </div>
                            <div id="modal-edit-cold-suggestion-list" class="d-flex flex-wrap gap-2 pt-1">
                                <!-- Dynamic suggestion pills -->
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 small text-uppercase">Daftar Barang / Item Pesanan Cold Kitchen</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">Pilih produk dan masukkan kuantitas dalam satuan Resep, Konversi Box/Pack/Ember, atau Satuan standar</small>
                            </div>
                        </div>

                        <div class="d-block d-md-none text-muted small mb-2" style="font-size: 0.72rem;">
                            <i class="bi bi-arrows-expand me-1"></i> Geser tabel ke samping untuk melihat seluruh kolom
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-bordered align-middle text-center mb-0 modal-table-cold" id="modal-table-edit-cold-items">
                                <thead class="bg-light font-weight-bold">
                                    <tr>
                                        <th class="text-start" style="width: 44%;">Nama Bahan / Barang</th>
                                        <th style="width: 13%;">Qty</th>
                                        <th style="width: 17%;">Satuan / Mode</th>
                                        <th style="width: 21%;">Total Qty (Konversi)</th>
                                        <th style="width: 5%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-edit-cold-item-rows">
                                    <!-- Populated dynamically via JS -->
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3" id="modal-btn-add-edit-cold-item" style="min-height: 36px;">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-3 d-flex justify-content-between flex-wrap gap-2">
                        <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal" style="min-height: 40px;">Batal</button>
                        <button type="submit" class="btn btn-custom-orange px-4 fw-bold shadow-sm" style="min-height: 40px;">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan Permintaan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Dropdown menu repositioning
        document.addEventListener('show.bs.dropdown', function (e) {
            var button = e.target;
            var menu = button.nextElementSibling;
            if (!menu || !menu.classList.contains('dropdown-menu-actions')) return;
            menu._originalNextSibling = menu.nextSibling;
            menu._originalParent = menu.parentNode;
            button._dropdownMenuRef = menu;
            document.body.appendChild(menu);
        });

        document.addEventListener('hidden.bs.dropdown', function (e) {
            var button = e.target;
            var menu = button._dropdownMenuRef;
            if (!menu || !menu._originalParent) return;
            menu._originalParent.insertBefore(menu, menu._originalNextSibling);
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

        // Recalculate subtotal in Set Harga Modal
        function recalcModalSubtotal(input) {
            var row = input.closest('tr');
            var qty = parseFloat(input.getAttribute('data-qty')) || 0;
            var harga = parseFloat(input.value) || 0;
            var subtotal = qty * harga;
            
            var subtotalCell = row.querySelector('.subtotal-cell');
            if (subtotalCell) {
                subtotalCell.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            }

            var modal = input.closest('.modal');
            if (modal) {
                var total = 0;
                var inputs = modal.querySelectorAll('.input-modal-harga');
                inputs.forEach(function(inp) {
                    var q = parseFloat(inp.getAttribute('data-qty')) || 0;
                    var h = parseFloat(inp.value) || 0;
                    total += (q * h);
                });
                var preview = modal.querySelector('.modal-total-preview');
                if (preview) {
                    preview.textContent = 'Rp ' + total.toLocaleString('id-ID');
                }
            }
        }

        function downloadColdOrderJpg(id, kode) {
            var el = document.getElementById('capture-cold-order-' + id);
            if (!el) return;

            html2canvas(el, {
                scale: 2,
                backgroundColor: '#ffffff'
            }).then(function (canvas) {
                var link = document.createElement('a');
                link.download = 'Permintaan-Cold-Kitchen-' + kode + '.jpg';
                link.href = canvas.toDataURL('image/jpeg', 0.95);
                link.click();
            }).catch(function (err) {
                alert('Gagal mendownload gambar: ' + err);
            });
        }

        // Bulk Selection, Delete & Dual-Tab Payment Logic
        document.addEventListener('DOMContentLoaded', function() {
            var checkAll = document.getElementById('checkAllPesanan');
            var checkAllMobile = document.getElementById('checkAllPesananMobile');
            var btnBulk = document.getElementById('btnBulkBayarPesanan');
            var btnBulkHapus = document.getElementById('btnBulkHapusPesanan');
            var countBadge = document.getElementById('countSelectedPesanan');
            var countBadgeHapus = document.getElementById('countSelectedHapusPesanan');

            function getUniqueSelectedCheckboxes() {
                var checkedCbs = document.querySelectorAll('.check-pesanan:checked');
                var seen = new Set();
                var result = [];
                checkedCbs.forEach(function(cb) {
                    if (!seen.has(cb.value)) {
                        seen.add(cb.value);
                        result.push(cb);
                    }
                });
                return result;
            }

            function updateBulkState() {
                var selected = getUniqueSelectedCheckboxes();
                var count = selected.length;
                if (countBadgeHapus) countBadgeHapus.textContent = count;
                if (countBadge) countBadge.textContent = count;

                if (count > 0) {
                    if (btnBulkHapus) {
                        btnBulkHapus.classList.remove('d-none');
                        btnBulkHapus.classList.add('d-inline-flex');
                    }
                    if (btnBulk) {
                        btnBulk.classList.remove('d-none');
                        btnBulk.classList.add('d-inline-flex');
                    }
                } else {
                    if (btnBulkHapus) {
                        btnBulkHapus.classList.add('d-none');
                        btnBulkHapus.classList.remove('d-inline-flex');
                    }
                    if (btnBulk) {
                        btnBulk.classList.add('d-none');
                        btnBulk.classList.remove('d-inline-flex');
                    }
                }

                var allEnabled = new Set();
                document.querySelectorAll('.check-pesanan:not([disabled])').forEach(function(cb) {
                    allEnabled.add(cb.value);
                });
                var isAllChecked = (allEnabled.size > 0 && count === allEnabled.size);
                if (checkAll) checkAll.checked = isAllChecked;
                if (checkAllMobile) checkAllMobile.checked = isAllChecked;
            }

            // Delegated change listener for checkboxes, syncing desktop & mobile instances
            document.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('check-pesanan')) {
                    var val = e.target.value;
                    var isChecked = e.target.checked;
                    document.querySelectorAll('.check-pesanan[value="' + val + '"]').forEach(function(cb) {
                        cb.checked = isChecked;
                    });
                    updateBulkState();
                }
            });

            if (checkAll) {
                checkAll.addEventListener('change', function() {
                    var isChecked = this.checked;
                    if (checkAllMobile) checkAllMobile.checked = isChecked;
                    document.querySelectorAll('.check-pesanan').forEach(function(cb) {
                        if (!cb.disabled) cb.checked = isChecked;
                    });
                    updateBulkState();
                });
            }

            if (checkAllMobile) {
                checkAllMobile.addEventListener('change', function() {
                    var isChecked = this.checked;
                    if (checkAll) checkAll.checked = isChecked;
                    document.querySelectorAll('.check-pesanan').forEach(function(cb) {
                        if (!cb.disabled) cb.checked = isChecked;
                    });
                    updateBulkState();
                });
            }

            // Handler Modal Hapus Massal di Halaman Pesanan
            var modalBulkHapus = document.getElementById('modalBulkHapusPesanan');
            if (modalBulkHapus) {
                modalBulkHapus.addEventListener('show.bs.modal', function() {
                    var selected = getUniqueSelectedCheckboxes();
                    var containerInputs = document.getElementById('bulkHapusPesananHiddenInputs');
                    var listContainer = document.getElementById('bulkHapusPesananOrdersList');
                    var countText = document.getElementById('bulkHapusPesananCountText');
                    var confirmCheck = document.getElementById('confirmBulkHapusPesananCheck');

                    if (confirmCheck) confirmCheck.checked = false;
                    if (containerInputs) containerInputs.innerHTML = '';
                    if (listContainer) listContainer.innerHTML = '';
                    if (countText) countText.textContent = selected.length;

                    selected.forEach(function(cb, idx) {
                        var id = cb.value;
                        var kode = cb.getAttribute('data-kode') || '';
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

            // Populate dual-tab bulk modal on show
            var modalBulk = document.getElementById('modalBulkBayarPesanan');
            if (modalBulk) {
                modalBulk.addEventListener('show.bs.modal', function() {
                    var selected = getUniqueSelectedCheckboxes();
                    var containerInputs = document.getElementById('bulkColdHiddenInputs');
                    var ordersTbody = document.getElementById('bulkColdOrdersTableBody');
                    var itemsTbody = document.getElementById('bulkColdItemsTableBody');

                    containerInputs.innerHTML = '';
                    ordersTbody.innerHTML = '';
                    itemsTbody.innerHTML = '';

                    var totalTagihanSemua = 0;
                    var totalSisaSemua = 0;
                    var aggregatedItems = {};
                    var totalQtyAllItems = 0;

                    selected.forEach(function(cb, index) {
                        var id = cb.value;
                        var kode = cb.getAttribute('data-kode');
                        var customer = cb.getAttribute('data-customer');
                        var tanggal = cb.getAttribute('data-tanggal') || '-';
                        var statusProd = cb.getAttribute('data-status-produksi') || '-';
                        var total = parseFloat(cb.getAttribute('data-total')) || 0;
                        var sisa = parseFloat(cb.getAttribute('data-sisa')) || 0;

                        totalTagihanSemua += total;
                        totalSisaSemua += sisa;

                        // Hidden input
                        var hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'pesanan_ids[]';
                        hidden.value = id;
                        containerInputs.appendChild(hidden);

                        // Tab 1 Row
                        var trOrder = document.createElement('tr');
                        trOrder.innerHTML = `
                            <td>${index + 1}</td>
                            <td class="text-start font-monospace fw-bold text-dark">#${kode}</td>
                            <td>${tanggal}</td>
                            <td><span class="badge bg-light text-dark border">${customer}</span></td>
                            <td><span class="badge bg-info-subtle text-dark border">${statusProd}</span></td>
                            <td class="text-end">Rp ${total.toLocaleString('id-ID')}</td>
                            <td class="text-end text-success fw-bold">Rp ${sisa.toLocaleString('id-ID')}</td>
                        `;
                        ordersTbody.appendChild(trOrder);

                        // Parse items for Tab 2
                        var itemsData = [];
                        try {
                            itemsData = JSON.parse(cb.getAttribute('data-items') || '[]');
                        } catch(e) {
                            itemsData = [];
                        }

                        itemsData.forEach(function(it) {
                            var bId = it.barang_id;
                            totalQtyAllItems += it.qty;

                            if (!aggregatedItems[bId]) {
                                aggregatedItems[bId] = {
                                    kode: it.kode_barang,
                                    nama: it.nama_barang,
                                    satuan: it.satuan,
                                    totalQty: 0,
                                    totalSubtotal: 0,
                                    ordersBreakdown: []
                                };
                            }
                            aggregatedItems[bId].totalQty += it.qty;
                            aggregatedItems[bId].totalSubtotal += it.subtotal;
                            aggregatedItems[bId].ordersBreakdown.push({
                                kode: kode,
                                customer: customer,
                                qty: it.qty,
                                satuan: it.satuan
                            });
                        });
                    });

                    // Render Tab 2 Rows
                    var itemKeys = Object.keys(aggregatedItems);
                    var itemIndex = 1;
                    var totalItemSubtotalAll = 0;

                    itemKeys.forEach(function(bId) {
                        var it = aggregatedItems[bId];
                        totalItemSubtotalAll += it.totalSubtotal;

                        var breakdownHtml = it.ordersBreakdown.map(function(ob) {
                            var qtyStr = (ob.qty % 1 === 0) ? ob.qty : ob.qty.toFixed(2);
                            return `<span class="badge bg-white text-dark border me-1 mb-1 font-monospace" style="font-size:10px;">#${ob.kode}: <strong>${qtyStr}</strong> ${ob.satuan}</span>`;
                        }).join(' ');

                        var totalQtyFmt = (it.totalQty % 1 === 0) ? it.totalQty.toLocaleString('id-ID') : it.totalQty.toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 2});

                        var trItem = document.createElement('tr');
                        trItem.innerHTML = `
                            <td>${itemIndex++}</td>
                            <td class="font-monospace fw-bold text-secondary">${it.kode}</td>
                            <td class="text-start fw-bold text-dark">${it.nama}</td>
                            <td><span class="badge bg-secondary-subtle text-secondary">${it.satuan}</span></td>
                            <td class="text-end fw-bold text-primary">${totalQtyFmt}</td>
                            <td class="text-start">${breakdownHtml}</td>
                            <td class="text-end fw-bold text-success">Rp ${it.totalSubtotal.toLocaleString('id-ID')}</td>
                        `;
                        itemsTbody.appendChild(trItem);
                    });

                    // Summary counts
                    document.getElementById('bulkSelectedCountCold').textContent = selected.length;
                    document.getElementById('bulkTotalBayarDisplayCold').textContent = 'Rp ' + totalSisaSemua.toLocaleString('id-ID');
                    document.getElementById('bulkColdSubmitTotalText').textContent = 'Rp ' + totalSisaSemua.toLocaleString('id-ID');
                    document.getElementById('bulkTabColdOrderCount').textContent = selected.length;
                    document.getElementById('bulkTabColdItemCount').textContent = itemKeys.length;
                    document.getElementById('bulkTotalItemsSummaryCold').textContent = itemKeys.length + ' Jenis Barang';
                    document.getElementById('bulkTotalQtySummaryCold').textContent = totalQtyAllItems.toLocaleString('id-ID');

                    document.getElementById('bulkColdTfootTotalTagihan').textContent = 'Rp ' + totalTagihanSemua.toLocaleString('id-ID');
                    document.getElementById('bulkColdTfootTotalSisa').textContent = 'Rp ' + totalSisaSemua.toLocaleString('id-ID');

                    document.getElementById('bulkColdTfootTotalQty').textContent = totalQtyAllItems.toLocaleString('id-ID');
                    document.getElementById('bulkColdTfootItemTypes').textContent = itemKeys.length;
                    document.getElementById('bulkColdTfootTotalItemSubtotal').textContent = 'Rp ' + totalItemSubtotalAll.toLocaleString('id-ID');
                });
            }
        });

        // ==========================================
        // ==========================================
        // SCRIPT MODAL CREATE & EDIT COLD KITCHEN ORDER
        // ==========================================
        @php
            $coldOrdersEditArray = [];
            foreach ($pesanan as $pItem) {
                $pDetails = [];
                foreach ($pItem->details as $d) {
                    $itemObj = $d->produk;
                    $outQty = floatval($itemObj->resepBtklBop->output_qty ?? 0);
                    $outSatuan = $itemObj->resepBtklBop->satuan_output ?? ($itemObj->satuan ?? '');
                    $pSatuanKonversi = $itemObj->satuan_pembelian ? strtoupper($itemObj->satuan_pembelian) : '';
                    $pKonversiVal = floatval($itemObj->konversi_pembelian ?? 1);

                    $initMode = 'satuan';
                    $initQty = (float)$d->qty;
                    if ($pSatuanKonversi && $pKonversiVal > 1 && fmod($d->qty, $pKonversiVal) == 0 && $d->qty >= $pKonversiVal) {
                        $initMode = 'konversi';
                        $initQty = $d->qty / $pKonversiVal;
                    } elseif ($outQty > 0 && fmod($d->qty, $outQty) == 0 && $d->qty >= $outQty) {
                        $initMode = 'resep';
                        $initQty = $d->qty / $outQty;
                    }

                    $pDetails[] = [
                        'id'              => $d->id,
                        'produk_id'       => $d->produk_id,
                        'qty'             => $initQty,
                        'order_mode'      => $initMode,
                        'harga'           => (float)($d->harga ?? 0),
                        'subtotal'        => (float)($d->subtotal ?? 0),
                        'satuan'          => $itemObj->satuan ?? '',
                        'output_qty'      => $outQty,
                        'satuan_output'   => $outSatuan,
                        'satuan_konversi' => $pSatuanKonversi,
                        'konversi'        => $pKonversiVal,
                        'kode_barang'     => $itemObj->kode_barang ?? '',
                        'nama_barang'     => $itemObj->nama ?? '',
                    ];
                }
                $coldOrdersEditArray[$pItem->id] = [
                    'id'             => $pItem->id,
                    'kode_pesanan'   => $pItem->kode_pesanan,
                    'customer_id'    => $pItem->customer_id,
                    'divisi_id'      => $pItem->divisi_id,
                    'tanggal'        => date('Y-m-d', strtotime($pItem->tanggal)),
                    'estimasi_kirim' => $pItem->estimasi_kirim ? date('Y-m-d', strtotime($pItem->estimasi_kirim)) : '',
                    'catatan'        => $pItem->catatan ?? '',
                    'details'        => $pDetails,
                ];
            }
        @endphp
        window.coldOrdersEditData = @json($coldOrdersEditArray);

        document.addEventListener('DOMContentLoaded', function() {
            const tableBodyCold = document.getElementById('modal-cold-item-rows');
            // Data master produk Cold Kitchen beserta relasi alokasi divisi
            window.allColdProductsData = @json($coldProductsData ?? []);

            const btnAddCold = document.getElementById('modal-btn-add-cold-item');
            const customerSelectCold = document.getElementById('modal-select-customer-cold');
            const divisiSelectCold = document.getElementById('modal-select-divisi-cold');
            const suggestionBoxCold = document.getElementById('modal-cold-suggestion-box');
            const suggestionListCold = document.getElementById('modal-cold-suggestion-list');
            const suggestionOutletNameCold = document.getElementById('modal-cold-suggest-outlet-name');
            const btnApplyAllCold = document.getElementById('modal-cold-btn-apply-all-suggestions');

            let currentSuggestionsCold = [];

            function ensureSelect2(fn) {
                if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
                    fn();
                } else {
                    window.addEventListener('load', fn);
                }
            }

            // ==========================================
            // FIX BOOTSTRAP 5 FOCUS TRAP UNTUK SELECT2 SEARCH INPUT
            // ==========================================
            // Menangkap event focusin di phase capturing agar modal Bootstrap tidak mencuri fokus dari input pencarian Select2
            document.addEventListener('focusin', function(e) {
                if (e.target && (
                    e.target.classList.contains('select2-search__field') ||
                    (e.target.closest && (e.target.closest('.select2-container') || e.target.closest('.select2-dropdown') || e.target.closest('.select2-search')))
                )) {
                    e.stopImmediatePropagation();
                }
            }, true);

            if (typeof $ !== 'undefined') {
                $(document).on('select2:open', function() {
                    setTimeout(function() {
                        const searchInput = document.querySelector('.select2-container--open .select2-search__field');
                        if (searchInput) {
                            searchInput.focus();
                        }
                    }, 60);
                });

                if (typeof $.fn.modal !== 'undefined' && $.fn.modal.Constructor) {
                    $.fn.modal.Constructor.prototype.enforceFocus = function() {};
                    if ($.fn.modal.Constructor.prototype._enforceFocus) {
                        $.fn.modal.Constructor.prototype._enforceFocus = function() {};
                    }
                }
            }

            // Fungsi filter produk sesuai tagging divisi dan outlet pemesan
            function getFilteredColdProducts(customerId, divisiId) {
                if (!customerId) return [];
                
                const custOption = document.querySelector(`#modal-select-customer-cold option[value="${customerId}"], #modal-select-customer-edit-cold option[value="${customerId}"]`);
                if (!custOption) return [];
                
                const gudangId = parseInt(custOption.getAttribute('data-gudang-id'));
                const hasDivisi = custOption.getAttribute('data-has-divisi') === '1';
                const targetDivisiId = divisiId ? parseInt(divisiId) : null;

                if (!gudangId) return [];
                
                // Jika outlet memiliki divisi namun divisi pemesan belum dipilih, jangan tampilkan item
                if (hasDivisi && !targetDivisiId) {
                    return [];
                }

                if (!window.allColdProductsData || !Array.isArray(window.allColdProductsData)) {
                    return [];
                }

                return window.allColdProductsData.filter(item => {
                    if (!item.tags || !Array.isArray(item.tags)) return false;
                    return item.tags.some(tag => {
                        if (tag.gudang_id !== gudangId) return false;
                        if (hasDivisi && targetDivisiId) {
                            return tag.divisi_id === targetDivisiId || tag.divisi_id === null;
                        }
                        return true;
                    });
                });
            }

            function updateModalDivisiOptions(divisiList) {
                const divisiWrapper = document.getElementById('modal-cold-divisi-wrapper');
                const customerCol = document.getElementById('modal-cold-customer-col');
                const divisiSelect = document.getElementById('modal-select-divisi-cold');
                if (!divisiWrapper || !divisiSelect) return;

                divisiSelect.innerHTML = '<option value="">-- Pilih Divisi Outlet --</option>';

                if (divisiList && divisiList.length > 0) {
                    divisiList.forEach(div => {
                        const opt = document.createElement('option');
                        opt.value = div.id;
                        opt.textContent = div.nama + (div.keterangan ? ' (' + div.keterangan + ')' : '');
                        divisiSelect.appendChild(opt);
                    });
                    divisiWrapper.style.display = 'block';
                    if (customerCol) {
                        customerCol.className = 'col-md-6';
                    }
                } else {
                    divisiWrapper.style.display = 'none';
                    if (customerCol) {
                        customerCol.className = 'col-md-12';
                    }
                    divisiSelect.value = '';
                }
            }

            // Auto focus search field saat Select2 dibuka
            if (typeof $ !== 'undefined') {
                $(document).on('select2:open', function() {
                    const searchField = document.querySelector('.select2-container--open .select2-search__field');
                    if (searchField) {
                        searchField.focus();
                    }
                });
            }

            function initSelect2CustomerCold() {
                if (!customerSelectCold || typeof $ === 'undefined' || !$.fn.select2) return;
                const $cust = $(customerSelectCold);
                if ($cust.data('select2')) {
                    $cust.select2('destroy');
                }

                $cust.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $(document.body),
                    dropdownCssClass: 'select2-dropdown-customer-cold',
                    width: '100%',
                    placeholder: '-- Cari / Pilih Outlet / Konsumen --',
                    allowClear: true
                }).off('change.cold').on('change.cold', function() {
                    const val = $(this).val();
                    if (!val) {
                        updateModalDivisiOptions([]);
                        resetAndReloadColdItems();
                        fetchColdSuggestions('');
                        return;
                    }
                    const opt = customerSelectCold.querySelector(`option[value="${val}"]`);
                    if (opt && opt.getAttribute('data-divisis')) {
                        try {
                            const divisis = JSON.parse(opt.getAttribute('data-divisis'));
                            updateModalDivisiOptions(divisis);
                        } catch (e) {
                            updateModalDivisiOptions([]);
                        }
                    } else {
                        updateModalDivisiOptions([]);
                    }
                    // Reset baris item dan reload sesuai outlet/divisi baru
                    resetAndReloadColdItems();
                    fetchColdSuggestions(val);
                });

                if ($cust.val()) {
                    const opt = customerSelectCold.querySelector(`option[value="${$cust.val()}"]`);
                    if (opt && opt.getAttribute('data-divisis')) {
                        try {
                            const divisis = JSON.parse(opt.getAttribute('data-divisis'));
                            updateModalDivisiOptions(divisis);
                        } catch (e) {
                            updateModalDivisiOptions([]);
                        }
                    }
                }
            }

            // Event listener saat Divisi Pemesan diubah -> otomatis reset baris item dan reload produk
            if (divisiSelectCold) {
                divisiSelectCold.addEventListener('change', function() {
                    resetAndReloadColdItems();
                });
            }

            function formatColdProductOption(data) {
                if (!data.id) return data.text;
                const el = data.element;
                if (!el) return data.text;

                const kode = el.getAttribute('data-kode') || '';
                const nama = el.getAttribute('data-nama') || data.text;
                const info = el.getAttribute('data-info') || '';

                const $wrapper = $(`
                    <div class="d-flex justify-content-between align-items-center gap-2" style="font-size: 0.82rem;">
                        <div class="d-flex align-items-center text-truncate me-1">
                            <span class="badge bg-secondary-subtle text-secondary-emphasis border me-2 font-monospace px-1.5 py-0.5" style="font-size: 0.70rem; min-width: 52px; text-align: center;">${kode}</span>
                            <span class="fw-semibold text-dark text-truncate">${nama}</span>
                        </div>
                        ${info ? `<span class="badge bg-light text-muted border px-1.5 py-0.5 flex-shrink-0" style="font-size: 0.68rem; font-weight: 500;">${info}</span>` : ''}
                    </div>
                `);
                return $wrapper;
            }

            function formatColdProductSelection(data) {
                if (!data.id) return data.text;
                const el = data.element;
                if (!el) return data.text;
                const kode = el.getAttribute('data-kode');
                const nama = el.getAttribute('data-nama');
                if (kode && nama) {
                    return `${kode} - ${nama}`;
                }
                return data.text;
            }

            function initSelect2Cold(selectEl, placeholderText) {
                if (!selectEl || typeof $ === 'undefined' || !$.fn.select2) return null;
                const $el = $(selectEl);
                if ($el.data('select2')) {
                    $el.select2('destroy');
                }

                $el.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $(document.body),
                    dropdownCssClass: 'select2-dropdown-produk-cold',
                    width: '100%',
                    placeholder: placeholderText || '-- Cari / Ketik Kode atau Nama Barang --',
                    allowClear: true,
                    templateResult: formatColdProductOption,
                    templateSelection: formatColdProductSelection
                }).off('change.cold').on('change.cold', function() {
                    const row = selectEl.closest('tr');
                    updateColdModeOptions(row);
                    updateColdKonversi(row);
                }).off('select2:open.cold').on('select2:open.cold', function() {
                    const row = selectEl.closest('tr');
                    if (row) row.classList.add('select2-row-active');
                }).off('select2:close.cold').on('select2:close.cold', function() {
                    const row = selectEl.closest('tr');
                    if (row) row.classList.remove('select2-row-active');
                });
                return $el;
            }

            // Close select2 dropdown when modal scrolls to avoid detached positioning
            if (typeof $ !== 'undefined') {
                $('#modalCreateColdOrder').on('scroll', function() {
                    if ($('.select2-container--open').length) {
                        $('.modal-select-produk-cold, #modal-select-customer-cold').select2('close');
                    }
                });
            }

            function updateSelectOptions(selectEl, products, placeholderText, isDisabled = false) {
                if (!selectEl) return;
                const $sel = $(selectEl);
                if ($sel.data('select2')) {
                    try { $sel.select2('destroy'); } catch(e) {}
                }

                selectEl.innerHTML = '';
                
                // Placeholder option
                const defaultOpt = document.createElement('option');
                defaultOpt.value = '';
                defaultOpt.textContent = placeholderText;
                selectEl.appendChild(defaultOpt);

                if (products && products.length > 0) {
                    products.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.setAttribute('data-kode', item.kode);
                        opt.setAttribute('data-nama', item.nama);
                        opt.setAttribute('data-info', item.info || '');
                        opt.setAttribute('data-satuan', item.satuan || '');
                        opt.setAttribute('data-output-qty', item.output_qty || 0);
                        opt.setAttribute('data-satuan-output', item.satuan_output || '');
                        opt.setAttribute('data-satuan-konversi', item.satuan_konversi || '');
                        opt.setAttribute('data-konversi', item.konversi || 1);
                        opt.textContent = `${item.kode} - ${item.nama}` + (item.info ? ` (${item.info})` : '');
                        selectEl.appendChild(opt);
                    });
                }

                selectEl.disabled = isDisabled;
                initSelect2Cold(selectEl, placeholderText);
            }

            function resetAndReloadColdItems() {
                if (!tableBodyCold) return;
                
                // Ambil customer_id dan divisi_id saat ini
                const customerId = customerSelectCold ? customerSelectCold.value : '';
                const divisiId = divisiSelectCold ? divisiSelectCold.value : '';
                
                const custOption = customerId ? document.querySelector(`#modal-select-customer-cold option[value="${customerId}"]`) : null;
                const hasDivisi = custOption ? (custOption.getAttribute('data-has-divisi') === '1') : false;

                let placeholder = '-- Pilih Outlet / Konsumen Pemesan terlebih dahulu --';
                let isSelectDisabled = true;

                if (!customerId) {
                    placeholder = '-- Pilih Outlet / Konsumen Pemesan terlebih dahulu --';
                    isSelectDisabled = true;
                } else if (hasDivisi && !divisiId) {
                    placeholder = '-- Pilih Divisi Pemesan terlebih dahulu --';
                    isSelectDisabled = true;
                } else {
                    placeholder = '-- Cari / Ketik Kode atau Nama Barang --';
                    isSelectDisabled = false;
                }

                const filteredProducts = getFilteredColdProducts(customerId, divisiId);
                if (customerId && (!hasDivisi || divisiId) && filteredProducts.length === 0) {
                    placeholder = '-- Tidak ada barang yang dialokasikan untuk divisi ini --';
                    isSelectDisabled = true;
                }

                // Bersihkan baris lama
                tableBodyCold.querySelectorAll('.modal-select-produk-cold').forEach(sel => {
                    if (typeof $ !== 'undefined' && $(sel).data('select2')) {
                        try { $(sel).select2('destroy'); } catch(e) {}
                    }
                });

                // Reset tabel ke 1 baris awal bersih
                tableBodyCold.innerHTML = `
                    <tr>
                        <td class="text-start position-relative">
                            <div class="cold-select-wrapper position-relative w-100">
                                <select name="produk_id[]" class="form-select form-select-sm modal-select-produk-cold" required style="width: 100%;" ${isSelectDisabled ? 'disabled' : ''}>
                                    <option value="">${placeholder}</option>
                                </select>
                            </div>
                        </td>
                        <td>
                            <input type="number" step="any" min="0.01" name="qty[]" class="form-control form-control-sm text-end modal-input-cold-qty fw-bold" placeholder="0" required ${isSelectDisabled ? 'disabled' : ''}>
                        </td>
                        <td>
                            <select name="order_mode[]" class="form-select form-select-sm modal-select-cold-mode text-center fw-bold" ${isSelectDisabled ? 'disabled' : ''}>
                                <option value="resep">Resep</option>
                                <option value="satuan">Satuan</option>
                                <option value="konversi">Konversi</option>
                            </select>
                        </td>
                        <td>
                            <div class="modal-cold-konversi-info small text-start p-1 px-2 bg-light rounded border">
                                <span class="text-muted">-</span>
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger modal-btn-remove-cold-row" disabled>
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;

                const firstSelect = tableBodyCold.querySelector('.modal-select-produk-cold');
                updateSelectOptions(firstSelect, filteredProducts, placeholder, isSelectDisabled);
                checkColdRows();
            }

            function updateColdModeOptions(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk-cold');
                const modeEl = row.querySelector('.modal-select-cold-mode');
                if (!selectEl || !modeEl) return;

                const selected = selectEl.options[selectEl.selectedIndex];
                const satuanUtama = (selected && selectEl.value) ? (selected.getAttribute('data-satuan') || 'Satuan') : 'Satuan';
                const outputQty = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-output-qty') || 0) : 0;
                const satuanKonversi = (selected && selectEl.value) ? (selected.getAttribute('data-satuan-konversi') || '') : '';
                const konversiVal = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-konversi') || 1) : 1;

                const currentVal = modeEl.value;
                modeEl.innerHTML = '';

                if (satuanKonversi && konversiVal > 1) {
                    const optKonversi = new Option(satuanKonversi + ' (' + konversiVal.toLocaleString('id-ID') + ' ' + satuanUtama + ')', 'konversi');
                    modeEl.add(optKonversi);
                }

                if (outputQty > 0) {
                    const optResep = new Option('Resep', 'resep');
                    modeEl.add(optResep);
                }

                const optSatuan = new Option(satuanUtama, 'satuan');
                modeEl.add(optSatuan);

                if (currentVal === 'konversi' && satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else if (currentVal === 'resep' && outputQty > 0) {
                    modeEl.value = 'resep';
                } else if (satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else if (outputQty > 0) {
                    modeEl.value = 'resep';
                } else {
                    modeEl.value = 'satuan';
                }
            }

            function updateColdKonversi(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk-cold');
                const modeEl = row.querySelector('.modal-select-cold-mode');
                const qtyEl = row.querySelector('.modal-input-cold-qty');
                const infoEl = row.querySelector('.modal-cold-konversi-info');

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
            if (tableBodyCold) {
                tableBodyCold.addEventListener('click', function(e) {
                    const btnRemove = e.target.closest('.modal-btn-remove-cold-row');
                    if (btnRemove && !btnRemove.disabled) {
                        const row = btnRemove.closest('tr');
                        if (row) {
                            const selectEl = row.querySelector('.modal-select-produk-cold');
                            if (selectEl && typeof $ !== 'undefined' && $(selectEl).data('select2')) {
                                $(selectEl).select2('destroy');
                            }
                            row.remove();
                            checkColdRows();
                        }
                    }
                });

                tableBodyCold.addEventListener('change', function(e) {
                    if (e.target.classList.contains('modal-select-cold-mode')) {
                        updateColdKonversi(e.target.closest('tr'));
                    }
                });

                tableBodyCold.addEventListener('input', function(e) {
                    if (e.target.classList.contains('modal-input-cold-qty')) {
                        updateColdKonversi(e.target.closest('tr'));
                    }
                });
            }

            function checkColdRows() {
                if (!tableBodyCold) return;
                const rows = tableBodyCold.querySelectorAll('tr');
                rows.forEach(r => {
                    const btnRemove = r.querySelector('.modal-btn-remove-cold-row');
                    if (btnRemove) {
                        btnRemove.disabled = (rows.length === 1);
                    }
                });
            }

            // Tambah baris item baru
            function addColdItemRow(produkId = '', qty = '', satuan = '') {
                if (!tableBodyCold) return null;
                
                const customerId = customerSelectCold ? customerSelectCold.value : '';
                const divisiId = divisiSelectCold ? divisiSelectCold.value : '';
                const custOption = customerId ? document.querySelector(`#modal-select-customer-cold option[value="${customerId}"]`) : null;
                const hasDivisi = custOption ? (custOption.getAttribute('data-has-divisi') === '1') : false;

                if (!customerId) {
                    alert('Silakan pilih Outlet / Konsumen Pemesan terlebih dahulu sebelum menambah baris item.');
                    return null;
                }
                if (hasDivisi && !divisiId) {
                    alert('Silakan pilih Divisi Pemesan terlebih dahulu sebelum menambah baris item.');
                    return null;
                }

                const filteredProducts = getFilteredColdProducts(customerId, divisiId);
                if (filteredProducts.length === 0) {
                    alert('Tidak ada barang yang dialokasikan untuk divisi ini.');
                    return null;
                }

                const rows = tableBodyCold.querySelectorAll('tr');
                let targetRow = null;

                // Gunakan baris pertama jika belum dipilih produknya
                if (rows.length === 1) {
                    const firstSelect = rows[0].querySelector('.modal-select-produk-cold');
                    const firstQty = rows[0].querySelector('.modal-input-cold-qty');
                    if (!firstSelect.value && (!firstQty.value || parseFloat(firstQty.value) === 0)) {
                        targetRow = rows[0];
                    }
                }

                if (!targetRow) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="text-start position-relative">
                            <div class="cold-select-wrapper position-relative w-100">
                                <select name="produk_id[]" class="form-select form-select-sm modal-select-produk-cold" required style="width: 100%;">
                                </select>
                            </div>
                        </td>
                        <td>
                            <input type="number" step="any" min="0.01" name="qty[]" class="form-control form-control-sm text-end modal-input-cold-qty fw-bold" placeholder="0" required>
                        </td>
                        <td>
                            <select name="order_mode[]" class="form-select form-select-sm modal-select-cold-mode text-center fw-bold">
                                <option value="resep">Resep</option>
                                <option value="satuan">Satuan</option>
                                <option value="konversi">Konversi</option>
                            </select>
                        </td>
                        <td>
                            <div class="modal-cold-konversi-info small text-start p-1 px-2 bg-light rounded border">
                                <span class="text-muted">-</span>
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger modal-btn-remove-cold-row">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `;
                    tableBodyCold.appendChild(tr);
                    targetRow = tr;
                }

                const select = targetRow.querySelector('.modal-select-produk-cold');
                const inputQty = targetRow.querySelector('.modal-input-cold-qty');

                updateSelectOptions(select, filteredProducts, '-- Cari / Ketik Kode atau Nama Barang --');

                if (inputQty && qty !== '') {
                    inputQty.value = qty;
                }

                if (select) {
                    if (produkId) {
                        $(select).val(String(produkId)).trigger('change');
                    } else {
                        $(select).val('').trigger('change');
                    }
                }
                updateColdModeOptions(targetRow);
                updateColdKonversi(targetRow);

                checkColdRows();
                return targetRow;
            }
            window.addColdItemRow = addColdItemRow;

            // Tombol Tambah Baris manual
            if (btnAddCold) {
                btnAddCold.addEventListener('click', function() {
                    const custId = customerSelectCold ? customerSelectCold.value : '';
                    if (!custId) {
                        alert('Silakan pilih Outlet / Konsumen Pemesan terlebih dahulu.');
                        if (typeof $ !== 'undefined' && $(customerSelectCold).data('select2')) {
                            $(customerSelectCold).select2('open');
                        }
                        return;
                    }
                    addColdItemRow();
                });
            }

            // Init Select2 di modal customer dan produk saat modal dibuka
            var modalCreateCold = document.getElementById('modalCreateColdOrder');
            if (modalCreateCold) {
                modalCreateCold.addEventListener('shown.bs.modal', function() {
                    // Hapus tabindex dan matikan focus trap agar Select2 input pencarian dapat diketik normal
                    modalCreateCold.removeAttribute('tabindex');
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const bsModal = bootstrap.Modal.getInstance(modalCreateCold);
                        if (bsModal && bsModal._focustrap && typeof bsModal._focustrap.deactivate === 'function') {
                            bsModal._focustrap.deactivate();
                        }
                    }
                    ensureSelect2(function() {
                        initSelect2CustomerCold();
                        resetAndReloadColdItems();
                    });
                });

                modalCreateCold.addEventListener('hidden.bs.modal', function() {
                    // Kembalikan tabindex agar aksesibilitas terjaga
                    modalCreateCold.setAttribute('tabindex', '-1');

                    // 1. Tutup dropdown Select2 aktif
                    if (typeof $ !== 'undefined' && $.fn.select2) {
                        $('.modal-select-produk-cold, #modal-select-customer-cold').select2('close');
                    }

                    // 2. Reset form
                    const form = document.getElementById('modal-form-cold-order');
                    if (form) {
                        form.reset();
                    }

                    // 3. Reset nilai Select2 Customer
                    if (customerSelectCold && typeof $ !== 'undefined' && $(customerSelectCold).data('select2')) {
                        $(customerSelectCold).val('').trigger('change.select2');
                    }

                    // 4. Sembunyikan divisi dan kembalikan kolom customer ke col-md-12
                    updateModalDivisiOptions([]);

                    // 5. Sembunyikan dan kosongkan suggestion box
                    if (suggestionBoxCold) suggestionBoxCold.style.display = 'none';
                    if (suggestionListCold) suggestionListCold.innerHTML = '';
                    currentSuggestionsCold = [];

                    // 6. Kembalikan tabel ke 1 baris awal bersih
                    resetAndReloadColdItems();
                });
            }

            // Fetch suggestions saat customer dipilih
            function fetchColdSuggestions(customerId, autoApply = false) {
                if (!customerId || !suggestionBoxCold) {
                    if (suggestionBoxCold) suggestionBoxCold.style.display = 'none';
                    if (suggestionListCold) suggestionListCold.innerHTML = '';
                    currentSuggestionsCold = [];
                    return;
                }

                fetch("{{ route('pesanan.suggestions') }}?customer_id=" + customerId)
                    .then(res => res.json())
                    .then(data => {
                        currentSuggestionsCold = data.suggestions || [];
                        if (suggestionOutletNameCold) suggestionOutletNameCold.innerText = data.outlet_name || '';
                        if (data.divisi_list !== undefined) {
                            updateModalDivisiOptions(data.divisi_list);
                        }

                        if (currentSuggestionsCold.length > 0) {
                            suggestionBoxCold.style.display = 'block';
                            suggestionListCold.innerHTML = '';

                            currentSuggestionsCold.forEach(item => {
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
                                    addColdItemRow(item.barang_id, item.suggested_qty, item.satuan);
                                    pill.classList.remove('bg-white');
                                    pill.classList.add('bg-warning-subtle');
                                    this.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                                    this.disabled = true;
                                });

                                suggestionListCold.appendChild(pill);
                            });

                            if (autoApply) {
                                applyAllColdSuggestions();
                            }
                        } else {
                            suggestionBoxCold.style.display = 'none';
                            suggestionListCold.innerHTML = '';
                        }
                    })
                    .catch(() => {
                        if (suggestionBoxCold) suggestionBoxCold.style.display = 'none';
                    });
            }

            function applyAllColdSuggestions() {
                if (!currentSuggestionsCold.length || !tableBodyCold) return;
                
                const rows = tableBodyCold.querySelectorAll('tr');
                rows.forEach((r, idx) => {
                    if (idx > 0) {
                        const sel = r.querySelector('.modal-select-produk-cold');
                        if (sel && typeof $ !== 'undefined' && $(sel).data('select2')) {
                            $(sel).select2('destroy');
                        }
                        r.remove();
                    }
                });
                const firstRow = tableBodyCold.querySelector('tr');
                const firstSelect = firstRow.querySelector('.modal-select-produk-cold');
                if (firstSelect) {
                    if (typeof $ !== 'undefined' && $(firstSelect).data('select2')) {
                        $(firstSelect).val('').trigger('change');
                    } else {
                        firstSelect.value = '';
                    }
                }
                const firstQty = firstRow.querySelector('.modal-input-cold-qty');
                if (firstQty) firstQty.value = '';

                currentSuggestionsCold.forEach(item => {
                    addColdItemRow(item.barang_id, item.suggested_qty, item.satuan);
                });

                if (suggestionListCold) {
                    suggestionListCold.querySelectorAll('.btn-add-single-suggest').forEach(btn => {
                        btn.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                        btn.disabled = true;
                    });
                }
            }

            if (btnApplyAllCold) {
                btnApplyAllCold.addEventListener('click', applyAllColdSuggestions);
            }

            if (btnAddCold) {
                btnAddCold.onclick = function(e) {
                    if (e) e.preventDefault();
                    addColdItemRow();
                };
            }

            // Handler tombol quick suggestion di banner atas
            document.querySelectorAll('.btn-quick-suggest-order').forEach(btn => {
                btn.addEventListener('click', function() {
                    const custId = this.getAttribute('data-customer-id');
                    if (customerSelectCold) {
                        if (typeof $ !== 'undefined' && $(customerSelectCold).data('select2')) {
                            $(customerSelectCold).val(custId).trigger('change');
                        } else {
                            customerSelectCold.value = custId;
                        }
                    }
                    const modalEl = document.getElementById('modalCreateColdOrder');
                    if (modalEl) {
                        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modalInstance.show();
                    }
                    fetchColdSuggestions(custId, true);
                });
            });

            // Sinkronisasi tanggal order ke estimasi kirim agar tidak lebih lampau
            const inputTanggalModal = document.querySelector('#modalCreateColdOrder input[name="tanggal"]');
            const inputEstimasiModal = document.querySelector('#modalCreateColdOrder input[name="estimasi_kirim"]');
            if (inputTanggalModal && inputEstimasiModal) {
                inputTanggalModal.addEventListener('change', function() {
                    if (!inputEstimasiModal.value || inputEstimasiModal.value < this.value) {
                        inputEstimasiModal.value = this.value;
                    }
                });
            }

            // ==========================================
            // LOGIKA KOMPONEN MODAL EDIT COLD ORDER
            // ==========================================
            const modalEditCold = document.getElementById('modalEditColdOrder');
            const formEditCold = document.getElementById('modal-form-edit-cold-order');
            const badgeKodeEditCold = document.getElementById('modal-edit-cold-badge-kode');
            const inputKodeEditCold = document.getElementById('modal-edit-cold-kode-input');
            const customerSelectEditCold = document.getElementById('modal-select-customer-edit-cold');
            const divisiSelectEditCold = document.getElementById('modal-select-divisi-edit-cold');
            const inputTanggalEditCold = document.getElementById('modal-edit-cold-tanggal');
            const inputEstimasiEditCold = document.getElementById('modal-edit-cold-estimasi');
            const inputCatatanEditCold = document.getElementById('modal-edit-cold-catatan');
            const tableBodyEditCold = document.getElementById('modal-edit-cold-item-rows');
            const btnAddEditCold = document.getElementById('modal-btn-add-edit-cold-item');

            function updateModalEditDivisiOptions(divisiList) {
                const divisiWrapper = document.getElementById('modal-edit-cold-divisi-wrapper');
                const customerCol = document.getElementById('modal-edit-cold-customer-col');
                if (!divisiSelectEditCold) return;

                divisiSelectEditCold.innerHTML = '<option value="">-- Pilih Divisi Outlet --</option>';

                if (divisiList && divisiList.length > 0) {
                    divisiList.forEach(div => {
                        const opt = document.createElement('option');
                        opt.value = div.id;
                        opt.textContent = div.nama + (div.keterangan ? ' (' + div.keterangan + ')' : '');
                        divisiSelectEditCold.appendChild(opt);
                    });
                    if (divisiWrapper) divisiWrapper.style.display = 'block';
                    if (customerCol) customerCol.className = 'col-12 col-md-4';
                } else {
                    if (divisiWrapper) divisiWrapper.style.display = 'none';
                    if (customerCol) customerCol.className = 'col-12 col-md-8';
                    divisiSelectEditCold.value = '';
                }
            }

            function initSelect2CustomerEditCold() {
                if (!customerSelectEditCold || typeof $ === 'undefined' || !$.fn.select2) return;
                const $cust = $(customerSelectEditCold);
                if ($cust.data('select2')) {
                    $cust.select2('destroy');
                }

                $cust.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $(document.body),
                    dropdownCssClass: 'select2-dropdown-customer-cold',
                    width: '100%',
                    placeholder: '-- Pilih Outlet / Pemesan --',
                    allowClear: false
                }).off('change.edit_cold').on('change.edit_cold', function() {
                    const val = $(this).val();
                    if (!val) {
                        updateModalEditDivisiOptions([]);
                        resetAndReloadEditColdItems();
                        return;
                    }
                    const opt = customerSelectEditCold.querySelector(`option[value="${val}"]`);
                    if (opt && opt.getAttribute('data-divisis')) {
                        try {
                            const divisis = JSON.parse(opt.getAttribute('data-divisis'));
                            updateModalEditDivisiOptions(divisis);
                        } catch (e) {
                            updateModalEditDivisiOptions([]);
                        }
                    } else {
                        updateModalEditDivisiOptions([]);
                    }
                    resetAndReloadEditColdItems();
                });
            }

            if (divisiSelectEditCold) {
                divisiSelectEditCold.addEventListener('change', function() {
                    resetAndReloadEditColdItems();
                });
            }

            function initSelect2EditCold(selectEl, placeholderText) {
                if (!selectEl || typeof $ === 'undefined' || !$.fn.select2) return null;
                const $el = $(selectEl);
                if ($el.data('select2')) {
                    $el.select2('destroy');
                }

                $el.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $(document.body),
                    dropdownCssClass: 'select2-dropdown-produk-cold',
                    width: '100%',
                    placeholder: placeholderText || '-- Cari / Ketik Kode atau Nama Barang --',
                    allowClear: true,
                    templateResult: formatColdProductOption,
                    templateSelection: formatColdProductSelection
                }).off('change.cold_edit').on('change.cold_edit', function() {
                    const row = selectEl.closest('tr');
                    updateEditColdModeOptions(row);
                    updateEditColdKonversi(row);
                });
                return $el;
            }

            function updateEditColdModeOptions(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk-cold');
                const modeEl = row.querySelector('.modal-select-cold-mode');
                if (!selectEl || !modeEl) return;

                const selected = selectEl.options[selectEl.selectedIndex];
                const satuanUtama = (selected && selectEl.value) ? (selected.getAttribute('data-satuan') || 'Satuan') : 'Satuan';
                const outputQty = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-output-qty') || 0) : 0;
                const satuanKonversi = (selected && selectEl.value) ? (selected.getAttribute('data-satuan-konversi') || '') : '';
                const konversiVal = (selected && selectEl.value) ? parseFloat(selected.getAttribute('data-konversi') || 1) : 1;

                const currentVal = modeEl.value;
                modeEl.innerHTML = '';

                if (satuanKonversi && konversiVal > 1) {
                    const optKonversi = new Option(satuanKonversi + ' (' + konversiVal.toLocaleString('id-ID') + ' ' + satuanUtama + ')', 'konversi');
                    modeEl.add(optKonversi);
                }

                if (outputQty > 0) {
                    const optResep = new Option('Resep', 'resep');
                    modeEl.add(optResep);
                }

                const optSatuan = new Option(satuanUtama, 'satuan');
                modeEl.add(optSatuan);

                if (currentVal === 'konversi' && satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else if (currentVal === 'resep' && outputQty > 0) {
                    modeEl.value = 'resep';
                } else if (satuanKonversi && konversiVal > 1) {
                    modeEl.value = 'konversi';
                } else if (outputQty > 0) {
                    modeEl.value = 'resep';
                } else {
                    modeEl.value = 'satuan';
                }
            }

            function updateEditColdKonversi(row) {
                if (!row) return;
                const selectEl = row.querySelector('.modal-select-produk-cold');
                const modeEl = row.querySelector('.modal-select-cold-mode');
                const qtyEl = row.querySelector('.modal-input-cold-qty');
                const infoEl = row.querySelector('.modal-cold-konversi-info');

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

            function checkEditColdRows() {
                if (!tableBodyEditCold) return;
                const rows = tableBodyEditCold.querySelectorAll('tr');
                rows.forEach(r => {
                    const btnRemove = r.querySelector('.modal-btn-remove-cold-row');
                    if (btnRemove) {
                        btnRemove.disabled = (rows.length === 1);
                    }
                });
            }

            if (tableBodyEditCold) {
                tableBodyEditCold.addEventListener('click', function(e) {
                    const btnRemove = e.target.closest('.modal-btn-remove-cold-row');
                    if (btnRemove && !btnRemove.disabled) {
                        const row = btnRemove.closest('tr');
                        if (row) {
                            const selectEl = row.querySelector('.modal-select-produk-cold');
                            if (selectEl && typeof $ !== 'undefined' && $(selectEl).data('select2')) {
                                $(selectEl).select2('destroy');
                            }
                            row.remove();
                            checkEditColdRows();
                        }
                    }
                });

                tableBodyEditCold.addEventListener('change', function(e) {
                    if (e.target.classList.contains('modal-select-cold-mode')) {
                        updateEditColdKonversi(e.target.closest('tr'));
                    }
                });

                tableBodyEditCold.addEventListener('input', function(e) {
                    if (e.target.classList.contains('modal-input-cold-qty')) {
                        updateEditColdKonversi(e.target.closest('tr'));
                    }
                });
            }

            let isPopulatingEditCold = false;

            function resetAndReloadEditColdItems() {
                if (!tableBodyEditCold || isPopulatingEditCold) return;
                const customerId = customerSelectEditCold ? customerSelectEditCold.value : '';
                const divisiId = divisiSelectEditCold ? divisiSelectEditCold.value : '';

                tableBodyEditCold.querySelectorAll('.modal-select-produk-cold').forEach(sel => {
                    if (typeof $ !== 'undefined' && $(sel).data('select2')) {
                        try { $(sel).select2('destroy'); } catch(e) {}
                    }
                });
                tableBodyEditCold.innerHTML = '';
                addEditColdItemRow();
            }

            function addEditColdItemRow(produkId = '', qty = '', mode = 'resep', harga = 0, subtotal = 0) {
                if (!tableBodyEditCold) return null;

                const customerId = customerSelectEditCold ? customerSelectEditCold.value : '';
                const divisiId = divisiSelectEditCold ? divisiSelectEditCold.value : '';
                const filteredProducts = getFilteredColdProducts(customerId, divisiId);

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="text-start position-relative">
                        <div class="cold-select-wrapper position-relative w-100">
                            <select name="produk_id[]" class="form-select form-select-sm modal-select-produk-cold" required style="width: 100%;">
                            </select>
                        </div>
                    </td>
                    <td>
                        <input type="number" step="any" min="0.01" name="qty[]" class="form-control form-control-sm text-end modal-input-cold-qty fw-bold" placeholder="0" required value="${qty}">
                        <input type="hidden" name="harga[]" value="${harga}">
                        <input type="hidden" name="subtotal[]" value="${subtotal}">
                    </td>
                    <td>
                        <select name="order_mode[]" class="form-select form-select-sm modal-select-cold-mode text-center fw-bold">
                            <option value="resep">Resep</option>
                            <option value="satuan">Satuan</option>
                            <option value="konversi">Konversi</option>
                        </select>
                    </td>
                    <td>
                        <div class="modal-cold-konversi-info small text-start p-1 px-2 bg-light rounded border">
                            <span class="text-muted">-</span>
                        </div>
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-danger modal-btn-remove-cold-row">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                tableBodyEditCold.appendChild(tr);

                const select = tr.querySelector('.modal-select-produk-cold');
                const selectMode = tr.querySelector('.modal-select-cold-mode');

                select.innerHTML = '<option value="">-- Cari / Ketik Kode atau Nama Barang --</option>';
                let foundCurrent = false;
                if (filteredProducts && filteredProducts.length > 0) {
                    filteredProducts.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.setAttribute('data-kode', item.kode);
                        opt.setAttribute('data-nama', item.nama);
                        opt.setAttribute('data-info', item.info || '');
                        opt.setAttribute('data-satuan', item.satuan || '');
                        opt.setAttribute('data-output-qty', item.output_qty || 0);
                        opt.setAttribute('data-satuan-output', item.satuan_output || '');
                        opt.setAttribute('data-satuan-konversi', item.satuan_konversi || '');
                        opt.setAttribute('data-konversi', item.konversi || 1);
                        opt.textContent = `${item.kode} - ${item.nama}` + (item.info ? ` (${item.info})` : '');
                        if (produkId && String(produkId) === String(item.id)) {
                            opt.selected = true;
                            foundCurrent = true;
                        }
                        select.appendChild(opt);
                    });
                }

                // Jika produkId sedang diedit namun tidak ada di filtered list (misal alokasi lama), pertahankan item
                if (produkId && !foundCurrent && window.allColdProductsData) {
                    const fallbackItem = window.allColdProductsData.find(it => String(it.id) === String(produkId));
                    if (fallbackItem) {
                        const opt = document.createElement('option');
                        opt.value = fallbackItem.id;
                        opt.setAttribute('data-kode', fallbackItem.kode);
                        opt.setAttribute('data-nama', fallbackItem.nama);
                        opt.setAttribute('data-info', fallbackItem.info || '');
                        opt.setAttribute('data-satuan', fallbackItem.satuan || '');
                        opt.setAttribute('data-output-qty', fallbackItem.output_qty || 0);
                        opt.setAttribute('data-satuan-output', fallbackItem.satuan_output || '');
                        opt.setAttribute('data-satuan-konversi', fallbackItem.satuan_konversi || '');
                        opt.setAttribute('data-konversi', fallbackItem.konversi || 1);
                        opt.textContent = `${fallbackItem.kode} - ${fallbackItem.nama}` + (fallbackItem.info ? ` (${fallbackItem.info})` : '');
                        opt.selected = true;
                        select.appendChild(opt);
                    }
                }

                initSelect2EditCold(select);

                if (mode && selectMode) {
                    selectMode.value = mode;
                }

                updateEditColdModeOptions(tr);
                if (mode && selectMode) {
                    selectMode.value = mode;
                }
                updateEditColdKonversi(tr);
                checkEditColdRows();

                return tr;
            }

            if (btnAddEditCold) {
                btnAddEditCold.addEventListener('click', function(e) {
                    if (e) e.preventDefault();
                    addEditColdItemRow();
                });
            }

            function populateAndShowEditCold(data) {
                if (!data) return;
                isPopulatingEditCold = true;

                if (formEditCold) {
                    formEditCold.action = "{{ url('pesanan') }}/" + data.id;
                }
                if (badgeKodeEditCold) {
                    badgeKodeEditCold.textContent = '#' + data.kode_pesanan;
                }
                if (inputKodeEditCold) {
                    inputKodeEditCold.value = data.kode_pesanan;
                }
                if (inputTanggalEditCold) {
                    inputTanggalEditCold.value = data.tanggal;
                }
                if (inputEstimasiEditCold) {
                    inputEstimasiEditCold.value = data.estimasi_kirim || data.tanggal;
                }
                if (inputCatatanEditCold) {
                    inputCatatanEditCold.value = data.catatan || '';
                }

                if (customerSelectEditCold) {
                    $(customerSelectEditCold).val(String(data.customer_id));
                    const opt = customerSelectEditCold.querySelector(`option[value="${data.customer_id}"]`);
                    if (opt && opt.getAttribute('data-divisis')) {
                        try {
                            const divisis = JSON.parse(opt.getAttribute('data-divisis'));
                            updateModalEditDivisiOptions(divisis);
                        } catch(e) {
                            updateModalEditDivisiOptions([]);
                        }
                    } else {
                        updateModalEditDivisiOptions([]);
                    }
                    if (divisiSelectEditCold && data.divisi_id) {
                        divisiSelectEditCold.value = String(data.divisi_id);
                    }
                }

                if (tableBodyEditCold) {
                    tableBodyEditCold.querySelectorAll('.modal-select-produk-cold').forEach(sel => {
                        if (typeof $ !== 'undefined' && $(sel).data('select2')) {
                            try { $(sel).select2('destroy'); } catch(e) {}
                        }
                    });
                    tableBodyEditCold.innerHTML = '';

                    if (data.details && data.details.length > 0) {
                        data.details.forEach(det => {
                            addEditColdItemRow(det.produk_id, det.qty, det.order_mode, det.harga, det.subtotal);
                        });
                    } else {
                        addEditColdItemRow();
                    }
                }

                isPopulatingEditCold = false;

                if (modalEditCold) {
                    const modalInst = bootstrap.Modal.getOrCreateInstance(modalEditCold);
                    modalInst.show();
                }
            }

            function openEditColdModal(pesananId) {
                if (window.coldOrdersEditData && window.coldOrdersEditData[pesananId]) {
                    populateAndShowEditCold(window.coldOrdersEditData[pesananId]);
                } else {
                    fetch("{{ url('pesanan') }}/" + pesananId + "/edit?json=1", {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(resData => {
                        if (resData.success && resData.pesanan) {
                            if (resData.cold_products && Array.isArray(resData.cold_products)) {
                                window.allColdProductsData = resData.cold_products;
                            }
                            window.coldOrdersEditData = window.coldOrdersEditData || {};
                            window.coldOrdersEditData[pesananId] = resData.pesanan;
                            populateAndShowEditCold(resData.pesanan);
                        } else {
                            alert(resData.message || 'Gagal memuat data pesanan untuk diedit.');
                        }
                    })
                    .catch(err => {
                        alert('Terjadi kesalahan saat memuat data pesanan.');
                    });
                }
            }
            window.openEditColdModal = openEditColdModal;

            // Focus trap bypass saat modal edit dibuka
            if (modalEditCold) {
                modalEditCold.addEventListener('shown.bs.modal', function() {
                    modalEditCold.removeAttribute('tabindex');
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const bsModal = bootstrap.Modal.getInstance(modalEditCold);
                        if (bsModal && bsModal._focustrap && typeof bsModal._focustrap.deactivate === 'function') {
                            bsModal._focustrap.deactivate();
                        }
                    }
                    ensureSelect2(function() {
                        initSelect2CustomerEditCold();
                    });
                });

                modalEditCold.addEventListener('hidden.bs.modal', function() {
                    modalEditCold.setAttribute('tabindex', '-1');
                    if (typeof $ !== 'undefined' && $.fn.select2) {
                        $('.modal-select-produk-cold, #modal-select-customer-edit-cold').select2('close');
                    }
                });
            }

            // Click listener for .btn-open-edit-cold
            $(document).on('click', '.btn-open-edit-cold', function(e) {
                e.preventDefault();
                const pId = $(this).data('pesanan-id');
                if (pId) {
                    openEditColdModal(pId);
                }
            });

            // Sync edit date inputs
            if (inputTanggalEditCold && inputEstimasiEditCold) {
                inputTanggalEditCold.addEventListener('change', function() {
                    if (!inputEstimasiEditCold.value || inputEstimasiEditCold.value < this.value) {
                        inputEstimasiEditCold.value = this.value;
                    }
                });
            }

            // Auto-open modal jika URL berisi query edit_id
            const urlParamsCold = new URLSearchParams(window.location.search);
            const editIdCold = urlParamsCold.get('edit_id');
            if (editIdCold) {
                openEditColdModal(editIdCold);
            }
        });
    </script>
</x-app-layout>