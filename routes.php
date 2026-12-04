<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Kintai\Bundles\TeamDirectory\Http\AnnuaireController;

// Chargé dans le groupe du noyau : préfixe /extensions/team-directory, noms bundle.team-directory.*, middlewares web, auth et bundle.
// Libre-service (aucune permission) : le périmètre est décidé par `Annuaire` (magasins communs, `users.view`) et chaque fiche
// hors périmètre répond 404. L'utilisateur est toujours celui de la session ; `ma-fiche` est déclaré avant `{utilisateur}`.
Route::get('/', [AnnuaireController::class, 'index'])->name('index');
Route::get('/ma-fiche', [AnnuaireController::class, 'edit'])->name('edit');
Route::post('/ma-fiche', [AnnuaireController::class, 'update'])->name('update');
Route::get('/{utilisateur}', [AnnuaireController::class, 'show'])->whereNumber('utilisateur')->name('show');
