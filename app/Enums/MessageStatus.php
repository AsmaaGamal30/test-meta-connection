<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Sent => __('Sent'),
            self::Failed => __('Failed'),
        };
    }
}
