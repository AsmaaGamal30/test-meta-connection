<?php

namespace App\Http\Requests;

use App\Enums\SocialPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SendMessageRequest extends FormRequest
{
    /**
     * Ownership of the conversation is enforced by the controller, which has
     * the route model to check against.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required_without:attachment', 'nullable', 'string', 'max:'.$this->textLimit()],
            // Meta delivers text and media as separate messages, so a send
            // carries one or the other.
            'attachment' => [
                'required_without:body',
                'prohibits:body',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,gif,webp,mp4,mov,mp3,ogg,wav,m4a,pdf,doc,docx,xls,xlsx,csv,txt,zip',
                'max:25600',
            ],
            'reply_to_mid' => ['nullable', 'string'],
        ];
    }

    /**
     * Meta caps images lower than the other media types.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('attachment');

                if ($file && str_starts_with((string) $file->getMimeType(), 'image/') && $file->getSize() > 8 * 1024 * 1024) {
                    $validator->errors()->add('attachment', __('Images may not be larger than 8MB.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachment.prohibits' => __('Send text and media as separate messages — Meta delivers them separately anyway.'),
            'attachment.max' => __('Attachments may not be larger than 25MB.'),
        ];
    }

    /**
     * Instagram caps message text lower than Messenger does.
     */
    private function textLimit(): int
    {
        $conversation = $this->route('conversation');

        return $conversation?->platform === SocialPlatform::Instagram ? 1000 : 2000;
    }
}
