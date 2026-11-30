// Carrousel de la page /vehicules : flèches, points et défilement automatique
var piste = document.querySelector('.carrousel-piste');
var points = document.querySelectorAll('.point');
var nbSlides = points.length;
var courant = 0;

function afficher(index) {
    // On revient au début après la dernière diapositive (et inversement)
    courant = (index + nbSlides) % nbSlides;

    // On décale la piste de 100 % par diapositive
    piste.style.transform = 'translateX(-' + (courant * 100) + '%)';

    // Le point de la diapositive affichée devient blanc
    points.forEach(function (point, i) {
        point.classList.toggle('actif', i === courant);
    });
}

document.getElementById('precedent').addEventListener('click', function () {
    afficher(courant - 1);
});

document.getElementById('suivant').addEventListener('click', function () {
    afficher(courant + 1);
});

points.forEach(function (point, i) {
    point.addEventListener('click', function () {
        afficher(i);
    });
});

// Diapositive suivante toutes les 7 secondes
setInterval(function () {
    afficher(courant + 1);
}, 7000);

afficher(0);
