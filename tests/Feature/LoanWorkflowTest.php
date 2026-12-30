<?php

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('lets employees request available assets and validates dates and asset status', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $admin = User::factory()->create(['role' => 'admin']);
    $available = Asset::factory()->create(['status' => 'available']);
    $maintenance = Asset::factory()->create(['status' => 'maintenance']);
    $retired = Asset::factory()->create(['status' => 'retired']);

    $start = today()->addDays(2)->toDateString();
    $end = today()->addDays(4)->toDateString();

    Sanctum::actingAs($employee);

    // Overlapping pending requests are allowed
    $this->postJson('/api/loans', [
        'asset_id' => $available->id,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Demo A',
    ])->assertCreated()->assertJsonPath('status', 'pending');

    $this->postJson('/api/loans', [
        'asset_id' => $available->id,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Demo B',
    ])->assertCreated();

    // Past start date & end < start -> 422
    $this->postJson('/api/loans', [
        'asset_id' => $available->id,
        'start_date' => today()->subDay()->toDateString(),
        'end_date' => $end,
        'purpose' => 'Past start',
    ])->assertUnprocessable();

    $this->postJson('/api/loans', [
        'asset_id' => $available->id,
        'start_date' => $end,
        'end_date' => $start,
        'purpose' => 'Inverted dates',
    ])->assertUnprocessable();

    // Maintenance and retired -> 409
    foreach ([$maintenance, $retired] as $blocked) {
        $this->postJson('/api/loans', [
            'asset_id' => $blocked->id,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Unavailable',
        ])->assertConflict();
    }

    // Admin cannot create loan requests -> 403
    Sanctum::actingAs($admin);
    $this->postJson('/api/loans', [
        'asset_id' => $available->id,
        'start_date' => $start,
        'end_date' => $end,
        'purpose' => 'Admin request',
    ])->assertForbidden();
});

it('scopes GET /api/loans to owner for employees and returns all for admins', function () {
    $emp1 = User::factory()->create(['role' => 'employee']);
    $emp2 = User::factory()->create(['role' => 'employee']);
    $admin = User::factory()->create(['role' => 'admin']);

    Loan::factory()->create(['user_id' => $emp1->id]);
    Loan::factory()->create(['user_id' => $emp2->id]);

    Sanctum::actingAs($emp1);
    $this->getJson('/api/loans')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [['id', 'asset', 'user', 'is_overdue']]]);

    Sanctum::actingAs($admin);
    $this->getJson('/api/loans')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('enforces overlap rules including same-day handover on real MySQL', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $asset = Asset::factory()->create(['status' => 'available']);

    // Existing approved loan: days 10..12
    Loan::factory()->create([
        'asset_id' => $asset->id,
        'start_date' => today()->addDays(10)->toDateString(),
        'end_date' => today()->addDays(12)->toDateString(),
        'status' => 'approved',
    ]);

    $makePending = fn (int $from, int $to) => Loan::factory()->create([
        'asset_id' => $asset->id,
        'start_date' => today()->addDays($from)->toDateString(),
        'end_date' => today()->addDays($to)->toDateString(),
        'status' => 'pending',
    ]);

    Sanctum::actingAs($admin);

    // No overlap -> 200
    $this->patchJson("/api/loans/{$makePending(13, 15)->id}", ['action' => 'approve'])
        ->assertOk()->assertJsonPath('status', 'approved');

    // Partial overlap (11..14), inside (11..11), wrapping (9..13), same-day handovers (12..14, 8..10) -> 409
    foreach ([[11, 14], [11, 11], [9, 13], [12, 14], [8, 10]] as [$from, $to]) {
        $this->patchJson("/api/loans/{$makePending($from, $to)->id}", ['action' => 'approve'])
            ->assertConflict();
    }
});

it('blocks approvals while an asset has an overdue loan until returned', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $asset = Asset::factory()->create(['status' => 'available']);

    $overdue = Loan::factory()->create([
        'asset_id' => $asset->id,
        'start_date' => today()->subDays(5)->toDateString(),
        'end_date' => today()->subDay()->toDateString(),
        'status' => 'approved',
    ]);

    $future = Loan::factory()->create([
        'asset_id' => $asset->id,
        'start_date' => today()->addDays(10)->toDateString(),
        'end_date' => today()->addDays(12)->toDateString(),
        'status' => 'pending',
    ]);

    Sanctum::actingAs($admin);

    expect($overdue->fresh()->is_overdue)->toBeTrue();

    // Non-overlapping future dates still blocked by overdue item -> 409
    $this->patchJson("/api/loans/{$future->id}", ['action' => 'approve'])
        ->assertConflict();

    // Mark overdue loan returned -> 200
    $this->patchJson("/api/loans/{$overdue->id}", ['action' => 'return'])
        ->assertOk()
        ->assertJsonPath('status', 'returned')
        ->assertJsonPath('is_overdue', false);

    // Future loan can now be approved -> 200
    $this->patchJson("/api/loans/{$future->id}", ['action' => 'approve'])
        ->assertOk()
        ->assertJsonPath('status', 'approved');
});

it('enforces role checks, rejection reason, and illegal transitions', function () {
    $owner = User::factory()->create(['role' => 'employee']);
    $other = User::factory()->create(['role' => 'employee']);
    $admin = User::factory()->create(['role' => 'admin']);
    $asset = Asset::factory()->create(['status' => 'available']);

    $loan1 = Loan::factory()->create(['user_id' => $owner->id, 'asset_id' => $asset->id, 'status' => 'pending']);
    $loan2 = Loan::factory()->create(['user_id' => $owner->id, 'asset_id' => $asset->id, 'status' => 'pending']);

    // Employee trying to approve or reject -> 403
    Sanctum::actingAs($owner);
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'approve'])->assertForbidden();
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'reject'])->assertForbidden();

    // Other employee and admin cannot cancel someone else's loan -> 403
    Sanctum::actingAs($other);
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'cancel'])->assertForbidden();

    Sanctum::actingAs($admin);
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'cancel'])->assertForbidden();

    // Reject needs a reason -> 422
    $this->patchJson("/api/loans/{$loan2->id}", ['action' => 'reject'])->assertUnprocessable();
    $this->patchJson("/api/loans/{$loan2->id}", ['action' => 'reject', 'reason' => 'Not justified'])
        ->assertOk()->assertJsonPath('status', 'rejected');

    // Return on pending -> 409; Approve loan1 -> 200; Approve twice -> 409
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'return'])->assertConflict();
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'approve'])->assertOk();
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'approve'])->assertConflict();

    // Owner cannot cancel an approved loan -> 409
    Sanctum::actingAs($owner);
    $this->patchJson("/api/loans/{$loan1->id}", ['action' => 'cancel'])->assertConflict();

    // Owner can cancel a pending loan -> 200
    $loan3 = Loan::factory()->create(['user_id' => $owner->id, 'asset_id' => $asset->id, 'status' => 'pending']);
    $this->patchJson("/api/loans/{$loan3->id}", ['action' => 'cancel'])
        ->assertOk()->assertJsonPath('status', 'cancelled');
});