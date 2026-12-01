<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): Response
    {
        if ($user->id === $conversation->user_id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function delete(User $user, Conversation $conversation): Response
    {
        return $this->view($user, $conversation);
    }
}