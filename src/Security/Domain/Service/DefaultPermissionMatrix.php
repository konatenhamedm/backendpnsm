<?php

namespace App\Security\Domain\Service;

use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;

/**
 * Matrice rôle × module × action par défaut, à valider par le programme.
 *
 * Notation : lettres séparées par une virgule ; « * » = accordée seulement pendant un intérim déclaré.
 * Les colonnes DIRECTEUR à RESP_POLE reprennent la matrice présentée en maquette ;
 * ADM, PIL, RESP_PROJET, AGENT et STAGIAIRE sont des propositions déduites des profils.
 */
final class DefaultPermissionMatrix
{
    private const MATRICE = [
        'DIRECTEUR' => ['M1' => 'L,I', 'M2' => 'L,V', 'M3' => 'L,I,V,S', 'M4' => 'L,V,S', 'M5' => 'L,V', 'M6' => 'L,C,V', 'M7' => 'L,V', 'M8' => 'L', 'M9' => 'L', 'M10' => 'L,V,S', 'M11' => 'L', 'PIL' => 'L', 'ADM' => 'L'],
        'ADJOINT' => ['M1' => 'L', 'M2' => 'L', 'M3' => 'L,I,V,S*', 'M4' => 'L,V*,S*', 'M5' => 'L', 'M6' => 'L,C', 'M7' => 'L,V*', 'M8' => 'L', 'M9' => 'L', 'M10' => 'L', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'ADMIN' => ['M1' => 'L,P', 'M2' => 'L,P', 'M3' => 'L,P', 'M4' => 'L,P', 'M5' => 'L,P', 'M6' => 'L,P', 'M7' => 'L,P', 'M8' => 'L,P', 'M9' => 'L,P', 'M10' => 'L,P', 'M11' => 'L,P', 'PIL' => 'L', 'ADM' => 'L,C,P'],
        'CONTROLEUR' => ['M1' => 'L', 'M2' => 'L', 'M3' => 'L', 'M4' => 'L', 'M5' => 'L', 'M6' => 'L', 'M7' => 'L,V', 'M8' => 'L', 'M9' => 'L', 'M10' => 'L', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'SECR_CENTRAL' => ['M1' => 'L,T,I', 'M2' => 'C,V', 'M3' => 'C,I,T', 'M4' => 'L,C', 'M5' => 'L,V', 'M6' => 'C', 'M7' => 'L', 'M8' => 'L', 'M9' => 'C,V', 'M10' => 'C', 'M11' => 'L', 'PIL' => 'L', 'ADM' => 'L,C'],
        'SECR_ACCUEIL' => ['M1' => 'L', 'M2' => 'L,C', 'M3' => 'C', 'M4' => '', 'M5' => '', 'M6' => '', 'M7' => '', 'M8' => '', 'M9' => '', 'M10' => '', 'M11' => '', 'PIL' => 'L', 'ADM' => ''],
        'SUIVI_EVAL' => ['M1' => 'L', 'M2' => '', 'M3' => '', 'M4' => 'L', 'M5' => 'L', 'M6' => 'C', 'M7' => 'L,C,T', 'M8' => 'L', 'M9' => '', 'M10' => 'C', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'RH' => ['M1' => '', 'M2' => '', 'M3' => '', 'M4' => 'L', 'M5' => 'L,V', 'M6' => '', 'M7' => '', 'M8' => '', 'M9' => 'L,C,V', 'M10' => '', 'M11' => '', 'PIL' => 'L', 'ADM' => 'L,C'],
        'DAF' => ['M1' => '', 'M2' => '', 'M3' => '', 'M4' => 'L', 'M5' => '', 'M6' => '', 'M7' => '', 'M8' => '', 'M9' => 'L,C', 'M10' => '', 'M11' => '', 'PIL' => 'L', 'ADM' => ''],
        'ARCHIVISTE' => ['M1' => 'A', 'M2' => '', 'M3' => 'A', 'M4' => 'A', 'M5' => '', 'M6' => 'A', 'M7' => 'L,A', 'M8' => 'A', 'M9' => 'A', 'M10' => 'A', 'M11' => 'C,A,P', 'PIL' => 'L', 'ADM' => ''],
        'RESP_POLE' => ['M1' => 'T', 'M2' => 'L', 'M3' => 'L,T,I,V', 'M4' => 'L,C,V', 'M5' => 'L,V', 'M6' => 'C', 'M7' => 'L,C,V', 'M8' => 'C,V', 'M9' => 'L', 'M10' => 'C', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'RESP_PROJET' => ['M1' => 'L', 'M2' => 'L', 'M3' => 'L', 'M4' => 'L,C', 'M5' => 'L', 'M6' => 'L', 'M7' => 'L,C', 'M8' => 'C,T', 'M9' => '', 'M10' => 'L', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'AGENT' => ['M1' => 'L,T', 'M2' => 'L', 'M3' => 'L,T', 'M4' => 'L,C', 'M5' => 'L,C', 'M6' => 'L', 'M7' => 'L,C', 'M8' => 'L,C', 'M9' => 'L', 'M10' => 'L', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
        'STAGIAIRE' => ['M1' => 'L', 'M2' => 'L', 'M3' => 'L', 'M4' => 'L', 'M5' => 'L,C', 'M6' => 'L', 'M7' => 'L,C', 'M8' => 'L', 'M9' => '', 'M10' => 'L', 'M11' => 'L', 'PIL' => 'L', 'ADM' => ''],
    ];

    /**
     * @return array{actions: list<PermissionAction>, interim: list<PermissionAction>}
     */
    public static function pour(RoleCode $role, ModuleCode $module): array
    {
        $actions = [];
        $interim = [];
        foreach (array_filter(explode(',', self::MATRICE[$role->value][$module->value] ?? '')) as $notation) {
            $action = PermissionAction::from(rtrim($notation, '*'));
            if (str_ends_with($notation, '*')) {
                $interim[] = $action;
            } else {
                $actions[] = $action;
            }
        }

        return ['actions' => $actions, 'interim' => $interim];
    }
}
