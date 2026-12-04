@component('layouts.app', ['titre' => $fiche['nom']])
    <p><a href="{{ route('bundle.team-directory.index') }}">{{ __('team_directory.back') }}</a></p>

    <h1>
        @if ($fiche['avatar'])
            <img class="avatar avatar--lg" src="{{ route('avatars.show', [$fiche['id'], 256]) }}" alt="" width="128" height="128">
        @else
            <span class="avatar avatar--lg avatar--initiales" aria-hidden="true">{{ \Kintai\Bundles\TeamDirectory\Annuaire::initiales($fiche['nom']) }}</span>
        @endif
        {{ $fiche['nom'] }}
    </h1>

    @if ($fiche['magasins'] !== [])
        <p>{{ implode(' · ', $fiche['magasins']) }}</p>
    @endif

    @if ($fiche['soi'] && ! $fiche['visible'])
        <p role="status">{{ __('team_directory.hidden_notice') }}</p>
    @endif

    @if ($fiche['email'] !== null)
        <section>
            <h2>{{ __('team_directory.contact') }}</h2>
            <p>{{ __('team_directory.email') }} : {{ $fiche['email'] }}</p>
        </section>
    @endif

    @foreach (['bio', 'competences', 'langues', 'loisirs'] as $champ)
        @if ($fiche[$champ] !== '')
            <section>
                <h2>{{ __('team_directory.'.$champ) }}</h2>
                <p>@foreach (preg_split('/\R/u', $fiche[$champ]) as $i => $ligne)@if ($i > 0)<br>@endif{{ $ligne }}@endforeach</p>
            </section>
        @endif
    @endforeach

    @if ($fiche['email'] === null && $fiche['bio'] === '' && $fiche['competences'] === '' && $fiche['langues'] === '' && $fiche['loisirs'] === '')
        <p>{{ __('team_directory.empty_fiche') }}</p>
    @endif

    @if ($fiche['soi'])
        <p><a href="{{ route('bundle.team-directory.edit') }}">{{ __('team_directory.my_card') }}</a></p>
    @endif
@endcomponent
