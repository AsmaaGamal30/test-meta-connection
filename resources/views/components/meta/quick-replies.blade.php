@props(['replies' => []])

{{-- Tappable chips Meta shows beneath the message. --}}

@if (filled($replies))
    <div class="mt-2 flex flex-wrap justify-end gap-1.5">
        @foreach ($replies as $reply)
            <span class="rounded-full border border-[#0084ff] px-3 py-1 text-xs font-medium text-[#0084ff]">
                {{ $reply['title'] ?? match ($reply['content_type'] ?? '') {
                    'user_email' => __('Send email'),
                    'user_phone_number' => __('Send phone number'),
                    default => __('Reply'),
                } }}
            </span>
        @endforeach
    </div>
@endif
