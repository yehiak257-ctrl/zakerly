<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSummary extends Model
{
    protected $fillable = [
        'document_id',
        'summary',
        'questions'
    ];

    protected $casts = [
        'questions' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
