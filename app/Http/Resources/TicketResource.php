<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'subject'        => $this->subject,
            'body'           => $this->body,
            'status'         => $this->status,
            'priority'       => $this->priority,
            'requester_name'  => $this->requester_name,
            'requester_email' => $this->requester_email,
            'assignee'       => $this->whenLoaded('assignee', fn () => $this->assignee
                                    ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null),
            'creator'        => $this->whenLoaded('creator', fn () => $this->creator
                                    ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            'comments_count' => $this->whenCounted('comments'),
            'created_at'     => $this->created_at?->toIso8601String(),
            'updated_at'     => $this->updated_at?->toIso8601String(),
        ];
    }
}
