@extends('layouts.auth')

@section('title', 'Créer un compte - Tesla')

@section('content')
<div class="auth-box">

    {{-- Si l'erreur concerne l'e-mail ou le mot de passe, on rouvre directement l'étape 2 --}}
    @php
        $etape2 = $errors->hasAny(['email', 'password']) && !$errors->hasAny(['first_name', 'last_name']);
    @endphp
    <input type="radio" name="wizard-step" id="nav-step-1" class="step-radio" {{ $etape2 ? '' : 'checked' }}>
    <input type="radio" name="wizard-step" id="nav-step-2" class="step-radio" {{ $etape2 ? 'checked' : '' }}>

    <form action="{{ route('register.post') }}" method="POST">
        @csrf

        <div class="auth-step step-1-content">
            <span class="step-indicator">Étape 1 sur 2</span>
            <h1>Créer un compte</h1>

            <div class="form-group">
                <label for="region">Région</label>
                <div class="select-wrapper">
                    <select id="region" name="region">
                        <option value="FR" selected>France</option>
                        <option value="BE">Belgique</option>
                        <option value="CH">Suisse</option>
                        <option value="CA">Canada</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="language">Langue</label>
                <div class="select-wrapper">
                    <select id="language" name="language">
                        <option value="fr" selected>Français</option>
                        <option value="en">English</option>
                        <option value="de">Deutsch</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="first_name">Prénom</label>
                <input 
                    type="text" 
                    id="first_name" 
                    name="first_name" 
                    maxlength="50"
                    value="{{ old('first_name') }}" 
                    class="@error('first_name') is-invalid @enderror"
                    required 
                    autofocus
                >
                @error('first_name')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="last_name">Nom</label>
                <input 
                    type="text" 
                    id="last_name" 
                    name="last_name" 
                    maxlength="50"
                    value="{{ old('last_name') }}" 
                    class="@error('last_name') is-invalid @enderror"
                    required
                >
                @error('last_name')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <p class="legal-notice">
                En cliquant sur « Suivant », je comprends et j'accepte l'<a href="#">Avis de confidentialité</a> et les <a href="#">Conditions d'utilisation</a> de Tesla pour la création d'un compte Tesla et j'autorise Tesla à me contacter à des fins de gestion de compte via les coordonnées fournies. Je comprends que les appels ou SMS peuvent avoir recours à des systèmes téléphoniques à composition automatique ou assistée par ordinateur ou à des messages préenregistrés. Les frais standard de messagerie et de données s'appliquent.
            </p>

        
            <label for="nav-step-2" class="btn-primary btn-step">Suivant</label>
        </div>

        <div class="auth-step step-2-content">
            <span class="step-indicator">Étape 2 sur 2</span>
            <h1>Créer un compte</h1>

            <div class="form-group">
                <label for="email">E-mail</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    maxlength="100"
                    value="{{ old('email') }}" 
                    class="@error('email') is-invalid @enderror"
                    required
                >
                @error('email')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div class="password-wrapper">
                    <input type="checkbox" id="toggle-pwd" class="toggle-pwd-checkbox" autocomplete="off">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        pattern="(?=.*[0-9])(?=.*[a-zA-Z])(?=.*[^a-zA-Z0-9]).{8,}"
                        class="pwd-input @error('password') is-invalid @enderror"
                        autocomplete="new-password"
                        required
                    >
                    @include('_oeil', ['pour' => 'toggle-pwd'])
                </div>
                @error('password')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="password-rules">
                <p class="rules-title">Exigences concernant le mot de passe :</p>
                {{-- public/js/auth.js met chaque règle en vert dès qu'elle est respectée --}}
                <ul>
                    <li data-regle="longueur"><span>✓</span> Au moins 8 caractères</li>
                    <li data-regle="lettre"><span>✓</span> Au moins une lettre</li>
                    <li data-regle="chiffre"><span>✓</span> Au moins un chiffre</li>
                    <li data-regle="special"><span>✓</span> Au moins un caractère spécial</li>
                </ul>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirmez votre mot de passe</label>
                <div class="password-wrapper">
                    <input type="checkbox" id="toggle-pwd-confirmation" class="toggle-pwd-checkbox" autocomplete="off">
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        class="pwd-input"
                        autocomplete="new-password"
                        required
                    >
                    @include('_oeil', ['pour' => 'toggle-pwd-confirmation'])
                </div>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="newsletter" name="newsletter" value="1">
                <label for="newsletter">Recevoir les actualités Tesla [facultatif]</label>
            </div>

            <div class="captcha-box">
                <label class="captcha-label">
                    <input type="checkbox" id="captcha-check" required>
                    <span>Je suis un humain</span>
                </label>
                <div class="captcha-brand">
                    <span>hCaptcha</span>
                    <small>Confidentialité - Conditions</small>
                </div>
            </div>

            <button type="submit" class="btn-primary btn-step">Créer le compte</button>
            <label for="nav-step-1" class="btn-secondary" style="margin-top: 10px;">Retour</label>
        </div>
    </form>

    <div class="divider">
        <span>Vous avez déjà un compte ?</span>
    </div>

    <a href="{{ route('login') }}" class="btn-secondary">Se connecter</a>
</div>
@endsection