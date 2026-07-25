@props(['payload'])

{{-- An image or video shown full-bleed with buttons beneath it. --}}

@php
    $element = $payload['elements'][0] ?? [];
    $isVideo = ($element['media_type'] ?? 'image') === 'video';
    $source = $element['url'] ?? null;
@endphp

<div class="w-full max-w-xs overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    @if ($source && ! $isVideo)
        <img src="{{ $source }}" alt="{{ __('Media attachment') }}" class="aspect-[1.91/1] w-full object-cover">
    @elseif ($source)
        <video src="{{ $source }}" controls class="w-full"></video>
    @else
        {{-- Media referenced by attachment ID lives on Meta's side; there is
             nothing local to draw, so show what will be sent instead. --}}
        <div class="flex aspect-[1.91/1] w-full flex-col items-center justify-center gap-1 bg-gray-100 text-gray-500">
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                @if ($isVideo)
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 6.75h.008v.008H18V6.75Z" />
                @endif
            </svg>
            <p class="text-xs">
                {{ $isVideo ? __('Video from attachment :id', ['id' => $element['attachment_id'] ?? '—']) : __('Image from attachment :id', ['id' => $element['attachment_id'] ?? '—']) }}
            </p>
        </div>
    @endif

    <x-meta.template-buttons :buttons="$element['buttons'] ?? []" />
</div>
