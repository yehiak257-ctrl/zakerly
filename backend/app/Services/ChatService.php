<?php

namespace App\Services;

use App\Models\Chunk;
use App\Models\Subject;

class ChatService
{
    public function __construct(private AiService $ai) {}

    public function search(Subject $subject, string $question, int $limit = 5)
    {
        // 1) نحول السؤال لأرقام (embedding)
        $questionVector = $this->ai->embedOne($question);

        // 2) نجيب chunks الملفات الجاهزة في المادة دي
        $chunks = Chunk::whereHas('document', function ($query) use ($subject) {
            $query->where('subject_id', $subject->id)->where('status', 'ready');
        })->get();

        // 3) نديل كل chunk درجة تشابه مع السؤال
        foreach ($chunks as $chunk) {
            $chunk->score = $this->similarity($questionVector, $chunk->embedding);
        }

        // 4) نرتب من الأقرب للأبعد ونرجع أول $limit
        return $chunks->sortByDesc('score')->take($limit)->values();
    }

    // بيرجع رقم من 0 لـ 1، وكل ما قرب لـ 1 المعنى أقرب
    private function similarity(array $a, array $b): float
    {
        $dot = 0;
        $lengthA = 0;
        $lengthB = 0;

        foreach ($a as $i => $number) {
            $dot += $number * $b[$i];
            $lengthA += $number * $number;
            $lengthB += $b[$i] * $b[$i];
        }

        return $dot / (sqrt($lengthA) * sqrt($lengthB));
    }
}