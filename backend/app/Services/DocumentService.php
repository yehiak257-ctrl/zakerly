<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\Subject;
use Illuminate\Http\UploadedFile;

class DocumentService
{
    public function store(Subject $subject, UploadedFile $file): Document
    {
        $path = $file->store("documents/{$subject->id}", 'local');

        $document = $subject->documents()->create([
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'status' => 'pending',
        ]);

        ProcessDocument::dispatch($document);

        return $document;
    }

    public function retry(Document $document): Document
    {
        if ($document->status !== 'failed') {
            throw new ApiException('Only failed files can be retried.');
        }

        $document->update(['status' => 'pending']);

        ProcessDocument::dispatch($document);

        return $document;
    }
}
