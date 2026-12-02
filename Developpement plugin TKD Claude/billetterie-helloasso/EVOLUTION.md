# Évolution – Billetterie HelloAsso

Extension écrite par le président, reprise le 02/12/2026 (2.7.0, copie du site de test). **La version de ce dépôt est la référence** : toute modification passe par ici.

## 2.8.0 – 02/12/2026 (base 6 : `refunded_cents`, `mail_tries`)

1. **Maximum par commande** : le drapeau `extra` (menu enfant) ne compte plus que pour une table ; il permettait de dépasser le maximum.
2. **Réservations non payées limitées** : 3 par adresse e-mail et 8 par connexion (filtre `bha_max_pending_per_ip`), sur la durée de blocage. L'en-tête Cloudflare, falsifiable, n'est lu qu'avec le filtre `bha_trust_cloudflare`.
3. **Places payées à la dernière minute** : HelloAsso est interrogé avant de libérer ; s'il ne répond pas, les places restent retenues 30 min de plus. Le rattrapage horaire couvre aussi les commandes annulées.
4. **Retour de paiement** : si HelloAsso ne répond pas, rien n'est annulé et rien n'est affirmé sur le débit.
5. **Billets non partis** : nouvel essai toutes les heures (5 essais, 7 jours), puis alerte à l'adresse admin. Une erreur de PDF ne casse plus la page de l'acheteur.
6. **Remboursements** : « Annuler, remboursé » retire la part du billet des recettes ; remboursement total HelloAsso détecté (notification ou bouton de la commande) : billets non utilisés annulés. Remboursement partiel : signalé seulement.
7. **Scan** : réponse illisible ou erreur 5xx = bascule hors ligne (application et ancien scanner).
8. **RGPD** : export / effacement par les outils WordPress (événements passés), anonymisation automatique réglable (`keep_months`, **0 = jamais** par défaut), numéros de téléphone non gardés sur les téléphones, listes purgées.

Testé hors WordPress seulement (bancs d’essai avec fausse base et faux serveur). Déposé sur le site de test le 02/12/2026, essai avec le bac à sable HelloAsso à faire.

Après dépôt : `BHA_PDF::render()` déclare `?array` (avertissement PHP 8.4, 02/12/2026).

## 2.9.0 – 02/12/2026

`includes/class-api.php` (`BHA_Api::events()`, `::summary()`) : porte d'entrée pour les autres extensions, lecture seule, totaux sans donnée personnelle.

Essais sur le test le 02/12/2026 (2.9.0) : maximum par commande, limite de réservations (429 à la 4e), vente hors ligne avec remise, « Annuler, remboursé » (9,00 → 4,50 €), double scan refusé, réservation jusqu'à la page de paiement HelloAsso (bac à sable) puis abandon (places libérées). **Non essayés : paiement réel, e-mails, remboursement HelloAsso, caméra.**

Simulation sur le test le 02/12/2026 (faux HelloAsso temporaire, retiré) : paiement normal, montant insuffisant, refusé, notification répétée, HelloAsso en panne, paiement tardif avec et sans revente, paiement juste avant expiration ; remboursement partiel, total, répété ; e-mails (PDF par billet, 5 essais puis alerte) ; QR code du PDF relu par html5-qrcode. Tout conforme. **Restent réels** : un achat et un remboursement bac à sable (état `Refunded` non confirmé), un e-mail reçu, un scan sur téléphone.
Constat à décider : en cas de conflit de places, l'acheteur ne reçoit aucun e-mail (seul l'administrateur est prévenu).

## 2.9.1 – 02/12/2026

En prod le 02/12/2026 (activée, sans événement ni identifiants). Conflit de places (paiement reçu après revente) : l'acheteur reçoit un e-mail (places concernées, autres places ou remboursement, adresse de contact en réponse). Si l'envoi échoue, la note de la commande le signale. Testé hors WordPress.

## 2.10.0 – 02/12/2026 (base 7 : `payment`)

Retour du président après essais :

1. **Remboursement total HelloAsso** : commande et billets passent en « Remboursé », **même scannés** (ils restaient « Scanné » et gardaient leur place) ; places remises en vente. « Annuler, remboursé » donne aussi « Remboursé » au billet, et à la commande quand tous ses billets le sont. Filtre « Remboursé » dans les commandes, recettes inchangées par ce statut, billet refusé au scan (en ligne et hors ligne). Une commande déjà remboursée en 2.9 se met à jour en recliquant « Vérifier les remboursements ».
2. **Nature du paiement** d'une vente hors ligne, obligatoire : espèces, chèque, carte bancaire. Visible dans la commande, les listes et l'export CSV (dernière colonne). Ventes plus anciennes : « non renseignée ».

Contrôlé sur le test le 02/12/2026 : commande 19 remboursée (places B-10 et B-11 libérées), vente hors ligne refusée sans nature de paiement ou avec une valeur inconnue, commande 22 en chèque remboursée billet par billet, colonne du CSV. Refus au scan d'un billet remboursé : relu dans le code, pas essayé.

## 2.11.0 – 02/12/2026

Annulation par erreur (demande de l'utilisateur) : sur un billet annulé **sans remboursement** d'une commande payée (ou d'une invitation), bouton « Erreur : rétablir le billet ». La place est reprise seulement si elle est encore libre (index unique ; table entière vérifiée ; placement libre : une autre case du bloc). Même QR code, note ajoutée à la commande. Les billets « Remboursé » ne se rétablissent pas.

Contrôlé sur le test le 02/12/2026 (commandes 24 et 25, annulées ensuite) : billet rétabli avec sa place, refus quand la place est reprise, rien sur un billet remboursé.

## 2.12.0 – 02/12/2026 (base 8 : `release_at`)

Double acheteur après une annulation par erreur (question de l'utilisateur). La double vente d'une place était déjà impossible (index unique, réservations en cours comprises), mais la place pouvait être revendue dans la minute, et deux personnes avoir un billet pour elle. Désormais une annulation **sans remboursement** garde la place 15 minutes (filtre `bha_release_minutes`, 0 = immédiat) : pendant ce temps « Erreur : rétablir le billet » réussit toujours ; « Remettre en vente maintenant » lève la garde. Après, rétablir reste possible si la place est libre, sinon refus. Les remboursements remettent toujours en vente tout de suite.

Contrôlé sur le test le 02/12/2026 (commandes 27 et 29, annulées) : achat refusé pendant la garde, rétablissement, remise en vente manuelle, refus si la place est reprise, remise en vente automatique après 11 h 57. En prod le même jour.

## 2.13.0 – 02/12/2026

« Dupliquer » dans la liste des événements (demande de l'utilisateur) : ouvre « Nouvel événement » rempli avec l'original, en brouillon, date et clôture vides. Rien n'est créé avant l'enregistrement. Non copiés : commandes, billets, invitations, codes promo, lien avec une édition TKD Gala. Base inchangée.

Sur le test le 02/12/2026 ; essayé dans l'administration (événement 1 copié en 2, brouillon) : plan identique, seuls titre, date et statut diffèrent. Entrées et clôture : contrôlées hors WordPress seulement (l'original n'en a pas).

En prod le 02/12/2026 (formulaire contrôlé, rien enregistré).

## 2.13.1 – 02/12/2026

« Vérifier les remboursements chez HelloAsso » : l'état `Refunding` affiche « Remboursement en cours », sans rien changer à la commande (avant : « Aucun remboursement »). Une commande à plusieurs paiements, l'un `Refunded` et l'autre `Refunding`, n'est plus prise pour un remboursement total.

Sur le test le 02/12/2026 (pages d'administration contrôlées ; les états sont vérifiés hors WordPress, aucun vrai remboursement). En prod le 02/12/2026.

## 2.14.0 – 02/12/2026 (base 9 : `orders.entrance`)

Portes d'accès (demande du président, `includes/class-gates.php`) :

1. **Contrôleurs par entrée** : une entrée peut être réservée à des comptes du site. Ils scannent à cette entrée seulement, sans autre droit, jusqu'à 2 jours après l'événement (filtre `user_has_cap`, rien d'écrit sur le compte ; option `bha_gate_users`). Les gestionnaires gardent tout ; un contrôleur sans entrée attribuée choisit parmi celles réservées à personne. Contrôlé par le serveur, sur l'application et sur l'ancien scanner, en ligne et hors ligne. Non copié à la duplication.
2. **Porte d'une invitation** : choisie à la création ou sur la commande ; elle remplace celle de la place. Porte supprimée : celle de la place.
3. Une entrée hors ligne refusée ensuite par le serveur (« mauvaise entrée ») est signalée : elle était perdue sans message.

Le refus par bloc (« MAUVAISE ENTRÉE », billet non compté) existait déjà. Testé hors WordPress (37 cas).

Sur le test le 02/12/2026, évènement 2 (brouillon d'essai), commande 30 : entrées et contrôleur enregistrés, invitation avec porte, refus et orientation, porte changée puis retirée, entrée validée, double entrée refusée ; écran d'un compte limité simulé. Pas essayé : connexion avec un vrai compte contrôleur, caméra, hors ligne. En prod le 02/12/2026 (pages contrôlées, rien enregistré).

## 2.14.1 – 02/12/2026

Réponses du président : porte d'invitation exclusive et pour toute l'invitation (inchangé) ; **un contrôleur ne scanne qu'à l'entrée attribuée à son compte** (sans attribution, il ne scanne pas dès que l'événement a une entrée ; sans entrée, rien ne change) ; « MAUVAISE ENTRÉE » indique toujours une porte : celle du bloc, sinon celles « Toutes zones ». Testé hors WordPress (40 cas). En prod le 02/12/2026.

## 2.14.2 – 02/12/2026

Porte imposée à une invitation : imprimée sur la souche du billet PDF (« PORTE D'ACCÈS ») et ajoutée à l'e-mail, sous la liste des billets (aucune variable à ajouter au modèle de message). Billets achetés et invitations « Selon la place » : inchangés. Changer la porte après l'envoi ne renvoie pas l'e-mail.

Testé hors WordPress (e-mail et PDF : porte, nom long, sans porte, porte supprimée, achat). Sur le test le 02/12/2026 (commande 30 : le PDF change avec la porte, remise à « Selon la place » ensuite) ; e-mail réel non essayé. En prod le 02/12/2026 (version, aperçu du billet, pages Commandes et Invitation contrôlés).
