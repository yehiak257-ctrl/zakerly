<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subject\StoreSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $subjects = Subject::where('user_id', $request->user()->id)
            ->withCount('documents')
            ->latest()
            ->get();

        return SubjectResource::collection($subjects);
    }

    public function store(StoreSubjectRequest $request)
    {
        $subject = $request->user()->subjects()->create($request->validated());

        return (new SubjectResource($subject))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Subject $subject)
    {
        Gate::authorize('view', $subject);

        return new SubjectResource($subject->loadCount('documents'));
    }

    public function destroy(Subject $subject)
    {
        Gate::authorize('delete', $subject);

        $subject->delete();

        return response()->noContent();
    }
}