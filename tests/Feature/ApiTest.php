<?php

use App\Models\Comment;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->org     = Organization::factory()->create();
    $this->admin   = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'admin']);
    $this->agent   = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);
    $this->viewer  = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'viewer']);
    $this->ticket  = Ticket::factory()->create(['organization_id' => $this->org->id, 'assigned_to' => $this->agent->id]);
});

// ---------- tokens

it('issues a token for valid credentials', function () {
    $this->postJson('/api/tokens', [
        'email'       => $this->agent->email,
        'password'    => 'password',
        'device_name' => 'tests',
    ])->assertOk()->assertJsonStructure(['token', 'abilities', 'expires_at']);

    expect($this->agent->tokens()->count())->toBe(1);
});

it('rejects wrong credentials with the same message for unknown emails', function (string $email, string $password) {
    $this->postJson('/api/tokens', ['email' => $email, 'password' => $password, 'device_name' => 'tests'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
})->with([
    'wrong password' => fn () => [User::factory()->create()->email, 'wrong'],
    'unknown email'  => ['nobody@example.test', 'password'],
]);

it('refuses tokens for users without an organization', function () {
    $user = User::factory()->create(['organization_id' => null]);

    $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'tests'])
        ->assertForbidden();
});

it('revokes the current token', function () {
    $token = $this->agent->createToken('tests')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/tokens/current')->assertNoContent();

    expect($this->agent->tokens()->count())->toBe(0);
});

// ---------- authentication

it('blocks requests without a token', function () {
    $this->getJson('/api/tickets')->assertUnauthorized();
});

it('authenticates a real bearer token end to end', function () {
    $other = Organization::factory()->create();
    Ticket::factory()->count(3)->create(['organization_id' => $other->id]);

    $token = $this->agent->createToken('tests')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/tickets')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

// ---------- tickets

it('lists only the organizations tickets, with assignee and comment count', function () {
    Comment::factory()->count(2)->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);
    Ticket::factory()->count(3)->create(['organization_id' => Organization::factory()->create()->id]);

    Sanctum::actingAs($this->viewer, ['*']);

    $this->getJson('/api/tickets')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.assignee.id', $this->agent->id)
        ->assertJsonPath('data.0.comments_count', 2)
        ->assertJsonMissingPath('data.0.organization_id');
});

it('creates a ticket through the API', function () {
    Sanctum::actingAs($this->agent, ['*']);

    $this->postJson('/api/tickets', ['subject' => 'API ticket', 'body' => 'Created by token.', 'priority' => 'high'])
        ->assertCreated()
        ->assertJsonPath('data.subject', 'API ticket')
        ->assertJsonPath('data.creator.id', $this->agent->id);

    $this->assertDatabaseHas('tickets', [
        'subject'         => 'API ticket',
        'organization_id' => $this->org->id,
        'created_by'      => $this->agent->id,
    ]);
});

it('applies the same role rules as the web app', function (string $role, string $method, string $uri, array $payload, bool $allowed) {
    $user = User::factory()->create(['organization_id' => $this->org->id, 'role' => $role]);
    Sanctum::actingAs($user, ['*']);

    $uri = str_replace('{ticket}', $this->ticket->id, $uri);
    $response = $this->json($method, $uri, $payload);

    $allowed ? $response->assertSuccessful() : $response->assertForbidden();
})->with([
    'viewer reads'    => ['viewer', 'GET',    '/api/tickets/{ticket}', [], true],
    'viewer creates'  => ['viewer', 'POST',   '/api/tickets', ['subject' => 'X', 'body' => 'Y'], false],
    'viewer updates'  => ['viewer', 'PUT',    '/api/tickets/{ticket}', ['subject' => 'Z'], false],
    'agent updates'   => ['agent',  'PUT',    '/api/tickets/{ticket}', ['subject' => 'Z'], true],
    'agent deletes'   => ['agent',  'DELETE', '/api/tickets/{ticket}', [], false],
    'admin deletes'   => ['admin',  'DELETE', '/api/tickets/{ticket}', [], true],
]);

it('hides other organizations tickets and comments', function () {
    $outsider = User::factory()->create(['organization_id' => Organization::factory()->create()->id, 'role' => 'admin']);
    $comment  = Comment::factory()->create(['ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);

    Sanctum::actingAs($outsider, ['*']);

    $this->getJson("/api/tickets/{$this->ticket->id}")->assertNotFound();
    $this->putJson("/api/tickets/{$this->ticket->id}", ['subject' => 'Hacked'])->assertNotFound();
    $this->getJson("/api/tickets/{$this->ticket->id}/comments")->assertNotFound();
    $this->postJson("/api/tickets/{$this->ticket->id}/comments", ['body' => 'Hi'])->assertNotFound();
    $this->deleteJson("/api/comments/{$comment->id}")->assertNotFound();
});

// ---------- comments

it('adds, lists and deletes comments through the API', function () {
    Sanctum::actingAs($this->agent, ['*']);

    $id = $this->postJson("/api/tickets/{$this->ticket->id}/comments", ['body' => 'First note'])
        ->assertCreated()
        ->assertJsonPath('data.user.id', $this->agent->id)
        ->json('data.id');

    $this->getJson("/api/tickets/{$this->ticket->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.body', 'First note');

    $this->deleteJson("/api/comments/{$id}")->assertNoContent();

    $this->assertDatabaseMissing('comments', ['id' => $id]);
});