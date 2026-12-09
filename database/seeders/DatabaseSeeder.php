<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Models\Ticket;
use App\Models\Comment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Organization::factory(3)->create()->each(function ($org) {
            $admin = User::factory()->create([
                'organization_id' => $org->id,
                'role'  => 'admin',
                'email' => "admin@{$org->slug}.test",
            ]);
    
            $agents = User::factory(4)->create([
                'organization_id' => $org->id,
                'role' => 'agent',
            ]);
    
            User::factory()->create([
                'organization_id' => $org->id,
                'role'  => 'viewer',
                'email' => "viewer@{$org->slug}.test",
            ]);
    
            Ticket::factory(1000)
                ->state(fn () => [
                    'organization_id' => $org->id,
                    'created_by'      => $admin->id,
                    'assigned_to'     => $agents->random()->id,
                ])
                ->create()
                ->each(function ($ticket) use ($agents) {
                    Comment::factory(2)->create([
                        'ticket_id' => $ticket->id,
                        'user_id'   => $agents->random()->id,
                    ]);
                });
        });
    }
}
