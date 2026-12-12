<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tickets</h2>
            @if ($abilities['create'])
                <a href="{{ route('tickets.create') }}"
                   class="px-3 py-2 bg-gray-800 text-white text-sm rounded-md">New ticket</a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                @if (session('status'))
                    <div class="mb-4 text-sm text-green-700">{{ session('status') }}</div>
                @endif

                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <label for="status" class="text-sm text-gray-600">Status</label>
                    <select id="status" class="border-gray-300 rounded-md text-sm">
                        <option value="">All</option>
                        @foreach (\App\Models\Ticket::STATUSES as $s)
                            <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>

                    <label for="priority" class="text-sm text-gray-600">Priority</label>
                    <select id="priority" class="border-gray-300 rounded-md text-sm">
                        <option value="">All</option>
                        @foreach (\App\Models\Ticket::PRIORITIES as $p)
                            <option value="{{ $p }}">{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>

                    <span id="summary" class="text-sm text-gray-500"></span>
                </div>

                <div id="message" class="mb-3 text-sm text-red-600"></div>

                <table id="tickets-table" class="min-w-full text-sm"
                       data-can-update="{{ $abilities['update'] ? 1 : 0 }}"
                       data-can-delete="{{ $abilities['delete'] ? 1 : 0 }}">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-4">#</th>
                            <th class="py-2 pr-4">Subject</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Priority</th>
                            <th class="py-2 pr-4">Assignee</th>
                            <th class="py-2 pr-4">Created</th>
                            <th class="py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tickets-body"></tbody>
                </table>

                <div class="mt-4 flex items-center gap-3">
                    <button id="prev" class="px-3 py-1 border rounded disabled:opacity-40">Previous</button>
                    <button id="next" class="px-3 py-1 border rounded disabled:opacity-40">Next</button>
                </div>
            </div>
        </div>
    </div>

    @vite('resources/js/tickets.js')
</x-app-layout>