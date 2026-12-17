# Journal général — Développement plugins TKD Claude

Ce fichier est le journal de **contexte et d'environnement** du projet, à la différence des fichiers `REALISATION.md`/`EVOLUTION.md` de chaque plugin (qui parlent du code). Il répond à la question « où en est-on, sur quelle machine, avec quel Git, et que faut-il faire ensuite ? ». À tenir à jour à chaque changement de machine ou d'environnement.

## 1. Le projet en une phrase

Trois plugins WordPress développés pour le club **TKD Claira** (taekwondo), avec l'aide de Claude Code, hébergés sur OVH (un site de test + un site de production) :

| Plugin | Rôle | Suivi documentaire |
|---|---|---|
| [sp_build](sp_build/) | Gestion complète du club : adhésions, pointage/QR, planning, jury/examens, compétitions, PWA membres, API publique | `CLAUDE.md` + Git local (36 commits) + [REALISATION.md](sp_build/REALISATION.md)/[EVOLUTION.md](sp_build/EVOLUTION.md) créés le 11/09/2026 |
| [sp-compta](sp-compta/) | Trésorerie associative (dépenses, recettes, devis, factures, sponsors) | `CLAUDE.md` très détaillé + `correctif.md` + [REALISATION.md](sp-compta/REALISATION.md)/[EVOLUTION.md](sp-compta/EVOLUTION.md) créés le 11/09/2026 |
| [tkd-cotisations](tkd-cotisations/) | Cotisations, paiements et reçus PDF | Aucun suivi historique retrouvé — [REALISATION.md](tkd-cotisations/REALISATION.md)/[EVOLUTION.md](tkd-cotisations/EVOLUTION.md) créés le 11/09/2026, à alimenter à partir de maintenant |

## 2. Environnement technique

- **Aucun environnement WordPress/PHP local** : d'après les `CLAUDE.md` de `sp_build` et `sp-compta`, il n'y a ni binaire PHP ni WordPress installé dans l'environnement de développement (sandbox Claude Code). Tout se vérifie par relecture attentive du code, puis déploiement réel sur le **site de test OVH**.
- **Déploiement = copie de fichiers (FTP), pas de build** : les trois plugins fonctionnent « sans outillage » — pas de `npm install`, pas de compilation. `sp-compta` a un `composer.json`, mais uniquement pour les tests PHPUnit en développement ; `vendor/` n'est jamais copié sur le site.
- **Deux environnements OVH** : un site de test (utilisé pour valider avant tout déploiement en production) et le site de production du club — confirmé dans `sp_build/CLAUDE.md`.
- **Machine actuelle** (celle où ce journal est écrit, 11/09/2026) : Windows 11, dossier `Developpement plugin TKD Claude`. Aucune configuration Git globale n'existe sur cette machine (`git config --global user.name/user.email` vides) et l'outil `gh` (GitHub CLI) n'est pas installé.

## 3. État Git au 11/09/2026 — le cœur du problème

Voici exactement ce qui a été constaté en explorant ce dossier aujourd'hui :

- **`sp_build/`** a **son propre dépôt Git local**, avec un historique réel et propre : 36 commits, du 01/09/2026 au 10/09/2026, branche `master`, arbre de travail propre (rien en attente). **Mais aucun `remote` n'est configuré** — c'est-à-dire qu'il n'a jamais existé de destination (GitHub, GitLab...) vers laquelle pousser ce dépôt. Ce n'est donc pas un push qui a échoué techniquement : c'est qu'il n'y a jamais eu de dépôt distant créé.
- **`sp-compta/`** et **`tkd-cotisations/`** : **aucun dépôt Git**, ce sont de simples dossiers de fichiers.
- **Le dossier racine** (`Developpement plugin TKD Claude/`) a un dépôt Git tout juste initialisé (aucun commit pour l'instant), qui pour l'instant ne contient rien.
- **Fichiers de documentation manquants** : `sp_build/CLAUDE.md` et `sp-compta/CLAUDE.md` font référence à un dossier `../md/` (juste à côté des plugins, donc à la racine de ce projet) contenant des fichiers importants : `doleances.md`, `01-fonctionnalites.md`, `02-etat-des-lieux.md`, `03-proposition-refonte.md`, `04-journal-modifications.md`, `05-cartographie-css.md`, `06-renouvellement-saison.md`, `07-refonte-init.md`, et `spec-fonctionnelle-module-compta.md`. **Ce dossier `md/` n'existe pas ici.** Il a très probablement été créé et utilisé sur l'autre ordinateur, et n'a jamais été copié/transféré sur celui-ci.

**Conclusion** : le point bloquant n'est pas un push qui a raté, c'est qu'**aucun dépôt distant (GitHub ou autre) n'a jamais été créé pour ce projet**, et qu'**un dossier de documentation (`md/`) existe peut-être uniquement sur l'autre ordinateur**. Tant que ce dossier `md/` n'est pas retrouvé et copié ici, il est possible qu'il y ait des demandes en attente (`doleances.md`) ou des décisions d'architecture (`03-proposition-refonte.md`) invisibles depuis cette machine.

## 4. Plan d'action pour lundi (retour au bureau)

### Étape 0 — avant de toucher à Git : sécuriser les fichiers manquants

Sur l'**autre ordinateur** (celui où le projet a démarré), avant toute manipulation Git, faire une copie de sécurité complète du dossier `Developpement plugin TKD Claude` (ou au moins du dossier `md/` s'il n'existe qu'à côté) sur une clé USB, un espace cloud (OneDrive/Google Drive) ou par email. **Ne rien supprimer sur l'autre ordinateur tant que tout n'est pas confirmé retrouvé ici.**

### Étape 1 — créer un compte GitHub (si pas déjà fait)

GitHub est gratuit, y compris pour des dépôts privés. Créer un compte sur [github.com](https://github.com) si ce n'est pas déjà fait. *(Si un compte existe déjà, passer à l'étape 2.)*

Pour un débutant complet en Git, une alternative plus visuelle à la ligne de commande : **[GitHub Desktop](https://desktop.github.com/)** — une application avec des boutons (« Publish », « Commit », « Push ») plutôt que des commandes à taper. Tout ce qui suit peut aussi se faire avec cette application ; les commandes ci-dessous sont l'équivalent « ligne de commande ».

### Étape 2 — configurer l'identité Git (une seule fois, sur chaque ordinateur)

```bash
git config --global user.name "Votre Nom"
git config --global user.email "votre.email@example.com"
```

### Étape 3 — le piège à éviter : ne pas imbriquer les dépôts Git

`sp_build` a déjà son propre `.git`. Si l'on fait un `git add` depuis le dossier racine sans faire attention, Git essaiera de traiter `sp_build` comme un sous-module cassé au lieu de suivre ses fichiers normalement — source de confusion classique pour un débutant. **La solution la plus simple : un dépôt GitHub séparé par plugin**, plutôt qu'un seul grand dépôt pour tout.

Structure recommandée : **3 dépôts GitHub indépendants**, un par plugin (`sp_build`, `sp-compta`, `tkd-cotisations`). Le dossier racine et ce `JOURNAL.md` peuvent rester simplement en local (pas besoin de Git pour un seul fichier de notes), ou être ajoutés à l'un des trois dépôts si préféré.

### Étape 4 — pousser `sp_build` (le plus simple : il a déjà son historique)

1. Sur github.com, créer un nouveau dépôt vide nommé par exemple `sp_build` (**ne pas** cocher « Add a README », le dépôt local en a déjà un historique).
2. Dans un terminal, se placer dans le dossier `sp_build` puis :

```bash
git remote add origin https://github.com/VOTRE-COMPTE/sp_build.git
```

```bash
git branch -M main
```

```bash
git push -u origin main
```

Les 36 commits et tout l'historique partiront d'un coup — rien à recréer.

### Étape 5 — créer un dépôt et pousser `sp-compta`

1. Sur github.com, créer un nouveau dépôt vide `sp-compta`.
2. Dans le dossier `sp-compta` :

```bash
git init
```

```bash
git add .
```

```bash
git commit -m "Premier commit sp-compta"
```

```bash
git branch -M main
```

```bash
git remote add origin https://github.com/VOTRE-COMPTE/sp-compta.git
```

```bash
git push -u origin main
```

### Étape 6 — même chose pour `tkd-cotisations`

Répéter exactement les commandes de l'étape 5 en remplaçant `sp-compta` par `tkd-cotisations` partout (nom du dépôt GitHub et dossier local).

### Étape 7 — retrouver le dossier `md/` manquant

Une fois le dossier `md/` de l'autre ordinateur récupéré (étape 0), le copier à la racine de `Developpement plugin TKD Claude/` (à côté de `sp_build`, `sp-compta`, `tkd-cotisations`). Vérifier ensuite s'il contient des demandes non traitées (`doleances.md`) à reporter dans les fichiers `EVOLUTION.md` correspondants.

### Ensuite, pour chaque nouvelle session de travail

```bash
git add .
```

```bash
git commit -m "Description courte de ce qui a changé"
```

```bash
git push
```

## 5. Repères pour la suite

- Mettre à jour ce journal à chaque fois que l'environnement change (nouvelle machine, nouveau compte GitHub, dossier retrouvé ou déplacé).
- Mettre à jour `REALISATION.md` de chaque plugin à la fin de chaque session (une ligne datée suffit) — ne pas attendre d'avoir tout oublié.
- Mettre à jour `EVOLUTION.md` dès qu'une idée ou une demande apparaît, même non urgente.

## 6. Refonte ou restructuration progressive ? (avis du 06/10/2026)

Question de l'utilisateur : faut-il réécrire et fusionner tous les plugins en un seul, selon les bonnes pratiques PHP (structure des fichiers, taille, tables…), ou restructurer peu à peu pour sauver le travail fait ?

**Mesures au 06/10/2026** : sp_build ~35 000 lignes (PHP + JS), sp-compta ~10 800, tkd-cotisations ~2 600, claira-tkd-parcours ~2 500 ; une vingtaine de tables. Plus gros fichiers de sp_build : `class-admin.php` 4 900 lignes (menu, réglages, application mobile complète, API), `class-admin-members.php` 4 670, `class-db.php` 3 330. Défauts constatés : fonctionnalités à moitié construites (sondage — rétabli le 06/10 —, notifications push sans moteur d'envoi), doublons (pointage QR, routes d'API), sécurité inégale selon les fichiers.

**Avis : pas de réécriture d'un coup — restructuration progressive, module par module, chaque étape déployable.**
- Contre la réécriture totale : site en production pour un vrai club (des mois de double maintenance, bascule d'un coup, migration de ~20 tables) ; le code contient beaucoup de règles métier apprises sur le terrain (cf. `REALISATION.md`) qu'une réécriture perdrait en partie ; aucun environnement de test local ; une réécriture sans tests ni règles finit comme l'ancien code.
- Fusionner les plugins n'est pas nécessaire en soi : des plugins séparés reliés par des points d'accroche (filtres / actions) sont une bonne pratique WordPress. Le problème est l'organisation **à l'intérieur** de sp_build. Tout au plus, intégrer un jour tkd-cotisations à sp_build comme module.

**Étapes proposées :**
1. **Environnement de test local** (LocalWP, ou au minimum PHP pour vérifier la syntaxe avant déploiement) — levier n°1.
2. **Règles pour tout nouveau code** (déjà suivies depuis septembre) : un module = un fichier qui s'enregistre lui-même, ses tables avec numéro de version, contrôle des droits + nonces partout (modèle : `class-mail-queue.php`).
3. **Découper les gros fichiers quand on y touche** : d'abord sortir l'application mobile de `class-admin.php` (JS/CSS dans de vrais fichiers), puis découper `class-db.php` par domaine.
4. **Ménage** : supprimer les doublons ; terminer ou retirer les fonctionnalités à moitié construites (inventaire à faire).
5. **Gestion unique des évolutions de la base** (au lieu de créations de tables dispersées).
6. Plus tard si utile : espaces de noms + chargement automatique, tests automatiques sur les calculs sensibles (verdict des passages, IK, cotisations).

**Une refonte deviendrait justifiée** si l'architecture empêchait une fonctionnalité importante (ex. plusieurs clubs), si une faille ne pouvait pas se corriger proprement, ou si une version de WordPress/PHP rendait le code incompatible — pas le cas aujourd'hui.

**À faire avant de trancher** : retrouver le dossier `md/` (resté sur l'autre ordinateur, cf. étape 7) — il contient une proposition de refonte déjà rédigée (`03-proposition-refonte.md`, `07-refonte-init.md`) à confronter à cet avis.

## 7. Outils de vérification installés (06/10/2026) — étape 1 du plan

Sur cette machine (Windows 11), installés via `winget` et la méthode officielle de Composer :
- **PHP 8.4.25** (même version que la prod OVH : PHP 8.4.22, MySQL 8.0.46), avec un `php.ini` qui active openssl, mbstring, curl, zip, intl, sodium, fileinfo (dans le dossier du paquet winget `PHP.PHP.8.4`). Sert à vérifier la syntaxe (`php -l`) et à lancer les outils.
- **Composer 2.10.3** (`composer.phar` + `composer.bat` dans le dossier de PHP, donc déjà dans le PATH).
- **Node.js 24 LTS** : vérifier la syntaxe des fichiers JavaScript (`node --check`).
- ⚠️ **Le réseau filaire de cet ordinateur bloque `downloads.php.net` / `windows.php.net`** (redirection vers la page de blocage DNS4EU) : l'installation de PHP s'est faite via le partage de connexion du téléphone. Même chose à prévoir pour une mise à jour de PHP.
- Pas encore installé : **Local** (WordPress local, ~600 Mo) — seulement si une étape le justifie (migrations de base, gros découpages). Décision du 06/10/2026 : **on travaille avec le site de test OVH (staging)** + les outils ci-dessous.

**Hébergement OVH — passage de STARTUP à PERFORMANCE le 07/10/2026** (`tkdclad.cluster021.hosting.ovh.net`, même hébergement pour la prod, le site de test `dev.tkdclaira.fr` et 3 autres sites) :
- Cause : l'éditeur Elementor ne s'ouvrait plus (« Impossible de modifier ? »). Mesuré : l'offre STARTUP ne traitait qu'environ 2 requêtes PHP à la fois (~0,7 s chacune) ; l'éditeur en envoie une trentaine d'un coup → file d'attente, erreurs 500 (Apache), aperçu de la page en échec. Configuration déjà optimale (PHP 8.4, moteur FPM, mode production) : seule l'offre limitait.
- Après passage en PERFORMANCE (2 vCores, 4 Go garantis) : 20 requêtes simultanées en 5,5 s sans erreur (avant : 14 s dont 4 erreurs 500) ; éditeur Elementor de l'accueil ouvert en ~20 s. IP inchangée (188.165.53.185, zone DNS à jour). Option CDN incluse dans l'offre mais non activée (« Option CDN : Non »).

**Site de test OVH (staging) — état au 06/10/2026 :**
- C'est le « site de test » de `sp_build/CLAUDE.md` (pas un troisième environnement).
- Sa base **n'est pas une copie à jour de la prod** : données anciennes, à rafraîchir avant les gros chantiers (export de la base de prod → import sur le test, en ajustant l'adresse du site — `siteurl` / `home` et liens internes).
- **Envoi d'emails non vérifié** : avant tout test, et obligatoirement après une copie de la prod (vraies adresses des familles), couper les envois réels sur le test (WP Mail SMTP → Réglages → Divers → « Ne pas envoyer », ou redirection vers une adresse de l'utilisateur) — sinon vœux d'anniversaire, rappels entraîneurs et file d'envoi écriraient à de vrais adhérents. À prévoir dans le script de copie : remplacer les adresses des adhérents par des adresses factices.
- Accès : l'utilisateur se connectera (navigateur intégré, console OVH ou phpMyAdmin) quand une étape le demandera — ne jamais lui demander ses mots de passe.

Dossier **[outils/](outils/)** à la racine (jamais copié sur le site, `vendor/` non versionné — refaire `composer install` dans `outils/` sur un autre ordinateur) :
- `composer.json` : PHP_CodeSniffer + règles WordPress (WPCS) + PHPCompatibilityWP, PHPStan + extension WordPress.
- `phpcs.xml.dist` : règles de **sécurité** WordPress + **compatibilité PHP 8.4** (le style complet viendra plus tard, module par module).
- `phpstan.neon.dist` (niveau 1 : erreurs franches) + `phpstan-constantes.php` (constantes des plugins).
- **`verifier.ps1`** : à lancer avant chaque déploiement (`.\verifier.ps1`, ou `.\verifier.ps1 -Rapide` pour la seule syntaxe).

**Premier état des lieux (06/10/2026) :**
- Syntaxe : **133 fichiers PHP et 4 fichiers JavaScript sans erreur** (y compris tout le code écrit le 06/10, jusque-là jamais vérifié).
- PHPStan : 17 remarques, dont **un vrai reste de code mort** — `sp_build/includes/class-pdf.php` : l'impression `?sp_cal_print=liste_groupe` appelle `render_liste_groupe()` qui n'existe pas (aucun bouton ne l'utilise ; à supprimer lors du ménage). Le reste : faux positifs (variables des gabarits `templates/`, `$msg` de `class-passages.php`) ou détails (`DOING_AJAX` → `wp_doing_ajax()`, variables inutilisées dans `tkd-cotisations/TkdPDF.php`).
- PHP_CodeSniffer : **aucune incompatibilité PHP 8.4** ; **1 937 remarques de sécurité** à trier, pas autant de failles : 538 noms de table insérés dans les requêtes (faux positifs le plus souvent), 435 affichages non échappés, 503 traitements de formulaire sans vérification de nonce signalée (souvent vérifiée ailleurs), 274 entrées non nettoyées / non « unslash », 97 requêtes non préparées, 57 `wp_redirect` (préférer `wp_safe_redirect`). Ce sera la matière des étapes de ménage, en commençant par les requêtes non préparées et les formulaires sans nonce.

**Audit de sécurité du 07/10/2026 (tri des remarques ci-dessus) :**
- **SQL : aucune faille d'injection.** Les 97 requêtes « non préparées » et les 538 variables insérées dans les requêtes ont été vérifiées : noms de tables, listes d'identifiants forcées en entiers, colonnes écrites en dur, ou requêtes construites par morceaux puis passées dans `prepare()`. Ce sont des faux positifs de l'outil.
- **Actions AJAX et formulaires** : nouveau script `outils/audit-actions.php` (`php audit-actions.php ..`), qui vérifie pour chacune des **114 actions** déclarées si elle contrôle un jeton (nonce) et les droits. Toutes les actions réservées aux utilisateurs connectés sont protégées. Les actions publiques (pointage QR, application entraîneur, réponse aux inscriptions) sont protégées par le PIN du club ou le jeton personnel de l'adhérent (64 caractères aléatoires).
- **API REST (`/wp-json/…`)** : testée en anonyme sur le site réel → toutes les routes refusent sans jeton, PIN ou clé (401 / 403).
- **Un vrai problème trouvé et corrigé** : le calendrier (`sp_cal_get_events`, ouvert aux visiteurs) renvoyait à n'importe qui les anniversaires des adhérents avec nom complet et âge, mineurs compris (cf. `sp_build/REALISATION.md`, 07/10/2026).
- **Un point faible à traiter** : le PIN du pointage (4 chiffres, 5 040 combinaisons, aucune limite d'essais) — cf. `sp_build/EVOLUTION.md`, 07/10/2026.
- Reste à trier : les 435 affichages non échappés (risque de script injecté, surtout là où s'affichent des textes saisis par les familles) — prochaine étape.

---

## 8. Avancement de la restructuration au 07/10/2026 (sp_build)

| Étape du plan (section 6) | État | Détail (voir `sp_build/REALISATION.md`, 07/10/2026) |
|---|---|---|
| 1. Outils de vérification | ✅ | PHP 8.4, Composer, Node, PHPStan, PHPCS ; `outils/verifier.ps1`, `audit-actions.php`, `preparer-deploiement.ps1`, `deplacer-methodes.php`, `comparer-fonctions.php` |
| 2. Règles pour le nouveau code | ✅ | modules autonomes, nonces + droits, tables via `class-schema.php` (règle dans `sp_build/CLAUDE.md`) |
| 3. Découper les gros fichiers | ✅ | phases A (pages admin), C (adhérents), D (requêtes par domaine), B (application de pointage + `assets/pwa/`) — `class-admin.php` 4 934 → 307 lignes, `class-admin-members.php` 4 665 → 396, `class-db.php` 3 334 → 918 ; déplacement pur en *traits*, 0 fonction modifiée |
| 4. Ménage et sécurité | ✅ | fuite des anniversaires corrigée, PIN bloqué après 10 essais (y compris routes de l'extension « SP Pointage QR »), code mort, doublons, calendrier public retiré, 457 affichages triés (aucune faille, 3 oublis corrigés) |
| 5. Gestion unique de la base | ✅ | `class-schema.php` : vérification des tables une fois après chaque déploiement au lieu de ~95 requêtes par page |
| 6. Tests automatiques, espaces de noms | ✅ tests (08/10) | PHPUnit, 32 tests (passages, IK, catégories d'âge) ; espaces de noms non retenus — détail plus bas |

**Tout est en production** (dernière version déployée : `710f384`, vérifiée le 07/10/2026 à 15h55 — pages d'administration, application en mode PIN, hors connexion). Restent à essayer en conditions réelles : le **scan d'une carte QR** et le **lien personnel d'un entraîneur** dans l'application.

**Leçons de déploiement (07/10/2026)** :
- Une panne (« erreur critique ») a été causée par un `class-admin.php` arrivé incomplet sur le serveur → toujours utiliser `outils/preparer-deploiement.ps1` (dossier + tailles exactes), FTP en mode **binaire**, comparer les tailles après l'envoi ; garder un dossier `RESTAURATION_…` le temps de vérifier.
- Copier le **contenu** du dossier de déploiement à sa place, jamais le dossier lui-même sur le serveur.
- La prod et le site de test partagent le même hébergement / FTP : **vérifier le dossier distant** (un envoi est parti sur le site de test au lieu de la prod).
- Les fichiers de restauration se créent avec Git Bash (`git show … > fichier`), pas avec PowerShell 5.1 (`>` ajoute un BOM UTF-8 qui casse le PHP).

**Hébergement** : passé de STARTUP à **PERFORMANCE** (section 7) — l'éditeur Elementor fonctionne de nouveau.

**Site de test (`dev.tkdclaira.fr`)** : protégé par une authentification HTTP (« Staging - Accès restreint ») que le navigateur intégré de l'application ne sait pas ouvrir → vérifications par **Claude in Chrome** (extension installée et reliée le 07/10/2026). Il a reçu le plugin complet `710f384`. Sa base date de la saison précédente (pas de cours en octobre 2026) et sa table `mod237_sp_adhesions_pending` n'a pas les colonnes récentes (ajout impossible, signalé par `class-schema.php`) → à régler lors du rafraîchissement de sa base (copie de la prod avec adresses neutralisées). Emails du site de test : désactivés (« ENVOI DÉSACTIVÉ » de WP Mail SMTP). **→ Base rafraîchie le 08/10/2026** (copie de la prod, voir plus bas).

**Extension « SP Pointage QR » désactivée en prod le 07/10/2026** (pointage pas encore utilisé en ce début de saison, donc directement en prod). Avant : code de prod relu (292 lignes, mêmes 4 routes et même format de réponse que sp_build ; elle contenait un PIN de secours écrit en dur et le préfixe `mod237_` en dur) et aucune autre extension (sp-compta, tkd-cotisations, claira-tkd-parcours) ne l'utilise. Après : routes `/pointage/*` testées (cours du jour, mauvais PIN refusé, scan / rattrapage / lot avec carte inconnue → messages accentués de sp_build), page `/app/` sans erreur, aucune présence enregistrée. **Reste** : confirmer au premier vrai scan d'une carte, puis supprimer l'extension (réactivation en un clic d'ici là si besoin).

**Extension « SP Member Cards (Add-on) » désactivée en prod le 07/10/2026** : premier essai jamais terminé (5 fichiers, ~230 lignes, auteur « Ton Nom »). Sa page `/carte-interactive/?token=` ne montrait jamais de carte (sp_build redirige tout lien `?token=` valide vers la fiche membre) et sa génération de carte PDF + QR ne pouvait pas marcher (bibliothèques `vendor/` jamais installées, aucun lien dans l'administration). sp_build imprime déjà les cartes avec QR (« 🖨️ Cartes membres »). Page « carte-interactive » retirée par l'utilisateur, puis extension désactivée. Vérifié : accueil sans erreur, `/carte-interactive/` en 404, fiche membre complète, anciens liens `/?token=` et `/carte-interactive/?token=` redirigés vers `/fiche-membre/`. **Reste** : supprimer les deux extensions ensemble après un premier vrai scan de carte.

**Ménage des extensions en prod (07–08/10/2026)**, pour éviter toute confusion. Avant chaque suppression : programme de désinstallation lu (aucun ne touche aux tables du club ; seuls Brevo et WPForms effacent leurs propres réglages), dépendances cherchées dans nos 4 extensions, contenus des pages contrôlés.
- **Supprimées par l'utilisateur** : `sp_build_backup` (copie de sp_build du 01/09/2026 = commit `943a50f`, même nom « SportPress Calendar PRO » → risque d'erreur critique si activée par erreur à côté de sp_build ; sans désinstallation), SP Member Cards, Taekwondo Progression Master (« Gemini Dev », remplacée par Claira TKD Parcours), Brevo (les mails passent par WP Mail SMTP, réglé sur Brevo), Login or Logout Menu Item (doublon), SportsPress gratuit (inclus dans SportsPress Pro), Essential Addons, Essential Blocks, Templately.
- **Pages retirées** : `/carte-interactive/` et `/progression/` (affichait le shortcode brut `[tkd_progression]`).
- **À garder** : SportsPress Pro (accueil, 65 joueurs, 20 sponsors ; sp_build lit `sp_player` / `sp_staff`), sp_build, SP Compta, TKD Cotisations, Claira TKD Parcours, Elementor + Pro, WP Mail SMTP, Login Logout Menu, Disable XML-RPC-API.
- **Supprimées ensuite (08/10)** : Insert PHP Code Snippet, Pricing Table by Supsystic, Widget Importer & Exporter, WPForms Lite. Il ne reste que les 10 extensions actives + **SP Pointage QR** (désactivée, à supprimer après le premier vrai scan). Revérifié après : pages publiques, `/app/`, éditeur Elementor, pages d'administration sp_build, fiche membre, pointage — tout fonctionne.
- Vérifié le 08/10 : pages publiques, `/app/`, éditeur Elementor (1,4 s), 9 pages d'administration sp_build, fiche membre, pointage (cours du soir listé), WP Mail SMTP → Brevo : tout fonctionne.

**Étape 6 — tests automatiques (08/10/2026)** :
- **PHPUnit 12** ajouté à `outils/` (`composer.json`, `phpunit.xml.dist`, dossier `outils/tests/`, jamais déployé), lancé par `verifier.ps1` ou `vendor\bin\phpunit`. Les tests chargent les vrais fichiers des plugins **sans WordPress** : `tests/bootstrap.php` remplace les quelques fonctions WordPress utilisées et `$wpdb` (`FauxWpdb`, résultats préparés d'avance, écritures notées) ; méthodes privées appelées par réflexion — **aucune ligne des plugins modifiée pour les tests**.
- **32 tests, 0,1 s** : verdict des passages de grade (18 — keup : majorité, égalité, arbitrage, seuils de notes et mesures ; Poom : moyenne, seuil, plancher, mesure ramenée sur 10), indemnités kilométriques (8 — tarif × km × allers-retours, km exceptionnels, bureau exclu, arrondis), catégories d'âge (6).
- **Défaut trouvé par les tests** : l'âge était calculé en divisant des jours par 365,25 → un enfant né un 1er septembre était classé un an trop jeune certaines années (ex. né le 01/09/2020 : Baby au lieu d'Enfant en 2026), dans sp_build **et** dans TKD Cotisations.
- **Nouvelle règle des catégories (décision de l'utilisateur, 08/10/2026)** : la **classe scolaire à la rentrée**, d'après la seule année de naissance — **Baby = maternelle, Enfant = primaire (CP → CM2), Ado/adulte = collège et plus** ; « Tout âge » pour le Renfo inchangé ; la tranche **« Adulte » (15 ans et plus) n'est plus attribuée** (aucun tarif ne la visait, le reste du site la traitait déjà comme Ado/adulte). Appliquée aux trois endroits : formulaire d'adhésion / renouvellement, bascule de rentrée (sp_build `SpCalPro_DB::categorie_scolaire()` + `annee_saison_categories()` : à partir de juin, la rentrée de septembre suivante), bouton « Recalculer » de TKD Cotisations. Vérifiée par les tests sur 30 rentrées.
- **Déployé en prod le 08/10/2026** : sp_build `75666d1` (3 fichiers) + TKD Cotisations **v1.2.0** (qui contenait aussi, jamais déployé jusque-là, l'historique des rappels de dépôt de chèques du 02/10 — la prod était restée en v1.1.0). Tailles vérifiées, formulaires, page Adhérents, Cotisations → Paramètres, fiche membre : OK.
- **Aucune fiche modifiée par le déploiement** : 16 adhérents de Taekwondo changeront de catégorie quand l'utilisateur lancera la bascule (avec aperçu) ou le recalcul — 8 Baby → Enfant (nés en 2019-2020), 6 Enfant → Ado/adulte (nés en 2014-2015), les 2 « Adulte » → Ado/adulte.
- **Espaces de noms + chargement automatique : non retenus** — renommer toutes les classes des 4 plugins, beaucoup de risque et aucun gain pour le club ; à réserver à du code entièrement nouveau.
- **Leçon** : avant de déployer un fichier d'une autre extension, comparer avec la version **en ligne** (éditeur d'extensions, en lecture) et pas seulement avec git — TKD Cotisations en prod était plus ancienne que le dépôt.

- **Bascule lancée par l'utilisateur le 08/10/2026, vérifiée** : tous les adhérents **actifs** sont dans la catégorie de leur classe — Taekwondo : 18 Baby, 51 Enfant, 31 Ado/adulte ; Renfo : 16 « Tout âge » (non touchés) ; plus aucun « Adulte ». 6 fiches **inactives** (saison 2025/2026, non renouvelées) gardent l'ancienne catégorie, comme prévu (la bascule ne traite que les actifs) ; en cas de renouvellement, le formulaire recalcule la catégorie.

**Rafraîchissement du site de test (08/10/2026)** — la base du test (`tkdcladst`, MySQL 8.4, même préfixe `mod237_`) est désormais une **copie de la prod** (`tkdclad766`) du 08/10 à 9h23 :
1. `wp-config.php` **du test** : `WPMS_ON` + `WPMS_DO_NOT_SEND` (WP Mail SMTP bloque tout envoi, quelle que soit la base — vérifié : case verrouillée par la constante) et `DISABLE_WP_CRON`.
2. OVH : sauvegarde de la base du test (copie locale `tkdcladst.sql`), sauvegarde + téléchargement de la prod, « Importer un fichier » sur le test avec « Vider la base ».
3. **1er import refusé par OVH** (« Required user is not in the instance: tkdclad766 ») : la sauvegarde contient 4 vues (`mod237_uap_*_view`, restes d'Uncanny Automator) avec `DEFINER=\`tkdclad766\`@\`%\``. Corrigé en retirant ces 4 mentions : `gzip -dc sauvegarde.gz | sed 's#DEFINER=\`tkdclad766\`@\`%\` ##g' | gzip -9 > corrige.sql.gz` (Git Bash). 2e import : 263 objets, complet.
4. **`outils/rafraichir-site-test.sql`** exécuté dans phpMyAdmin (base du test ; garde-fou `DATABASE() <> 'tkdclad766'` dans chaque requête) : `siteurl` / `home` → `https://dev.tkdclaira.fr` ; « .invalid » ajouté aux 12 comptes et à l'adresse admin ; abonnements aux notifications (5) supprimés ; **toutes les adresses email des 66 tables `mod237_sp*`** (324 colonnes texte/JSON : adhérents, demandes, entraîneurs, trésorerie…) → `…@domaine.fr.invalid` ; contrôle final : 0 adresse restante. Tables WordPress (options, métadonnées) non touchées (valeurs sérialisées).
5. Plugins du test alignés : sp_build `75666d1`, TKD Cotisations v1.2.0 ; **Elementor, Elementor Pro, Claira TKD Parcours et Login Logout Menu manquaient sur le serveur du test** → dossiers copiés depuis la prod puis **réactivés à la main** (WordPress les avait désactivés en les trouvant absents). 10 extensions actives, comme en prod.
6. Elementor → Outils → « Remplacer l'URL » (`https://tkdclaira.fr` → `https://dev.tkdclaira.fr`).
- Vérifié (Claude in Chrome) : pages publiques avec en-tête Elementor, éditeur Elementor, 12 pages d'administration, fiche membre, pointage (cours du jour), « ENVOI DÉSACTIVÉ ». Restent quelques images (logo de l'application, affiche des événements) pointant vers la prod — sans conséquence. Le test est en WordPress 7.1 (7.1.3 proposé). **Connexion au test : identifiants de la prod** (comptes copiés). Anciennes extensions inactives encore présentes sur le test (sp_build-backup, SP Member Cards, SP Pointage QR, TKD Progression, TKD Competition Manager…) — à supprimer si l'on veut un test identique.
- **Pour le prochain rafraîchissement** : mêmes étapes ; vérifier d'abord que les dossiers de toutes les extensions actives de la prod existent sur le test.

**Nettoyage de la base (08/10/2026)** — script `outils/nettoyer-base.sql`, passé d'abord sur le site de test puis sur la prod (après sauvegarde OVH ; exécuté par l'utilisateur dans phpMyAdmin). La suppression des extensions (07–08/10) n'avait retiré que leurs fichiers : leurs données restaient en base.
- **Lot 1** : révisions des pages — 1 558 supprimées, les 10 plus récentes de chaque page gardées (485). À compléter dans le `wp-config.php` de prod par `define( 'WP_POST_REVISIONS', 10 );`.
- **Lot 2** : 4 vues + 160 tables d'extensions disparues (WP ERP, WooCommerce / WooPayments, Uncanny Automator — dont les vues qui avaient bloqué le 1er import du test —, All in One SEO, WPForms, MonsterInsights, Jetpack, Ultimate Member, Supsystic, Essential Blocks).
- **Lot 3** : 20 anciennes tables de sp_build (`sp_cal_v6_*`, `sp_cal_v7_*`, `sp_cal_test_*`, `sp_cal_people`, `sp_cal_presence`, `sp_cal_categories`, `calendrier_notes`, `sp_cal_grade_correspondance`, `sp_exam_grade_progression`) — lues par aucun des 4 plugins.
- **Lot 4** : 452 réglages et 112 données temporaires d'extensions disparues (dont une clé d'API « iwc » avec droits de création / suppression d'utilisateurs), 11 contenus orphelins, 513 tâches planifiées (+ 1 549 lignes de journal) de WooCommerce / AIOSEO / WPForms, 135 réglages d'utilisateurs, 14 037 métadonnées orphelines ; puis `OPTIMIZE TABLE`.
- **Résultat prod** : 263 → **79 tables**, 68,1 → **15,3 Mo** ; données du club intactes (116 fiches, 174 présences, 27 dépenses, 61 pages). Vérifié : 8 pages publiques, éditeur Elementor, 26 pages d'administration, fiche membre, pointage, mails toujours envoyés par Brevo.
- **Gardés volontairement** : tables d'Elementor, WP Mail SMTP, Action Scheduler, SportsPress ; les anciennes tables du jury (sp_build les recrée encore — retirer d'abord `create_jury_tables()`) ; les 12 tableaux TablePress (la page publiée « Horaires d'entraînement » affiche `[table id=7 /]` en brut, extension absente — à mettre en brouillon ou réinstaller) ; la corbeille WordPress.

- `define( 'WP_POST_REVISIONS', 10 );` ajouté au `wp-config.php` de prod le 08/10 (site vérifié après).

**Journal des erreurs public — corrigé le 08/10/2026** : la prod a `WP_DEBUG` + `WP_DEBUG_LOG` activés (affichage désactivé) ; le journal `wp-content/debug.log` était **téléchargeable par n'importe qui** (`https://tkdclaira.fr/wp-content/debug.log` → 200) : **78 Mo**, 279 000 lignes depuis le 15/03/2026, **118 adresses email** et les chemins du serveur. Corrigé par l'utilisateur : fichier supprimé (un nouveau repart vide) et règle ajoutée **en haut du `.htaccess` à la racine** du site (une 1re tentative dans `wp-content/.htaccess` n'avait pas pris effet) :
```apache
<Files "debug.log">
    Require all denied
</Files>
```
Vérifié : `debug.log` → **403** sur la prod et sur le site de test (même règle), sites fonctionnels (pages publiques, administration, application, API, éditeur Elementor). Le journal reste lisible par FTP. **Piste** : voir ce qui le remplissait (78 Mo en 7 mois) en surveillant le nouveau fichier quelques jours.

**Documents d'adhésion protégés (08/10/2026)** — constat : les pièces déposées par le formulaire d'adhésion (`uploads/sp-adhesions-docs/` : 67 certificats médicaux, attestations RC, décharges, bons CAF, photos — 119 fichiers) étaient **téléchargeables sans connexion** par leur adresse (seule la liste du dossier était bloquée ; noms souvent devinables). Correction sp_build `249c00a` (nouveau `class-docs-adhesion.php`) : règle « accès refusé » écrite par le plugin dans les 4 dossiers sensibles, boutons « 📄 Voir le document » (demande d'adhésion, fiche élève) servis par `admin-post.php?action=sp_adh_doc` (connexion + droit « gestion des adhésions » + jeton) ; fichiers et adresses en base inchangés ; photos non concernées. 4 tests automatiques (chemins piégés refusés). Testé sur le site de test puis **déployé en prod** : accès direct → 403 sur de vrais documents, ouverture par le bureau connecté OK (PDF et photos), 88 liens sur 88 protégés. **Reste** : 9 documents ajoutés à la main depuis les fiches élèves (médiathèque générale, `uploads/2026/09|10/`) — en cours ; photos des adhérents (31) — à décider.
- **Suite (08/10/2026, sp_build `89d3bdc`)** : les documents choisis dans la médiathèque depuis la fiche élève sont, à l'enregistrement, recopiés dans le dossier protégé et retirés de la médiathèque (sauf s'ils servent ailleurs) ; migration unique automatique des fiches existantes. Testé sur le site de test (fichiers absents → fiches inchangées, essai refait chaque heure) puis **déployé en prod** : les 9 documents déplacés, **92 liens sur 92** des fiches protégés, 92 ouvertures réussies pour le bureau, plus aucun document d'adhérent dans la médiathèque (248 fichiers passés en revue par leur nom : seul `cafPassLoisir.png`, un logo). 3 tests de plus (39 au total).
- **Photos des adhérents** : 77 fiches en ont une — 24 envoyées avec le formulaire (`sp-adhesions-docs/photos/`), **53 ajoutées par le bureau dans la médiathèque générale** (mêlées aux photos du site). Elles servent à la carte de membre, à la fiche personnelle et aux vœux d'anniversaire ; toujours publiques par leur adresse. **Décision de l'utilisateur (08/10)** : ranger tout ce qui concerne un adhérent dans un **dossier par adhérent** fermé au web (`uploads/sp-adherents/<id>-<code>/`), séparé de la médiathèque publique — chantier lancé. **Fin de journée** : codé (`a61bb54` + `8aaa5ef`) et **validé sur le site de test** (après copie des `uploads/` de la prod par SSH) ; **déploiement en prod à faire** — détail et procédure dans `sp_build/EVOLUTION.md` (« Dossier par adhérent »). SSH OVH : `ssh tkdclad@ssh.cluster021.hosting.ovh.net` (mot de passe FTP), seulement par le partage de connexion ; dossiers `~/www` (prod) et `~/dev.tkdclaira.fr` (test). **09/10/2026** : déployé en prod (après `tar czf ~/sauvegarde-uploads-2026-10-08.tgz -C ~/www/wp-content uploads` — à taper **une fois connecté en SSH**, pas dans PowerShell) ; puis `dba541a` : envoi direct des photos / documents depuis la fiche élève (plus par la médiathèque) et page « 🗂️ Photos à trier » pour les photos d'identité orphelines restées dans la médiathèque (48 proposées) — tri à faire par le bureau. Détail dans `sp_build/EVOLUTION.md`.

**Erreur critique du 10/10/2026 (prod), cause trouvée** : mail WordPress « Votre site connaît un problème technique » à l'enregistrement d'une fiche adhérent (`Call to undefined method SP_Cal_Docs_Adhesion::securiser_url()`, `class-admin-members.php:141`). Ce n'est pas une tâche planifiée : `class-admin-members.php` est resté en prod dans sa version `89d3bdc` (24 958 octets) alors que `class-docs-adhesion.php` a été mis à jour — le fichier figurait dans l'envoi du 08/10 15:44 mais n'est pas arrivé. **Résolu le 12/10/2026** (fichier renvoyé, enregistrement de la fiche n° 136 vérifié par l'utilisateur) — il fallait renvoyer `DEPLOIEMENT_2026-10-08_1544_sp_build_8aaa5ef/includes/class-admin-members.php` (24 976 octets), puis refaire la modification de la fiche n° 136. **Leçon** : après chaque envoi, comparer la taille de TOUS les fichiers de `LISTE.txt`.

**Menu « SP Calendar » rangé par thème + page « Shortcodes » (12/10/2026)** : codé (`4a840c2`, `class-menu.php`), vérifié localement (syntaxe, PHPStan, tests, simulation du menu par profil) ; validé sur le site de test puis **déployé en prod le 12/10/2026 (`7d5ced3`), vérifié par l'utilisateur**. Le site de test est désormais à la même version que la prod (il lui manquait `dba541a`, d'où une erreur critique au premier envoi — toujours préparer le dossier du test depuis la version réellement présente sur le test). Détail dans `sp_build/EVOLUTION.md`. Restent : « Paramètres » en onglets ; menu à regarder avec un compte secrétaire.

**Suite du 12/10/2026, tout en prod (`30677c8`) et vérifié** : « Paramètres » en 5 onglets (récapitulatif entraîneurs → Indemnités km, notifications → Envois d'emails, veille réglementaire → Fin de saison ; bogue des formulaires qui s'écrasaient entre eux corrigé) ; vacances remplies depuis le calendrier officiel par zone + lien vers l'annulation par lot ; bouton « Planning public » automatique ; couleurs des cours par discipline et par cours spécial ; rappel d'anniversaires aux encadrants sur la page Anniversaires ; créneaux mensuels sur le même jour de la semaine (1er samedi) au lieu du même numéro de jour. Détail dans `sp_build/EVOLUTION.md`. **Restent à l'utilisateur** : rattacher les créneaux « TKD prépa Dan », « TKD Combat », « TKD Démo/Freestyle » et « Cours enfants confirmés » à leur cours spécial (liste du formulaire du créneau). **Reporté** : personnalisation des messages de vœux.

**Tenues du renforcement musculaire, étape 1 — en prod le 12/10/2026 (`bdbca65`), vérifié** : page « Doboks & tenues » (module `class-tenues.php`, tables propres), tailles XS → XXL en liste dans le formulaire d'adhésion et la fiche admin pour le renforcement. État en prod : 14 adhérents du renforcement, 12 fiches à compléter avant la commande (10 tailles de bas en chiffres, 4 sans sexe, 2 sans taille de haut). Détail dans `sp_build/EVOLUTION.md`. **Étape 2 en prod le 13/10/2026 (`686e918`), vérifiée** : bloc « Ma tenue » sur la fiche personnelle (demandes de changement de taille / remplacement / restitution, réservation ou liste d'attente, tailles XS → XXL modifiables par l'adhérent), onglet « Demandes » du bureau, échange en une saisie, rubrique « Grade » masquée pour le renforcement sans grade. Mails non vérifiés (le site de test n'envoie rien). **Restent** : inviter les adhérents du renforcement à compléter leurs tailles depuis leur lien personnel ; revoir le contenu de la fiche personnelle pour le renforcement (compétitions) ; corriger sur le test l'adresse de la fiche membre (fait à la main le 13/10, prévu dans `rafraichir-site-test.sql`).
**Nouvelle carte de membre dans l'application `/app/` — en prod le 13/10/2026 (`sp_build` `1feb94c`)** : accord explicite de l'utilisateur, essai sur téléphone fait par lui sur le site de test (carte et pointage par QR). L'API envoie le recto / verso de `class-carte.php`, `app.js` les affiche ; ancien dessin gardé en secours. Vérifié en prod : page et script servis ; l'onglet Carte lui-même n'est visible que sur téléphone. Version en ligne : `1feb94c` (test et prod).

**Tenues : case « Pratique aussi le renforcement musculaire » + saison en liste déroulante — en prod le 13/10/2026 (`sp_build` `8195845`), vérifié** : la case de la fiche admin fait entrer un adhérent du taekwondo dans le prêt des tenues (les deux blocs « Mes doboks » et « Ma tenue » sur sa fiche personnelle, s'il est de la saison en cours) ; la saison de la fiche admin se choisit dans une liste. Version en ligne : `8195845` (test et prod). Détail dans `sp_build/EVOLUTION.md`.

**Carte de membre, nouveau dessin — en prod le 13/10/2026 (`sp_build` `4f11415`), vérifié (fiche personnelle, fiche admin, liste des photos : 6 à recadrer, 29 sans photo sur 97)** : dessin unique `class-carte.php` (photo rectangulaire, contact d'urgence et naissance au verso, filigrane 태권도) pour la fiche personnelle et l'impression par lot ; outil de cadrage sur la fiche admin et liste « Photos des cartes » sur la page « Cartes membres ». **L'application `/app/` garde l'ancienne carte** (accord de l'utilisateur à demander). Version en ligne : `4f11415` (test et prod). Détail dans `sp_build/EVOLUTION.md`.

**Catégorie « Adulte » retirée des listes — en prod le 14/10/2026 (`sp_build` `b9f3f9d`, `tkd-cotisations` v1.2.1), vérifié sur le test et la prod** : Tarifs, Initialisation saison, Vue globale, fiche adhérent. Tarifs Renfo et Renfo NV passés en « Tout âge » (simple repère d'affichage). Détail dans `tkd-cotisations/REALISATION.md` et `sp_build/EVOLUTION.md`.

**Application `/app/` : QR code de la carte en plein écran — en prod le 15/10/2026 (`sp_build` `59da348`), vérifié** : accord explicite de l'utilisateur, essai fait par lui sur le site de test ; bouton « Afficher le QR en grand » sous la carte, ou appui sur le QR de la carte. Même QR, pointage et mode PIN inchangés. Version en ligne : `59da348` (test et prod). Détail dans `sp_build/EVOLUTION.md`.

**Annulation par lot : raccourci « Jours fériés de la saison » — en prod le 19/10/2026 (`sp_build` `7bd1e54`), vérifié** : essai complet sur le site de test (annuler, rétablir, mode vacances intact, un email par adhérent bloqué par le test), puis vérification en prod en lecture seule. **Les jours fériés de la saison 2026/2027 ont été annulés en prod par l'utilisateur lui-même, depuis un autre PC, le 19/10 à 15h31** (12 cours sur 5 jours : 11/11, 29/03, 01/05, 06/05, 17/05 ; un email par adhérent, parti à 15h35). Jours fériés calculés par `SpCalPro_DB::jours_feries()` (tests `outils/tests/JoursFeriesTest.php`). Version en ligne : `7bd1e54` (test et prod). Détail dans `sp_build/EVOLUTION.md`.

**Fiche produit de la boutique : mise en page et options lisibles — en prod le 20/10/2026, vérifié (ordinateur 1280 px et téléphone 375 px)** : changement fait dans *Apparence → Personnaliser → CSS additionnel* (thème `premier-child`), **hors des extensions et des dépôts Git**. Deux causes, toutes deux dans le thème Premier : (1) `framework.css` limite `.woocommerce div.product` à 62 % de la largeur (place d'une barre latérale), ce qui serrait à gauche le modèle Elementor « produit unique » (id 5740) ; (2) `style.css` met **tous** les tableaux sur fond `#111` avec texte gris, d'où le pavé noir illisible des options (Taille, Flocage). Ajouté : `.woocommerce div.product.elementor { width:100%; float:none; margin:0 }` et un style clair pour `form.cart table.variations` (fond `#f6f7fb`, étiquettes bleu marine `#1d2b53`, listes blanches, « Effacer » en rouge). Au passage : le bloc `@media (min-width: 1025px)` déjà présent n'était pas refermé (accolade ajoutée, sans effet sur l'existant) et la ligne vide `élément { }` a été supprimée. Les règles existantes `.site-content` / `.footer-area` / `.site-branding` (1280 px) ne trouvent plus aucun élément sur les pages Elementor : probablement inutiles. **Retour arrière** : supprimer dans le CSS additionnel tout ce qui suit la ligne `} /* fin du bloc @media … */`.

**Boutique : logo du club à la place de l'image grise des produits sans photo — en prod le 20/10/2026, vérifié** : réglage WooCommerce *Réglages → Produits → Image indicative* (`woocommerce_placeholder_image`) passé de **5702** (image grise par défaut de WooCommerce) à **3010** (`LogoSansLettre.png`, le logo de l'en-tête), **hors des extensions et des dépôts Git**. Vérifié : fiche « Short – RENFO » et page Boutique (le seul produit sans photo affiche le logo ; « Protection » et « T-Shirt Octobre Rose » gardent leur photo). Un produit qui reçoit une vraie photo l'affiche automatiquement à la place du logo. **Retour arrière** : remettre `5702` dans ce champ.

**Boutique : une image par catégorie de produits — en prod le 20/10/2026, vérifié** : les 6 catégories (qui n'avaient aucune image et montraient le logo de remplacement) ont chacune une vignette créée pour l'occasion, **hors des extensions et des dépôts Git** : carré 800 × 800, couleurs du club, pictogramme, nom de la catégorie en majuscules, petit logo en coin et en filigrane. Enfants → média 5924 (jaune, enfant) ; Femme → 5925 (rouge, femme) ; Homme → 5926 (bleu, homme) ; Protection → 5927 (marine, bouclier) ; Solidarité → 5928 (prune et rose, ruban rose d'Octobre Rose) ; Non classé → 5929 (gris clair, dobok ceinture noire). Pictogrammes **Noto Color Emoji** (Google, licence libre) plutôt que ceux de Windows (droits Microsoft flous) ; pas de photos d'adhérents (enfants reconnaissables). Dessinées dans le navigateur, ajoutées à la médiathèque (fichiers `categorie-<nom>.png`, titre et texte alternatif renseignés) puis attribuées par l'API WooCommerce. Vérifié dans *Produits → Catégories* (vignette de chaque catégorie). Écartées : la bannière Protection Tusah (n° 5800, 1500 × 500, mal recadrée en carré) ; le T-shirt Octobre Rose (n° 5844) reste une alternative possible pour Solidarité. **Changer une image** : *Produits → Catégories → Modifier → Miniature*.
- **Version 2, le même jour (retour de l'utilisateur)** : (1) la boutique affiche les vignettes de catégorie en **4:3** (300 × 225, recadrées) : le carré était coupé en haut et en bas et le filigrane du logo se voyait « en transparence » ; (2) « Protection » = **équipement de combat**, pas un bouclier. Refait au format **800 × 600, sans filigrane ni petit logo** ; Protection = **plastron (hogu) bleu et casque rouge dessinés à la main** (aucun pictogramme n'existe). Nouvelles images attribuées : Enfants 5930, Femme 5931, Homme 5932, Protection 5933, Solidarité 5934, Non classé 5935 (fichiers `categorie-<nom>-v2.png`). Vérifié sur la page Boutique (`/shop/`, widget « Catégories de produits » d'Elementor) : vignettes `-v2` en 300 × 225, plus de logo visible. **Les 6 images de la version 1 (n° 5924 à 5929) ne servent plus** : à supprimer par l'utilisateur dans *Médias* s'il le souhaite. **Relevé au passage sur `/shop/`** : le widget n'affiche que 5 catégories (« Enfants » absente, sans doute le nombre réglé dans le widget) ; le texte d'accueil est un faux texte latin (« Saepissime igitur mihi de amicitia… ») à remplacer.
- **Suite, le même jour** : « Enfants » absente du widget → corrigé par l'utilisateur (nombre de catégories affichées). **Nouvelle catégorie « Renforcement musculaire »** (n° 96, slug `renforcement-musculaire`), créée par l'API WooCommerce avec sa vignette (média 5939, `categorie-renforcement-musculaire-v2.png`, 800 × 600 : fond turquoise, t-shirt bleu marine à col et bandes rouges et short de sport noir à bandes rouges, **dessinés à la main** — le short Noto ressemblait à un maillot de bain). Le produit « Short – RENFO » (n° 5804) a été déplacé de « Non classé » vers cette catégorie par l'utilisateur ; vérifié : catégorie à 1 produit, image 5939.

**Page Boutique : vrai texte de présentation à la place du faux texte latin — en prod le 20/10/2026, vérifié** : page « Shop » (n° 5846, `/shop/`, Elementor), bloc Paragraphe `34b4ce6` sous « Bienvenue à notre boutique en ligne », **hors des extensions et des dépôts Git**. Ancien texte : faux texte latin (« Saepissime igitur mihi de amicitia… »). Nouveau : « Bienvenue dans la boutique du Taekwondo Claira ! Vous y trouverez les protections pour l'entraînement et la compétition, les tenues du renforcement musculaire et nos articles solidaires, comme le T-shirt Octobre Rose. Choisissez une catégorie ci-dessous pour découvrir les articles, et n'hésitez pas à demander conseil aux entraîneurs pour la taille ou l'équipement adapté. » Modifié et publié par l'éditeur Elementor (seul ce paragraphe touché) ; vérifié en ligne, plus aucun texte latin sur la page. **Volontairement absent** (informations inconnues) : retrait des commandes, paiement, délais — à ajouter si l'utilisateur les précise. **Retour arrière** : Elementor → *Historique → Révisions*.

**Pages de catégorie de la boutique : mise en page propre — en prod le 20/10/2026, vérifié** : les pages `/categorie-produit/<catégorie>/` n'ont pas de modèle Elementor : c'était la mise en page par défaut du thème Premier (deux `.content-area` imbriquées flottant à gauche, 835 px sur 1 265, sans marge ; vignettes de 184 px ; boutons gris ; badge « Promo ! » vert olive). Ajouté dans *CSS additionnel* (à la suite du bloc de la fiche produit, **hors des extensions et des dépôts Git**), un bloc limité à `body.tax-product_cat` : contenu centré (1 200 px max, marges), titre bleu marine souligné de rouge, fil d'Ariane discret, **grille de cartes produits** (fond blanc, coins arrondis, ombre au survol, image 4:3, nom bleu marine, bouton bleu `#467ff7` arrondi comme « Ajouter au panier », « Promo ! » en pastille rouge), 4 par rangée au plus sur ordinateur, 1 sur téléphone. Piège rencontré : la règle « petit écran » de WooCommerce (`ul.products[class*="columns-"] li.product { width: 48% }`) est plus prioritaire — sélecteur renforcé avec `[class*="columns-"]`. Vérifié : « Protection » et « Homme », ordinateur et téléphone (pas de défilement horizontal). **Retour arrière** : supprimer dans le CSS additionnel le bloc qui commence par `/* Pages de catégorie de la boutique … */`.
- **À savoir (constaté le même jour)** : WooCommerce est en mode **« Bientôt disponible », appliqué aux pages de boutique uniquement** (*WooCommerce → Réglages → Visibilité du site* ; badge « Boutique bientôt disponible » dans la barre d'administration). Les visiteurs **non connectés** voient donc « De grandes choses se profilent à l'horizon… » à la place des pages de la boutique (constaté par l'utilisateur sur Firefox), tandis qu'un administrateur connecté (Chrome) voit la vraie boutique. Rien de cassé : c'est ce réglage. Passer sur « En ligne » pour ouvrir la boutique à tous — décision laissée à l'utilisateur.

**Application des dispos : voir où sont les autres entraîneurs — en prod le 27/10/2026 (`sp_build` `c5ed293`), vérifié sur le test et la prod** : suite au rôle « Responsable des dispos » (`78b41e5`, codé sur l'autre PC le 25/10, testé en prod par l'utilisateur). **Pour tous** : un point bleu sous le numéro du jour quand un autre entraîneur est disponible (remplace le compteur « 2/5 » illisible) ; la case garde sa propre dispo. **Responsable** : boutons « 👤 Mes dispos » / « 👥 Équipe » ; en mode Équipe, vert = jour de cours couvert (entraîneur disponible ou remplaçant), orange = cours sans personne. Accord explicite de l'utilisateur pour cette modification de l'application. Vérifié en lecture seule sur le test (Chrome, jeton du test récupéré dans phpMyAdmin — différent de la prod car la base du test date du 08/10) puis en prod (navigateur intégré) : en prod, novembre 2026 montre 1 jour orange (samedi 07/11). **Retouche le même jour** (demande de l'utilisateur) : en mode Équipe, un jour sans cours ou dont les cours sont annulés (ex. 11/11) reste sans couleur, même avec des dispos — en prod le même jour (`6a1c65b`), vérifié (le 11/11 n'est plus coloré). Détail dans `sp_build/REALISATION.md`.


**Infos santé et export CSV des adhérents — en prod le 29/10/2026 (`sp_build` `c5dafb0`), vérifié sur le test et la prod** : champ facultatif « Informations santé utiles à l'encadrement » dans la demande d'adhésion (à part du « Message »), recopié sur la fiche à la validation, modifiable par les admins, et visible des entraîneurs dans l'appli (mode PIN, écran de pointage du cours, bloc repliable « 🩺 Infos santé (N) », accord explicite de l'utilisateur) ; jamais dans les e-mails. Export CSV : « Droit à l'image », « Repartir seul(e) », « Infos santé » (non cochée par défaut ; « Saison » existait déjà). Bug corrigé : « Repartir seul(e) » n'avait pas de colonne sur la fiche (case toujours décochée, jamais enregistrée) — colonne créée, 16 réponses reprises en prod depuis les demandes validées. Détail dans `sp_build/REALISATION.md`.

**Fiche « Détail de la demande » mise en forme, infos santé dans l'onglet « 👥 Adhérents » et au scan — en prod le 29/10/2026 (`sp_build` `fbfa43a` puis `9990497`), vérifié sur le test et la prod** : page admin des demandes d'adhésion en cartes sur deux colonnes (elle n'avait aucun style). Appli : onglet 🎂 renommé « 👥 Adhérents », avec en tête les infos santé de tout le club, groupées par catégorie et repliées ; repère 🩺 et texte dans le bandeau au scan d'un adhérent concerné, puis dans la liste des présences. Accord explicite de l'utilisateur, testé au téléphone sur le site de test. Détail dans `sp_build/REALISATION.md`.

**Déploiement autonome par FTP — `outils/deployer.ps1` (29/10/2026)** : à la demande de l'utilisateur, Claude envoie lui-même les dossiers `DEPLOIEMENT_…`. **SSH écarté** : le réseau habituel bloque le port 22 (déjà constaté le 08/10, seul le partage de connexion passe). Le script utilise la **session WinSCP enregistrée par l'utilisateur** (`tkdclad@ftp.cluster021.hosting.ovh.net`, mot de passe gardé par WinSCP, jamais vu par Claude). Étapes : état des fichiers sur le serveur ; **sauvegarde locale** des fichiers remplacés (`<dossier>/sauvegarde-<cible>-<date>/`) ; envoi **binaire** avec `-nopreservetime` (date du serveur = heure de l'envoi, pour que le numéro de version des CSS/JS change aussi lors d'un retour arrière) ; **contrôle des tailles** ; journal `outils/deploiements.log` (non versionné). Ne supprime jamais rien sur le serveur. Usage (dans `outils`) : `deployer.ps1 -Cible test` ; prod : `-Cible prod -Prod`, **uniquement sur feu vert explicite de l'utilisateur, à chaque fois** ; `-Verifier` (lecture seule) ; `-Restaurer <sauvegarde>` (retour arrière). ⚠️ La session WinSCP s'ouvre par défaut dans le dossier de la **prod** (`/www/…`) : le script utilise toujours des chemins complets (`/dev.tkdclaira.fr/wp-content/plugins/sp_build/` pour le test). Validé sur le test en renvoyant des fichiers identiques, puis premier envoi en prod (`9990497`). Commit `4a16a1a`.

**Nouvelle extension « TKD Gala » — codée le 10/11/2026, pas encore déployée** (branche `feat/gala-inscriptions`) : inscriptions des clubs invités au gala des arts martiaux, **sans compte WordPress** (lien personnel à jeton envoyé par mail, tout modifiable jusqu'à la date limite, « recevoir à nouveau mon lien »). Shortcode `[tkd_gala_inscription]`, menu admin « Gala » (inscriptions, conducteur avec heures de passage, exports CSV et ZIP des pistes, réglages, purge après le gala). Choix validés par l'utilisateur : repas réservés aux démonstrateurs et payés sur place, plusieurs démonstrations par club, date limite / durée maximale / planches maximum réglables. Démonstrateurs saisis ligne par ligne ou collés depuis un tableur (plutôt qu'un CSV à envoyer). Pistes audio hors médiathèque (`uploads/tkd-gala/<édition>/`, accès direct interdit, lecture compatible iPhone). Indépendante de sp_build. Vérifié ici : `php -l`, PHPStan niveau 5, PHPCS (faux positifs connus : nonce vérifié dans `garde()`, noms de table internes, formulaire public sans nonce par choix documenté), 21 tests de validation hors WordPress, formulaire rendu et testé dans le navigateur (collage, totaux, ajout/retrait, téléphone 375 px). **Pas encore testé dans WordPress** (envoi réel, mails, audio). Ajoutée à `outils/verifier.ps1`, `phpstan.neon.dist`, `phpcs.xml.dist`, `phpstan-constantes.php`. Détail : `tkd-gala/README.md`.

**TKD Gala en prod (10/11/2026)** : dossier `tkd-gala` déposé par FTP dans `/www/wp-content/plugins/` (9 fichiers, tailles vérifiées) après le test ; activé par l'utilisateur, page « Festival des arts martiaux 2026 » avec le shortcode. Réglages encore par défaut (édition 2026, pas de dates, conducteur à 14:00) : à ajuster avant d'ouvrir. ⚠️ Sur le PC maison, la session WinSCP s'appelle `tkdclad@ftp.cluster121.hosting.ovh.net` (et non `…cluster021…` comme dans `outils/deployer.ps1`).

**Candidature au Gala des Arts Martiaux 2027 (structures hors taekwondo) — sur le test le 10/11/2026, pas en prod** : avis donné à l'utilisateur : formulaire **Elementor Pro** (envoi unique, sans modification) plutôt qu'une dérivation de TKD Gala. Modèle généré par script (`modeles-elementor/`, voir son README), importé sur le test, page `/candidature-gala-arts-martiaux-2027/` qui affiche le modèle par `[elementor-template id="5609"]`. 6 étapes, enregistrement des envois + mail à l'organisation + copie au responsable, vidéo par lien uniquement, durée 10 à 20 min (décision utilisateur ; le PDF dit encore 10 à 15 en pages 4 et 5). Testé par deux envois (supprimés) : corrigé un titre en double et les nombres vides enregistrés « 0 » par Elementor (champs rendus obligatoires). Mails non testés (SMTP coupé sur le test). **En prod le même jour** (feu vert de l'utilisateur) : modèle importé (n° 6053), page publiée `https://tkdclaira.fr/candidature-gala-arts-martiaux-2027/` (n° 6055, `[elementor-template id="6053"]`), affichage vérifié (6 étapes, durée max 20, champ piège) ; aucun envoi d'essai en prod (les mails partiraient). Pas encore dans le menu du site. Mails envoyés à `contact@tkdclaira.fr` (à changer dans le widget Formulaire → Email si besoin). **Dépublier la page après le 15/12/2026.**

**Anti-spam du formulaire de contact — en prod le 10/11/2026, vérifié sur le test et la prod** : le formulaire Elementor « Contact Form » (page Contact, 5075) n'avait ni champ piège ni reCAPTCHA, et recevait des messages de robots avec des liens. (1) Champ piège Elementor (`honeypot`, id `piege`) ajouté dans l'éditeur, test puis prod. (2) Nouvelle extension « toujours active » `mu-plugins/tkd-antispam-formulaires.php` (dossier `wp-content/mu-plugins/` créé sur les deux sites) : refuse `http://`, `www.`, `<a`, `href=`, `[url` dans les champs texte des formulaires listés (`Contact Form` seulement : la candidature au gala demande des liens), avec un message clair. Vérifié : lien refusé, robot refusé, message normal accepté (test) ; en prod, seulement les deux refus (aucun mail, aucun envoi enregistré). **Retour arrière** : supprimer le fichier par FTP ; retirer le champ « piege » dans l'éditeur Elementor. Restent sur le test deux envois d'essai (n° 3 et 4, *Elementor → Envois*) à supprimer.

**TKD Gala 1.1 : onglet « Candidatures » et Conducteur commun — en prod le 10/11/2026 (`9f69146`), testé sur le test** : déploiement autonome autorisé par l'utilisateur pour cette fonctionnalité. Les candidatures Elementor des autres disciplines sont **lues sans modification** (tables `…e_submissions*`) ; case « Retenue », dépôt de la piste audio par l'organisation ; sélection/ordre/piste dans la nouvelle table `…tkd_gala_externes`. Le Conducteur, le CSV des démonstrations et le ZIP réunissent clubs de taekwondo et candidatures retenues avec un seul ordre de passage (durée totale et heure de fin affichées). Testé sur le test : 3 candidatures d'essai, sélection, piste WAV (lecture 206, dossier interdit en direct 403), ordre mélangé et heures justes, CSV, ZIP, retrait d'une candidature. En prod : affichage vérifié (envoi n° 4 du président visible, non retenu), aucune donnée modifiée. Sauvegarde de la 1.0 : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-121347/`. **Restent sur le test** (données d'essai) : candidatures Elementor n° 5 à 7, inscription « ESSAI TKD Claira », piste `essai-karate.wav`.

**TKD Gala 1.1.1 — en prod le 10/11/2026 (`9a80211`), testé sur le test** : une seule démonstration par club (plus d'ajout ni de retrait), plus de nom de démonstration, aide des planches « (N au maximum, une planche par participant) ». **Correctif** : le champ des démonstrateurs s'appelait `p`, lu par WordPress comme identifiant d'article : tout envoi en erreur affichait « Page non trouvée » (depuis la 1.0) ; renommé `dp`. Sauvegarde de la 1.1.0 : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.1.0/`.

**TKD Gala 1.2 — en prod le 10/11/2026, testé sur le test** : case obligatoire « J'ai lu et j'accepte le règlement des démonstrations (PDF) » ; lien dans Réglages (`url_reglement`, par défaut `…/uploads/2026/11/Reglement_Demonstrations_Taekwondo_Gala_2027-V2.pdf`, vide = pas de case). Date d'acceptation dans la nouvelle colonne `reglement` (DB 1.2), affichée dans le détail admin et le mail récapitulatif ; les inscriptions antérieures sont signalées « pas encore accepté » jusqu'à leur prochain enregistrement. L'utilisateur autorise désormais le déploiement en prod sans redemander après test. Sauvegarde de la 1.1.1 : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.1.1/`.

**Liste des dossiers bloquée — test puis prod le 10/11/2026** : `uploads/`, `wp-includes/` et les dossiers des extensions affichaient leur contenu (« Index of »). Ajout de `Options -Indexes` en tête du `.htaccess` racine (hors blocs WordPress) sur les deux sites. Vérifié en prod : listes en 403 ; accueil, page du gala, PDF du règlement, wp-admin et wp-json inchangés. Juste après l'envoi, les listes restent visibles quelques secondes (prise en compte par l'hébergeur). Sauvegardes : `DEPLOIEMENT_tkd-gala_2026-11-10/prod-root-avant-indexes.htaccess` et `test-root-avant-indexes.htaccess`.

**TKD Gala 1.6 : « à compléter » et relance automatique — prod le 13/11/2026** (retour d'un test sur le site de test : la date de naissance obligatoire bloquait l'inscription) :
- **Date de naissance facultative** : seuls le nom et le prénom sont obligatoires, et une date saisie doit être valide. La piste audio était déjà facultative.
- **Rappel « À compléter » non bloquant** (dates manquantes, musique, moins de 15 démonstrateurs, via `Tkd_Gala_Mails::a_completer()`) :
  - dans le formulaire, en direct ;
  - après l'enregistrement ;
  - dans le mail récapitulatif (rubrique en tête) ;
  - dans l'admin : colonne « À compléter », carte « dates manquantes », lignes sans date surlignées dans le détail.
- **Relance automatique** (`includes/class-gala-relance.php`, WP-Cron quotidien vers 9 h) :
  - à partir de date limite − N jours (Réglages, 7 par défaut, désactivable) jusqu'à la date limite ;
  - un seul mail par club incomplet, noté dans l'option `tkd_gala_relances` ; compte rendu à l'organisation ;
  - bouton « Relancer maintenant » dans Réglages.
- **Vérifié en prod** : admin (colonne et carte), Réglages (relance prévue à partir du 08/01/2027), rappel en direct dans le formulaire, aucune erreur de date à l'envoi.
- **Non testés** : l'envoi réel de la relance et le passage de la tâche planifiée (premier passage prévu le 08/01/2027).
- **Sauvegarde de la 1.5.0** : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.5.0/`.

**TKD Gala 1.5 : équipes de plusieurs clubs (règlement, art. 2 et 3) — prod le 13/11/2026** :
- **Formulaire** : choix « Notre club seul / Une équipe de plusieurs clubs » ; deux clubs associés au plus (nom seulement) ; le représentant devient le référent de l'équipe.
- **Démonstrateurs** : colonne « Club » (les clubs de l'équipe), visible seulement en équipe ; le total détaille les repas par club.
- **Article 3** : avertissement non bloquant sous 15 démonstrateurs (formulaire, confirmation, mail, admin).
- **Données** : `inscriptions.clubs_associes` (JSON) et `participants.club` (DB 1.5).
- **Nom d'équipe** composé automatiquement (« TKD Le Barcarès – Tautavel ») : Conducteur, projection, CSV.
- **Admin** : badge 👥 Équipe, repas par club (liste, détail, récapitulatif) et alerte « club présent dans plusieurs inscriptions ».
- **CSV des démonstrateurs** : colonnes Club (du démonstrateur) et Inscription / équipe.
- **Vérifications** :
  - script du formulaire testé en local (bascule équipe, listes de clubs mises à jour, repas par club, avertissement) ;
  - PHP et PHPStan sans erreur, journal PHP de la prod sans erreur après déploiement ;
  - **vérifié en prod ensuite (Chrome reconnecté)** :
    - liste des inscriptions (« ⚠️ < 15 ») et Conducteur ;
    - formulaire en équipe envoyé incomplet : les erreurs s'affichent, l'équipe, le club associé et le club de chaque démonstrateur sont conservés, et le total donne les repas par club ;
    - refus d'une équipe sans club associé ;
  - **non testé** : l'enregistrement réel d'une équipe (pas de fausse inscription, pour éviter les mails).
- **Sauvegarde de la 1.4.0** : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.4.0/`.

**TKD Gala 1.4 : logos des clubs et des candidatures — prod le 11/11/2026** :
- **Formulaire des clubs** : champ « Logo du club » facultatif (PNG, JPG ou WebP, 5 Mo au maximum, image vérifiée), rangé dans la **médiathèque** (média marqué `_tkd_gala_logo` = club). Son id est gardé dans `tkd_gala_inscriptions.logo_id` (DB 1.4).
- **Candidature Elementor** : champ « Logo de la structure » (type Envoi de fichier, `struct_logo`) ajouté à l'étape Structure du modèle 6053 en prod. Elementor garde le fichier dans `uploads/elementor/forms/`, et `Tkd_Gala_Logos::candidature()` en fait une copie dans la médiathèque à la première lecture (onglet Candidatures, Conducteur, Projection) ; l'id est gardé dans `tkd_gala_externes.logo_id`.
- **Affichage des logos** : détail du club, onglet Candidatures, Conducteur (miniature) et écran salle de la Projection (au-dessus de la discipline et du nom).
- **Vérifié en prod** : affichage des deux champs, refus d'un fichier qui n'est pas une image, Conducteur sans erreur.
- **Non testé** : l'enregistrement réel d'un logo dans la médiathèque (aucune fausse inscription ni candidature créée, pour éviter les mails) et le formulaire du site de test (inaccessible depuis le navigateur).
- **Sauvegarde de la 1.3.3** : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.3.3/`.

**Candidature Elementor + TKD Gala 1.3.3 : couleurs de scénographie — prod le 11/11/2026** :
- **Formulaire de candidature** (modèle Elementor 6053 en prod) : ajout à l'étape Démonstration, après « Si « Autre », précisez », de deux listes obligatoires `demo_couleur1` et `demo_couleur2` (mêmes 10 couleurs que Gala → Réglages, option vide « — Choisir — ») et d'une note. Ajout fait par l'éditeur Elementor (`document/repeater/insert`), puis enregistré ; le générateur et le JSON du modèle sont mis à jour.
- **TKD Gala 1.3.3** :
  - les couleurs des candidatures s'affichent dans la colonne Couleurs du Conducteur, le CSV et l'onglet Candidatures ;
  - deux couleurs identiques sont refusées par le crochet `elementor_pro/forms/validation` (`Tkd_Gala_Candidatures::valider_elementor()`) ;
  - les envois antérieurs affichent « — ».

**Pas fait** :
- le modèle du site de test (5609) n'a pas reçu les champs, le test étant inaccessible depuis le navigateur ;
- le refus de deux couleurs identiques n'a pas été testé par un envoi réel, pour ne pas créer de fausse candidature ni envoyer de mails.

**TKD Gala 1.3 : annonceurs et page Projection — en prod le 10/11/2026** :
- **Annonceurs** : nom, logo de la médiathèque, slogan projeté, message lu par l'animateur. Les sponsors de SP Compta sont proposés à la saisie, en lecture seule.
- **Passages** : plusieurs par annonceur, chacun avec sa durée (30 s par défaut, réglable), dans l'ordre commun du Conducteur, le CSV (`gala-<édition>-conducteur.csv`, colonne « Message d'annonce ») et l'impression.
- **Page Projection** : écran salle et écran régie, pilotage au clavier ou à la télécommande, synchronisation BroadcastChannel.
- **Base de données** : DB 1.3, tables `…tkd_gala_annonceurs` et `…tkd_gala_annonces`.

Vérifications :
- **Projection testée en local** avec des données d'exemple : rendus salle et régie, écran d'accueil, chronomètre, synchronisation entre deux onglets.
- **Écran d'administration non testé sur le site de test** : ni Chrome ni le navigateur intégré n'y avaient accès (authentification HTTP). Déployé directement en prod à la demande de l'utilisateur (« après le test continue sur la prod »), après sauvegarde, le fichier principal envoyé en dernier.
- **Vérifié en prod avec un annonceur d'essai, supprimé ensuite** : logo choisi par la médiathèque, passages, durée, ordre et heures recalculées, CSV, projection salle et régie avec les vraies données, retrait d'un passage, suppression. Le Conducteur est revenu à l'identique et le journal PHP est sans erreur.

Sauvegarde de la 1.2 : `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-1.2.0/`. Le site de test a reçu la 1.3, mais aucune page de son administration n'a pu y être ouverte.

**SP Compta 0.2.0 : justificatifs protégés + mu-plugin `tkd-medias-prives.php` — test puis prod le 10/11/2026** : les justificatifs (dépenses, recettes, contrats de sponsor) allaient dans la médiathèque publique (adresse devinable, liste de tous les médias publique via `/wp-json/wp/v2/media`). Désormais : rangement dans `uploads/sp-compta/AAAA/MM/` fermé au web, consultation par `admin-post.php?action=sp_compta_fichier&id=…` réservée à `sp_compta_manager`, justificatifs masqués de la médiathèque (`src/Media/JustificatifStorage.php`) ; déplacement automatique des anciens au premier wp-admin d'un compte trésorerie (`JustificatifMigration.php`, options `sp_compta_justificatifs_proteges` / `_journal`). Le mu-plugin réserve `/wp/v2/media` aux comptes connectés. Test : 37 justificatifs déplacés, tous ouverts par leur lien, anciennes adresses 404, dossier 403, REST 401 ; **envoi d'un nouveau justificatif non testé** (Chrome bloqué par l'authentification du test). Prod : 66 déplacés (42 dépenses, 21 recettes, 3 sponsors), tous ouverts, anciennes adresses 404, aucune erreur PHP. Le test avait encore SP Compta du 08/09 : mis à jour en entier (ancienne copie dans `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-test-sp-compta/`). Sauvegarde prod : `sauvegarde-prod-sp-compta-0.1.0/`. **Restent publics** (hors SP Compta, à trier par l'utilisateur) : `2026/11/CW202611090270.pdf`, `2026/10/FA2609-0009.pdf` et `-1.pdf`, `2026/09/sfr-facture-0626381514-0.pdf`, `2026/04/Renfo.csv`, `2025/12/log_file_2025-12-15__*.txt`, `2026/04/wetransfer_…zip`.

**Audit du site et mu-plugin `tkd-securite.php` — test puis prod le 17/11/2026** (feu vert de l'utilisateur pour la prod). L'audit, fait côté public puis dans l'admin, montrait :
- les identifiants de connexion des comptes publiés par `/wp-json/wp/v2/users` et `?author=1` ;
- aucune limite d'essais sur `wp-login.php`, et 6 comptes administrateurs ;
- aucun en-tête de sécurité, avec la version PHP et le `readme.html` visibles.

Corrections :
- **Mu-plugin `mu-plugins/tkd-securite.php`** :
  - API des comptes réservée aux connectés (401) ;
  - `?author=` et `/author/…` redirigés vers l'accueil pour les visiteurs ;
  - comptes retirés du sitemap et des aperçus oEmbed ;
  - 5 échecs de connexion bloquent l'adresse IP 15 minutes (transient `tkd_secu_echecs_<md5 IP>`) ;
  - même message d'erreur pour un identifiant inconnu ou un mauvais mot de passe ;
  - plus de balise `generator`.
- **`.htaccess` racine (test et prod)** :
  - HSTS 1 an, `nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy` ;
  - `X-Powered-By` retiré ;
  - `readme.html`, `license.txt` et `wp-config-sample.php` refusés.
  - Anciens fichiers : `DEPLOIEMENT_tkd-gala_2026-11-10/{prod,test}-root-avant-securite.htaccess`.

Vérifié en prod : tous les points ci-dessus, plus l'admin et l'éditeur Elementor. Sur le test, seuls les en-têtes ont pu être vérifiés, car l'authentification HTTP bloque les outils.

Restent à décider par l'utilisateur :
- passer de 6 à 2 administrateurs ;
- le compte de test THANHTEST et le compte TKDCLAIRA ;
- les rôles orphelins de WP ERP ;
- la double authentification (extension « Two Factor ») ;
- fermer les commentaires.

Autres constats de l'audit, non traités :
- inscriptions au gala fermées ;
- fiches SportsPress des élèves publiques et indexées (RGPD) ;
- aucun bandeau cookies, alors que le SDK Facebook et Google Fonts sont chargés ;
- aucune page de mentions légales ;
- pages cassées : `/tarif/` (Supsystic), `/members/`, `/register/`, `/user/` (Ultimate Member), `/ma-fiche/`, `/2422-2/` ;
- pages de démo du thème encore publiques ;
- OPcache et cache de pages inactifs ;
- mise à jour de SportsPress Pro en attente ;
- accents manquants dans SP Compta ;
- coquilles sur l'accueil et la page Tarif.

**Pages cassées corrigées — prod le 17/11/2026** (accord de l'utilisateur pour les 13 brouillons) :
- **Lien du pied de page** : « Tarifs » (élément 4445 du menu « Accès rapide », id 79) pointe vers la page 5558 `/tarif-2026-2027/` au lieu de l'ancienne page 4017 `/tarif/`.
- **Redirection** : `RedirectMatch 301 ^/tarif/?$` vers `/tarif-2026-2027/`, ajoutée au `.htaccess` racine de la prod.
- **13 pages passées en brouillon**, récupérables dans Pages → Brouillons :
  - 4017 `tarif` (Supsystic désinstallé) ;
  - 19 `members`, 16 `user`, 18 `register`, 21 `account`, 17 `login`, 20 `logout`, 22 `password-reset` (Ultimate Member désinstallé) ;
  - 2633 `ma-fiche` (ancien shortcode `[sp_fiche_eleve]`, la vraie page est `fiche-membre`) ;
  - 2422 `2422-2` (le tournoi 2421 n'existe plus) ;
  - 3937 `admin-grade-parcours` (shortcode `[claira_tkd_admin]` retiré du plugin) ;
  - 3875 `erp-subscription` (WP ERP) ;
  - 45 `home` (vide, ancien thème).
- **Vérifié** : ces adresses répondent 404, les pages principales 200, et le sitemap ne les liste plus.

**Coquilles corrigées — prod le 17/11/2026** :
- **Accueil (Elementor 3670, slider 9cdda72)** : « est sortie » devient « est sorti », « séances hebdomadaire » devient « hebdomadaires ».
- **Pied de page (Elementor 4428)** : « 6653 Claira » devient « 66530 Claira ».
- **Tarif 2026-2027 (Elementor 5558)** : « 2 cours de hebdomadaires » devient « 2 cours hebdomadaires » (6 grilles), « 1 Cours » devient « 1 cours » (2 grilles), et le bouton « demandez le » devient « demandez-le ».
- **CGV (page 5896)** : le titre devient « CONDITIONS GÉNÉRALES… ». L'adresse reste `condition-generales-de-vente-cgv`.
- **Apprendre en musique (Elementor 5636)** : « attendre! » devient « attendre ! ».
- **Encadrement** : le texte vient de SP Calendar → Entraîneurs & Bureau (fiches 1, 2, 3, 7 et 9). « 2° degré » devient « 2e degré », « KUKKIIWON » devient « KUKKIWON », « 1e Dan » devient « 1er Dan » et « Asistant » devient « Assistant ».
- **Vérifié en ligne** : plus aucune des anciennes formes sur ces pages.
- **TKD Parcours** : « Levé de jambe tendue » devient « Levée de jambe tendue ». La correction est faite :
  - dans les grades 3374 (Baby 19e) et 3434 (Ado/Adulte 10e), via l'écran d'édition ;
  - dans le référentiel `includes/import.php`, déposé en test et en prod (fichiers identiques au dépôt avant le dépôt), pour qu'un nouvel import ne réintroduise pas la faute ;
  - dans la maquette `technique_adoadulte.html`.

**Pages de démo du thème à la corbeille — prod le 17/11/2026** (demande de l'utilisateur, récupérables 30 jours dans Pages → Corbeille) :
- 2 `page-d-exemple` (WordPress) ;
- 2101 `news-style-blog`, 651 `blog`, 1391 `fixtures-results`, 640 `standings-archives` ;
- 1877 `league-tables` et ses sous-pages 1894, 1892, 1890, 1882, 1888 et 1886 (démo SportsPress et Premier, 2014-2016).

**Gardées** :
- 5703 `panier-2` : c'est la page Panier de WooCommerce ;
- 5846 `shop` : retravaillée le 20/10/2026 ;
- 2065 `staff` et 1999 `event-blocks` : traduites en décembre 2025.

1999 a été remontée au premier niveau (`/event-blocks/`), car son parent 1391 est à la corbeille. Le menu 9 « Primary Menu », qui contenait ces pages, n'est utilisé par aucun en-tête.

**Doublons supprimés et panier renommé — prod le 17/11/2026** :
- **À la corbeille** :
  - 2065 `staff`, en doublon avec `membres-encadrement` ;
  - 2639 `panier`, ancienne page Panier qui n'était plus celle de WooCommerce.
- **Panier renommé** : la page Panier de WooCommerce (5703, `woocommerce_cart_page_id`) passe de `panier-2` à `panier`.
- **Redirection** : `RedirectMatch 301 ^/panier-2(/.*)?$` vers `/panier$1` dans le `.htaccess` racine de la prod, car WordPress ne redirige pas les anciennes adresses des pages. Les paramètres d'URL (`?add-to-cart=…`) sont conservés.
- **Liens** : aucun menu ni contenu ne pointait vers `panier-2` ; WooCommerce construit ses liens à partir de l'id de la page.
- **Vérifié** : `/panier-2/` mène au panier, `/commander/` redirige vers `/panier/` quand le panier est vide, et la boutique fonctionne.

**Vie privée et mentions légales — prod le 17/11/2026** (accord de l'utilisateur). Choix fait : pas de bandeau de consentement. Les traceurs sont supprimés à la source, car la CNIL n'exige pas de bandeau pour les cookies indispensables, et une modale Elementor ne bloquerait aucun script.
- **Réglages en prod** :
  - Elementor : « Charger les polices Google localement » activé ;
  - SportsPress : module Facebook désactivé (SDK Facebook sur toutes les pages, aucun widget utilisé) ;
  - WooCommerce : attribution des commandes désactivée (cookies `sbjs_*`).
- **Mu-plugin `mu-plugins/tkd-vie-privee.php`** :
  - Lato et Droid Sans du thème servies depuis `mu-plugins/tkd-polices/` (woff2 latin et latin-ext, licence OFL), avec les poignées `rookie-lato` et `premier-droid-sans` remplacées ;
  - plus de prefetch vers Google Fonts ;
  - la carte Google Maps d'Elementor (page Contact) s'affiche au clic, avec un lien « Ouvrir dans Google Maps ».
  - **Piège** : Elementor met en cache le rendu de ses widgets, donc le style et le script de la carte sont ajoutés sur toutes les pages, et non selon un indicateur posé pendant le rendu (première version corrigée).
- **TKD Parcours 1.12** : les vidéos des grades deviennent un bouton « Lire la vidéo ». Le lecteur youtube-nocookie ou Vimeo (`dnt=1`) se charge au clic et le bouton revient à la fermeture de la fenêtre. Le test a été entièrement synchronisé, car sa version était plus ancienne ; sauvegarde de la prod 1.11 dans `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-parcours-1.11.0/`.
- **Pages** :
  - **Mentions légales (6124, `/mentions-legales/`)** créée et ajoutée au menu « Accès rapide » (élément 6127). Elle contient l'éditeur, le directeur de la publication (Noé PETIT DE MIRBECK, président, confirmé par l'utilisateur), l'hébergeur OVH, la propriété intellectuelle, le droit à l'image, les données et les cookies.
  - **Politique de confidentialité (3)** : les deux mentions « à compléter » (lien de gestion des cookies, hébergeur) sont remplacées et la date de mise à jour passe au 17/11/2026.
- **Vérifié en prod** :
  - plus aucun appel à Google Fonts, Facebook ni sourcebuster ;
  - aucun cookie posé par le serveur pour un visiteur ;
  - carte et vidéos testées au clic dans Chrome.
- **Restent, sans cookies** : les miniatures de la Vidéothèque (i.ytimg.com) et une image Facebook (fbcdn) dans l'article Halloween.

**Sortie de SportsPress et allègement des images — prod le 17/11/2026** (l'utilisateur n'utilise aucune fonction de SportsPress Pro ; les élèves sont gérés par sp-build) :
- **Dépendances vérifiées** :
  - sp-build ne s'appuie sur SportsPress que pour un import facultatif (`class-ajax.php::import_sportpress`) ;
  - côté pages, seules Partenaires (`[sponsors]`), `bur` et `les-entraineurs` (`[staff_list]`) et `event-blocks` (`[event_blocks]`) en dépendent ;
  - l'en-tête Elementor 4351 utilisait la taille d'image `sportspress-fit-medium`, passée à `medium`.
- **Page Partenaires (2744)** : le shortcode `[sponsors]` est remplacé par un conteneur Elementor (9e92c0c) de 16 widgets Image (logo de la médiathèque, lien, largeur 200 px, hauteur 110 px, contain), dans le même ordre. IdaCréa et DG Gestion n'ont pas de lien, car il menait à leur fiche SportsPress. Texte alternatif « Logo … » ajouté aux 16 médias.
- **Cache PHP** : `.ovhconfig` (racine FTP) a déjà `environment=production`, ce qui active OPcache chez OVH. L'avertissement de Santé du site vient de ce qu'OPcache n'y est pas consultable. Temps de réponse mesuré : environ 0,65 s par page.
- **Images de l'accueil réencodées sous le même nom**, pour 2 349 Ko au lieu de 1 447 Ko :
  - slider (Silder1/2/3-3, Gemini) en JPEG qualité 75, 1 920 px au maximum ;
  - IllustrationPied en 900 px, qualité 78 (affichée en 416 px) ;
  - logo-tkd-claira.png en 600 px.
  - Originaux dans `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-images-originales-2026-11-17/`.
- **Fait avec l'accord de l'utilisateur** : `bur` (2752), `les-entraineurs` (2871) et `event-blocks` (1999) sont en brouillon, et **SportsPress Pro est désactivé** (pas supprimé : les 65 fiches d'élèves restent en base).
- **Vérifié en prod** :
  - `/player/…`, `/staff/…` et `/sponsor/…` renvoient vers l'accueil ;
  - l'API `sportspress/v2` répond 404 et le sitemap ne liste plus que les grades TKD Parcours ;
  - les 14 pages principales répondent 200, sans erreur PHP.

**TKD Parcours 1.13 (QCM Dan) — site de test le 17/11/2026** (`3c727bb`, dossier `DEPLOIEMENT_2026-11-17_claira-tkd-parcours_3c727bb`, envoi depuis le PC maison).
- **Envoi** : `outils\deployer.ps1` a deux nouveaux paramètres. `-Extension` permet d'envoyer une autre extension que sp_build. `-Session` donne le nom de la session WinSCP enregistrée : sur le PC maison, elle s'appelle `tkdclad@ftp.cluster121.hosting.ovh.net`, même serveur que cluster021.
- **Pièges** :
  - Le `.htaccess` de Claira refuse tous les `.json`. Les questions sont donc livrées en `data/qcm-dan.js`.
  - Après l'envoi de 15 h 12, annoncé conforme, deux fichiers avaient repris leur version précédente dix minutes plus tard (cause inconnue). Il a fallu les renvoyer à 15 h 23. Depuis, ils sont stables (deux contrôles par FTP et par HTTP). **Après un envoi, refaire `-Verifier` quelques minutes plus tard.**
  - Le premier envoi portait déjà le numéro 1.13.0 : un rechargement forcé du navigateur a été nécessaire sur le test. La prod n'est pas concernée.
- **Page créée sur le test** (accord de l'utilisateur) : « Révision QCM Dan » (5619, `/revision-qcm-dan/`), avec `[claira_qcm_dan]`.
- **Vérifié sur le test** :
  - TKD Parcours → QCM Dan : 724 questions, 32 thèmes, recherche et sélection ;
  - examen enregistré, lien `?examen=…` ouvert, examen passé et corrigé, puis examen supprimé ;
  - page publique : recherche, examen blanc 30 questions / 15 min, sans défilement horizontal.
- **Prod le 17/11/2026 à 15 h 27** (feu vert de l'utilisateur). La prod était bien en 1.12.0. L'envoi s'est fait en deux temps :
  1. les 4 nouveaux fichiers d'abord (dossier `…_3c727bb_etape1-nouveaux-fichiers`) ;
  2. puis le paquet complet.

  Ainsi, le fichier principal n'a jamais chargé un `includes/qcm-dan.php` absent. La 1.12 est sauvegardée dans `…_3c727bb\sauvegarde-prod-2026-11-17_152757\`. Les tailles sont conformes juste après l'envoi et au nouveau contrôle.
- **Page créée en prod** (accord de l'utilisateur) : « Révision QCM Dan » (6139, `/revision-qcm-dan/`). Elle n'est **pas encore dans le menu**.
- **Vérifié en prod** :
  - l'accueil répond 200, sans erreur PHP ;
  - TKD Parcours → QCM Dan : 724 questions ;
  - page publique : 3 onglets, la recherche « code moral » donne 18 questions, sans défilement horizontal.
- **Retour arrière** : `deployer.ps1 -Cible prod -Prod -Extension claira-tkd-parcours -Session tkdclad@ftp.cluster121.hosting.ovh.net -Restaurer <sauvegarde-prod-…>`. Les nouveaux fichiers peuvent rester.

**TKD Parcours 1.14 : QCM Dan réservé aux adhérents. Test puis prod le 17/11/2026 vers 15 h 38** (`60949ed`, feu vert de l'utilisateur). L'utilisateur a choisi :
- la reconnaissance par l'application `/app/`, car les adhérents n'ont pas de compte WordPress ;
- la page réservée, et pas seulement l'entrée de menu.

Détails :
- **Règle** : adhérent actif, adhésion à jour, catégorie Ado / Adulte, connecté à `/app/` sur l'appareil. Les comptes WordPress du club ont toujours accès. Voir `claira-tkd-parcours/EVOLUTION.md`.
- **Envoi en deux temps** : d'abord `…_60949ed_etape1` (assets et `includes/qcm-dan.php`, compatibles avec le fichier principal 1.13), puis le paquet complet. Les sauvegardes 1.13 sont dans `…_60949ed_etape1\sauvegarde-prod-2026-11-17_153840` et `…_60949ed\sauvegarde-prod-2026-11-17_153845`. Le nouveau code n'est apparu dans le HTML de la prod qu'après quelques secondes (cache PHP).
- **Menu « TKD Claira » (37), sous « Révision » (3104)** :
  - test : entrée 5621 → page 5619 ;
  - **prod : entrée 6140 → page 6139**, ordre 7, après « Apprendre en musique ».
- **Vérifié** :
  - compte admin (Chrome) : entrée visible, aussi en version mobile ;
  - visiteur non connecté (navigateur sans session, prod) : entrée cachée dans le sous-menu Révision et page « Réservé aux adhérents du club » avec le bouton vers l'application ;
  - le cas « adhérent connecté à l'application » a été testé hors WordPress, avec l'API simulée. **Il reste à essayer en vrai avec le lien d'un adhérent Ado/Adulte.**
- **Suite prévue (« dans un second temps »)** : accès depuis l'application `/app/` de sp_build, pour les Ado / Adulte (onglet ou lien). Sur iPhone, l'application installée ne partage pas sa session avec Safari.

**TKD Projets 2.2.1 — carte « Ma carte » : tuiles OpenStreetMap refusées (403) — test puis prod le 18/11/2026** :
- **Cause** : la page privée `?tkdp-zone=CLÉ` (`src/Front/ZonePage.php`) imposait `Referrer-Policy: no-referrer`, dans l'en-tête et dans une balise `<meta>`, pour ne pas faire sortir la clé du lien. Or OpenStreetMap refuse les tuiles demandées sans Referer et affiche à la place « Access blocked — App is not following the tile usage policy ».
- **Correction** : `strict-origin` dans les deux cas. Seul `https://tkdclaira.fr/` est transmis, jamais le chemin ni la clé.
- **À savoir** : l'en-tête réellement envoyé est celui du `.htaccess` racine (`strict-origin-when-cross-origin`, ajouté le 17/11), qui remplace celui de PHP ; c'est la balise `<meta>` de la page qui s'applique.
- **Vérifications** :
  - version 2.2.1 en ligne, `<meta>` correcte ;
  - le blocage d'OSM n'a pas pu être reproduit en local, car il n'est pas systématique. **Confirmé par l'utilisateur le 18/11/2026 : la carte s'affiche avec un lien réel** ;
  - sauvegarde de la 2.2.0 dans `DEPLOIEMENT_tkd-gala_2026-11-10/sauvegarde-prod-projets-2.2.0/`.
- **Non touchée** : l'ancienne copie `RefontePlugin\tkd-projets\` (`includes/zones.php`) a le même réglage, mais ce n'est pas elle qui tourne en prod.
**En attente** :
- **Avant le prochain chantier (décidé le 12/10/2026)** : rafraîchir la base du site de test (copie de la prod + `outils/rafraichir-site-test.sql`, procédure plus haut). Sa base date du 08/10 : il n'a ni les créneaux mensuels du samedi, ni les créneaux renommés et rattachés à un cours spécial, ni les couleurs, et la page « Horaires d'entraînement » y est encore en ligne.
- Page « Horaires d'entraînement » (TablePress absent) ; anciennes tables du jury ; origine du volume du journal d'erreurs.
- Tests à ajouter si utile : statut d'une cotisation (soldée / partielle / en attente), calculs de SP Compta.

---

*Créé le 11/09/2026. Sections 6 et 7 ajoutées le 06/10/2026, audit de sécurité et section 8 le 07/10/2026, étape 6 le 08/10/2026.*

**Application /app/ : bouton « Réviser le QCM Dan » + TKD Parcours 1.14.1 (retour à l'application) — site de test le 17/11/2026 vers 15 h 53** (sp_build `e911bb6`, Claira `c9725d9`, dossiers `DEPLOIEMENT_2026-11-17_sp_build_e911bb6` et `…_claira-tkd-parcours_c9725d9`).
- Choix de l'utilisateur : bouton sur l'Accueil, et bouton de retour sur la page du QCM.
- iPhone : lien dans la même fenêtre ; le scope « / » de l'application garde la page dans l'application installée, qui voit `spcal_jwt`. Aucun jeton dans l'adresse.
- Vérifié sur le test : `SPCAL.qcmUrl` = `/revision-qcm-dan/`, nouveau `app.js` chargé, page en 1.14.1 avec « ← Retour à l'application » en venant de `/app/`. **Reste** : essai avec le lien d'un adhérent Ado/Adulte, sur iPhone installé ; `-Verifier` de contrôle ; prod sur feu vert (envoyer Claira puis sp_build).

**Même chose en prod le 18/11/2026 vers 7 h 27** (Claira 1.14.1 d'abord, puis sp_build ; sauvegardes `sauvegarde-prod-2026-11-18_072726` et `…_072738` dans les deux dossiers). `-Verifier` du test refait avant : conforme. Les fichiers remplacés en prod étaient exactement la version précédente (sp_build = `21db974`, Claira = parent de `c9725d9`) : rien d'autre n'est parti. Vérifié en ligne : `/app/` sert `qcmUrl` = `/revision-qcm-dan/` et un `app.js` qui contient `renderQcmDan` ; la page charge `qcm-dan.js?ver=1.14.1` avec « Retour à l'application ». **Reste** : essai avec un vrai adhérent Ado/Adulte (et un enfant : pas de bouton), sur iPhone installé et sur Android.

**TKD Parcours 1.14.2 — retours de l'essai sur iPhone, site de test le 18/11/2026 vers 8 h 05** (`6c78d1a`, dossier `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_6c78d1a`).
- L'essai sur iPhone avec l'adhérent fictif « QCM TEST » (fiche 136 du site de test, Ado/adulte, 2026/2027, sans email) a fonctionné : bouton dans l'application, page ouverte dans l'application, retour. Le site de test **bloque l'envoi des emails** (WP Mail SMTP) : le lien personnel a été lu dans la fiche (lien « fiche-membre »).
- Corrections : sigles à points (« DAC » trouve « D.A.C. »), croix d'effacement de la recherche, plus d'encadré rouge collé sur la question suivante de l'examen blanc. Détails dans `claira-tkd-parcours/EVOLUTION.md`.
- Vérifié : hors WordPress (recherches, croix, examen en taille téléphone) ; sur le test, page en 1.14.2 et « durée DAC » → 2 questions. **Prod le 18/11/2026 vers 8 h 08** (feu vert de l'utilisateur) : sauvegarde `…_6c78d1a/sauvegarde-prod-2026-11-18_080750` = exactement la 1.14.1 ; contrôle des fichiers conforme juste après et quelques minutes plus tard ; en ligne, la page sert la 1.14.2, « durée DAC » → 2 questions, croix affichée. Essai de l'examen sur iPhone en prod à faire.

**TKD Parcours 1.14.3 — recherches sans résultat, site de test le 18/11/2026 vers 8 h 25** (`3dc4c3e` + `01fa356`, dossiers `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_3dc4c3e_etape1` puis `…_3dc4c3e`).
- Une recherche de la page du site qui ne trouve rien est gardée (texte seulement) et listée dans TKD Parcours → QCM Dan → « Recherches sans résultat », avec la recherche refaite sur les questions actuelles. Détails dans `claira-tkd-parcours/EVOLUTION.md`.
- Envoi en deux temps (fichiers du module, puis fichier principal qui accroche la route REST).
- Vérifié sur le test : anonyme et faux jeton refusés (401), adhérent fictif QCM TEST accepté, 3 lignes d'essai visibles dans le tableau de bord (laissées pour démonstration). **Prod le 18/11/2026 vers 8 h 27** (feu vert de l'utilisateur), en deux temps : sauvegardes `…_3dc4c3e_etape1/sauvegarde-prod-2026-11-18_082726` (exactement la 1.14.2) et `…_3dc4c3e/sauvegarde-prod-2026-11-18_082731`. Contrôle des fichiers conforme juste après et quelques minutes plus tard. En ligne : la page charge la 1.14.3, la route refuse un anonyme et un faux jeton (401), le tableau de bord montre 724 questions et la section « Recherches sans résultat », sans erreur PHP.
- Piège : un onglet Chrome piloté par Claude peut rester bloqué sur le site de test après des requêtes trop longues ; rouvrir un onglet suffit.

**QCM Dan pour les entraîneurs — TKD Parcours 1.14.4 + sp_build `c1a810c`, site de test le 18/11/2026 vers 8 h 35** (Claira `0b6ae4a`).
- Demande de l'utilisateur : le lien du QCM dans l'application sur son Android. Il n'y a pas d'application Android à part : `/app/` est la même partout. Le bouton manquait parce que l'utilisateur l'ouvre en **espace entraîneur**, où il n'était pas prévu.
- **sp_build** : bouton « Réviser le QCM Dan » sur l'Accueil de l'espace entraîneur, pour un entraîneur ouvert par son lien personnel. Il n'apparaît pas en mode PIN seul.
- **TKD Parcours** : `qcm-acces.js` accepte aussi le jeton d'entraîneur (`spcal_trainer_token`), contrôlé par la nouvelle route `GET claira-tkd/v1/qcm/acces-entraineur`. Celle-ci interroge sp_build (`entraineur/session`) et ne renvoie que oui ou non : le PIN reste sur le serveur. Les recherches sans résultat des entraîneurs sont acceptées.
- **Vérifié** :
  - hors WordPress : 6 contrôles serveur de plus, l'espace entraîneur affiche le bouton, la page reconnaît l'entraîneur et affiche le retour, un faux jeton est refusé, pas de bouton en mode PIN, le parcours adhérent est inchangé ;
  - sur le test : la route répond « non » sans jeton, avec un faux jeton ou avec un texte qui n'est pas un jeton ; la page est en 1.14.4.
- **Pas essayé avec un vrai entraîneur** : l'administration n'affiche pas les jetons. À faire sur l'Android de l'utilisateur. **Prod le 18/11/2026 vers 8 h 37** (feu vert de l'utilisateur), Claira d'abord puis sp_build. Sauvegardes `…_0b6ae4a/sauvegarde-prod-2026-11-18_083703` (exactement la 1.14.3) et `…_sp_build_c1a810c/sauvegarde-prod-2026-11-18_083708` (identique au paquet `e911bb6`). Contrôle des fichiers conforme juste après et quelques minutes plus tard. En ligne : la page charge la 1.14.4, la route `acces-entraineur` refuse un faux jeton, l'application sert `renderQcmDan(true)`. **Essai réussi le 18/11/2026 par l'utilisateur, sur Android (espace entraîneur) et sur iPhone.**

**TKD Projets 2.0.0 : réécriture de l'extension du président — site de test le 18/11/2026 vers 11 h 10** (`0831ce8`, puis `22537f0` pour une retouche de style). Pas en prod : la prod n'a pas cette extension.
- **Contexte** : analyse et plan dans `RefontePlugin\tkd-projets-ANALYSE.md`. La 1.6.0 telle que reçue est le commit `3b5906b`.
- **Décisions de l'utilisateur** :
  - budget visible du bureau seulement ;
  - seul le président propose et valide les dépenses de projet, qui entrent directement dans SP Compta ;
  - trois types tout de suite : Gala, Fêtes, Compétition ;
  - Gala reste une extension à part, branchée plus tard.
- **Contenu** :
  - droits par projet (gestionnaire, responsable, membre), équipes et tâches modèles datées ;
  - pièces jointes limitées à la médiathèque publique ;
  - liens « Ma carte » hachés, expirants et révocables ;
  - outils RGPD et `uninstall.php`.

  Détail dans `tkd-projets/README.md`, suite dans `tkd-projets/EVOLUTION.md` (étapes 3 à 6 : SP Compta, onglet Budget, Gala).
- **Vérifié hors WordPress** :
  - 26 tests `outils/tests/TkdProjets*Test.php` ;
  - PHPStan au niveau 5 sur tkd-projets et PHP_CodeSniffer, sans erreur ;
  - **mais** PHPUnit 12 demande PHP 8.3 et le PC maison a PHP 8.2 : les tests ont été lancés avec un petit lanceur de remplacement (assertions équivalentes) ;
  - Node absent du PC maison : la syntaxe JavaScript a été vérifiée dans le navigateur.
- **Envoi sur le test** : contrôle des tailles conforme. L'ancien dossier `includes/` (1.6.0) a été supprimé du serveur, avec une copie dans `DEPLOIEMENT_2026-11-18_tkd-projets_0831ce8/sauvegarde-test-2026-11-18_110823/`.
- **Essais sur le test (Chrome)** :
  - mise à jour automatique : le projet existant est passé en type « Autre » et son créateur, le président, en est devenu responsable ;
  - aucune erreur dans la console ;
  - création d'un projet « Fêtes » avec ses 7 tâches datées (J-60 → J+7) ;
  - un justificatif SP Compta (n° 5484) joint à une tâche est **refusé**, une image publique est gardée ;
  - l'attribution à « abonné » et la création d'un projet de type « Autre » sont refusées ;
  - carte : zone enregistrée, lien créé puis coupé, zone à 2 coins refusée ; un lien mal formé ou inconnu donne « Lien invalide » ou « Lien expiré » (404) ;
  - le formulaire du projet montre le type, l'état et l'équipe ; la page Réglages liste 10 comptes.

  Le projet d'essai a été supprimé.
- **Pas essayé** :
  - l'ouverture d'une carte avec un vrai lien : les mails sont bloqués sur le test (`WPMS_DO_NOT_SEND`), donc aucune clé n'est lisible ;
  - la vue d'un simple membre : il faudrait se connecter avec un autre compte. Les règles sont couvertes par les tests.
- **Piège** : le navigateur intégré de l'application Claude reçoit un 401 sur dev.tkdclaira.fr (protection par mot de passe) ; passer par Chrome.

**SP Compta 0.3.0 : lignes de budget des projets et porte d'entrée pour TKD Projets — site de test le 18/11/2026 vers 11 h 22** (`dcecae8`). C'est l'étape 3 du plan « Gestion de projets ». Pas en prod.
- **Contenu** :
  - nouvelle table `…sp_compta_budget_ligne` (schéma 1.5.0, ajout seul) ;
  - `ProjetBilan::parCategorie()` : prévu, réalisé et écart par catégorie, dépenses « hors budget » signalées ;
  - `Integration/ProjetsApi` : seule porte de TKD Projets vers la trésorerie, réservée au bureau ;
  - onglet Projets : tableau « Budget par catégorie » sur la fiche, budget prévu en lecture seule quand il y a des lignes, lignes supprimées avec le projet.

  Les totaux prévus d'un projet deviennent la somme de ses lignes, donc le rapport AG est inchangé. 8 fichiers envoyés. Les fichiers remplacés étaient bien ceux de la 0.2.0 : la sauvegarde `…_dcecae8/sauvegarde-test-2026-11-18_112230` a été comparée à git.
- **Vérifié hors WordPress** :
  - 13 tests purs réussis (bilan par catégorie, validation des lignes, et les 5 tests existants de `ProjetBilanTest`), avec un petit lanceur, faute de WordPress de test ;
  - PHPStan sans erreur ;
  - PHP_CodeSniffer : rien de nouveau. `ProjetScreen.php` avait déjà 23 erreurs et 12 avertissements avant la modification.
  - Les tests qui touchent la base (dépôt, API, écran) sont écrits mais **non exécutés**. Les mêmes cas ont été vérifiés en direct, ci-dessous.
- **Essai en direct sur le test** : une extension d'essai temporaire (`mu-plugins/zz-essai-projets-api.php`) a appelé `ProjetsApi`, puis a été **supprimée** (route en 404 ensuite).
  - Création d'un projet dans la saison 2026-2027.
  - 3 lignes enregistrées (la ligne vide est ignorée), totaux 370,50 € / 80 €.
  - Avec deux dépenses d'essai : catégorie 60 à 250 € prévus pour 230 € réalisés, catégorie 62 « hors budget » à 15 €.
  - Une ligne « recette » en catégorie 60 est refusée, et les lignes existantes restent intactes.
  - Fiche et formulaire de l'onglet Projets conformes (budget en lecture seule).
  - Données d'essai supprimées.
  - Pages Dépenses, Recettes, Projets, Solde, Rapport, Paramètres et TKD Projets sans erreur PHP.
- **Suite (étape 4)** : onglet Budget dans TKD Projets (bureau seulement) et dépense validée par le président. Celui-ci doit être coché dans « Accès bureau ».

**Gestion de projets, étape 4 : onglet Budget et dépense validée par le président — site de test le 18/11/2026 vers 12 h 26** (`c605a09`, puis `632b094` pour l'affichage des montants). Envois : SP Compta 0.4.0 puis TKD Projets 2.1.1. Pas en prod.
- **SP Compta 0.4.0** (sans changement de schéma) :
  - `ProjetsApi::enregistrerDepense()` passe par `DepenseScreen::saveFromRequest()`, comme la saisie rapide. Le justificatif va dans le dossier protégé.
  - Elle refuse un projet clôturé, une date hors de la saison, un montant nul ou une catégorie inconnue.
  - S'y ajoutent `sousCategoriesDepense()`, `modesPaiement()` et `projetsDeSaison()`.
- **TKD Projets 2.1.x** :
  - onglet « 💶 Budget », visible du seul bureau : relier le projet à la trésorerie (le créer, ou choisir un projet existant), budget prévu en lignes, bilan au total et par catégorie, mouvements ;
  - formulaire « Dépense validée par le président », pour le seul président choisi dans *Projets → Réglages* (nouveau réglage `tkdp_president`) ;
  - modifier le projet met à jour son nom, ses dates et son état dans la trésorerie ;
  - nouveaux fichiers : `src/Compta.php`, `src/Rest/BudgetController.php`, `assets/budget.js`.
- **Vérifié hors WordPress** : 26 tests TKD Projets et 13 tests SP Compta réussis (lanceur de remplacement) ; PHPStan au niveau 5, avec SP Compta visible, et PHP_CodeSniffer sans erreur. Les tests SP Compta qui touchent la base sont écrits mais non exécutés.
- **Essai en direct (Chrome)** :
  - projet « Compétition » au 07/02/2027, non relié au départ (2 projets compta de la saison proposés) ;
  - enregistrer 3 lignes l'a relié tout seul (projet compta créé, nature Compétition, saison 2026-2027, totaux 210,50 € / 60 €) ;
  - dépense refusée (403) tant que personne n'était président ;
  - avec le président réglé sur le compte de l'utilisateur, le temps de l'essai : dépense de 118,40 € avec photo, enregistrée en catégorie 62, avec « validée par … (TKD Projets) » dans le détail. Le justificatif s'ouvre par le lien protégé de SP Compta et n'est pas dans la médiathèque. Le bilan est passé à 120 € prévus pour 118,40 € réalisés ;
  - refusées : date hors saison, montant nul, catégorie inconnue ;
  - l'onglet s'affiche correctement (capture). Correction : « 90,5 » devenait « 90,50 ».
- **Nettoyage** :
  - 3 dépenses d'essai, 1 justificatif, 2 projets compta d'essai et le projet TKD supprimés ;
  - réglage Président remis à vide, liste des gestionnaires inchangée.
  - **Restes de l'étape 3 rattrapés** : le contrôle « la route d'essai a disparu » avait envoyé un POST pendant que l'extension d'essai était encore chargée. Il avait recréé un projet « ESSAI API Fête de Noël » (n° 4) avec 2 dépenses : tout a été supprimé ici.
- **À faire par l'utilisateur** :
  - choisir le président dans *Projets → Réglages* ;
  - le cocher dans *Trésorerie → Paramètres → Accès bureau*.
- **Prod** : la prod n'a ni TKD Projets ni SP Compta 0.3/0.4. Le passage en prod attend le feu vert de l'utilisateur.

## 18/11/2026 — QCM Dan 1.14.5 : « date de création de la FFTDA »

- Retour d'un adhérent (question posée à l'examen). La page fftda.fr « Historique fédéral » était déjà dans les données (quiz officiel), ainsi que la question des statuts sur la fondation de la FFTDA. La recherche ne la trouvait pas : synonymes création / fondée / fondation, « date » ignoré, énoncé mieux pesé. Vérifié hors WordPress. Test puis prod le 18/11/2026 vers 13 h 30 (feu vert de l'utilisateur), fichiers conformes, la prod sert `qcm-dan.js?ver=1.14.5`. Sauvegarde : `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_4691f3c/sauvegarde-prod-2026-11-18_133037`. « fftda » seul : 471 questions, celle des statuts vers la 90e place (normal : mot présent partout).

**Gestion de projets, étape 5 : projets de type Gala reliés à TKD Gala — TKD Projets 2.2.0, site de test le 18/11/2026 vers 13 h 28** (`865347c`). **TKD Gala n'est pas modifiée** : seul son README signale les méthodes que lit TKD Projets. Pas en prod.
- **Contenu** :
  - colonne `gala_edition` : un projet Gala est relié à l'édition en cours, et la date de l'évènement est reprise de la date du gala si elle est vide ;
  - onglet « 🎭 Gala » (`src/Gala.php`, `GalaController`, `assets/gala.js`), avec des totaux seulement, sans donnée personnelle ;
  - dans l'onglet Budget, la recette « Repas du gala (N × prix €) » est proposée en catégorie 70 ;
  - un onglet mémorisé qui n'existe pas pour le projet ouvert revient au Gantt.
- **Vérifié hors WordPress** : 30 tests TKD Projets réussis, dont 4 nouveaux (`TkdProjetsGalaTest`) ; PHPStan niveau 1 et PHP_CodeSniffer sans erreur.

  Au niveau 5, avec le code de Gala visible, PHPStan signale seulement que les `method_exists()` de `Gala::available()` sont « toujours vrais ». Ce sont des sécurités voulues : Gala inactive, ou méthode renommée.
- **Essai en direct (Chrome)**, avec les données d'essai du site de test (édition « 2026 », 2 clubs, 4 démonstrateurs, 2 repas à 5 €, 1 candidature retenue, 1 piste manquante, pas de date de gala réglée sur le test) :
  - projet « ESSAI Gala 2027 » créé avec ses 12 tâches modèles, relié à l'édition 2026. Les tâches sont sans dates, faute de date de gala sur le test ;
  - onglet Gala conforme (capture) ;
  - route `/gala` refusée sur un projet qui n'est pas de type Gala ;
  - dans l'onglet Budget, la suggestion « Repas du gala (2 × 5 €) = 10 € » remplit bien la ligne. Elle n'a pas été enregistrée, donc rien n'a été créé dans la trésorerie ;
  - projet d'essai supprimé.
- **Remarque** : sur le site de test, les réglages du gala sont restés à l'édition « 2026 » sans date. La prod est en 2027.
- **Étape 6** (après le gala 2027 et la purge de ses données) : décider si le code de Gala devient un module de TKD Projets.

**Gestion de projets en prod — SP Compta 0.4.0 et TKD Projets 2.2.0, le 18/11/2026 vers 13 h 33** (commit `805fa30`, feu vert de l'utilisateur). Marche à suivre : `DEPLOIEMENT_2026-11-18_PROD_gestion-projets_LISEZMOI.md`.
- **Avant l'envoi** :
  - les 5 fichiers de SP Compta en prod ont été récupérés et sont identiques à la 0.2.0 de git ;
  - les dossiers de prod sont identiques, en taille, à ce qui tourne sur le test.
- **SP Compta 0.4.0** : 8 fichiers, contrôle conforme. Sauvegarde dans `…PROD_sp-compta-0.4.0_805fa30/sauvegarde-prod-2026-11-18_133354`, exactement la 0.2.0.
  - En ligne, sans erreur PHP : Projets (13 projets compta, fiche d'un projet), Dépenses, Recettes, Solde, Rapport, Paramètres, Sponsors, Indemnités Km, et l'accueil du site.
  - La table `…sp_compta_budget_ligne` est créée à l'ouverture de la Trésorerie.
- **TKD Projets 2.2.0** : 37 fichiers, contrôle conforme. L'extension apparaît dans *Extensions* en 2.2.0, **pas encore activée** : l'activation attend l'accord de l'utilisateur.
- **TKD Gala** : inchangée.
- **Reste** :
  - activer TKD Projets ;
  - régler les gestionnaires et le président ;
  - cocher le président dans « Accès bureau » ;
  - contrôle en ligne d'un projet Gala, sans e-mail, car les mails partent vraiment en prod ;
  - refaire `-Verifier`.
- **Activation de TKD Projets en prod, le 18/11/2026 vers 13 h 45** (accord de l'utilisateur) : « Extension activée », sans erreur, et le menu Projets apparaît.
  - **Contrôle en ligne** avec un projet Gala d'essai, sans aucun e-mail : les 12 tâches modèles n'ont personne d'attribué.
    - Le projet est relié à l'édition **2027** et la date du **30/01/2027** a été reprise du gala ; tâches datées du 02/09/2026 au 01/03/2027.
    - Onglet Gala : inscriptions ouvertes, date limite le 15/01/2027, 0 club inscrit pour l'instant, 1 candidature retenue (capture).
    - Onglet Budget disponible : saison 2026-2027, 6 projets compta proposés pour le relier. Rien n'a été enregistré.
  - Projet d'essai supprimé ; rien n'a été créé dans la trésorerie.
  - Sans erreur PHP : Projets, Réglages, Gala, Trésorerie → Projets et l'accueil du site.
  - **Reste à l'utilisateur** : cocher les gestionnaires et choisir le président (*Projets → Réglages*), puis cocher le président dans « Accès bureau ».

## 18/11/2026 — QCM Dan 1.14.6 : les deux dates de création de la FFTDA

- Les quiz officiels posent deux questions : 1er septembre 1995 (le CNT devient la FFTDA, historique) et 14 octobre 1994 (fondation selon les statuts). « création FFTDA » sort maintenant les deux, avec un encadré « À retenir ». Nouvel objet `COMPLEMENTS` dans qcm-dan.js. Vérifié hors WordPress ; pas encore sur le test ni en prod.

## 18/11/2026 — QCM Dan 1.14.6 en prod (14 h 09)

- Feu vert de l'utilisateur (« Tout, puis prod »). Synonymes sur trois niveaux (mêmes sens, mots voisins comptés moins fort, repli « les plus proches »), 5 questions du club tirées des annales 2e Dan 2022/2023 (réponses : fftda.fr Historique fédéral, et World Taekwondo pour le 28 mai 1973), note « deux dates » sur la création de la FFTDA.
- Test puis prod, fichiers conformes ; vérifié en ligne sur le tableau de bord du test et de la prod (729 questions, `qcm-dan.js?ver=1.14.6`). Validé par l'utilisateur sur iPhone et Android. Sauvegarde : `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_16acc13/sauvegarde-prod-2026-11-18_140854`.
- Questions d'arbitrage des annales (catégories de poids, âge de référence, plastron) non ajoutées : pas de source officielle à jour trouvée.

## 18/11/2026 — QCM Dan 1.14.7 en prod (14 h 25)

- Feu vert de l'utilisateur. 10 questions d'arbitrage des annales 1er/2e Dan 2022/2023 ajoutées au thème « Annales (ajouts du club) » (15 questions, 739 au total), réponses lues dans les règlements FFTDA (arbitrage combat 2022, réglementation compétitions 30/09/2025, poomsae sept. 2025, catégories 2026/2027).
- Test puis prod, fichiers conformes, la prod sert `qcm-dan.js?ver=1.14.7`, validée par l'utilisateur sur iPhone et Android. Sauvegarde : `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_2915f57/sauvegarde-prod-2026-11-18_142509`.
- À revoir à chaque saison : catégories de poids et barème des quotas (notes des questions 6, 11 et 12).

## 18/11/2026 — QCM Dan 1.14.8 et 1.14.9 en prod (14 h 38)

- Feu vert de l'utilisateur. 1.14.8 : une question collée mot pour mot sort en tête (739 sur 739, contre 714 sur 724 avant). 1.14.9 : les 15 questions du club deviennent « Connaissances complémentaires (non officiel) », avec un badge, hors examens blancs, tirages et sélections (25 examens d'essai, aucune question non officielle).
- Test puis prod, fichiers conformes, la prod sert `qcm-dan.js?ver=1.14.9`, validée par l'utilisateur sur iPhone et Android. Sauvegarde : `DEPLOIEMENT_2026-11-18_claira-tkd-parcours_897c87a/sauvegarde-prod-2026-11-18_143759`.

## 27/11/2026 — Surveillance des mises à jour (chantier évolution, lot 1) : mu-plugin `tkd-surveillance` sur le test

- **`mu-plugins/tkd-surveillance.php` (TKD Surveillance 1.0.0)**, indépendant des extensions. Contrôle programmé ~90 s après chaque mise à jour (`upgrader_process_complete`, traductions exclues) ou dès qu'un changement de version est constaté (WordPress, PHP, MySQL, thème, extensions actives ; passage toutes les heures et à l'ouverture de l'admin). Vérifie : extensions désactivées ou en pause depuis le dernier contrôle, exigences PHP / WordPress des extensions du club, journal de base de données de sp_build (`sp_cal_schema_journal`), adresses REST et shortcodes disparus (comparés à une référence = dernier état sans erreur, une par contexte admin / tâche), tâches récurrentes du club disparues ou en retard d'un jour, pages clés (accueil, `/app/`, manifeste, connexion, index REST, formulaire d'adhésion), erreurs fatales PHP (notées via le filtre `wp_should_handle_php_error` de WordPress, adresse enregistrée sans ses paramètres). Rapport par e-mail (contrôles automatiques ; destinataires réglables, sinon l'adresse admin), page Outils → Surveillance du site (bouton « Lancer le contrôle », historique des 20 derniers, erreurs fatales, référence), bandeau rouge dans l'admin en cas d'erreur, test dans Outils → Santé du site, liste de 6 gestes manuels.
- Site de test protégé par mot de passe : les pages ne se vérifient qu'en lançant le contrôle depuis l'admin (l'identification du navigateur est relayée, jamais enregistrée) ; en automatique, signalé « non vérifiable ».
- Vérifié hors WordPress : PHPStan niveau 5 et PHP_CodeSniffer (sécurité) sans erreur, logique de comparaison testée (adresses, shortcodes, versions, tâches, base, erreurs fatales). Déposé sur le site de test le 27/11/2026, **pas encore vu dans l'admin du test** (site protégé). Pas en prod.
- **`outils/verifier.ps1`** : options `-CibleWP 7.2` (PHPStan avec les définitions de cette version de WordPress, téléchargées puis celles du dossier remises en place) et `-CiblePHP 8.5` (compatibilité PHP_CodeSniffer). Essayé avec `-CibleWP 7.0` : passage 7.1.2 → 7.0.1 puis retour à 7.1.2, `composer.json` / `composer.lock` inchangés. Rendu utilisable sur ce poste : sp_build pris dans le dépôt `RefontePlugin\sp-build` quand il n'y a pas de copie à côté des add-ons (avant, sp_build n'était pas analysé ici et PHP_CodeSniffer s'arrêtait), Composer via `composer.phar`, Node.js absent signalé (avant : « 0 en erreur » trompeur), tests sautés sous PHP 8.3 (le poste a PHP 8.2). `mu-plugins` ajouté aux analyses. Réglages PHPStan communs dans `phpstan-base.neon`.
- Constat : maintenant que sp_build est analysé ici, PHPStan relève 15 remarques anciennes (variables des gabarits, `DOING_AJAX`, `include` de gabarits) et PHP_CodeSniffer 1885 erreurs de sécurité / style dans 82 fichiers, toutes antérieures ; même nombre avec WordPress 7.0 et 7.1, donc rien de propre à une version.
- **En prod le 27/11/2026 (8 h 46), feu vert de l'utilisateur.** Premier contrôle lancé depuis l'admin de prod, tout au vert (5 s) : WordPress 7.1.5, PHP 8.4.28, MySQL 8.0.46, 14 extensions actives dont 7 du club, base sans erreur, 46 espaces d'adresses REST et 64 shortcodes enregistrés comme référence, 8 tâches du club à l'heure, 6 pages clés en état, aucune erreur fatale. Rapports envoyés à l'adresse admin du site. Reste : voir le module sur le site de test (contrôle depuis l'admin du test), puis premier essai réel avec les 3 mises à jour en attente (test d'abord).

## 02/12/2026 — Billetterie HelloAsso (plugin du président) reprise dans le dépôt, 2.8.0

- `billetterie-helloasso/` : import tel quel de la 2.7.0 du site de test (`8487608`), puis corrections 2.8.0 (8 points, voir `billetterie-helloasso/EVOLUTION.md`). Reste une extension séparée, pas de fusion avec sp_build.
- Vérifié hors WordPress (syntaxe, PHPStan, bancs d'essai commandes et application de scan). **Ni sur le test ni en prod.**
- Suite prévue : essai sur le test (bac à sable HelloAsso), puis liaisons Gala / Projets (totaux), Compta (recette à valider), bouton de scan pour les entraîneurs, Surveillance.
- **2.8.0 déposée sur le test le 02/12/2026** (`e6d36da`, 14 fichiers relus à l'identique). Le dev était identique à `8487608` avant l'envoi. Sauvegarde : `DEPLOIEMENT_2026-12-02_billetterie-helloasso_e6d36da/sauvegarde-test` (147 fichiers). **Pas encore vu dans l'admin du test** (Chrome non connecté) : mise à jour de la base (version 6) à contrôler à la première visite.
- **Contrôle sur le test le 02/12/2026** (Chrome de l'utilisateur, sans achat ni scan) : événements, commandes, réglages (mode test coché, 0 mois), `/billetterie-scan/` et `/test-billetterie/` chargent en 2.8.0 sans erreur fatale ; base en version 6. Commande 6, en attente depuis la veille, passée « Expirée » par le nouveau balayage. Au journal PHP : deux « Duplicate column » (deux premières visites en même temps, sans conséquence) et un avertissement ancien PHP 8.4 (`class-pdf.php:45`, paramètre `array $tickets = null`).
- **Avertissement PHP 8.4 corrigé le 02/12/2026** (`class-pdf.php:45`, `?array $tickets = null`), déposé sur le test et relu à l'identique ; aperçu du billet PDF généré, plus aucun avertissement au journal après l'envoi. Version inchangée (2.8.0).

## 02/12/2026 — Liaisons Billetterie → TKD Gala 1.7.0 → TKD Projets 2.3.0

- `BHA_Api` (Billetterie 2.9.0), `Tkd_Gala_Billetterie` (Gala), onglet Gala de Projets (recettes : bureau seulement). Commit `93d9548`. Feu vert de l'utilisateur : « si tout est bon tu peux basculer en prod ».
- **Test** : les trois extensions déposées, édition 2026 reliée à l'événement 1. Essais de la billetterie : voir `billetterie-helloasso/EVOLUTION.md`. Données d'essai laissées : commandes 7 à 10 (test-liaison@example.com), deux en attente qui expirent seules ; projet d'essai supprimé.
- **Prod** : TKD Gala 1.7.0 et TKD Projets 2.3.0 (8 fichiers relus à l'identique, admin contrôlée sans erreur ; sauvegarde `DEPLOIEMENT_2026-12-02_liaisons-billetterie_93d9548/sauvegarde-prod`). **Billetterie NON mise en prod** : paiement, e-mails et remboursement HelloAsso jamais essayés de bout en bout. Les liaisons restent invisibles tant qu'elle n'y est pas.
- **Simulation billetterie sur le test, 02/12/2026** : voir `billetterie-helloasso/EVOLUTION.md`. Simulateur (`mu-plugins/tkd-simu-ha.php`, `wp-content/tkd-simu`) retiré et vérifié absent. Commandes d'essai 11 à 17 annulées, places libérées. Effet de bord : la commande 5 (invitation du test) a épuisé ses 5 essais d'envoi, e-mails bloqués.
- **Billetterie 2.9.1 (e-mail de conflit à l'acheteur) déposée sur le test le 02/12/2026** (`60f1235`, 3 fichiers relus à l'identique). Pas en prod.
- **Achat réel en bac à sable (utilisateur), 02/12/2026** : commande 18, 2 billets, 10,30 € (intention 320420, commande HelloAsso 104329), payée, 2 billets scannés sur téléphone, PDF servi, totaux Gala à jour (2 vendus, 10 €). E-mail non parti (envois bloqués sur le test). **Reste : remboursement bac à sable** (accès HelloAsso à fournir par l'utilisateur ou le président) et un e-mail reçu.

## 02/12/2026 — Billetterie HelloAsso 2.9.1 en prod

- Feu vert de l'utilisateur : « Prod sans attendre » (remboursement bac à sable non essayé, e-mail réel non vu). 148 fichiers (sans LISEZMOI ni EVOLUTION), identiques au dépôt et au test, relus à l'identique. Dossier nouveau : rien remplacé. **Activée**, base créée, aucune erreur dans l'admin.
- **Aucune vente possible** : pas d'événement, pas de page publique, identifiants HelloAsso non saisis, mode test coché. TKD Gala propose maintenant de relier l'édition.
- Retour en arrière : désactiver l'extension (les tables `bha_*` restent).
- Reste : identifiants réels (utilisateur ou président), événement et plan de salle, CGV, page avec `[billetterie]`, édition reliée, durée d'anonymisation, remboursement bac à sable, e-mail reçu.
- **Événement et plan de salle copiés du test en prod le 02/12/2026** (demande de l'utilisateur) : événement 1, 588 places, **en brouillon** ; 24 champs sur 25 identiques, seul le statut diffère. Ni commande, ni réglage, ni code promo copiés ; édition Gala non reliée.
- **Édition Gala 2027 reliée à l'événement 1 en prod le 02/12/2026** : totaux vus dans Gala et dans Projets, autres réglages de Gala inchangés.
- **Page « Billetterie » créée en prod en brouillon** le 02/12/2026 (page 6180, `[billetterie id="1"]`, commentaires fermés). Aide aux essais pour le président : `RefontePlugin\Aide-billetterie-essais.pdf` (hors dépôt).
- **CGV billetterie publiées en prod** le 02/12/2026 (page 6181, `/cgv-billetterie/`, 11 articles), à la demande de l'utilisateur ; non relues par un juriste, pas encore choisies dans les réglages de la billetterie. Pages 6180 et 6181 : modèle Elementor pleine largeur, cadre centré. À compléter : médiateur de la consommation (aussi un texte « à compléter » dans les CGV boutique, page 5896, article 15).
- **CGV billetterie (6181) choisies dans les réglages de la billetterie en prod** le 02/12/2026 ; autres réglages inchangés.

- **02/12/2026 — Kibon dans TKD Parcours (Claira 1.15.0)** : onglet Kibon de la révision (120 cartes, tirage au sort animé, passage, impression, projection). Déposée sur le site de test le 02/12/2026 (6 fichiers relus, page et administration contrôlées), puis en prod le même jour (page et administration contrôlées). Détail : `claira-tkd-parcours/EVOLUTION.md`, `outils/kibon-dan/LISEZMOI.md`.
- **Billetterie 2.10.0 sur le test le 02/12/2026** (retour du président) : remboursement total = commande et billets « Remboursé », places remises en vente même si scannées (commande 19 du test corrigée) ; nature du paiement obligatoire pour une vente hors ligne (essai : commande 22, remboursée). **En prod le même jour** (10 fichiers relus, base 7, aucune commande, événement toujours en brouillon).
- **Kibon, étape 2 (Claira 1.16.0)** le 02/12/2026 : lexique et quiz, sur le test (5 fichiers relus), puis en prod le même jour. Le Kibon reste hors du moteur de recherche théorique (choix de l'utilisateur). Traductions à relire par un entraîneur.
- **Kibon, étape 3 (Claira 1.17.0)** le 02/12/2026 : poomsae de l'examen (vidéos actuelles de la vidéothèque, Kukkiwon, non remplacées) et lien vidéo par carte de Kibon ; sur le test (11 poomsae Kukkiwon reconnus, formulaire vidéo essayé puis vidé), prod sur ordre. Les poomsae sont reconnus par le titre YouTube gardé en cache : sur un site où la vidéothèque n'a jamais été ouverte, ouvrir TKD Parcours > Vidéothèque une fois.
- **Billetterie 2.11.0 sur le test le 02/12/2026** : « Erreur : rétablir le billet » sur un billet annulé sans remboursement (essais : commandes 24 à 26, toutes annulées). Prod encore en 2.10.0.
- **En prod le 02/12/2026** : Claira 1.17.0 (11 poomsae Kukkiwon reconnus, 120 champs vidéo) et Billetterie 2.12.0 (place gardée 15 min après une annulation sans remboursement, base 8, aucune commande, événement en brouillon).
- **Cahiers Baby retirés des pages publiques (Claira 1.17.1)** : test puis prod le 02/12/2026 (rien d'effacé ; 4 pages publiques contrôlées). Voir aussi sp_build (grille et application).
- **Kibon : mode d'emploi (Claira 1.18.0)** le 02/12/2026, test puis prod.
- **Page « Apprendre par grade » (3387, prod)** le 02/12/2026 : colonne « Baby (maternelle) » retirée dans Elementor ; chaque liste est maintenant sous son titre dans la même colonne, deux colonnes de 50 %. Même changement sur le site de test le même jour.
- **Billetterie 2.13.0 (dupliquer un événement)** le 02/12/2026 : test puis prod (fichiers relus identiques, pages publiques et formulaire « Dupliquer » contrôlés, rien enregistré). Ouvrir l'administration de prod par tkdclaira.fr, sans « www » (sinon la session se ferme). Essayé dans l'administration du test : copie (événement 2, brouillon « ESSAI duplication ») identique à l'original hors titre, date et statut. Sauvegarde : DEPLOIEMENT_2026-12-02_billetterie-2.13.0.
- **Billetterie 2.13.1** le 02/12/2026 : état HelloAsso `Refunding` signalé « Remboursement en cours ». Test puis prod (fichiers relus identiques, administration contrôlée). Sauvegarde : DEPLOIEMENT_2026-12-02_billetterie_2.13.1.
- **Billetterie 2.14.0 (portes d'accès par compte et par invitation)** le 02/12/2026 : demande du président, test puis prod (fichiers relus identiques, pages contrôlées). Sauvegarde : DEPLOIEMENT_2026-12-02_billetterie_2.14.0. En prod, base 9 créée à l'ouverture ; déposer `class-gates.php` avant le fichier principal.
- **Billetterie 2.14.1** le 02/12/2026 : réponses du président (contrôleur limité à sa porte, orientation complétée). Test puis prod (fichiers relus identiques). Sauvegarde : DEPLOIEMENT_2026-12-02_billetterie_2.14.1.
- **Billetterie 2.14.2** le 02/12/2026 : porte de l’invitation sur le billet et l’e-mail. Test puis prod (fichiers relus identiques). Sauvegarde : DEPLOIEMENT_2026-12-02_billetterie_2.14.2.
- **Santa secret (sp_build)** le 02/12/2026 : essayé dans WordPress sur le test et corrigé (f639860), **en prod le 02/12/2026**. Sauvegarde : DEPLOIEMENT_2026-12-02_sp_build_santa. En prod, déposer `class-santa.php` avant `class-admin.php`.

- **Cartes de révision des keups (Claira 1.19.0, `042309d`)** le 03/12/2026 : jeu de 58 cartes validé par l'entraîneur principal, page publique `[claira_cartes_club]`. Test : fichiers déposés et relus, page 5653 `/cartes-revision-keups/` créée, tirage Milieu et poomsae vérifiés, vidéos des Taegeuk trouvées. Sauvegarde `DEPLOIEMENT_2026-12-03_claira_cartes_1.19.0/test-avant`. **Prod le 03/12/2026** (feu vert de l'utilisateur) : sauvegarde `prod-avant` = exactement la 1.18.0, fichiers relus identiques, page 6213 `https://tkdclaira.fr/cartes-revision-keups/` publique (vérifiée sans connexion), tirage Rouges et vidéos des Taegeuk OK. Pas dans le menu ni dans l'application.

- **Accès aux cartes de révision** le 03/12/2026 (test puis prod) : Claira 1.19.1 (lien `#cartes=e` / `#cartes=a` qui choisit la catégorie, `claira_tkd_cartes_club_page_url()`) + sp_build `9ddaeaf` (bouton 🎴 « Cartes de révision » sur l'Accueil de /app/ pour tous les adhérents sauf Baby, et dans l'espace entraîneur). Le grade n'est pas présélectionné : les grades Enfant de sp_build (13e à 1er) ne suivent pas la numérotation des cahiers (16e à 1er). Menu prod « TKD Claira » > Révision : entrée 6214 après « Révision QCM Dan » (ordres suivants décalés de 1). Sauvegardes `DEPLOIEMENT_2026-12-03_cartes_menu_app`. Non essayé avec un vrai compte adhérent.

- **Claira 1.19.2** (couleur des ceintures dans la liste des grades des cartes) le 03/12/2026 : test OK (couleurs identiques à « Apprendre par grade »), sauvegarde `DEPLOIEMENT_2026-12-03_claira_1.19.2/test-avant`. **Prod le 03/12/2026** (feu vert de l'utilisateur) : prod-avant = exactement la 1.19.1, 4 fichiers relus identiques, couleurs vérifiées en ligne (Enfant et Ado-Adulte).

- **Claira 1.19.3** (10e keup Blanche en tête de la liste Ado-Adulte, tirage du 9e keup) le 03/12/2026 : test OK, sauvegarde `DEPLOIEMENT_2026-12-03_claira_1.19.3/test-avant`. **Prod le 03/12/2026** (feu vert de l'utilisateur) : prod-avant = exactement la 1.19.2, 3 fichiers relus identiques, 10e keup Blanche vérifié en ligne.

- **Claira 1.19.4** (16e keup Blanche en tête de la liste Enfant, tirage du 15e keup) le 03/12/2026 : test OK, sauvegarde `DEPLOIEMENT_2026-12-03_claira_1.19.4/test-avant`. **Prod le 03/12/2026** (feu vert de l'utilisateur) : prod-avant = exactement la 1.19.3, 2 fichiers relus identiques, 16e keup Blanche vérifié en ligne.

- **sp_build : annulation d'un cours depuis l'application** (demande du 04/12/2026 après une annulation de dernière minute sans ordinateur ; choix de l'utilisateur : bureau et entraîneurs, entraîneurs du jour prévenus aussi). Lien personnel seulement (pas le PIN commun), entraîneur ou bureau actif, cours des 7 prochains jours non terminé, motif obligatoire, fenêtre de confirmation avec le nombre de personnes prévenues. Même enregistrement et même e-mail aux adhérents que l'admin ; e-mail au bureau et aux entraîneurs du jour (qui a annulé). Cours annulés affichés barrés avec leur motif ; « Rétablir » seulement pour une annulation faite depuis l'application (e-mail « cours maintenu »). Pas de notification sur le téléphone : la classe d'envoi push n'existe pas dans sp_build. Commits `bcfe7cb` + `354be67`. Banc serveur (35 contrôles) et banc d'écran OK. **Déposé sur le test le 04/12/2026** (fichiers relus identiques, sauvegardes `DEPLOIEMENT_2026-12-04_annulation_app/test-avant` et `test-avant-2`). **Essai sur le test le 04/12/2026** avec le lien entraîneur de l'utilisateur : « Cours enfants » du lundi 07/12 annulé (aperçu 80 adhérents + 4 équipe, motif obligatoire, carte barrée avec motif et « Rétablir »), puis rétabli (carte revenue normale). E-mails bloqués sur le test (WPMS_DO_NOT_SEND) : 80 + 80 mis en file d'envoi, équipe 0 (wp_mail refusé sur le test, 4 attendus en prod). Prod sur feu vert.

- **Annulation depuis l'application : prod le 04/12/2026** (feu vert de l'utilisateur). Prod-avant = exactement `9ddaeaf`, 5 fichiers relus identiques, sauvegarde `DEPLOIEMENT_2026-12-04_annulation_app/prod-avant`. En ligne : route `/entraineur/annulation` répond (403 sans lien valable), app.js servi avec l'annulation, /app/ et accueil en 200. Rien annulé en prod. Reste : voir les vrais e-mails (adhérents et équipe) à la première annulation réelle.

- **Claira 1.20.0 : cartes Dan (Kibon) publiques** (demande du 04/12/2026). Onglet « Ceintures noires (Dan) » sur la page des cartes de révision (test : `/cartes-revision-keups/`), l'onglet Kibon de la page QCM renvoie vers elle, anciens liens `#kibon=…` redirigés. Commit `2e46545`. **Test le 04/12/2026** : 5 fichiers relus identiques (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.20.0/test-avant`), onglets, tirage et renvoi vérifiés. Titre et menu de la page WordPress (« Cartes de révision des keups ») non modifiés. Pas en prod.
- **Vérification 04/12/2026, toucher une technique** : sur les cartes Dan, pendant « C'est à moi », toutes les lignes (537/537) ont une traduction et s'ouvrent au doigt (Android émulé). Rien sur l'éventail du tirage ni sur les cartes keup (aucune traduction prévue pour les keups).
- **Claira 1.20.0 en prod le 04/12/2026** (feu vert de l'utilisateur) : prod-avant = exactement `9b07857`, 5 fichiers relus identiques, sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.20.0/prod-avant`. En ligne sans connexion : `https://tkdclaira.fr/cartes-revision-keups/#kibon` ouvre l'onglet « Ceintures noires (Dan) » (1er à 5e Dan, tirage, toutes les cartes) ; page QCM et accueil en 200.

- **sp_build : dispos, toucher un jour descend jusqu'à son détail** (demande du 04/12/2026 : sur téléphone, le détail s'affichait hors de l'écran, sous le calendrier). Pas de fenêtre par-dessus (risquée sur iPhone avec le clavier et les listes) : défilement instantané « au plus près » vers le panneau du jour, date qui clignote une fois (sauf si l'appareil demande moins d'animations). Le défilement « fluide » ne partait pas dans l'onglet piloté : remplacé par un défilement instantané. Commits `81e2fc1` + suivant. **Test le 04/12/2026** dans l'application (mode entraîneur, Mes dispos) : panneau amené juste sous l'en-tête. Sauvegardes `DEPLOIEMENT_2026-12-04_dispos_jour/test-avant` et `test-avant-2`. Pas en prod.
- **Dispos, descente vers le détail du jour : prod le 04/12/2026** (feu vert de l'utilisateur). Prod-avant = exactement `354be67`, fichier `includes/class-trainer-app.php` relu identique (`957f2e1`), sauvegarde `DEPLOIEMENT_2026-12-04_dispos_jour/prod-avant`. En ligne : routes de l'application entraîneur (session, annulation) répondent, /app/ et accueil en 200. Écran non revu en prod (lien personnel nécessaire) ; pas d'essai sur un vrai téléphone.

- **Claira 1.21.0 : traduction au toucher sur les cartes keup** (demande du 04/12/2026). Lexique des 34 techniques des cartes (`data/cartes-club-lexique.js`, à relire par un entraîneur ; « à confirmer » : Ap paldolegui, Nare). **Test le 04/12/2026** : 4 fichiers relus identiques (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.21.0/test-avant`), 34/34 techniques traduites et mot à mot complet (banc), toucher vérifié sur le test. **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.21.0/prod-avant`, 4 fichiers relus identiques, page publique chargeant le lexique 1.21.0, 34 techniques).
- **Claira 1.21.1** (04/12/2026) : « Ap paldolegui » précisé par l'utilisateur, coup de pied marteau jambe tendue (appelé aussi Neryo Tchagui), retiré des « à confirmer » (reste Nare). **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.21.1/test-avant`, 2 fichiers relus identiques). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.21.1/prod-avant`, 2 fichiers relus identiques).
- **Claira 1.21.2** (04/12/2026) : carte n° 6 Rouges « Membres inférieurs » (dès le 4e keup), « Nare Tchagui » remplacé par « Palkeup Dolyo Tchagui » (coup de coude latéral circulaire avec soutien de la main), choix de l'utilisateur ; la carte reste dans le groupe jambes. Plus aucun terme « à confirmer ». **Test puis prod le 04/12/2026** (sauvegardes `DEPLOIEMENT_2026-12-04_claira_1.21.2/{test-avant,prod-avant}`, 3 fichiers relus identiques, 58 cartes et 34 techniques traduites). `includes/import.php` (grades TKD Parcours) cite encore Nare Tchagui : non touché.
- **Claira 1.21.3** (04/12/2026) : retour en arrière de la 1.21.2 à la demande de l'utilisateur (Nare Tchagui existe) : « Nare Tchagui » remis sur la carte n° 6 Rouges, traduit « Double coup de pied enchaîné, sans poser la jambe entre les deux ». Palkeup Dolyo Tchagui retiré. **Test puis prod le 04/12/2026** (sauvegardes `DEPLOIEMENT_2026-12-04_claira_1.21.3/{test-avant,prod-avant}`, 3 fichiers relus identiques, 58 cartes, 34 techniques traduites).
- **Claira 1.22.0** (04/12/2026, demande de l'utilisateur) : cartes keup, chaque carte part de Tchoumbi Seugui (Kyorugui Tchoumbi Seugui pour les jambes) ; Ado-Adulte dès le 3e keup acquis, palier « Kibon FFTDA (1er Dan) » : les 24 cartes FFTDA du 1er Dan remplacent celles du club (2 + 2 + 2, 1 poomsae du club) ; Enfants inchangés. Choix : 3e keup acquis, Ado-Adulte seulement, départ comme la FFTDA. **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.22.0/test-avant`, 4 fichiers relus identiques ; banc : paliers par grade, 24 cartes FFTDA toutes traduites, départ traduit, vue téléphone). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.22.0/prod-avant`, 4 fichiers relus identiques ; page publique en 1.22.0, palier FFTDA et départs vérifiés en ligne). Cartes Tchoumjoum Seugui : proposition à valider, rien de codé.
- **Claira 1.23.0** (04/12/2026, choix de l'utilisateur) : cartes Tchoumjoum Seugui (cavalier) avec Montonn Jireugui dans chaque palier dès le premier keup (Baby exclus), et dès le 3e keup acquis (Enfant ; Ado-Adulte = FFTDA) les 3 cartes proposées (Montonn Yop Jireugui, Palkoup Pyojok Tchigui, mixte) ; jeu du club 64 cartes. Cartes FFTDA inchangées, 4 allers-retours comme l'examen Dan. **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.0/test-avant`, 5 fichiers relus identiques ; banc : cartes cavalier par grade, toutes traduites, 4 ronds sur carte FFTDA). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.0/prod-avant`, 5 fichiers relus identiques ; page publique en 1.23.0 : 64 cartes toutes traduites, cartes cavalier par grade et 4 allers-retours FFTDA vérifiés en ligne).
- **Claira 1.23.1** (04/12/2026, remarque de l'utilisateur : apparence différente) : les cartes FFTDA de l'onglet keup avaient le même style que l'onglet Dan mais un autre texte (« Carte FFTDA – Kibon 1er Dan », « Membres supérieurs », « B3. ») ; elles s'écrivent maintenant exactement comme dans l'onglet Dan (« Kibon – 1er Dan », « Membres supérieurs + positions », « 3. TCHOUMBI SEUGUI »). **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.1/test-avant`, 2 fichiers relus identiques). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.1/prod-avant`, 2 fichiers relus identiques ; 24 cartes FFTDA en ligne écrites comme l’onglet Dan).
- **Claira 1.23.2** (04/12/2026, remarque de l'utilisateur : police plus grande dans la liste keup) : « Mes cartes possibles » de l'onglet keup affichait les cartes au format « carte en grand » ; elles sont maintenant en petites cartes de même taille et même police que « Toutes les cartes » de l'onglet Dan (club et FFTDA). **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.2/test-avant`, 3 fichiers relus identiques ; banc : polices identiques, carte 186 x 290 comme l'onglet Dan). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.23.2/prod-avant`, 3 fichiers relus identiques ; en ligne : 31 petites cartes, même police que l’onglet Dan).
- **Claira 1.24.0** (04/12/2026, demande de l'utilisateur) : Enfant, Il, Y et Sam Poom ajoutés à la liste des grades visés ; cartes FFTDA du 1er Dan pour les trois (titre « Kibon – Il Poom »…, 4 allers-retours), poomsae de l'examen du Dan correspondant comme l'onglet Dan (choix : 1er Dan pour les cartes des trois, poomsae comme l'onglet Dan). **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.24.0/test-avant`, 3 fichiers relus identiques ; banc : tirage Y Poom complet 8/8, Ado-Adulte inchangé). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.24.0/prod-avant`, 3 fichiers relus identiques ; en ligne : Il, Y, Sam Poom dans la liste Enfant, tirage Sam Poom correct, vidéos Taegeuk 8, Koryo, Keumgang présentes).
- **Claira 1.24.1** (04/12/2026, demande de l'utilisateur) : Il, Y et Sam Poom de la liste Enfant avec pastille rouge/noire (grades « Rouge / Noire » de TKD Parcours) et étoiles comme les rouges (Y Poom ★, Sam Poom ★★, ajoutées car absentes des grades). **Test le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.24.1/test-avant`, 2 fichiers relus identiques ; banc PHP et écran). **Prod le 04/12/2026** (sauvegarde `DEPLOIEMENT_2026-12-04_claira_1.24.1/prod-avant`, 2 fichiers relus identiques ; en ligne : pastille rouge/noire et étoiles sur les trois Poom Enfant).
- **Claira 1.25.0 + sp_build `9d2dbfd`** (04/12/2026, décision de l'utilisateur : plus d'étoiles à partir de la ceinture rouge ni sur les Poom ; Enfant et Poom tout de suite, Ado-Adulte avec l'alignement FFTDA en attente). TKD Parcours : grades Enfant 2e keup « Rouge (*) » et 1er keup « Rouge (**) » renommés « Rouge » par une migration unique (option `claira_tkd_rouge_sans_etoiles`), données d'import corrigées, étoiles des Poom retirées des cartes. sp_build : correspondance Enfant « 2e rouge », « 1e rouge » ; conversion unique (option `sp_cal_rouge_sans_etoiles`, avec le nombre de lignes) des chaînes exactes « 2e rouge* » et « 1e rouge** » dans les fiches adhérents, examens, progression, candidats aux passages et adhésions en attente ; les rouges Ado-Adulte (« 2e rouge** », « 1e rouge*** ») ne sont pas touchées. **Test le 04/12/2026** (sauvegardes `DEPLOIEMENT_2026-12-04_rouge_sans_etoiles/claira-test-avant` et `spb-test-avant`, fichiers relus identiques ; les deux migrations passées, cartes Enfant : 3e, 2e, 1er keup « Rouge », Poom sans étoiles). **Prod le 04/12/2026** (sauvegardes `claira-prod-avant` et `spb-prod-avant` ; mêmes vérifications en ligne, accueil sans erreur). Nombre de fiches converties non relu (pas d'accès à la base) ; écrans de l'application du club non revus.
- **Claira 1.26.0 + sp_build (grille FFTDA)** (04/12/2026, proposition validée : accord de l'entraîneur principal confirmé par l'utilisateur ; Ado « 1er Rouge ★★★ » → 1er keup). Migration unique `claira_tkd_migrate_grille_fftda` (includes/grille-fftda.php, option `claira_tkd_grille_fftda`, vérifie l'état des grades avant d'agir) : Ado-Adulte, ceinture gardée et contenu qui la suit (7e Bleue → 6e … 2e Rouge ★★ → 1er), nouveau 7e keup Jaune (**) (Yi Jang en consolidation, vidéo du 8e), ancien 1er Rouge (***) en brouillon ; à partir de la rouge, Enfant et Ado : techniques de l'affiche FFTDA, Enfant poomsae FFTDA (Youk 3e, Chil 2e avec la vidéo du Chil-Jang, Pal 1er) ; avant la rouge, techniques FFTDA ajoutées (Ado au keup de l'affiche, Enfant au grade de même poomsae : 15e, 13e, 11e, 9e, 7e, 5e). Bouton « Importer / Mettre à jour les grades » désactivé après la migration. Cartes : seuils Ado décalés (a 7→6 … 2→1, Milieu 8e-5e, Rouges 4e), poomsae des cartes à la grille FFTDA. sp_build : correspondance Ado (7e jaune**, rouges sans étoiles) ; conversion unique (`sp_cal_grille_fftda_ado`) du grade des fiches, des candidats non décidés et des adhésions en attente ; historique non réécrit. **Test le 04/12/2026** (sauvegardes `DEPLOIEMENT_2026-12-04_grille_fftda/claira-test-avant` et `spb-test-avant`, fichiers relus identiques) : grades Ado et Enfant relus dans l'administration, liste des cartes Ado 10e → 1er (Jaune ★★ en 7e, Rouges sans étoiles), pas d'erreur. Pas en prod. Nombre de fiches converties non relu (pas d'accès à la base). Traductions des techniques ajoutées à relire par l'entraîneur.
- **Grille FFTDA (Claira 1.26.0 + sp_build) : prod le 04/12/2026** (feu vert de l'utilisateur). Prod-avant identique à `e02359b` (Claira, 4 fichiers) et `9d2dbfd` (sp_build `includes/class-db.php`), fichiers relus identiques ; sauvegardes `DEPLOIEMENT_2026-12-04_grille_fftda/claira-prod-avant` et `spb-prod-avant`. En ligne : migration passée (un seul 7e keup Jaune (**), n° 6219), grades Ado 10e → 1er et rouges Enfant relus (poomsae, vidéos, techniques), cartes Ado 10e → 1er, option de conversion sp_build présente, pas d'erreur. Nombre de fiches converties non relu ; écrans de l'application du club non revus ; traductions à relire par l'entraîneur.
- **Claira 1.26.1 : correction de la grille FFTDA** (04/12/2026). Règle donnée par l'utilisateur : le programme d'un grade est ce qu'on apprend en le portant pour passer le suivant (Ado-Adulte : poomsae à savoir = 10 − grade actuel, Il Jang au 10e et au 9e). La 1.26.0 avait lu l'inverse : contenu Ado décalé d'un keup, poomsae Enfant rouges changés à tort. Migration `claira_tkd_migrate_grille_fftda_corr` (option `claira_tkd_grille_fftda_corr`) : grades Ado remis à leur numéro avec les titres FFTDA (7e Jaune (**) = ancien 7e, … 1er Rouge = ancien 1er, republié), 7e créé par la 1.26.0 en brouillon ; programme FFTDA du keup K posé sur le grade K+1 (rouge 3e → 4e Bleue (**), 2e → 3e, 1er → 2e, Enfant comme Ado) ; ajouts d'avant la rouge déplacés (Ado d'un grade, Enfant 14e / 7e / 6e) ; Enfant 3e Chil-Jang, 2e Pal Jang et sa vidéo. Cartes : seuils d'origine (1.25.0) ; Enfants dès le 3e keup acquis sur les cartes FFTDA (Rouges e 7e-4e, F e 3e-2e). sp_build inchangé (adhérents gardent leur ceinture). **Test le 04/12/2026** (`DEPLOIEMENT_2026-12-04_grille_fftda_corr/test-avant`) puis **prod le 04/12/2026** (`prod-avant`, base `dd59d91`, 4 fichiers relus identiques) : grades Ado et Enfant relus (poomsae 10 − grade, vidéos, techniques), un seul 7e keup, cartes Ado 6e visé : poomsae parmi Il, Yi, Sam Jang ; Enfant 2e visé : cartes FFTDA ; pas d'erreur.
- **Claira 1.27.0** (04/12/2026, demande de l'utilisateur) : poomsae du grade visé imposé au tirage (le plus avancé de ceux qu'on doit savoir en portant le grade actuel ; Ado : 10 − grade actuel), y compris au palier Débutant (Il Jang pour passer 9e et 8e). Cartes du club seulement (FFTDA inchangées), 36 cartes : bras, changement de position avant chaque technique (M-B1 à M-B8, Ap Seugui / Ap Koubi Seugui en alternance) ; jambes, au moins trois coups de pied enchaînés (coups de pied déjà appris ajoutés devant, la technique de la carte finit ; D-J1 = Ap paldolegui ×3) ; mixtes, toujours finir par une technique de bras (M-M1 à M-M8 : + Ap Koubi Seugui, Montonn Jireugui). Banc PHP, **test le 04/12/2026** (`DEPLOIEMENT_2026-12-04_claira_1.27.0/test-avant`, `test-avant-2`), **prod le 04/12/2026** (`prod-avant`, base `d45a787`, 3 fichiers relus identiques ; en ligne : poomsae imposés 6e Ado Sam Jang, 8e Il Jang, 2e Enfant Tchil Jang, cartes modifiées, pas d'erreur). Enchaînements ajoutés à montrer à l'entraîneur principal.
- **Claira 1.27.1** (04/12/2026, précision de l'utilisateur) : cartes de jambes, au moins 3 coups de pied dont au moins 2 différents. Seule D-J1 ne respectait pas la règle (Ap paldolegui ×3) : devient Ap paldolegui > Ap Tchagui > Ap paldolegui, tirable dès le 15e keup Enfant (le 16e ne connaît que l'Ap paldolegui ; Ado inchangé, 10e). **Test puis prod le 04/12/2026** (`DEPLOIEMENT_2026-12-04_claira_1.27.1/test-avant`, `prod-avant`, base `2311031`, 3 fichiers relus identiques ; en ligne : version 1.27.1, carte D-J1 corrigée).
- **Validation** (04/12/2026) : l'utilisateur confirme que l'entraîneur principal a vu et validé les enchaînements ajoutés aux cartes du club (1.27.0 / 1.27.1) et les traductions des techniques FFTDA ajoutées (1.26.x).
- **Claira 1.28.0 : prod le 06/12/2026** (demande et feu vert de l'utilisateur). Noms des techniques des cartes du club, de leur lexique et des cahiers techniques (champs bras / jambes des grades) écrits comme sur les cartes de Kibon FFTDA (`includes/orthographe-fftda.php`, migration unique `claira_tkd_orthographe_fftda`) ; cartes FFTDA inchangées. Toucher une technique (cartes du club et Kibon Dan) : bouton « Voir la vidéo » si la vidéothèque a une vidéo du thème « Techniques » titrée du nom de la technique. Test puis prod, prod-avant identique à `73bfcfc` (9 fichiers relus). Vérifié : cahiers du test relus, pages Claira de la prod sans ancienne orthographe, bouton vidéo essayé par simulation (aucune vraie vidéo de technique encore). À confirmer par l'entraîneur : Mom Dolyeu Tchagui (FFTDA : Mom Dolyeu Foulyeu), Pyon Son Keut Tchireugui, Batang Son Nelyeu Maki (FFTDA : Noulo). Restent à l'ancienne orthographe deux pages statiques écrites à la main avant Claira : « cahier-technique-ado-adulte » et « cahier-technique-par-grade ».
- **Pages de cahier remplacées par Claira** (06/12/2026, demande de l'utilisateur). Les deux pages écrites à la main avant Claira (ancienne orthographe et ancienne grille) affichent maintenant les données des grades : « cahier-technique-ado-adulte » (3525) = `[claira_tkd_parcours_tableau age="Adolescent"]`, « cahier-technique-par-grade » (3268) = `[claira_tkd_parcours]`. Ancien contenu gardé dans les révisions WordPress (3525 : révision 3538 ; 3268 : révision 3524). Aucune des deux n'est dans le menu (seule « Cahiers techniques » l'est). Vérifié en public : plus d'ancienne orthographe, tableau Ado de 11 lignes, parcours de 31 grades.
- **Claira 1.29.0 sur le test** (06/12/2026, demande de l'utilisateur) : vidéos des techniques envoyées sur le site, réduites dans le navigateur de l'entraîneur (WebCodecs, MP4 720p 2 Mbit/s sans son, 30 s ; `assets/js/videos-techniques.js`, `includes/videos-techniques.php`, option `claira_tkd_videos_techniques`). Testé sur dev.tkdclaira.fr avec une animation de synthèse : 1080p 2,0 Mo → 720p 0,5 Mo en 6,6 s, fichier lu correctement (durée, taille, images au bon instant), enregistré pour « Dolyeu Tchagui », lu au toucher sur les cartes ; refus serveur vérifiés (pas MP4, sans nom, 11 Mo, jeton faux). Non testé : téléphone (Safari iPhone, vidéos HEVC .mov), contrôle de durée côté serveur. Vidéo d'essai laissée sur le test.
- **Claira 1.29.0 : prod le 06/12/2026** (feu vert de l'utilisateur, sans essai sur téléphone). Prod-avant identique à `88e3e95` (7 fichiers relus). Vérifié en prod sans rien enregistrer : page « Vidéos des techniques » (109 noms proposés), réduction d'une animation de synthèse (720p, 372 Ko), refus serveur d'un fichier non MP4, page des cartes en 1.29.0. Aucune vidéo enregistrée en prod.
- **Claira 1.30.0 sur le test** (06/12/2026, demandes de l'utilisateur) : passage dans l'ordre choisi par le candidat (tableau des épreuves, club et Dan) ; poomsae de l'examen ajoutés au tirage Kibon Dan (données existantes du règlement CSDGE annexe 1 : 1er Dan Pal Jang + 1 Taegeuk 1-7 ; 2e Koryo + 1 Taegeuk ; 3e Koryo et Keumgang + 1 Taegeuk ; 4e Taebaek + Keumgang/Koryo tiré + 1 Taegeuk ; 5e Pyongwon + 1 proposé + 1 Taegeuk 4-8) ; vidéo par carte (option `claira_tkd_videos_cartes`, clés « R-B5 » ou « 1s1 »), fichier ou lien YouTube, aussi pour les techniques. Testé sur dev.tkdclaira.fr : épreuve 3 faite en premier, statuts, vidéo fichier de la carte R-B5, lien YouTube (factice, retiré ensuite) de la carte 1er Dan s1, poomsae Pal Jang + tiré dans le tirage 1er Dan. Corrigé pendant le test : une épreuve « Sue » montrait le dos de la carte (opacité sur l'élément retourné en 3D). Vidéos d'essai laissées sur le test : technique Dolyeu Tchagui, carte R-B5.
- **Claira 1.30.0 en prod** (06/12/2026, accord de l'utilisateur) : 8 fichiers déposés sur tkdclaira.fr (prod identique à 42b0c3c avant envoi, sauvegarde dans sauvegardes-prod/claira-1.29.0-avant-1.30.0, relus identiques). Vérifié sur la page des cartes : fichiers en 1.30.0, tirage automatique 3e Dan = 6 cartes + Koryo, Keumgang imposés + 1 Taegeuk tiré, « C'est à moi » ouvre le tableau, épreuve 3 / 9 ouverte en premier. Aucune vidéo de carte en prod pour l'instant.
- **Claira 1.30.1 en prod** (07/12/2026, demande de l'utilisateur) : les poomsae manquaient dans « Toutes les cartes » du Kibon Dan (oubli de la 1.30.0). Ajout d'une rubrique Poomsae (EXAMEN du Dan : imposés, tirables, proposés), cartes retournables et bouton « ▶ Vidéo ». Testé sur dev.tkdclaira.fr (1er, 3e, 5e Dan ; vidéo Taegeuk 7 ouverte), puis prod (4e Dan : Taebaek + Keumgang, Koryo + Taegeuk 1 à 8, 11 vidéos). Fichiers : kibon-dan.js, claira-tkd-parcours.php.
- **Claira 1.30.2 sur le test** (08/12/2026, demande de l'utilisateur) : examen blanc IzziDan (zip de 32 captures WhatsApp, n° 1 absent) comparé au QCM. 5 questions ajoutées au thème non officiel `club_annales` (n° 20 à 24) avec mots-clés ; la n° 22 IzziDan (enseignant) attend la bonne réponse. Testé sur dev.tkdclaira.fr/revision-qcm-dan/ : 748 questions (724 officielles + 24), les 10 énoncés IzziDan collés font sortir la bonne question en premier. Pas en prod.
- **Claira 1.30.2 en prod** (08/12/2026, accord de l'utilisateur) : 2 fichiers déposés sur tkdclaira.fr (prod identique à 21bb43c avant envoi, sauvegarde dans sauvegardes-prod/claira-1.30.1-avant-1.30.2, relus identiques). Vérifié sur tkdclaira.fr/revision-qcm-dan/ : 748 questions, 3 énoncés IzziDan collés retrouvent leur question en premier.

## 17/12/2026 — Répartition d'une dépense entre plusieurs projets (SP Compta 0.5.0 + TKD Projets 2.4.0)

Demande de l'utilisateur (ex. ticket de 140 € : 100 € pour un projet, 30 € pour un autre, 10 € sans projet). Choix : une seule dépense (un ticket, une ligne du relevé, un justificatif) répartie en parts (projet, montant, catégorie facultative), le reste en fonctionnement courant ; dépenses seulement (pas les recettes) ; Gala non touché ; la personne qui saisit répartit elle-même, et ce sont les membres du bureau ayant accès à la trésorerie (dans TKD Projets, la saisie de dépense n'est plus réservée au président). SP Compta : colonne `repartition` (JSON, schéma 1.6.0), `Depense::eclater()` pour les bilans de projets, les catégories du solde, le rapport AG et l'export CSV ; case « Répartir » dans l'écran Dépenses (reste calculé en direct, parts ≤ montant) ; une part ne se détache pas depuis l'onglet Projets (lien « Répartie » vers la dépense) ; supprimer un projet remet ses parts sans projet. TKD Projets : champ « Total du ticket » facultatif (la part du projet est le montant saisi, le reste va en fonctionnement courant, à répartir ensuite dans la trésorerie). Commit `3bb6fef`, 8 tests (22 contrôles) rejoués sur un banc PHP autonome. **Test le 17/12/2026** (base 7328a28, 17 fichiers relus identiques, sauvegarde `sauvegardes-test/repartition-avant`) : dépense d'essai 140 € = projet « Test » 100 € + sans projet 30 € (fournitures) + reste 10 €, relue à la modification, fiche du projet à 100 € (« part d'une dépense de 140 € »), solde avec une seule ligne de −140 €, exports JSON / CSV / rapport AG sans erreur ; essai supprimé. Saisie avec total depuis TKD Projets non essayée (aucun projet relié sur le test ; même enregistrement que l'écran Dépenses). **Prod le 17/12/2026** (feu vert de l'utilisateur ; base 7328a28, 17 fichiers relus identiques, sauvegarde `sauvegardes-prod/repartition-avant`) : administration ouverte aussitôt (mise à jour du schéma), écrans Dépenses (case Répartir), Projets, Solde, Rapport, exports et rapport AG sans erreur, TKD Projets en 2.4.0, saisie de dépense proposée au bureau. Aucune dépense créée en prod.
