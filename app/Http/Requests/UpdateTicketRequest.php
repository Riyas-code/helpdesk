<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('ticket'));   // 404 for other companies, 403 for viewers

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
            'subject'     => ['sometimes', 'required', 'string', 'max:255'],
            'body'        => ['sometimes', 'required', 'string', 'max:5000'],
            'status'      => ['sometimes', Rule::in(Ticket::STATUSES)],
            'priority'    => ['sometimes', Rule::in(Ticket::PRIORITIES)],
            'assigned_to' => [
                'sometimes',
                'nullable',
                Rule::exists('users', 'id')
                    ->where('organization_id', $this->user()->organization_id)
                    ->whereIn('role', ['admin', 'agent']),
            ],
        ];
    }
}
