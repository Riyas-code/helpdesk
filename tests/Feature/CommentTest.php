<?php

use App\Models\Comment;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->org        = Organization::factory()->create();
    $this->admin      = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'admin']);
    $this->agent      = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);
    $this->otherAgent = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);
    $this->viewer     = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'viewer']);
    $this->ticket     = Ticket::factory()->create(['organization_id' => $this->org->id]);
});

it('adds a comment as the logged-in user', function () {
    $this->actingAs($this->agent)
        ->postJson("/tickets/{$this->ticket->id}/comments", ['body' => 'We are on it.'])
        ->assertCreated()
        ->assertJsonPath('body', 'We are on it.')
        ->assertJsonPath('user.id', $this->agent->id);

    $this->assertDatabaseHas('comments', [
        'ticket_id' => $this->ticket->id,
        'user_id'   => $this->agent->id,
        'body'      => 'We are on it.',
    ]);
});

it('ignores a user_id sent by the client', function () {
    $this->actingAs($this->agent)
        ->postJson("/tickets/{$this->ticket->id}/comments", [
            'body'    => 'Posting as someone else?',
            'user_id' => $this->admin->id,
        ])
        ->assertCreated();

    $this->assertDatabaseHas('comments', ['body' => 'Posting as someone else?', 'user_id' => $this->agent->id]);
});

it('lets only admins and agents comment', function (string $role, bool $allowed) {
    $user = User::factory()->create(['organization_id' => $this->org->id, 'role' => $role]);

    $response = $this->actingAs($user)
        ->postJson("/tickets/{$this->ticket->id}/comments", ['body' => 'Hello']);

    $allowed ? $response->assertCreated() : $response->assertForbidden();
})->with([
    'admin'  => ['admin', true],
    'agent'  => ['agent', true],
    'viewer' => ['viewer', false],
]);

it('requires a comment body', function () {
    $this->actingAs($this->agent)
        ->postJson("/tickets/{$this->ticket->id}/comments", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['body']);
});

it('lists the comments of a ticket, oldest first', function () {
    Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id, 'body' => 'first', 'created_at' => now()->subHour()]);
    Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->admin->id, 'body' => 'second', 'created_at' => now()]);

    $this->actingAs($this->viewer)
        ->getJson("/tickets/{$this->ticket->id}/comments")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.body', 'first')
        ->assertJsonPath('data.1.user.name', $this->admin->name);
});

it('hides comments of other organizations (404)', function () {
    $outsider = User::factory()->create([
        'organization_id' => Organization::factory()->create()->id,
        'role'            => 'admin',
    ]);
    $comment = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);

    $this->actingAs($outsider)->getJson("/tickets/{$this->ticket->id}/comments")->assertNotFound();
    $this->actingAs($outsider)->postJson("/tickets/{$this->ticket->id}/comments", ['body' => 'Hi'])->assertNotFound();
    $this->actingAs($outsider)->deleteJson("/comments/{$comment->id}")->assertNotFound();

    $this->assertDatabaseHas('comments', ['id' => $comment->id]);
});

it('lets an admin delete any comment', function () {
    $comment = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);

    $this->actingAs($this->admin)->deleteJson("/comments/{$comment->id}")->assertNoContent();

    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

it('lets an agent delete only their own comments', function () {
    $mine   = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);
    $theirs = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->otherAgent->id]);

    $this->actingAs($this->agent)->deleteJson("/comments/{$mine->id}")->assertNoContent();
    $this->actingAs($this->agent)->deleteJson("/comments/{$theirs->id}")->assertForbidden();

    $this->assertDatabaseMissing('comments', ['id' => $mine->id]);
    $this->assertDatabaseHas('comments', ['id' => $theirs->id]);
});

it('does not let a viewer delete comments', function () {
    $comment = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);

    $this->actingAs($this->viewer)->deleteJson("/comments/{$comment->id}")->assertForbidden();
});

it('renders the ticket page with comment controls and no lazy-loading errors', function () {
    $this->withoutVite();

    Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id, 'body' => 'Agent note']);
    Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->otherAgent->id, 'body' => 'Other note']);

    $this->actingAs($this->admin)
        ->get("/tickets/{$this->ticket->id}")
        ->assertOk()
        ->assertSee('Agent note')
        ->assertSee('Other note')
        ->assertSee('Delete comment')
        ->assertSee('Add comment');

    $this->actingAs($this->viewer)
        ->get("/tickets/{$this->ticket->id}")
        ->assertOk()
        ->assertSee('Agent note')
        ->assertDontSee('Delete comment')
        ->assertDontSee('Add comment');
});