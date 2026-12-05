<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryNote extends Model
{
    protected $fillable = ['client_id', 'issued_by', 'number', 'shipped_on', 'shipment', 'pdf_content'];

    protected $hidden = ['pdf_content'];

    protected function casts(): array
    {
        return ['shipped_on' => 'date', 'shipment' => 'array'];
    }
}
