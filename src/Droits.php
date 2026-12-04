<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory;

use Illuminate\Support\Facades\DB;

/**
 * Périmètre d'une permission du noyau, lu dans les rôles (`role_assignments` + `role_permissions`), même sémantique que le
 * noyau : `store_id` nul = rôle global (toute l'organisation), sinon rôle limité à ce magasin.
 */
final class Droits
{
    /**
     * Périmètre de la permission : null = toute l'organisation, sinon les magasins concernés (éventuellement aucun).
     *
     * @return list<int>|null
     */
    public static function perimetre(int $userId, string $cle): ?array
    {
        $magasins = [];

        $lignes = DB::table('role_assignments as ra')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'ra.role_id')
            ->where('ra.user_id', $userId)
            ->where('rp.cle', $cle)
            ->pluck('ra.store_id');

        foreach ($lignes as $magasin) {
            if ($magasin === null) {
                return null;
            }

            $magasins[(int) $magasin] = (int) $magasin;
        }

        return array_values($magasins);
    }
}
