<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Kintai\Bundles\TeamDirectory\Fiches;

final class FichesTest extends TestCase
{
    public function test_sans_ligne_la_fiche_est_vide_visible_et_sans_partage(): void
    {
        $fiche = Fiches::pour(7);

        $this->assertSame(['bio' => '', 'competences' => '', 'langues' => '', 'loisirs' => '', 'visible' => true, 'partager_email' => false], $fiche);
    }

    public function test_enregistrer_cree_puis_met_a_jour_la_meme_ligne(): void
    {
        Fiches::enregistrer(7, ['bio' => 'Bonjour', 'competences' => 'Caisse', 'langues' => 'fr', 'loisirs' => 'Vélo', 'visible' => true, 'partager_email' => true]);
        Fiches::enregistrer(7, ['bio' => 'Salut', 'competences' => '', 'langues' => 'fr, en', 'loisirs' => '', 'visible' => false, 'partager_email' => false]);

        $this->assertSame(1, DB::table('team_directory_fiches')->count());
        $fiche = Fiches::pour(7);
        $this->assertSame('Salut', $fiche['bio']);
        $this->assertSame('fr, en', $fiche['langues']);
        $this->assertFalse($fiche['visible']);
        $this->assertFalse($fiche['partager_email']);
    }

    public function test_les_textes_sont_nettoyes_des_espaces_de_bord(): void
    {
        Fiches::enregistrer(7, ['bio' => "  Salut \n", 'competences' => '', 'langues' => '', 'loisirs' => '', 'visible' => true, 'partager_email' => false]);

        $this->assertSame('Salut', Fiches::pour(7)['bio']);
    }

    public function test_les_limites_de_longueur_sont_imposees(): void
    {
        foreach (['bio' => 1001, 'competences' => 501, 'langues' => 256, 'loisirs' => 256] as $champ => $longueur) {
            try {
                Fiches::enregistrer(7, [$champ => str_repeat('a', $longueur)]);
                $this->fail("Limite de {$champ} non imposée.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($champ, $e->errors());
            }
        }

        $this->assertSame(0, DB::table('team_directory_fiches')->count());
    }

    public function test_les_limites_exactes_sont_acceptees(): void
    {
        Fiches::enregistrer(7, ['bio' => str_repeat('é', 1000), 'langues' => str_repeat('a', 255)]);

        $this->assertSame(1000, mb_strlen(Fiches::pour(7)['bio']));
    }

    public function test_un_champ_absent_garde_sa_valeur_precedente_seulement_pour_les_champs_fournis(): void
    {
        Fiches::enregistrer(7, ['bio' => 'Bio', 'visible' => false]);
        Fiches::enregistrer(7, ['loisirs' => 'Vélo']);

        $fiche = Fiches::pour(7);
        $this->assertSame('Bio', $fiche['bio']);
        $this->assertSame('Vélo', $fiche['loisirs']);
        $this->assertFalse($fiche['visible']);
    }

    public function test_une_cle_inconnue_est_ignoree(): void
    {
        Fiches::enregistrer(7, ['bio' => 'x', 'user_id' => 99, 'id' => 55]);

        $this->assertSame(0, DB::table('team_directory_fiches')->where('user_id', 99)->count());
        $this->assertSame(1, DB::table('team_directory_fiches')->where('user_id', 7)->count());
    }
}
