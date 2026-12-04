<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory;

use Kintai\Contract\Bundle;
use Kintai\Contract\Navigation;
use Kintai\Contract\Profil\SectionProfil;

/**
 * Bundle officiel « annuaire de l'équipe » (révision 3 du contrat) : fiche enrichie de chaque employé (bio, compétences,
 * langues, loisirs) et annuaire des collègues par magasin. Libre-service : aucune permission propre ; le périmètre se décide
 * par magasin (voir `Annuaire`). Il possède sa table `team_directory_fiches` et lit `users`, `stores`, `store_user` et les rôles
 * du noyau par requêtes. La photo est celle du noyau (avatar) : le bundle n'en stocke ni n'en sert aucune.
 */
final class TeamDirectoryBundle extends Bundle
{
    public function routes(): string
    {
        return 'routes.php';
    }

    public function vues(): string
    {
        return 'resources/views';
    }

    public function langues(): string
    {
        return 'lang';
    }

    public function migrations(): string
    {
        return 'database/migrations';
    }

    /** @return list<Navigation> */
    public function navigation(): array
    {
        return [new Navigation('team_directory.nav', 'index', null, 40)];
    }

    /** @return list<SectionProfil> */
    public function sectionsProfil(): array
    {
        return [new SectionAnnuaire];
    }
}
