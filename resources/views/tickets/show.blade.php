<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ticket #{{ $ticket->id }}</h2>
            <a href="{{ route('tickets.index') }}" class="text-sm text-gray-600 underline">Back to tickets</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="text-sm text-green-700">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ $ticket->subject }}</h3>

                <dl class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                    <div><dt class="text-gray-500">Status</dt><dd>{{ ucfirst($ticket->status) }}</dd></div>
                    <div><dt class="text-gray-500">Priority</dt><dd>{{ ucfirst($ticket->priority) }}</dd></div>
                    <div><dt class="text-gray-500">Assignee</dt><dd>{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd></div>
                    <div><dt class="text-gray-500">Created by</dt><dd>{{ $ticket->creator?->name ?? 'Unknown' }}</dd></div>
                </dl>

                <p class="mt-6 text-sm text-gray-800 whitespace-pre-line">{{ $ticket->body }}</p>

                @if ($abilities['update'] || $abilities['delete'])
                    <div class="mt-6 flex items-center gap-3">
                        @if ($abilities['update'])
                            <a href="{{ route('tickets.edit', $ticket) }}"
                               class="px-3 py-2 bg-gray-800 text-white text-sm rounded-md">Edit ticket</a>
                        @endif

                        @if ($abilities['delete'])
                            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}"
                                  onsubmit="return confirm('Delete this ticket?')">
                                @csrf
                                @method('DELETE')
                                <button class="px-3 py-2 bg-red-600 text-white text-sm rounded-md">Delete ticket</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h4 class="font-semibold text-gray-900">Comments ({{ $ticket->comments->count() }})</h4>
            
                @forelse ($ticket->comments as $comment)
                    <div class="mt-4 border-t pt-3 text-sm">
                        <div class="flex items-center justify-between">
                            <div class="text-gray-500">
                                {{ $comment->user?->name ?? 'Deleted user' }} - {{ $comment->created_at->diffForHumans() }}
                            </div>
            
                            @can('delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                                      onsubmit="return confirm('Delete this comment?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 underline text-xs">Delete comment</button>
                                </form>
                            @endcan
                        </div>
                        <p class="mt-1 text-gray-800 whitespace-pre-line">{{ $comment->body }}</p>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-gray-500">No comments yet.</p>
                @endforelse
            
                @can('create', [\App\Models\Comment::class, $ticket])
                    <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" class="mt-6 border-t pt-4">
                        @csrf
                        <x-input-label for="body" value="Add a comment" />
                        <textarea id="body" name="body" rows="3" required
                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('body') }}</textarea>
                        <x-input-error :messages="$errors->get('body')" class="mt-2" />
            
                        <div class="mt-3">
                            <x-primary-button>Add comment</x-primary-button>
                        </div>
                    </form>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>