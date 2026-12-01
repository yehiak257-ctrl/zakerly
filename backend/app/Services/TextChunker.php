<?php

namespace App\Services;

class TextChunker
{
    public function chunk(string $text, int $size = 300, int $overlap = 50): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        $chunks = [];
        $step = $size - $overlap;

        for ($i = 0; $i < count($words); $i += $step) {
            $chunks[] = implode(' ', array_slice($words, $i, $size));

            if ($i + $size >= count($words)) {
                break;
            }
        }

        return $chunks;
    }
}