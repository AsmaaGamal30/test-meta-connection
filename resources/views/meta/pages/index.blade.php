<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">{{ __('Connected Pages') }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ __('Facebook Pages and Instagram accounts linked to :name.', ['name' => auth()->user()->name]) }}
                </p>
            </div>

            <a href="{{ route('meta.pages.connect') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-gray-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('Connect account') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                <svg class="mt-0.5 size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <svg class="mt-0.5 size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @php
            $activePages = $pages->where('is_active', true);
            $unreadTotal = $pages->sum('unread_messages_count');
        @endphp

        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">{{ __('Active pages') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-gray-900">{{ $activePages->count() }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">{{ __('Conversations') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-gray-900">{{ $pages->sum('conversations_count') }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">{{ __('Unread messages') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight {{ $unreadTotal > 0 ? 'text-indigo-600' : 'text-gray-900' }}">
                    {{ $unreadTotal }}
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            @if ($pages->isEmpty())
                <div class="px-6 py-16 text-center">
                    <svg class="mx-auto size-10 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ __('No pages connected yet') }}</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                        {{ __('Connect a Facebook Page or Instagram business account to start receiving messages here.') }}
                    </p>
                    <a href="{{ route('meta.pages.connect') }}"
                       class="mt-6 inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-gray-800">
                        {{ __('Connect Facebook / Instagram') }}
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th scope="col" class="px-6 py-3">{{ __('Page') }}</th>
                                <th scope="col" class="px-6 py-3">{{ __('Platform') }}</th>
                                <th scope="col" class="px-6 py-3">{{ __('Conversations') }}</th>
                                <th scope="col" class="px-6 py-3">{{ __('Status') }}</th>
                                <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($pages as $page)
                                <tr class="transition hover:bg-gray-50/70">
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $page->name ?? __('Unnamed page') }}</div>
                                        <div class="mt-0.5 font-mono text-xs text-gray-500">{{ $page->page_id }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-platform-badge :platform="$page->platform" />
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <a href="{{ route('meta.messages.index', ['social_page' => $page->id]) }}"
                                           class="inline-flex items-center gap-2 font-medium text-indigo-600 hover:text-indigo-500">
                                            {{ trans_choice(':count conversation|:count conversations', $page->conversations_count, ['count' => $page->conversations_count]) }}
                                            @if ($page->unread_messages_count > 0)
                                                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-semibold text-white">
                                                    {{ $page->unread_messages_count }}
                                                </span>
                                            @endif
                                        </a>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($page->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">
                                                <span class="size-1.5 rounded-full bg-green-500"></span>
                                                {{ __('Active') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/20">
                                                <span class="size-1.5 rounded-full bg-gray-400"></span>
                                                {{ __('Disconnected') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if ($page->is_active)
                                            <form method="POST"
                                                  action="{{ route('meta.pages.destroy', $page) }}"
                                                  onsubmit="return confirm('{{ __('Disconnect this page? Incoming messages will stop syncing.') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                                    {{ __('Disconnect') }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
