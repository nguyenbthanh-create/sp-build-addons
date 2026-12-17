# Entity/Depense.php

**Rôle** : objet-valeur immuable représentant une ligne de dépense. `date` est une chaîne `YYYY-MM-DD` (pas d'objet `DateTime`, cohérent avec le stockage `DATE` MySQL et le reste du plugin — pas de valeur ajoutée à typer plus fort ici). `montant` est positif par convention (le signe dépense/recette est porté par la table, pas par le nombre).

## Relation

`fournisseurId` référence `sp_compta_fournisseur.id` (voir [Fournisseur.php](Fournisseur.php)) — clé logique, pas de contrainte SQL `FOREIGN KEY` (voir [Database.md](../Database.md)).

## `categorie` / `sousCategorie` (référentiel à deux niveaux, depuis le 08/09/2026)

`categorie` porte un code CERFA (`'60'`, `'61'`...), `sousCategorie` la ligne précise sous ce code (`'fourniture_bureau'`...) — voir [Accounting/Categories.php](../Accounting/Categories.md) pour le référentiel complet. Les deux sont toujours cohérents entre eux : c'est [DepenseScreen](../Admin/DepenseScreen.md) qui garantit ça à la sauvegarde (le formulaire ne soumet que la sous-catégorie, la catégorie est dérivée), pas cette classe.

## En cas de bug

Aucune logique ici — vérifier l'appelant ([DepenseRepository.php](../Repository/DepenseRepository.php)).

## Tests

Pas de test dédié. Exercée indirectement par [DepenseRepositoryTest.php](../../tests/Unit/Repository/DepenseRepositoryTest.php).

## Répartition entre plusieurs projets (17/12/2026)

Une dépense (un ticket, une ligne du relevé, un justificatif) peut être **répartie** en parts : chacune a un projet (ou aucun), un montant et, au besoin, sa propre catégorie. Le **reste** (montant − somme des parts) est une part « sans projet » dans la catégorie de la dépense. Stockage : colonne `repartition` (JSON, `projet_id` en tête) ; `projet_id` de la dépense vaut alors NULL.

- `parts()`, `estRepartie()`, `sommeDesParts()`, `reste()`.
- `Depense::eclater(Depense[])` : remplace chaque dépense répartie par ses parts (objets marqués `estUnePart()`, `montantTotal()` = ticket entier). **À utiliser pour tout calcul** : bilans de projets, catégories du solde, rapport d'AG, export CSV. Les listes (écran Dépenses, mouvements du solde, sauvegarde JSON) gardent la dépense entière.

```gherkin
Scénario: un ticket de 140 € réparti 100 / 30 donne trois lignes (100, 30, reste 10), total inchangé
Scénario: une part sans catégorie prend celle de la dépense
Scénario: une dépense sans parts est rendue telle quelle
Scénario: chaque projet ne compte que sa part, le reste va en fonctionnement courant
```
Tests : `tests/Unit/Entity/DepenseRepartitionTest.php`.

### En cas de bug
- Un projet compte le ticket entier : l'appelant a oublié `Depense::eclater()`.
- Une part a disparu à l'enregistrement : `DepenseScreen::lireParts()` ignore les montants vides ou nuls et les catégories inconnues (la part prend alors la catégorie de la dépense).
