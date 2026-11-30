// Pages de connexion et de création de compte

// --- Œil : afficher / masquer le mot de passe ---
// L'icône œil coche une case cachée ; selon la case, le champ passe de « password » à « text »
document.querySelectorAll('.toggle-pwd-checkbox').forEach(function (caseOeil) {
    var champ = caseOeil.parentElement.querySelector('.pwd-input');

    caseOeil.addEventListener('change', function () {
        champ.type = caseOeil.checked ? 'text' : 'password';
    });
});

// --- Règles du mot de passe, vérifiées à chaque caractère tapé ---
// (le serveur les revérifie dans InscriptionController)
var regles = {
    longueur: /^.{8,}$/u,
    lettre: /[a-zA-Z]/,
    chiffre: /[0-9]/,
    special: /[^a-zA-Z0-9]/
};
var lignes = document.querySelectorAll('[data-regle]');

if (lignes.length > 0) {
    var motDePasse = document.getElementById('password');

    var verifierRegles = function () {
        lignes.forEach(function (ligne) {
            var respectee = regles[ligne.dataset.regle].test(motDePasse.value);
            ligne.classList.toggle('valide', respectee);
        });
    };

    motDePasse.addEventListener('input', verifierRegles);
    verifierRegles(); // au cas où le navigateur a déjà rempli le champ
}
