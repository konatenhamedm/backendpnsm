<?php

namespace App\Organisation\Domain\Entity;

use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\UniteType;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Unité de l'organigramme : direction, service d'appui ou pôle technique.
 */
#[ORM\Entity]
#[ORM\Table(name: 'unite')]
#[ORM\HasLifecycleCallbacks]
class Unite
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $code;

    #[ORM\Column(length: 160)]
    private string $nom;

    #[ORM\Column(length: 20, enumType: UniteType::class)]
    private UniteType $type;

    #[ORM\Column(length: 10, enumType: Site::class)]
    private Site $site;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Agent $responsable = null;

    public function __construct(string $code, string $nom, UniteType $type, Site $site)
    {
        $this->code = mb_strtoupper($code);
        $this->nom = $nom;
        $this->type = $type;
        $this->site = $site;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getType(): UniteType
    {
        return $this->type;
    }

    public function getSite(): Site
    {
        return $this->site;
    }

    public function getResponsable(): ?Agent
    {
        return $this->responsable;
    }

    public function modifier(string $nom, UniteType $type, Site $site, ?Agent $responsable): static
    {
        $this->nom = $nom;
        $this->type = $type;
        $this->site = $site;
        $this->responsable = $responsable;

        return $this;
    }
}
