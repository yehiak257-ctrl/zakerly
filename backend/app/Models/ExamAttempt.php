<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'document_id',
        'status',
        'score',
        'expires_at',
        'submitted_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function attemptQuestions()
    {
        return $this->hasMany(ExamAttemptQuestion::class);
    }
}
