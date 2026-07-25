<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Messages') }}</h2>
            <p class="mt-1 text-sm text-gray-500">
                {{ __('Conversations sent and received across your connected pages.') }}
            </p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET"
              action="{{ route('meta.messages.index') }}"
              class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="{{ __('Search by name or ID') }}"
                       class="w-full rounded-lg border-gray-300 py-2.5 pl-9 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
            </div>

            <select name="social_page"
                    class="rounded-lg border-gray-300 py-2.5 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:w-56">
                <option value="">{{ __('All pages') }}</option>
                @foreach ($pages as $page)
                    <option value="{{ $page->id }}" @selected(request('social_page') == $page->id)>
                        {{ $page->name ?? $page->page_id }} ({{ $page->platform->value }})
                    </option>
                @endforeach
            </select>

            <button type="submit"
                    class="rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-gray-800">
                {{ __('Filter') }}
            </button>
        </form>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            @forelse ($conversations as $conversation)
                @php
                    $latest = $conversation->latestMessage;
                    $isOutgoing = $latest && $latest->sender_id === $conversation->socialPage->page_id;
                @endphp

                <a href="{{ route('meta.messages.show', $conversation) }}"
                   class="flex items-start gap-4 border-b border-gray-100 px-5 py-4 transition last:border-0 hover:bg-gray-50">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-gray-700 to-gray-900 text-sm font-semibold uppercase text-white">
                        {{ \Illuminate\Support\Str::substr($conversation->display_name, 0, 2) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <p class="truncate font-medium text-gray-900">
                                {{ $conversation->display_name }}
                            </p>
                            <span class="shrink-0 text-xs text-gray-400">
                                {{ $conversation->last_message_at?->diffForHumans(short: true) }}
                            </span>
                        </div>

                        <p class="mt-0.5 truncate text-sm text-gray-500">
                            @if ($latest)
                                <span class="font-medium text-gray-400">{{ $isOutgoing ? __('You:') : '' }}</span>
                                {{ $latest->body ?: '['.$latest->type->value.']' }}
                            @else
                                <span class="italic">{{ __('No messages yet') }}</span>
                            @endif
                        </p>

                        <div class="mt-2 flex items-center gap-2">
                            <x-platform-badge :platform="$conversation->platform" />
                            <span class="text-xs text-gray-400">{{ $conversation->socialPage->name ?? $conversation->socialPage->page_id }}</span>
                        </div>
                    </div>

                    @if ($conversation->unread_count > 0)
                        <span class="mt-1 shrink-0 rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-semibold text-white">
                            {{ $conversation->unread_count }}
                        </span>
                    @endif
                </a>
            @empty
                <div class="px-6 py-16 text-center">
                    <svg class="mx-auto size-10 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.483 4.483 0 0 1-.923 1.785A5.969 5.969 0 0 0 6 21c1.282 0 2.47-.402 3.445-1.087.81.22 1.668.337 2.555.337Z" />
                    </svg>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ __('No conversations found') }}</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                        {{ __('Messages sent to your connected pages will appear here as soon as they arrive.') }}
                    </p>
                </div>
            @endforelse
        </div>

        @if ($conversations->hasPages())
            <div class="mt-6">
                {{ $conversations->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
