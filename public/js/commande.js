// Formulaire de commande du visiteur (page /commande).
// Le CSS cache déjà les blocs qui ne concernent pas le type de compte choisi ; ici on désactive
// leurs champs pour qu'ils ne soient ni obligatoires ni envoyés tant qu'ils sont cachés.
var formulaireCompte = document.getElementById('commande-compte');

function mettreAJourBlocs() {
    // data-si="id" : bloc affiché si la case est cochée ; data-sauf="id" : affiché si elle ne l'est pas
    formulaireCompte.querySelectorAll('[data-si], [data-sauf]').forEach(function (bloc) {
        var caseLiee = document.getElementById(bloc.dataset.si || bloc.dataset.sauf);
        // Une case elle-même cachée (ex. « Identique » pour un compte personnel) compte comme décochée
        var cochee = caseLiee.checked && !caseLiee.disabled;
        var visible = bloc.dataset.si ? cochee : !cochee;

        bloc.querySelectorAll('input, select').forEach(function (champ) {
            champ.disabled = !visible;
            if (champ.hasAttribute('data-requis')) champ.required = visible;
        });
    });
}

formulaireCompte.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function (champ) {
    champ.addEventListener('change', function () {
        // Deux passages : la case « Identique » dépend du type de compte, et l'adresse dépend de cette case
        mettreAJourBlocs();
        mettreAJourBlocs();
    });
});
mettreAJourBlocs();
mettreAJourBlocs();
