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
