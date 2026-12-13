@extends('layouts.auth')

@section('title', 'Se connecter - Tesla')

@section('content')
@php
    $erreurFormatEmail = $errors->first('email') === "L'e-mail est obligatoire." || $errors->first('email') === "L'e-mail n'est pas valide.";
    $isStep2 = session('step') == 2 || $errors->has('password') || (old('email') && !$erreurFormatEmail);
@endphp

<div class="auth-box">
    {{-- Radios cachés pour la navigation entre les 2 étapes sans JS --}}
    <input type="radio" name="login_step" id="nav-step-1" class="step-radio" {{ $isStep2 ? '' : 'checked' }}>
    <input type="radio" name="login_step" id="nav-step-2" class="step-radio" {{ $isStep2 ? 'checked' : '' }}>

    <h1>Se connecter</h1>

    <form action="{{ route('login.post') }}" method="POST">
        @csrf

        {{-- ================= ÉTAPE 1 : E-MAIL ================= --}}
        <div class="auth-step step-1-content">
            <div class="form-group">
                <label for="email" class="label-with-info">
                    E-mail
                    <span class="info-icon" title="Saisissez l'adresse e-mail associée à votre compte Tesla">i</span>
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    value="{{ old('email') }}" 
                    class="@error('email') is-invalid @enderror"
                    required 
                    autofocus
                >
                @if($erreurFormatEmail)
                    <span class="error-msg">{{ $errors->first('email') }}</span>
                @endif
            </div>

            <button type="submit" formaction="{{ route('login.email') }}" formnovalidate class="btn-step">
                Suivant
            </button>

            <div class="help-link-wrapper">
                <a href="#" class="text-link">Vous avez des difficultés de connexion ?</a>
            </div>

            <div class="divider">
                <span>Ou</span>
            </div>

            {{-- Connexion sans e-mail ni mot de passe, avec le compte Google du client (tâche 20) --}}
            <a href="{{ route('auth.google') }}" class="btn-secondary btn-google">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.6 13.3l7.9 6.1C12.4 13.7 17.7 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.7 6c4.5-4.2 6.9-10.3 6.9-17.7z"/>
                    <path fill="#FBBC05" d="M10.5 28.6c-.5-1.4-.8-3-.8-4.6s.3-3.2.8-4.6l-7.9-6.1C.9 16.6 0 20.2 0 24s.9 7.4 2.6 10.7l7.9-6.1z"/>
                    <path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.7-6c-2.1 1.4-4.9 2.3-8.2 2.3-6.3 0-11.6-4.2-13.5-9.9l-7.9 6.1C6.6 42.6 14.6 48 24 48z"/>
                </svg>
                Continuer avec Google
            </a>
            @error('google')
                <span class="error-msg">{{ $message }}</span>
            @enderror

            <a href="{{ route('register') }}" class="btn-secondary">Créer un compte</a>
        </div>

        {{-- ================= ÉTAPE 2 : MOT DE PASSE ================= --}}
        <div class="auth-step step-2-content">
            <div class="email-recap">
                <span class="email-recap-text">{{ old('email', 'votre.email@exemple.com') }}</span>
                <label for="nav-step-1" class="text-link edit-email-btn">Modifier</label>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                
                {{-- Icône œil : afficher/masquer le mot de passe (public/js/auth.js) --}}
                <div class="password-wrapper">
                    <input type="checkbox" id="toggle-pwd" class="toggle-pwd-checkbox" autocomplete="off">
                    
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="pwd-input @error('password') is-invalid @enderror"
                        required
                    >
                    
                    @include('_oeil', ['pour' => 'toggle-pwd'])
                </div>

                @error('password')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
                @if(!$erreurFormatEmail)
                    @error('email')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                @endif
            </div>

            <button type="submit" class="btn-primary">Se connecter</button>

            <div class="help-link-wrapper">
                <a href="#" class="text-link">Mot de passe oublié ?</a>
            </div>
        </div>
    </form>
</div>
@endsection