<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Tests;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Kintai\Contract\Droits\DroitsMagasin;
use PHPUnit\Framework\TestCase as BaseTestCase;
use ReflectionProperty;

/**
 * Mini-conteneur Illuminate : traducteur (langues du bundle) et base SQLite en mémoire avec les migrations du bundle,
 * plus les tables `users`, `stores` et `store_user` du noyau (colonnes réelles utiles au bundle) et un faux `DroitsMagasin`
 * lié au conteneur : le bundle y lit sans que l'application complète soit chargée.
 */
abstract class TestCase extends BaseTestCase
{
    protected Capsule $capsule;

    /** Faux service de droits du noyau, lié au conteneur (contrat, révision 6). */
    protected DroitsMagasinFaux $droitsMagasin;

    protected function setUp(): void
    {
        parent::setUp();

        $conteneur = new Container;
        Container::setInstance($conteneur);

        $chargeur = new FileLoader(new Filesystem, dirname(__DIR__).'/lang');
        $chargeur->addJsonPath(dirname(__DIR__).'/lang');
        $conteneur->instance('translator', new Translator($chargeur, 'fr'));
        $conteneur->instance('validator', new ValidationFactory($conteneur->make('translator'), $conteneur));

        $this->capsule = new Capsule($conteneur);
        $this->capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->capsule->setAsGlobal();
        $conteneur->instance('db', $this->capsule->getDatabaseManager());
        $conteneur->instance('db.transactions', new DatabaseTransactionsManager);
        $conteneur->instance('db.schema', $this->capsule->getConnection()->getSchemaBuilder());

        Facade::clearResolvedInstances();
        // `setFacadeApplication` exige le contrat `Application` du framework complet ; un simple conteneur suffit aux façades.
        (new ReflectionProperty(Facade::class, 'app'))->setValue(null, $conteneur);

        $this->droitsMagasin = new DroitsMagasinFaux;
        $conteneur->instance(DroitsMagasin::class, $this->droitsMagasin);

        $this->tablesDuNoyau();

        foreach (glob(dirname(__DIR__).'/database/migrations/*.php') ?: [] as $migration) {
            (require $migration)->up();
        }
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    protected function langue(string $code): void
    {
        Container::getInstance()->make('translator')->setLocale($code);
    }

    /** Colonnes du noyau (database/migrations/tenant) utiles au bundle. */
    private function tablesDuNoyau(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('email')->nullable();
            $table->boolean('actif')->default(true);
            $table->string('avatar', 64)->nullable();
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->softDeletes();
        });

        Schema::create('store_user', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('user_id');
            $table->boolean('actif')->default(true);
        });
    }

    protected function utilisateur(int $id, string $nom, bool $actif = true, ?string $email = null, ?string $avatar = null): void
    {
        DB::table('users')->insert(['id' => $id, 'nom' => $nom, 'actif' => $actif, 'email' => $email, 'avatar' => $avatar]);
    }

    protected function magasin(int $id, ?string $supprimeLe = null): void
    {
        DB::table('stores')->insert(['id' => $id, 'nom' => "Magasin {$id}", 'deleted_at' => $supprimeLe]);
    }

    /** Rattache un utilisateur à un magasin (appartenance `store_user`). */
    protected function affecter(int $userId, int $storeId, bool $actif = true): void
    {
        DB::table('store_user')->insert(['store_id' => $storeId, 'user_id' => $userId, 'actif' => $actif]);
    }

    /**
     * Fiche enrichie d'un utilisateur (colonnes du bundle).
     *
     * @param  array<string, mixed>  $valeurs
     */
    protected function fiche(int $userId, array $valeurs = []): void
    {
        DB::table('team_directory_fiches')->insert(['user_id' => $userId, ...$valeurs]);
    }

    /**
     * Donne une permission à un utilisateur (faux `DroitsMagasin`) : global (`$magasinId` nul) ou propre à un magasin.
     */
    protected function droit(int $userId, string $cle, ?int $magasinId = null): void
    {
        $this->droitsMagasin->accorder($userId, [$cle], $magasinId);
    }
}
