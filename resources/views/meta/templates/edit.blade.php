<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Edit template') }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $template->name }}</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('meta.templates.update', $template) }}">
            @csrf
            @method('PUT')

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                @include('meta.templates.partials.form')
            </div>

            <div class="mt-4 flex items-center justify-end gap-3">
                <a href="{{ route('meta.templates.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                    {{ __('Cancel') }}
                </a>

                <x-primary-button>{{ __('Save changes') }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
