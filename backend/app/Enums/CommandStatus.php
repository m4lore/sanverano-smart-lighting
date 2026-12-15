<?php

namespace App\Enums;

enum CommandStatus: string
{
    case Sent = 'sent';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Unconfirmed = 'unconfirmed';
}
