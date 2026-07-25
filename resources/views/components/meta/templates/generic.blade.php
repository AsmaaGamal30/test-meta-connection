@props(['payload'])

{{-- A horizontally scrollable carousel of cards. --}}

@php
    $cards = $payload['elements'] ?? [];
    $isSquare = ($payload['image_aspect_ratio'] ?? null) === 'square';
@endphp

<div class="-mx-1 flex snap-x snap-mandatory gap-2 overflow-x-auto px-1 pb-2">
    @foreach ($cards as $card)
        <div class="w-64 shrink-0 snap-start overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            @if (filled($card['image_url'] ?? null))
                <img src="{{ $card['image_url'] }}"
                     alt="{{ $card['title'] ?? '' }}"
                     class="w-full object-cover {{ $isSquare ? 'aspect-square' : 'aspect-[1.91/1]' }}">
            @endif

            <div class="px-3 py-2.5">
                <p class="truncate text-sm font-semibold text-gray-900">{{ $card['title'] ?? '' }}</p>

                @if (filled($card['subtitle'] ?? null))
                    <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">{{ $card['subtitle'] }}</p>
                @endif
            </div>

            <x-meta.template-buttons :buttons="$card['buttons'] ?? []" />
        </div>
    @endforeach
</div>

@if (($payload['sharable'] ?? false))
    <p class="mt-1 text-[11px] text-gray-400">{{ __('Recipients can forward this message.') }}</p>
@endif
