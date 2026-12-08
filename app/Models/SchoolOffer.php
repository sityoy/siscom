<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolOffer extends Model
{
    protected $fillable = ['submission_token', 'school', 'letter_date', 'created_by'];

    protected $hidden = ['submission_token', 'pdf_content', 'docx_content'];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'archived_at' => 'datetime',
            'created_by' => 'integer',
            'proposal_details' => 'array',
            'accepted_on' => 'date',
            'acceptance' => 'array',
        ];
    }
}
