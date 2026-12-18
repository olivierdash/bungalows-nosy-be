-- Drop de l'ancienne vue + de l'ancienne table
DROP TABLE IF EXISTS saison_haute;

-- Table des saisons : plusieurs lignes par type (périodes récurrentes chaque année).
-- Les dates sont au format 'MM-DD' (année-agnostique) ; bornes incluses.
-- Si date_debut > date_fin, la période chevauche l'année (ex. 12-15 → 01-05).
CREATE TABLE saison (
    id          INTEGER PRIMARY KEY,
    nom         TEXT    NOT NULL CHECK (nom IN ('HAUTE','MOYENNE','BASSE')),
    coefficient INTEGER NOT NULL CHECK (coefficient > 0),   -- 150, 120, 100
    date_debut  TEXT    NOT NULL CHECK (date_debut GLOB '[0-1][0-9]-[0-3][0-9]'),
    date_fin    TEXT    NOT NULL CHECK (date_fin   GLOB '[0-1][0-9]-[0-3][0-9]'),
    CHECK (date_debut <> date_fin)
);

INSERT INTO saison (nom, coefficient, date_debut, date_fin) VALUES
    ('HAUTE',   150, '07-15', '09-15'),
    ('HAUTE',   150, '12-15', '01-05'),
    ('MOYENNE', 120, '05-01', '07-14'),
    ('MOYENNE', 120, '09-16', '11-30'),
    ('BASSE',   100, '01-06', '04-30'),
    ('BASSE',   100, '12-01', '12-14');

CREATE INDEX idx_saison_nom ON saison(nom);