<?php

namespace App\Modules\Trust\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';   // action taken
    case Dismissed = 'dismissed'; // no action needed
}
