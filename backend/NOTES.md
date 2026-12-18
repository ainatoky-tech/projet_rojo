# Notes du binôme

**Binôme :** RANDRIANASOLO Mbola Itokiana Olivier (ETU4379) et ANDRIAMASY Tokin'Ny Aina Razoson (ETU4034)
**Groupe / classe :** L3 Informatique — IT University Madagascar

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | X | |
| 2 | | X |
| 3 | X | X |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
- `Disponibilite` : vérifie en une requête SQL paramétrée les conflits avec les réservations `CONFIRMEE` et les fermetures (en ignorant une réservation optionnelle pour modification).
- `Validateur` / `ValidateurDemande` : contrôle le format des dates (R1), l'existence du bungalow, la capacité (R3) et les bornes de séjour (R4).
- `TarifNuit` : calcule le prix d'une nuit selon la saison (R5) et la majoration week-end (R6) en arithmétique entière.
- `Devis` : applique le séjour minimal (R7), les remises non cumulables (R8–R10), la taxe de séjour (R11) et l'acompte (R12).
- `AnnulationReservation` : gère l'annulation logique (R13–R14), les pénalités/remboursements/restes dus et la transaction `BEGIN IMMEDIATE` (isolée du module de réservation d'ETU4034).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ du client A le jour J et arrivée du client B le jour J | Autorisé (bornes semi-ouverttes `[arrivée, départ[`) | Test Ylang 16 → 18 janvier 2027 après 10 → 14 janvier 2027 |
| 2 | R1 / 2.4 | Date inexistante (30 février 2027) | Refus isolé (sans cumuler les autres erreurs) | Requête `curl` sur `POST /devis` |
| 3 | R9 / R10 | Client fidèle (5 séjours) avec au moins une nuit en haute saison | Remise de fidélité non applicable (pas d'avantage fidélité) | Exemple E (Vanille, 13 → 18 juillet 2027, `faly@exemple.mg`) |
| 4 | R12 | Arrivée dans moins de 7 jours par rapport à la date simulée | Acompte porté au net entier (plafonné au net) | Exemple G (date simulée `2027-02-26`, arrivée `2027-03-01`) |
| 5 | R13 / R14 / 2.4 | Double annulation ou annulation à la date de départ / après | Refus avec `ROLLBACK` / maintien du statut `ANNULEE` | Second clic sur **Annuler** sur une ligne déjà `ANNULEE` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. **Condition de chevauchement :** `debut1 < fin2 && fin1 > debut2` (en bornes semi-ouverttes `[arrivée, départ[`, un départ au jour `J` et une arrivée au jour `J` ne se chevauchent pas).
   ```text
   10      12   13   14   15   16         20
   [================= P1 =================)
                 [========= P2 =========)      -> chevauchement
                      [===== P2' =====)       -> pas de conflit