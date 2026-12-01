<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentSummary;
use RuntimeException;

class StudyPackService
{
    public const MAX_CHARS = 120000;

    public AiService $ai;

    public function __construct(AiService $ai)
    {
        $this->ai = $ai;
    }

    public function getOrCreate(Document $document): DocumentSummary
    {
        $existing = $document->summary;

        if ($existing) {
            return $existing;
        }

        // 1) نجمع نص الملف من الـ chunks بالترتيب
        $text = $this->getDocumentText($document);

        if ($text === '') {
            throw new RuntimeException('Document has no text yet.');
        }

        $data = $this->askModel($text);

        $questions = $this->cleanQuestions($data['questions'] ?? [], $text);

        if (count($questions) === 0) {
            throw new RuntimeException('Model returned no valid questions.');
        }

        return DocumentSummary::create([
            'document_id' => $document->id,
            'summary' => (string) ($data['summary'] ?? ''),
            'questions' => $questions,
        ]);
    }

    public function getDocumentText(Document $document): string
    {
        $chunks = $document->chunks()->orderBy('position')->get();

        $text = '';
        foreach ($chunks as $chunk) {
            $text = $text . $chunk->content . "\n";
        }

        $text = trim($text);

        return mb_substr($text, 0, self::MAX_CHARS);
    }

    public function askModel(string $text): array
    {
        $instructions = 'You create study material using ONLY the provided text. '
            . 'Never use outside knowledge. '
            . 'Write in the same language as the text, but keep English technical terms in English. '
            . 'Do NOT use markdown. '
            . 'Return ONLY valid JSON, with no text before or after it. '
            . 'The JSON format is: '
            . '{"summary": "short summary in plain lines", "questions": ['
            . '{"type": "mcq", "question": "...", "options": ["a", "b", "c", "d"], "answer": "one of the options exactly", "evidence": "..."}, '
            . '{"type": "true_false", "question": "...", "answer": "true or false", "evidence": "..."}, '
            . '{"type": "essay", "question": "...", "answer": "a short model answer", "evidence": "..."}'
            . ']}. '
            . 'The evidence field must be a short sentence copied EXACTLY from the text, word for word. '
            . 'Create exactly 10 questions: 4 mcq, 3 true_false, 3 essay.';

        $prompt = "النص:\n" . $text;

        $raw = $this->ai->ask(instructions: $instructions, prompt: $prompt);

        return $this->parseJson($raw);
    }

    public function parseJson(string $raw): array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?/i', '', $clean);
        $clean = preg_replace('/```$/', '', $clean);
        $clean = trim($clean);

        $data = json_decode($clean, true);

        if (! is_array($data)) {
            throw new RuntimeException('Model did not return valid JSON.');
        }

        return $data;
    }

    public function cleanQuestions(array $questions, string $text): array
    {
        $valid = [];

        foreach ($questions as $question) {
            if (! is_array($question)) {
                continue;
            }

            if (! $this->isQuestionValid($question)) {
                continue;
            }

            // الدليل لازم يكون موجود فعلًا في النص، غير كده السؤال ممكن يكون متألف
            if (! $this->textContains($text, (string) $question['evidence'])) {
                continue;
            }

            $valid[] = $question;
        }

        return $valid;
    }

    public function isQuestionValid(array $question): bool
    {
        $type = $question['type'] ?? '';
        $title = $question['question'] ?? '';
        $answer = $question['answer'] ?? '';
        $evidence = $question['evidence'] ?? '';

        if ($title === '' || $answer === '' || $evidence === '') {
            return false;
        }

        if ($type === 'mcq') {
            $options = $question['options'] ?? [];

            // لازم 4 اختيارات والإجابة تكون واحدة منهم
            if (! is_array($options) || count($options) !== 4) {
                return false;
            }

            return in_array($answer, $options, true);
        }

        if ($type === 'true_false') {
            return $answer === 'true' || $answer === 'false';
        }

        if ($type === 'essay') {
            return true;
        }

        return false;
    }

    public function textContains(string $text, string $sentence): bool
    {
        $cleanText = mb_strtolower(preg_replace('/\s+/u', ' ', $text));
        $cleanSentence = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $sentence)));

        if ($cleanSentence === '') {
            return false;
        }

        return str_contains($cleanText, $cleanSentence);
    }
}
