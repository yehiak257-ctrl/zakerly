<?php

namespace App\Jobs;

use App\Models\Chunk;
use App\Models\Document;
use App\Services\AiService;
use App\Services\PdfTextExtractor;
use App\Services\TextChunker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 1800;

    public function __construct(public Document $document) {}

    public function handle(PdfTextExtractor $extractor, TextChunker $chunker, AiService $ai): void
    {
        $this->document->update(['status' => 'processing']);

        $this->document->chunks()->delete();

        $text = $extractor->extract($this->document->path);
        $pieces = $chunker->chunk($text);

        $position = 0;
        foreach (array_chunk($pieces, 50) as $batch) {
            $vectors = $ai->embedMany($batch);

            foreach ($batch as $i => $content) {
                Chunk::create([
                    'document_id' => $this->document->id,
                    'position'    => $position++,
                    'content'     => $content,
                    'embedding'   => $vectors[$i],
                ]);
            }
        }

        $this->document->update(['status' => 'ready']);
    }

    public function failed(Throwable $e): void
    {
        $this->document->update(['status' => 'failed']);
    }
}
