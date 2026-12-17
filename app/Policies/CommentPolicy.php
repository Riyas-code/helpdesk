<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function create(User $user, Ticket $ticket): Response
    {
        if (! $this->sameOrganization($user, $ticket->organization_id)) {
            return Response::denyAsNotFound();
        }

        return $user->canWorkTickets() ? Response::allow() : Response::deny();
    }

    public function delete(User $user, Comment $comment): Response
    {
        if (! $this->sameOrganization($user, $comment->ticket->organization_id)) {
            return Response::denyAsNotFound();
        }

        if ($user->isAdmin()) {
            return Response::allow();
        }

        $isAuthor = $comment->user_id === $user->id;

        return ($isAuthor && $user->canWorkTickets()) ? Response::allow() : Response::deny();
    }

    private function sameOrganization(User $user, int $organizationId): bool
    {
        return $user->organization_id !== null
            && $user->organization_id === $organizationId;
    }
}