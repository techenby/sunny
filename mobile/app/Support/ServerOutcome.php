<?php

namespace App\Support;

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
