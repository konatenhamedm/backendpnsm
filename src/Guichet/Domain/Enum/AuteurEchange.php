<?php

namespace App\Guichet\Domain\Enum;

enum AuteurEchange: string
{
    case PUBLIC = 'PUBLIC';
    case AGENT = 'AGENT';
}
