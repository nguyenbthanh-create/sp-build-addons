# Billetterie HelloAsso – extension WordPress (v2)

Billetterie autonome sur votre site : plan de salle (sièges numérotés, gradins, zones en placement libre), plusieurs tarifs par place, placement automatique, codes promo, frais par commande, invitations, paiement HelloAsso, billets PDF nominatifs à QR code envoyés par e-mail, étiquettes de sièges et contrôle à l'entrée par scan (un billet = une seule entrée).

## Installation / mise à jour

1. WordPress → Extensions → Ajouter → **Téléverser** `billetterie-helloasso.zip`, puis **Activer** (pour une mise à jour, WordPress propose de remplacer la version installée : acceptez). La base de données est mise à jour automatiquement ; les plans créés avec la version 1 sont convertis.
2. Prérequis : PHP 7.4 ou plus, site en **HTTPS**.
3. Conseillé : une extension SMTP (ex. *WP Mail SMTP*) pour que les billets n'arrivent pas en indésirables.

## Configuration HelloAsso

1. Testez d'abord avec un compte sur <https://www.helloasso-sandbox.com> (aucun vrai paiement).
2. HelloAsso : *Mon compte → Intégrations et API* → **Client ID** et **Client Secret**.
3. *Billetterie → Réglages* : collez-les, indiquez le **slug** (`helloasso.com/associations/<slug>`), cochez « Mode test », enregistrez, cliquez sur **Tester la connexion HelloAsso**.
4. Copiez l'**URL de notification** des réglages dans HelloAsso (*Intégrations et API → Notifications*).
5. En production : identifiants du vrai compte, décochez « Mode test », remettez l'URL de notification.

## Créer un événement (Billetterie → Ajouter un événement)

- **Vente** : statut « En vente », **clôture automatique** (date/heure de fin des ventes en ligne), nombre max. de billets par commande, et **choix des places** :
  - l'acheteur choisit sur le plan **ou** en placement automatique,
  - uniquement sur le plan,
  - uniquement en placement automatique (le site attribue les places).
- **Zones et tarifs** : une zone = un emplacement avec sa couleur (Parterre, Tribune…). Chaque zone a **autant de tarifs que vous voulez** (Plein, Réduit/Enfant, Étudiant…) ; l'acheteur choisit le tarif billet par billet.
- **Disposition** :
  - *+ Bloc de sièges* / *+ Gradin* : rangs × places ; *+ Zone en placement libre* : une capacité (ex. Fosse 120 places), dont une partie seulement peut être mise en vente en ligne.
  - Faites **glisser** les blocs (par leur titre) et la **scène** ; cliquez sur la scène pour changer sa **largeur / profondeur**.
  - Outils : une zone pose des sièges ; *Vide* crée une allée ; ***Bloquer*** retire des places de la vente en ligne (elles restent utilisables pour les invitations) et ***Débloquer*** les remet en vente quand vous voulez ; ***Numéro personnalisé*** change le numéro d'une place.
  - Panneau de droite : nom du bloc, rangs (cliquez sur la lettre pour **renommer un rang**), 1er numéro, numérotation **pairs/impairs**, sens gauche→droite ou droite→gauche, *Tout bloquer / Tout débloquer*.
- **Billet PDF** : textes du billet (grand titre, sous-titre, accroche, lieu, horaires, 3 encadrés « Informations pratiques », encadré du bas) + bouton **Aperçu du billet**. Couleurs et pied de page : *Réglages*.
- **Étiquettes de sièges** (en bas de la page de l'événement) : PDF A4 « Rang / Place » à coller sur les sièges, 1 à 24 étiquettes par page, sans nom.

**Événement qui revient** : lien *Dupliquer* dans la liste des événements. Le formulaire s'ouvre rempli (plan, zones, tarifs, entrées, textes du billet, réglages de vente), en brouillon ; saisissez la nouvelle date puis enregistrez. Les commandes, invitations et codes promo ne sont pas copiés.

Shortcode : `[billetterie]` (tous les événements) ou `[billetterie id="X"]`.

## Côté acheteur

Plan ou **placement automatique** (zone + nombre de places : le site place les gens côte à côte en **comblant d'abord les trous**, sans laisser de place isolée, au plus près de la scène) → pour chaque billet : **tarif + prénom + nom du participant** → code promo éventuel → coordonnées (**téléphone obligatoire**, réglable) → total avec **frais de service** (0,30 € par défaut, réglable) → paiement HelloAsso → e-mail avec **un PDF par billet** (nominatif).

## Invitations (Billetterie → Invitations)

Choisissez l'événement, cliquez les places (y compris les **places bloquées**) ou les zones libres, indiquez le destinataire et un message personnel → les billets sont créés, **retirés du stock** et **envoyés par e-mail** immédiatement (modèle d'e-mail « Invitation » dans les réglages). Le même écran permet une **vente hors ligne** (guichet, chèque…) au tarif choisi.

## Codes promo (Billetterie → Codes promo)

Remise **en euros** (montant fixe par commande) ou **en pourcentage**, pour un événement ou tous, avec nombre d'utilisations max. et date d'expiration ; activables / désactivables.

## Contrôle à l'entrée

Rôle **Contrôleur billetterie** : arrive directement sur le scanner. Vert = validé (avec le nom du participant), orange = déjà scanné (heure + contrôleur), rouge = invalide. Plusieurs téléphones en même temps sans risque de double entrée.

## Sécurité

Corrections et changements de version : voir `EVOLUTION.md`.

- Places bloquées pendant le paiement (20 min par défaut), puis libérées.
- Double vente impossible (index unique en base, y compris pour le placement libre).
- Paiement validé uniquement après vérification directe auprès d'HelloAsso (montant compris).
- Paiement arrivé après expiration et place revendue : commande en **conflit** + e-mail à l'administrateur.
- QR codes aléatoires de 128 bits.

Polices : Anton et Poppins (SIL Open Font License, voir `assets/fonts/OFL.txt`).

## Application de contrôle à l'entrée (v2.7)

Adresse : `https://votresite/billetterie-scan/` (les comptes « Contrôleur billetterie » y arrivent directement après connexion).
Sur téléphone : menu du navigateur → « Ajouter à l'écran d'accueil » pour l'installer comme une application.

- **Scanner** : résultat en plein écran (vert, orange, rouge, **violet = mauvaise entrée**), code de secours au clavier.
- **Direct** (partagé entre tous les téléphones, mis à jour toutes les 4 s) : entrés / attendus / encore dehors, places restant à vendre, détail par secteur et par entrée, alertes, fil des derniers scans avec le nom du téléphone.
- **Billets** : liste complète, recherche (nom, n°, place, table), filtres entrés / pas entrés, validation manuelle (billet perdu), tracée.
- **Hors ligne** : l'application se rouvre sans réseau (après une première ouverture) et continue à contrôler ; envoi automatique au retour du réseau.

### Entrées et secteurs
Dans chaque événement, bloc **« Entrées »** : nom de l'entrée, secteurs acceptés (ou « Toutes zones »), mode **Bloquant** ou **Avertissement**.
Chaque téléphone choisit son entrée au démarrage. Un billet d'un autre secteur affiche « MAUVAISE ENTRÉE ➜ Diriger vers … » **sans être consommé**.
En mode Avertissement, « Valider quand même » est possible (tracé dans le direct).
L'ancien scanner de l'administration reste disponible en secours.
