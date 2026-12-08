<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceHandover extends Model
{
    protected $fillable = [
        'handover_date',
        'location',
        'recipient_name',
        'recipient_address',
        'recipient_signer',
        'recipient_title',
        'provider_signer',
        'provider_title',
        'notes',
    ];

    protected $casts = ['handover_date' => 'date'];

    public function getNumberAttribute(): string
    {
        return sprintf('%04d/BAST-INV/SIS/%s', $this->id, $this->created_at->format('Y'));
    }
}
