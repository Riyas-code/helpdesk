<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Ticket::class);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Ticket::STATUSES)],
        ]);

        $organization = $request->user()->loadMissing('organization')->organization;

        abort_if(! $organization, 403, 'Your account is not linked to an organization.');

        if (! $request->expectsJson()) {
            return view('tickets.index');
        }

        $tickets = $organization->tickets()
            ->with('assignee:id,name')
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15);

        return response()->json($tickets);
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);
        
        return response()->json($ticket);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Ticket::class);
        // ... validate, create through $request->user()->organization->tickets()->create(...)
    }

    public function update(Request $request, Ticket $ticket)
    {
        Gate::authorize('update', $ticket);
        // ...
    }

    public function destroy(Ticket $ticket)
    {
        Gate::authorize('delete', $ticket);
        // ...
    }
}
