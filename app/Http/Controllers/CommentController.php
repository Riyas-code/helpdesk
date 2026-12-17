<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        $comments = $ticket->comments()
            ->with('user:id,name')
            ->oldest()
            ->paginate(20);

        return response()->json($comments);
    }

    public function store(StoreCommentRequest $request, Ticket $ticket)
    {
        $comment = $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body'    => $request->validated('body'),
        ]);

        if ($request->expectsJson()) {
            return response()->json($comment->load('user:id,name'), 201);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', 'Comment added.');
    }

    public function destroy(Request $request, Comment $comment)
    {
        $comment->loadMissing('ticket');

        Gate::authorize('delete', $comment);

        $ticket = $comment->ticket;
        $comment->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('tickets.show', $ticket)->with('status', 'Comment deleted.');
    }
}