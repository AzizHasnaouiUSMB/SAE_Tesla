<?php

namespace App\Http\Controllers;

use App\Models\CentreTesla;
use App\Models\Essai;
use App\Models\Modele;
use App\Models\Prospect;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EssaiController extends Controller
{
    // On peut réserver de demain à dans 60 jours
    const JOURS_MAX = 60;

    // Page /essai : formulaire de réservation (comme tesla.com/drive)
    public function formulaire(Request $request)
    {
        // Seuls certains modèles peuvent être essayés (colonne « essaipossible »)
        $modeles = Modele::with(['motorisations' => fn ($q) => $q->orderBy('prixbase')])
            ->where('essaipossible', true)
            ->orderBy('idmodele')
            ->get();

        $centres = CentreTesla::with('adresse')->orderBy('idcentre')->get();

        // Pré-remplissage si le visiteur est connecté
        $prospect = Auth::check() ? Prospect::find(Auth::id()) : null;

        return view('essai.reserver', [
            'modeles' => $modeles,
            'centres' => $centres,
            'creneaux' => $this->creneaux(),
            'prospect' => $prospect,
            'modeleChoisi' => (int) $request->query('modele', $modeles->first()?->idmodele),
            'motorisationChoisie' => $request->query('motorisation'),
            'dateMin' => Carbon::tomorrow()->toDateString(),
            'dateMax' => Carbon::today()->addDays(self::JOURS_MAX)->toDateString(),
        ]);
    }

    // Bouton « Planifier » : on enregistre l'essai
    public function reserver(Request $request)
    {
        $donnees = $request->validate([
            'idmodele' => ['required', 'integer', Rule::exists(Modele::class, 'idmodele')->where('essaipossible', true)],
            'idmotorisation' => ['nullable', 'integer'],
            'idcentre' => ['required', 'integer', Rule::exists(CentreTesla::class, 'idcentre')],
            'date' => ['required', 'date', 'after_or_equal:tomorrow', 'before_or_equal:' . Carbon::today()->addDays(self::JOURS_MAX)->toDateString()],
            'heure' => ['required', Rule::in($this->creneaux())],
            'prenom' => ['required', 'string', 'max:50'],
            'nom' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +().-]{6,20}$/'],
        ], [
            'idmodele.*' => 'Choisissez un modèle.',
            'idcentre.*' => 'Choisissez un lieu.',
            'date.after_or_equal' => 'Choisissez une date à partir de demain.',
            'date.before_or_equal' => 'Choisissez une date dans les ' . self::JOURS_MAX . ' prochains jours.',
            'date.required' => 'Choisissez une date.',
            'date.date' => 'Choisissez une date.',
            'heure.*' => 'Choisissez un horaire.',
            'prenom.required' => 'Indiquez votre prénom.',
            'nom.required' => 'Indiquez votre nom.',
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'telephone.regex' => 'Le numéro de téléphone n\'est pas valide.',
            'max' => 'Ce champ est trop long.',
        ]);

        // La motorisation est facultative (« Aucune préférence ») et doit appartenir au modèle choisi
        $modele = Modele::findOrFail($donnees['idmodele']);
        $idMotorisation = $modele->motorisations()->where('idmotorisation', $donnees['idmotorisation'] ?? 0)->value('idmotorisation');

        $dateHeure = Carbon::parse($donnees['date'] . ' ' . $donnees['heure']);

        // Un seul essai par créneau dans un même centre
        $pris = Essai::where('idcentre', $donnees['idcentre'])->where('dateheure', $dateHeure)->exists();
        if ($pris) {
            return back()->withInput()->withErrors(['heure' => 'Ce créneau est déjà réservé dans ce centre. Choisissez un autre horaire.']);
        }

        $essai = DB::transaction(function () use ($donnees, $idMotorisation, $dateHeure) {
            $prospect = $this->trouverProspect($donnees);

            return Essai::create([
                'idmodele' => $donnees['idmodele'],
                'idmotorisation' => $idMotorisation,
                'idcentre' => $donnees['idcentre'],
                'idprospect' => $prospect->idprospect,
                'dateheure' => $dateHeure,
            ]);
        });

        session(['essai.id' => $essai->idessai]);

        return redirect()->route('essai.confirmation');
    }

    // Page /essai/confirmation : résumé de l'essai réservé
    public function confirmation()
    {
        $essai = Essai::with(['modele', 'motorisation', 'centre.adresse'])->find(session('essai.id'));

        if (!$essai) {
            return redirect()->route('essai');
        }

        return view('essai.confirmation', ['essai' => $essai]);
    }

    // Horaires proposés : de 9h00 à 18h00, toutes les 30 minutes
    private function creneaux(): array
    {
        $creneaux = [];
        for ($minutes = 9 * 60; $minutes <= 18 * 60; $minutes += 30) {
            $creneaux[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }
        return $creneaux;
    }

    // Le visiteur connecté réserve pour lui ; sinon on retrouve le prospect par son e-mail, ou on le crée
    private function trouverProspect(array $donnees): Prospect
    {
        if (Auth::check()) {
            return Prospect::findOrFail(Auth::id());
        }

        $prospect = Prospect::whereRaw('lower(email) = ?', [mb_strtolower($donnees['email'])])->first();
        if ($prospect) {
            return $prospect;
        }

        $prospect = new Prospect();
        $prospect->prenomprospect = $donnees['prenom'];
        $prospect->nomprospect = $donnees['nom'];
        $prospect->email = $donnees['email'];
        $prospect->numtel = $donnees['telephone'] ?? null;
        $prospect->save();

        return $prospect;
    }
}
