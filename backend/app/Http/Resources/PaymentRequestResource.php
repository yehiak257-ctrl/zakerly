<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userName = null;
        $userEmail = null;
        if ($this->relationLoaded('user')) {
            $userName = $this->user->name;
            $userEmail = $this->user->email;
        }

        return [
            'id' => $this->id,
            'plan' => $this->plan,
            'amount' => $this->amount,
            'method' => $this->method,
            'reference' => $this->reference,
            'status' => $this->status,
            'reject_reason' => $this->reject_reason,
            'created_at' => $this->created_at,
            'user_name' => $userName,
            'user_email' => $userEmail,
        ];
    }
}
