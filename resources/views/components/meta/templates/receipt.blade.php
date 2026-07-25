@props(['payload'])

{{-- An order confirmation, laid out the way Messenger stacks a receipt. --}}

@php
    $currency = $payload['currency'] ?? 'USD';
    $summary = $payload['summary'] ?? [];
    $address = $payload['address'] ?? null;

    $money = fn ($amount): string => number_format((float) $amount, 2).' '.$currency;
@endphp

<div class="w-full max-w-xs overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="border-b border-gray-200 px-4 py-3">
        <p class="text-sm font-semibold text-gray-900">
            {{ $payload['merchant_name'] ?? __('Receipt') }}
        </p>
        <p class="mt-0.5 text-xs text-gray-500">
            {{ __('Hi :name, thanks for your order.', ['name' => $payload['recipient_name'] ?? '']) }}
        </p>
        <p class="mt-1 text-xs text-gray-400">
            {{ __('Order #:number', ['number' => $payload['order_number'] ?? '']) }}
        </p>
    </div>

    @if (filled($payload['elements'] ?? []))
        <div class="divide-y divide-gray-100">
            @foreach ($payload['elements'] as $element)
                <div class="flex items-start gap-3 px-4 py-3">
                    @if (filled($element['image_url'] ?? null))
                        <img src="{{ $element['image_url'] }}"
                             alt="{{ $element['title'] ?? '' }}"
                             class="size-11 shrink-0 rounded-lg object-cover">
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-gray-900">{{ $element['title'] ?? '' }}</p>

                        @if (filled($element['subtitle'] ?? null))
                            <p class="truncate text-xs text-gray-500">{{ $element['subtitle'] }}</p>
                        @endif

                        @if (isset($element['quantity']))
                            <p class="text-xs text-gray-400">{{ __('Qty :count', ['count' => $element['quantity']]) }}</p>
                        @endif
                    </div>

                    <p class="shrink-0 text-sm font-medium text-gray-900">
                        {{ number_format((float) ($element['price'] ?? 0), 2) }}
                        {{ $element['currency'] ?? $currency }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif

    <div class="space-y-1 border-t border-gray-200 px-4 py-3 text-xs">
        @if (isset($summary['subtotal']))
            <div class="flex justify-between text-gray-500">
                <span>{{ __('Subtotal') }}</span>
                <span>{{ $money($summary['subtotal']) }}</span>
            </div>
        @endif

        @if (isset($summary['shipping_cost']))
            <div class="flex justify-between text-gray-500">
                <span>{{ __('Shipping') }}</span>
                <span>{{ $money($summary['shipping_cost']) }}</span>
            </div>
        @endif

        @if (isset($summary['total_tax']))
            <div class="flex justify-between text-gray-500">
                <span>{{ __('Tax') }}</span>
                <span>{{ $money($summary['total_tax']) }}</span>
            </div>
        @endif

        @foreach ($payload['adjustments'] ?? [] as $adjustment)
            <div class="flex justify-between text-emerald-600">
                <span>{{ $adjustment['name'] ?? '' }}</span>
                <span>-{{ $money($adjustment['amount'] ?? 0) }}</span>
            </div>
        @endforeach

        <div class="flex justify-between border-t border-gray-100 pt-1.5 text-sm font-semibold text-gray-900">
            <span>{{ __('Total') }}</span>
            <span>{{ $money($summary['total_cost'] ?? 0) }}</span>
        </div>
    </div>

    @if (filled($payload['payment_method'] ?? null) || $address)
        <div class="space-y-2 border-t border-gray-200 px-4 py-3 text-xs text-gray-500">
            @if (filled($payload['payment_method'] ?? null))
                <div>
                    <p class="font-medium text-gray-700">{{ __('Payment') }}</p>
                    <p>{{ $payload['payment_method'] }}</p>
                </div>
            @endif

            @if ($address)
                <div>
                    <p class="font-medium text-gray-700">{{ __('Ship to') }}</p>
                    <p>
                        {{ $address['street_1'] ?? '' }}{{ filled($address['street_2'] ?? null) ? ', '.$address['street_2'] : '' }}<br>
                        {{ $address['city'] ?? '' }}, {{ $address['state'] ?? '' }} {{ $address['postal_code'] ?? '' }}<br>
                        {{ $address['country'] ?? '' }}
                    </p>
                </div>
            @endif
        </div>
    @endif

    @if (filled($payload['order_url'] ?? null))
        <x-meta.template-buttons :buttons="[['type' => 'web_url', 'title' => __('View order'), 'url' => $payload['order_url']]]" />
    @endif
</div>
