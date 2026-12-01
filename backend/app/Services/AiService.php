<?php

namespace App\Services;

use Laravel\Ai\Embeddings;
use Laravel\Ai\Files\Document as AiDocument;

use function Laravel\Ai\agent;

class AiService
{
    private int $dimensions = 768;

    public function embedOne(string $text): array
    {
        return $this->embedMany([$text])[0];
    }

    public function embedMany(array $texts): array
    {
        $response = Embeddings::for($texts)
            ->dimensions($this->dimensions)
            ->generate();

        return $response->embeddings;
    }

    public function ask(string $instructions, string $prompt): string
    {
        return retry(2, function () use ($instructions, $prompt) {
            $response = agent(instructions: $instructions)->prompt(
                $prompt,
                model: config('ai.text_model'),
                timeout: 90,
            );

            return (string) $response;
        }, 2000);
    }

    public function extractPdfPages(string $fullPath, int $from, int $to): string
    {
        $instructions = 'You extract text from PDF files. Output only the text, no comments, no translation. '
            .'Keep Arabic in correct reading order (right to left) and keep English as written.';

        $prompt = "Extract all the text from pages {$from} to {$to} of the attached PDF.";

        return retry(2, function () use ($instructions, $prompt, $fullPath) {
            $response = agent(instructions: $instructions)->prompt(
                $prompt,
                attachments: [AiDocument::fromPath($fullPath)],
                model: config('ai.text_model'),
                timeout: 180,
            );

            return (string) $response;
        }, 2000);
    }
}