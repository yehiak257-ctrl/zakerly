<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamQuestion extends Model
{
    protected $fillable = [
        'document_id',
        'type',
        'question',
        'options',
        'answer',
        'evidence'
    ];

    protected $casts = [
        'options' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
