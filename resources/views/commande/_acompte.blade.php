{{-- Client connecté : paiement de l'acompte de 250 € par carte bancaire (tâche 16)
     ou avec Stripe pour un compte personnel (tâche 19). Le CSS (commande.css) cache les blocs
     qui ne concernent pas le choix, public/js/acompte.js désactive leurs champs. --}}
@php
    $avecStripe = $paiement['stripe'];
    $modeChoisi = old('mode', 'carte') === 'stripe' && $avecStripe ? 'stripe' : 'carte';
    // Carte cochée au départ : celle déjà choisie, sinon la plus récente, sinon une nouvelle
    $carteChoisie = old('carte', $paiement['cartes']->first()->idcarte ?? 'nouvelle');
@endphp

<form id="acompte" method="POST" action="{{ route('commande.acompte') }}" class="commande-form acompte-form" novalidate>
    @csrf

    <h2>Payer l'acompte de 250 €</h2>
    <p class="commande-aide">L'acompte réserve votre véhicule. Il est déduit du prix du véhicule.</p>

    {{-- Paiement refusé : message en haut du formulaire (le détail est sous chaque champ).
         public/js/acompte.js fait défiler la page jusqu'ici, sinon l'erreur reste cachée en bas du panneau. --}}
    @if ($errors->hasAny(['idcentre', 'idadresse', 'mode', 'carte', 'carte_cvv', 'carte_titulaire', 'carte_numero', 'carte_mois', 'carte_annee']))
        <p class="acompte-erreurs" id="acompte-erreurs">Le paiement n'a pas été effectué : {{ $errors->first() }}</p>
    @else
        <p class="acompte-erreurs" id="acompte-erreurs" hidden></p>
    @endif

    <div class="commande-champ">
        <label for="idcentre">Centre de livraison</label>
        <select id="idcentre" name="idcentre" required data-message="Choisissez un centre de livraison.">
            <option value="">Choisissez un centre</option>
            @foreach ($paiement['centres'] as $centre)
                <option value="{{ $centre->idcentre }}" @selected(old('idcentre') == $centre->idcentre)>{{ $centre->nomcentre }}</option>
            @endforeach
        </select>
        @error('idcentre') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>

    <div class="commande-champ">
        <label for="idadresse">Adresse de facturation</label>
        @if ($paiement['adresses']->isEmpty())
            <p class="commande-aide">Aucune adresse enregistrée. <a href="{{ route('account.adresse.ajouter') }}">Ajouter une adresse</a></p>
        @else
            <select id="idadresse" name="idadresse" required data-message="Choisissez une adresse de facturation.">
                @foreach ($paiement['adresses'] as $adresse)
                    <option value="{{ $adresse->idadresse }}" @selected(old('idadresse') == $adresse->idadresse)>
                        {{ $adresse->ligne1 }}, {{ $adresse->codepostal }} {{ $adresse->ville }}{{ $adresse->pays ? ', ' . $adresse->pays->nompays : '' }}
                    </option>
                @endforeach
            </select>
        @endif
        @error('idadresse') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>

    <h2>Mode de paiement</h2>
    <div class="commande-types">
        <label><input type="radio" name="mode" value="carte" id="mode-carte" @checked($modeChoisi === 'carte')> Carte bancaire</label>
        {{-- Paiement par prestataire : comptes personnels seulement --}}
        @if ($avecStripe)
            <label><input type="radio" name="mode" value="stripe" id="mode-stripe" @checked($modeChoisi === 'stripe')> Stripe (carte, Apple Pay, Google Pay…)</label>
        @endif
    </div>
    @error('mode') <span class="commande-erreur">{{ $message }}</span> @enderror

    {{-- Carte bancaire : une carte enregistrée ou une nouvelle carte --}}
    <div class="acompte-carte" data-sauf="mode-stripe">
        <div class="commande-types">
            @foreach ($paiement['cartes'] as $carte)
                <label>
                    <input type="radio" name="carte" value="{{ $carte->idcarte }}" @checked($carteChoisie == $carte->idcarte)>
                    Carte •••• {{ $carte->numerocb }} ({{ sprintf('%02d', $carte->moisexpiration) }}/{{ $carte->anneeexpiration }}) - {{ $carte->nomtitulaire }}
                </label>
            @endforeach
            <label><input type="radio" name="carte" value="nouvelle" id="carte-nouvelle" @checked($carteChoisie === 'nouvelle')> Nouvelle carte</label>
        </div>
        @error('carte') <span class="commande-erreur">{{ $message }}</span> @enderror

        <div class="acompte-nouvelle" data-si="carte-nouvelle">
            <div class="commande-champ">
                <label for="acompte_titulaire">Nom figurant sur la carte</label>
                <input type="text" id="acompte_titulaire" name="carte_titulaire" value="{{ old('carte_titulaire') }}" maxlength="100" autocomplete="cc-name" data-requis data-message="Le nom figurant sur la carte est obligatoire.">
                @error('carte_titulaire') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            {{-- Le numéro et le CVV ne sont jamais réaffichés ni enregistrés (seuls les 4 derniers chiffres sont gardés) --}}
            <div class="commande-champ">
                <label for="acompte_numero">Numéro de la carte</label>
                <input type="text" id="acompte_numero" name="carte_numero" inputmode="numeric" maxlength="23" autocomplete="cc-number" data-requis data-message="Le numéro de la carte est obligatoire.">
                @error('carte_numero') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            <div class="commande-champ">
                <label for="acompte_mois">Mois d'expiration</label>
                {{-- Pas de date choisie au départ : sinon 01 / année en cours, souvent déjà expirée --}}
                <select id="acompte_mois" name="carte_mois" autocomplete="cc-exp-month" data-requis data-message="Choisissez le mois d'expiration.">
                    <option value="">Mois</option>
                    @foreach (range(1, 12) as $mois)
                        <option value="{{ $mois }}" @selected(old('carte_mois') == $mois)>{{ sprintf('%02d', $mois) }}</option>
                    @endforeach
                </select>
                @error('carte_mois') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
            <div class="commande-champ">
                <label for="acompte_annee">Année d'expiration</label>
                <select id="acompte_annee" name="carte_annee" autocomplete="cc-exp-year" data-requis data-message="Choisissez l'année d'expiration.">
                    <option value="">Année</option>
                    @foreach (range(date('Y'), date('Y') + 15) as $annee)
                        <option value="{{ $annee }}" @selected(old('carte_annee') == $annee)>{{ $annee }}</option>
                    @endforeach
                </select>
                @error('carte_annee') <span class="commande-erreur">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="commande-champ">
            <label for="acompte_cvv">Code CVV</label>
            <input type="password" id="acompte_cvv" name="carte_cvv" inputmode="numeric" maxlength="4" autocomplete="cc-csc" data-requis data-message="Le code CVV est obligatoire.">
            @error('carte_cvv') <span class="commande-erreur">{{ $message }}</span> @enderror
        </div>
    </div>

    @if ($avecStripe)
        <p class="commande-aide acompte-stripe" data-si="mode-stripe">Vous allez être redirigé vers la page de paiement sécurisée de Stripe.</p>
    @endif

    @if ($paiement['adresses']->isEmpty())
        <p class="commande-erreur">Ajoutez une adresse de facturation avant de pouvoir payer l'acompte.</p>
    @endif

    <button type="submit" class="btn btn-bleu">Payer l'acompte de 250 €</button>
</form>

<script src="{{ asset('js/acompte.js') }}"></script>