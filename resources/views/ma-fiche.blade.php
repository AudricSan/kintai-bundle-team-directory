@component('layouts.app', ['titre' => __('team_directory.my_card')])
    <p><a href="{{ route('bundle.team-directory.index') }}">{{ __('team_directory.back') }}</a></p>
    <h1>{{ __('team_directory.my_card') }}</h1>
    <p>{{ __('team_directory.my_card_hint') }}</p>

    @if (session('statut'))
        <p role="status">{{ session('statut') }}</p>
    @endif

    <form method="post" action="{{ route('bundle.team-directory.update') }}">
        @csrf

        <div class="field">
            <label for="td-visible">
                <input id="td-visible" type="checkbox" name="visible" value="1" @checked(old('visible', $fiche['visible']))>
                {{ __('team_directory.visible') }}
            </label>
            <p>{{ __('team_directory.visible_hint') }}</p>
        </div>

        <div class="field">
            <label for="td-email">
                <input id="td-email" type="checkbox" name="partager_email" value="1" @checked(old('partager_email', $fiche['partager_email']))>
                {{ __('team_directory.share_email') }}
            </label>
            <p>{{ __('team_directory.share_email_hint') }}</p>
        </div>

        <div class="field">
            <label for="td-bio">{{ __('team_directory.bio') }}</label>
            <textarea id="td-bio" name="bio" rows="5" maxlength="1000">{{ old('bio', $fiche['bio']) }}</textarea>
            @error('bio') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="td-competences">{{ __('team_directory.competences') }}</label>
            <textarea id="td-competences" name="competences" rows="3" maxlength="500">{{ old('competences', $fiche['competences']) }}</textarea>
            @error('competences') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="td-langues">{{ __('team_directory.langues') }}</label>
            <input id="td-langues" type="text" name="langues" maxlength="255" value="{{ old('langues', $fiche['langues']) }}">
            @error('langues') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="td-loisirs">{{ __('team_directory.loisirs') }}</label>
            <input id="td-loisirs" type="text" name="loisirs" maxlength="255" value="{{ old('loisirs', $fiche['loisirs']) }}">
            @error('loisirs') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <button class="button" type="submit">{{ __('team_directory.save') }}</button>
    </form>
@endcomponent
