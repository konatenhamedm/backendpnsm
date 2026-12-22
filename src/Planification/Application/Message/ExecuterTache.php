<?php

namespace App\Planification\Application\Message;

final readonly class ExecuterTache
{
    public function __construct(public string $code)
    {
    }
}
