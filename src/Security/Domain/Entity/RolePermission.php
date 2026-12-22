<?php

namespace App\Security\Domain\Entity;

use App\Security\Domain\Enum\PermissionAction;
use Doctrine\ORM\Mapping as ORM;

/**
 * Case de la matrice rôle × module : les actions permises en temps normal
 * et celles qui ne le sont que pendant un intérim déclaré (lettres suivies de « * »).
 */
#[ORM\Entity]
#[ORM\Table(name: 'role_permission')]
#[ORM\UniqueConstraint(name: 'uniq_role_module', columns: ['role_id', 'module_id'])]
class RolePermission
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Role $role;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Module $module;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $actions = [];

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $actionsInterim = [];

    /**
     * @param list<PermissionAction> $actions
     * @param list<PermissionAction> $actionsInterim
     */
    public function __construct(Role $role, Module $module, array $actions = [], array $actionsInterim = [])
    {
        $this->role = $role;
        $this->module = $module;
        $this->definir($actions, $actionsInterim);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getModule(): Module
    {
        return $this->module;
    }

    /**
     * @param list<PermissionAction> $actions
     * @param list<PermissionAction> $actionsInterim
     */
    public function definir(array $actions, array $actionsInterim = []): static
    {
        $this->actions = self::valeurs($actions);
        $this->actionsInterim = self::valeurs($actionsInterim);

        return $this;
    }

    /**
     * @return list<PermissionAction>
     */
    public function getActions(): array
    {
        return array_map(PermissionAction::from(...), $this->actions);
    }

    /**
     * @return list<PermissionAction>
     */
    public function getActionsInterim(): array
    {
        return array_map(PermissionAction::from(...), $this->actionsInterim);
    }

    public function autorise(PermissionAction $action, bool $interimDeclare): bool
    {
        return \in_array($action->value, $this->actions, true)
            || ($interimDeclare && \in_array($action->value, $this->actionsInterim, true));
    }

    /**
     * @param list<PermissionAction> $actions
     *
     * @return list<string>
     */
    private static function valeurs(array $actions): array
    {
        return array_values(array_unique(array_map(static fn (PermissionAction $a) => $a->value, $actions)));
    }
}
