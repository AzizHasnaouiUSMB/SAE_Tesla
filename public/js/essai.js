// Réservation d'un essai (page /essai) : photo du modèle, plan du centre et résumé de la barre du bas
var formulaire = document.getElementById('essai');
var modeles = formulaire.querySelectorAll('input[name="idmodele"]');
var centres = formulaire.querySelectorAll('input[name="idcentre"]');
var date = document.getElementById('essai-date');
var heure = document.getElementById('essai-heure');

function coche(liste) {
    return Array.prototype.find.call(liste, function (input) { return input.checked; });
}

// « 2026-12-07 » + « 10:00 » => « 7 déc. 2026 - 10:00 »
function dateLisible() {
    if (!date.value) return '';
    var jour = new Date(date.value + 'T00:00');
    return jour.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) + ' - ' + heure.value;
}

function mettreAJour() {
    var modele = coche(modeles);
    var centre = coche(centres);

    if (modele) {
        document.getElementById('essai-image').src = modele.dataset.image;
        document.getElementById('barre-modele').textContent = modele.dataset.nom;
    }
    document.getElementById('barre-detail').textContent =
        [dateLisible(), centre ? centre.dataset.nom + ' - ' + centre.dataset.adresse : ''].filter(Boolean).join(' • ');
}

// Changer de modèle : on revient à « Aucune préférence » pour la version
modeles.forEach(function (input) {
    input.addEventListener('change', function () {
        var bloc = input.closest('.essai-modele');
        bloc.querySelector('input[name="idmotorisation"][value=""]').checked = true;
        mettreAJour();
    });
});

// Changer de centre : on met à jour le plan
centres.forEach(function (input) {
    input.addEventListener('change', function () {
        var carte = document.getElementById('essai-carte');
        if (carte) carte.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(input.dataset.adresse) + '&output=embed';
        mettreAJour();
    });
});

date.addEventListener('change', mettreAJour);
heure.addEventListener('change', mettreAJour);
mettreAJour();
