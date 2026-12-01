<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\StudyPackService;
use Illuminate\Support\Facades\Gate;

class StudyPackController extends Controller
{
    public function store(Document $document, StudyPackService $service)
    {
        Gate::authorize('view', $document->subject);

        $pack = $service->getOrCreate($document);

        return response()->json([
            'data' => [
                'summary' => $pack->summary,
                'questions' => $pack->questions,
            ],
        ]);
    }
}
