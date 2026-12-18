# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** RANDRIANASOLO Mbola Itokiana Olivier
**Numéro étudiant :** ETU4379
**Binôme avec :** ANDRIAMASY Tokin'Ny Aina Razoson (ETU4034)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 10h50 | Assistant | Différence BEGIN vs BEGIN IMMEDIATE | Gardée | Rien, noté vite fait | Test rapide 2 connexions | `9be2e9a` |
| 2 | 12h30 | Assistant | Calcul devis | Rejetée | Utilisait des flottants, refait en int | 5 fév Vanille | `9be2e9a` |
| 3 | 13h40 | Assistant | Tests fidélité | Modifiée | Enlevé un cas faux en haute saison | Exemples C, D, D2, E | `9be2e9a` |
| 4 | 12h15 | Gemini | Check index.php et POST /devis | Modifiée | Ajout import Disponibilite + garde bungalow | Test navigateur (avec faute de frappe 72027 puis corrigé) | `9be2e9a` |
| 5 | 13h15 | Gemini | Idée pour annuler sans le niveau 2 | Gardée | Gardé juste l'idée de séparer annuler() | Lu R13/R14 vite fait | à faire |

## Bilan personnel

1. Les flottants m'ont piégé sur le devis au début.
2. BEGIN IMMEDIATE avant la vérif ça évite les doublons.
3. En testant sur le site j'ai tapé 10/02/72027 par erreur, au moins ça a montré qu'il n'y avait qu'un message.
4. Pour l'annulation je verrai quand j'ai le temps de coder la route.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.