{{-- One rendered template, framed as an outgoing bubble in a phone-like frame. --}}

<div class="rounded-xl bg-gray-50 p-4">
    <div class="flex flex-col items-end">
        <x-meta.template :payload="$payload['attachment']['payload']" />
        <x-meta.quick-replies :replies="$payload['quick_replies'] ?? []" />
    </div>
</div>
