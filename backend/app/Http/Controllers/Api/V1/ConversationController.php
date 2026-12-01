<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function index(Request $request, Subject $subject)
    {
        Gate::authorize('view', $subject);

        $conversations = Conversation::where('user_id', $request->user()->id)
            ->where('subject_id', $subject->id)
            ->latest('updated_at')
            ->get();

        return ConversationResource::collection($conversations);
    }

    public function messages(Conversation $conversation)
    {
        Gate::authorize('view', $conversation);

        $messages = $conversation->messages()->oldest('id')->get();

        return MessageResource::collection($messages);
    }

    public function destroy(Conversation $conversation)
    {
        Gate::authorize('delete', $conversation);

        $conversation->delete();

        return response()->noContent();
    }
}