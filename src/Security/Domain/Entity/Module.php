<?php

namespace App\Security\Domain\Entity;

use App\Security\Domain\Enum\ModuleCode;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'module')]
class Module
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10, unique: true, enumType: ModuleCode::class)]
    private ModuleCode $code;

    #[ORM\Column(length: 120)]
    private string $nom;

    #[ORM\Column]
    private int $ordre;

    public function __construct(ModuleCode $code, int $ordre)
    {
        $this->code = $code;
        $this->nom = $code->label();
        $this->ordre = $ordre;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ModuleCode
    {
        return $this->code;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getOrdre(): int
    {
        return $this->ordre;
    }
}
