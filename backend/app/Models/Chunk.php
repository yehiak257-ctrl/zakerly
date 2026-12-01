<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chunk extends Model
{
    protected $fillable = [
        'document_id',
        'position',
        'content',
        'embedding'
    ];

    protected function casts(): array
    {
        return [
            'embedding' => 'array'
        ];
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
