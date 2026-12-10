<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, Ticket $ticket): Response
    {
        return $this->sameOrganization($user, $ticket)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null && $user->canWorkTickets();
    }

    public function update(User $user, Ticket $ticket): Response
    {
        if (! $this->sameOrganization($user, $ticket)) {
            return Response::denyAsNotFound();
        }

        return $user->canWorkTickets() ? Response::allow() : Response::deny();
    }

    public function delete(User $user, Ticket $ticket): Response
    {
        if (! $this->sameOrganization($user, $ticket)) {
            return Response::denyAsNotFound();
        }

        return $user->isAdmin() ? Response::allow() : Response::deny();
    }

    private function sameOrganization(User $user, Ticket $ticket): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $ticket->organization_id;
    }
}
