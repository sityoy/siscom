<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public const TYPES = [
        'goods' => 'Barang',
        'service' => 'Jasa',
        'rental' => 'Sewa',
        'license' => 'Lisensi/Software',
        'other' => 'Lainnya',
    ];

    public const UNITS = [
        'Pcs', 'Unit', 'Paket', 'Set', 'Lisensi', 'Orang', 'Siswa',
        'Jam', 'Hari', 'Bulan', 'Tahun', 'Meter', 'Kg', 'Lot',
    ];

    protected $fillable = [

        'invoice_id',

        'description',

        'item_type',

        'specification',

        'qty',

        'unit',

        'price',

        'total',

        'duration',

        'duration_type',

        'start_date',

        'end_date',

    ];

    public function goodsCategory(): ?string
    {
        if ($this->item_type !== 'goods') {
            return null;
        }

        // Classify the product name so references in specifications do not override the item itself.
        $name = trim($this->description);
        $accessories = 'charger|adaptor|adapter|baterai|battery|tas|sleeve|mouse|keyboard|kabel|headset|dock|ram|ssd|hdd';

        return match (true) {
            preg_match('/^(?:original\s+|ori\s+)?(?:'.$accessories.')\b/i', $name) === 1 => 'Aksesori dan Komponen',
            preg_match('/^(?:printer|scanner)\b/i', $name) === 1 => 'Printer dan Pemindai',
            preg_match('/\b(?:tinta|toner|ink|cartridge)\b/i', $name) === 1 => 'Tinta dan Toner',
            preg_match('/\b(?:laptop|notebook|macbook|chromebook|thinkpad|ideapad|latitude|vivobook|zenbook|elitebook|probook)\b|\blenovo\s+[a-z]\d{3,4}\b/i', $name) === 1 => 'Laptop',
            preg_match('/\b(?:printer|scanner|epson ecotank|canon pixma|hp laserjet|brother dcp)\b/i', $name) === 1 => 'Printer dan Pemindai',
            preg_match('/\b(?:monitor|desktop|komputer|pc|imac)\b/i', $name) === 1 => 'Komputer dan Monitor',
            preg_match('/\b(?:router|switch|mikrotik|access point|repeater|modem)\b/i', $name) === 1 => 'Perangkat Jaringan',
            preg_match('/\b(?:'.$accessories.')\b/i', $name) === 1 => 'Aksesori dan Komponen',
            default => 'Barang Lainnya',
        };
    }

    public function workDetails(): array
    {
        $details = [trim($this->qty.' '.$this->unit)];

        if (filled($this->specification)) {
            $details[] = trim($this->specification);
        }

        if ($this->duration > 0) {
            $details[] = 'Durasi '.trim($this->duration.' '.$this->duration_type);
        }

        $start = $this->start_date ? Carbon::parse($this->start_date)->format('d/m/Y') : null;
        $end = $this->end_date ? Carbon::parse($this->end_date)->format('d/m/Y') : null;
        if ($start && $end) {
            $details[] = $start.'–'.$end;
        } elseif ($start) {
            $details[] = 'Mulai '.$start;
        } elseif ($end) {
            $details[] = 'Sampai '.$end;
        }

        return $details;
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->item_type] ?? ucfirst($this->item_type);
    }
}
