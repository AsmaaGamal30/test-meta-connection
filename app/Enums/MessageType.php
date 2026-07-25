<?php

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case File = 'file';
    case Mixed = 'mixed';       // text + attachments together

    case Template = 'template';
    case Postback = 'postback';    // a template button or quick reply the person tapped
    case Unsupported = 'unsupported';
}
