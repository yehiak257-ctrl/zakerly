<?php

namespace App\Services;

use App\Models\Document;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\ExamQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ApiException;

class ExamService
{
    public const FREE_ATTEMPTS = 2;
    public const MINUTES = 15;

    private const PICK = [
        'mcq' => 4,
        'true_false' => 3,
        'essay' => 3,
    ];

    private ExamBankService $bank;
    private ExamGrader $grader;

    public function __construct(ExamBankService $bank, ExamGrader $grader)
    {
        $this->bank = $bank;
        $this->grader = $grader;
    }

    public function start(User $user, Document $document): ExamAttempt
    {
        $running = ExamAttempt::where('user_id', $user->id)
            ->where('document_id', $document->id)
            ->where('status', 'in_progress')
            ->where('expires_at', '>', now())
            ->first();

        if ($running) {
            return $running;
        }

        $used = ExamAttempt::where('user_id', $user->id)
            ->where('document_id', $document->id)
            ->count();

        if ($used >= self::FREE_ATTEMPTS && ! $user->isSubscribed()) {
            throw new ApiException('Free attempts finished.', 402);
        }

        if ($document->examQuestions()->count() < 10) {
            $this->bank->generate($document);
        }

        $picked = [];
        foreach (self::PICK as $type => $count) {
            $questions = ExamQuestion::where('document_id', $document->id)
                ->where('type', $type)
                ->inRandomOrder()
                ->limit($count)
                ->get();

            foreach ($questions as $question) {
                $picked[] = $question;
            }
        }

        if (count($picked) === 0) {
            throw new ApiException('No questions available.', 422);
        }

        return DB::transaction(function () use ($user, $document, $picked) {
            $attempt = ExamAttempt::create([
                'user_id' => $user->id,
                'document_id' => $document->id,
                'status' => 'in_progress',
                'expires_at' => now()->addMinutes(self::MINUTES),
            ]);

            foreach ($picked as $question) {
                ExamAttemptQuestion::create([
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $question->id,
                ]);
            }

            return $attempt;
        });
    }

    public function submit(ExamAttempt $attempt, array $answers): ExamAttempt
    {
        if ($attempt->status === 'submitted') {
            throw new ApiException('Exam already submitted.', 422);
        }

        $items = $attempt->attemptQuestions()->with('examQuestion')->get();

        $answerById = [];
        foreach ($answers as $answer) {
            $text = '';
            if (isset($answer['answer'])) {
                $text = trim($answer['answer']);
            }
            $answerById[$answer['id']] = $text;
        }

        $points = [];
        $feedbacks = [];
        $essayItems = [];

        foreach ($items as $item) {
            $question = $item->examQuestion;

            $userAnswer = '';
            if (isset($answerById[$item->id])) {
                $userAnswer = $answerById[$item->id];
            }

            $item->user_answer = $userAnswer;
            $points[$item->id] = 0;

            if ($question->type === 'essay') {
                if ($userAnswer !== '') {
                    $essayItems[] = [
                        'id' => $item->id,
                        'question' => $question->question,
                        'model_answer' => $question->answer,
                        'student_answer' => $userAnswer,
                    ];
                }
            } else {
                if ($userAnswer === $question->answer) {
                    $points[$item->id] = 1;
                }
            }
        }

        if (count($essayItems) > 0) {
            $graded = $this->grader->gradeEssays($essayItems);

            foreach ($graded as $itemId => $result) {
                $points[$itemId] = $result['points'];
                $feedbacks[$itemId] = $result['feedback'];
            }
        }

        DB::transaction(function () use ($attempt, $items, $points, $feedbacks) {
            $sum = 0;

            foreach ($items as $item) {
                $itemPoints = $points[$item->id];
                $sum = $sum + $itemPoints;

                $item->is_correct = ($itemPoints == 1);

                if (isset($feedbacks[$item->id])) {
                    $item->feedback = $feedbacks[$item->id];
                }

                $item->save();
            }

            $attempt->score = (int) round($sum / count($items) * 100);
            $attempt->status = 'submitted';
            $attempt->submitted_at = now();
            $attempt->save();
        });

        return $attempt;
    }
}
