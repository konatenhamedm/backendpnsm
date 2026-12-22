<?php

namespace App\Security\Domain\Entity;

use App\Security\Domain\Enum\Perimetre;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'role')]
#[ORM\HasLifecycleCallbacks]
class Role
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true, enumType: RoleCode::class)]
    private RoleCode $code;

    #[ORM\Column(length: 120)]
    private string $nom;

    #[ORM\Column(length: 30, enumType: Perimetre::class)]
    private Perimetre $perimetre;

    public function __construct(RoleCode $code)
    {
        $this->code = $code;
        $this->nom = $code->label();
        $this->perimetre = $code->perimetre();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): RoleCode
    {
        return $this->code;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPerimetre(): Perimetre
    {
        return $this->perimetre;
    }

    public function setPerimetre(Perimetre $perimetre): static
    {
        $this->perimetre = $perimetre;

        return $this;
    }
}
