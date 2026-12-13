-- Réduit le regroupement « Meilleures ventes » à 6 accessoires (un par famille de produits).
-- Les autres regroupements (ex. « Idées cadeaux ») ne sont pas modifiés.
-- À exécuter sur le schéma "db_SAE".

set search_path to "db_SAE";

-- Accessoires gardés en meilleures ventes :
--   1  Wall Connector            (Recharge)
--   9  Télécommande-clé          (Model 3)
--   7  Tapis toutes saisons Model Y (Model Y)
--   10 T-shirt Optimus homme     (Homme)
--   11 Sweat-shirt Tesla femme   (Femme)
--   16 Model 3 miniature 1:18    (Lifestyle)
delete from regrouper_accessoire ra
using regroupement g
where g.idregroupement = ra.idregroupement
  and g.libelleregroupement = 'Meilleures ventes'
  and ra.idaccessoire not in (1, 9, 7, 10, 11, 16);
