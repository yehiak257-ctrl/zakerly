<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Models\Subject;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Gate;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    public function index(Subject $subject)
    {
        Gate::authorize('view', $subject);

        return DocumentResource::collection(
            $subject->documents()->latest()->get()
        );
    }

    public function store(StoreDocumentRequest $request, Subject $subject)
    {
        Gate::authorize('update', $subject);

        $document = $this->documents->store($subject, $request->file('file'));

        return response()->json([
            'data' => DocumentResource::make($document),
        ], 201);
    }

    public function show(Document $document)
    {
        Gate::authorize('view', $document->subject);

        return new DocumentResource($document);
    }

    public function retry(Document $document)
    {
        Gate::authorize('update', $document->subject);

        $document = $this->documents->retry($document);

        return new DocumentResource($document);
    }
}
