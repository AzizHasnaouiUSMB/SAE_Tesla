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