<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Tests;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MigrationTest extends TestCase
{
    public function test_la_table_a_les_colonnes_attendues(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'user_id', 'bio', 'competences', 'langues', 'loisirs', 'visible', 'partager_email', 'created_at', 'updated_at'],
            Schema::getColumnListing('team_directory_fiches'),
        );
    }

    public function test_une_seule_fiche_par_utilisateur(): void
    {
        DB::table('team_directory_fiches')->insert(['user_id' => 1]);

        $this->expectException(QueryException::class);
        DB::table('team_directory_fiches')->insert(['user_id' => 1]);
    }

    public function test_les_valeurs_par_defaut_sont_visible_et_email_prive(): void
    {
        DB::table('team_directory_fiches')->insert(['user_id' => 1]);
        $ligne = DB::table('team_directory_fiches')->first();

        $this->assertSame(1, (int) $ligne->visible);
        $this->assertSame(0, (int) $ligne->partager_email);
    }

    public function test_les_migrations_sont_prefixees_par_le_slug(): void
    {
        foreach (glob(dirname(__DIR__).'/database/migrations/*.php') ?: [] as $fichier) {
            $this->assertMatchesRegularExpression('/^\d{4}_\d{2}_\d{2}_\d{6}_team_directory_.+\.php$/', basename($fichier));
        }
    }

    public function test_aucune_table_du_noyau_n_est_modifiee(): void
    {
        $source = (string) file_get_contents(glob(dirname(__DIR__).'/database/migrations/*.php')[0]);

        $this->assertStringNotContainsString("Schema::table('users'", $source);
        $this->assertStringNotContainsString('Schema::table(', $source);
    }
}
