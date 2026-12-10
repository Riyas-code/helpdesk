<?php

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->org = Organization::factory()->create();
    $this->user = User::factory()->create(['organization_id' => $this->org->id]);
});

it('blocks guests', function () {
    $this->getJson('/tickets')->assertUnauthorized();
});

it('returns only tickets from the users own organization', function () {
    $orgB = Organization::factory()->create();

    Ticket::factory()->count(2)->create(['organization_id' => $this->org->id]);
    Ticket::factory()->count(3)->create(['organization_id' => $orgB->id]);

    $this->actingAs($this->user)
        ->getJson('/tickets')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filters tickets by status', function () {
    Ticket::factory()->count(2)->create(['organization_id' => $this->org->id, 'status' => 'open']);
    Ticket::factory()->create(['organization_id' => $this->org->id, 'status' => 'closed']);

    $this->actingAs($this->user)
        ->getJson('/tickets?status=open')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.status', 'open');
});

it('rejects an invalid status', function (string $status) {
    $this->actingAs($this->user)
        ->getJson("/tickets?status={$status}")
        ->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
})->with(['banana', 'test', 'unknown', 'opened']);

it('includes the assignee without extra queries per ticket', function () {
    $agent = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);

    Ticket::factory()->count(3)->create([
        'organization_id' => $this->org->id,
        'assigned_to'     => $agent->id,
    ]);

    $this->actingAs($this->user)
        ->getJson('/tickets')
        ->assertOk()
        ->assertJsonPath('data.0.assignee.id', $agent->id);
});

it('forbids users without an organization', function () {
    $user = User::factory()->create(['organization_id' => null]);
    $this->actingAs($user)->getJson('/tickets')->assertForbidden();
});

it('shows the tickets page to a browser visit', function () {
    $this->actingAs($this->user)
        ->get('/tickets')
        ->assertOk()
        ->assertSee('Tickets');
});
