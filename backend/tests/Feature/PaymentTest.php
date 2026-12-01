<?php

namespace Tests\Feature;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin()
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    private function fakeImage()
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('proof.png', $png);
    }

    private function sendPayment()
    {
        return $this->post('/api/v1/payment-requests', [
            'plan' => 'monthly',
            'method' => 'vodafone_cash',
            'reference' => 'REF123',
            'screenshot' => $this->fakeImage(),
        ], ['Accept' => 'application/json']);
    }

    public function test_user_can_submit_payment_request()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->sendPayment();

        $response->assertStatus(201);
        $this->assertDatabaseHas('payment_requests', [
            'user_id' => $user->id,
            'plan' => 'monthly',
            'amount' => 99,
            'status' => 'pending',
        ]);
    }

    public function test_user_cannot_have_two_pending_requests()
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $this->sendPayment()->assertStatus(201);
        $second = $this->sendPayment();

        $this->assertNotEquals(201, $second->getStatusCode());
        $this->assertEquals(1, PaymentRequest::count());
    }

    public function test_payment_requires_screenshot()
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/payment-requests', [
            'plan' => 'monthly',
            'method' => 'vodafone_cash',
            'reference' => 'REF123',
        ]);

        $response->assertStatus(422);
    }

    public function test_payment_rejects_unknown_plan()
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post('/api/v1/payment-requests', [
            'plan' => 'gold',
            'method' => 'vodafone_cash',
            'reference' => 'REF123',
            'screenshot' => $this->fakeImage(),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422);
    }

    public function test_normal_user_cannot_open_admin_routes()
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/stats')->assertStatus(404);
        $this->getJson('/api/v1/admin/payment-requests')->assertStatus(404);
        $this->getJson('/api/v1/admin/users')->assertStatus(404);
    }

    public function test_guest_cannot_open_admin_routes()
    {
        $this->getJson('/api/v1/admin/stats')->assertStatus(401);
    }

    public function test_admin_can_open_stats()
    {
        Sanctum::actingAs($this->makeAdmin());

        $response = $this->getJson('/api/v1/admin/stats');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['users', 'revenue_total', 'active_subscribers']]);
    }

    public function test_admin_approve_activates_subscription()
    {
        $user = User::factory()->create();
        $paymentRequest = PaymentRequest::create([
            'user_id' => $user->id,
            'plan' => 'monthly',
            'amount' => 99,
            'method' => 'instapay',
            'reference' => 'REF1',
            'screenshot_path' => 'payments/fake.jpg',
            'status' => 'pending',
        ]);
        Sanctum::actingAs($this->makeAdmin());

        $response = $this->postJson('/api/v1/admin/payment-requests/' . $paymentRequest->id . '/approve');

        $response->assertStatus(200);
        $this->assertEquals('approved', $paymentRequest->fresh()->status);
        $this->assertTrue($user->fresh()->isSubscribed());
    }

    public function test_approve_twice_fails()
    {
        $user = User::factory()->create();
        $paymentRequest = PaymentRequest::create([
            'user_id' => $user->id,
            'plan' => 'monthly',
            'amount' => 99,
            'method' => 'instapay',
            'reference' => 'REF1',
            'screenshot_path' => 'payments/fake.jpg',
            'status' => 'pending',
        ]);
        Sanctum::actingAs($this->makeAdmin());
        $url = '/api/v1/admin/payment-requests/' . $paymentRequest->id . '/approve';

        $this->postJson($url)->assertStatus(200);
        $second = $this->postJson($url);

        $this->assertNotEquals(200, $second->getStatusCode());
        $this->assertEquals(1, $user->subscriptions()->count());
    }

    public function test_admin_reject_needs_reason_and_does_not_subscribe()
    {
        $user = User::factory()->create();
        $paymentRequest = PaymentRequest::create([
            'user_id' => $user->id,
            'plan' => 'monthly',
            'amount' => 99,
            'method' => 'instapay',
            'reference' => 'REF1',
            'screenshot_path' => 'payments/fake.jpg',
            'status' => 'pending',
        ]);
        Sanctum::actingAs($this->makeAdmin());
        $url = '/api/v1/admin/payment-requests/' . $paymentRequest->id . '/reject';

        $this->postJson($url)->assertStatus(422);

        $this->postJson($url, ['reason' => 'Wrong amount'])->assertStatus(200);

        $this->assertEquals('rejected', $paymentRequest->fresh()->status);
        $this->assertFalse($user->fresh()->isSubscribed());
    }

    public function test_admin_can_grant_and_revoke_user_subscription()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($this->makeAdmin());

        $this->postJson('/api/v1/admin/users/' . $user->id . '/subscription', ['plan' => 'monthly'])
            ->assertStatus(200);
        $this->assertTrue($user->fresh()->isSubscribed());

        $this->deleteJson('/api/v1/admin/users/' . $user->id . '/subscription')->assertStatus(200);
        $this->assertFalse($user->fresh()->isSubscribed());
    }
}
