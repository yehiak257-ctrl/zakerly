<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttemptQuestion extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'exam_question_id',
        'user_answer',
        'is_correct',
        'feedback'
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function examQuestion()
    {
        return $this->belongsTo(ExamQuestion::class);
    }
}
