<?php

namespace App\Planification\Application\Message;

use App\Planification\Application\Service\TacheRunner;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ExecuterTacheHandler
{
    public function __construct(private readonly TacheRunner $runner)
    {
    }

    public function __invoke(ExecuterTache $message): void
    {
        $this->runner->lancer($message->code);
    }
}
