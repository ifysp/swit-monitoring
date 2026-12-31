<?php

namespace App\Models;

// File: app/Models/ActivityLog.php  (GANTI SELURUH ISI — versi R-01)

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null; // hanya created_at

    protected $fillable = [
        'user_id', 'event', 'subject_type', 'subject_id', 'subject_label', 'changes',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nama jenis data dalam bahasa Indonesia. */
    public const TYPE_LABELS = [
        Customer::class => 'Customer',
        Room::class => 'Ruangan',
        UsgModel::class => 'Model USG',
        UsgUnit::class => 'Alat USG',
        Workstation::class => 'PC',
        PurchaseOrder::class => 'Purchase Order',
        Invoice::class => 'Invoice',
        Installation::class => 'Instalasi',
        VpLicense::class => 'Lisensi ViewPoint',
        TricefyActivation::class => 'Aktivasi Tricefy',
        PaymentTerm::class => 'Penagihan',
        ServiceVisit::class => 'Kunjungan',
    ];

    public const EVENT_LABELS = [
        'created' => 'menambah',
        'updated' => 'mengubah',
        'deleted' => 'menghapus',
        'restored' => 'memulihkan',
        'force_deleted' => 'menghapus permanen',
    ];

    public const EVENT_COLORS = [
        'created' => 'success',
        'updated' => 'info',
        'deleted' => 'danger',
        'restored' => 'warning',
        'force_deleted' => 'danger',
    ];

    /** Nama kolom yang lebih mudah dibaca. Kolom yang tidak ada di sini ditampilkan apa adanya. */
    public const FIELD_LABELS = [
        'started_at' => 'Jam Mulai', 'ended_at' => 'Jam Selesai',
        'name' => 'Nama', 'type' => 'Tipe', 'city' => 'Kota', 'address' => 'Alamat', 'notes' => 'Catatan',
        'pic_name' => 'PIC', 'pic_phone' => 'Telepon PIC', 'pic_email' => 'Email PIC',
        'po_number' => 'No. PO', 'po_date' => 'Tanggal PO', 'file_path' => 'File',
        'invoice_number' => 'No. Invoice', 'invoice_date' => 'Tanggal Invoice', 'final_price' => 'Harga Final',
        'payment_method' => 'Cara Bayar', 'ba_date' => 'Tanggal BA', 'ba_file' => 'File BA',
        'faktur_date' => 'Tanggal Tukar Faktur', 'faktur_receipt_file' => 'Tanda Terima',
        'tax_invoice_number' => 'No. Faktur Pajak', 'tax_invoice_file' => 'File Faktur Pajak',
        'room_id' => 'Ruangan', 'usg_unit_id' => 'Alat USG', 'workstation_id' => 'PC', 'installed_at' => 'Tanggal Instalasi',
        'app_version' => 'Versi', 'site_id' => 'Site ID', 'account_email' => 'Email Akun', 'account_id' => 'ID Akun',
        'email_password' => 'Password Email', 'tricefy_password' => 'Password Tricefy',
        'activated_at' => 'Tanggal Aktivasi', 'expires_at' => 'Berakhir',
        'source_site_id' => 'Site Asal', 'issued_at' => 'Tanggal Dipasang', 'valid_until' => 'Berlaku S.d.', 'is_active' => 'Aktif',
        'term_number' => 'Cicilan Ke', 'due_date' => 'Jatuh Tempo', 'amount' => 'Nominal', 'paid_at' => 'Tanggal Bayar', 'proof_file' => 'Bukti Bayar',
        'serial_number' => 'SN', 'hostname' => 'Hostname', 'asset_code' => 'Kode Aset', 'ownership' => 'Kepemilikan',
        'processor' => 'Processor', 'motherboard' => 'Motherboard', 'gpu' => 'GPU', 'ram' => 'RAM', 'monitor' => 'Monitor', 'os' => 'OS',
        'vendor' => 'Vendor', 'purchase_date' => 'Tanggal Beli', 'purchase_invoice' => 'No. Purchase Request', 'purchase_price' => 'Harga Beli', 'warranty_until' => 'Garansi S.d.',
        'handed_over_at' => 'Tanggal Serah', 'handed_over_invoice_id' => 'Invoice Penyerahan', 'delivered_workstation_id' => 'PC Diserahkan', 'status' => 'Status', 'brand' => 'Merk', 'model' => 'Model',
    ];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->subject_type] ?? class_basename($this->subject_type);
    }

    public function getEventLabelAttribute(): string
    {
        return self::EVENT_LABELS[$this->event] ?? $this->event;
    }

    /** Kalimat ringkas, contoh: "Kak Sara mengubah Invoice INV-0001 (Tanggal BA, File BA)". */
    public function getDescriptionAttribute(): string
    {
        $who = $this->user?->name ?? 'Sistem';
        // pakai getAttribute(): $this->changes di dalam model adalah properti internal Laravel, bukan kolom
        $changes = $this->getAttribute('changes');
        $fields = $this->event === 'updated' && is_array($changes) && $changes
            ? ' (' . collect(array_keys($changes))->map(fn ($f) => self::FIELD_LABELS[$f] ?? $f)->implode(', ') . ')'
            : '';

        return "{$who} {$this->event_label} {$this->type_label} {$this->subject_label}{$fields}";
    }
}