@props(['payload'])

{{-- A block of text with up to three buttons under it. --}}

<div class="w-full max-w-xs overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <p class="whitespace-pre-line px-4 py-3 text-sm text-gray-900">{{ $payload['text'] ?? '' }}</p>

    <x-meta.template-buttons :buttons="$payload['buttons'] ?? []" />
</div>
