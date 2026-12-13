<?php

namespace App\Enums;

enum CommandStatus: string
{
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Unconfirmed = 'unconfirmed';
}
