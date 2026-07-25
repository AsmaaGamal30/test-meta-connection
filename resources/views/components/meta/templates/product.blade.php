@props(['payload'])

{{--
    Meta renders product cards from the catalog itself — only the retailer IDs
    travel in the payload — so the thread shows which products were sent.
--}}

<div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2">
    @foreach ($payload['elements'] ?? [] as $element)
        <div class="w-44 shrink-0 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex aspect-square w-full items-center justify-center bg-gray-100 text-gray-400">
                <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12A1.125 1.125 0 0 1 19.75 22H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                </svg>
            </div>

            <div class="px-3 py-2.5">
                <p class="text-[11px] uppercase tracking-wide text-gray-400">{{ __('Catalog product') }}</p>
                <p class="truncate text-sm font-semibold text-gray-900">{{ $element['id'] ?? '' }}</p>
                <p class="mt-1 text-[11px] text-gray-500">{{ __('Title, price and image come from your catalog.') }}</p>
            </div>
        </div>
    @endforeach
</div>
