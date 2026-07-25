@props(['payload'])

{{--
    Draws a template the way Messenger and Instagram draw it.

    The payload is Meta's own template payload, so the same component renders a
    message already in the thread and a preview of one about to be sent.
--}}

@php
    $templateType = $payload['template_type'] ?? null;
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @switch($templateType)
        @case('generic')
            <x-meta.templates.generic :payload="$payload" />
            @break

        @case('button')
            <x-meta.templates.button :payload="$payload" />
            @break

        @case('media')
            <x-meta.templates.media :payload="$payload" />
            @break

        @case('receipt')
            <x-meta.templates.receipt :payload="$payload" />
            @break

        @case('product')
            <x-meta.templates.product :payload="$payload" />
            @break

        @case('customer_feedback')
            <x-meta.templates.customer-feedback :payload="$payload" />
            @break

        @default
            <p class="rounded-2xl bg-gray-100 px-4 py-2.5 text-sm text-gray-500">
                {{ __('Unsupported template') }}
            </p>
    @endswitch
</div>
