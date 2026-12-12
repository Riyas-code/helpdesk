<?php

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->org    = Organization::factory()->create();
    $this->admin  = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'admin']);
    $this->agent  = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);
    $this->viewer = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'viewer']);
});

it('creates a ticket in the users own organization', function () {
    $this->actingAs($this->agent)
        ->postJson('/tickets', [
            'subject'  => 'Printer is jammed',
            'body'     => 'It will not print.',
            'priority' => 'high',
        ])
        ->assertCreated()
        ->assertJsonPath('subject', 'Printer is jammed');

    $this->assertDatabaseHas('tickets', [
        'subject'         => 'Printer is jammed',
        'organization_id' => $this->org->id,
        'created_by'      => $this->agent->id,
        'status'          => 'open',
        'priority'        => 'high',
    ]);
});

it('ignores an organization_id sent by the client', function () {
    $other = Organization::factory()->create();

    $this->actingAs($this->agent)
        ->postJson('/tickets', [
            'subject'         => 'Sneaky',
            'body'            => 'Trying to cross tenants.',
            'organization_id' => $other->id,
        ])
        ->assertCreated();

    $this->assertDatabaseHas('tickets', ['subject' => 'Sneaky', 'organization_id' => $this->org->id]);
    $this->assertDatabaseMissing('tickets', ['organization_id' => $other->id]);
});

it('validates the required fields', function () {
    $this->actingAs($this->agent)
        ->postJson('/tickets', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['subject', 'body']);
});

it('rejects assigning a ticket to a user from another organization', function () {
    $outsider = User::factory()->create([
        'organization_id' => Organization::factory()->create()->id,
        'role'            => 'agent',
    ]);

    $this->actingAs($this->agent)
        ->postJson('/tickets', [
            'subject'     => 'Assign me away',
            'body'        => 'Text',
            'assigned_to' => $outsider->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['assigned_to']);
});

it('rejects assigning a ticket to a viewer', function () {
    $this->actingAs($this->agent)
        ->postJson('/tickets', [
            'subject'     => 'Viewer cannot own tickets',
            'body'        => 'Text',
            'assigned_to' => $this->viewer->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['assigned_to']);
});

it('updates a ticket', function () {
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id, 'status' => 'open']);

    $this->actingAs($this->agent)
        ->putJson("/tickets/{$ticket->id}", [
            'status'      => 'resolved',
            'assigned_to' => $this->agent->id,
        ])
        ->assertOk();

    $this->assertDatabaseHas('tickets', [
        'id'          => $ticket->id,
        'status'      => 'resolved',
        'assigned_to' => $this->agent->id,
    ]);
});

it('rejects an invalid status on update', function () {
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);

    $this->actingAs($this->agent)
        ->putJson("/tickets/{$ticket->id}", ['status' => 'banana'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
});

it('lets an admin delete a ticket', function () {
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);

    $this->actingAs($this->admin)
        ->deleteJson("/tickets/{$ticket->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
});

it('does not let an agent delete a ticket', function () {
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);

    $this->actingAs($this->agent)->deleteJson("/tickets/{$ticket->id}")->assertForbidden();

    $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
});

it('redirects to the ticket page after a browser create', function () {
    $response = $this->actingAs($this->agent)->post('/tickets', [
        'subject' => 'Browser ticket',
        'body'    => 'Created from the form.',
    ]);

    $ticket = Ticket::firstWhere('subject', 'Browser ticket');

    $response->assertRedirect(route('tickets.show', $ticket));
});

it('renders the ticket pages for an agent', function () {
    $this->withoutVite();
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id, 'subject' => 'Visible subject']);

    $this->actingAs($this->agent)->get('/tickets')->assertOk();
    $this->actingAs($this->agent)->get('/tickets/create')->assertOk()->assertSee('New ticket');
    $this->actingAs($this->agent)->get("/tickets/{$ticket->id}")->assertOk()->assertSee('Visible subject')->assertSee('Edit ticket');
    $this->actingAs($this->agent)->get("/tickets/{$ticket->id}/edit")->assertOk()->assertSee('Visible subject');
});

it('keeps the create and edit pages away from viewers', function () {
    $this->withoutVite();
    $ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);

    $this->actingAs($this->viewer)->get('/tickets/create')->assertForbidden();
    $this->actingAs($this->viewer)->get("/tickets/{$ticket->id}/edit")->assertForbidden();
    $this->actingAs($this->viewer)->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee('Edit ticket');
});
