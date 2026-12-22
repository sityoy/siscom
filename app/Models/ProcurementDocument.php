<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class ProcurementDocument extends Model
{
    public const TYPES = [
        'quotation' => 'Surat Penawaran',
        'negotiation_minutes' => 'Berita Acara Negosiasi',
        'purchase_order' => 'Surat Pesanan / SPK',
        'work_order' => 'Surat Perintah Tugas (SPT)',
        'work_report' => 'Laporan Pelaksanaan Pekerjaan',
        'delivery_note' => 'Surat Jalan',
        'handover' => 'Berita Acara Serah Terima (BAST)',
        'payment_request' => 'Surat Permohonan Pembayaran',
        'receipt' => 'Kwitansi',
    ];

    public const TYPE_CODES = [
        'quotation' => 'SPH',
        'negotiation_minutes' => 'BAN',
        'purchase_order' => 'SPK',
        'work_order' => 'SPT',
        'work_report' => 'LPP',
        'delivery_note' => 'SJ',
        'handover' => 'BAST',
        'payment_request' => 'SPP',
        'receipt' => 'KWT',
    ];

    public const STATUSES = [
        'ready' => 'Siap Digunakan',
        'awaiting_signature' => 'Menunggu Tanda Tangan',
        'signed' => 'Sudah Ditandatangani',
        'paid' => 'Sudah Dibayar',
        'archived' => 'Diarsipkan',
    ];

    protected $fillable = [
        'project_id',
        'invoice_id',
        'created_by',
        'type',
        'document_number',
        'document_date',
        'status',
        'title',
        'subject',
        'amount',
        'work_start_date',
        'work_end_date',
        'school_signer_name',
        'school_signer_title',
        'provider_signer_name',
        'provider_signer_title',
        'funding_source',
        'transaction_method',
        'transaction_type',
        'provider_tax_status',
        'tax_base',
        'vat_amount',
        'income_tax_amount',
        'terms',
        'notes',
        'signed_file_path',
        'metadata',
    ];

    protected $casts = [
        'work_start_date' => 'date',
        'work_end_date' => 'date',
        'amount' => 'decimal:2',
        'tax_base' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'income_tax_amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    protected function documentDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value
                ? Carbon::parse($value)->startOfDay()
                : null,
            set: fn ($value) => $value
                ? Carbon::parse($value)->toDateString()
                : null,
        );
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public static function packageTypes(bool $hasGoods): array
    {
        return $hasGoods ? self::TYPES : array_diff_key(self::TYPES, ['delivery_note' => true]);
    }

    public function invoiceItemHeading(): ?string
    {
        return match ($this->type) {
            'delivery_note' => 'Barang yang Dikirim',
            'handover' => 'Ruang Lingkup Serah Terima',
            'quotation', 'negotiation_minutes', 'purchase_order', 'work_order', 'work_report' => 'Rincian Barang dan Jasa dari Invoice',
            default => null,
        };
    }

    public function invoiceLineItems(): ?Collection
    {
        if (!$this->invoice || !$this->invoiceItemHeading()) {
            return null;
        }

        $items = $this->invoice->items;

        return $this->type === 'delivery_note' ? $items->where('item_type', 'goods')->values() : $items;
    }

    public function recipientName(): ?string
    {
        return ($this->metadata['recipient_name'] ?? null)
            ?: ($this->project?->client?->name ?: $this->invoice?->billingName());
    }

    public function recipientAddress(): ?string
    {
        return ($this->metadata['recipient_address'] ?? null)
            ?: ($this->project?->client?->address ?: $this->invoice?->billingAddress());
    }

    public function recipientSignatureName(): ?string
    {
        return $this->project?->client?->signatureCompanyName() ?: $this->recipientName();
    }

    public function sourceTitle(): string
    {
        return $this->subject ?: ($this->project?->title ?? 'Invoice '.$this->invoiceReference());
    }

    public function invoiceReference(): ?string
    {
        return $this->invoice?->invoice_number ?? ($this->metadata['invoice_reference'] ?? null);
    }

    public function sourcePackage(): ?ProcurementPackage
    {
        return $this->project?->procurementPackage ?? $this->invoice?->procurementPackage;
    }

    public function deliveryAddress(): ?string
    {
        return ($this->metadata['delivery_address'] ?? null)
            ?: ($this->invoice?->billingAddress() ?: $this->recipientAddress());
    }

    public function assignAutomaticNumber(): void
    {
        if (!$this->exists || !str_starts_with($this->document_number, 'TEMP-')) {
            return;
        }

        $date = $this->document_date ?? now();
        $code = self::TYPE_CODES[$this->type] ?? 'DOC';
        $month = self::romanMonth((int) $date->format('n'));
        $year = $date->format('Y');

        $lastSequence = static::query()
            ->whereKeyNot($this->getKey())
            ->where('type', $this->type)
            ->whereYear('document_date', $year)
            ->pluck('document_number')
            ->map(function (string $number) use ($code, $year): ?int {
                $pattern = '/^(\d+)\/'.preg_quote($code, '/').'\/SIS\/[IVXLCDM]+\/'.$year.'$/';

                return preg_match($pattern, $number, $matches)
                    ? (int) $matches[1]
                    : null;
            })
            ->filter(fn (?int $sequence) => $sequence !== null)
            ->max() ?? 0;

        $this->forceFill([
            'document_number' => sprintf(
                '%03d/%s/SIS/%s/%s',
                $lastSequence + 1,
                $code,
                $month,
                $year,
            ),
        ])->saveQuietly();
    }

    private static function romanMonth(int $month): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$month];
    }
}
