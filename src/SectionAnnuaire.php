<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory;

use Kintai\Contract\Profil\SectionProfil;

/**
 * Section « annuaire » de la fiche d'un employé (révision 3) : résumé de la visibilité dans l'annuaire et lien vers l'édition.
 * Pour tout utilisateur de la fiche : le contrat n'impose aucune permission, chacun ne voit et n'édite que sa propre fiche.
 */
final class SectionAnnuaire implements SectionProfil
{
    public function cle(): string
    {
        return 'annuaire';
    }

    public function vue(): string
    {
        return 'section-profil';
    }

    public function permission(): ?string
    {
        return null;
    }
}
