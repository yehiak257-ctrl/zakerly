<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_is_not_subscribed()
    {
        $user = User::factory()->create();

        $this->assertFalse($user->isSubscribed());
    }

    public function test_grant_makes_user_subscribed()
    {
        $user = User::factory()->create();

        app(PaymentService::class)->grant($user, 'monthly');

        $this->assertTrue($user->isSubscribed());
    }

    public function test_monthly_plan_lasts_thirty_days()
    {
        $user = User::factory()->create();

        $subscription = app(PaymentService::class)->grant($user, 'monthly');

        $this->assertEquals(30, (int) round($subscription->starts_at->diffInDays($subscription->ends_at, true)));
    }

    public function test_second_grant_starts_when_first_ends()
    {
        $user = User::factory()->create();
        $service = app(PaymentService::class);

        $first = $service->grant($user, 'monthly');
        $second = $service->grant($user, 'monthly');

        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
    }

    public function test_expired_subscription_does_not_count()
    {
        $user = User::factory()->create();

        Subscription::create([
            'user_id' => $user->id,
            'plan' => 'monthly',
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDays(10),
        ]);

        $this->assertFalse($user->isSubscribed());
    }

    public function test_revoke_ends_subscription()
    {
        $user = User::factory()->create();
        $service = app(PaymentService::class);

        $service->grant($user, 'monthly');
        $service->revoke($user);

        $this->assertFalse($user->fresh()->isSubscribed());
    }

    public function test_plans_endpoint_shows_subscription_status()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $before = $this->getJson('/api/v1/plans');
        $before->assertStatus(200);
        $before->assertJsonPath('data.subscribed', false);

        app(PaymentService::class)->grant($user, 'monthly');

        $after = $this->getJson('/api/v1/plans');
        $after->assertJsonPath('data.subscribed', true);
    }
}
