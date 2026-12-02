<?php

namespace App\Modules\Messaging\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Offer = 'offer';
    case System = 'system'; // "Offer accepted", "Ad sold" and other notes from FunAsia
}
