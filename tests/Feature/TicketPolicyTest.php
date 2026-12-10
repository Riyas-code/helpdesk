<?php

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

function policyUser(string $role, int $organizationId): User
{
    return User::factory()->create([
        'organization_id' => $organizationId,
        'role'            => $role,
    ]);
}

beforeEach(function () {
    $this->org    = Organization::factory()->create();
    $this->ticket = Ticket::factory()->create(['organization_id' => $this->org->id]);
});

it('enforces role permissions', function (string $role, string $method, string $uri, array $payload, bool $allowed) {
    $user = policyUser($role, $this->org->id);
    $uri  = str_replace('{ticket}', $this->ticket->id, $uri);

    $response = $this->actingAs($user)->json($method, $uri, $payload);

    $allowed ? $response->assertSuccessful() : $response->assertForbidden();
})->with([
    'admin views'    => ['admin',  'GET',    '/tickets/{ticket}', [], true],
    'agent views'    => ['agent',  'GET',    '/tickets/{ticket}', [], true],
    'viewer views'   => ['viewer', 'GET',    '/tickets/{ticket}', [], true],

    'admin creates'  => ['admin',  'POST',   '/tickets', ['subject' => 'New', 'body' => 'Text', 'priority' => 'normal'], true],
    'agent creates'  => ['agent',  'POST',   '/tickets', ['subject' => 'New', 'body' => 'Text', 'priority' => 'normal'], true],
    'viewer creates' => ['viewer', 'POST',   '/tickets', ['subject' => 'New', 'body' => 'Text', 'priority' => 'normal'], false],

    'admin updates'  => ['admin',  'PUT',    '/tickets/{ticket}', ['subject' => 'Changed'], true],
    'agent updates'  => ['agent',  'PUT',    '/tickets/{ticket}', ['subject' => 'Changed'], true],
    'viewer updates' => ['viewer', 'PUT',    '/tickets/{ticket}', ['subject' => 'Changed'], false],

    'admin deletes'  => ['admin',  'DELETE', '/tickets/{ticket}', [], true],
    'agent deletes'  => ['agent',  'DELETE', '/tickets/{ticket}', [], false],
    'viewer deletes' => ['viewer', 'DELETE', '/tickets/{ticket}', [], false],
]);

it('hides tickets that belong to another organization', function (string $method, string $uri, array $payload) {
    $other = Organization::factory()->create();
    $admin = policyUser('admin', $other->id);          // an admin, but of a different company
    $uri   = str_replace('{ticket}', $this->ticket->id, $uri);

    $this->actingAs($admin)->json($method, $uri, $payload)->assertNotFound();
})->with([
    'view'   => ['GET',    '/tickets/{ticket}', []],
    'update' => ['PUT',    '/tickets/{ticket}', ['subject' => 'Hacked']],
    'delete' => ['DELETE', '/tickets/{ticket}', []],
]);

it('denies users without an organization', function () {
    $user = User::factory()->create(['organization_id' => null, 'role' => 'admin']);

    $this->actingAs($user)->getJson('/tickets')->assertForbidden();
    $this->actingAs($user)->postJson('/tickets', ['subject' => 'X', 'body' => 'Y'])->assertForbidden();
});