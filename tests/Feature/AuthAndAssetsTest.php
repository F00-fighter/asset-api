<?php

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('logs in with valid credentials and rejects bad ones', function () {
    User::factory()->create([
        'email' => 'emp@example.com',
        'password' => 'secret123',
        'role' => 'employee',
    ]);

    $this->postJson('/api/login', [
        'email' => 'emp@example.com',
        'password' => 'wrong',
    ])->assertUnauthorized();

    $response = $this->postJson('/api/login', [
        'email' => 'emp@example.com',
        'password' => 'secret123',
    ])->assertOk();

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
    expect($response->json('user.role'))->toBe('employee');
    expect($response->json('user.password'))->toBeNull();
});

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertNoContent();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('requires authentication for assets', function () {
    $this->getJson('/api/assets')->assertUnauthorized();
});

it('lets employees read assets but blocks creating or updating them', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $asset = Asset::factory()->create(['asset_tag' => 'LPT-100']);

    Sanctum::actingAs($employee);

    $this->getJson('/api/assets')
        ->assertOk()
        ->assertJsonStructure(['data', 'current_page', 'total']);

    $this->postJson('/api/assets', [
        'asset_tag' => 'LPT-101',
        'name' => 'Test Laptop',
        'category' => 'laptop',
    ])->assertForbidden();

    $this->patchJson("/api/assets/{$asset->id}", [
        'status' => 'maintenance',
    ])->assertForbidden();
});

it('lets admins create and partially update assets and rejects invalid status', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    $created = $this->postJson('/api/assets', [
        'asset_tag' => 'LPT-200',
        'name' => 'ThinkPad E14',
        'category' => 'laptop',
    ])->assertCreated();

    $assetId = $created->json('id');

    $this->patchJson("/api/assets/{$assetId}", [
        'asset_tag' => 'LPT-200',
        'status' => 'maintenance',
    ])->assertOk()->assertJsonPath('status', 'maintenance');

    $this->patchJson("/api/assets/{$assetId}", [
        'status' => 'broken',
    ])->assertUnprocessable();
});