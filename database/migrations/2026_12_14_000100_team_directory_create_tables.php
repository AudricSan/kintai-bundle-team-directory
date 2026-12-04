<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche enrichie d'un employé : une ligne par utilisateur, sans clé étrangère (la table `users` appartient au noyau).
 * Sans ligne, la fiche est vide, visible dans l'annuaire, e-mail non partagé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_directory_fiches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->text('bio')->nullable();
            $table->text('competences')->nullable();
            $table->string('langues', 255)->nullable();
            $table->string('loisirs', 255)->nullable();
            // Apparaître dans l'annuaire (comme l'ancien `show_in_directory`, vrai par défaut).
            $table->boolean('visible')->default(true);
            // L'e-mail n'est montré aux collègues que sur choix explicite.
            $table->boolean('partager_email')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_directory_fiches');
    }
};
