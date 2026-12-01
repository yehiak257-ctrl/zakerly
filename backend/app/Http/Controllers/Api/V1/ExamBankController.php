<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Exceptions\ApiException;
use App\Models\Document;
use App\Services\ExamBankService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamBankController extends Controller
{
    public function store(Request $request, Document $document, ExamBankService $service)
    {
        Gate::authorize('view', $document->subject);

        if (! $request->user()->isSubscribed()) {
            throw new ApiException('Subscription required.', 402);
        }

        $added = $service->generate($document);

        return response()->json([
            'data' => [
                'added' => $added,
                'total' => $document->examQuestions()->count(),
            ],
        ]);
    }
}
