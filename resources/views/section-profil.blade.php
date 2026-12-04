{{-- Section « annuaire » de la fiche (contrat, révision 3) : autonome, elle ne dépend d'aucune variable passée par le noyau. --}}
@php($fiche = \Kintai\Bundles\TeamDirectory\Fiches::pour((int) auth()->id()))
<section aria-labelledby="titre-annuaire">
    <h2 id="titre-annuaire">{{ __('team_directory.section_title') }}</h2>
    <p>{{ $fiche['visible'] ? __('team_directory.section_visible') : __('team_directory.section_hidden') }}</p>
    <p>
        <a href="{{ route('bundle.team-directory.edit') }}">{{ __('team_directory.section_edit') }}</a>
        ·
        <a href="{{ route('bundle.team-directory.index') }}">{{ __('team_directory.page_title') }}</a>
    </p>
</section>
