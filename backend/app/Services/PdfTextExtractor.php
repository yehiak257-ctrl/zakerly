<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Storage;

class PdfTextExtractor
{
    public function __construct(private AiService $ai) {}

    public function extract(string $path): string
    {
        $fullPath = Storage::disk('local')->path($path);

        $pdf = (new Parser())->parseFile($fullPath);
        $pageCount = count($pdf->getPages());
        $text = $this->cleanSpaces($pdf->getText());

        if ($text === '') {
            return $this->extractWithAi($fullPath, $pageCount);
        }

        if (preg_match('/\p{Arabic}/u', $text)) {
            return $this->extractWithAi($fullPath, $pageCount);
        }

        return $text;
    }

    private function extractWithAi(string $fullPath, int $pageCount): string
    {
        $parts = [];

        for ($from = 1; $from <= $pageCount; $from += 10) {
            $to = min($from + 9, $pageCount);
            $parts[] = $this->ai->extractPdfPages($fullPath, $from, $to);

            if ($to < $pageCount) {
                sleep(6);
            }
        }

        return $this->cleanSpaces(implode(' ', $parts));
    }

    private function cleanSpaces(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
