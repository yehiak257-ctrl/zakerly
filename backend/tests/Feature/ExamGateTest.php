<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Subject;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamGateTest extends TestCase
{
    use RefreshDatabase;

    private function makeDocument(User $user)
    {
        $subject = Subject::forceCreate([
            'user_id' => $user->id,
            'name' => 'Test subject',
        ]);

        return Document::forceCreate([
            'subject_id' => $subject->id,
            'original_name' => 'test.pdf',
            'path' => 'documents/test.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1000,
            'status' => 'ready',
        ]);
    }

    private function addQuestions(Document $document)
    {
        $types = ['mcq' => 4, 'true_false' => 3, 'essay' => 3];

        foreach ($types as $type => $count) {
            for ($i = 1; $i <= $count; $i++) {
                ExamQuestion::forceCreate([
                    'document_id' => $document->id,
                    'type' => $type,
                    'question' => 'Question ' . $type . ' ' . $i,
                    'options' => json_encode(['A', 'B', 'C', 'D']),
                    'answer' => 'A',
                    'evidence' => 'Some evidence',
                ]);
            }
        }
    }

    private function addAttempts(User $user, Document $document, int $count)
    {
        for ($i = 0; $i < $count; $i++) {
            ExamAttempt::forceCreate([
                'user_id' => $user->id,
                'document_id' => $document->id,
                'status' => 'submitted',
                'score' => 50,
                'expires_at' => now()->subDay(),
                'submitted_at' => now()->subDay(),
            ]);
        }
    }

    public function test_exam_bank_needs_subscription()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exam-bank');

        $response->assertStatus(402);
    }

    public function test_exam_bank_is_blocked_for_other_users_document()
    {
        $owner = User::factory()->create();
        $document = $this->makeDocument($owner);
        $stranger = User::factory()->create();
        app(PaymentService::class)->grant($stranger, 'monthly');
        Sanctum::actingAs($stranger);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exam-bank');

        $response->assertStatus(403);
    }

    public function test_free_user_can_start_first_exam()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        $this->addQuestions($document);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exams');

        $response->assertSuccessful();
        $this->assertEquals(1, ExamAttempt::where('user_id', $user->id)->count());
    }

    public function test_free_user_can_start_second_exam()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        $this->addQuestions($document);
        $this->addAttempts($user, $document, 1);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exams');

        $response->assertSuccessful();
        $this->assertEquals(2, ExamAttempt::where('user_id', $user->id)->count());
    }

    public function test_free_user_is_blocked_after_two_attempts()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        $this->addQuestions($document);
        $this->addAttempts($user, $document, 2);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exams');

        $response->assertStatus(402);
        $this->assertEquals(2, ExamAttempt::where('user_id', $user->id)->count());
    }

    public function test_subscriber_has_unlimited_attempts()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        $this->addQuestions($document);
        $this->addAttempts($user, $document, 5);
        app(PaymentService::class)->grant($user, 'monthly');
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exams');

        $response->assertSuccessful();
        $this->assertEquals(6, ExamAttempt::where('user_id', $user->id)->count());
    }

    public function test_running_exam_is_returned_even_when_free_attempts_are_used()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);
        $this->addQuestions($document);
        $this->addAttempts($user, $document, 1);
        ExamAttempt::forceCreate([
            'user_id' => $user->id,
            'document_id' => $document->id,
            'status' => 'in_progress',
            'expires_at' => now()->addMinutes(10),
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/documents/' . $document->id . '/exams');

        $response->assertSuccessful();
        $this->assertEquals(2, ExamAttempt::where('user_id', $user->id)->count());
    }

    public function test_guest_cannot_start_exam()
    {
        $user = User::factory()->create();
        $document = $this->makeDocument($user);

        $this->postJson('/api/v1/documents/' . $document->id . '/exams')->assertStatus(401);
    }
}
