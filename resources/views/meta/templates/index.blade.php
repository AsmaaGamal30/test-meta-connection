<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">{{ __('Message templates') }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ __('Structured messages you can send into any conversation, with variables filled in as you go.') }}
                </p>
            </div>

            <a href="{{ route('meta.templates.create') }}"
               class="rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-gray-800">
                {{ __('New template') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            @forelse ($templates as $template)
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 last:border-0">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium text-gray-900">{{ $template->name }}</p>

                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                                {{ $template->type->label() }}
                            </span>

                            @if ($template->platform)
                                <x-platform-badge :platform="$template->platform" />
                            @else
                                <span class="rounded-full bg-gray-50 px-2 py-0.5 text-xs text-gray-500">
                                    {{ __('Both platforms') }}
                                </span>
                            @endif

                            @unless ($template->is_active)
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">
                                    {{ __('Inactive') }}
                                </span>
                            @endunless
                        </div>

                        <p class="mt-1 text-sm text-gray-500">{{ $template->type->description() }}</p>

                        @if ($template->variables())
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($template->variables() as $variable)
                                    <code class="rounded bg-indigo-50 px-1.5 py-0.5 text-xs text-indigo-700">{{ $variable }}</code>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('meta.templates.edit', $template) }}"
                           class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            {{ __('Edit') }}
                        </a>

                        <form method="POST"
                              action="{{ route('meta.templates.destroy', $template) }}"
                              onsubmit="return confirm('{{ __('Delete this template?') }}')">
                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="rounded-lg border border-transparent px-3 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                {{ __('Delete') }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-6 py-16 text-center">
                    <h3 class="text-sm font-semibold text-gray-900">{{ __('No templates yet') }}</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        {{ __('Build carousels, button prompts, receipts and feedback surveys once, then send them into any conversation.') }}
                    </p>
                    <a href="{{ route('meta.templates.create') }}"
                       class="mt-4 inline-flex rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-gray-800">
                        {{ __('New template') }}
                    </a>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
