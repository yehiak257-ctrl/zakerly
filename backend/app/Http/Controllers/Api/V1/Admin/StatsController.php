<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\PaymentRequest;
use App\Models\Subscription;
use App\Models\User;

class StatsController extends Controller
{
    public function index()
    {
        $activeSubscribers = Subscription::where('ends_at', '>', now())
            ->distinct('user_id')
            ->count('user_id');

        $revenueTotal = PaymentRequest::where('status', 'approved')->sum('amount');

        $revenueMonth = PaymentRequest::where('status', 'approved')
            ->where('reviewed_at', '>=', now()->startOfMonth())
            ->sum('amount');

        return response()->json([
            'data' => [
                'users' => User::count(),
                'new_users_week' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'documents' => Document::count(),
                'active_subscribers' => $activeSubscribers,
                'pending_payments' => PaymentRequest::where('status', 'pending')->count(),
                'revenue_total' => (int) $revenueTotal,
                'revenue_month' => (int) $revenueMonth,
            ],
        ]);
    }
}
