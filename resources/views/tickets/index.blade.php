<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tickets</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                <div class="mb-4 flex items-center gap-3">
                    <label for="status" class="text-sm text-gray-600">Status</label>
                    <select id="status" class="border-gray-300 rounded-md text-sm">
                        <option value="">All</option>
                        <option value="open">Open</option>
                        <option value="pending">Pending</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                    <span id="summary" class="text-sm text-gray-500"></span>
                </div>

                <div id="message" class="mb-3 text-sm text-red-600"></div>

                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-4">#</th>
                            <th class="py-2 pr-4">Subject</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Priority</th>
                            <th class="py-2 pr-4">Assignee</th>
                            <th class="py-2">Created</th>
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