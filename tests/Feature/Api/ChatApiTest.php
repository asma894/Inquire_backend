<?php

use App\Models\Conversation;
use App\Models\Dataset;
use App\Models\Message;
use App\Models\User;
use App\Services\AiProviderService;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

// ── Helpers ───────────────────────────────────────────────────────────────────

function datasetWithPreview(User $user): Dataset
{
    return Dataset::create([
        'user_id' => $user->id,
        'name' => 'Sales',
        'type' => 'csv',
        'records' => 2,
        'status' => 'active',
        'access' => 'full',
        'preview_columns' => ['name', 'amount'],
        'preview_rows' => [['Alpha', '100'], ['Beta', '200']],
    ]);
}

/**
 * Bind a fake AiProviderService so no real LLM call is made (deterministic, free, fast).
 */
function mockAi(string $content = 'Revenue grew 100%. [EXPLAIN: confidence=high, type=trend]'): void
{
    test()->mock(AiProviderService::class, function ($mock) use ($content) {
        $mock->shouldReceive('buildDataAnalystSystemPrompt')->andReturn('SYSTEM PROMPT');
        $mock->shouldReceive('chatWithPrompt')->andReturn([
            'content' => $content,
            'tokens' => 42,
            'model' => 'mock-model-v1',
            'provider' => 'openai',
            'fallback' => false,
        ]);
    });
}

// ── Auth guard (C4/C5) ────────────────────────────────────────────────────────

test('chat message requires authentication', function () {
    $this->postJson('/api/chat/message')->assertUnauthorized();
});

test('conversations list requires authentication', function () {
    $this->getJson('/api/chat/conversations')->assertUnauthorized();
});

// ── Validation ────────────────────────────────────────────────────────────────

test('chat message requires a dataset_id', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/chat/message', ['message' => 'Hello'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('dataset_id');
});

test('chat message requires a message body', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    Sanctum::actingAs($user);

    $this->postJson('/api/chat/message', ['dataset_id' => $dataset->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('message');
});

// ── Send message with mocked AI (C5/C7) ──────────────────────────────────────

test('chat message returns an assistant reply (mocked AI)', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    Sanctum::actingAs($user);
    mockAi();

    $this->postJson('/api/chat/message', [
        'dataset_id' => $dataset->id,
        'message' => 'What is the revenue trend?',
    ])
        ->assertOk()
        ->assertJsonStructure([
            'conversation_id',
            'message' => ['id', 'role', 'content', 'provider', 'model', 'tokens', 'explainability'],
        ])
        ->assertJsonPath('message.role', 'assistant')
        ->assertJsonPath('message.tokens', 42);
});

test('chat message creates a conversation and persists both messages', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    Sanctum::actingAs($user);
    mockAi();

    $this->postJson('/api/chat/message', [
        'dataset_id' => $dataset->id,
        'message' => 'Hello',
    ])->assertOk();

    $this->assertDatabaseCount('conversations', 1);
    expect(Message::where('role', 'user')->count())->toBe(1)
        ->and(Message::where('role', 'assistant')->count())->toBe(1);
});

// ── Explainability metadata (C9) ─────────────────────────────────────────────

test('assistant message includes explainability metadata from EXPLAIN tag', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    Sanctum::actingAs($user);
    mockAi('Sales rose. [EXPLAIN: confidence=high, type=trend]');

    $response = $this->postJson('/api/chat/message', [
        'dataset_id' => $dataset->id,
        'message' => 'Trend?',
    ])->assertOk();

    $response->assertJsonPath('message.explainability.confidence', 'high')
        ->assertJsonPath('message.explainability.analysis_type', 'trend');
});

// ── Conversation history (C11) ───────────────────────────────────────────────

test('conversations list returns the users conversations', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    Conversation::create([
        'user_id' => $user->id, 'title' => 'Prev chat', 'provider' => 'openai',
        'dataset_name' => $dataset->name, 'dataset_id' => $dataset->id,
    ]);
    Sanctum::actingAs($user);

    $this->getJson('/api/chat/conversations')
        ->assertOk()
        ->assertJsonStructure(['data', 'total'])
        ->assertJsonPath('total', 1);
});

// ── Resume conversation (C12) ────────────────────────────────────────────────

test('get conversation returns its messages', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    $conversation = Conversation::create([
        'user_id' => $user->id, 'title' => 'Chat', 'provider' => 'openai',
        'dataset_name' => $dataset->name, 'dataset_id' => $dataset->id,
    ]);
    Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'Hi']);
    Sanctum::actingAs($user);

    $this->getJson("/api/chat/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('conversation.id', $conversation->id)
        ->assertJsonPath('conversation.messages.0.content', 'Hi');
});

test('user cannot read another users conversation', function () {
    $owner = User::factory()->create();
    $dataset = datasetWithPreview($owner);
    $conversation = Conversation::create([
        'user_id' => $owner->id, 'title' => 'Private', 'provider' => 'openai',
        'dataset_name' => $dataset->name, 'dataset_id' => $dataset->id,
    ]);
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/chat/conversations/{$conversation->id}")->assertNotFound();
});

test('user can delete their own conversation', function () {
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    $conversation = Conversation::create([
        'user_id' => $user->id, 'title' => 'Temp', 'provider' => 'openai',
        'dataset_name' => $dataset->name, 'dataset_id' => $dataset->id,
    ]);
    Sanctum::actingAs($user);

    $this->deleteJson("/api/chat/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonFragment(['message' => 'Conversation deleted.']);

    $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
});

// ── Export PDF (C13) ──────────────────────────────────────────────────────────

test('export-pdf requires authentication', function () {
    $this->postJson('/api/chat/conversations/1/export-pdf')->assertUnauthorized();
});

test('export-pdf returns a downloadable url for the owner', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $dataset = datasetWithPreview($user);
    $conversation = Conversation::create([
        'user_id' => $user->id, 'title' => 'Report', 'provider' => 'openai',
        'dataset_name' => $dataset->name, 'dataset_id' => $dataset->id,
    ]);
    Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => 'Conclusion: sales up.']);
    Sanctum::actingAs($user);

    $this->postJson("/api/chat/conversations/{$conversation->id}/export-pdf", ['conclusions_only' => true])
        ->assertOk()
        ->assertJsonStructure(['url']);
});
