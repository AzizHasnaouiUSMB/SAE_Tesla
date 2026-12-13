-- Financements proposés selon le modèle et le type de compte (Personnel / Business)
-- À exécuter sur le schéma "db_SAE".

set search_path to "db_SAE";

-- Libellé long affiché dans le configurateur (comme sur tesla.com)
alter table typefinancement add column if not exists libellecomplet varchar(100);

update typefinancement set libellecomplet = 'Location avec option d''achat réduite (LOA) : via partenaire Tesla ou financement propre' where libelletypefinancement = 'LOA';
update typefinancement set libellecomplet = 'Location Longue Durée (LLD) : via partenaire Tesla ou financement propre' where libelletypefinancement = 'LLD';
update typefinancement set libellecomplet = 'Crédit : via partenaire Tesla ou financement propre' where libelletypefinancement = 'Crédit';

-- Un type de financement est proposé pour un modèle et un type de compte
-- (l'achat comptant est toujours possible, il n'est donc pas dans cette table)
create table if not exists etre_propose (
    idmodele integer not null,
    idtypecompte integer not null,
    idtypefinancement integer not null,
    constraint pk_etre_propose primary key (idmodele, idtypecompte, idtypefinancement),
    constraint fk_etre_propose_modele foreign key (idmodele) references modele (idmodele),
    constraint fk_etre_propose_typecompte foreign key (idtypecompte) references typecompte (idtypecompte),
    constraint fk_etre_propose_typefinancement foreign key (idtypefinancement) references typefinancement (idtypefinancement)
);

-- Model 3 : LLD, LOA et Crédit en Personnel comme en Business (relevé sur tesla.com)
insert into etre_propose (idmodele, idtypecompte, idtypefinancement)
select m.idmodele, tc.idtypecompte, tf.idtypefinancement
from modele m, typecompte tc, typefinancement tf
where m.nommodele = 'Model 3'
  and tc.libelletypecompte in ('Personnel', 'Business')
  and tf.libelletypefinancement in ('LLD', 'LOA', 'Crédit')
on conflict do nothing;

-- Model Y : LLD, LOA et Crédit en Personnel comme en Business (relevé sur tesla.com)
-- Model S et Model X : mêmes financements, d'après les anciennes offres de Tesla France (non revérifié sur le site)
insert into etre_propose (idmodele, idtypecompte, idtypefinancement)
select m.idmodele, tc.idtypecompte, tf.idtypefinancement
from modele m, typecompte tc, typefinancement tf
where m.nommodele in ('Model Y', 'Model S', 'Model X')
  and tc.libelletypecompte in ('Personnel', 'Business')
  and tf.libelletypefinancement in ('LLD', 'LOA', 'Crédit')
on conflict do nothing;
