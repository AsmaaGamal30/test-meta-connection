<?php

namespace App\Enums;

enum AttachmentType: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case File = 'file';

    /**
     * Map Meta's attachment "type" field to our internal enum.
     */
    public static function fromMeta(string $type): self
    {
        return match ($type) {
            'image' => self::Image,
            'video' => self::Video,
            'audio' => self::Audio,
            default => self::File, // "file", "fallback", etc.
        };
    }
}
