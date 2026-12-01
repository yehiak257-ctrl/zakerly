<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ExamAttemptPolicy
{
    public function submit(User $user, ExamAttempt $attempt): Response
    {
        if ($attempt->user_id === $user->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
