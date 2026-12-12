<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">New ticket</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('tickets.store') }}">
                    @csrf
                    @include('tickets._form', ['isEdit' => false])

                    <div class="mt-6 flex items-center gap-3">
                        <x-primary-button>Create ticket</x-primary-button>
                        <a href="{{ route('tickets.index') }}" class="text-sm text-gray-600 underline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>