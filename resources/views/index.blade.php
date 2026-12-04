@component('layouts.app', ['titre' => __('team_directory.page_title')])
    <h1>{{ __('team_directory.page_title') }}</h1>
    <p>{{ __('team_directory.page_hint') }}</p>
    <p><a href="{{ route('bundle.team-directory.edit') }}">{{ __('team_directory.my_card') }}</a></p>

    @if ($collegues === [])
        <p>{{ __('team_directory.empty') }}</p>
    @else
        <ul class="team-directory">
            @foreach ($collegues as $collegue)
                <li>
                    @if ($collegue['avatar'])
                        <img class="avatar avatar--sm" src="{{ route('avatars.show', [$collegue['id'], 64]) }}" alt="" width="32" height="32" loading="lazy">
                    @else
                        <span class="avatar avatar--sm avatar--initiales" aria-hidden="true">{{ \Kintai\Bundles\TeamDirectory\Annuaire::initiales($collegue['nom']) }}</span>
                    @endif
                    <a href="{{ route('bundle.team-directory.show', $collegue['id']) }}">{{ $collegue['nom'] }}</a>
                    @if ($collegue['magasins'] !== [])
                        <span>{{ implode(' · ', $collegue['magasins']) }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endcomponent
