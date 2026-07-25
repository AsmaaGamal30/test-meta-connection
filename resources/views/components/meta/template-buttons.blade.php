@props(['buttons' => []])

{{-- Meta stacks buttons under a template, divided by hairlines, centred and blue. --}}

@if (filled($buttons))
    <div class="divide-y divide-gray-200 border-t border-gray-200">
        @foreach ($buttons as $button)
            @php
                $label = $button['title'] ?? match ($button['type'] ?? '') {
                    'account_link' => __('Log in'),
                    'account_unlink' => __('Log out'),
                    default => __('Button'),
                };

                $icon = match ($button['type'] ?? 'web_url') {
                    'web_url' => 'link',
                    'phone_number' => 'phone',
                    'postback' => 'bolt',
                    default => null,
                };
            @endphp

            <p class="flex items-center justify-center gap-1.5 px-3 py-2.5 text-center text-sm font-medium text-[#0084ff]">
                @if ($icon === 'link')
                    <svg class="size-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757" />
                    </svg>
                @elseif ($icon === 'phone')
                    <svg class="size-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                    </svg>
                @endif

                {{ $label }}
            </p>
        @endforeach
    </div>
@endif
