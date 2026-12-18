INSERT INTO remise_longue_duree (id, nom, etat) VALUES
    (1, 'Remise de longue durée', 2);

INSERT INTO remise_longue_duree_palier
    (id, id_mere, nombre_nuit_min, nombre_nuit_max, remise) VALUES
    (1, 1, 7,  14,   10),
    (2, 1, 14, NULL, 15);

INSERT INTO remise_fidelite (id, nom, etat) VALUES
    (1, 'Remise de fidélité', 2);

INSERT INTO remise_fidelite_palier
    (id, id_mere, nombre_sejour_min, nombre_sejour_max, remise) VALUES
    (1, 1, 2, 5,    5),
    (2, 1, 5, NULL, 8);