{{-- Formulaire du visiteur (pas connecté) : compte personnel ou business, livraison, carte, facturation.
     Les blocs « data-si » ne s'affichent que si la case indiquée est cochée (CSS + public/js/commande.js). --}}
@php
    // Par défaut : le type de compte choisi avec le mode de financement dans le configurateur
    $business = old('typecompte', $financement['compte']->libelletypecompte ?? 'Personnel') === 'Business';

    // Champs d'une adresse : [nom, libellé, longueur maximale, obligatoire]
    $champsAdresse = [
        ['ligne1', 'Adresse ligne 1', 100, true],
        ['ligne2', 'Adresse ligne 2', 100, false],
        ['ville', 'Ville', 30, true],
        ['codepostal', 'Code postal', 5, true],
        ['departement', 'Département', 100, true],
    ];
@endphp

<form id="commande-compte" method="POST" action="{{ route('commande.compte') }}" class="commande-form">
    @csrf

    <h2>Saisir les détails du compte</h2>
    <p class="commande-aide">Vous avez déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></p>

    <div class="commande-types">
        <label><input type="radio" name="typecompte" value="Personnel" id="type-personnel" @checked(!$business)> Personnel</label>
        <label><input type="radio" name="typecompte" value="Business" id="type-business" @checked($business)> Business</label>
    </div>
    @error('typecompte') <span class="commande-erreur">{{ $message }}</span> @enderror

    {{-- Seulement pour un compte business --}}
    <div class="commande-si-business" data-si="type-business">
        <div class="commande-champ">
            <label for="nomentreprise">Nom de l'entreprise</label>
            <input type="text" id="nomentreprise" name="nomentreprise" value="{{ old('nomentreprise') }}" maxlength="100" data-requis>
            @error('nomentreprise') <span class="commande-erreur">{{ $message }}</span> @enderror
        </div>
        <div class="commande-champ">
            <label for="numerotva">Numéro TVA</label>
            <input type="text" id="numerotva" name="numerotva" value="{{ old('numerotva') }}" maxlength="20" placeholder="FRAA123456789" data-requis>
            @error('numerotva') <span class="commande-erreur">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="commande-champ">
        <label for="prenom">Prénom</label>
        <input type="text" id="prenom" name="prenom" value="{{ old('prenom') }}" maxlength="50" autocomplete="given-name" required>
        @error('prenom') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" value="{{ old('nom') }}" maxlength="50" autocomplete="family-name" required>
        @error('nom') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required>
        @error('email') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="email_confirmation">Confirmez votre adresse e-mail</label>
        <input type="email" id="email_confirmation" name="email_confirmation" value="{{ old('email_confirmation') }}" maxlength="100" autocomplete="email" required>
        <small>Nous ne vous enverrons aucun message indésirable</small>
    </div>

    {{-- Pas sur la maquette, mais un compte a besoin d'un mot de passe pour se reconnecter --}}
    <div class="commande-champ">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="new-password"
               pattern="(?=.*[0-9])(?=.*[a-zA-Z])(?=.*[^a-zA-Z0-9]).{8,}" required>
        <small>Au moins 8 caractères, dont une lettre, un chiffre et un caractère spécial</small>
        @error('password') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="password_confirmation">Confirmez votre mot de passe</label>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    </div>

    <div class="commande-champ">
        <label for="telephone" class="commande-cache">Numéro de téléphone</label>
        <div class="commande-telephone">
            <select name="indicatif" aria-label="Indicatif du pays">
                @foreach ($indicatifs as $code => $indicatif)
                    <option value="{{ $code }}" @selected(old('indicatif', 'FR') === $code)>{{ $code }} {{ $indicatif }}</option>
                @endforeach
            </select>
            <input type="tel" id="telephone" name="telephone" value="{{ old('telephone') }}" maxlength="20" placeholder="6 12 34 56 78" autocomplete="tel-national" required>
        </div>
        @error('indicatif') <span class="commande-erreur">{{ $message }}</span> @enderror
        @error('telephone') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>

    <h2>Livraison</h2>
    <p class="commande-aide">Les accessoires de recharge seront envoyés à cette adresse</p>
    @include('commande._adresse', ['role' => 'livraison', 'requis' => 'required'])

    <h2>Carte bancaire</h2>
    <div class="commande-champ">
        <label for="carte_titulaire">Nom figurant sur la carte</label>
        <input type="text" id="carte_titulaire" name="carte_titulaire" value="{{ old('carte_titulaire') }}" maxlength="100" autocomplete="cc-name" required>
        @error('carte_titulaire') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    {{-- Le numéro et le CVV ne sont jamais réaffichés ni enregistrés (seuls les 4 derniers chiffres sont gardés) --}}
    <div class="commande-champ">
        <label for="carte_numero">Numéro de la carte</label>
        <input type="text" id="carte_numero" name="carte_numero" inputmode="numeric" maxlength="23" autocomplete="cc-number" required>
        @error('carte_numero') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="carte_mois">Mois d'expiration</label>
        <select id="carte_mois" name="carte_mois" autocomplete="cc-exp-month" required>
            @foreach (range(1, 12) as $mois)
                <option value="{{ $mois }}" @selected(old('carte_mois') == $mois)>{{ sprintf('%02d', $mois) }}</option>
            @endforeach
        </select>
        @error('carte_mois') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="carte_annee">Année d'expiration</label>
        <select id="carte_annee" name="carte_annee" autocomplete="cc-exp-year" required>
            @foreach (range(date('Y'), date('Y') + 15) as $annee)
                <option value="{{ $annee }}" @selected(old('carte_annee') == $annee)>{{ $annee }}</option>
            @endforeach
        </select>
        @error('carte_annee') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
    <div class="commande-champ">
        <label for="carte_cvv">Code CVV</label>
        <input type="password" id="carte_cvv" name="carte_cvv" inputmode="numeric" maxlength="4" autocomplete="cc-csc" required>
        @error('carte_cvv') <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>

    <h2>Informations de facturation</h2>
    {{-- Comme sur la maquette, la case n'est proposée qu'aux comptes business --}}
    <label class="commande-case commande-si-business" data-si="type-business">
        <input type="checkbox" id="facturation-identique" name="facturation_identique" value="1" @checked(old('facturation_identique'))>
        Identique à l'adresse de livraison
    </label>
    <div class="commande-facturation" data-sauf="facturation-identique">
        @include('commande._adresse', ['role' => 'facturation', 'requis' => 'data-requis'])
    </div>

    <button type="submit" class="btn btn-bleu">Commander et payer</button>
</form>

<script src="{{ asset('js/commande.js') }}"></script>
