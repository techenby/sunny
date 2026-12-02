<?php

namespace App\Http\Integrations\Sunny;

enum ServerOutcome
{
    case Ok;
    case Offline;
    case Unsent;
    case Redirected;
    case Locked;
    case Refused;
    case Unconfirmed;
}
