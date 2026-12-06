// Configurateur (page /vehicules/{id}/commander) : galerie, couleur de la photo, prix en direct, détails des options
var formulaire = document.getElementById('config');
var photos = document.querySelectorAll('.config-photo');
var points = document.querySelectorAll('[data-point]');
var choix = formulaire.querySelectorAll('input[name^="options"]');
var photoActive = 0;

// Prix au format français : 45990 => « 45 990 € »
function euros(montant, decimales) {
    return montant.toLocaleString('fr-FR', { minimumFractionDigits: decimales || 0, maximumFractionDigits: decimales || 0 }) + ' €';
}

// --- Galerie : flèches et points ---
function afficherPhoto(index) {
    photoActive = (index + photos.length) % photos.length;
    photos.forEach(function (photo, i) { photo.classList.toggle('actif', i === photoActive); });
    points.forEach(function (point, i) { point.classList.toggle('actif', i === photoActive); });
}

document.querySelectorAll('[data-galerie]').forEach(function (fleche) {
    fleche.addEventListener('click', function () { afficherPhoto(photoActive + Number(fleche.dataset.galerie)); });
});
points.forEach(function (point) {
    point.addEventListener('click', function () { afficherPhoto(Number(point.dataset.point)); });
});

// --- Photos dans la couleur choisie (vues extérieures seulement) ---
photos.forEach(function (photo) {
    photo.dataset.original = photo.src;
    // Si la photo de cette couleur n'existe pas, on remet celle d'origine
    photo.addEventListener('error', function () { photo.src = photo.dataset.original; });
});

function changerCouleur(slug) {
    photos.forEach(function (photo) {
        var fichier = photo.dataset.fichier || '';
        if (/-(exterieur|profil|arriere|jantes)\.jpg$/.test(fichier) && !/sieges-arriere/.test(fichier)) {
            photo.src = window.configurateur.dossierCouleurs + '/' + slug + '/' + fichier;
        }
    });
}

// --- Mise à jour du prix, du résumé et du texte sous les pastilles ---
function mettreAJour() {
    var total = Number(document.getElementById('prix-total').dataset.base);
    var mensuel = 0;
    var resume = [window.configurateur.motorisation];

    choix.forEach(function (input) {
        if (!input.checked) return;
        total += Number(input.dataset.prix || 0);
        mensuel += Number(input.dataset.mensuel || 0);
        resume.push(input.dataset.nom);
        if (input.dataset.couleur) changerCouleur(input.dataset.couleur);
    });

    // Sous chaque rangée de pastilles : nom, prix et description de la pastille cochée
    document.querySelectorAll('.option-section').forEach(function (section) {
        var cochee = section.querySelector('.pastille input:checked');
        if (!cochee) return;
        section.querySelector('[data-affiche="nom"]').textContent = cochee.dataset.nom;
        section.querySelector('[data-affiche="prix"]').textContent = cochee.dataset.prixTexte;
        section.querySelector('[data-affiche="description"]').textContent = cochee.dataset.description;
    });

    document.getElementById('prix-total').textContent = euros(total);
    document.getElementById('resume').textContent = resume.join(' • ');
    document.getElementById('prix-detail').textContent = 'Prix comptant'
        + (mensuel > 0 ? ' + ' + euros(mensuel, 2) + '/mois' : '')
        + ' • Livraison estimée : ' + window.configurateur.livraison;
}

choix.forEach(function (input) {
    input.addEventListener('change', function () {
        // Un seul choix à la fois dans l'aide à la conduite (la Conduite automatique contient déjà l'Autopilot amélioré)
        if (input.checked && input.dataset.exclusif) {
            choix.forEach(function (autre) {
                if (autre !== input && autre.dataset.exclusif === input.dataset.exclusif) autre.checked = false;
            });
        }

        // Comme sur tesla.com, la galerie montre la vue concernée (jantes, intérieur...)
        if (input.dataset.vue) {
            photos.forEach(function (photo, i) {
                if ((photo.dataset.fichier || '').endsWith('-' + input.dataset.vue + '.jpg')) afficherPhoto(i);
            });
        }

        mettreAJour();
    });
});
mettreAJour();

// --- Changement de motorisation : on garde les options déjà choisies (celles qui existent aussi sur l'autre version) ---
document.querySelectorAll('.version-carte').forEach(function (carte) {
    carte.addEventListener('click', function (e) {
        e.preventDefault();
        var url = carte.getAttribute('href');
        choix.forEach(function (input) {
            if (input.checked) url += '&options[]=' + encodeURIComponent(input.value);
        });
        window.location.href = url;
    });
});

// --- Fenêtre « Détails des fonctionnalités » ---
document.querySelectorAll('[data-ouvrir]').forEach(function (bouton) {
    bouton.addEventListener('click', function () { document.getElementById(bouton.dataset.ouvrir).showModal(); });
});
document.querySelectorAll('.option-fenetre').forEach(function (fenetre) {
    fenetre.querySelector('[data-fermer]').addEventListener('click', function () { fenetre.close(); });
    // Un clic à côté de la fenêtre la ferme aussi
    fenetre.addEventListener('click', function (e) { if (e.target === fenetre) fenetre.close(); });
});
