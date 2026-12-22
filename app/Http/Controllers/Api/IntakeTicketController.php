<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreIntakeTicketRequest;

class IntakeTicketController extends Controller
{
    public function store(StoreIntakeTicketRequest $request)
    {
        $organization = $request->attributes->get('intake_organization');

        $ticket = $organization->tickets()->create([
            ...$request->validated(),
            'status'     => 'open',
            'priority'   => 'normal',
            'created_by' => null,
        ]);

        return response()->json(['data' => ['id' => $ticket->id, 'status' => $ticket->status]], 201);
    }
}
