<?php

use App\Models\Dataset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

// ── Auth guard ────────────────────────────────────────────────────────────────

test('datasets index requires authentication', function () {
    $this->getJson('/api/datasets')->assertUnauthorized();
});

test('dataset upload requires authentication', function () {
    $this->postJson('/api/datasets/import-excel')->assertUnauthorized();
});

// ── Listing ───────────────────────────────────────────────────────────────────

test('index returns only the authenticated user datasets', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    Dataset::create(['user_id' => $owner->id, 'name' => 'Mine', 'type' => 'csv', 'records' => 5, 'status' => 'active', 'access' => 'full']);
    Dataset::create(['user_id' => $other->id, 'name' => 'Theirs', 'type' => 'csv', 'records' => 9, 'status' => 'active', 'access' => 'full']);

    Sanctum::actingAs($owner);

    $this->getJson('/api/datasets')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Mine');
});

// ── Upload (CSV) ─────────────────────────────────────────────────────────────

test('admin user can import a csv dataset', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['signup_method' => 'admin']);
    Sanctum::actingAs($admin);

    $file = UploadedFile::fake()->createWithContent('sales.csv', "name,amount\nAlpha,100\nBeta,200\n");

    $this->postJson('/api/datasets/import-excel', [
        'file' => $file,
        'name' => 'Sales Q1',
    ])
        ->assertCreated()
        ->assertJsonPath('name', 'Sales Q1')
        ->assertJsonPath('type', 'csv');

    $this->assertDatabaseHas('datasets', [
        'user_id' => $admin->id,
        'name' => 'Sales Q1',
        'type' => 'csv',
    ]);
});

test('upload rejects disallowed file types with 422', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['signup_method' => 'admin']);
    Sanctum::actingAs($admin);

    $file = UploadedFile::fake()->create('malware.exe', 10);

    $this->postJson('/api/datasets/import-excel', ['file' => $file])
        ->assertStatus(422);
});

// ── Free-tier plan gate (mobile users) ───────────────────────────────────────

test('mobile user without a subscription can upload within the free tier', function () {
    Storage::fake('local');
    $mobile = User::factory()->create(['signup_method' => 'email']);
    Sanctum::actingAs($mobile);

    $file = UploadedFile::fake()->createWithContent('data.csv', "a,b\n1,2\n");

    $this->postJson('/api/datasets/import-excel', ['file' => $file])
        ->assertCreated();
});

test('mobile user is blocked once the free dataset cap is reached', function () {
    Storage::fake('local');
    $mobile = User::factory()->create(['signup_method' => 'email']);

    // Free "simple" tier allows 3 datasets — fill the quota first.
    foreach (range(1, 3) as $i) {
        Dataset::create([
            'user_id' => $mobile->id, 'name' => "DS {$i}", 'type' => 'csv',
            'records' => 1, 'status' => 'active', 'access' => 'full',
        ]);
    }

    Sanctum::actingAs($mobile);

    $file = UploadedFile::fake()->createWithContent('data.csv', "a,b\n1,2\n");

    $this->postJson('/api/datasets/import-excel', ['file' => $file])
        ->assertStatus(403)
        ->assertJsonPath('error', 'plan_limit');
});

// ── Ownership isolation ──────────────────────────────────────────────────────

test('user cannot preview another users dataset', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $dataset = Dataset::create(['user_id' => $owner->id, 'name' => 'Private', 'type' => 'csv', 'records' => 3, 'status' => 'active', 'access' => 'full']);

    Sanctum::actingAs($intruder);

    $this->getJson("/api/datasets/{$dataset->id}/preview")->assertNotFound();
});

test('user can delete their own dataset', function () {
    $owner = User::factory()->create();
    $dataset = Dataset::create(['user_id' => $owner->id, 'name' => 'Temp', 'type' => 'csv', 'records' => 1, 'status' => 'active', 'access' => 'full']);

    Sanctum::actingAs($owner);

    $this->deleteJson("/api/datasets/{$dataset->id}")
        ->assertOk()
        ->assertJsonFragment(['message' => 'Dataset deleted.']);

    $this->assertDatabaseMissing('datasets', ['id' => $dataset->id]);
});

test('user cannot delete another users dataset', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $dataset = Dataset::create(['user_id' => $owner->id, 'name' => 'Safe', 'type' => 'csv', 'records' => 1, 'status' => 'active', 'access' => 'full']);

    Sanctum::actingAs($intruder);

    $this->deleteJson("/api/datasets/{$dataset->id}")->assertNotFound();
    $this->assertDatabaseHas('datasets', ['id' => $dataset->id]);
});
