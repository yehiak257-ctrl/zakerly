<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use App\Models\Subscription;
use App\Models\User;

class ReportController extends Controller
{
    public function index()
    {
        $approved = PaymentRequest::where('status', 'approved')->get();
        $activeSubscriptions = Subscription::where('ends_at', '>', now())->get();

        $plans = [];
        foreach ($approved as $payment) {
            if (! isset($plans[$payment->plan])) {
                $plans[$payment->plan] = ['plan' => $payment->plan, 'sales' => 0, 'revenue' => 0, 'active' => 0];
            }
            $plans[$payment->plan]['sales'] = $plans[$payment->plan]['sales'] + 1;
            $plans[$payment->plan]['revenue'] = $plans[$payment->plan]['revenue'] + $payment->amount;
        }
        foreach ($activeSubscriptions as $subscription) {
            if (! isset($plans[$subscription->plan])) {
                $plans[$subscription->plan] = ['plan' => $subscription->plan, 'sales' => 0, 'revenue' => 0, 'active' => 0];
            }
            $plans[$subscription->plan]['active'] = $plans[$subscription->plan]['active'] + 1;
        }

        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $daily[$day] = ['date' => $day, 'revenue' => 0, 'signups' => 0];
        }
        foreach ($approved as $payment) {
            if ($payment->reviewed_at) {
                $day = $payment->reviewed_at->toDateString();
                if (isset($daily[$day])) {
                    $daily[$day]['revenue'] = $daily[$day]['revenue'] + $payment->amount;
                }
            }
        }
        $newUsers = User::where('created_at', '>=', now()->subDays(29)->startOfDay())->get();
        foreach ($newUsers as $user) {
            $day = $user->created_at->toDateString();
            if (isset($daily[$day])) {
                $daily[$day]['signups'] = $daily[$day]['signups'] + 1;
            }
        }

        $totalUsers = User::count();
        $everSubscribed = Subscription::distinct('user_id')->count('user_id');
        $conversion = 0;
        if ($totalUsers > 0) {
            $conversion = round($everSubscribed * 100 / $totalUsers);
        }

        return response()->json([
            'data' => [
                'plans' => array_values($plans),
                'daily' => array_values($daily),
                'total_users' => $totalUsers,
                'ever_subscribed' => $everSubscribed,
                'conversion_percent' => $conversion,
                'rejected' => PaymentRequest::where('status', 'rejected')->count(),
            ],
        ]);
    }
}
