-- Casquettes et bonnets pour homme (boutique Tesla) : catégorie Vêtements > Homme > Casquettes et bonnets (id 40)
BEGIN;

-- Les noms de la boutique Tesla dépassent 30 caractères
ALTER TABLE "db_SAE".accessoire ALTER COLUMN nomaccessoire TYPE varchar(100);

-- Les compteurs d'id doivent être au-dessus des id déjà utilisés
SELECT setval('"db_SAE".accessoire_idaccessoire_seq', GREATEST((SELECT max(idaccessoire) FROM "db_SAE".accessoire), (SELECT last_value FROM "db_SAE".accessoire_idaccessoire_seq)));
SELECT setval('"db_SAE".variante_idvariante_seq', GREATEST((SELECT max(idvariante) FROM "db_SAE".variante), (SELECT last_value FROM "db_SAE".variante_idvariante_seq)));
SELECT setval('"db_SAE".caracteristique_idcaracteristique_seq', GREATEST((SELECT max(idcaracteristique) FROM "db_SAE".caracteristique), (SELECT last_value FROM "db_SAE".caracteristique_idcaracteristique_seq)));
SELECT setval('"db_SAE".photo_idphoto_seq', GREATEST((SELECT max(idphoto) FROM "db_SAE".photo), (SELECT last_value FROM "db_SAE".photo_idphoto_seq)));

CREATE TEMP TABLE nouveaux (nom text, description text) ON COMMIT DROP;
INSERT INTO nouveaux VALUES
('Casquette souple réglable avec emblème', 'Cette casquette souple réglable avec emblème allie une coupe classique à des détails modernes. Elle est dotée d''un emblème Tesla en 3D et d''une fermeture par boucle métallique personnalisée. Sa conception très souple résiste à l''abrasion et le bandeau intérieur comprend un rembourrage matelassé pour plus de confort et une meilleure évacuation de l''humidité. La visière est fabriquée entièrement à partir de bouteilles en plastique recyclées. 100 % coton.'),
('Casquette Roadster', 'Feu vert pour le lancement. La casquette Roadster arbore le logo « Roadster » avec une ombre portée dorée sur le devant. À l''arrière, elle présente des perforations découpées au laser inspirées du design des sièges, un badge Tesla et une fermeture snapback réglable. Fabriquée à partir de polyester (97 %) et d''élasthanne (3 %).'),
('Casquette réglable Semi', 'Inspirée du Semi, cette casquette de camionneur arbore le logo Semi sur le devant, le logo « T » de Tesla sur le côté et un dos en maille respirante avec une fermeture réglable. Composition : 100 % polyester.'),
('Casquette trucker Cybercab', 'Inspirée par la présentation du Cybercab, cette casquette trucker arbore un emblème Cybercab en relief assorti à l''extérieur doré du véhicule sur le devant, une languette de réglage à l''arrière ainsi qu''une partie en mesh respirante. Fabriquée en coton (97 %) et élasthanne (3 %).'),
('Bonnet à revers avec logo T', 'Fabriqué en acrylique et oléfine de belle qualité, ce bonnet à revers avec logo T ultra doux est un classique. Conçu pour plus de confort et de durabilité, ce bonnet en tricot stretch est résistant aux empilements, au rétrécissement, aux étirements et aux taches. Le logo T 3D en TPU est flexible et possède une esthétique satinée et métallisée.');

-- 1. Accessoires (on n'ajoute pas un nom qui existe déjà)
INSERT INTO "db_SAE".accessoire (nomaccessoire, descriptionaccessoire)
SELECT n.nom, n.description FROM nouveaux n
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".accessoire a WHERE a.nomaccessoire = n.nom);

-- 2. Classement dans Vêtements > Homme > Casquettes et bonnets
INSERT INTO "db_SAE".classer (idaccessoire, idcategorie)
SELECT a.idaccessoire, 40 FROM "db_SAE".accessoire a JOIN nouveaux n ON n.nom = a.nomaccessoire
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".classer c WHERE c.idaccessoire = a.idaccessoire AND c.idcategorie = 40);

-- 3. Variantes : couleur, prix et stock (taille unique => idtaille vide). Stock 0 = épuisé.
INSERT INTO "db_SAE".variante (idaccessoire, idtaille, idcouleur, prixvariante, quantitestock)
SELECT a.idaccessoire, NULL, co.idcouleur, v.prix, v.stock
FROM (VALUES
    ('Casquette souple réglable avec emblème', 'Noir', 35.00, 24),
    ('Casquette souple réglable avec emblème', 'Gris', 35.00, 0),
    ('Casquette Roadster', 'Noir', 40.00, 18),
    ('Casquette Roadster', 'Blanc', 40.00, 12),
    ('Casquette réglable Semi', 'Noir', 40.00, 15),
    ('Casquette trucker Cybercab', 'Noir', 40.00, 0),
    ('Bonnet à revers avec logo T', 'Gris', 20.00, 0),
    ('Bonnet à revers avec logo T', 'Noir', 20.00, 0),
    ('Bonnet à revers avec logo T', 'Blanc', 20.00, 0)
) AS v(nom, couleur, prix, stock)
JOIN "db_SAE".accessoire a ON a.nomaccessoire = v.nom
JOIN "db_SAE".couleur co ON co.libellecouleur = v.couleur
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".variante x WHERE x.idaccessoire = a.idaccessoire AND x.idcouleur = co.idcouleur);

-- 4. Photos : la couleur est dans le nom du fichier (…-noir-1.jpg)
INSERT INTO "db_SAE".photo (idmotorisation, idaccessoire, url, libellephoto)
SELECT NULL, a.idaccessoire, '/images/accessoires/' || p.fichier, p.libelle
FROM (VALUES
    ('Casquette souple réglable avec emblème', 'casquette-souple-reglable-avec-embleme-noir-1.jpg', 'Photo principale'),
    ('Casquette souple réglable avec emblème', 'casquette-souple-reglable-avec-embleme-gris-1.jpg', 'Photo principale'),
    ('Casquette souple réglable avec emblème', 'casquette-souple-reglable-avec-embleme-gris-2.jpg', 'Photo de détail'),
    ('Casquette souple réglable avec emblème', 'casquette-souple-reglable-avec-embleme-gris-3.jpg', 'Photo de détail'),
    ('Casquette Roadster', 'casquette-roadster-noir-1.jpg', 'Photo principale'),
    ('Casquette Roadster', 'casquette-roadster-noir-2.jpg', 'Photo de détail'),
    ('Casquette Roadster', 'casquette-roadster-noir-3.jpg', 'Photo de détail'),
    ('Casquette Roadster', 'casquette-roadster-blanc-1.jpg', 'Photo principale'),
    ('Casquette Roadster', 'casquette-roadster-blanc-2.jpg', 'Photo de détail'),
    ('Casquette Roadster', 'casquette-roadster-blanc-3.jpg', 'Photo de détail'),
    ('Casquette réglable Semi', 'casquette-reglable-semi-noir-1.jpg', 'Photo principale'),
    ('Casquette réglable Semi', 'casquette-reglable-semi-noir-2.jpg', 'Photo de détail'),
    ('Casquette réglable Semi', 'casquette-reglable-semi-noir-3.jpg', 'Photo de détail'),
    ('Casquette trucker Cybercab', 'casquette-trucker-cybercab-noir-1.jpg', 'Photo principale'),
    ('Casquette trucker Cybercab', 'casquette-trucker-cybercab-noir-2.jpg', 'Photo de détail'),
    ('Casquette trucker Cybercab', 'casquette-trucker-cybercab-noir-3.jpg', 'Photo de détail'),
    ('Bonnet à revers avec logo T', 'bonnet-a-revers-avec-logo-t-noir-1.jpg', 'Photo principale'),
    ('Bonnet à revers avec logo T', 'bonnet-a-revers-avec-logo-t-noir-2.jpg', 'Photo de détail'),
    ('Bonnet à revers avec logo T', 'bonnet-a-revers-avec-logo-t-gris-1.jpg', 'Photo principale'),
    ('Bonnet à revers avec logo T', 'bonnet-a-revers-avec-logo-t-blanc-1.jpg', 'Photo principale')
) AS p(nom, fichier, libelle)
JOIN "db_SAE".accessoire a ON a.nomaccessoire = p.nom
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".photo x WHERE x.url = '/images/accessoires/' || p.fichier);

-- 5. Caractéristiques (table caracteristique) et lien avec l'accessoire (table decrire)
CREATE TEMP TABLE carac (nom text, libelle text) ON COMMIT DROP;
INSERT INTO carac VALUES
    ('Casquette souple réglable avec emblème', 'Emblème Tesla brodé en 3D'),
    ('Casquette souple réglable avec emblème', 'Fermeture réglable par boucle métallique'),
    ('Casquette souple réglable avec emblème', 'Bandeau intérieur matelassé anti-transpiration'),
    ('Casquette souple réglable avec emblème', 'Visière en plastique recyclé'),
    ('Casquette souple réglable avec emblème', 'Matière : 100 % coton'),
    ('Casquette Roadster', 'Perforations découpées au laser à l''arrière'),
    ('Casquette Roadster', 'Fermeture snapback réglable'),
    ('Casquette Roadster', 'Matière : 97 % polyester, 3 % élasthanne'),
    ('Casquette réglable Semi', 'Dos en maille respirante'),
    ('Casquette réglable Semi', 'Fermeture réglable'),
    ('Casquette réglable Semi', 'Matière : 100 % polyester'),
    ('Casquette trucker Cybercab', 'Emblème Cybercab doré en relief'),
    ('Casquette trucker Cybercab', 'Dos en maille respirante'),
    ('Casquette trucker Cybercab', 'Matière : 97 % coton, 3 % élasthanne'),
    ('Bonnet à revers avec logo T', 'Logo T en 3D en TPU satiné'),
    ('Bonnet à revers avec logo T', 'Tricot stretch résistant au rétrécissement'),
    ('Bonnet à revers avec logo T', 'Matière : acrylique et oléfine');

INSERT INTO "db_SAE".caracteristique (libellecaracteristique)
SELECT DISTINCT c.libelle FROM carac c
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".caracteristique x WHERE x.libellecaracteristique = c.libelle);

INSERT INTO "db_SAE".decrire (idaccessoire, idcaracteristique)
SELECT a.idaccessoire, x.idcaracteristique
FROM carac c
JOIN "db_SAE".accessoire a ON a.nomaccessoire = c.nom
JOIN "db_SAE".caracteristique x ON x.libellecaracteristique = c.libelle
WHERE NOT EXISTS (SELECT 1 FROM "db_SAE".decrire d WHERE d.idaccessoire = a.idaccessoire AND d.idcaracteristique = x.idcaracteristique);

-- Vérification
SELECT a.idaccessoire, a.nomaccessoire,
       (SELECT string_agg(co.libellecouleur || ' ' || v.quantitestock, ', ' ORDER BY v.idvariante) FROM "db_SAE".variante v JOIN "db_SAE".couleur co USING (idcouleur) WHERE v.idaccessoire = a.idaccessoire) AS stock,
       (SELECT count(*) FROM "db_SAE".photo p WHERE p.idaccessoire = a.idaccessoire) AS photos,
       (SELECT count(*) FROM "db_SAE".decrire d WHERE d.idaccessoire = a.idaccessoire) AS caracteristiques
FROM "db_SAE".accessoire a JOIN "db_SAE".classer c USING (idaccessoire) WHERE c.idcategorie = 40 ORDER BY 1;
COMMIT;
