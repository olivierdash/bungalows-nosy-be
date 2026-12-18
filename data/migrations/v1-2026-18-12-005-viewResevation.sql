CREATE VIEW v_remiselongueduree AS
SELECT
    mere.id             AS id_mere,
    mere.nom            AS nom_mere,
    mere.etat,
    fille.id            AS id_paliINSERT INTO remise_longue_duree (id, nom, etat) VALUES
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
    (2, 1, 5, NULL, 8);er,
    fille.nombre_nuit_min,
    fille.nombre_nuit_max,
    fille.remise
FROM remise_longue_duree mere
JOIN remise_longue_duree_palier fille ON fille.id_mere = mere.id
WHERE mere.etat = 2;

CREATE VIEW v_remisefidelite AS
SELECT
    mere.id                 AS id_mere,
    mere.nom                AS nom_mere,
    mere.etat,
    fille.id                AS id_palier,
    fille.nombre_sejour_min,
    fille.nombre_sejour_max,
    fille.remise
FROM remise_fidelite mere
JOIN remise_fidelite_palier fille ON fille.id_mere = mere.id
WHERE mere.etat = 2;

CREATE VIEW v_calcul_reservation AS
SELECT
    final.*,
    CAST(MAX(final.rld_pct, final.rf_pct) AS INTEGER)                              AS remise_pct,
    CAST((final.sous_total * MAX(final.rld_pct, final.rf_pct) + 50) / 100
         AS INTEGER)                                                               AS remise_ariary,
    CAST(final.sous_total - (final.sous_total * MAX(final.rld_pct, final.rf_pct) + 50) / 100
         AS INTEGER)                                                               AS net_calcule,
    CAST(final.sous_total - (final.sous_total * MAX(final.rld_pct, final.rf_pct) + 50) / 100
         + final.taxe AS INTEGER)                                                  AS total_a_payer
FROM (
    /* Étage 3 : application des paliers LD et fidélité.
       Liste explicite de colonnes → nb_sejours_termines n'est PAS exposé. */
    SELECT
        base.id_reservation,
        base.id_bungalow,
        base.nom_client,
        base.email,
        base.email_norm,
        base.arrivee,
        base.depart,
        base.adultes,
        base.enfants,
        base.statut,
        base.taxe,
        base.prix_base,
        base.nb_nuits,
        base.sous_total,
        base.haute_saison_presente,
        CAST(COALESCE(MAX(vld.remise), 0) AS INTEGER)                              AS rld_pct,
        CAST(COALESCE(MAX(vrf.remise), 0) AS INTEGER)                              AS rf_pct
    FROM (
        /* Étage 2 : calculs de base + agrégats saisonniers par sous-requêtes. */
        SELECT
            r.id                                                                    AS id_reservation,
            r.id_bungalow,
            r.nom_client,
            r.email,
            TRIM(UPPER(r.email))                                                    AS email_norm,
            r.arrivee,
            r.depart,
            r.adultes,
            r.enfants,
            r.statut,
            r.taxe,
            b.prix_base,
            CAST(julianday(r.depart) - julianday(r.arrivee) AS INTEGER)             AS nb_nuits,

            /* sous_total = somme des prix par nuit selon la saison de la nuit */
            CAST(COALESCE((
                SELECT SUM(CAST(b.prix_base * s.coefficient / 100 AS INTEGER))
                FROM (
                    SELECT a.n + c.n * 10 AS n
                    FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                          UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                          UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
                    CROSS JOIN
                         (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                          UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                          UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) c
                ) nums
                JOIN saison s ON (
                    (s.date_debut <= s.date_fin
                     AND substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5)
                         BETWEEN s.date_debut AND s.date_fin)
                    OR (s.date_debut > s.date_fin
                        AND (substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5) >= s.date_debut
                             OR substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5) <= s.date_fin))
                )
                WHERE nums.n < CAST(julianday(r.depart) - julianday(r.arrivee) AS INTEGER)
            ), 0) AS INTEGER)                                                       AS sous_total,

            /* 1 si AU MOINS UNE nuit du séjour tombe en HAUTE saison */
            CAST(COALESCE((
                SELECT 1
                FROM (
                    SELECT a.n + c.n * 10 AS n
                    FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                          UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                          UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
                    CROSS JOIN
                         (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                          UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                          UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) c
                ) nums
                JOIN saison s ON (
                    (s.date_debut <= s.date_fin
                     AND substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5)
                         BETWEEN s.date_debut AND s.date_fin)
                    OR (s.date_debut > s.date_fin
                        AND (substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5) >= s.date_debut
                             OR substr(date(r.arrivee, '+' || nums.n || ' days'), 6, 5) <= s.date_fin))
                )
                WHERE nums.n < CAST(julianday(r.depart) - julianday(r.arrivee) AS INTEGER)
                  AND s.nom = 'HAUTE'
                LIMIT 1
            ), 0) AS INTEGER)                                                       AS haute_saison_presente,

            /* Séjours terminés du client — sous-requête corrélée classique */
            CAST((
                SELECT COUNT(*)
                FROM reservation r2
                WHERE TRIM(UPPER(r2.email)) = TRIM(UPPER(r.email))
                  AND r2.statut  = 'CONFIRMEE'
                  AND r2.depart <= date('now', 'localtime')
                  AND r2.id     <> r.id
            ) AS INTEGER)                                                           AS nb_sejours_termines
        FROM reservation r
        JOIN bungalow b ON b.id = r.id_bungalow
    ) base
    LEFT JOIN v_remiselongueduree vld
        ON base.nb_nuits >= vld.nombre_nuit_min
       AND (vld.nombre_nuit_max IS NULL
            OR base.nb_nuits < vld.nombre_nuit_max)
    LEFT JOIN v_remisefidelite vrf
        ON base.haute_saison_presente = 0
       AND base.nb_sejours_termines >= vrf.nombre_sejour_min
       AND (vrf.nombre_sejour_max IS NULL
            OR base.nb_sejours_termines < vrf.nombre_sejour_max)
    GROUP BY base.id_reservation
) final;