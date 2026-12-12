<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        Gate::authorize('create', Ticket::class);   // throws 403 before validation runs

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject'     => ['required', 'string', 'max:255'],
            'body'        => ['required', 'string', 'max:5000'],
            'priority'    => ['sometimes', Rule::in(Ticket::PRIORITIES)],
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->where('organization_id', $this->user()->organization_id)
                    ->whereIn('role', ['admin', 'agent']),
            ],
        ];
    }
}
