// Fiche d'un article : cliquer sur une miniature l'affiche en grand
var grandePhoto = document.getElementById('produit-photo');
var miniatures = document.querySelectorAll('.produit-miniatures button');

miniatures.forEach(function (miniature) {
    miniature.addEventListener('click', function () {
        grandePhoto.src = miniature.dataset.photo;
        miniatures.forEach(function (m) { m.classList.remove('actif'); });
        miniature.classList.add('actif');
    });
});
