<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $created = fake()->dateTimeBetween('-90 days', 'now');

        return [
            'organization_id' => Organization::factory(),
            'created_by'      => null,
            'assigned_to'     => null,
            'subject'         => fake()->sentence(6),
            'body'            => fake()->paragraphs(2, true),
            'status'          => fake()->randomElement(Ticket::STATUSES),
            'priority'        => fake()->randomElement(Ticket::PRIORITIES),
            'created_at'      => $created,
            'updated_at'      => $created,
        ];
    }
}
