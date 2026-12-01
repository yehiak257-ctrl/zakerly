<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentRequestResource;
use App\Models\PaymentRequest;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentRequestController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        $query = PaymentRequest::with('user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return PaymentRequestResource::collection($query->get());
    }

    public function screenshot(PaymentRequest $paymentRequest)
    {
        return Storage::disk('local')->response($paymentRequest->screenshot_path);
    }

    public function approve(Request $request, PaymentRequest $paymentRequest)
    {
        $result = $this->payments->approve($paymentRequest, $request->user());

        return new PaymentRequestResource($result);
    }

    public function reject(Request $request, PaymentRequest $paymentRequest)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->payments->reject($paymentRequest, $request->user(), $request->input('reason'));

        return new PaymentRequestResource($result);
    }
}
