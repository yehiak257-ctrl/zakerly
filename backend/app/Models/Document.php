<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'subject_id',
        'original_name',
        'path',
        'mime_type',
        'size',
        'status'
    ];
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function chunks()
    {
        return $this->hasMany(Chunk::class);
    }

    public function summary()
    {
        return $this->hasOne(DocumentSummary::class);
    }

    public function examQuestions()
{
    return $this->hasMany(ExamQuestion::class);
}
}
