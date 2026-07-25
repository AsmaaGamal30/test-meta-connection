@props(['payload'])

{{--
    A rating prompt. Meta collects the answers on the messaging_feedback
    webhook, so the questions below are shown for reference rather than as a
    form the agent can fill in.
--}}

@php
    $questions = $payload['feedback_screens'][0]['questions'] ?? [];

    $scale = fn (string $type): string => match ($type) {
        'nps' => __('0 – 10'),
        'ces' => __('1 – 7'),
        default => __('1 – 5'),
    };
@endphp

<div class="w-full max-w-xs overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="px-4 py-3">
        <p class="text-sm font-semibold text-gray-900">{{ $payload['title'] ?? '' }}</p>
        <p class="mt-0.5 text-xs text-gray-500">{{ $payload['subtitle'] ?? '' }}</p>
    </div>

    @if (filled($questions))
        <div class="space-y-2 border-t border-gray-100 px-4 py-3">
            @foreach ($questions as $question)
                <div>
                    <p class="text-xs font-medium text-gray-700">{{ $question['title'] ?? '' }}</p>
                    <p class="text-[11px] uppercase tracking-wide text-gray-400">
                        {{ strtoupper($question['type'] ?? 'csat') }} · {{ $scale($question['type'] ?? 'csat') }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif

    <x-meta.template-buttons :buttons="[['type' => 'postback', 'title' => $payload['button_title'] ?? __('Rate us')]]" />

    @if (isset($payload['expires_in_days']))
        <p class="border-t border-gray-100 px-4 py-2 text-[11px] text-gray-400">
            {{ __('Answerable for :days day(s).', ['days' => $payload['expires_in_days']]) }}
        </p>
    @endif
</div>
