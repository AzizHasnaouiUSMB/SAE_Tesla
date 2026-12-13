// Page accessoires : à chaque lettre tapée, on n'affiche que les accessoires
// dont le nom commence par le texte de la recherche (sans tenir compte des majuscules ni des accents)
(function () {
    const champ = document.getElementById('recherche-accessoires');
    const aucun = document.getElementById('recherche-aucun');
    const accessoires = document.querySelectorAll('.accessoire[data-nom]');

    if (!champ) {
        return;
    }

    // « Câble » devient « cable » : la recherche « c » trouve aussi les noms avec « C » ou « Ç »
    const normaliser = (texte) => texte.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

    champ.addEventListener('input', function () {
        const recherche = normaliser(champ.value);
        let visibles = 0;

        accessoires.forEach(function (accessoire) {
            const correspond = normaliser(accessoire.dataset.nom).startsWith(recherche);
            accessoire.hidden = !correspond;
            if (correspond) {
                visibles++;
            }
        });

        aucun.hidden = visibles > 0;
    });
})();
