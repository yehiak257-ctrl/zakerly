<?php

namespace App\Services;

use App\Models\Document;
use App\Models\ExamQuestion;
use RuntimeException;

class ExamBankService
{
    // عدد مرات الطلب من الموديل في كل توليد (كل مرة 10 أسئلة)
    private const ROUNDS = 3;

    private AiService $ai;
    private StudyPackService $studyPack;

    public function __construct(AiService $ai, StudyPackService $studyPack)
    {
        $this->ai = $ai;
        $this->studyPack = $studyPack;
    }

    // بنولد أسئلة جديدة للملف ونضيفها للبنك، ونرجع عدد اللي اتضاف
    // لو البنك فيه أسئلة قبل كده، الأسئلة الجديدة مش بتتكرر
    public function generate(Document $document): int
    {
        $text = $this->studyPack->getDocumentText($document);

        if ($text === '') {
            throw new RuntimeException('Document has no text yet.');
        }

        // عناوين الأسئلة اللي موجودة، علشان نقول للموديل ميكررهاش
        $usedTitles = $document->examQuestions()->pluck('question')->all();

        $added = 0;

        for ($round = 1; $round <= self::ROUNDS; $round++) {
            $data = $this->askModel($text, $usedTitles);
            $questions = $this->studyPack->cleanQuestions($data['questions'] ?? [], $text);

            foreach ($questions as $question) {
                // لو السؤال ده اتولد قبل كده نتجاهله
                if (in_array($question['question'], $usedTitles, true)) {
                    continue;
                }

                $this->saveQuestion($document, $question);

                $usedTitles[] = $question['question'];
                $added = $added + 1;
            }
        }

        if ($added === 0) {
            throw new RuntimeException('Model returned no new valid questions.');
        }

        return $added;
    }

    // نحفظ سؤال واحد كصف في الجدول
    private function saveQuestion(Document $document, array $question): void
    {
        ExamQuestion::create([
            'document_id' => $document->id,
            'type' => $question['type'],
            'question' => $question['question'],
            'options' => $question['options'] ?? null,
            'answer' => $question['answer'],
            'evidence' => $question['evidence'],
        ]);
    }

    // بنطلب 10 أسئلة (4 اختيار، 3 صح وغلط، 3 مقالي)
    private function askModel(string $text, array $usedTitles): array
    {
        $instructions = 'You create exam questions using ONLY the provided text. '
            .'Never use outside knowledge. '
            .'Write in the same language as the text, but keep English technical terms in English. '
            .'Do NOT use markdown. '
            .'Return ONLY valid JSON, with no text before or after it. '
            .'The JSON format is: '
            .'{"questions": ['
            .'{"type": "mcq", "question": "...", "options": ["a", "b", "c", "d"], "answer": "one of the options exactly", "evidence": "..."}, '
            .'{"type": "true_false", "question": "...", "answer": "true or false", "evidence": "..."}, '
            .'{"type": "essay", "question": "...", "answer": "a short model answer", "evidence": "..."}'
            .']}. '
            .'The evidence field must be a short sentence copied EXACTLY from the text, word for word. '
            .'Create exactly 10 questions: 4 mcq, 3 true_false, 3 essay. '
            .'Cover different parts of the text.';

        $prompt = "النص:\n".$text;

        // آخر 60 سؤال بس علشان البرومبت ميكبرش
        $recentTitles = array_slice($usedTitles, -60);

        if (count($recentTitles) > 0) {
            $prompt = $prompt."\n\nDo NOT repeat or rephrase these existing questions:\n- ".implode("\n- ", $recentTitles);
        }

        $raw = $this->ai->ask(instructions: $instructions, prompt: $prompt);

        return $this->studyPack->parseJson($raw);
    }
}
