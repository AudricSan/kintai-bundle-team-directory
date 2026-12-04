<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Fiche enrichie d'un employé (table `team_directory_fiches`, une ligne par utilisateur). Seul le titulaire l'écrit : l'appelant
 * donne l'identifiant de l'utilisateur de la session, jamais une valeur lue dans le corps de la requête.
 */
final class Fiches
{
    /** Champs texte et leur longueur maximale (en caractères). */
    public const LIMITES = ['bio' => 1000, 'competences' => 500, 'langues' => 255, 'loisirs' => 255];

    /**
     * Fiche d'un utilisateur ; sans ligne : vide, visible dans l'annuaire, e-mail non partagé.
     *
     * @return array{bio: string, competences: string, langues: string, loisirs: string, visible: bool, partager_email: bool}
     */
    public static function pour(int $userId): array
    {
        $ligne = DB::table('team_directory_fiches')->where('user_id', $userId)->first();

        return [
            'bio' => (string) ($ligne->bio ?? ''),
            'competences' => (string) ($ligne->competences ?? ''),
            'langues' => (string) ($ligne->langues ?? ''),
            'loisirs' => (string) ($ligne->loisirs ?? ''),
            'visible' => $ligne === null ? true : (bool) $ligne->visible,
            'partager_email' => $ligne === null ? false : (bool) $ligne->partager_email,
        ];
    }

    /**
     * Crée ou met à jour la fiche. Seuls les champs fournis changent ; les clés inconnues (dont `user_id`) sont ignorées.
     *
     * @param  array<string, mixed>  $donnees
     *
     * @throws ValidationException
     */
    public static function enregistrer(int $userId, array $donnees): void
    {
        $regles = [];

        foreach (self::LIMITES as $champ => $max) {
            $regles[$champ] = ['nullable', 'string', 'max:'.$max];
        }

        $regles['visible'] = ['nullable', 'boolean'];
        $regles['partager_email'] = ['nullable', 'boolean'];

        $valides = Validator::make(array_intersect_key($donnees, $regles), $regles)->validate();

        $valeurs = [];

        foreach (array_keys(self::LIMITES) as $champ) {
            if (array_key_exists($champ, $valides)) {
                $texte = trim((string) $valides[$champ]);
                $valeurs[$champ] = $texte === '' ? null : $texte;
            }
        }

        foreach (['visible', 'partager_email'] as $champ) {
            if (array_key_exists($champ, $valides)) {
                $valeurs[$champ] = (bool) $valides[$champ];
            }
        }

        $maintenant = now();

        DB::transaction(function () use ($userId, $valeurs, $maintenant): void {
            $existe = DB::table('team_directory_fiches')->where('user_id', $userId)->exists();

            if ($existe) {
                DB::table('team_directory_fiches')->where('user_id', $userId)->update([...$valeurs, 'updated_at' => $maintenant]);

                return;
            }

            DB::table('team_directory_fiches')->insert(['user_id' => $userId, ...$valeurs, 'created_at' => $maintenant, 'updated_at' => $maintenant]);
        });
    }
}
