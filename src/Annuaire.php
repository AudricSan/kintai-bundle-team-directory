<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Kintai\Contract\Droits\DroitsMagasin;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Confidentialité de l'annuaire : qui voit qui. Un collègue est un compte actif, membre actif d'un magasin non supprimé où
 * le lecteur est aussi membre actif. La permission `users.view` du noyau (service `DroitsMagasin` du contrat) élargit : globale, toute l'organisation ; limitée à des
 * magasins, ces magasins en plus (même règle que l'avatar du noyau). Une fiche masquée sort de l'annuaire pour tous sauf son titulaire.
 * Inconnu, inactif, hors périmètre ou masqué : la même réponse 404 (aucune fuite sur l'existence d'un compte).
 */
final class Annuaire
{
    /**
     * Collègues visibles du lecteur, triés par nom. Les magasins listés sont ceux du périmètre du lecteur seulement.
     *
     * @return list<array{id: int, nom: string, avatar: bool, magasins: list<string>}>
     */
    public static function collegues(int $lecteurId): array
    {
        $perimetre = self::perimetre($lecteurId);

        $requete = DB::table('users as u')
            ->where('u.actif', true)
            ->where('u.id', '!=', $lecteurId)
            ->whereNotIn('u.id', DB::table('team_directory_fiches')->where('visible', false)->select('user_id'));

        if ($perimetre !== null) {
            $requete->whereIn('u.id', self::membres($perimetre));
        }

        $colleges = [];

        foreach ($requete->get(['u.id', 'u.nom', 'u.avatar']) as $ligne) {
            $colleges[] = [
                'id' => (int) $ligne->id,
                'nom' => (string) $ligne->nom,
                'avatar' => $ligne->avatar !== null,
                'magasins' => self::noms((int) $ligne->id, $perimetre),
            ];
        }

        usort($colleges, fn (array $a, array $b) => [mb_strtolower($a['nom']), $a['id']] <=> [mb_strtolower($b['nom']), $b['id']]);

        return $colleges;
    }

    /**
     * Fiche complète d'un collègue (ou la sienne) : champs enrichis, e-mail seulement s'il est partagé.
     *
     * @return array{id: int, nom: string, avatar: bool, magasins: list<string>, bio: string, competences: string, langues: string, loisirs: string, email: ?string, soi: bool, visible: bool}
     *
     * @throws NotFoundHttpException
     */
    public static function ouvrir(int $lecteurId, int $cibleId): array
    {
        $soi = $lecteurId === $cibleId;
        $perimetre = self::perimetre($lecteurId);
        $utilisateur = DB::table('users')->where('id', $cibleId)->where('actif', true)->first(['id', 'nom', 'email', 'avatar']);
        $fiche = Fiches::pour($cibleId);

        $accessible = $utilisateur !== null && ($soi || (
            $fiche['visible'] && ($perimetre === null || DB::table('store_user')->where('user_id', $cibleId)->whereIn('store_id', self::magasinsActifs($perimetre))->where('actif', true)->exists())
        ));

        if (! $accessible) {
            throw new NotFoundHttpException(__('team_directory.error_not_found'));
        }

        return [
            'id' => (int) $utilisateur->id,
            'nom' => (string) $utilisateur->nom,
            'avatar' => $utilisateur->avatar !== null,
            'magasins' => self::noms($cibleId, $soi ? null : $perimetre),
            'bio' => $fiche['bio'],
            'competences' => $fiche['competences'],
            'langues' => $fiche['langues'],
            'loisirs' => $fiche['loisirs'],
            'email' => ($soi || $fiche['partager_email']) && $utilisateur->email !== null ? (string) $utilisateur->email : null,
            'soi' => $soi,
            'visible' => $fiche['visible'],
        ];
    }

    /** Initiales d'un nom (deux premiers mots), « ·· » si vide. */
    public static function initiales(string $nom): string
    {
        $mots = preg_split('/\s+/u', trim($nom), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initiales = '';

        foreach (array_slice($mots, 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return $initiales === '' ? '··' : $initiales;
    }

    /**
     * Magasins (non supprimés) où le lecteur voit des collègues : les siens, plus ceux de `users.view`.
     * Null = toute l'organisation (`users.view` global).
     *
     * @return list<int>|null
     */
    private static function perimetre(int $lecteurId): ?array
    {
        $elargi = app(DroitsMagasin::class)->magasinsPour($lecteurId, 'users.view');

        if ($elargi === null) {
            return null;
        }

        $siens = DB::table('store_user')->where('user_id', $lecteurId)->where('actif', true)->pluck('store_id')->map(intval(...))->all();

        return self::magasinsActifs(array_values(array_unique([...$siens, ...$elargi])));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function magasinsActifs(array $ids): array
    {
        return DB::table('stores')->whereNull('deleted_at')->whereIn('id', $ids)->pluck('id')->map(intval(...))->all();
    }

    /**
     * Sous-requête : utilisateurs membres actifs d'un de ces magasins.
     *
     * @param  list<int>  $magasins
     */
    private static function membres(array $magasins): Builder
    {
        return DB::table('store_user')->where('actif', true)->whereIn('store_id', $magasins)->select('user_id');
    }

    /**
     * Noms des magasins de l'utilisateur, limités au périmètre du lecteur (null : tous ses magasins non supprimés).
     *
     * @param  list<int>|null  $perimetre
     * @return list<string>
     */
    private static function noms(int $userId, ?array $perimetre): array
    {
        $requete = DB::table('store_user as su')
            ->join('stores as s', 's.id', '=', 'su.store_id')
            ->where('su.user_id', $userId)
            ->where('su.actif', true)
            ->whereNull('s.deleted_at')
            ->orderBy('s.nom')->orderBy('s.id');

        if ($perimetre !== null) {
            $requete->whereIn('s.id', $perimetre);
        }

        return array_values(array_map(strval(...), $requete->pluck('s.nom')->all()));
    }
}
