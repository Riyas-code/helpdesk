<?php

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->org    = Organization::factory()->create();
    $this->agent  = User::factory()->create(['organization_id' => $this->org->id, 'role' => 'agent']);
    $this->ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);

    $this->intakeKey = 'hdk_test_key_for_'.$this->org->id;
    $this->org->forceFill(['intake_key_hash' => hash('sha256', $this->intakeKey)])->save();

    $this->customer = [
        'subject'         => 'Cannot log in',
        'body'            => 'The login button does nothing.',
        'requester_name'  => 'Sam Customer',
        'requester_email' => 'sam@example.test',
    ];
});

// ---------- rate limiting

it('rate limits API requests per user', function () {
    config(['helpdesk.api_rate_limit' => 3]);
    Sanctum::actingAs($this->agent, ['*']);

    foreach (range(1, 3) as $i) {
        $this->getJson('/api/tickets')->assertOk();
    }

    $this->getJson('/api/tickets')->assertStatus(429)->assertHeader('Retry-After');
});

it('throttles login attempts', function () {
    foreach (range(1, 6) as $i) {
        $this->postJson('/api/tokens', ['email' => $this->agent->email, 'password' => 'wrong', 'device_name' => 't'])
            ->assertStatus(422);
    }

    $this->postJson('/api/tokens', ['email' => $this->agent->email, 'password' => 'wrong', 'device_name' => 't'])
        ->assertStatus(429);
});

// ---------- token abilities and expiry

it('issues a token limited to the requested abilities', function () {
    $response = $this->postJson('/api/tokens', [
        'email'       => $this->agent->email,
        'password'    => 'password',
        'device_name' => 'read-only',
        'abilities'   => ['tickets:read'],
    ])->assertOk()->assertJsonPath('abilities', ['tickets:read']);

    $token = $response->json('token');

    $this->withToken($token)->getJson('/api/tickets')->assertOk();
    $this->withToken($token)->postJson('/api/tickets', ['subject' => 'X', 'body' => 'Y'])->assertForbidden();
});

it('rejects unknown abilities', function () {
    $this->postJson('/api/tokens', [
        'email' => $this->agent->email, 'password' => 'password', 'device_name' => 't',
        'abilities' => ['admin:everything'],
    ])->assertStatus(422)->assertJsonValidationErrors(['abilities.0']);
});

it('enforces each ability on its own routes', function (array $abilities, string $method, string $uri, array $payload, int $status) {
    Sanctum::actingAs($this->agent, $abilities);

    $uri = str_replace('{ticket}', $this->ticket->id, $uri);

    $this->json($method, $uri, $payload)->assertStatus($status);
})->with([
    'read token lists'             => [['tickets:read'],    'GET',  '/api/tickets', [], 200],
    'read token cannot create'     => [['tickets:read'],    'POST', '/api/tickets', ['subject' => 'X', 'body' => 'Y'], 403],
    'write token cannot list'      => [['tickets:write'],   'GET',  '/api/tickets', [], 403],
    'write token creates'          => [['tickets:write'],   'POST', '/api/tickets', ['subject' => 'X', 'body' => 'Y'], 201],
    'comments token cannot list'   => [['comments:write'],  'GET',  '/api/tickets/{ticket}/comments', [], 403],
    'comments token comments'      => [['comments:write'],  'POST', '/api/tickets/{ticket}/comments', ['body' => 'Hi'], 201],
    'full token creates'           => [['*'],               'POST', '/api/tickets', ['subject' => 'X', 'body' => 'Y'], 201],
]);

it('rejects an expired token', function () {
    $token = $this->agent->createToken('old', ['*'], now()->subMinute())->plainTextToken;

    $this->withToken($token)->getJson('/api/tickets')->assertUnauthorized();
});

// ---------- consistent errors

it('returns JSON 401 even without an Accept header', function () {
    $this->get('/api/tickets')
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthenticated.']);
});

it('does not leak model names in 404 responses', function () {
    Sanctum::actingAs($this->agent, ['*']);

    $other = Ticket::factory()->create(['organization_id' => Organization::factory()->create()->id]);

    $this->getJson('/api/tickets/999999')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    $this->getJson("/api/tickets/{$other->id}")->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
});

// ---------- public intake

it('accepts a customer ticket with a valid intake key', function () {
    $this->postJson('/api/intake/tickets', $this->customer, ['X-Intake-Key' => $this->intakeKey])
        ->assertCreated()
        ->assertJsonStructure(['data' => ['id', 'status']])
        ->assertJsonMissingPath('data.organization_id');

    $this->assertDatabaseHas('tickets', [
        'subject'         => 'Cannot log in',
        'organization_id' => $this->org->id,
        'created_by'      => null,
        'requester_email' => 'sam@example.test',
        'status'          => 'open',
        'priority'        => 'normal',
    ]);
});

it('rejects a missing or wrong intake key', function (?string $key) {
    $headers = $key ? ['X-Intake-Key' => $key] : [];

    $this->postJson('/api/intake/tickets', $this->customer, $headers)->assertUnauthorized();

    $this->assertDatabaseMissing('tickets', ['subject' => 'Cannot log in']);
})->with(['no key' => [null], 'wrong key' => ['hdk_not_a_real_key']]);

it('ignores fields a customer should not control', function () {
    $other = Organization::factory()->create();

    $this->postJson('/api/intake/tickets', $this->customer + [
        'priority'        => 'urgent',
        'status'          => 'closed',
        'organization_id' => $other->id,
        'assigned_to'     => $this->agent->id,
    ], ['X-Intake-Key' => $this->intakeKey])->assertCreated();

    $this->assertDatabaseHas('tickets', [
        'subject'         => 'Cannot log in',
        'organization_id' => $this->org->id,
        'priority'        => 'normal',
        'status'          => 'open',
        'assigned_to'     => null,
    ]);
});

it('validates intake input', function () {
    $this->postJson('/api/intake/tickets', ['requester_email' => 'not-an-email'], ['X-Intake-Key' => $this->intakeKey])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['subject', 'body', 'requester_name', 'requester_email']);
});

it('rate limits the intake endpoint', function () {
    config(['helpdesk.intake_rate_limit' => 2]);

    foreach (range(1, 2) as $i) {
        $this->postJson('/api/intake/tickets', $this->customer, ['X-Intake-Key' => $this->intakeKey])->assertCreated();
    }

    $this->postJson('/api/intake/tickets', $this->customer, ['X-Intake-Key' => $this->intakeKey])
        ->assertStatus(429);
});

it('generates and rotates an intake key', function () {
    $organization = Organization::factory()->create();

    Artisan::call('helpdesk:intake-key', ['organization' => $organization->id]);
    $first = $organization->fresh()->intake_key_hash;

    Artisan::call('helpdesk:intake-key', ['organization' => $organization->id]);
    $second = $organization->fresh()->intake_key_hash;

    expect($first)->toHaveLength(64)
        ->and($second)->toHaveLength(64)
        ->and($second)->not->toBe($first);
});