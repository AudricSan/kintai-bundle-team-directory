<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Tests;

use Illuminate\Support\Facades\DB;
use Kintai\Bundles\TeamDirectory\Annuaire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Confidentialité : qui voit qui, par magasin, et ce que chaque fiche laisse voir. */
final class AnnuaireTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Magasin 1 : Alice (lectrice), Bruno, Chloé. Magasin 2 : Denis, Eva. Alice n'est pas dans le magasin 2.
        $this->magasin(1);
        $this->magasin(2);
        $this->utilisateur(1, 'Alice', email: 'alice@example.test');
        $this->utilisateur(2, 'Bruno', email: 'bruno@example.test');
        $this->utilisateur(3, 'Chloé', email: 'chloe@example.test');
        $this->utilisateur(4, 'Denis', email: 'denis@example.test');
        $this->utilisateur(5, 'Eva', email: 'eva@example.test');
        foreach ([1, 2, 3] as $id) {
            $this->affecter($id, 1);
        }
        foreach ([4, 5] as $id) {
            $this->affecter($id, 2);
        }
    }

    /** @return list<string> */
    private function noms(int $lecteur): array
    {
        return array_map(fn (array $c) => $c['nom'], Annuaire::collegues($lecteur));
    }

    public function test_on_ne_voit_que_les_collegues_d_un_magasin_commun(): void
    {
        $this->assertSame(['Bruno', 'Chloé'], $this->noms(1));
        $this->assertSame(['Eva'], $this->noms(4));
    }

    public function test_le_lecteur_n_est_pas_dans_sa_propre_liste(): void
    {
        $this->assertNotContains('Alice', $this->noms(1));
    }

    public function test_un_membre_de_deux_magasins_voit_les_deux_equipes(): void
    {
        $this->affecter(1, 2);

        $this->assertSame(['Bruno', 'Chloé', 'Denis', 'Eva'], $this->noms(1));
    }

    public function test_les_magasins_affiches_sont_ceux_du_perimetre_du_lecteur_seulement(): void
    {
        // Bruno est aussi au magasin 2 : Alice ne doit pas apprendre qu'il y travaille.
        $this->affecter(2, 2);

        $bruno = Annuaire::collegues(1)[0];

        $this->assertSame('Bruno', $bruno['nom']);
        $this->assertSame(['Magasin 1'], $bruno['magasins']);
    }

    public function test_un_compte_inactif_n_apparait_pas(): void
    {
        $this->utilisateur(6, 'Fred', actif: false);
        $this->affecter(6, 1);

        $this->assertNotContains('Fred', $this->noms(1));
    }

    public function test_une_appartenance_desactivee_ne_donne_plus_acces(): void
    {
        $this->affecter(6, 1, actif: false);
        $this->utilisateur(6, 'Fred');
        $this->assertNotContains('Fred', $this->noms(1));

        // Et le lecteur dont l'appartenance est désactivée ne voit plus personne.
        DB::table('store_user')->where('user_id', 1)->update(['actif' => false]);
        $this->assertSame([], $this->noms(1));
    }

    public function test_un_magasin_supprime_ne_compte_pas(): void
    {
        $this->magasin(3, '2026-01-01 00:00:00');
        $this->utilisateur(6, 'Fred');
        $this->affecter(1, 3);
        $this->affecter(6, 3);

        $this->assertNotContains('Fred', $this->noms(1));
    }

    public function test_une_fiche_masquee_sort_de_l_annuaire(): void
    {
        $this->fiche(2, ['visible' => false]);

        $this->assertSame(['Chloé'], $this->noms(1));
    }

    public function test_sans_fiche_le_collegue_est_visible(): void
    {
        $this->assertContains('Bruno', $this->noms(1));
    }

    public function test_un_non_collegue_est_introuvable(): void
    {
        $this->expectException(NotFoundHttpException::class);
        Annuaire::ouvrir(1, 4);
    }

    public function test_un_inconnu_et_un_non_collegue_donnent_la_meme_reponse(): void
    {
        $messages = [];
        foreach ([4, 999] as $cible) {
            try {
                Annuaire::ouvrir(1, $cible);
                $this->fail('404 attendu');
            } catch (NotFoundHttpException $e) {
                $messages[] = $e->getMessage();
            }
        }

        $this->assertSame($messages[0], $messages[1]);
    }

    public function test_un_compte_inactif_ou_masque_est_introuvable(): void
    {
        $this->utilisateur(6, 'Fred', actif: false);
        $this->affecter(6, 1);
        $this->fiche(3, ['visible' => false]);

        foreach ([6, 3] as $cible) {
            try {
                Annuaire::ouvrir(1, $cible);
                $this->fail("404 attendu pour {$cible}");
            } catch (NotFoundHttpException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_on_peut_toujours_ouvrir_sa_propre_fiche_meme_masquee(): void
    {
        $this->fiche(1, ['visible' => false, 'bio' => 'Ma bio']);

        $this->assertSame('Ma bio', Annuaire::ouvrir(1, 1)['bio']);
    }

    public function test_l_email_n_est_donne_que_si_la_fiche_le_partage(): void
    {
        $this->assertNull(Annuaire::ouvrir(1, 2)['email']);

        $this->fiche(3, ['partager_email' => true]);
        $this->assertSame('chloe@example.test', Annuaire::ouvrir(1, 3)['email']);
    }

    public function test_les_champs_enrichis_sont_renvoyes_pour_un_collegue_visible(): void
    {
        $this->fiche(2, ['bio' => 'Boulanger', 'competences' => 'Caisse', 'langues' => 'fr, ja', 'loisirs' => 'Vélo']);

        $fiche = Annuaire::ouvrir(1, 2);

        $this->assertSame(['Boulanger', 'Caisse', 'fr, ja', 'Vélo'], [$fiche['bio'], $fiche['competences'], $fiche['langues'], $fiche['loisirs']]);
    }

    public function test_users_view_global_elargit_a_toute_l_organisation(): void
    {
        $this->droit(1, 'users.view');

        $this->assertSame(['Bruno', 'Chloé', 'Denis', 'Eva'], $this->noms(1));
        $this->assertSame('Denis', Annuaire::ouvrir(1, 4)['nom']);
    }

    public function test_users_view_limite_a_un_magasin_elargit_a_ce_magasin(): void
    {
        $this->magasin(3);
        $this->utilisateur(6, 'Fred');
        $this->affecter(6, 3);
        $this->droit(1, 'users.view', 2);

        $this->assertSame(['Bruno', 'Chloé', 'Denis', 'Eva'], $this->noms(1));

        $this->expectException(NotFoundHttpException::class);
        Annuaire::ouvrir(1, 6);
    }

    public function test_un_droit_users_view_ne_revele_pas_une_fiche_masquee(): void
    {
        $this->droit(1, 'users.view');
        $this->fiche(4, ['visible' => false]);

        $this->assertNotContains('Denis', $this->noms(1));
    }

    public function test_le_tri_est_alphabetique_insensible_a_la_casse(): void
    {
        $this->utilisateur(6, 'alain');
        $this->affecter(6, 1);

        $this->assertSame(['alain', 'Bruno', 'Chloé'], $this->noms(1));
    }

    public function test_initiales(): void
    {
        $this->assertSame('AD', Annuaire::initiales('Alice Dupont'));
        $this->assertSame('B', Annuaire::initiales('bruno'));
        $this->assertSame('··', Annuaire::initiales('  '));
    }
}
