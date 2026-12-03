<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembelian extends Model
{
    protected $table = 'pembelian';

    protected $fillable = [
        'kode_pembelian',
        'supplier_id',
        'gudang_id',
        'divisi_id',
        'tanggal',
        'total',
        'keterangan',
        'created_by',
        // Pembayaran
        'metode_pembayaran',
        'tanggal_jatuh_tempo',
        'persen_dp',
        'nominal_dp',
        'tanggal_pelunasan',
        'catatan_pembayaran',
        'dicatat_oleh',
        'dicatat_pada',
        // Penerimaan barang
        'is_diterima',
        'diterima_at',
        'diterima_oleh',
        // Pelunasan
        'is_lunas',
        'lunas_at',
        'nominal_pelunasan',
        'catatan_pelunasan',
        'tax_service',
    ];

    protected $casts = [
        'is_diterima'       => 'boolean',
        'is_lunas'          => 'boolean',
        'lunas_at'          => 'datetime',
        'diterima_at'       => 'datetime',
        'nominal_pelunasan' => 'decimal:2',
        'nominal_dp'        => 'decimal:2',
        'tax_service'       => 'decimal:2',
    ];

    public $timestamps = false;

    /**
     * Accessor untuk status apakah transaksi pembelian ini telah dihapus/dibatalkan.
     * Bekerja 100% menggunakan kolom database yang sudah ada (catatan_pembayaran/keterangan)
     * tanpa memerlukan migrasi atau perubahan skema database di server hosting.
     */
    public function getIsDeletedAttribute(): bool
    {
        if (isset($this->attributes['is_deleted']) && $this->attributes['is_deleted']) {
            return true;
        }
        $catatan = (string) ($this->attributes['catatan_pembayaran'] ?? '');
        if (str_starts_with($catatan, '[DELETED]') || str_starts_with($catatan, '[BATAL]')) {
            return true;
        }
        $keterangan = (string) ($this->attributes['keterangan'] ?? '');
        if (str_starts_with($keterangan, '[BATAL]') || str_starts_with($keterangan, '[DELETED]')) {
            return true;
        }
        return false;
    }

    public function isDeleted(): bool
    {
        return $this->getIsDeletedAttribute();
    }

    public function getAlasanBatalAttribute(): ?string
    {
        if (isset($this->attributes['alasan_batal']) && !empty($this->attributes['alasan_batal'])) {
            return $this->attributes['alasan_batal'];
        }
        $catatan = (string) ($this->attributes['catatan_pembayaran'] ?? '');
        if (str_starts_with($catatan, '[DELETED]') || str_starts_with($catatan, '[BATAL]')) {
            $parts = explode(']', $catatan, 2);
            return isset($parts[1]) ? trim($parts[1]) : 'Dihapus';
        }
        return null;
    }

    /**
     * Accessor metode pelunasan: mengambil dari catatan_pelunasan atau tabel pembayaran
     * tanpa memerlukan kolom tambahan di tabel pembelian.
     */
    public function getMetodePelunasanAttribute(): ?string
    {
        if (isset($this->attributes['metode_pelunasan']) && !empty($this->attributes['metode_pelunasan'])) {
            return $this->attributes['metode_pelunasan'];
        }
        $catatan = (string) ($this->attributes['catatan_pelunasan'] ?? '');
        if (preg_match('/\[(?:via\s+)?([A-Za-z0-9_\s]+)\]/i', $catatan, $matches)) {
            $val = strtolower(trim($matches[1]));
            if (str_contains($val, 'bri')) return 'transfer_bri';
            if (str_contains($val, 'bca')) return 'transfer_bca';
            if (str_contains($val, 'petty')) return 'petty_cash';
            if (str_contains($val, 'cash') || str_contains($val, 'tunai')) return 'cash';
            return $val;
        }
        $bayar = $this->pembayaran()->where('kategori_pembayaran', 'pembelian')->where('metode_pembayaran', 'like', '%Pelunasan%')->latest()->first();
        if ($bayar) {
            $m = strtolower($bayar->metode_pembayaran);
            if (str_contains($m, 'bri')) return 'transfer_bri';
            if (str_contains($m, 'bca')) return 'transfer_bca';
            if (str_contains($m, 'petty')) return 'petty_cash';
            if (str_contains($m, 'cash') || str_contains($m, 'tunai')) return 'cash';
        }
        return null;
    }

    /**
     * Accessor detail metode pembayaran awal: mengambil channel kas/bank
     * tanpa mengubah enum metode_pembayaran standar ('cod', 'termin', 'dp').
     */
    public function getMetodePembayaranDetailAttribute(): ?string
    {
        $catatan = (string) ($this->attributes['catatan_pembayaran'] ?? '');
        if (preg_match('/\[(?:via\s+)?([A-Za-z0-9_\s]+)\]/i', $catatan, $matches)) {
            return trim($matches[1]);
        }
        $bayar = $this->relationLoaded('pembayaran')
            ? $this->pembayaran
                ->where('kategori_pembayaran', 'pembelian')
                ->filter(fn($p) => !str_contains(strtolower((string) $p->metode_pembayaran), 'pelunasan'))
                ->sortByDesc('id')
                ->first()
            : $this->pembayaran()->where('kategori_pembayaran', 'pembelian')->where('metode_pembayaran', 'not like', '%Pelunasan%')->latest()->first();
        if ($bayar && !empty($bayar->metode_pembayaran)) {
            return $bayar->metode_pembayaran;
        }
        return strtoupper((string) ($this->attributes['metode_pembayaran'] ?? ''));
    }

    /**
     * Accessor kode metode pembayaran aktual (cash, petty_cash, transfer_bca, transfer_bri, tempo, termin, dp, cod).
     * Mengatasi enum database yang menyimpan semua pembayaran langsung sebagai 'cod'.
     */
    public function getMetodePembayaranAktualAttribute(): ?string
    {
        $raw = $this->attributes['metode_pembayaran'] ?? null;
        if (empty($raw)) {
            return null;
        }
        if (in_array($raw, ['dp', 'termin', 'tempo'], true)) {
            return $raw;
        }

        $detail = strtolower((string) ($this->getMetodePembayaranDetailAttribute() ?? ''));
        if ($detail !== '') {
            if (str_contains($detail, 'bri')) return 'transfer_bri';
            if (str_contains($detail, 'bca')) return 'transfer_bca';
            if (str_contains($detail, 'petty')) return 'petty_cash';
            if (str_contains($detail, 'cash') || str_contains($detail, 'tunai')) return 'cash';
        }

        return $raw;
    }

    /**
     * Accessor catatan pembayaran tanpa prefix tag internal seperti [transfer_bca].
     */
    public function getCatatanPembayaranBersihAttribute(): ?string
    {
        $catatan = trim((string) ($this->attributes['catatan_pembayaran'] ?? ''));
        if ($catatan === '') {
            return null;
        }
        $cleaned = trim((string) preg_replace('/^\[(?:cash|petty_cash|transfer_bca|transfer_bri|tempo|termin|dp|cod)\]\s*/i', '', $catatan));
        return $cleaned !== '' ? $cleaned : null;
    }

    /**
     * Accessor keterangan bersih (mengekstrak field 'note' jika keterangan menyimpan JSON metadata seperti {"divisi_id":4}).
     */
    public function getKeteranganBersihAttribute(): ?string
    {
        $keterangan = trim((string) ($this->attributes['keterangan'] ?? ''));
        if ($keterangan === '') {
            return null;
        }
        if (str_starts_with($keterangan, '{')) {
            $decoded = json_decode($keterangan, true);
            if (is_array($decoded)) {
                $note = trim((string) ($decoded['note'] ?? ''));
                return $note !== '' ? $note : null;
            }
        }
        return $keterangan;
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function gudang()
    {
        return $this->belongsTo(MasterGudang::class, 'gudang_id');
    }

    public function getDivisiIdAttribute(): ?int
    {
        if (isset($this->attributes['divisi_id']) && !is_null($this->attributes['divisi_id'])) {
            return (int) $this->attributes['divisi_id'];
        }
        if (isset($this->runtime_divisi_id) && !is_null($this->runtime_divisi_id)) {
            return (int) $this->runtime_divisi_id;
        }
        $keterangan = (string) ($this->attributes['keterangan'] ?? '');
        if (!empty($keterangan) && str_starts_with(trim($keterangan), '{')) {
            $decoded = json_decode($keterangan, true);
            if (is_array($decoded) && isset($decoded['divisi_id'])) {
                return (int) $decoded['divisi_id'];
            }
        }
        return null;
    }

    public function setDivisiIdAttribute($value): void
    {
        $meta = [];
        $keterangan = (string) ($this->attributes['keterangan'] ?? '');
        if (!empty($keterangan)) {
            $decoded = json_decode($keterangan, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            } elseif (!str_starts_with(trim($keterangan), '{')) {
                $meta['note'] = $keterangan;
            }
        }
        if ($value) {
            $meta['divisi_id'] = (int) $value;
        } else {
            unset($meta['divisi_id']);
        }
        $this->attributes['keterangan'] = !empty($meta) ? json_encode($meta) : null;
    }

    public function getDivisiAttribute()
    {
        $divId = $this->getDivisiIdAttribute();
        if (!$divId) {
            return null;
        }
        static $divisiCache = null;
        if ($divisiCache === null) {
            $divisiCache = \App\Models\GudangDivisi::all()->keyBy('id');
        }
        return $divisiCache->get($divId);
    }

    public function details()
    {
        return $this->hasMany(PembelianDetail::class, 'pembelian_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pembelian_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function penerimaDiterima()
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER: apakah bisa diedit / dihapus
    |--------------------------------------------------------------------------
    | Terkunci jika: sudah diterima ATAU sudah lunas
    */

    public function isTerkunci(): bool
    {
        return $this->is_diterima || $this->is_lunas;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER: apakah tombol terima bisa diklik
    |--------------------------------------------------------------------------
    */

    public function bisaDiterima(): bool
    {
        return !$this->is_diterima;
    }

    public function isReceived(): bool
    {
        return (bool) $this->is_diterima;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER: apakah perlu tombol lunasi
    |--------------------------------------------------------------------------
    | Hanya untuk DP & Termin yang belum lunas
    */

    public function perluLunasi(): bool
    {
        return in_array($this->metode_pembayaran, ['dp', 'termin'])
            && !$this->is_lunas;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI EDITABLE (lama — dipertahankan untuk kompatibilitas)
    |--------------------------------------------------------------------------
    */

    public function isEditable(): bool
    {
        // Jika sudah terkunci, langsung false
        if ($this->isTerkunci()) {
            return false;
        }

        foreach ($this->details as $detail) {
            $stok = \App\Models\StokGudang::where('barang_id', $detail->barang_id)
                ->where('gudang_id', $this->gudang_id)
                ->first();

            if (!$stok || $stok->jumlah < $detail->qty) {
                return false;
            }
        }

        return true;
    }
}