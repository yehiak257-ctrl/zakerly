<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequestRequest;
use App\Http\Resources\PaymentRequestResource;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function plans(Request $request)
    {
        $plans = [];
        foreach (config('plans') as $key => $plan) {
            $plans[] = [
                'key' => $key,
                'name' => $plan['name'],
                'price' => $plan['price'],
                'days' => $plan['days'],
            ];
        }

        $subscription = $request->user()->activeSubscription();
        $endsAt = null;
        if ($subscription) {
            $endsAt = $subscription->ends_at;
        }

        return response()->json([
            'data' => [
                'plans' => $plans,
                'vodafone_cash' => config('payment.vodafone_cash'),
                'instapay' => config('payment.instapay'),
                'subscribed' => $subscription !== null,
                'is_admin' => (bool) $request->user()->is_admin,
                'ends_at' => $endsAt,
            ],
        ]);
    }

    public function index(Request $request)
    {
        return PaymentRequestResource::collection(
            $request->user()->paymentRequests()->latest()->get()
        );
    }

    public function store(StorePaymentRequestRequest $request)
    {
        $paymentRequest = $this->payments->submit(
            $request->user(),
            $request->validated(),
            $request->file('screenshot')
        );

        return response()->json([
            'data' => PaymentRequestResource::make($paymentRequest),
        ], 201);
    }
}
