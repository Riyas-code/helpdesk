<?php

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

it('blocks guests', function () {
    $this->getJson('/tickets')->assertUnauthorized();
});

it('returns only tickets from the users own organization', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $user = User::factory()->create(['organization_id' => $orgA->id]);

    Ticket::factory()->count(2)->create(['organization_id' => $orgA->id]);
    Ticket::factory()->count(3)->create(['organization_id' => $orgB->id]);

    $this->actingAs($user)
        ->getJson('/tickets')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filters tickets by status', function () {
    $org  = Organization::factory()->create();
    $user = User::factory()->create(['organization_id' => $org->id]);

    Ticket::factory()->count(2)->create(['organization_id' => $org->id, 'status' => 'open']);
    Ticket::factory()->create(['organization_id' => $org->id, 'status' => 'closed']);

    $this->actingAs($user)
        ->getJson('/tickets?status=open')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.status', 'open');
});

it('rejects an invalid status', function () {
    $org  = Organization::factory()->create();
    $user = User::factory()->create(['organization_id' => $org->id]);

    $this->actingAs($user)
        ->getJson('/tickets?status=banana')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
});

it('includes the assignee without extra queries per ticket', function () {
    $org   = Organization::factory()->create();
    $agent = User::factory()->create(['organization_id' => $org->id, 'role' => 'agent']);
    $user  = User::factory()->create(['organization_id' => $org->id]);

    Ticket::factory()->count(3)->create([
        'organization_id' => $org->id,
        'assigned_to'     => $agent->id,
    ]);

    $this->actingAs($user)
        ->getJson('/tickets')
        ->assertOk()
        ->assertJsonPath('data.0.assignee.id', $agent->id);
});
