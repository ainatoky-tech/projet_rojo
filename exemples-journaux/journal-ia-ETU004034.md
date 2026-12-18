# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** ANDRIAMASY Tokin'Ny Aina Razoson
**Numéro étudiant :** ETU4034
**Binôme avec :** RANDRIANASOLO Mbola Itokiana Olivier (ETU4379) 

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h45 | Assistant Google Gemini | Architecture et calcul entier des saisons, tarifs de nuit et séjour minimal (R5-R7) | Modifiée | Adaptation des noms de méthodes et vérification des bornes de dates | Cas A (4→7 fév) et séjour minimal Noël (24→27 déc : refus) | `f72877e` |
| 2 | 13h10 | Assistant Google Gemini | Calcul complet du devis (R8-R12) et don du code correctif pour l'erreur 404 Apache/Flight | Modifiée | Ajout de l'import `TarifNuit`, suppression du `else` erroné et configuration `.htaccess` | Vérification complète des jeux d'essai A à H sur la page | `2f4867f` |
| 3 | 14h45 | Assistant Google Gemini | Réservation atomique avec `BEGIN IMMEDIATE` (R15), route `POST /reserver` et script `concurrence.php` | Modifiée | Intégration avec `ValidateurDemande` et `Disponibilite` du binôme, et adaptation des chemins Docker | Double réservation bloquée dans `concurrence.php` et tests d'annulation Niveau 3 | `b7e8e35` |


## Bilan personnel

1. l'import `use Bungalows\TarifNuit;` manquait du fait que le namespace dans TarifNuit à été omis
2. problème de .htdaccess résolu par l'ajout de ``RewriteRule ^(.*)$ index.php [QSA,L]`` à cause de l'erreur 404 retourné par le navigateur
3. R11 (taxe de séjour de 2 000 Ar par adulte et par nuit, plafonnée aux 7 premières nuits uniquement, enfants exonérés) et R6 (majoration week-end vendredi/samedi multipliée avec la saison) Des rêgles que je peux expliqué.
4.  L'intérêt de `BEGIN IMMEDIATE` en SQLite pour poser un verrou d'écriture dès le début de la transaction et empêcher deux réservations simultanée

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
