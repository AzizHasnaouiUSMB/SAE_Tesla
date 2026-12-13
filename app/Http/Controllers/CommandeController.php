<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use App\Models\CarteBancaire;
use App\Models\Client;
use App\Models\ClientBusiness;
use App\Models\Modele;
use App\Models\Motorisation;
use App\Models\Pays;
use App\Models\Prospect;
use App\Models\TypeAdresse;
use App\Models\TypeCompte;
use App\Models\TypeFinancement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class CommandeController extends Controller
{
    // Ordre des sections d'options dans le configurateur (comme sur tesla.com)
    const SECTIONS = [
        'Couleur extérieure' => 'Peinture',
        'Jantes' => 'Jantes',
        'Couleur intérieure' => 'Intérieur',
        'Configuration des sièges' => 'Sièges',
        'Crochet d\'attelage' => 'Crochet d\'attelage',
        'Aide à la conduite' => 'Aide à la conduite',
        'Connectivité' => 'Connectivité',
    ];

    // Type d'option facultatif où un seul choix est possible à la fois
    const TYPE_EXCLUSIF = 'Aide à la conduite';

    // Indicatifs téléphoniques proposés (les 5 pays de la table pays)
    const INDICATIFS = ['FR' => '+33', 'BE' => '+32', 'CH' => '+41', 'LU' => '+352', 'DE' => '+49'];

    // Page /vehicules/{id}/commander : choix de la motorisation et des options
    public function configurer(Request $request, $id)
    {
        $modele = Modele::findOrFail($id);
        $motorisations = $modele->motorisations()->orderBy('prixbase')->get();

        // Motorisation choisie : celle passée dans l'URL (?motorisation=...), sinon la moins chère
        $choisie = $motorisations->firstWhere('idmotorisation', $request->query('motorisation'))
            ?? $motorisations->first();

        // Options de cette motorisation, avec leurs fonctionnalités, rangées par section
        $options = $choisie->options()->with('caracteristiques')->get();
        $sections = [];
        foreach (self::SECTIONS as $type => $titre) {
            $groupe = $options->where('typeoption', $type)->values();
            if ($groupe->isNotEmpty()) {
                $sections[] = [
                    'titre' => $titre,
                    'obligatoire' => (bool) $groupe->first()->pivot->estobligatoire,
                    'options' => $groupe,
                ];
            }
        }

        // Options cochées au départ : celles de l'URL (?options[]=...), sinon celles de série
        $cochees = $this->optionsChoisies($choisie, (array) $request->query('options', []))
            ->pluck('idoption')->all();

        return view('commande.configurer', [
            'modele' => $modele,
            'motorisations' => $motorisations,
            'choisie' => $choisie,
            'sections' => $sections,
            'cochees' => $cochees,
            'photos' => $choisie->photosDisponibles(),
            'financements' => $this->financementsParCompte($modele),
            'financementChoisi' => $request->query('financement'),
        ]);
    }

    // Financements proposés pour un modèle, regroupés par type de compte (Personnel, Business).
    // Ordre d'affichage comme sur tesla.com : LLD, LOA puis Crédit.
    private function financementsParCompte(Modele $modele): array
    {
        $proposes = $modele->financements()
            ->orderByRaw("case libelletypefinancement when 'LLD' then 1 when 'LOA' then 2 else 3 end")
            ->get();

        $groupes = [];
        foreach (TypeCompte::orderBy('idtypecompte')->get() as $compte) {
            $groupes[] = [
                'compte' => $compte,
                'financements' => $proposes->where('pivot.idtypecompte', $compte->idtypecompte)->values(),
            ];
        }
        return $groupes;
    }

    // Mode de financement retenu au clic sur « Commander » (gardé en session) :
    // type de compte, type de financement (null = comptant), texte à afficher et valeur du <select>
    private function financementChoisi(): array
    {
        $compte = TypeCompte::find(session('commande.idtypecompte'))
            ?? TypeCompte::where('libelletypecompte', 'Personnel')->first();
        $type = TypeFinancement::find(session('commande.idtypefinancement'));

        return [
            'compte' => $compte,
            'type' => $type,
            'libelle' => $type ? ($type->libellecomplet ?? $type->libelletypefinancement) : 'Comptant',
            'valeur' => $compte->idtypecompte . '-' . ($type->idtypefinancement ?? 0),
        ];
    }

    // Bouton « Commander » : on retient la motorisation et les options, puis on passe au récapitulatif
    public function demarrer(Request $request)
    {
        $motorisation = Motorisation::findOrFail($request->input('idmotorisation'));
        $options = $this->optionsChoisies($motorisation, (array) $request->input('options', []));

        // Mode de financement : « idtypecompte-idtypefinancement » (0 = comptant).
        // On vérifie qu'il est bien proposé pour ce modèle, sinon on garde « Personnel : comptant ».
        [$idCompte, $idFinancement] = array_map('intval', explode('-', (string) $request->input('financement')) + [1 => 0]);
        $compteValide = TypeCompte::whereKey($idCompte)->exists();
        $financementValide = $idFinancement === 0 || $motorisation->modele->financements()
            ->wherePivot('idtypecompte', $idCompte)
            ->where('typefinancement.idtypefinancement', $idFinancement)
            ->exists();
        if (!$compteValide || !$financementValide) {
            $idCompte = TypeCompte::where('libelletypecompte', 'Personnel')->value('idtypecompte');
            $idFinancement = 0;
        }

        session([
            'commande.idmotorisation' => $motorisation->idmotorisation,
            'commande.options' => $options->pluck('idoption')->all(),
            'commande.prixtotal' => $this->prixTotal($motorisation, $options),
            'commande.idtypecompte' => $idCompte,
            'commande.idtypefinancement' => $idFinancement ?: null,
        ]);

        return redirect()->route('commande.recapitulatif');
    }

    // Page /commande : récapitulatif de la configuration (options, prix, livraison)
    public function recapitulatif()
    {
        $idMotorisation = session('commande.idmotorisation');

        // Aucune commande commencée : retour à l'accueil
        if (!$idMotorisation) {
            return redirect()->route('accueil');
        }

        $motorisation = Motorisation::findOrFail($idMotorisation);
        $options = $this->optionsChoisies($motorisation, session('commande.options', []));

        return view('commande.recapitulatif', [
            'motorisation' => $motorisation,
            'modele' => $motorisation->modele,
            'image' => $motorisation->image($options->firstWhere('typeoption', 'Couleur extérieure')),
            'options' => $options,
            'prixTotal' => $this->prixTotal($motorisation, $options),
            'abonnements' => $options->filter(fn ($o) => $o->pivot->tarification === 'Abonnement mensuel'),
            'financement' => $this->financementChoisi(),
            // Pour le paiement de l'acompte par un client connecté (tâches 16 et 19)
            'paiement' => auth()->check() ? AcompteController::formulaire(auth()->user()) : null,
            // Pour le formulaire du visiteur (compte, livraison, carte, facturation)
            'pays' => Pays::orderBy('idpays')->get(),
            'indicatifs' => self::INDICATIFS,
        ]);
    }

        // Bouton « Télécharger le PDF » du récapitulatif : la configuration en PDF (tâche 13)
    public function telechargerPdf()
    {
        $idMotorisation = session('commande.idmotorisation');

        // Aucune configuration en cours : retour à l'accueil
        if (!$idMotorisation) {
            return redirect()->route('accueil');
        }

        $motorisation = Motorisation::findOrFail($idMotorisation);
        $options = $this->optionsChoisies($motorisation, session('commande.options', []));

        // dompdf lit les images sur le disque, pas par une URL
        $image = $motorisation->image($options->firstWhere('typeoption', 'Couleur extérieure'));
        $cheminImage = public_path(ltrim($image, '/'));

        $pdf = Pdf::loadView('commande.pdf', [
            'motorisation' => $motorisation,
            'modele' => $motorisation->modele,
            'image' => is_file($cheminImage) ? $cheminImage : null,
            'options' => $options,
            'prixTotal' => $this->prixTotal($motorisation, $options),
            'abonnements' => $options->filter(fn ($o) => $o->pivot->tarification === 'Abonnement mensuel'),
            'financement' => $this->financementChoisi(),
        ]);

        return $pdf->download('configuration-' . Str::slug($motorisation->modele->nommodele . ' ' . $motorisation->nommotorisation) . '.pdf');
    }

    // Bouton « Commander et payer » d'un visiteur : on vérifie le formulaire, on crée le compte
    // (personnel ou business), ses adresses et sa carte, puis on le connecte
    public function creerCompte(Request $request)
    {
        if (!session('commande.idmotorisation')) {
            return redirect()->route('accueil');
        }
        if ($request->user()) {
            return redirect()->route('commande.recapitulatif');
        }

        // Mise en forme avant vérification : e-mail en minuscules, TVA en majuscules,
        // téléphone et numéro de carte sans espaces, points ni tirets
        foreach ([
            'email' => fn ($v) => Str::lower($v),
            'email_confirmation' => fn ($v) => Str::lower($v),
            'numerotva' => fn ($v) => Str::upper(preg_replace('/\s+/', '', $v)),
            'telephone' => fn ($v) => preg_replace('/[\s.\-]+/', '', $v),
            'carte_numero' => fn ($v) => preg_replace('/[\s\-]+/', '', $v),
        ] as $champ => $nettoyer) {
            if (is_string($request->input($champ))) {
                $request->merge([$champ => $nettoyer($request->input($champ))]);
            }
        }

        $business = $request->input('typecompte') === 'Business';
        // Case « Identique à l'adresse de livraison » (proposée aux comptes business)
        $identique = $business && $request->boolean('facturation_identique');
        $annee = (int) date('Y');

        $regles = [
            'typecompte' => ['required', 'in:Personnel,Business'],
            'prenom' => ['required', 'string', 'max:50'],
            'nom' => ['required', 'string', 'max:50'],
            'email' => ['bail', 'required', 'string', 'email', 'max:100', 'confirmed', function ($champ, $valeur, $erreur) {
                $existe = Client::whereHas('prospect', fn ($prospect) => $prospect->where('email', $valeur))->exists();
                if ($existe) {
                    $erreur('Un compte existe déjà avec cet e-mail : connectez-vous.');
                }
            }],
            // Mêmes exigences que sur la page « Créer un compte » (bcrypt ignore tout après 72 octets)
            'password' => ['bail', 'required', 'string', 'regex:/^(?=.*[0-9])(?=.*[a-zA-Z])(?=.*[^a-zA-Z0-9]).{8,}$/u',
                function ($champ, $valeur, $erreur) {
                    if (strlen($valeur) > 72) {
                        $erreur('Le mot de passe est trop long.');
                    }
                }, 'confirmed'],
            'indicatif' => ['required', 'in:' . implode(',', array_keys(self::INDICATIFS))],
            'telephone' => ['bail', 'required', 'string', 'regex:/^[0-9]{6,12}$/'],
            'carte_titulaire' => ['required', 'string', 'max:100'],
            'carte_numero' => ['bail', 'required', 'string', 'regex:/^[0-9]{13,19}$/', function ($champ, $valeur, $erreur) {
                if (!$this->numeroCarteValide($valeur)) {
                    $erreur("Le numéro de carte n'est pas valide.");
                }
            }],
            'carte_mois' => ['bail', 'required', 'integer', 'between:1,12', function ($champ, $valeur, $erreur) use ($request, $annee) {
                if ((int) $request->input('carte_annee') === $annee && (int) $valeur < (int) date('n')) {
                    $erreur('La carte est expirée.');
                }
            }],
            'carte_annee' => ['required', 'integer', 'between:' . $annee . ',' . ($annee + 15)],
            'carte_cvv' => ['required', 'string', 'regex:/^[0-9]{3,4}$/'],
        ] + $this->reglesAdresse('livraison');

        if (!$identique) {
            $regles += $this->reglesAdresse('facturation');
        }
        if ($business) {
            $regles['nomentreprise'] = ['required', 'string', 'max:100'];
            $regles['numerotva'] = ['bail', 'required', 'string', 'regex:/^[A-Z]{2}[A-Z0-9]{2,13}$/', function ($champ, $valeur, $erreur) {
                if (ClientBusiness::where('numerotva', $valeur)->exists()) {
                    $erreur('Ce numéro de TVA est déjà utilisé par un autre compte.');
                }
            }];
        }

        $donnees = $request->validate($regles, [
            'typecompte.*' => 'Choisissez un compte personnel ou business.',
            'nomentreprise.required' => "Le nom de l'entreprise est obligatoire.",
            'nomentreprise.*' => "Le nom de l'entreprise ne doit pas dépasser 100 caractères.",
            'numerotva.required' => 'Le numéro de TVA est obligatoire.',
            'numerotva.*' => "Le numéro de TVA n'est pas valide (exemple : FRAA123456789).",
            'prenom.required' => 'Le prénom est obligatoire.',
            'prenom.*' => 'Le prénom ne doit pas dépasser 50 caractères.',
            'nom.required' => 'Le nom est obligatoire.',
            'nom.*' => 'Le nom ne doit pas dépasser 50 caractères.',
            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.max' => "L'adresse e-mail ne doit pas dépasser 100 caractères.",
            'email.confirmed' => 'Les deux adresses e-mail sont différentes.',
            'email.*' => "L'adresse e-mail n'est pas valide.",
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les deux mots de passe sont différents.',
            'password.*' => 'Le mot de passe ne respecte pas les exigences.',
            'indicatif.*' => 'Choisissez un indicatif de la liste.',
            'telephone.required' => 'Le numéro de téléphone est obligatoire.',
            'telephone.*' => "Le numéro de téléphone n'est pas valide.",
            '*.ligne1.required' => "L'adresse est obligatoire.",
            '*.ligne1.*' => "L'adresse ne doit pas dépasser 100 caractères.",
            '*.ligne2.*' => "La ligne 2 de l'adresse ne doit pas dépasser 100 caractères.",
            '*.ville.required' => 'La ville est obligatoire.',
            '*.ville.*' => 'La ville ne doit pas dépasser 30 caractères.',
            '*.codepostal.required' => 'Le code postal est obligatoire.',
            '*.codepostal.*' => 'Le code postal doit contenir 4 ou 5 chiffres.',
            '*.departement.required' => 'Le département est obligatoire.',
            '*.departement.*' => 'Le département ne doit pas dépasser 100 caractères.',
            '*.idpays.*' => 'Choisissez un pays de la liste.',
            'carte_titulaire.required' => 'Le nom figurant sur la carte est obligatoire.',
            'carte_titulaire.*' => 'Le nom figurant sur la carte ne doit pas dépasser 100 caractères.',
            'carte_numero.required' => 'Le numéro de la carte est obligatoire.',
            'carte_numero.*' => "Le numéro de carte n'est pas valide.",
            'carte_mois.*' => "Choisissez le mois d'expiration.",
            'carte_annee.*' => "Choisissez l'année d'expiration.",
            'carte_cvv.required' => 'Le code CVV est obligatoire.',
            'carte_cvv.*' => 'Le code CVV doit contenir 3 ou 4 chiffres.',
        ]);

        try {
            $client = DB::transaction(function () use ($donnees, $business, $identique) {
                // Un prospect (ex. demande d'essai) a déjà une ligne : on la réutilise, car l'e-mail est unique
                $prospect = Prospect::where('email', $donnees['email'])->first() ?? new Prospect();
                $prospect->email = $donnees['email'];
                $prospect->prenomprospect = $donnees['prenom'];
                $prospect->nomprospect = $donnees['nom'];
                $prospect->numtel = $this->numeroTelephone($donnees['indicatif'], $donnees['telephone']);
                $prospect->save();

                $client = new Client();
                $client->idprospect = $prospect->idprospect;
                $client->idtypecompte = TypeCompte::where('libelletypecompte', $donnees['typecompte'])->firstOrFail()->idtypecompte;
                $client->mdphash = Hash::make($donnees['password']); // jamais le mot de passe en clair
                $client->auth2fa = false;
                $client->save();

                if ($business) {
                    $entreprise = new ClientBusiness();
                    $entreprise->idprospect = $client->idprospect;
                    $entreprise->nomentreprise = $donnees['nomentreprise'];
                    $entreprise->numerotva = $donnees['numerotva'];
                    $entreprise->save();
                }

                // Les types d'adresse ont les mêmes libellés que les types de compte (Personnel, Business)
                $idTypeAdresse = TypeAdresse::where('libelletypeadresse', $donnees['typecompte'])->firstOrFail()->idtypeadresse;
                foreach ($identique ? ['livraison'] : ['livraison', 'facturation'] as $role) {
                    $adresse = new Adresse();
                    $adresse->forceFill($donnees[$role]);
                    $adresse->idtypeadresse = $idTypeAdresse;
                    $adresse->save();
                    $client->adresses()->attach($adresse->idadresse);
                }

                // Carte : seulement le titulaire, les 4 derniers chiffres et la date d'expiration.
                // Le numéro complet et le CVV ne sont enregistrés nulle part.
                $carte = new CarteBancaire();
                $carte->idprospect = $client->idprospect;
                $carte->nomtitulaire = $donnees['carte_titulaire'];
                $carte->numerocb = substr($donnees['carte_numero'], -4);
                $carte->moisexpiration = (int) $donnees['carte_mois'];
                $carte->anneeexpiration = (int) $donnees['carte_annee'];
                $carte->save();

                return $client;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Le compte vient d'être créé par une autre requête (ex. double clic sur le bouton)
            return back()
                ->withErrors(['email' => 'Un compte existe déjà avec cet e-mail ou ce numéro de TVA.'])
                ->withInput($request->except(['password', 'password_confirmation', 'carte_numero', 'carte_cvv']));
        }

        Auth::login($client);

        return redirect()->route('commande.recapitulatif')->with('message', 'Votre compte a été créé.');
    }

    // Règles d'une adresse du formulaire (champs livraison[...] ou facturation[...]),
    // les mêmes que pour une adresse du compte
    private function reglesAdresse(string $prefixe): array
    {
        return [
            $prefixe . '.ligne1' => ['bail', 'required', 'string', 'max:100'],
            $prefixe . '.ligne2' => ['bail', 'nullable', 'string', 'max:100'],
            $prefixe . '.ville' => ['bail', 'required', 'string', 'max:30'],
            // 4 ou 5 chiffres dans les 5 pays proposés
            $prefixe . '.codepostal' => ['bail', 'required', 'string', 'regex:/^[0-9]{4,5}$/'],
            $prefixe . '.departement' => ['bail', 'required', 'string', 'max:100'],
            $prefixe . '.idpays' => ['bail', 'required', 'integer', 'in:' . Pays::pluck('idpays')->implode(',')],
        ];
    }

    // Même format que dans la base : « +33 6 12 34 56 78 » (le 0 du début est retiré)
    private function numeroTelephone(string $pays, string $numero): string
    {
        $numero = ltrim($numero, '0');
        if (strlen($numero) === 9) {
            $numero = $numero[0] . ' ' . implode(' ', str_split(substr($numero, 1), 2));
        }

        return self::INDICATIFS[$pays] . ' ' . $numero;
    }

    // Algorithme de Luhn : repère une faute de frappe dans un numéro de carte
    public static function numeroCarteValide(string $numero): bool
    {
        $somme = 0;
        foreach (str_split(strrev($numero)) as $i => $chiffre) {
            $chiffre = (int) $chiffre;
            if ($i % 2 === 1) {
                $chiffre *= 2;
                if ($chiffre > 9) {
                    $chiffre -= 9;
                }
            }
            $somme += $chiffre;
        }

        return $somme % 10 === 0;
    }

    // Garde seulement les options vraiment proposées pour cette motorisation.
    // Pour chaque type obligatoire (couleur, jantes...), il en faut une : sinon on prend celle de série.
    public static function optionsChoisies(Motorisation $motorisation, array $ids)
    {
        $ids = array_map('intval', $ids);
        $proposees = $motorisation->options()->get();
        $choisies = collect();

        foreach ($proposees->groupBy('typeoption') as $groupe) {
            $cochees = $groupe->filter(fn ($o) => in_array($o->idoption, $ids));

            if ($groupe->first()->pivot->estobligatoire) {
                // Une seule option possible : celle cochée, sinon celle « Inclus », sinon la première
                $choisies->push(
                    $cochees->first()
                    ?? $groupe->first(fn ($o) => $o->pivot->tarification === 'Inclus')
                    ?? $groupe->first()
                );
            } elseif ($groupe->first()->typeoption === self::TYPE_EXCLUSIF) {
                // Comme sur tesla.com : la Conduite automatique contient déjà l'Autopilot amélioré,
                // on ne garde donc que la plus complète (la plus chère) des deux
                $choisies = $choisies->merge($cochees->sortByDesc(fn ($o) => (float) $o->pivot->prixoption)->take(1));
            } else {
                // Options facultatives (attelage, conduite automatique...) : toutes celles cochées
                $choisies = $choisies->merge($cochees);
            }
        }

        return $choisies->sortBy('idoption')->values();
    }

    // Prix du véhicule = prix de la motorisation + options à prix fixe (les abonnements sont payés chaque mois)
    public static function prixTotal(Motorisation $motorisation, $options)
    {
        return $motorisation->prixbase + $options
            ->filter(fn ($o) => $o->pivot->tarification === 'Prix fixe')
            ->sum(fn ($o) => (float) $o->pivot->prixoption);
    }
}
