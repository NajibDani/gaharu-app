<x-app-layout>

<x-slot name="header">
    Edit Pengeluaran Bahan Baku
</x-slot>

{{-- TomSelect CSS for searchable select --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-wrapper .ts-control {
        border-radius: 8px;
        border-color: #dee2e6;
        padding: 0.5rem 0.75rem;
        font-size: 0.9rem;
    }
    .ts-wrapper.focus .ts-control {
        border-color: #d88656;
        box-shadow: 0 0 0 0.25rem rgba(216, 134, 86, 0.25);
    }
    .ts-dropdown .active {
        background-color: #f7f3ee;
        color: #9c4f18;
        font-weight: 600;
    }
</style>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">
                Edit Pengeluaran Bahan Baku
            </h1>
            <p class="text-muted mb-0">
                Ubah informasi gudang tujuan, tambah/hapus bahan baku, atau sesuaikan kuantitas permintaan.
            </p>
        </div>
        @php
            $kembaliUrl = route('pengeluaran-bahan-baku.index');
            if (request('_return_query')) {
                $kembaliUrl .= '?' . ltrim(request('_return_query'), '?');
            } elseif (request('page') && request('page') > 1) {
                $kembaliUrl .= '?page=' . request('page');
            }
        @endphp
        <a href="{{ $kembaliUrl }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</div>

@if(!empty($isLunas))
    <div class="alert alert-danger border-danger shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #fff5f5 0%, #ffe3e3 100%); border-left: 5px solid #dc3545 !important;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <h6 class="fw-bold text-danger mb-1">
                    PERINGATAN KETAT: NOTA PBK SUDAH DIBAYAR (LUNAS)
                </h6>
                <p class="text-dark small mb-0">
                    Nota <strong>{{ $pengeluaran->kode_pengeluaran }}</strong> ini sudah berstatus <strong>LUNAS</strong>. Barang dan harga pada nota yang sudah dibayar harganya tidak boleh berubah lagi. Harap berhati-hati dalam melakukan pengeditan karena dapat memengaruhi laporan keuangan.
                </p>
            </div>
        </div>
    </div>
@endif

@if(!empty($isApproved))
    <div class="alert alert-warning border-warning shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-shield-exclamation"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-1">
                    Mode Edit Super Admin (Dokumen Sudah Disetujui / Approved)
                </h6>
                <p class="text-muted small mb-0">
                    Dokumen pengeluaran ini sebelumnya telah disetujui. Menyimpan perubahan (menambah/menghapus barang atau mengubah kuantitas) akan <strong>secara otomatis membalikkan mutasi stok lama</strong> dan <strong>menerapkan alokasi stok baru</strong> di Gudang Utama dan Gudang Tujuan.
                </p>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-header text-white fw-bold py-3"
        style="background:#9c4f18; border-radius:24px 24px 0 0;">
        <i class="bi bi-pencil-square me-2"></i> Form Edit Pengeluaran: {{ $pengeluaran->kode_pengeluaran }}
    </div>

    <div class="card-body p-4">
        <form action="{{ route('pengeluaran-bahan-baku.update', $pengeluaran->id) }}" method="POST"
              @if(!empty($isLunas)) onsubmit="return confirm('PERINGATAN SUPER ADMIN!\n\nNota PBK ini SUDAH DIBAYAR (LUNAS). Barang yang sudah dibayar harganya tidak boleh berubah lagi.\n\nApakah Anda BENAR-BENAR YAKIN ingin menyimpan perubahan pada nota yang sudah dibayar ini?')" @endif>
            @csrf
            @method('PUT')
            <input type="hidden" name="page" value="{{ request('page', 1) }}">
            @if(request('_return_query'))
                <input type="hidden" name="_return_query" value="{{ request('_return_query') }}">
            @endif

            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tanggal Permintaan / Pengiriman PBK <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                           value="{{ old('tanggal', date('Y-m-d', strtotime($pengeluaran->tanggal))) }}"
                           {{ !($isSuperAdmin ?? false) ? 'min=' . min(date('Y-m-d', strtotime($pengeluaran->tanggal)), date('Y-m-d')) : '' }} required>
                    @error('tanggal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted d-block mt-1" style="font-size:0.75rem;">
                        @if($isSuperAdmin ?? false)
                            <span class="badge bg-warning text-dark me-1"><i class="bi bi-shield-lock me-1"></i>Super Admin</span>
                            Anda dapat memilih tanggal sebelum hari ini (backdate) maupun tanggal mendatang.
                        @else
                            <span class="badge bg-info-subtle text-info-emphasis border me-1"><i class="bi bi-calendar-check me-1"></i>Tanggal Pengiriman</span>
                            Untuk permintaan akhir bulan (setelah Stock Opname), pilih tanggal <strong>1 bulan berikutnya</strong> agar stok dipotong pada periode baru.
                        @endif
                    </small>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Gudang Tujuan <span class="text-danger">*</span></label>
                    <select name="gudang_id" id="select-gudang" class="form-select @error('gudang_id') is-invalid @enderror" required>
                        @foreach($gudang as $g)
                            <option value="{{ $g->id }}" data-kategori="{{ strtolower($g->kategori) }}" {{ old('gudang_id', $pengeluaran->gudang_id) == $g->id ? 'selected' : '' }}>
                                {{ $g->nama }} ({{ $g->kategori }})
                            </option>
                        @endforeach
                    </select>
                    @error('gudang_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted">
                        Bahan baku akan dipindahkan dari Gudang Utama ke gudang tujuan yang dipilih.
                    </small>
                </div>

                @php
                    $hasDivisi = !empty($gudangDivisiList) && $gudangDivisiList->count() > 0;
                @endphp
                <div class="col-md-4" id="divisi-wrapper" style="{{ $hasDivisi ? '' : 'display: none;' }}">
                    <label class="form-label fw-bold">
                        <i class="bi bi-diagram-3-fill text-primary me-1"></i> Divisi Tujuan <span class="text-danger">*</span>
                    </label>
                    <select name="divisi_id" id="select-divisi" class="form-select @error('divisi_id') is-invalid @enderror" {{ $hasDivisi ? 'required' : '' }}>
                        <option value="">-- Pilih Divisi --</option>
                        @if($hasDivisi)
                            @foreach($gudangDivisiList as $div)
                                <option value="{{ $div->id }}" {{ old('divisi_id', $pengeluaran->divisi_id) == $div->id ? 'selected' : '' }}>
                                    {{ $div->nama }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    @error('divisi_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted">
                        Pilih divisi operasional penerima bahan baku (Kitchen / Barista / Server / dll).
                    </small>
                </div>
            </div>

            {{-- SARAN RESTOCK (CONDITIONAL) --}}
            <div id="suggestion-box" class="card p-3 my-3 bg-light border-warning shadow-sm" style="display: none; border-left: 5px solid #f59e0b !important; border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <div>
                        <strong class="text-dark small d-flex align-items-center">
                            <i class="bi bi-lightbulb-fill text-warning fs-6 me-2"></i>
                            Saran Restock Bahan Baku (<span id="suggest-gudang-name"></span>)
                        </strong>
                        <span class="text-muted small" style="font-size: 0.75rem;">Bahan baku di bawah batas minimum stock gudang outlet tujuan</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold shadow-sm" id="btn-apply-all-suggestions">
                        <i class="bi bi-plus-circle-fill me-1"></i> Gunakan Semua Saran Restock
                    </button>
                </div>
                <div id="suggestion-list" class="d-flex flex-wrap gap-2 pt-1">
                    <!-- Dynamic suggestion pills -->
                </div>
            </div>

            <hr>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Detail Bahan Baku</h5>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="table-detail">
                    <thead style="background:#5a3416; color:white;">
                        <tr>
                            <th style="min-width: 240px;">Barang (Ketik Nama / Kode untuk Mencari)</th>
                            <th style="min-width: 110px; width: 140px;">Qty Input</th>
                            <th style="min-width: 130px; width: 160px;">Satuan Input</th>
                            <th style="min-width: 140px; width: 180px;">Total Qty (Utama)</th>
                            <th style="min-width: 80px; width: 80px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pengeluaran->details as $detail)
                            @php
                                $bItem = $detail->barang;
                                $sPembelian = $bItem->satuan_pembelian ?? '';
                                $konv = (float)($bItem->konversi_pembelian ?? 1);
                                $sUtama = $bItem->satuan ?? 'Pcs';
                                $hasKonv = ($sPembelian && $konv > 1 && $sPembelian !== $sUtama);
                            @endphp
                            <tr data-original-barang-id="{{ $detail->barang_id }}" data-original-qty="{{ $detail->qty }}">
                                <td>
                                    <select name="barang_id[]" class="form-select barang-select" required>
                                        <option value="">-- Pilih / Cari Bahan Baku --</option>
                                        @if($detail->barang_id)
                                            <option value="{{ $detail->barang_id }}" selected>
                                                {{ $bItem ? $bItem->nama : ('ID: ' . $detail->barang_id) }}
                                            </option>
                                        @endif
                                    </select>
                                </td>
                                <td>
                                    <input type="number" class="form-control qty-input-user"
                                        min="0.01" step="any" placeholder="Qty" value="{{ $detail->qty }}"
                                        style="border-radius:8px;" required>
                                </td>
                                <td>
                                    <select class="form-select satuan-select" style="border-radius:8px;">
                                        <option value="utama">{{ $sUtama }}</option>
                                        @if($hasKonv)
                                            <option value="pembelian">{{ $sPembelian }} ({{ $konv }} {{ $sUtama }})</option>
                                        @endif
                                    </select>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" name="qty[]" value="{{ $detail->qty }}"
                                            class="form-control qty-input fw-bold" min="0.01" step="any" placeholder="Total Qty"
                                            style="border-radius:8px; background:#f8fafc;" readonly required>
                                        <span class="stok-satuan text-muted fw-semibold small" style="min-width:35px;">{{ $sUtama }}</span>
                                    </div>
                                    <small class="text-muted stok-info d-block mt-1" style="font-size:0.75rem;">
                                        Tersedia di Gudang Utama: {{ number_format(($bItem ? ($bItem->stok ?? 0) : 0) + (float)$detail->qty, 0, ',', '.') }} {{ $sUtama }}
                                    </small>
                                    <small class="text-danger stok-warning d-block mt-1" style="display:none; font-size:0.75rem;"></small>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusBaris(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td>
                                    <select name="barang_id[]" class="form-select barang-select" required>
                                        <option value="">-- Pilih / Cari Bahan Baku --</option>
                                        @foreach($barang as $b)
                                            <option value="{{ $b->id }}" data-stok="{{ $b->stok }}"
                                                data-kode="{{ $b->kode_barang }}" data-satuan="{{ $b->satuan }}"
                                                data-satuan-pembelian="{{ $b->satuan_pembelian }}"
                                                data-konversi-pembelian="{{ $b->konversi_pembelian }}">
                                                {{ $b->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" class="form-control qty-input-user"
                                        min="0.01" step="any" placeholder="Qty"
                                        style="border-radius:8px;" required>
                                </td>
                                <td>
                                    <select class="form-select satuan-select" style="border-radius:8px;">
                                        <option value="utama">Utama</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" name="qty[]" class="form-control qty-input fw-bold"
                                            min="0.01" step="any" placeholder="Total Qty"
                                            style="border-radius:8px; background:#f8fafc;" readonly required>
                                        <span class="stok-satuan text-muted fw-semibold small" style="min-width:35px;"></span>
                                    </div>
                                    <small class="text-muted stok-info d-block mt-1" style="font-size:0.75rem;"></small>
                                    <small class="text-danger stok-warning d-block mt-1" style="display:none; font-size:0.75rem;"></small>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusBaris(this)">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-2 mb-3">
                <button type="button" onclick="tambahBaris()" class="btn btn-sm px-3 fw-bold"
                    style="background:#f7f3ee; border:1px solid #d88656; color:#9c4f18; border-radius:10px;">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Barang
                </button>
            </div>

            <div class="mt-4">
                <label class="form-label fw-bold">Keterangan</label>
                <textarea name="keterangan" rows="4" class="form-control"
                    placeholder="Contoh: Pengeluaran bahan baku untuk produksi / restock outlet">{{ $pengeluaran->keterangan }}</textarea>
            </div>

            <div class="p-3 rounded mt-4" style="background:#fff8e8; border:1px solid #f2d28c; color:#7a5a00;">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Stok belum berpindah saat data disimpan. Pengurangan stok FIFO baru dilakukan setelah pengeluaran disetujui (Approved).
            </div>

            <div class="mt-4">
                <button type="submit" class="btn"
                    style="background:#d88656; color:white; font-weight:600; padding:12px 24px; border-radius:12px;">
                    <i class="bi bi-save me-2"></i> Update Pengeluaran
                </button>
            </div>
        </form>
    </div>
</div>

{{-- TomSelect JS for searchable select --}}
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<script>
const allBarangData = @json($barangData ?? []);

function getFilteredBarangData() {
    const selectGudang = document.getElementById('select-gudang');
    const selectDivisi = document.getElementById('select-divisi');
    const gudangId = selectGudang ? parseInt(selectGudang.value) : null;
    const divisiId = selectDivisi && selectDivisi.value ? parseInt(selectDivisi.value) : null;

    if (!gudangId) {
        return allBarangData;
    }

    return allBarangData.filter(item => {
        const tags = item.tagged_divisis || [];
        if (tags.length === 0) {
            // Jika belum ada konfigurasi tagging sama sekali, izinkan muncul
            return true;
        }

        if (divisiId) {
            // Jika gudang memiliki divisi: item harus aktif di divisi tersebut untuk gudang terkait
            return tags.some(t => t.gudang_id === gudangId && t.divisi_id === divisiId && t.is_active);
        } else {
            // Jika gudang tanpa divisi: item harus aktif di gudang tersebut (divisi_id null)
            return tags.some(t => t.gudang_id === gudangId && (t.divisi_id === null || t.divisi_id === undefined) && t.is_active);
        }
    });
}

function refreshAllBarangSelects() {
    const filtered = getFilteredBarangData();
    document.querySelectorAll('.barang-select').forEach(sel => {
        if (sel.tomselect) {
            const currentVal = sel.tomselect.getValue();
            let optionsForThis = [...filtered];

            // Pastikan jika ada item yang sedang terpilih di baris ini, option-nya tetap tersedia dan tidak terhapus
            if (currentVal && !optionsForThis.some(f => f.value == currentVal)) {
                const currentOpt = allBarangData.find(b => b.value == currentVal);
                if (currentOpt) {
                    optionsForThis.unshift(currentOpt);
                }
            }

            sel.tomselect.clearOptions();
            sel.tomselect.addOptions(optionsForThis);

            if (currentVal) {
                sel.tomselect.setValue(currentVal, true);
            }
            sel.tomselect.refreshOptions(false);
        }
    });
}

function initTomSelect(selectEl) {
    if (!selectEl || selectEl.tomselect) return selectEl.tomselect;

    const filtered = getFilteredBarangData();
    const currentVal = selectEl.value;
    let initialOptions = [...filtered];

    if (currentVal && !initialOptions.some(f => f.value == currentVal)) {
        const currentOpt = allBarangData.find(b => b.value == currentVal);
        if (currentOpt) {
            initialOptions.unshift(currentOpt);
        }
    }

    return new TomSelect(selectEl, {
        options: initialOptions,
        valueField: 'value',
        labelField: 'text',
        searchField: ['text', 'nama', 'kode'],
        create: false,
        allowEmptyOption: true,
        placeholder: '-- Pilih / Cari Barang --',
        maxOptions: 500,
        dropdownParent: 'body',
        render: {
            option: function(data, escape) {
                let badge = data.habis 
                    ? '<span class="badge bg-danger ms-2">Habis</span>'
                    : `<span class="badge bg-light text-dark border ms-2">Stok: ${escape(data.stok)} ${escape(data.satuan)}</span>`;
                return `<div class="d-flex justify-content-between align-items-center py-1">
                    <div>
                        <span class="fw-bold">${escape(data.kode)}</span> - ${escape(data.nama)}
                        <span class="text-muted small">(${escape(data.satuan)})</span>
                    </div>
                    ${badge}
                </div>`;
            },
            item: function(data, escape) {
                return `<div>${escape(data.kode)} - ${escape(data.nama)} (${escape(data.satuan)})</div>`;
            }
        },
        onChange: function(value) {
            let row = selectEl.closest('tr');
            if (row) updateRowInfo(row, value);
        }
    });
}

function calculateRowQty(row) {
    let select = row.querySelector('.barang-select');
    let userInput = row.querySelector('.qty-input-user');
    let satuanSelect = row.querySelector('.satuan-select');
    let qtyMainInput = row.querySelector('.qty-input');
    if (!select || !userInput || !satuanSelect || !qtyMainInput) return;

    let barangId = select.tomselect ? select.tomselect.getValue() : select.value;
    let found = allBarangData.find(b => b.value == barangId);
    let valUser = parseFloat(userInput.value) || 0;

    if (!found || valUser <= 0) {
        qtyMainInput.value = '';
        checkStok(row);
        return;
    }

    let multiplier = 1;
    if (satuanSelect.value === 'pembelian') {
        multiplier = found.konversi_pembelian || 1;
    }

    let totalQty = valUser * multiplier;
    qtyMainInput.value = totalQty;
    checkStok(row);
}

function updateRowInfo(row, barangId) {
    let found = allBarangData.find(b => b.value == barangId);
    let satuanSelect = row.querySelector('.satuan-select');
    let satuanEl = row.querySelector('.stok-satuan');
    let infoEl = row.querySelector('.stok-info');
    let warnEl = row.querySelector('.stok-warning');

    let originalBarangId = row.dataset.originalBarangId;
    let originalQty = (originalBarangId && originalBarangId == barangId) ? (parseFloat(row.dataset.originalQty) || 0) : 0;

    if (found) {
        if (satuanSelect) {
            let opts = `<option value="utama">${found.satuan}</option>`;
            if (found.satuan_pembelian && found.konversi_pembelian > 1 && found.satuan_pembelian !== found.satuan) {
                opts += `<option value="pembelian">${found.satuan_pembelian} (${found.konversi_pembelian} ${found.satuan})</option>`;
            }
            satuanSelect.innerHTML = opts;
        }
        if (satuanEl) satuanEl.textContent = found.satuan;
        if (infoEl) {
            let currentStok = parseFloat(found.stok) || 0;
            let effectiveStok = currentStok + originalQty;
            infoEl.textContent = `Tersedia di Gudang Utama: ${effectiveStok.toLocaleString('id-ID')} ${found.satuan}`;
            infoEl.style.color = effectiveStok <= 0 ? '#dc3545' : '#6c757d';
        }
    } else {
        if (satuanSelect) satuanSelect.innerHTML = '<option value="utama">Utama</option>';
        if (satuanEl) satuanEl.textContent = '';
        if (infoEl) infoEl.textContent = '';
    }
    if (warnEl) warnEl.style.display = 'none';
    calculateRowQty(row);
}

function checkStok(row) {
    let select = row.querySelector('.barang-select');
    let qtyInput = row.querySelector('.qty-input');
    let warning = row.querySelector('.stok-warning');
    if (!select || !qtyInput || !warning) return;

    let barangId = select.tomselect ? select.tomselect.getValue() : select.value;
    let found = allBarangData.find(b => b.value == barangId);
    let qty = parseFloat(qtyInput.value) || 0;

    let originalBarangId = row.dataset.originalBarangId;
    let originalQty = (originalBarangId && originalBarangId == barangId) ? (parseFloat(row.dataset.originalQty) || 0) : 0;

    if (found && qty > 0) {
        let currentStok = parseFloat(found.stok) || 0;
        let effectiveStok = currentStok + originalQty;

        if (qty > effectiveStok) {
            let maxAvailable = Math.max(0, effectiveStok);
            warning.innerHTML = `⚠️ Melebihi stok Gudang Utama! (Tersedia: <strong>${maxAvailable.toLocaleString('id-ID')} ${found.satuan}</strong>)`;
            warning.style.display = 'block';
        } else {
            warning.style.display = 'none';
        }
    } else {
        warning.style.display = 'none';
    }
}

function buatRowHtml(barangId = '', qty = '') {
    return `
    <tr>
        <td>
            <select name="barang_id[]" class="form-select barang-select" required>
                <option value="">-- Pilih / Cari Bahan Baku --</option>
            </select>
        </td>
        <td>
            <input type="number" class="form-control qty-input-user"
                min="0.01" step="any" placeholder="Qty"
                style="border-radius:8px;" required>
        </td>
        <td>
            <select class="form-select satuan-select" style="border-radius:8px;">
                <option value="utama">Utama</option>
            </select>
        </td>
        <td>
            <div class="d-flex align-items-center gap-2">
                <input type="number" name="qty[]" class="form-control qty-input fw-bold"
                    min="0.01" step="any" placeholder="Total Qty"
                    style="border-radius:8px; background:#f8fafc;" value="${qty}" readonly required>
                <span class="stok-satuan text-muted fw-semibold small" style="min-width:35px;"></span>
            </div>
            <small class="text-muted stok-info d-block mt-1" style="font-size:0.75rem;"></small>
            <small class="text-danger stok-warning d-block mt-1" style="display:none; font-size:0.75rem;"></small>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm" onclick="hapusBaris(this)">
                Hapus
            </button>
        </td>
    </tr>`;
}

function tambahBaris(barangId = '', qty = '', unit = 'utama') {
    let tbody = document.querySelector('#table-detail tbody');
    let rows = tbody.querySelectorAll('tr');

    // Coba isi baris pertama jika masih kosong
    if (barangId !== '') {
        for (let row of rows) {
            let sel = row.querySelector('.barang-select');
            let selValue = sel.tomselect ? sel.tomselect.getValue() : sel.value;
            if (!selValue) {
                if (sel.tomselect) sel.tomselect.setValue(barangId);
                else sel.value = barangId;
                updateRowInfo(row, barangId);
                let qInput = row.querySelector('.qty-input-user');
                if (qty !== '') qInput.value = qty;
                let sSelect = row.querySelector('.satuan-select');
                if (sSelect && unit) sSelect.value = unit;
                calculateRowQty(row);
                return row;
            }
        }
    }

    // Tambah baris baru
    tbody.insertAdjacentHTML('beforeend', buatRowHtml('', qty));
    let newRow = tbody.lastElementChild;
    let newSelect = newRow.querySelector('.barang-select');
    let ts = initTomSelect(newSelect);

    if (barangId && ts) {
        setTimeout(() => {
            ts.setValue(barangId);
            updateRowInfo(newRow, barangId);
            if (qty) {
                newRow.querySelector('.qty-input-user').value = qty;
                let sSelect = newRow.querySelector('.satuan-select');
                if (sSelect && unit) sSelect.value = unit;
                calculateRowQty(newRow);
            }
        }, 50);
    }
    return newRow;
}

function hapusBaris(button) {
    let row = button.closest('tr');
    let rows = document.querySelectorAll('#table-detail tbody tr');
    let select = row.querySelector('.barang-select');
    let barangId = select ? (select.tomselect ? select.tomselect.getValue() : select.value) : '';

    if (rows.length > 1) {
        if (select && select.tomselect) select.tomselect.destroy();
        row.remove();
    } else {
        if (select && select.tomselect) select.tomselect.clear();
        row.querySelector('.qty-input').value = '';
        row.querySelector('.qty-input-user').value = '';
        let satuanEl = row.querySelector('.stok-satuan');
        let infoEl = row.querySelector('.stok-info');
        if (satuanEl) satuanEl.textContent = '';
        if (infoEl) infoEl.textContent = '';
        row.querySelector('.stok-warning').style.display = 'none';
    }

    if (barangId) {
        const pill = document.querySelector(`#suggestion-list [data-barang-id="${barangId}"]`);
        if (pill) {
            pill.classList.remove('bg-warning-subtle');
            pill.classList.add('bg-white');
            const btn = pill.querySelector('.btn-add-single-suggest');
            if (btn) {
                btn.innerHTML = '<i class="bi bi-plus-circle-fill"></i> Tambah';
                btn.disabled = false;
            }
        }
    }
}

document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.barang-select').forEach(function(el) {
        initTomSelect(el);
    });

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('qty-input-user')) {
            calculateRowQty(e.target.closest('tr'));
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('satuan-select')) {
            calculateRowQty(e.target.closest('tr'));
        }
    });

    const selectGudang = document.getElementById('select-gudang');
    const divisiWrapper = document.getElementById('divisi-wrapper');
    const selectDivisi = document.getElementById('select-divisi');
    const currentDivisiId = "{{ old('divisi_id', $pengeluaran->divisi_id ?? '') }}";

    const suggestionBox     = document.getElementById('suggestion-box');
    const suggestionList    = document.getElementById('suggestion-list');
    const suggestionGudang  = document.getElementById('suggest-gudang-name');
    const btnApplyAll       = document.getElementById('btn-apply-all-suggestions');
    let currentSuggestions  = [];

    function fetchSuggestions(gudangId, divisiId = null) {
        if (!gudangId) {
            suggestionBox.style.display = 'none';
            currentSuggestions = [];
            return;
        }
        let url = "{{ route('pengeluaran-bahan-baku.suggestions') }}?gudang_id=" + encodeURIComponent(gudangId);
        if (divisiId) {
            url += "&divisi_id=" + encodeURIComponent(divisiId);
        }
        fetch(url)
            .then(r => r.json())
            .then(data => {
                currentSuggestions = data.suggestions || [];
                let labelGudang = data.gudang_name || '';
                if (data.divisi_name) {
                    labelGudang += ' - Divisi ' + data.divisi_name;
                }
                suggestionGudang.innerText = labelGudang;
                if (currentSuggestions.length > 0) {
                    suggestionBox.style.display = 'block';
                    suggestionList.innerHTML = '';
                    currentSuggestions.forEach(item => {
                        const pill = document.createElement('div');
                        pill.className = 'badge bg-white text-dark border p-2 d-flex align-items-center gap-2 shadow-sm rounded-3';
                        pill.dataset.barangId = item.barang_id;
                        
                        let displaySaran = item.has_konversi 
                            ? `${item.suggested_qty_input} ${item.satuan_pembelian} (${item.suggested_qty} ${item.satuan})`
                            : `${item.suggested_qty} ${item.satuan}`;

                        pill.innerHTML = `
                            <div class="text-start">
                                <div class="fw-bold">${item.nama} <span class="text-muted small">(${item.kode_barang})</span></div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Stok Outlet: <span class="text-danger fw-bold">${item.current_stock}</span> / Min: <span class="fw-bold">${item.min_stock}</span> ${item.satuan}
                                    <span class="text-secondary ms-1">(Utama: ${item.stok_utama} ${item.satuan})</span>
                                    <span class="text-success fw-bold ms-1">&rarr; Saran: ${displaySaran}</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold btn-add-single-suggest py-1 px-2" style="font-size: 0.75rem;" title="Tambah item ini">
                                <i class="bi bi-plus-circle-fill"></i> Tambah
                            </button>
                        `;
                        pill.querySelector('.btn-add-single-suggest').addEventListener('click', function () {
                            let qtyForm = item.has_konversi ? item.suggested_qty_input : item.suggested_qty;
                            let unitForm = item.has_konversi ? 'pembelian' : 'utama';
                            tambahBaris(item.barang_id, qtyForm, unitForm);
                            pill.classList.remove('bg-white');
                            pill.classList.add('bg-warning-subtle');
                            this.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
                            this.disabled = true;
                        });
                        suggestionList.appendChild(pill);
                    });
                } else {
                    suggestionBox.style.display = 'none';
                }
            })
            .catch(() => { suggestionBox.style.display = 'none'; });
    }

    function applyAllSuggestions() {
        const tbody = document.querySelector('#table-detail tbody');
        const rows = [...tbody.querySelectorAll('tr')];
        rows.forEach((r, i) => {
            if (i > 0) {
                let s = r.querySelector('.barang-select');
                if (s && s.tomselect) s.tomselect.destroy();
                r.remove();
            }
        });
        let firstSel = tbody.querySelector('.barang-select');
        if (firstSel && firstSel.tomselect) firstSel.tomselect.clear();
        else if (firstSel) firstSel.value = '';
        let firstQty = tbody.querySelector('.qty-input-user');
        if (firstQty) firstQty.value = '';

        currentSuggestions.forEach(item => {
            let qtyForm = item.has_konversi ? item.suggested_qty_input : item.suggested_qty;
            let unitForm = item.has_konversi ? 'pembelian' : 'utama';
            tambahBaris(item.barang_id, qtyForm, unitForm);
        });

        suggestionList.querySelectorAll('.btn-add-single-suggest').forEach(btn => {
            btn.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Ditambahkan';
            btn.disabled = true;
        });
    }

    function fetchDivisi(gudangId, selectedId = null) {
        if (!gudangId) {
            divisiWrapper.style.display = 'none';
            selectDivisi.innerHTML = '<option value="">-- Pilih Divisi --</option>';
            selectDivisi.required = false;
            return;
        }

        fetch("/gudangs/" + gudangId + "/divisi")
            .then(res => res.json())
            .then(data => {
                if (data.is_operasional && data.divisi && data.divisi.length > 0) {
                    divisiWrapper.style.display = 'block';
                    selectDivisi.required = true;
                    let opts = '<option value="">-- Pilih Divisi Tujuan --</option>';
                    data.divisi.forEach(d => {
                        let isSel = (selectedId && selectedId == d.id) ? 'selected' : '';
                        opts += `<option value="${d.id}" ${isSel}>${d.nama}</option>`;
                    });
                    selectDivisi.innerHTML = opts;
                } else {
                    divisiWrapper.style.display = 'none';
                    selectDivisi.innerHTML = '<option value="">-- Pilih Divisi --</option>';
                    selectDivisi.required = false;
                }
                refreshAllBarangSelects();
            })
            .catch(() => {
                divisiWrapper.style.display = 'none';
                selectDivisi.required = false;
                refreshAllBarangSelects();
            });
    }

    if (selectGudang) {
        selectGudang.addEventListener('change', function() {
            fetchDivisi(this.value);
            fetchSuggestions(this.value, selectDivisi ? selectDivisi.value : null);
            refreshAllBarangSelects();
        });

        if (selectGudang.value) {
            fetchDivisi(selectGudang.value, currentDivisiId);
            fetchSuggestions(selectGudang.value, currentDivisiId);
        }
    }

    if (selectDivisi) {
        selectDivisi.addEventListener('change', function() {
            fetchSuggestions(selectGudang ? selectGudang.value : null, this.value);
            refreshAllBarangSelects();
        });
    }

    if (btnApplyAll) {
        btnApplyAll.addEventListener('click', applyAllSuggestions);
    }
});
</script>

</x-app-layout>