<x-app-layout>
    <div class="container-fluid px-2 px-md-4 py-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Audit &amp; Rekonsiliasi Transfer Produksi (Central Kitchen &amp; Cold Kitchen)</h4>
                <p class="text-muted mb-0" style="font-size: 14px;">
                    Mode Dry-Run (read-only) untuk mengaudit mutasi <code>transfer_ck</code> terhadap alokasi WO/Produksi Approved (<code>status_produksi = 'Selesai'</code>), lengkap dengan backup, pemasangan Unique Index, dan rekonsiliasi per gudang/divisi.
                </p>
            </div>
            <a href="{{ route('stok-gudang.buku-pembantu.index', array_filter(['gudang_id' => $gudangId, 'divisi_id' => $divisiId])) }}" class="btn btn-secondary btn-sm fw-semibold px-3" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Buku Pembantu
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <strong>Berhasil!</strong> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <strong>Error!</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- FILTER -->
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('stok-gudang.buku-pembantu.audit-transfer-ck') }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Gudang Tujuan</label>
                        <select name="gudang_id" class="form-select form-select-sm">
                            <option value="">-- Semua Gudang / Outlet --</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}" {{ $gudangId == $g->id ? 'selected' : '' }}>[ID:{{ $g->id }}] {{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Divisi Tujuan</label>
                        <select name="divisi_id" class="form-select form-select-sm">
                            <option value="">-- Semua Divisi --</option>
                            @foreach($divisis as $d)
                                <option value="{{ $d->id }}" {{ $divisiId == $d->id ? 'selected' : '' }}>[ID:{{ $d->id }}] {{ $d->nama }} ({{ $d->gudang->nama ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Barang BSJ (Opsional)</label>
                        <select name="barang_id" class="form-select form-select-sm">
                            <option value="">-- Semua Barang --</option>
                            @foreach($bsjItems as $b)
                                <option value="{{ $b->id }}" {{ $barangId == $b->id ? 'selected' : '' }}>{{ $b->kode_barang }} - {{ $b->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-secondary">Inspeksi Kode Produksi</label>
                        <input type="text" name="inspect_kode" value="{{ $inspectKode ?? '' }}" class="form-control form-control-sm" placeholder="mis. D15CCB">
                    </div>
                    <div class="col-md-12 col-lg-12 d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4">
                            <i class="bi bi-search me-1"></i> Jalankan Audit Dry-Run / Inspeksi
                        </button>
                        <a href="{{ route('stok-gudang.buku-pembantu.audit-transfer-ck') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        @if(!empty($inspectKode))
        <div class="card border-primary shadow-sm mb-4 rounded-3">
            <div class="card-header bg-primary bg-opacity-10 text-primary fw-bold">
                <i class="bi bi-bug me-1"></i> Hasil Inspeksi Mendalam Kode Produksi: <code>{{ $inspectKode }}</code> ({{ count($inspectionResults ?? []) }} batch ditemukan)
            </div>
            <div class="card-body">
                @forelse($inspectionResults ?? [] as $ins)
                    @php $p = $ins['produksi']; @endphp
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="fw-bold mb-2">
                            Produksi #{{ $p->id }}: <code>{{ $p->kode_produksi }}</code>
                            | Status: <span class="badge bg-dark">{{ $p->status_produksi }}</span>
                            | Gudang Hasil: [{{ $p->gudang_hasil_id }}] {{ $p->gudang_hasil_nama ?? '-' }}
                            | Mulai: {{ $p->tanggal_mulai }} | Selesai: {{ $p->tanggal_selesai ?? '-' }}
                            | Pesanan Utama: #{{ $p->pesanan_id ?? 'NULL' }} ({{ $p->main_kode_pesanan ?? '-' }} / {{ $p->main_customer_nama ?? '-' }})
                        </div>
                        <div class="small fw-semibold text-secondary mb-1">Alokasi Produksi Pesanan ({{ count($ins['alokasis']) }}):</div>
                        <div class="table-responsive mb-2">
                            <table class="table table-sm table-bordered bg-white mb-0" style="font-size: 12px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Barang</th>
                                        <th>Pesanan / Customer</th>
                                        <th>Tipe / Status Pesanan</th>
                                        <th>Gudang/Divisi Pesanan</th>
                                        <th>Resolusi Tujuan</th>
                                        <th class="text-end">Qty Alokasi</th>
                                        <th class="text-end">Qty Pesanan Detail</th>
                                        <th>WO &amp; Pengiriman</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ins['alokasis'] as $a)
                                        <tr>
                                            <td>{{ $a->kode_barang }} - {{ $a->barang_nama }}</td>
                                            <td>#{{ $a->pesanan_id }} ({{ $a->kode_pesanan }})<br><strong>{{ $a->customer_nama ?? '-' }}</strong></td>
                                            <td>{{ $a->tipe_pesanan ?? '-' }} / {{ $a->status_pesanan ?? '-' }}</td>
                                            <td>G:{{ $a->pesanan_gudang_id ?? 'NULL' }} / D:{{ $a->pesanan_divisi_id ?? 'NULL' }}</td>
                                            <td>
                                                <span class="badge {{ $a->resolved_target['is_outlet'] ? 'bg-success' : 'bg-secondary' }}">
                                                    {{ $a->resolved_target['reason'] }}
                                                </span>
                                                G:{{ $a->resolved_target['gudang_id'] ?? 'NULL' }} / D:{{ $a->resolved_target['divisi_id'] ?? 'NULL' }}
                                            </td>
                                            <td class="text-end fw-bold">{{ number_format($a->qty_alokasi, 2, ',', '.') }}</td>
                                            <td class="text-end">{{ $a->pesanan_detail_qty !== null ? number_format($a->pesanan_detail_qty, 2, ',', '.') : 'TIDAK ADA' }}</td>
                                            <td>
                                                @foreach($a->work_orders as $wo)
                                                    <div>WO: {{ $wo->kode_wo }} ({{ $wo->status_wo }}, rcn={{ $wo->qty_rencana }})</div>
                                                @endforeach
                                                @foreach($a->pengirimans as $pg)
                                                    <div>DO: {{ $pg->no_pengiriman }} ({{ $pg->status_pengiriman }}, {{ $pg->kurir }})</div>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center text-muted">Tidak ada record alokasi_produksi_pesanan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="small fw-semibold text-secondary mb-1">Mutasi transaksi_stok (transfer_ck) untuk Produksi #{{ $p->id }} ({{ count($ins['txs']) }}):</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0" style="font-size: 12px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tx ID</th>
                                        <th>Tipe</th>
                                        <th>Tanggal</th>
                                        <th>Barang</th>
                                        <th>Asal &rarr; Tujuan</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Total Harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ins['txs'] as $tx)
                                        <tr>
                                            <td>#{{ $tx->id }}</td>
                                            <td>{{ $tx->tipe }}</td>
                                            <td>{{ $tx->tanggal }}</td>
                                            <td>{{ $tx->kode_barang }} - {{ $tx->barang_nama }}</td>
                                            <td>[{{ $tx->gudang_asal_id }}] {{ $tx->gudang_asal_nama }} &rarr; [{{ $tx->gudang_tujuan_id }}] {{ $tx->gudang_tujuan_nama }} / [{{ $tx->divisi_tujuan_id ?? 'NULL' }}] {{ $tx->divisi_tujuan_nama ?? 'NULL' }}</td>
                                            <td class="text-end fw-bold">{{ number_format($tx->qty, 2, ',', '.') }}</td>
                                            <td class="text-end">{{ number_format($tx->total_harga, 2, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted">Tidak ada mutasi transfer_ck.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-muted">Kode produksi <code>{{ $inspectKode }}</code> tidak ditemukan pada tabel <code>produksi</code>.</div>
                @endforelse
            </div>
        </div>
        @endif

        <!-- SUMMARY CARDS -->
        @php $sum = $report['summary']; @endphp
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Status Unique Index</div>
                        <div class="fw-bold fs-6 mt-1 {{ $hasUniqueIndex ? 'text-success' : 'text-warning' }}">
                            {{ $hasUniqueIndex ? 'TERPASANG' : 'BELUM ADA' }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Mutasi Valid</div>
                        <div class="fw-bold fs-4 text-success">{{ number_format($sum['valid_rows']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Anomali / Duplikat (Hapus)</div>
                        <div class="fw-bold fs-4 text-danger">{{ number_format($sum['to_delete']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Qty Beda Approval (Koreksi)</div>
                        <div class="fw-bold fs-4 text-warning">{{ number_format($sum['to_update']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Mutasi Hilang (Buat)</div>
                        <div class="fw-bold fs-4 text-info">{{ number_format($sum['to_create']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">Pesanan Salah Gudang</div>
                        <div class="fw-bold fs-4 text-secondary">{{ number_format($sum['pesanan_gudang_fixes']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- EXECUTE CONFIRMATION BOX -->
        <div class="card border-danger shadow-sm mb-4 rounded-3">
            <div class="card-header bg-danger bg-opacity-10 text-danger fw-bold">
                <i class="bi bi-shield-exclamation me-1"></i> Konfirmasi Eksekusi Koreksi Data Historis
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('stok-gudang.buku-pembantu.audit-transfer-ck.execute') }}" onsubmit="return confirm('Yakin ingin membuat backup dan mengeksekusi koreksi data historis sekarang?');">
                    @csrf
                    @if($barangId)<input type="hidden" name="barang_id" value="{{ $barangId }}">@endif
                    @if($gudangId)<input type="hidden" name="gudang_id" value="{{ $gudangId }}">@endif
                    @if($divisiId)<input type="hidden" name="divisi_id" value="{{ $divisiId }}">@endif

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="confirmExecute" name="confirm_execute" required>
                        <label class="form-check-label small fw-semibold" for="confirmExecute">
                            Saya sudah memeriksa hasil Dry-Run di bawah ini dan mengonfirmasi untuk: (1) membuat tabel backup <code>transaksi_stok_backup_transfer_ck_*</code>, (2) memperbaiki <code>pesanan.gudang_id</code> salah tujuan, (3) menghapus anomali/duplikat, mengoreksi qty approval, dan membuat mutasi hilang secara idempotent, (4) memasang <code>UNIQUE INDEX uq_transaksi_stok_transfer_ck</code>, dan (5) menghitung ulang saldo stok &amp; HPP.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-danger fw-semibold px-4">
                        <i class="bi bi-play-circle-fill me-1"></i> Backup &amp; Eksekusi Koreksi Sekarang
                    </button>
                </form>
            </div>
        </div>

        <!-- RECONCILIATION TABLE -->
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-header bg-white fw-bold">
                Laporan Rekonsiliasi per Gudang &amp; Divisi ({{ $executionResult ? 'Sesudah Eksekusi Terbaru' : 'Kondisi Saat Ini' }})
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Gudang Tujuan</th>
                            <th>Divisi Tujuan</th>
                            <th class="text-end">Baris Aktual</th>
                            <th class="text-end">Baris Approved WO</th>
                            <th class="text-end">Total Qty Aktual</th>
                            <th class="text-end">Total Qty Approved</th>
                            <th class="text-end">Selisih Qty</th>
                            <th class="text-end">Selisih BSJ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['reconciliation_after'] as $rec)
                            @php $ok = abs($rec['selisih_qty']) <= 0.01 && abs($rec['selisih_bsj']) <= 0.01; @endphp
                            <tr class="{{ $ok ? 'table-success' : 'table-warning' }}">
                                <td>[{{ $rec['gudang_id'] ?? 'NULL' }}] {{ $rec['gudang_nama'] }}</td>
                                <td>[{{ $rec['divisi_id'] ?? 'NULL' }}] {{ $rec['divisi_nama'] }}</td>
                                <td class="text-end">{{ number_format($rec['actual_rows']) }}</td>
                                <td class="text-end">{{ number_format($rec['expected_rows']) }}</td>
                                <td class="text-end">{{ number_format($rec['actual_qty'], 2, ',', '.') }}</td>
                                <td class="text-end">{{ number_format($rec['expected_qty'], 2, ',', '.') }}</td>
                                <td class="text-end fw-bold {{ abs($rec['selisih_qty']) > 0.01 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($rec['selisih_qty'], 2, ',', '.') }}
                                </td>
                                <td class="text-end fw-bold {{ abs($rec['selisih_bsj']) > 0.01 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($rec['selisih_bsj'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data transfer_ck / alokasi approved pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PESANAN SALAH GUDANG -->
        @if(!empty($report['pesanan_fixes']))
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-header bg-white fw-bold text-secondary">
                Pesanan Salah Gudang / Divisi Tujuan ({{ count($report['pesanan_fixes']) }} dokumen)
            </div>
            <div class="table-responsive" style="max-height: 300px;">
                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Pesanan ID</th>
                            <th>Kode Pesanan</th>
                            <th>Customer</th>
                            <th>Gudang Lama &rarr; Baru</th>
                            <th>Divisi Lama &rarr; Baru</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_slice($report['pesanan_fixes'], 0, 200) as $pf)
                            <tr>
                                <td>#{{ $pf['pesanan_id'] }}</td>
                                <td>{{ $pf['kode_pesanan'] }}</td>
                                <td>{{ $pf['customer_nama'] ?? '-' }}</td>
                                <td>{{ $pf['old_gudang_id'] ?? 'NULL' }} &rarr; <strong>{{ $pf['new_gudang_id'] ?? 'NULL' }}</strong></td>
                                <td>{{ $pf['old_divisi_id'] ?? 'NULL' }} &rarr; <strong>{{ $pf['new_divisi_id'] ?? 'NULL' }}</strong></td>
                                <td><span class="badge bg-secondary">{{ $pf['reason'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- ROWS TO DELETE -->
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-header bg-white fw-bold text-danger">
                Daftar Anomali &amp; Duplikat yang Akan Dihapus ({{ count($report['rows_to_delete']) }} baris)
            </div>
            <div class="table-responsive" style="max-height: 360px;">
                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Tx ID</th>
                            <th>Status Audit</th>
                            <th>Barang</th>
                            <th>Source ID / Kode Prod</th>
                            <th>Gudang/Divisi</th>
                            <th class="text-end">Qty</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($report['rows_to_delete'], 0, 300) as $d)
                            <tr>
                                <td>#{{ $d['id'] }}</td>
                                <td><span class="badge bg-danger">{{ $d['status'] }}</span></td>
                                <td>{{ $d['kode_barang'] }} - {{ $d['barang_nama'] }}</td>
                                <td>#{{ $d['source_id'] }} {{ $d['kode_produksi'] ? '('.$d['kode_produksi'].')' : '' }}</td>
                                <td>G:{{ $d['gudang_tujuan_id'] ?? 'NULL' }} / D:{{ $d['divisi_tujuan_id'] ?? 'NULL' }}</td>
                                <td class="text-end">{{ number_format($d['qty'], 2, ',', '.') }}</td>
                                <td>{{ $d['tanggal'] }}</td>
                                <td>{{ $d['detail'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-success py-3">Tidak ada baris anomali atau duplikat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ROWS TO UPDATE -->
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-header bg-white fw-bold text-warning">
                Daftar Mutasi dengan Qty/HPP Tidak Sesuai Approval ({{ count($report['rows_to_update']) }} baris)
            </div>
            <div class="table-responsive" style="max-height: 300px;">
                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Tx ID</th>
                            <th>Barang</th>
                            <th>Kode Produksi</th>
                            <th>Gudang/Divisi</th>
                            <th class="text-end">Qty Lama</th>
                            <th class="text-end">Qty Approval</th>
                            <th class="text-end">Total HPP Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($report['rows_to_update'], 0, 200) as $u)
                            <tr>
                                <td>#{{ $u['id'] }}</td>
                                <td>{{ $u['kode_barang'] }} - {{ $u['barang_nama'] }}</td>
                                <td>{{ $u['kode_produksi'] }}</td>
                                <td>G:{{ $u['gudang_tujuan_id'] }} / D:{{ $u['divisi_tujuan_id'] }}</td>
                                <td class="text-end text-danger">{{ number_format($u['old_qty'], 2, ',', '.') }}</td>
                                <td class="text-end text-success fw-bold">{{ number_format($u['new_qty'], 2, ',', '.') }}</td>
                                <td class="text-end">{{ number_format($u['new_total_harga'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-success py-3">Semua qty mutasi sudah cocok dengan qty approval.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ROWS TO CREATE -->
        <div class="card border-0 shadow-sm mb-4 rounded-3">
            <div class="card-header bg-white fw-bold text-info">
                Daftar Mutasi Hilang dari Dokumen WO Approved yang Akan Dibuat ({{ count($report['rows_to_create']) }} baris)
            </div>
            <div class="table-responsive" style="max-height: 300px;">
                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>Kode Produksi</th>
                            <th>Barang</th>
                            <th>Customer / Pesanan</th>
                            <th>Asal &rarr; Tujuan</th>
                            <th class="text-end">Qty Approval</th>
                            <th class="text-end">Total HPP</th>
                            <th>Tanggal Approval</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($report['rows_to_create'], 0, 200) as $c)
                            <tr>
                                <td>#{{ $c['source_id'] }} ({{ $c['kode_produksi'] }})</td>
                                <td>{{ $c['kode_barang'] }} - {{ $c['barang_nama'] }}</td>
                                <td>{{ $c['customer_nama'] }} ({{ $c['kode_pesanans'] }})</td>
                                <td>G:{{ $c['gudang_asal_id'] }} &rarr; G:{{ $c['gudang_tujuan_id'] }} / D:{{ $c['divisi_tujuan_id'] }}</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($c['qty'], 2, ',', '.') }}</td>
                                <td class="text-end">{{ number_format($c['total_harga'], 2, ',', '.') }}</td>
                                <td>{{ $c['tanggal'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-success py-3">Tidak ada mutasi approved yang hilang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
