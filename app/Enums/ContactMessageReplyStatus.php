<?php

namespace App\Enums;

enum ContactMessageReplyStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
