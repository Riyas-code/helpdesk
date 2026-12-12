@php($isEdit = $isEdit ?? false)

<div class="space-y-5">
    <div>
        <x-input-label for="subject" value="Subject" />
        <x-text-input id="subject" name="subject" type="text" class="mt-1 block w-full"
                      :value="old('subject', $ticket->subject)" required maxlength="255" />
        <x-input-error :messages="$errors->get('subject')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="body" value="Description" />
        <textarea id="body" name="body" rows="6" required
                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('body', $ticket->body) }}</textarea>
        <x-input-error :messages="$errors->get('body')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="priority" value="Priority" />
            <select id="priority" name="priority" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                @foreach (\App\Models\Ticket::PRIORITIES as $p)
                    <option value="{{ $p }}" @selected(old('priority', $ticket->priority) === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('priority')" class="mt-2" />
        </div>

        @if ($isEdit)
            <div>
                <x-input-label for="status" value="Status" />
                <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @foreach (\App\Models\Ticket::STATUSES as $s)
                        <option value="{{ $s }}" @selected(old('status', $ticket->status) === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('status')" class="mt-2" />
            </div>
        @endif

        <div>
            <x-input-label for="assigned_to" value="Assignee" />
            <select id="assigned_to" name="assigned_to" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option value="">Unassigned</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}" @selected((int) old('assigned_to', $ticket->assigned_to) === $agent->id)>
                        {{ $agent->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
        </div>
    </div>
</div>