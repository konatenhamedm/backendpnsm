<?php

namespace App\Organisation\Application\UseCase\Unite;

use App\Organisation\Application\DTO\Unite\UniteResponse;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;

class ListUnitesUseCase
{
    public function __construct(private readonly UniteRepositoryInterface $unites)
    {
    }

    /**
     * @return list<UniteResponse>
     */
    public function execute(): array
    {
        return array_map(UniteResponse::from(...), $this->unites->findAllOrdered());
    }
}
