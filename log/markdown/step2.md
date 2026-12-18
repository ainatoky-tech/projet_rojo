| N° | Exigence |
|---|---|
| R5 | **Saison**, selon la date de chaque nuit : <br>• **haute (150 %)** : du 15 juillet au 15 septembre, et du 15 décembre au 5 janvier ; <br>• **moyenne (120 %)** : du 1er mai au 14 juillet, et du 16 septembre au 30 novembre ; <br>• **basse (100 %)** : le reste (6 janvier au 30 avril, 1er au 14 décembre). Bornes incluses. |
| R6 | **Week-end** : les nuits du **vendredi** et du **samedi** sont majorées de 20 %. La majoration se **multiplie** avec la saison. Prix d'une nuit = `base × saison% × week-end% / 10 000`, arrondi à l'ariary le plus proche (0,5 vers le haut). |
| R7 | **Séjour minimal** : **5 nuits** si au moins une nuit tombe entre le 24 décembre et le 1er janvier (inclus). Sinon **3 nuits** si au moins une nuit est de haute saison. Sinon 1 nuit. L'exigence la plus forte s'applique. |
| R8 | **Remise de longue durée** sur le total des nuits : 10 % à partir de 7 nuits, 15 % à partir de 14 nuits. |
| R9 | **Remise de fidélité** : 5 % pour un client ayant au moins 2 séjours terminés, 8 % à partir de 5 séjours terminés. **Elle ne s'applique pas** si au moins une nuit du séjour est de haute saison. Un séjour terminé est une réservation `CONFIRMEE` dont le départ est à la date du jour ou avant. Le courriel identifie le client (majuscules et espaces autour ignorés). |
| R10 | Les remises **ne se cumulent pas** : on applique la plus forte. En cas d'égalité de pourcentage, la remise de longue durée est retenue. Remise en ariary = `sous_total × pourcentage / 100`, arrondie à l'ariary le plus proche (0,5 vers le haut). |
| R11 | **Taxe de séjour** : 2 000 Ar par **adulte** et par nuit, comptée sur les **7 premières nuits** seulement. Les enfants sont exonérés. La taxe n'est jamais remisée et se paie **sur place**. |
| R12 | **Acompte** (payé en ligne) : 30 % du **net** (total des nuits après remise, hors taxe), **arrondi au millier d'ariary supérieur**, sans dépasser le net. Si l'arrivée est dans **moins de 7 jours** (à la date du jour), le **net entier** est exigé. |

Vocabulaire : **sous-total** = somme des prix des nuits ; **net** = sous-total − remise ; **total** = net + taxe.

# Tarification

> **Message de Mme Voahangy.** « Maintenant les prix. Ils changent selon la saison, et le week-end coûte plus cher. Les séjours longs ont une remise, mes clients fidèles aussi, mais je ne veux pas tout cumuler sinon je perds de l'argent. À Noël, personne ne vient pour une nuit. Et je veux un acompte. »

## Travail demandé

1. Complétez la route `POST /devis` : après les contrôles du niveau 1, elle contrôle le séjour minimal (R7) puis calcule le devis (R5, R6, R8 à R12).
2. Le devis affiche : nombre de nuits, sous-total, remise (type et pourcentage), net, taxe de séjour, total et acompte, avec le détail nuit par nuit.
3. Le nombre de séjours terminés du client (R9) se compte en base à partir de son courriel et de la date du jour.

**Ordre de calcul conseillé.** Écrivez-le sur une feuille avant de coder :

```
nuits → prix de chaque nuit → sous-total
      → remise de durée ?  remise de fidélité (sauf haute saison) ? → la plus forte
      → net → taxe → total → acompte
```

## Jeux d'essai

Date du jour simulée : **2026-12-18**, sauf indication. Les clients inconnus (adresse quelconque) n'ont aucun séjour terminé. Deux adultes, sauf indication.

**Prix d'une nuit** (Vanille, 180 000 Ar) : jeudi 4 février 2027 : 180 000 ; vendredi 5 février 2027 : 216 000 ; vendredi 16 juillet 2027 : 324 000.

| | Bungalow, séjour, client | Nuits | Sous-total | Remise | Net | Taxe | Acompte |
|---|---|---|---|---|---|---|---|
| A | Vanille, 4 → 7 février 2027, inconnu | 3 | 612 000 | aucune | 612 000 | 12 000 | 184 000 |
| B | Vanille, 8 → 15 février 2027, inconnu | 7 | 1 332 000 | longue durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| C | idem B, `faly@exemple.mg` (8 % possible) | 7 | 1 332 000 | longue durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| D | Vanille, 8 → 13 février 2027, `faly@exemple.mg`, 3 adultes + 1 enfant | 5 | 936 000 | fidélité 8 % : 74 880 | 861 120 | 30 000 | 259 000 |
| D2 | Vanille, 8 → 13 février 2027, `rakoto@exemple.mg` | 5 | 936 000 | fidélité 5 % : 46 800 | 889 200 | 20 000 | 267 000 |
| E | Vanille, 13 → 18 juillet 2027, `faly@exemple.mg` | 5 | 1 350 000 | aucune (haute saison) | 1 350 000 | 20 000 | 405 000 |
| F | Baobab, 1er → 15 mars 2027, inconnu | 14 | 3 700 000 | longue durée 15 % : 555 000 | 3 145 000 | 28 000 | 944 000 |
| G | Baobab, 1er → 11 mars 2027, inconnu, **date du jour 2027-02-26** | 10 | 2 600 000 | longue durée 10 % : 260 000 | 2 340 000 | 28 000 | 2 340 000 (net entier, arrivée dans moins de 7 jours) |
| H | Vanille, 28 décembre 2027 → 3 janvier 2028, inconnu, 2 adultes + 2 enfants | 6 | 1 728 000 | aucune | 1 728 000 | 24 000 | 519 000 |

**Séjour minimal** (Vanille, inconnu) : 24 → 27 décembre 2027 : refus (5 nuits minimum) ; 14 → 16 juillet 2027 : refus (3 nuits minimum, la nuit du 15 est de haute saison) ; 20 → 23 décembre 2027 : accepté.

**Question 3.** Dans l'exemple C, la remise de fidélité est écartée. Dans l'exemple E, elle n'existe pas du tout. Expliquez la différence entre « non cumulable » (R10) et « non applicable » (R9).

**Question 4.** Dans l'exemple F, la taxe est de 28 000 Ar pour 14 nuits. Pourquoi ?

---

# calcule à effectuer 
> Rappel : on compte sur le type de jours pas sur la durée/nombre de jours que compose le séjours
saison , weekend , séjour long (remise) , fidélisation (remise) : prix variable mais la remise est non cumulatif 
**VARIATION DE PRIX R5:**
cela dépend entièrement des saisons(selon leur majoration en %) et du weekend(majoré 20%) 
- vérifier si on est dans les hautes saisons et on prend ensuite leur majoration 
- pour les calcules   ex : bungalow Vanilla 180000Ar la nuitée représente le prix à 100% (son prix normal)
ex : 
**standart**: considérons le fait que le séjours est tombé dans la haute saison de 15/07 au 15/12 2026
calcule normale du séjours disons 7 jours et qu'il inclue le weekend 
- on compte le nombre de nuit non weekend et on applique les prix saisonier = 180000 + (180000 * 20%)
- on compte ensuite le nombre de nuit qu'on multiplie avec le jours non weekend : prix saisonnier * jours non weekend 
- on ajoute ensuite les nuits de weekend la nuit du vendredi et samedi et on applique = prix saisonier 
