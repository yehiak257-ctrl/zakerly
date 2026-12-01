<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\ExamAttempt;
use App\Services\ExamService;
use App\Http\Requests\Exam\SubmitExamRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamController extends Controller
{
    public function start(Request $request, Document $document, ExamService $service)
    {
        Gate::authorize('view', $document->subject);

        $attempt = $service->start($request->user(), $document);

        return response()->json(['data' => $this->format($attempt)]);
    }

    public function submit(SubmitExamRequest $request, ExamAttempt $examAttempt, ExamService $service)
    {
        Gate::authorize('submit', $examAttempt);

        $attempt = $service->submit($examAttempt, $request->validated('answers'));

        return response()->json(['data' => $this->formatResult($attempt)]);
    }

    private function format(ExamAttempt $attempt): array
    {
        $attempt->load('attemptQuestions.examQuestion');

        $questions = [];
        foreach ($attempt->attemptQuestions as $item) {
            $questions[] = [
                'id' => $item->id,
                'type' => $item->examQuestion->type,
                'question' => $item->examQuestion->question,
                'options' => $item->examQuestion->options,
            ];
        }

        return [
            'id' => $attempt->id,
            'expires_at' => $attempt->expires_at,
            'questions' => $questions,
        ];
    }

    private function formatResult(ExamAttempt $attempt): array
    {
        $attempt->load('attemptQuestions.examQuestion');

        $items = [];
        foreach ($attempt->attemptQuestions as $item) {
            $items[] = [
                'id' => $item->id,
                'type' => $item->examQuestion->type,
                'question' => $item->examQuestion->question,
                'options' => $item->examQuestion->options,
                'user_answer' => $item->user_answer,
                'correct_answer' => $item->examQuestion->answer,
                'is_correct' => $item->is_correct,
                'feedback' => $item->feedback,
            ];
        }

        return [
            'id' => $attempt->id,
            'score' => $attempt->score,
            'items' => $items,
        ];
    }
}
