# Notes du binôme

**Binôme :** RANDRIANASOLO Mbola Itokiana Olivier (ETU4379) et ANDRIAMASY Tokin'Ny Aina Razoson (ETU4034)
**Groupe / classe :** P18 groupe B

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
- `ReservationService` : orchestre la validation complète, le calcul du devis et l'insertion en base dans une transaction verrouillée (`BEGIN IMMEDIATE`) empêchant les doubles réservations (R15).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ du client A le jour J et arrivée du client B le jour J | Autorisé (bornes semi-ouverttes `[arrivée, départ[`) | Test Ylang 16 → 18 janvier 2027 après 10 → 14 janvier 2027 |
| 2 | R1 / 2.4 | Date inexistante (30 février 2027) | Refus isolé (sans cumuler les autres erreurs) | Requête `curl` sur `POST /devis` |
| 3 | R9 / R10 | Client fidèle (5 séjours) avec au moins une nuit en haute saison | Remise de fidélité non applicable (pas d'avantage fidélité) | Exemple E (Vanille, 13 → 18 juillet 2027, `faly@exemple.mg`) |
| 4 | R12 | Arrivée dans moins de 7 jours par rapport à la date simulée | Acompte porté au net entier (plafonné au net) | Exemple G (date simulée `2027-02-26`, arrivée `2027-03-01`) |
| 5 | R13 / R14 / 2.4 | Double annulation ou annulation à la date de départ / après | Refus avec `ROLLBACK` / maintien du statut `ANNULEE` | Second clic sur **Annuler** sur une ligne déjà `ANNULEE` |
| 6 | R15 | Deux clients réservent le même bungalow au même instant | Verrouillage dès la lecture via `BEGIN IMMEDIATE` | Script `concurrence.php` avec deux connexions SQLite |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. **Condition de chevauchement :** `debut1 < fin2 && fin1 > debut2` (en bornes semi-ouvertes `[arrivée, départ[`, un départ au jour `J` et une arrivée au jour `J` ne se chevauchent pas).
   ```text
   10      12   13   14   15   16         20
   [================= P1 =================)
                 [========= P2 =========)      -> chevauchement
                      [===== P2' =====)       -> pas de conflit
   ```

2. **Arrivée le jour d'un départ :** Une nuit correspond à l'occupation du bungalow du soir au lendemain matin. Dans la vie réelle, le client qui part libère le bungalow le matin (ex. 11h), le ménage est effectué, et le client suivant s'installe l'après-midi du même jour (ex. 14h). Refuser cette transition laisserait le bungalow vide toute la nuit suivante sans raison.

3. **Différence entre « non cumulable » (R10) et « non applicable » (R9) :**
   - *Non applicable (R9 — exemple E)* : une condition d'éligibilité n'est pas remplie (au moins une nuit tombe en haute saison), donc la remise de fidélité est supprimée (`0 %`), même si le client a 5 séjours terminés et aucune autre remise.
   - *Non cumulable (R10 — exemple C)* : les deux remises sont bien valides (10 % longue durée et 8 % fidélité), mais elles ne s'additionnent pas (`10 % + 8 % ≠ 18 %`) : seule la plus avantageuse (10 %) est appliquée.

4. **Taxe de 28 000 Ar pour 14 nuits (exemple F) :** D'après la règle R11, la taxe de séjour (2 000 Ar par adulte et par nuit, soit `2 000 × 2 = 4 000 Ar/nuit`) est plafonnée aux **7 premières nuits** du séjour (`4 000 × 7 = 28 000 Ar`). Les 7 nuits suivantes sont exonérées.

5. **Arrivée le 14 juillet vs le 15 juillet annulée 13 jours avant :** D'après R14, seule la **nuit d'arrivée** détermine le barème d'annulation. Le 14 juillet est en saison moyenne (seuils normaux : 13 jours est entre 7 et 13 → **30 %**), tandis que le 15 juillet est le premier jour de haute saison (seuils doublés : 13 jours est inférieur au seuil de 14 jours et tombe dans la tranche 4 à 13 → **70 %**).

6. **Pourquoi ne pas faire un `DELETE` à l'annulation :** Supprimer la ligne effacerait toute trace comptable et historique. Deux informations perdues :
   - Les montants financiers liés à l'annulation (`verse`, `penalite`, `remboursement` et la date `annulee_le`).
   - L'historique de réservation du client et du bungalow en cas de vérification ou de litige.

7. **Séquence de double réservation et rôle de `BEGIN IMMEDIATE` :**
   ```text
   Client A                           Base SQLite                          Client B

      |                                    |                                  |
      |-- SELECT disponibilité ----------->|                                  |
      |<-- Libre (0 conflit) --------------|                                  |
      |                                    |<-- SELECT disponibilité ---------|
      |                                    |--- Libre (0 conflit) ----------->|
      |-- INSERT réservation ------------->|                                  |
      |                                    |<-- INSERT réservation -----------|
      |                         [DOUBLE RÉSERVATION !]                        |
   ```
   `BEGIN IMMEDIATE` pose immédiatement un verrou exclusif d'écriture (`RESERVED`) sur la base SQLite dès le début de la transaction (avant même le `SELECT`). Client B est bloqué dès son `BEGIN IMMEDIATE` tant que Client A n'a pas exécuté `COMMIT` ou `ROLLBACK` ; lorsqu'il passe ensuite, la réservation de A est déjà enregistrée et le contrôle de disponibilité refuse la demande de B.

## Bogue le plus instructif

- **Symptôme :** Lors du test de la route `POST /devis`, le serveur renvoyait une erreur `404 Not Found` sur `/devis` alors que la page d'accueil `/` s'affichait correctement.
- **Cause :** Le projet tournait sous Apache dans un conteneur Docker sans règle de réécriture d'URL pour rediriger les routes Flight PHP vers `public/index.php` (contrairement au serveur interne `php -S`), et l'import `use Bungalows\TarifNuit;` manquait lors de la fusion du niveau 2.
- **Correction :** Ajout de l'import `TarifNuit` dans `public/index.php` et création d'un fichier `public/.htaccess` avec `RewriteRule ^(.*)$ index.php [QSA,L]` après activation de `mod_rewrite`.