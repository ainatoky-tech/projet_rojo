# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RANDRIANASOLO Mbola Itokiana Olivier
**Numéro étudiant :** ETU4379
**Binôme avec :** ANDRIAMASY Tokin'Ny Aina Razoson (ETU4034)
## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 10h45 | 1 | Condition de chevauchement entre deux périodes (R2) | `4e1f9a2` | Tableau à la main : 4 cas sur 4 | Dessin de deux segments fait sur papier avant de coder |
| 2 | 18/12 11h05 | 1 | Requête SQL de disponibilité, réservations confirmées | `b73c0d8` | Ylang 13 → 15 janvier : refus | Réservation annulée encore bloquante, filtre sur le statut ajouté |
| 3 | 18/12 11h55 | 1 | Fermetures dans la disponibilité | `7d8e3f4` | Vanille 8 → 10 mars : accepté | Bornes identiques à celles des réservations |
| 4 | 18/12 12h15 | 1 | Validation de la demande (R1, R3, R4) dans `ValidateurDemande` | `4957b5c` | `10/02/72027` (refus unique), Ylang 2a+1e (3/2 refus) | Hash de nettoyage de dépôt sur `journal-ETU2` à remplacer par le commit code exact si besoin |
| 5 | 18/12 12h35 | 1 | Intégration de `POST /devis` dans `public/index.php` | `4957b5c` | Vérification navigateur sur `localhost:8000` | Correction `new ValidateurDemande()` et garde `$verif['bungalow'] !== null` |
| 6 | 18/12 13h30 | 2 | Séjour minimal (R7) | `d4c2e76` | 24 → 27 décembre 2027 : refus | La boucle sur les nuits ne s'arrête pas à la première nuit de haute saison |
| 7 | 18/12 14h10 | 2 | Remises, non-cumul, fidélité (R8 à R10) | `3b5a8f1` | Exemples C, D, D2, E | Fidélité absente en haute saison, testée sur E |
| 8 | 18/12 14h40 | 2 | Taxe et acompte (R11, R12) | `f6e07c3` | Exemples G et H | Acompte arrondi au millier supérieur |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `91d2e6c` | Le contrôle de date mélange lecture et règle métier : séparer | `2a6b9c0` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-2` | `688ddfe29f4c5cd4de37f3763685aae90840020c` |
| 2 | `niveau-2` | `f6e07c3` |
| 3 | | |
