<?php

namespace App\Enums;

enum AiRequestStatus: string
{
    /** Its worst-case cost is reserved. It stays this way if the app stops before an answer comes. */
    case Reserved = 'reserved';
    case Completed = 'completed';
    /** No answer, or one that was cut off or refused. */
    case Failed = 'failed';
}
