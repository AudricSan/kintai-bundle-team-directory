<?php

declare(strict_types=1);

namespace Kintai\Bundles\TeamDirectory\Http;

use Illuminate\Contracts\View\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kintai\Bundles\TeamDirectory\Annuaire;
use Kintai\Bundles\TeamDirectory\Fiches;

/**
 * Pages de l'annuaire. Le contrôleur ne décide rien : le périmètre est dans `Annuaire` (404 hors périmètre), les règles
 * d'écriture dans `Fiches`. L'utilisateur est toujours celui de la session : aucun identifiant d'utilisateur n'est lu
 * dans le corps de la requête, on n'écrit donc jamais que sa propre fiche.
 */
final class AnnuaireController
{
    public function __construct(private readonly Factory $vues) {}

    public function index(Request $request): Response
    {
        return $this->reponse('index', ['collegues' => Annuaire::collegues($this->utilisateur($request))]);
    }

    public function show(Request $request): Response
    {
        $fiche = Annuaire::ouvrir($this->utilisateur($request), (int) $request->route('utilisateur'));

        return $this->reponse('fiche', ['fiche' => $fiche]);
    }

    public function edit(Request $request): Response
    {
        return $this->reponse('ma-fiche', ['fiche' => Fiches::pour($this->utilisateur($request))]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Les cases à cocher absentes de la requête valent « non » ; les champs texte sont validés par `Fiches`.
        Fiches::enregistrer($this->utilisateur($request), [
            ...$request->only(array_keys(Fiches::LIMITES)),
            'visible' => $request->boolean('visible'),
            'partager_email' => $request->boolean('partager_email'),
        ]);

        return redirect()->route('bundle.team-directory.edit')->with('statut', __('team_directory.saved'));
    }

    private function utilisateur(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }

    /** @param  array<string, mixed>  $donnees */
    private function reponse(string $vue, array $donnees): Response
    {
        return response($this->vues->make('team-directory::'.$vue, $donnees)->render());
    }
}
