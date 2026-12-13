-- Tâche 19 : paiement de l'acompte par un prestataire de paiement (Stripe).
-- Ajoute le mode de paiement « Stripe » (les autres modes ne changent pas).
-- À exécuter sur le schéma "db_SAE".

set search_path to "db_SAE";

insert into modepaiement (idmodepaiement, libellemodepaiement)
select coalesce(max(idmodepaiement), 0) + 1, 'Stripe'
from modepaiement
where not exists (select 1 from modepaiement where libellemodepaiement = 'Stripe');

-- La séquence suit l'identifiant ajouté à la main
select setval(pg_get_serial_sequence('modepaiement', 'idmodepaiement'), (select max(idmodepaiement) from modepaiement));
