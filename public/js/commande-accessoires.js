// Commande des accessoires du panier (page /panier/commande).
// data-si="id" : bloc affiché si la case est cochée ; data-sauf="id" : affiché si elle ne l'est pas.
// Les champs d'un bloc caché sont désactivés : ils ne sont ni obligatoires ni envoyés.
(function () {
    var formulaire = document.getElementById('commande-accessoires');
    if (!formulaire) {
        return;
    }

    function estCochee(id) {
        var caseLiee = document.getElementById(id);
        // Case absente ou elle-même dans un bloc caché : comme décochée
        return !!caseLiee && caseLiee.checked && !caseLiee.disabled;
    }

    function mettreAJour() {
        formulaire.querySelectorAll('[data-si], [data-sauf]').forEach(function (bloc) {
            var visible = bloc.dataset.si ? estCochee(bloc.dataset.si) : !estCochee(bloc.dataset.sauf);
            bloc.hidden = !visible;
            bloc.querySelectorAll('input, select').forEach(function (champ) {
                champ.disabled = !visible;
                if (champ.hasAttribute('data-requis')) champ.required = visible;
            });
        });
    }

    formulaire.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function (champ) {
        // Deux passages : un bloc peut dépendre d'une case placée dans un autre bloc
        champ.addEventListener('change', function () {
            mettreAJour();
            mettreAJour();
        });
    });
    mettreAJour();
    mettreAJour();
})();