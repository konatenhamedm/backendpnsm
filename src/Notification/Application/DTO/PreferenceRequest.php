<?php

namespace App\Notification\Application\DTO;

use App\Notification\Domain\Enum\ModeNotification;

final readonly class PreferenceRequest
{
    public function __construct(public ModeNotification $mode = ModeNotification::IMMEDIAT)
    {
    }
}
