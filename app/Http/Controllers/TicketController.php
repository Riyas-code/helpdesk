<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\User;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Ticket::class);

        if (! $request->expectsJson()) {
            return view('tickets.index', ['abilities' => $this->abilities($request->user())]);
        }

        $validated = $request->validate([
            'status'   => ['nullable', Rule::in(Ticket::STATUSES)],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
        ]);

        $tickets = $this->organization($request)->tickets()
            ->with('assignee:id,name')
            ->when($validated['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($validated['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->latest()
            ->paginate(15);

        return response()->json($tickets);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.create', [
            'ticket' => new Ticket(['status' => 'open', 'priority' => 'normal']),
            'agents' => $this->agents($request),
        ]);
    }

    public function store(StoreTicketRequest $request)
    {
        $ticket = $this->organization($request)->tickets()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json($ticket->refresh(), 201);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket created.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'creator:id,name',
            'assignee:id,name',
            'comments' => fn ($q) => $q->oldest()->with('user:id,name'),
        ]);

        // Reuse the ticket we already have, so policies don't trigger a query per comment.
        $ticket->comments->each->setRelation('ticket', $ticket);

        if ($request->expectsJson()) {
            return response()->json($ticket);
        }

        return view('tickets.show', [
            'ticket'    => $ticket,
            'abilities' => $this->abilities($request->user()),
        ]);
    }

    public function edit(Request $request, Ticket $ticket)
    {
        Gate::authorize('update', $ticket);

        return view('tickets.edit', [
            'ticket' => $ticket,
            'agents' => $this->agents($request),
        ]);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket)
    {
        $ticket->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json($ticket);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket updated.');
    }

    public function destroy(Request $request, Ticket $ticket)
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('tickets.index')->with('status', 'Ticket deleted.');
    }

    private function organization(Request $request)
    {
        return $request->user()->loadMissing('organization')->organization;
    }

    private function agents(Request $request)
    {
        return $this->organization($request)->users()
            ->whereIn('role', ['admin', 'agent'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function abilities(User $user): array
    {
        // Same company means same answer for every ticket, so role helpers are enough for showing buttons.
        // The policy still protects every action on the server.
        return [
            'create' => $user->canWorkTickets(),
            'update' => $user->canWorkTickets(),
            'delete' => $user->isAdmin(),
        ];
    }
}
