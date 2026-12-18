-- ============================================================
-- Taxe de séjour
--   montant_adulte : Ar par adulte et par nuit
--   nb_nuits_max   : plafond de nuits taxables
--   enfants_exoneres : 1 = enfants exonérés, 0 = taxés
-- ============================================================
CREATE TABLE taxe_sejour (
    id               INTEGER PRIMARY KEY,
    nom              TEXT    NOT NULL,
    montant_adulte   INTEGER NOT NULL CHECK (montant_adulte >= 0),
    nb_nuits_max     INTEGER NOT NULL CHECK (nb_nuits_max > 0),
    etat             INTEGER NOT NULL REFERENCES statut_demande(id)
);

INSERT INTO taxe_sejour
    (nom, montant_adulte, nb_nuits_max, etat)
VALUES
    ('Taxe de séjour standard', 2000, 7, 2);


-- ============================================================
-- Acompte (paiement en ligne)
--   pourcentage_base  : % du net en régime normal
--   arrondi_unite     : arrondi supérieur au multiple de cette unité
--   delai_jours       : si arrivée < delai_jours à partir d'aujourd'hui
--   pourcentage_delai : % appliqué dans ce cas (100 = net entier)
-- ============================================================
CREATE TABLE acompte (
    id                INTEGER PRIMARY KEY,
    nom               TEXT    NOT NULL,
    pourcentage_base  INTEGER NOT NULL CHECK (pourcentage_base BETWEEN 0 AND 100),
    arrondi_unite     INTEGER NOT NULL CHECK (arrondi_unite > 0),
    delai_jours       INTEGER NOT NULL CHECK (delai_jours >= 0),
    pourcentage_delai INTEGER NOT NULL CHECK (pourcentage_delai BETWEEN 0 AND 100),
    etat              INTEGER NOT NULL REFERENCES statut_demande(id)
);

INSERT INTO acompte
    (nom, pourcentage_base, arrondi_unite, delai_jours, pourcentage_delai, etat)
VALUES
    ('Acompte standard', 30, 1000, 7, 100, 2);