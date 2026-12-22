<?php

namespace App\Security\Application\DTO\Permission;

use App\Security\Domain\Entity\Role;

final readonly class RoleResponse
{
    public function __construct(public string $code, public string $nom, public string $perimetre)
    {
    }

    public static function from(Role $role): self
    {
        return new self($role->getCode()->value, $role->getNom(), $role->getPerimetre()->value);
    }
}
