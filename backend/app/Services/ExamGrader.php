<?php

namespace App\Services;

use App\Exceptions\ApiException;

class ExamGrader
{
    private AiService $ai;
    private StudyPackService $studyPack;

    public function __construct(AiService $ai, StudyPackService $studyPack)
    {
        $this->ai = $ai;
        $this->studyPack = $studyPack;
    }

    public function gradeEssays(array $items): array
    {
        $instructions = 'You grade student answers for an exam. '
            .'For each item compare the student answer with the model answer, judging the meaning, not the exact words. '
            .'The model answer is the only source of truth. '
            .'Give one verdict per item: "correct", "partial" or "wrong". '
            .'Write a short feedback (one or two sentences) in the same language as the question, saying what is missing or wrong. '
            .'Return ONLY valid JSON, with no text before or after it, in this format: '
            .'{"results": [{"id": 1, "verdict": "correct", "feedback": "..."}]}';

        $prompt = json_encode($items, JSON_UNESCAPED_UNICODE);

        $raw = $this->ai->ask(instructions: $instructions, prompt: $prompt);

        $data = $this->studyPack->parseJson($raw);

        $results = [];

        if (isset($data['results']) && is_array($data['results'])) {
            foreach ($data['results'] as $result) {
                if (! isset($result['id']) || ! isset($result['verdict'])) {
                    continue;
                }

                $feedback = '';
                if (isset($result['feedback'])) {
                    $feedback = (string) $result['feedback'];
                }

                $results[$result['id']] = [
                    'points' => $this->verdictToPoints($result['verdict']),
                    'feedback' => $feedback,
                ];
            }
        }

        if (count($results) === 0) {
            throw new ApiException('Grading failed, please try again.', 502);
        }

        return $results;
    }

    private function verdictToPoints(string $verdict)
    {
        if ($verdict === 'correct') {
            return 1;
        }

        if ($verdict === 'partial') {
            return 0.5;
        }

        return 0;
    }
}
