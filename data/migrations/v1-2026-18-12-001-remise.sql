-- ============================================================
-- Remise de longue durée (sur le total des nuits d'un séjour)
-- ============================================================

CREATE TABLE statut_demande (
    id      INTEGER PRIMARY KEY,
    libelle TEXT NOT NULL
);

CREATE TABLE remise_longue_duree (
    id  INTEGER PRIMARY KEY,
    nom TEXT NOT NULL,
    etat INTEGER NOT NULL DEFAULT 2 REFERENCES statut_demande(id)
);

CREATE TABLE remise_longue_duree_palier (
    id                     INTEGER PRIMARY KEY,
    id_mere INTEGER NOT NULL
                           REFERENCES remise_longue_duree(id) ON DELETE CASCADE,
    nombre_nuit_min             INTEGER NOT NULL CHECK (nombre_nuit_min > 0),
    nombre_nuit_max             INTEGER,                    -- NULL = pas de borne haute
    remise                 INTEGER NOT NULL CHECK (remise BETWEEN 0 AND 100),
    CHECK (nombre_nuit_max IS NULL OR nombre_nuit_max > nombre_nuit_min)
);

CREATE TABLE remise_fidelite (
    id  INTEGER PRIMARY KEY,
    nom TEXT NOT NULL,
    etat INTEGER NOT NULL DEFAULT 2 REFERENCES statut_demande(id)
);

CREATE TABLE remise_fidelite_palier (
    id                 INTEGER PRIMARY KEY,
    id_mere INTEGER NOT NULL
                       REFERENCES remise_fidelite(id) ON DELETE CASCADE,
    nombre_sejour_min         INTEGER NOT NULL CHECK (nombre_sejour_min > 0),
    nombre_sejour_max         INTEGER,                        -- NULL = pas de borne haute
    remise             INTEGER NOT NULL CHECK (remise BETWEEN 0 AND 100),
    CHECK (nombre_sejour_max IS NULL OR nombre_sejour_max > nombre_sejour_min)
);