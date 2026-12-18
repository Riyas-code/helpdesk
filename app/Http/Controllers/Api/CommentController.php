<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        return CommentResource::collection(
            $ticket->comments()->with('user:id,name')->oldest()->paginate(20)
        );
    }

    public function store(StoreCommentRequest $request, Ticket $ticket)
    {
        $comment = $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body'    => $request->validated('body'),
        ]);

        return new CommentResource($comment->load('user:id,name'));
    }

    public function destroy(Comment $comment)
    {
        $comment->loadMissing('ticket');

        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}