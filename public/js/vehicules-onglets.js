// Onglets des versions sur la page d'un modèle
var onglets = document.querySelectorAll('.onglet');

onglets.forEach(function (onglet) {
    onglet.addEventListener('click', function () {
        // On désactive tous les onglets et on cache toutes les versions
        onglets.forEach(function (o) {
            o.classList.remove('actif');
            document.getElementById('version-' + o.dataset.version).classList.add('cache');
        });

        // On active l'onglet cliqué et on affiche sa version
        onglet.classList.add('actif');
        document.getElementById('version-' + onglet.dataset.version).classList.remove('cache');
    });
});
