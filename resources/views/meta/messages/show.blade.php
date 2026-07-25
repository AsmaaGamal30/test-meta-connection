<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('meta.messages.index') }}"
                   class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900"
                   aria-label="{{ __('Back to conversations') }}">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                </a>

                <div>
                    <h2 class="text-xl font-semibold text-gray-900">
                        {{ $conversation->display_name }}
                    </h2>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ __('Conversation with :page', ['page' => $conversation->socialPage->name ?? __('your page')]) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <x-platform-badge :platform="$conversation->platform" />
                <span class="text-sm text-gray-500">
                    {{ $conversation->socialPage->name ?? $conversation->socialPage->page_id }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        @php
            $pageId = $conversation->socialPage->page_id;
            $sentCount = $conversation->messages->where('sender_id', $pageId)->count();
            $receivedCount = $conversation->messages->count() - $sentCount;
        @endphp

        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="mb-6 grid grid-cols-3 gap-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Received') }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $receivedCount }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Sent') }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $sentCount }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Last activity') }}</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $conversation->last_message_at?->diffForHumans() ?? __('—') }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4">
                @forelse ($conversation->messages as $message)
                    @php
                        $isOutgoing = $message->sender_id === $pageId;
                        $pageName = $conversation->socialPage->name ?? __('Page');
                        $senderName = $message->sender_name ?: ($isOutgoing ? $pageName : $conversation->display_name);
                        $receiverName = $message->receiver_name ?: ($isOutgoing ? $conversation->display_name : $pageName);
                        $templatePayload = $message->templatePayload();
                        $tapped = $message->tappedAction();
                    @endphp

                    <div class="flex {{ $isOutgoing ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] sm:max-w-[70%]">
                            <div class="mb-1 flex items-center gap-2 text-xs text-gray-400 {{ $isOutgoing ? 'justify-end' : '' }}">
                                <span class="font-medium text-gray-500">{{ $senderName }}</span>
                                <span aria-hidden="true">&rarr;</span>
                                <span class="font-medium text-gray-500">{{ $receiverName }}</span>
                                <span>{{ $message->sent_at?->format('M j, Y g:i A') }}</span>
                            </div>

                            @if ($templatePayload)
                                {{-- A template is drawn the way Meta draws it, not as a chat bubble. --}}
                                <div class="flex flex-col {{ $isOutgoing ? 'items-end' : 'items-start' }}">
                                    <x-meta.template :payload="$templatePayload" />
                                    <x-meta.quick-replies :replies="$message->quickReplies()" />
                                </div>
                            @elseif ($message->type === \App\Enums\MessageType::Postback)
                                {{-- A button the person tapped, not something they typed. --}}
                                <div class="inline-flex items-center gap-2 rounded-full border border-[#0084ff] bg-[#0084ff]/5 px-3 py-1.5 text-sm text-[#0084ff]">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.042 21.672 13.684 16.6m0 0-2.51 2.225.569-9.47 5.227 7.917-3.286-.672ZM12 2.25V4.5m5.834.166-1.591 1.591M20.25 10.5H18M7.757 14.743l-1.59 1.59M6 10.5H3.75m4.007-4.243-1.59-1.59" />
                                    </svg>
                                    <span class="font-medium">{{ $message->body ?: __('Tapped a button') }}</span>
                                    @if ($tapped['payload'] ?? null)
                                        <code class="rounded bg-white px-1.5 py-0.5 text-[11px] text-gray-500">{{ $tapped['payload'] }}</code>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-2xl px-4 py-2.5 text-sm shadow-sm {{ $isOutgoing ? 'rounded-br-sm bg-gray-900 text-white' : 'rounded-bl-sm bg-gray-100 text-gray-900' }}">
                                    @if ($message->body)
                                        <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
                                    @endif

                                    @if ($message->attachments->isNotEmpty())
                                        <div class="mt-2 flex flex-col gap-2">
                                            @foreach ($message->attachments as $attachment)
                                                @if ($attachment->type === \App\Enums\AttachmentType::Image)
                                                    <a href="{{ $attachment->url() }}" target="_blank" rel="noopener">
                                                        <img src="{{ $attachment->url() }}"
                                                             alt="{{ __('Image attachment') }}"
                                                             class="max-h-64 w-full rounded-lg object-cover">
                                                    </a>
                                                @elseif ($attachment->type === \App\Enums\AttachmentType::Video)
                                                    <video src="{{ $attachment->url() }}" controls class="max-h-64 w-full rounded-lg"></video>
                                                @elseif ($attachment->type === \App\Enums\AttachmentType::Audio)
                                                    <audio src="{{ $attachment->url() }}" controls class="w-full"></audio>
                                                @else
                                                    <a href="{{ $attachment->url() }}"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="inline-flex items-center gap-2 rounded-lg px-2 py-1 text-xs underline {{ $isOutgoing ? 'text-gray-100' : 'text-gray-700' }}">
                                                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                                        </svg>
                                                        {{ __('Attachment') }}
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($message->hasFailed())
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-600 {{ $isOutgoing ? 'justify-end' : '' }}">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                    </svg>
                                    {{ $message->error_message ?: __('Not delivered') }}
                                </p>
                            @endif

                            @if ($message->reaction)
                                {{-- Messenger hangs the reaction off the bottom edge of the bubble. --}}
                                <div class="-mt-2 flex {{ $isOutgoing ? 'justify-end pr-2' : 'justify-start pl-2' }}">
                                    <span class="inline-flex items-center rounded-full border border-gray-200 bg-white px-1.5 py-0.5 text-sm shadow-sm"
                                          title="{{ __('Reacted with :reaction', ['reaction' => $message->reaction]) }}">
                                        {{ $message->reaction }}
                                    </span>
                                </div>
                            @endif

                            @if ($message->quickReplies() && ! $templatePayload)
                                <x-meta.quick-replies :replies="$message->quickReplies()" />
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-12 text-center text-sm text-gray-500">{{ __('This conversation has no messages yet.') }}</p>
                @endforelse
            </div>
        </div>

        @include('meta.messages.partials.composer')
    </div>
</x-app-layout>
