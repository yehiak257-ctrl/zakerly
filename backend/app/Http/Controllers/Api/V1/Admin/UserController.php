<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        $query = User::withCount('subjects')->latest();

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $users = $query->limit(100)->get();

        $list = [];
        foreach ($users as $user) {
            $subscription = $user->activeSubscription();
            $endsAt = null;
            if ($subscription) {
                $endsAt = $subscription->ends_at;
            }

            $list[] = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'subjects_count' => $user->subjects_count,
                'created_at' => $user->created_at,
                'subscribed' => $subscription !== null,
                'ends_at' => $endsAt,
            ];
        }

        return response()->json(['data' => $list]);
    }

    public function grant(Request $request, User $user)
    {
        $request->validate([
            'plan' => ['required', Rule::in(array_keys(config('plans')))],
        ]);

        $subscription = $this->payments->grant($user, $request->input('plan'));

        return response()->json(['data' => ['ends_at' => $subscription->ends_at]]);
    }

    public function revoke(User $user)
    {
        $this->payments->revoke($user);

        return response()->json(['data' => ['revoked' => true]]);
    }
}
