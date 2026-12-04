<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Tests;

use Kintai\Bundles\TeamDirectory\SectionAnnuaire;
use Kintai\Bundles\TeamDirectory\TeamDirectoryBundle;
use Kintai\Contract\Manifest;
use Kintai\Contract\Navigation;
use Kintai\Contract\Profil\SectionProfil;
use PHPUnit\Framework\TestCase as BaseTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Le bundle respecte le contrat : manifeste valide, rien de l'application importé, langues alignées, déclarations conformes. */
final class BundleTest extends BaseTestCase
{
    private const RACINE = __DIR__.'/..';

    public function test_le_manifeste_est_valide_et_compatible(): void
    {
        $manifest = Manifest::fromFile(self::RACINE.'/bundle.json');

        $this->assertSame('team-directory', $manifest->slug);
        $this->assertSame('officiel', $manifest->confiance);
        $this->assertSame(1, $manifest->contrat);
        $this->assertSame(6, $manifest->contratRevision, 'le bundle utilise DroitsMagasin (révision 6)');
        $this->assertSame(TeamDirectoryBundle::class, $manifest->classe);
        $this->assertNull($manifest->compatibleAvec('0.0.1'));
    }

    public function test_les_declarations(): void
    {
        $bundle = new TeamDirectoryBundle;

        $this->assertSame('routes.php', $bundle->routes());
        $this->assertSame('resources/views', $bundle->vues());
        $this->assertSame('lang', $bundle->langues());
        $this->assertSame('database/migrations', $bundle->migrations());
        $this->assertSame([], $bundle->permissions(), 'libre-service : aucune permission propre, le périmètre se décide par magasin');
        $this->assertSame([], $bundle->typesNotification());

        $navigation = $bundle->navigation();
        $this->assertCount(1, $navigation);
        $this->assertContainsOnlyInstancesOf(Navigation::class, $navigation);
        $this->assertNull($navigation[0]->permission);
    }

    public function test_la_section_de_profil_est_declaree_sans_permission(): void
    {
        $sections = (new TeamDirectoryBundle)->sectionsProfil();

        $this->assertCount(1, $sections);
        $this->assertInstanceOf(SectionProfil::class, $sections[0]);
        $this->assertInstanceOf(SectionAnnuaire::class, $sections[0]);
        $this->assertSame('annuaire', $sections[0]->cle());
        $this->assertSame('section-profil', $sections[0]->vue());
        $this->assertNull($sections[0]->permission());
        $this->assertFileExists(self::RACINE.'/resources/views/'.$sections[0]->vue().'.blade.php');
    }

    /** @return list<string> */
    private function fichiers(): array
    {
        $fichiers = [self::RACINE.'/routes.php', ...glob(self::RACINE.'/database/migrations/*.php') ?: [], ...glob(self::RACINE.'/resources/views/*.blade.php') ?: []];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::RACINE.'/src')) as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === 'php') {
                $fichiers[] = $fichier->getPathname();
            }
        }

        return $fichiers;
    }

    public function test_aucun_import_de_l_application_ni_de_boost(): void
    {
        foreach ($this->fichiers() as $fichier) {
            $this->assertDoesNotMatchRegularExpression('/\\\\?App\\\\|laravel\/boost/', (string) file_get_contents($fichier), basename($fichier));
        }
        $this->assertStringNotContainsString('boost', (string) file_get_contents(self::RACINE.'/composer.json'));
    }

    public function test_les_vues_respectent_la_csp_et_echappent_les_textes(): void
    {
        foreach (glob(self::RACINE.'/resources/views/*.blade.php') ?: [] as $vue) {
            $source = (string) file_get_contents($vue);
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $source, basename($vue));
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $source, basename($vue));
            $this->assertStringNotContainsString('{!!', $source, basename($vue).' : aucun texte libre sans échappement');
            $this->assertStringNotContainsString('<script', $source, basename($vue));
        }
    }

    public function test_les_langues_ont_les_memes_cles(): void
    {
        $fr = json_decode((string) file_get_contents(self::RACINE.'/lang/fr.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($fr);

        foreach (['en', 'ja'] as $code) {
            $autre = json_decode((string) file_get_contents(self::RACINE."/lang/{$code}.json"), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(array_keys($fr), array_keys($autre), "clés de {$code}");
            foreach ($autre as $cle => $texte) {
                $this->assertNotSame('', trim((string) $texte), "{$code}:{$cle}");
            }
        }
    }

    public function test_toute_cle_de_langue_utilisee_existe(): void
    {
        $fr = json_decode((string) file_get_contents(self::RACINE.'/lang/fr.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($this->fichiers() as $fichier) {
            preg_match_all("/__\('(team_directory\.[a-z_]+)'/", (string) file_get_contents($fichier), $trouvees);
            foreach ($trouvees[1] as $cle) {
                $this->assertArrayHasKey($cle, $fr, basename($fichier));
            }
        }

        $navigation = (new TeamDirectoryBundle)->navigation()[0];
        $this->assertArrayHasKey($navigation->libelle, $fr);
    }
}
