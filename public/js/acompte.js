// Paiement de l'acompte (page /commande, client connecté).
// Le CSS cache déjà les blocs qui ne concernent pas le choix (carte ou Stripe, carte enregistrée ou nouvelle) ;
// ici on désactive leurs champs pour qu'ils ne soient ni obligatoires ni envoyés tant qu'ils sont cachés.
(function () {
    var formulaire = document.getElementById('acompte');
    if (!formulaire) {
        return;
    }

    function estCochee(id) {
        var caseLiee = document.getElementById(id);
        // Case absente (ex. pas de Stripe pour un compte business) ou cachée : comme décochée
        return !!caseLiee && caseLiee.checked && !caseLiee.disabled;
    }

    function mettreAJour() {
        // data-si="id" : bloc affiché si la case est cochée ; data-sauf="id" : affiché si elle ne l'est pas
        formulaire.querySelectorAll('[data-si], [data-sauf]').forEach(function (bloc) {
            var visible = bloc.dataset.si ? estCochee(bloc.dataset.si) : !estCochee(bloc.dataset.sauf);
            bloc.querySelectorAll('input, select').forEach(function (champ) {
                champ.disabled = !visible;
                if (champ.hasAttribute('data-requis')) champ.required = visible;
            });
        });
    }

    formulaire.querySelectorAll('input[type="radio"]').forEach(function (champ) {
        // Deux passages : la nouvelle carte est dans le bloc carte, qui dépend du mode de paiement
        champ.addEventListener('change', function () {
            mettreAJour();
            mettreAJour();
        });
    });
    mettreAJour();
    mettreAJour();

    // Paiement refusé par le serveur : on montre le message d'erreur (le panneau défile, il serait caché en bas)
    var erreurs = document.getElementById('acompte-erreurs');
    if (erreurs && !erreurs.hidden) {
        erreurs.scrollIntoView({ block: 'center' });
    }

    // Message rouge sous un champ (le même texte que celui renvoyé par le serveur)
    function signaler(champ, message) {
        champ.classList.add('acompte-champ-manquant');
        var texte = champ.parentNode.querySelector('.acompte-manquant');
        if (!texte) {
            texte = document.createElement('span');
            texte.className = 'commande-erreur acompte-manquant';
            champ.parentNode.appendChild(texte);
        }
        texte.textContent = message;
    }

    function effacer(champ) {
        champ.classList.remove('acompte-champ-manquant');
        var texte = champ.parentNode.querySelector('.acompte-manquant');
        if (texte) {
            texte.remove();
        }
    }

    // Algorithme de Luhn : repère une faute de frappe dans un numéro de carte
    function luhn(chiffres) {
        var somme = 0;
        chiffres.split('').reverse().forEach(function (c, i) {
            var n = Number(c);
            if (i % 2 === 1) {
                n *= 2;
                if (n > 9) n -= 9;
            }
            somme += n;
        });
        return somme % 10 === 0;
    }

    // Avant l'envoi : chaque information obligatoire (et affichée) qui manque ou qui est fausse est signalée,
    // et le paiement n'est pas envoyé. Le serveur refait toutes les vérifications de toute façon.
    formulaire.addEventListener('submit', function (evenement) {
        var problemes = []; // [champ, message]
        formulaire.querySelectorAll('[required]').forEach(function (champ) {
            effacer(champ);
            if (!champ.disabled && champ.value.trim() === '') {
                problemes.push([champ, champ.dataset.message || 'Ce champ est obligatoire.']);
            }
        });

        // Nouvelle carte remplie : numéro faux (algorithme de Luhn, comme le serveur) ou carte expirée
        var numero = document.getElementById('acompte_numero');
        var mois = document.getElementById('acompte_mois');
        var annee = document.getElementById('acompte_annee');
        if (numero && !numero.disabled && problemes.length === 0) {
            var chiffres = numero.value.replace(/[\s-]+/g, '');
            if (!/^[0-9]{13,19}$/.test(chiffres) || !luhn(chiffres)) {
                problemes.push([numero, "Le numéro de carte n'est pas valide."]);
            }
            var maintenant = new Date();
            if (Number(annee.value) === maintenant.getFullYear() && Number(mois.value) < maintenant.getMonth() + 1) {
                problemes.push([mois, 'La carte est expirée.']);
            }
        }

        if (problemes.length > 0) {
            evenement.preventDefault();
            problemes.forEach(function (probleme) {
                signaler(probleme[0], probleme[1]);
            });
            erreurs.textContent = "Le paiement n'a pas été effectué : " + (problemes.length === 1
                ? problemes[0][1]
                : problemes.length + ' informations sont manquantes ou incorrectes.');
            erreurs.hidden = false;
            erreurs.scrollIntoView({ block: 'center' });
            problemes[0][0].focus({ preventScroll: true });
        }
    });

    // Le message disparaît dès que le champ est rempli
    formulaire.addEventListener('input', function (evenement) {
        if (evenement.target.classList.contains('acompte-champ-manquant') && evenement.target.value.trim() !== '') {
            effacer(evenement.target);
        }
    });
    formulaire.addEventListener('change', function (evenement) {
        if (evenement.target.classList.contains('acompte-champ-manquant') && evenement.target.value.trim() !== '') {
            effacer(evenement.target);
        }
    });
})();
