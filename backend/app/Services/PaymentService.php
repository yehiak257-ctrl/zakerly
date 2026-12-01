<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\PaymentRequest;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class PaymentService
{
    public function submit(User $user, array $data, UploadedFile $screenshot): PaymentRequest
    {
        $pending = PaymentRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($pending) {
            throw new ApiException('You already have a request under review.');
        }

        $path = $screenshot->store('payments', 'local');

        return PaymentRequest::create([
            'user_id' => $user->id,
            'plan' => $data['plan'],
            'amount' => config('plans.' . $data['plan'] . '.price'),
            'method' => $data['method'],
            'reference' => $data['reference'],
            'screenshot_path' => $path,
            'status' => 'pending',
        ]);
    }

    public function approve(PaymentRequest $paymentRequest, User $admin): PaymentRequest
    {
        if ($paymentRequest->status !== 'pending') {
            throw new ApiException('This request was already reviewed.');
        }

        $this->grant($paymentRequest->user, $paymentRequest->plan);

        $paymentRequest->status = 'approved';
        $paymentRequest->reviewed_by = $admin->id;
        $paymentRequest->reviewed_at = now();
        $paymentRequest->save();

        return $paymentRequest;
    }

    public function reject(PaymentRequest $paymentRequest, User $admin, string $reason): PaymentRequest
    {
        if ($paymentRequest->status !== 'pending') {
            throw new ApiException('This request was already reviewed.');
        }

        $paymentRequest->status = 'rejected';
        $paymentRequest->reject_reason = $reason;
        $paymentRequest->reviewed_by = $admin->id;
        $paymentRequest->reviewed_at = now();
        $paymentRequest->save();

        return $paymentRequest;
    }

    public function grant(User $user, string $plan): Subscription
    {
        $start = now();

        $current = $user->activeSubscription();
        if ($current) {
            $start = $current->ends_at;
        }

        return Subscription::create([
            'user_id' => $user->id,
            'plan' => $plan,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays(config('plans.' . $plan . '.days')),
        ]);
    }

    public function revoke(User $user): void
    {
        Subscription::where('user_id', $user->id)
            ->where('ends_at', '>', now())
            ->update(['ends_at' => now()]);
    }
}
