# Evolution log

## 2026-12-21 — Tirage club : 2 bras, 2 jambes, 1 mixte, cartes comptées sans les poomsae (v1.40.0)

Demande de l’utilisateur après le passage du 19/12 (confusion des juges entre Bras, Jambes et Kibon) : bras et jambes forment ensemble le « Kibon », noté d’une seule note. Paliers Débutant, Milieu et Rouges : **2 bras, 2 jambes et 1 mixte** pour tous (avant : débutant 1 bras ou jambes, + 1 mixte en Ado-Adulte ; milieu 1 + 1 + 1 ; rouges 2 + 2 + 2). Palier FFTDA (dès le 3e keup acquis) et Poom visés inchangés (2 + 2 + 2, cartes FFTDA jamais modifiées). Les cartes **mixtes du club en Joutchoum Seugui ne sont plus tirées** (D-M2, D-M4, R-M9 ; choix de l’utilisateur : mixtes seulement, les cartes bras en Joutchoum restent). Poomsae inchangés (choix de l’utilisateur) : imposé, + un poomsae inférieur tiré au sort en Ado-Adulte, imposé seul pour les Enfants. Résumé du palier : « 5 cartes (2 bras, 2 jambes, 1 mixte) et 1 poomsae », nombres réellement tirables, poomsae comptés à part ; aide « Ce qu’on tire » réécrite ; plus d’éventail vide quand un groupe n’a aucune carte. Limite du jeu actuel (aucune carte inventée) : Enfant 16e et 15e visés = 2 bras seulement (aucune carte jambes ni mixte acquise à ces grades), 14e et 13e visés = 2 bras + 2 jambes, sans mixte. **Test le 21/12/2026** (base 10b8206, 3 fichiers relus identiques, sauvegarde `bk-c140-dev`) : `programme()` pour les 16 grades Enfant et 10 grades Ado-Adulte, aucun mixte en Joutchoum, résumé affiché au 12e Enfant, pas d’erreur dans la console. **Prod le 21/12/2026** (feu vert de l’utilisateur ; base 10b8206, 3 fichiers relus identiques, sauvegarde `bk-c140-www`) : page des cartes 200, scripts servis en 1.40.0 (2 + 2 + 1, exclusion Joutchoum présente).

## 2026-12-21 — Vidéos sur les cartes Hanbon kyorugi et Hosinsul (v1.39.0)

Demande de l’utilisateur : une vidéo par option du module C. TKD Parcours → Vidéos des techniques, « une carte (enchaînement) » : la liste propose maintenant « Hanbon kyorugi (tous les Dan) » (K1 à K6) et « Hosinsul – 1er … 5e Dan » (H1-1 … H5-3), fichier du club ou lien YouTube / Vimeo (`claira_tkd_vtech_cle_carte`, `videos-techniques.js`, texte d’aide). Sur la carte : bouton « ▶ Voir la vidéo » ; 🎬 dans la liste du module C. Une attaque du Hosinsul garde sa vidéo quand le jury la demande à un Dan supérieur. Site de test le 21/12/2026 (bases b2f6988 puis f18c804, fichiers relus identiques) : 6 + 16 cartes proposées, lien d’essai enregistré sur H1-1 → 🎬 et bouton vidéo sur la carte, puis supprimé. **Prod le 21/12/2026** (feu vert de l’utilisateur ; base b2f6988, 4 fichiers relus identiques, sauvegarde `bk-vidc-www` du scratchpad) : page des cartes 200 en 1.39.0, vidéos des cartes du module C et liste de la page Vidéos des techniques servies. Aucune vidéo ajoutée en prod.

## 2026-12-21 — Module C de l’examen Dan : cartes Hanbon kyorugi et Hosinsul (v1.38.0)

Demande de l’utilisateur : collecter dans la réglementation FFTDA les épreuves Hanbon kyorugi et Hosinsul (module C) et en faire des cartes de révision comme le Kibon. Sources lues : « Conditions de délivrance des Dan » de la CSDGE (amendées le 21/11/2024) et tableau de synthèse des examens de Dan (19/09/2025), fftda.fr > La CSDGE > La réglementation. **La FFTDA ne publie pas de cartes pour ce module** : seules les attaques sont codifiées, les ripostes sont libres ; rien n’a été inventé. Données : `window.ClairaOppositionDonnees` ajouté à la fin de `data/kibon-dan.js` (Hanbon : 6 contres sur Eulgoul jileugui — 2 membre supérieur, 2 coup de pied au sol, 2 coup de pied sauté, les mêmes pour tous les Dan ; Hosinsul : attaques du 1er au 5e Dan + 3 ou 2 techniques des Dan précédents demandées par le jury ; critères de notation, aménagement des plus de 60 ans). Points du tableau de synthèse (Hanbon 20) ; le règlement donne encore 30 au 1er Dan. Outil Kibon (`assets/js/kibon-dan.js`) : bouton « 🤝 Hanbon et Hosinsul » sur l’accueil Dan → choix du Dan, liste des attaques (chaque ligne ouvre sa carte), « Faire les 6 contres », « Passage Hosinsul » (5 enchaînements, les techniques du jury tirées au hasard) ; une exécution par carte, « Maîtrisé / À revoir » gardé sur l’appareil (identifiants K1–K6, H2-1…). Couleurs : violet (Hanbon), orange (Hosinsul). Site de test le 21/12/2026 (base 985a918, 4 fichiers relus identiques) : écran du module C, passage Hosinsul 3e Dan (3 attaques + 2 du jury), carte Hanbon, retour, bilan 6/6 ; résultats d’essai effacés de l’appareil. **Prod le 21/12/2026** (feu vert de l’utilisateur ; base 985a918, 4 fichiers relus identiques, sauvegarde `bk-modc-www` du scratchpad) : page des cartes 200, scripts et style servis en 1.38.0, données du module C et vue présentes.

## 2026-12-18 — Cartes bras débutant Ado-Adulte : deux techniques de plus (v1.37.0)

Demande de l’utilisateur : la carte bras ou jambes du débutant Ado-Adulte était pauvre à côté de la nouvelle carte mixte. Cartes bras D-B1 à D-B6, version Ado-Adulte (`etA`) : 2 techniques de bras de plus, position changée avant chacune (3 bras en tout). Cartes jambes inchangées (choix de l’utilisateur : bras seulement). Les Enfants gardent les cartes d’origine. Les techniques ajoutées sont acquises au grade où la carte est tirable (D-B3, D-B5 : 8e keup visé). Banc local : Ado 8e → 6 cartes bras à 3 techniques ; Enfant 14e inchangé ; liste « Mes cartes possibles » à jour. Site de test le 18/12/2026 : Ado 9e → D-B1, B2, B4, B6 à 3 bras ; 8e → les 6 ; Enfant 14e inchangé. **Prod le 18/12/2026** (feu vert ; base 533ace7, 3 fichiers relus identiques) : page en 1.37.0 sans erreur, mêmes résultats.

## 2026-12-18 — Cartes Ado-Adulte débutant : une carte mixte en plus (v1.36.0)

Demande de l’utilisateur : en Ado-Adulte, du 10e au 8e keup visé (palier Débutant), le tirage était 1 carte bras ou jambes + le poomsae imposé. On ajoute 1 carte mixte (palier D, `tirageA`), tirée parmi 4 nouvelles cartes D-M1 à D-M4 (4 techniques de bras, 3 de jambes ; position changée avant chaque bras ; fin sur un bras) : D-M1/D-M2 dès le 10e keup acquis, D-M3/D-M4 dès le 9e (avec Momtong Maki, Eulgoul Maki, Nelyeu, Yop Tchagui). Enfants inchangés. À faire relire par l’entraîneur principal. Banc local : 10e/9e → mixte parmi D-M1, D-M2 ; 8e → parmi les 4 ; grande carte lisible (11 lignes). Site de test le 18/12/2026 : tirages Ado 9e, 8e, 7e et Enfant 14e conformes. **Prod le 18/12/2026** (feu vert, cartes pas encore relues par l’entraîneur ; base c26b80e, 3 fichiers relus identiques) : page en 1.36.0 sans erreur, mêmes tirages.

## 2026-12-18 — Tirage : plus d’étape « C’est à moi » (v1.35.0)

Demande de l’utilisateur (gagner deux clics) : keups et Kibon Dan, tirage automatique comme « Je tire mes cartes » : dès que les cartes sont retournées, le tableau des épreuves (« À faire ») s’affiche ; on touche une carte pour son détail. Sous les cartes, tant qu’aucune épreuve n’est faite : « 🎲 Nouveau tirage » (+ « Projeter ce tirage » pour l’admin et « Copier le lien du tirage » côté Dan) ou « 🔀 Remélanger » ; ensuite « Terminer le passage ». Pendant l’animation les cartes restent inertes. Le tirage ouvert par un lien partagé (#kibon=) garde son écran. Aide du Kibon : « 2. Une fois tirées : touche une carte « À faire » ». Banc local : keup et Dan, automatique et manuel. Site de test le 18/12/2026 : keup 8 cartes « À faire » + Nouveau tirage, détail ouvert ; Dan 9 cartes + Nouveau tirage + Copier le lien (localStorage remis). **Prod le 18/12/2026** (feu vert donné d’avance « en prod directement après le test » ; base 921ced3, 3 fichiers relus identiques) : page en 1.35.0 sans erreur, tirage automatique keup → cartes « À faire » directement (localStorage remis).

## 2026-12-18 — Cartes Ado-Adulte : poomsae inférieur tiré au sort (v1.34.0)

Demande de l’utilisateur (schéma FFTDA) : en keup Ado-Adulte, le tirage donnait seulement le poomsae imposé du grade. On ajoute « Poomsae inférieur (tiré au sort) » parmi les Taegeuk déjà acquis plus petits que l’imposé (rien si aucun : 10e à 8e keup). Enfants et Poom visés inchangés. Aide « Ce qu’on tire » complétée. Banc local : 7e keup → imposé 2 + inférieur 1 ; 1er keup → imposé 8 + inférieur parmi 1 à 7. Site de test le 18/12/2026 : 8e (imposé seul), 7e, 5e, 1er keup Ado conformes, Enfant 5e inchangé. **Prod le 18/12/2026** (feu vert ; base e31b0ba, 2 fichiers relus identiques) : page en 1.34.0 sans erreur, Ado 5e keup → imposé 4 + inférieur 1 à 3.

## 2026-12-18 — Cartes : bouton « Repartir à zéro » (v1.33.0)

Demande de l’utilisateur : la jauge « x cartes sues sur y » (gardée sur l’appareil, par grade visé ou par Dan) ne pouvait pas être remise à zéro. Bouton « ↺ Repartir à zéro » à côté de la jauge (keups et Ceintures noires), affiché dès qu’il y a une carte sue ou à revoir ; confirmation qui donne le grade et les nombres ; efface seulement les cartes de ce grade (ou de ce Dan). Une carte commune à plusieurs grades keup est remise à zéro partout. Testé sur le banc local (annuler ne change rien) et sur le site de test le 18/12/2026 (5e keup 4 → 0, localStorage remis). **Prod le 18/12/2026** (feu vert ; base d097db8, 5 fichiers relus identiques) : page des cartes en 1.33.0, sans erreur.

## 2026-12-17 — Cartes : s’entraîner sur une carte depuis la liste (v1.32.0, test puis prod le 17/12/2026)

Demande de l’utilisateur : dans « Toutes les cartes » (Kibon Dan) et « Mes cartes possibles » (keups), on ne pouvait que retourner les cartes. Chaque carte retournée a maintenant un bouton « ▶ M’entraîner » qui ouvre le même écran que l’épreuve du tirage (allers-retours, traductions au toucher, vidéo, Je la sais / À revoir). Le résultat compte dans la jauge et dans « À revoir », puis on revient à la liste sur la même carte (case « Cacher les enchaînements » gardée). Kibon : état de la carte (Sue / À revoir) affiché sur la carte ; dans la liste « À revoir », quand il ne reste rien, retour à l’accueil. `passage( main, revenir )` : avec `revenir`, épreuve unique sans tableau ni bilan. Testé sur un banc local (keup 5e, Kibon 1er Dan, mode caché, liste À revoir, tirage normal inchangé).

## 2026-12-08 — QCM Dan : questions IzziDan en tête de la recherche (v1.31.1, test puis prod le 08/12/2026)

- Recherche : parmi les questions qui trouvent le plus de mots cherchés, celles de l'examen blanc QCU IzziDan (épreuve B) passent en premier ; une question collée mot pour mot reste en tête. Les 29 énoncés IzziDan collés sortent en premier (la n° 3 était 2e).

## 2026-12-08 — QCM Dan : examen blanc QCU IzziDan en officiel, mot pour mot (v1.31.0, prod le 08/12/2026)

- Nouveau thème officiel « Épreuve B — examen blanc QCU IzziDan » (ces questions tournent au QCU le jour de l'examen) : les 29 questions des captures (n° 2 à 30), énoncés et propositions recopiés mot pour mot, sans reformulation. Bonne réponse choisie parmi les propositions IzziDan, appuyée sur les quiz FFTDA (source indiquée). Dans la recherche, les examens blancs et le choix des thèmes.
- Retrait des 5 questions reformulées de la 1.30.2 (« Connaissances complémentaires » n° 20 à 24) et des mots-clés IzziDan ajoutés aux n° 16 et 19.
- Recherche : 28 des 29 énoncés collés sortent la question IzziDan en tête (la n° 3 sort juste derrière la question FFTDA identique).
- À compléter : n° 1 (pas de capture), proposition D des n° 22 et 25 (coupée sur la capture).

## 2026-12-08 — QCM Dan : questions de l'examen blanc IzziDan (v1.30.2, prod le 08/12/2026)

- Comparaison des 30 questions de l'examen blanc IzziDan (captures de l'utilisateur, n° 2 à 30) avec le QCM : les 14 d'arbitrage et 4 de théorie sont dans les quiz officiels, 4 autres déjà dans « Connaissances complémentaires » (30/11).
- 5 questions ajoutées en non officiel (hors examen blanc), n° 20 à 24 : représentant légal du club, disciplines associées, objectif des éducateurs, laïcité, droits liés à l'affiliation. Mots-clés ajoutés à la licence (n° 16) et au passeport (n° 19).
- Non ajoutée : la question sur l'enseignant (une réponse proposée contredit le quiz officiel « Affilier son club »), en attente de l'utilisateur.

## 2026-12-07 — Poomsae dans « Toutes les cartes » du Kibon Dan (v1.30.1, prod le 07/12/2026)

- « 📚 Toutes les cartes » du Kibon Dan montre aussi les poomsae de l'examen du Dan choisi : imposés, puis tous ceux qui peuvent sortir au tirage ou être proposés par le candidat, une carte chacun (dos « Imposé », « Au sort » ou « Au choix »), avec « ▶ Vidéo » quand la vidéothèque en a une. Oubli de la 1.30.0, signalé par l'utilisateur.

## 2026-12-06 — Passage dans l'ordre choisi, poomsae dans le tirage Dan, vidéo par carte (v1.30.0, prod le 06/12/2026)

- Passage (cartes du club et Kibon Dan) : tableau des épreuves, le candidat les fait dans l'ordre qu'il veut, comme à un passage fédéral ; chaque épreuve marquée « Sue » / « À revoir ».
- Tirage Kibon Dan : les poomsae de l'examen (règlement CSDGE, annexe 1) s'ajoutent aux 6 cartes, imposés et tirés au sort (deux tirages au 4e Dan, un proposé par le candidat au 5e Dan).
- Vidéos : une vidéo par carte (enchaînement), cartes du club et Kibon FFTDA 1er au 5e Dan ; pour une carte comme pour une technique, fichier réduit par le navigateur ou lien YouTube / Vimeo. Bouton « ▶ Voir l'enchaînement » sous la carte.

## 2026-12-06 — Vidéos des techniques envoyées sur le site (v1.29.0, test puis prod)

- TKD Parcours → Vidéos des techniques : la vidéo choisie est réduite par le navigateur (720p, 30 images/s, sans le son, 30 s au plus ; WebCodecs + assemblage MP4 maison, aucune bibliothèque externe), aperçu, puis envoi. Serveur : MP4, 10 Mo, 31 s, 1280 px au plus ; médiathèque ; remplacement et suppression.
- Toucher la technique sur les cartes (club et Kibon FFTDA) lit le fichier en boucle ; il passe avant un lien YouTube de la vidéothèque.

## 2026-12-06 — Orthographe FFTDA des techniques, vidéo au toucher (v1.28.0, test puis prod)

- Cartes du club, leur lexique et cahiers techniques des grades : noms écrits comme sur les cartes de Kibon FFTDA (Momtong, Jileugui, Maki, Eulgoul, Dolyeu, Foulyeu, Tuyeu…). Règles : includes/orthographe-fftda.php ; cahiers réécrits une fois (option claira_tkd_orthographe_fftda). Cartes FFTDA inchangées.
- Toucher une technique (cartes du club et Kibon Dan) : bouton « Voir la vidéo » si la vidéothèque a une vidéo du thème « Techniques » titrée du nom de la technique.

## 2026-12-04 — Poomsae imposé, règles des cartes du club (v1.27.0, test puis prod)

- Le poomsae du grade visé est imposé au tirage, débutants compris.
- Cartes du club : changement de position avant chaque technique de bras ; au moins trois coups de pied enchaînés ; mixtes finis par une technique de bras. Cartes FFTDA inchangées.

## 2026-12-04 — Correction de la grille FFTDA, cartes FFTDA pour les Enfants rouges (v1.26.1, test puis prod)

- Le programme d’un grade est ce qu’on apprend en le portant (poomsae = 10 − grade actuel) : programmes remis à leur numéro de keup, seules les couleurs Ado-Adulte changent.
- Programme FFTDA d’un keup posé sur le grade d’avant ; poomsae Enfant d’origine (déjà FFTDA).
- Cartes : seuils d’origine ; Enfants dès le 3e keup acquis sur les cartes FFTDA.

## 2026-12-04 — Grille FFTDA (v1.26.0, test puis prod le 04/12/2026)

Proposition validée par l’entraîneur principal.
- Ado-Adulte : couleurs FFTDA, ceinture gardée, nouveau 7e keup Jaune (**), ancien 1er Rouge (***) en brouillon.
- À partir de la rouge, Enfant et Ado-Adulte : techniques et poomsae de l’affiche FFTDA.
- Avant la rouge : techniques FFTDA ajoutées (Ado au keup de l’affiche, Enfant au grade de même poomsae).
- Cartes : seuils Ado décalés d’un keup à partir de la Bleue ; import du référentiel désactivé.
- sp_build convertit les fiches Ado-Adulte (historique non réécrit).

## 2026-12-04 — Plus d’étoiles à partir de la rouge, Enfant et Poom (v1.25.0, test puis prod le 04/12/2026)

Décision de l’utilisateur du 04/12/2026 : à partir de la ceinture rouge on dit le numéro de keup, plus les étoiles.
- Grades Enfant 2e et 1er keup « Rouge (*) », « Rouge (**) » → « Rouge » (migration unique `claira_tkd_migrate_rouge_sans_etoiles`).
- Cartes : plus d’étoiles ajoutées aux Y et Sam Poom.
- sp_build convertit en même temps les fiches « 2e rouge* », « 1e rouge** » → « 2e rouge », « 1e rouge ».
- Ado-Adulte inchangé (attend l’alignement sur la grille FFTDA).

## 2026-12-04 — Cartes keup : Il, Y et Sam Poom chez les Enfants (v1.24.0, test puis prod le 04/12/2026)

Choix de l'utilisateur du 04/12/2026.
- La liste des grades Enfant continue après le 1er keup : Il Poom, Y Poom, Sam Poom.
- Poom visé : les 24 cartes FFTDA du 1er Dan pour les trois (2 + 2 + 2, 4 allers-retours), titre « Kibon – Il Poom », « Kibon – Y Poom », « Kibon – Sam Poom ».
- Poomsae comme l'onglet Dan, examen du Dan correspondant : Il Poom = Taegeuk 8 imposé + 1 tiré (1 à 7) ; Y Poom = Koryo + 1 tiré (1 à 8) ; Sam Poom = Koryo, Keumgang + 1 tiré (1 à 8). Cartes « Examen – … Poom ».

## 2026-12-04 — Cartes keup : Tchoumjoum Seugui et 4 allers-retours FFTDA (v1.23.0, test puis prod le 04/12/2026)

Choix de l'utilisateur du 04/12/2026.
- Tchoumjoum Seugui (cavalier) dès le départ pour tous (Baby exclus comme tout le jeu) : carte « Tchoumjoum Seugui, Montonn Jireugui » dans chaque palier (D-B6, M-B9, R-B9).
- Dès le 3e keup acquis (Enfant seulement, l'Ado-Adulte a les cartes FFTDA) : R-B10 Montonn Yop Jireugui, R-B11 Palkoup Pyojok Tchigui, R-M9 mixte. Jeu du club : 64 cartes.
- Cartes FFTDA inchangées, en 4 allers-retours comme à l'examen Dan.

## 2026-12-04 — Cartes keup : départ Tchoumbi Seugui et Kibon FFTDA dès le 3e keup (v1.22.0, test puis prod le 04/12/2026)

Demande de l'utilisateur du 04/12/2026.
- Chaque carte du club commence par Tchoumbi Seugui (Kyorugui Tchoumbi Seugui pour les jambes), comme les cartes FFTDA ; la position de départ se touche pour sa traduction.
- Ado-Adulte, 3e keup acquis (2e et 1er keup visés) : nouveau palier « Kibon FFTDA (1er Dan) », les 24 cartes FFTDA du 1er Dan (data/kibon-dan.js) à la place de celles du club, 2 + 2 + 2 et 1 poomsae du club ; traduction par le lexique du Kibon. Rouges Ado-Adulte : 5e et 4e keup acquis. Enfants inchangés.
- Pas encore : cartes avec Tchoumjoum Seugui (proposition à valider).

## 2026-12-04 — Traduction au toucher sur les cartes keup (v1.21.0, test puis prod le 04/12/2026)

Demande de l'utilisateur (constat sur tablette) : les cartes keup n'avaient aucune traduction. Nouveau lexique `data/cartes-club-lexique.js` (34 techniques des cartes, orthographe des cahiers du club, mêmes sens que le Kibon), rédigé pour le club, à relire par un entraîneur ; « à confirmer » : Ap paldolegui, Nare. Pendant le passage (carte en grand), toucher une ligne affiche la traduction et le mot à mot dessous, comme sur les cartes Dan. Mode d'emploi complété.

## 2026-12-04 — Cartes Dan (Kibon) publiques (v1.20.0, test puis prod le 04/12/2026)

Demande de l'utilisateur : le tirage des cartes Dan n'a rien de réservé, il peut servir aux adhérents d'autres clubs. Le Kibon (tirage, lexique, quiz, poomsae de l'examen) devient l'onglet « Ceintures noires (Dan) » de la page publique `[claira_cartes_club]`, à côté de « Grades keup ». Titre par défaut du shortcode : « Cartes de révision ». La page du QCM garde son onglet « Kibon et poomsae », qui renvoie vers la page publique ; un ancien lien de tirage `#kibon=…` y est redirigé. Le lien « Copier le lien du tirage » de l'admin pointe vers la page publique. Le QCM (module B) reste réservé.

## 2026-12-03 — 16e keup Blanche côté Enfant (v1.19.4, test puis prod le 03/12/2026)

Demande de l'utilisateur : comme le 10e Ado-Adulte, le 16e keup Blanche est ajouté en tête de la liste Enfant ; il reprend le tirage du 15e keup (`reprend.e`).

## 2026-12-03 — 10e keup Blanche dans les cartes de révision (v1.19.3, test puis prod le 03/12/2026)

Demande de l'utilisateur : le passage à la ceinture blanche (10e keup, Adulte) est ajouté en tête de la liste Ado-Adulte. Sans grade acquis, il reprend le tirage du 9e keup (`reprend` dans data/cartes-club.js, fonction `base()`), avec le message « Premier passage : les cartes reprennent le tirage du 9e keup ». Ancienne note « Le 10e keup n'existe qu'en Adulte… » retirée du 9e.

## 2026-12-03 — Couleur des ceintures dans la liste des grades (v1.19.2, test puis prod le 03/12/2026)

Cartes de révision : chaque grade de la liste affiche sa couleur (pastille emoji + nom, étoiles comprises), lue dans les grades de TKD Parcours comme « Apprendre par grade » (`claira_tkd_cartes_club_couleurs()`, attribut `data-grades`). Rond de couleur à côté de la liste, couleur rappelée dans le bouton retour. « 2 mixtes » au pluriel. Lien depuis l'application (1.19.1) : `#cartes=e` / `#cartes=a`.

## 2026-12-03 — Cartes de révision des keups (v1.19.0, test puis prod le 03/12/2026)

Jeu de 58 cartes du club (proposition du 02/12/2026), validé par l'entraîneur principal le 03/12/2026. Page publique, shortcode `[claira_cartes_club]` :
- catégorie (Enfant, Ado-Adulte) et grade visé ; palier d'après le keup acquis : Débutant 1 carte bras ou jambes ; Milieu 1 bras, 1 jambes, 1 mixte, 1 poomsae ; Rouges 2 + 2 + 2 et 1 poomsae ;
- une carte n'est tirable que si toutes ses techniques sont acquises ; poomsae parmi ceux acquis (partiel remplacé par l'entier) ;
- tirage à la main (face cachée) ou automatique, passage carte par carte (2 allers-retours, 1 exécution pour le poomsae), « Je la sais » / « À revoir », liste des cartes possibles ;
- vidéos des poomsae : vidéothèque du club (Kukkiwon) ;
- rien n'est envoyé au site (localStorage `claira-cartes-club`). Hors notation : l'épreuve « Révision (cartes tirées) » de sp_build reste inactive.
Fichiers : `includes/cartes-club.php`, `data/cartes-club.js`, `assets/js/cartes-club.js`, `assets/css/cartes-club.css`.

## 2026-12-02 — Kibon : mode d'emploi (v1.18.0, test puis prod le 02/12/2026)

Bloc replié « Comment ça marche ? » sur l'accueil de l'onglet : tirage, passage, 4 ronds (allers-retours), « Je la sais » / « À revoir », résultats gardés sur l'appareil.

## 2026-12-02 — Cahiers Baby retirés des pages publiques (v1.17.1, test puis prod le 02/12/2026)

Demande de l'utilisateur (3 à 6 ans : zemita, réactivité et combat assaut seulement, voir sp_build).
- « Apprendre par grade » : plus de grades Baby ; la colonne « Baby (maternelle) » de la page (Elementor) affiche « Pas de cahier technique pour les Baby. » Schéma des grades : les ceintures Baby restent affichées, non cliquables. Vidéothèque : vidéos inchangées, sans étiquette ni filtre Baby. `[claira_tkd_parcours_tableau age="Baby"]` : plus de tableau.
- Rien n'est effacé : les grades et leurs textes restent dans l'administration et pour sp_build.

## 2026-12-02 — Kibon : vidéos, et poomsae de l'examen (v1.17.0, test puis prod le 02/12/2026)

Étape 3 demandée par l'utilisateur. **Les poomsae restent sur la source actuelle (Kukkiwon) : rien n'est remplacé par la FFTDA.**
- Poomsae : imposés, proposé et tirés au sort par Dan (règlement CSDGE, annexe 1), animation, vidéos **lues dans la vidéothèque** par leur titre (aucune copie, aucune écriture, aucune requête YouTube). Pyongwon (5e Dan) : pas encore de vidéo.
- Kibon : un lien YouTube / Vimeo facultatif par carte, saisi dans TKD Parcours > QCM Dan (option `claira_tkd_kibon_videos`) ; bouton « Voir la vidéo » pendant le passage, lecteur youtube-nocookie chargé au clic. Aucun lien fourni au départ.
- Onglet renommé « Kibon et poomsae ». Toujours hors du moteur de recherche théorique.
- Fichiers : `includes/kibon-dan.php` (nouveau), `assets/js/kibon-dan.js`, `assets/css/kibon-dan.css`.

## 2026-12-02 — Kibon : lexique et quiz (v1.16.0, test puis prod le 02/12/2026)

Étape 2 demandée par l'utilisateur.
- Passage : toucher une technique (ou la position de départ) ouvre sa traduction et le mot à mot.
- « Lexique » : mots et techniques du Dan choisi, recherche dans les deux langues, sans accents.
- « Quiz » : 10 questions, techniques ou mots, coréen vers français, français vers coréen ou mélangé ; mauvais choix de la même famille ; erreurs listées et rejouables.
- `data/kibon-lexique.js` : 95 techniques et 75 expressions, rédigées pour le club (appui : fiches Taegueug FFTDA), **à relire par un entraîneur**. 9 expressions incertaines : badge « à confirmer », jamais dans le quiz.
- **Choix de l'utilisateur : le Kibon et son lexique restent hors du moteur de recherche théorique** (onglet Rechercher), avec leur propre recherche.
- Contrôle : `outils/kibon-dan/verifier-lexique.php` (rien sans traduction, rien d'inutile).

## 2026-12-02 — Kibon : cartes et tirage au sort (v1.15.0, test puis prod le 02/12/2026)

Demande : intégrer les cartes de Kibon de la FFTDA (module A) à la révision, avec un tirage au hasard en ligne, dynamique et ludique.
- Nouvel onglet **Kibon** de `[claira_qcm_dan]` (même accès réservé) et bloc **Kibon** dans TKD Parcours > QCM Dan.
- « Je tire mes cartes » : 8 cartes mélangées face cachée par groupe, le candidat en retourne 2 par groupe (règle de l'examen : 6 cartes) ; « Tirage automatique » : roulette.
- Passage : une carte à la fois, 4 allers-retours à cocher, « Je la sais » / « À revoir » ; bilan, cartes à revoir, progression (localStorage `claira-kibon`, rien sur le serveur).
- Toutes les cartes, visibles ou à retourner ; lien d'un tirage automatique `#kibon=1-s3.7-i1.4-m2.8` (rien d'enregistré).
- Tableau de bord : impression des 24 cartes d'un Dan (3 feuilles), projection plein écran.
- Fichiers : `data/kibon-dan.js`, `assets/js/kibon-dan.js`, `assets/css/kibon-dan.css` ; contrôle des données : `outils/kibon-dan/`.
- Le Kibon n'entre pas dans les examens blancs du module B. Cartes refaites, sans image de la FFTDA. Animations coupées si le téléphone le demande.

## 2026-11-30 — QCM Dan : durée de validité du passeport sportif (v1.14.12, test puis prod le 30/11/2026)

Question vue par l'utilisateur sur l'examen blanc IzziDan, absente de l'outil. Les textes publics de la FFTDA
(fftda.fr/fr/104, /fr/425, articles 8 et 9 du règlement intérieur) ne donnent pas de durée ; des clubs FFTDA
annoncent « passeport valable pendant 8 ans » (p. ex. Kang Ho Taekwondo Ingré, obligations fédérales 2026/2027).
Dans `assets/js/qcm-dan.js`, question du club n° 19 (non officielle, hors examen blanc), réponse 8 ans, note qui
distingue licence (une saison) et passeport (8 ans, validé chaque saison par la licence) et signale que la source
est celle des clubs, à confirmer auprès de la Ligue ; mots-clés cachés (durée, validité, valable…).

## 2026-11-30 — QCM Dan : question n° 18 corrigée, D.A.C. et D.I.F. (v1.14.11, test puis prod le 30/11/2026)

Remarque de l'utilisateur : le D.A.C. est un diplôme d'assistant, « enseigner » prêtait à confusion. Les pages
officielles (formations.fftda.fr/fr/16 et /fr/17) le confirment : le D.A.C. sert à assister le professeur principal
et à le remplacer ponctuellement (titulaire majeur) ; le D.I.F. permet d'être l'enseignant principal d'un club,
de participer à sa création et de délivrer les keups.
Dans `assets/js/qcm-dan.js`, question du club n° 18 : énoncé « premier diplôme fédéral permettant d'être
l'enseignant principal (bénévole) d'un club », bonne réponse le D.I.F., le D.A.C. en distracteur ; note « À retenir »
qui distingue les deux (assister → D.A.C., enseigner → D.I.F.) ; mots-clés cachés complétés.

## 2026-11-30 — QCM Dan : vie associative et recherches sans résultat (v1.14.10, test puis prod le 30/11/2026)

Contexte : l'épreuve Module B est devenue un QCU passé sur l'application mobile IzziDan ; sa banque de questions
n'est pas publique (accès par identifiant personnel du candidat). Des candidats ont vu dans l'examen blanc des
sujets de vie associative absents de notre outil, et le journal « recherches sans résultat » a confirmé six requêtes
restées sans réponse franche le 30/11/2026. Correctifs dans `assets/js/qcm-dan.js` (seul fichier changé) :

**Moteur de recherche** (`VOISINS_BRUTS`) :
- `ceinture` → `dan` / `grade` / `keup` : « ceinture noire organisme » trouve la question CSDGE sur le seul
  organisme habilité à délivrer un dan ;
- `deliberatif` / `deliberant` / `souverain` / `decisionnaire` → `assemblee generale`.

**Mots-clés cachés** (`COMPLEMENTS`) : sur la question du guide Laïcité (`quiz_laicite_2025_copie#7`),
ajout de « valeurs républicaines / république / neutralité » — ces mots étaient répartis entre deux thèmes
(guide Laïcité et Contrat d'engagement républicain) et aucune question ne les réunissait.

**Trois questions du club** (thème « Connaissances complémentaires (non officiel) », hors examen blanc,
`QUESTIONS_CLUB` n° 16 à 18), réponses vérifiées sur fftda.fr et formations.fftda.fr :
- n° 16 : qu'est-ce que la licence FFTDA et que garantit-elle (titre annuel, assurance RC) ;
- n° 17 : l'assemblée générale, organe souverain de l'association loi 1901 ;
- n° 18 : le D.A.C., premier diplôme fédéral pour enseigner bénévolement.
Chacune a une note « À retenir » qui lève le doute (p. ex. filière D.A.C. → D.I.F. → C.Q.P. → D.E.J.E.P.S.).

Choix : ne pas récupérer la banque IzziDan (gated par identifiant personnel du candidat) ; compléter par les
sources officielles publiques et par le signal du journal des recherches. Testé hors WordPress (banc Node/navigateur :
742 questions, 724 officielles, les 6 recherches passent en résultat direct, 0 non-officielle dans les examens blancs).
Vérifié en prod : asset servi en `?ver=1.14.10`, colonne « Aujourd'hui » du journal verte pour les 6 requêtes.

## 2026-11-18 — QCM Dan : questions non officielles hors des examens blancs (v1.14.9, test puis prod le 18/11/2026 à 14 h 38)

Demande de l'utilisateur : retirer de l'examen blanc tout ce qui n'est pas officiel, et le garder à part comme « connaissances non officielles ».

Changements dans `assets/js/qcm-dan.js` :
- le thème du club devient « Connaissances complémentaires (non officiel) », avec `officiel: false` ;
- chaque question porte `q.off` ; `moteur.officielles` contient les 724 questions FFTDA ;
- l'examen blanc du site tire seulement parmi `moteur.officielles` ;
- dans le tableau de bord, ce thème n'apparaît plus dans le tirage au sort et ses questions n'ont pas de case à cocher ;
- une sélection ou un examen enregistré qui contiendrait une question non officielle l'ignore ;
- dans la recherche et la révision par thème, ces questions restent visibles, avec le badge « Non officiel · hors examen blanc » (`.claira-qcm-non-officiel` dans `assets/css/qcm-dan.css`).

Vérifié hors WordPress :
- 25 examens blancs de 30 questions (750 questions, 468 différentes) : aucune question non officielle ;
- l'accueil de l'examen annonce « 724 questions officielles FFTDA » ;
- tableau de bord : 32 thèmes au tirage, pas de case à cocher sur ces questions.

## 2026-11-18 — QCM Dan : une question collée mot pour mot passe en tête (v1.14.8, livrée avec la 1.14.9)

Question de l'utilisateur : « si je colle une question du QCM officiel, la réponse officielle sort-elle en premier ? »

Mesure sur les 724 questions officielles collées une à une : 714 sortaient en 1re position. Les 10 autres sortaient en 2e position, derrière une variante proche (6e pour « Qu'est-ce que e-Licence ? »). Aucune question du club ne passait devant.

Correction dans `Moteur.prototype.chercher` : une question dont l'énoncé normalisé est identique au texte collé passe en tête.

Vérifié hors WordPress : les 739 questions (officielles et du club), collées une à une, sortent toutes en 1re position. « DAC », « date de création de la FFTDA » et le repli sont inchangés.

## 2026-11-18 — QCM Dan : 10 questions d'arbitrage des annales (v1.14.7, test puis prod le 18/11/2026 à 14 h 25)

Demande de l'utilisateur : ajouter les questions d'arbitrage des annales 1er et 2e Dan 2022/2023. Elles ont été écartées en 1.14.6 faute de source. Les réponses ont depuis été lues dans les textes de fftda.fr → Compétition → Règlement / Inscription / Dérogation :
- Règles d'arbitrage des compétitions combats (CD octobre 2022) ;
- Réglementation des compétitions (version du 30/09/2025) ;
- Règlement compétitions poomsae (CD septembre 2025) ;
- Catégories d'âge et de poids combat, saison 2026/2027.

Questions ajoutées dans `QUESTIONS_CLUB`, n° 6 à 15 :
- base des quotas de qualifiés (nombre de licenciés de la Ligue la saison précédente, barème en note) ;
- points valides cadets, juniors, seniors ;
- forme des aires : combat carrée 8 × 8 ou octogonale, poomsae 10 × 10 ;
- zones de point juniors et seniors ;
- pesée générale ;
- 10 catégories de poids juniors masculins et 8 seniors féminines, avec la grille en note ;
- validation au plastron : pied par le PSS, poing par les juges ;
- cas du recours vidéo ;
- conséquences d'un Gam-jeom.

Non ajoutées, car déjà dans les quiz officiels :
- l'âge de référence (Règlement des compétitions n° 1) ;
- la tenue du coach (n° 40) ;
- le meilleur des 3 rounds (Combat minimes n° 11) ;
- les critères poomsae (Poomsae n° 34).

Non ajoutée non plus : le nombre de catégories d'âge en championnat de Ligue poomsae, car le texte ne précise pas lesquelles s'appliquent à la Ligue.

Vérifié hors WordPress :
- 739 questions ;
- chaque question sort sur ses mots (poids juniors, recours vidéo, PSS poing, aire octogonale, zones de point…).

## 2026-11-18 — QCM Dan : synonymes, repli, questions du club, deux dates FFTDA (v1.14.6, test puis prod le 18/11/2026 à 14 h 09)

Demandé par l'utilisateur : « Tout, puis prod ».

**Recherche** (`assets/js/qcm-dan.js`), d'après la relecture des 3 483 mots des quiz :
- **Niveau 1, mêmes sens** (`SYNONYMES`) :
  - antidopage → dopage, babies → baby ;
  - premier / première / 1re / 1ère → 1er, deuxième / 2ème → 2e, et ainsi de suite jusqu'au 6e ;
  - femmes / filles / féminines → féminin, hommes / garçons / masculins → masculin ;
  - taeguk / taegueug / « tae geug » → taegeuk, koryeo → koryo, kumgang → keumgang, chagi → chagui ;
  - tarif / coût → prix, payer / payant → paiement, ministre → ministère, valable → validité.
- **Niveau 2, mots voisins** (`VOISINS_BRUTS`) : cherchés en plus du mot tapé, avec un poids de 0,6. Les questions qui contiennent le mot exact restent devant.
  - adhérent → licencié, membre, pratiquant ;
  - prof / professeur / moniteur → enseignant, entraîneur, éducateur, coach, encadrant ;
  - vétéran → masters ; noire → dan ; kup / gup → keup ;
  - tournoi → compétition, championnat, open, coupe ; juge ↔ arbitre ;
  - punition → sanction, amende, suspension, radiation ; harcèlement / abus / agression → violences ; âge → ans ;
  - sigles : AG, CD, CIO, CNOSF et CDT cherchent leur forme longue ;
  - para / handi → paralympique, handicap.
- **Niveau 3, repli** : si aucune question ne contient tous les mots, la page montre les 15 plus proches, avec le message « Aucune question ne contient tous vos mots ; voici les plus proches ».
  - La recherche est quand même notée comme sans résultat.
  - Le tableau de bord, qui recompte « Aujourd'hui », n'utilise pas le repli.

**Questions du club** (`QUESTIONS_CLUB`, thème « Annales (ajouts du club) », ajouté à la fin des thèmes) : 5 questions des annales 2e Dan 2022/2023 absentes des quiz officiels.
- Date de création de la FFTDA (1er septembre 1995).
- Nombre de présidents depuis 1996 (4).
- Premier Français champion du monde, en 1993 à New York (Mikaël Meloul).
- Date de création de la WT (28 mai 1973).
- Première démonstration en France (1968).

Les réponses viennent de fftda.fr, Historique fédéral, et de la publication des 40 ans de World Taekwondo pour le 28 mai 1973. Les questions d'arbitrage des annales (catégories de poids, âge de référence, plastron électronique) ne sont pas ajoutées : je n'ai pas trouvé de source officielle à jour. Sans PDF, la carte ne montre pas de lien « quiz FFTDA ».

**Vérifié hors WordPress** :
- 729 questions ;
- les 5 questions sortent sur leur sujet ;
- AG quorum, antidopage, premier dan, taeguk et harcèlement trouvent leurs questions ;
- « licorne poomsae » donne le repli, enregistré dans les recherches sans résultat ;
- DAC et fond d'œil sont inchangés ;
- l'examen blanc et le tableau de bord fonctionnent ;
- les identifiants `club_annales#n` sont acceptés par le serveur.

### Les deux dates de création de la FFTDA (même version)

Des fiches trouvées sur Internet donnent le 1er septembre 1995 comme date de création. Les quiz officiels ont en fait deux questions, avec deux dates :
- « Qu'est-il arrivé le 1er septembre 1995 ? » (historique fédéral, n° 10) : le CNT se transforme en FFTDA ;
- « Quand et où la FFTDA a-t-elle été fondée selon l'article 1er des statuts ? » (statuts, n° 1) : le 14 octobre 1994, à la Préfecture de Police de Paris.

La première n'était pas trouvée par « création FFTDA », car elle ne contient aucun mot de création.

Changements dans `assets/js/qcm-dan.js` :
- nouvel objet `COMPLEMENTS` pour ajouter des éléments à une question sans toucher `data/qcm-dan.js`, qui est régénéré depuis les PDF :
  - mots-clés cachés (poids 4) ;
  - encadré « 💡 À retenir » (`.claira-qcm-note` dans `assets/css/qcm-dan.css`) ;
- les deux questions ont des mots-clés (création, fondation, naissance, date) et la même note : deux dates, et comment les distinguer d'après l'énoncé.

Vérifié hors WordPress :
- « création FFTDA », « date de création de la FFTDA » et « naissance FFTDA » donnent les deux questions en tête, avec la note ;
- « DAC » est inchangé.

Ajout du même jour : les annales 2e Dan 2022/2023 (PDF « QCM 2e Dan MAJ sept 2023 », énoncés sans réponses) posent « Quelle est la date de création de la FFTDA ? » dans la partie historique. La note l'indique : réponse attendue, le 1er septembre 1995 ; le 14 octobre 1994 seulement si l'énoncé cite les statuts.

## 2026-11-18 — QCM Dan : « date de création de la FFTDA » trouvée (v1.14.5, test puis prod le 18/11/2026 vers 13 h 30)

Retour d'un adhérent : à l'examen, il a eu la question de la date de création de la FFTDA. La page https://www.fftda.fr/fr/99-historique-federal.html était déjà couverte par le quiz officiel « Historique fédéral » ; la question des statuts (« Quand et où la FFTDA a-t-elle été fondée… ») était aussi dans les données. Le problème venait de la recherche : « date de création de la FFTDA » ne trouvait rien.
- `assets/js/qcm-dan.js` :
  - création, créée, créé, fondée, fondé, fondation… sont ramenés à un même mot (« fond » seul n'est pas touché) ;
  - « date » et « dates » sont ignorés : aucune question ne les emploie, elles disent « quand » ou « en quelle année » ;
  - poids de l'énoncé passé de 3 à 4 : à égalité, la question qui parle du sujet passe devant celle qui ne le cite que dans une réponse.
- **Vérifié hors WordPress** : « date de création de la FFTDA » et « FFTDA fondée » donnent en tête la question des statuts (réponse : 14 octobre 1994, Préfecture de Police de Paris) ; « DAC » et « âge DAC » inchangés.
- Le PDF « QCM 1er Dan MAJ sept 2023 » (annales 2022/2023 du Module B, 30 énoncés sans réponses) ne contient pas cette question ; ses thèmes sont déjà couverts par les quiz officiels.

## 2026-11-18 — QCM Dan : recherches sans résultat gardées (v1.14.3, en prod le 18/11/2026)

Demande de l'utilisateur après l'essai sur iPhone : repérer ce que les adhérents cherchent sans le trouver.
- **Page du site** : une recherche sans résultat est envoyée une fois par visite (texte, mode, thème) à `POST claira-tkd/v1/qcm/sans-resultat` (`noterSansResultat()` dans `assets/js/qcm-dan.js`). Le tableau de bord n'envoie rien.
- **Serveur** (`includes/qcm-dan.php`) :
  - écriture réservée aux comptes du club (en-tête `X-WP-Nonce`) et aux adhérents Ado / Adulte non expirés ;
  - pour les adhérents, un tri rapide est fait sur le jeton (forme, `eid`, `exp`), puis la session est vérifiée auprès de sp_build (`spcal/v1/eleve/me`), avec mise en cache 6 h ;
  - 40 envois par heure et par personne ; 300 textes au plus, regroupés sans tenir compte de la casse ni des espaces ;
  - option `claira_tkd_qcm_recherches_vides`. Ni nom ni adresse IP ne sont gardés.
- **Tableau de bord QCM Dan** : section « Recherches sans résultat » avec la recherche, le nombre de fois, la dernière fois, et la colonne « Aujourd'hui ». Celle-ci refait la recherche avec les questions actuelles : par exemple, « DAC durée » trouve maintenant 2 questions. Boutons Chercher, Retirer et Tout effacer.
- **Vérifié** :
  - hors WordPress : 11 contrôles du serveur, envoi depuis la page, tableau ;
  - sur le test : anonyme et faux jeton refusés (401), adhérent fictif QCM TEST accepté (200), lignes visibles dans le tableau de bord.
- Le site de test est lent par moments (1,5 à 21 s sur une requête simple), sans lien avec ce module.

## 2026-11-18 — QCM Dan : retours de l'essai sur iPhone (v1.14.2, en prod le 18/11/2026)

- **Sigles à points** : les quiz écrivent « D.A.C. », « D.I.F. », « C.Q.P. M.A.M. », « D.E.J.E.P.S. ». La normalisation en faisait des lettres isolées, donc « DAC » ne trouvait pas « Quelle est la durée de la formation D.A.C. ? » (16 h, Filière de formation n° 6). `normaliser()` lit désormais un sigle à points comme un mot, sans « lookbehind » pour rester compatible avec les anciens Safari ; le surlignage suit.
- **Croix d'effacement** dans le champ de recherche : elle vide le champ et les résultats, et garde le clavier ouvert. La croix native de Safari est masquée pour éviter d'en avoir deux.
- **Examen blanc** : le survol reste collé sous le doigt sur téléphone et encadrait en rouge la proposition suivante. Le survol est réservé à la souris (`@media (hover: hover) and (pointer: fine)`), le focus est retiré, et la nouvelle question arrive avec une animation de 0,25 s (désactivée si l'utilisateur limite les animations).
- **Rappels** (sans changement) : les réponses sont mélangées, mais seul l'ordre des lettres change. Le texte de la bonne réponse est toujours celui de la FFTDA (dans les PDF, c'est B dans 64 % des cas). « Tous les mots » (par défaut) exige chaque mot, ce qui affine ; « Au moins un mot » en accepte un seul.
- Recherches sans résultat : voir 1.14.3 ci-dessus. L'ajout de questions propres au club n'est pas décidé.

## 2026-11-17 — QCM Dan : accès depuis l'application et retour (v1.14.1, en prod le 18/11/2026)

- **Application `/app/` (sp_build `e911bb6`)** : bouton « 🎓 Réviser le QCM Dan » sur l'Accueil, sous « Ma fiche complète », pour les adhérents Ado / Adulte dont l'adhésion n'est pas « expire » (même règle que `qcm-acces.js`). L'adresse vient de `claira_tkd_qcm_page_url()`.
- **iPhone** : le lien s'ouvre dans la même fenêtre. Le périmètre de l'application installée (`scope` « / ») couvre tout le site : la page reste dans l'application et y lit `spcal_jwt`. Aucun jeton dans l'adresse.
- **« ← Retour à l'application »** (`assets/js/qcm-dan.js`, `boutonRetour()`) en haut de la page : affiché en mode autonome (application installée, sans bouton Précédent), ou si l'on arrive depuis `/app/` (mémorisé pour l'onglet, `sessionStorage` « claira_qcm_depuis_app »).
- Le mode autonome n'a pas pu être simulé : à vérifier sur un vrai téléphone.

## 2026-11-17 — QCM Dan réservé aux adhérents (v1.14.0)

- **Accès** (décision de l'utilisateur du 17/11/2026) : la page `[claira_qcm_dan]` et son entrée de menu ne s'affichent qu'aux adhérents **actifs, à jour de leur adhésion** (statut ≠ « expire »), de **catégorie Ado / Adulte**, et **connectés à l'application du club `/app/`** sur l'appareil.
  - Les adhérents n'ont pas de compte WordPress : `assets/js/qcm-acces.js`, imprimé dans `<head>` de chaque page, lit la session de l'application (`localStorage` « spcal_jwt ») et interroge sp_build (`GET spcal/v1/eleve/me`, en-tête `X-Spcal-Jwt`). Le résultat est gardé 6 h par session (`claira_qcm_acces`).
  - Les comptes WordPress du club (`edit_posts`, `sp_gestion_adhesions` ou `sp_cal_voir_planning`) ont toujours accès, reconnus côté serveur. Un simple client de la boutique n'est pas reconnu.
- **Menu** : toute entrée de menu qui mène à une page contenant `[claira_qcm_dan]` reçoit la classe `claira-qcm-reserve` (filtre `wp_nav_menu_objects`). Elle est cachée par CSS tant que `<html>` n'a pas la classe `claira-qcm-ok`. Il n'y a rien à régler dans l'éditeur de menu.
- **Page** : sans accès, elle affiche « Réservé aux adhérents du club » avec un lien vers l'application (page qui contient `[sp_cal_app]`). Les liens d'examen `?examen=…` sont soumis à la même règle. Le tableau de bord n'est pas concerné.
- **Limite** : les questions (`data/qcm-dan.js`) restent téléchargeables, car elles viennent de PDF publics de la FFTDA. C'est une réservation de confort. Sur iPhone, une application installée sur l'écran d'accueil ne partage pas sa session avec Safari : l'accès depuis l'application elle-même est l'étape suivante (onglet ou lien dans `/app/` pour les Ado / Adulte).
- **Testé hors WordPress** (banc d'essai, API de sp_build simulée), avec 7 cas : visiteur, Ado à jour, adhésion expirée, Enfant, Adulte « expire bientôt », session invalide, compte du club. Entrée de menu et page conformes dans chaque cas. PHPCS et PHPStan sans erreur.

## 2026-11-17 — QCM Dan : révision du Module B (v1.13.0)

- **Données** : `data/qcm-dan.js` (`window.ClairaQcmDonnees`, pas de .json : refusé par le `.htaccess` du plugin), extrait des 32 quiz « Module B » de la FFTDA (fftda.fr > Réglementation), soit 724 questions à 4 réponses avec la source (article de règlement). La bonne réponse n'est indiquée que par du texte vert dans les PDF : l'outil `outils/qcm-dan/` lit la couleur (voir son `LISEZMOI.md` pour régénérer). Chaque question a exactement une bonne réponse ; plusieurs vérifiées à la main contre les PDF.
- **Tableau de bord : TKD Parcours → QCM Dan** (droit `edit_posts`). Champ de recherche : un ou plusieurs mots (tous les mots / au moins un mot), "expression exacte" entre guillemets, ou question entière collée (classement par pertinence, 15 au plus). Recherche sans accents ni majuscules, pluriels et fautes de frappe tolérés, variantes Poumse / Poomsae / Pumse, Kyorugi / combat… Chaque question affiche ses 4 réponses, la bonne en vert, la source et le lien vers le PDF FFTDA. Filtre par thème (un thème sans mot = toutes ses questions).
- **Examen blanc sous plusieurs formes**, à partir des questions cochées ou d'un **tirage au sort** (nombre au choix, 30 ou 15, thèmes au choix) : impression du sujet (cases à cocher, en-tête nom / date) avec ou sans **corrigé** (grille des lettres + réponses et sources) ; **projection** plein écran en salle (une question à la fois, Espace pour révéler la réponse, flèches, chronomètre) ; test en ligne sur place ; **enregistrement d'un examen en ligne** (option `claira_tkd_qcm_examens`) dont le lien `?examen=CODE` ouvre la même série sur la page du site avec chronomètre et correction. Ordre des réponses (et des questions) mélangeable : dans les PDF, la bonne réponse est B dans 64 % des cas.
- **Site : `[claira_qcm_dan]`** (attributs `titre`, `sous_titre`, `questions`, `duree`). Onglets Rechercher (réponses affichées), Examen blanc (30 questions en 15 min, ou 15 pour les 5e-6e Dan, comme sur IzziDan ; réponses mélangées ; correction des erreurs avec la source), Réviser par thème (correction immédiate ; questions ratées gardées sur l'appareil, `localStorage`).
- Tout tourne dans le navigateur (`assets/js/qcm-dan.js`, sans bibliothèque ni CDN) ; CSS et JS chargés seulement sur la page du shortcode et la page QCM Dan.
- Testé hors WordPress (banc d'essai PHP avec fonctions WP simulées, PHP 8.2) : recherche (mots, expression, question collée, fautes de frappe), sélection, tirage, impression, projection, examen en ligne et correction, lien d'examen enregistré, révision par thème, affichage téléphone sans défilement horizontal. PHPCS et PHPStan sans erreur. Enregistrement / suppression d'un examen vérifiés sur le site de test.
- **Mise en production le 17/11/2026** (`3c727bb`), vérifiée en ligne : TKD Parcours → QCM Dan (724 questions) et page publique « Révision QCM Dan » (`/revision-qcm-dan/`, pas encore dans le menu).

## 2026-10-23 — Vidéothèque (v1.11.0)

- Nouveau shortcode `[claira_tkd_videotheque]` (`includes/videotheque.php`), page **publique** : toutes les vidéos du club en vignettes, groupées par thème (**Poomsae, Techniques, Combat (Kyorugi), Self-défense (Hosinsul), Casse, Autres**), avec filtres par thème (pastilles), par grade (liste groupée par tranche d'âge) et recherche (sans tenir compte des accents). Sous chaque vidéo : les grades où elle est au programme, groupés par tranche d'âge avec la pastille de ceinture. Charte du site (titre Montserrat + trait rouge, cartes blanches, pastilles à contour noir / rouge actif). Attributs facultatifs `titre`, `sous_titre`, `theme` (une page par thème si besoin).
- **Vidéos des grades reprises automatiquement** : le lien vidéo de chaque grade alimente la vidéothèque (thème Poomsae) ; un même lien présent sur plusieurs grades ne donne qu'**une** vignette (au 23/10/2026 : 11 vidéos Kukkiwon pour 34 grades). Rangement dans l'ordre de la progression (19e keup → Poom/Dan), puis par titre.
- **Titres repris de YouTube / Vimeo** (oEmbed, sans clé d'API), une fois par vidéo, gardés dans l'option `claira_tkd_vt_titres` ; « TAEGEUK 1JANG » devient « Taegeuk 1 Jang », l'auteur Kukkiwon est abrégé. Au plus 3 demandes par affichage de la page publique (les autres vidéos ont un titre de secours — le poomsae du grade — jusqu'au prochain affichage) ; la page d'administration complète tous les titres manquants. Un échec est retenté au plus une fois par jour.
- **Page légère et sans traceur avant lecture** : vignettes `i.ytimg.com` en chargement différé ; le lecteur `youtube-nocookie.com` n'est créé qu'au clic, dans une fenêtre (modale claire existante), puis retiré à la fermeture. `script.js` : `closeModal()` émet l'évènement `claira-tkd-fermeture` avant de recharger les iframes, sinon la vidéo se serait relancée en autoplay fenêtre fermée.
- **Administration : TKD Parcours → Vidéothèque** (droit `edit_posts`, comme la page Grades). Type de contenu `tkd_video` (sans écran natif) : lien YouTube/Vimeo, titre (facultatif), thème, grades concernés, description courte, ordre d'affichage (0 = automatique), « masquer ». Liste de toutes les vidéos avec vignette et source ; une vidéo venant d'un grade se « Personnalise » (fiche créée avec le même lien : titre, thème, grades en plus, ordre, masquer) ; supprimer la personnalisation la remet en automatique. Une seule fiche par vidéo (refus d'un doublon). Les grades qui ont déjà le lien dans leur fiche apparaissent cochés et grisés.
- Les fiches de grade, le schéma et le cahier de révision sont inchangés (leur lecteur YouTube habituel reste en place). Les fichiers vidéo hébergés sur le site (champ « Fichier vidéo local » d'un grade) ne sont pas repris dans la vidéothèque — aucun n'existe à ce jour.
- Testé hors WordPress (page de démonstration avec le HTML produit, vrais `style.css` / `script.js`) : vignettes, filtres thème / grade / recherche, message « aucune vidéo », ouverture et lecture, fermeture (Échap, ×, fond) qui arrête la vidéo, retour du focus, affichage téléphone (2 colonnes, sans défilement horizontal). Le PHP n'a pas pu être exécuté ici (pas de PHP sur ce poste) : à passer dans `outils\verifier.ps1` sur le PC du travail ; premier affichage réel sur le site.
- **Mise en production le 23/10/2026** (`28e083c`), vérifiée en ligne : administration (11 vidéos, titres YouTube) et page publique « Vidéothèque Poomsae » (`/videotheque-poomsae/`). **Correction le jour même** (`307c521`) : ordre de progression faussé par les grades Baby (numérotation de keup propre à chaque tranche d'âge) → `claira_tkd_vt_comparer_progression()` compare dans la première tranche d'âge commune (Ado, Adulte, Enfant, Baby) ; grades de même nom dans une tranche d'âge suffixés de leur rang (« Rouge / Noire (Yi Poom) »). Ordre vérifié en ligne : Taegeuk 1 → 8, Koryo, Keumgang, Taebaek.

## 2026-09-30 — Cahier de révision : titres par tranche d'âge et bouton A3 selon la charte (v1.10.0)

- `[claira_tkd_parcours_tableau]` : le titre devient la seule tranche d'âge (« Enfant », « Ado / adulte ») en Montserrat fin majuscules avec le trait rouge du site ; le sous-titre précise l'âge concerné (« De 7 à 11 ans », « À partir de 11 ans révolus »). Le filet rouge sous l'en-tête est remplacé par le trait de la charte.
- Nouveaux attributs facultatifs `titre` et `sous_titre` pour changer ces textes page par page sans toucher au code, ex. `[claira_tkd_parcours_tableau age="Enfant" sous_titre="De 7 à 10 ans"]`.
- Bouton d'impression : « Imprimer / PDF (A3) », pastille à contour noir (charte du site) au lieu du bouton rouge avec émoji ; fonctionnement de l'impression A3 inchangé.

## 2026-09-30 — Modification d'un grade directement depuis sa fiche (v1.9.0)

- Page « Apprendre par grade » (`[claira_tkd_parcours]`) : pour les comptes autorisés, le bouton « Modifier ce grade » de la fiche (v1.8.0) passe la fiche en mode édition au lieu d'ouvrir l'administration. Champs modifiables sur place : techniques bras, techniques jambes, poomsae (une technique par ligne, « coréen - français »), âge minimum conseillé, lien vidéo. « Enregistrer » recharge la page et rouvre la fiche avec « Modifications enregistrées. » ; « Annuler » (ou fermer la fiche) demande confirmation s'il y a des changements non enregistrés. Titre, rang, tranche d'âge, fichier vidéo et téléchargements restent dans l'administration (lien en bas du formulaire, avec retour vers la page).
- Nouveau fichier `includes/front-edit.php` : `claira_tkd_save_grade_text_fields()`, nettoyage/enregistrement des champs texte partagé avec le formulaire d'administration (les deux chemins produisent les mêmes données), et `claira_tkd_ajax_front_save_grade()` (admin-ajax, comptes connectés uniquement ; jeton `claira_tkd_front_edit`, droits `edit_posts` + `edit_post` sur le grade, vérification du type `tkd_grade`).
- Testé hors WordPress : gestionnaire d'enregistrement (nettoyage, droits, jeton, mauvais identifiant) et interface (mode édition, annulation, confirmation, message d'erreur, rechargement avec fiche rouverte, affichage mobile). Le premier enregistrement réel se fera sur le site.
- Rappel : les grades Ado et Adulte sont partagés ; modifier un grade depuis l'onglet Ado modifie aussi l'onglet Adulte (ainsi que le schéma et le cahier de révision).

## 2026-09-30 — Bouton « Modifier ce grade » depuis le site (v1.8.0)

- Dans la fiche d'un grade ouverte depuis `[claira_tkd_parcours]` (page « Apprendre par grade »), un bouton « Modifier ce grade » s'affiche pour les seuls comptes autorisés à gérer les grades (droit `edit_posts`, le même que la page d'administration). Il ouvre le formulaire d'administration directement sur ce grade. Les visiteurs ne le voient pas ; il n'apparaît pas dans les fiches du schéma ni du cahier de révision (option `edit_link` de `claira_tkd_render_grade_modal()`).
- La page d'administration affiche alors un bouton « ← Revenir à la page du site » (paramètre `retour`, conservé après l'enregistrement, limité aux adresses du site par `wp_validate_redirect()`).
- Pas de cache de pages sur le site (vérifié le 30/09/2026) : le bouton peut être ajouté côté serveur sans risque d'être servi aux visiteurs. À revoir si un plugin de cache est installé un jour (il doit ignorer les utilisateurs connectés).

## 2026-09-30 — Parcours par grade selon la charte du site (v1.7.0)

- `[claira_tkd_parcours]` (page « Apprendre par grade ») quitte le thème sombre pour la charte des pages de sp-build (Palmarès, Top 5, Événements) : carte blanche à liseré rouge, une ligne par grade séparée par un filet, nom en Montserrat majuscules espacées, pastille de ceinture, rang et tranche d'âge en gris, chevron « › » invitant à ouvrir la fiche. Les étoiles s'affichent en ★ (« Orange ★ » au lieu de « Orange (*) »).
- La fiche d'un grade s'y ouvre désormais en version claire (`claira-tkd-modal--light`), comme depuis le schéma et le cahier de révision.
- Fiche claire (toutes pages) : titre et intertitres en Montserrat, petit trait rouge sous le titre, rouge du site (#D4000F).
- Accessibilité : retrait du `role="img"` qui englobait les boutons de la liste (les rendait invisibles aux lecteurs d'écran).

## 2026-09-29 — Impression du tableau de progression sur une feuille A3 (v1.6.2)

- `[claira_tkd_parcours_tableau]` : bouton « Imprimer / PDF (une feuille A3) » au-dessus de chaque tableau ; à l'impression, format A3 paysage, reste de la page masqué, tableau mis à l'échelle pour remplir la feuille (détail dans `CORRECTIONS.md` §10).
- Numéro de version relevé pour forcer les navigateurs à recharger `style.css` : avec l'ancien fichier en cache (même `?ver=1.6.1`), les règles `.is-printing` manquaient — bouton imprimé, tableau limité à 1200 px de large, donc étriqué sur la feuille.

## 2026-09-29 — Cahier de révision : cartes jusqu'à 900 px (v1.6.1)

- Les cartes remplacent le tableau jusqu'à 900 px de large (au lieu de 700 px), pour couvrir les tablettes en portrait où le tableau obligeait à défiler horizontalement. Les réductions de marges et de titre restent réservées aux téléphones (moins de 700 px).

## 2026-09-29 — Cahier de révision : vidéos et version téléphone (v1.6.0)

- `[claira_tkd_parcours_tableau]` : un bouton « ▶ Vidéo » (ou « Ressources » s'il n'y a que des fichiers) apparaît sous la pastille des grades qui ont une vidéo ou un téléchargement ; il ouvre la fiche du grade (`claira_tkd_render_grade_modal()`, thème clair). Les lignes elles-mêmes ne sont pas cliquables : le texte est déjà dans le tableau.
- Sur téléphone (moins de 700 px), le tableau est remplacé par une carte par grade (rang, pastille, techniques bras / jambes, poomsae, bouton vidéo) au lieu d'un tableau à faire défiler horizontalement.
- À l'impression, le tableau complet est toujours utilisé ; cartes et boutons sont masqués.

## 2026-09-29 — Schéma des grades interactif + cahier de révision en style clair (v1.5.0)

- Les pastilles de `[claira_tkd_schema_grades]` sont cliquables : elles ouvrent la fiche du grade (programme technique bras / jambes, poomsae, téléchargements, vidéo), en thème clair. Un grade sans programme saisi (ex. Baby) affiche « bientôt disponible ». Une ligne d'aide (« Cliquez sur un grade… ») s'affiche sous le bandeau (attribut `aide`, vide pour la masquer).
- La fiche d'un grade est extraite dans `claira_tkd_render_grade_modal()` (`includes/shortcodes.php`) et partagée par `[claira_tkd_parcours]` et `[claira_tkd_schema_grades]`. Les techniques y sont affichées en bilingue coréen / français (comme le cahier de révision) au lieu d'un simple texte avec retours à la ligne ; une description globale (champ jambes vide) est titrée « Programme technique ».
- `assets/js/script.js` : ouverture par tout bouton `data-modal` (cartes et pastilles), modales rattachées à `<body>` (pas de rognage par un conteneur Elementor), focus placé sur « Fermer » à l'ouverture et rendu au bouton à la fermeture.
- `[claira_tkd_parcours_tableau]` passe en style clair (même palette que le schéma : fond clair, tableau blanc, en-têtes dorés). Les étoiles s'y affichent en ★ comme sur le schéma (« Orange ★ » au lieu de « ORANGE (*) »).

## 2026-09-28 — Schéma des grades généré depuis la base (v1.4.0)

- Nouveau shortcode `[claira_tkd_schema_grades]` (`includes/schema-view.php`) : reprend la page « Schéma des grades » du site (colonnes Baby / Enfant / Ado & Adulte, pastilles de ceinture, intertitres d'âge minimum), mais générée à chaque affichage depuis les grades enregistrés au lieu d'un bloc HTML de ~60 pastilles écrites à la main. Style adapté au thème clair du site (fond clair, cartes blanches), palette de ceintures inchangée. Styles dans `assets/css/style.css` (préfixe `.claira-tkd-schema`).
- Nouveau champ « Âge minimum conseillé » par grade (méta `_claira_tkd_min_age`, texte libre : `7`, `14+`…), dans le formulaire et la liste de l'admin. Le schéma précise qu'il s'agit d'un conseil : après examen, les entraîneurs peuvent autoriser un grade plus tôt (« âge min. conseillé » au lieu de « requis »).
- Référentiel d'import complété d'après la page du site : grades Baby (19e à 13e), Il Poom Ado/Adulte (14+), âges minimums de tous les grades. L'import ne remplit l'âge minimum que s'il est vide (un âge ajusté dans l'admin n'est pas écrasé), et ne touche pas aux techniques des grades pour lesquels le référentiel n'en fournit pas (Baby, Il Poom Ado/Adulte).
- Libellés des rangs poom harmonisés sur ceux du site : « Il Poom / Yi Poom / Sam Poom » (au lieu de « Poom / Y Poom » et « II Poom »). Une migration unique (`claira_tkd_migrate_poom_labels()`, option `claira_tkd_poom_labels_migrated`) renomme les valeurs déjà en base pour que l'import retrouve les grades existants au lieu de les dupliquer.

## 2026-09-28 — Page d'administration alignée sur le style de sp-build (v1.3.1)

- La page « TKD Parcours » reprend la structure des pages d'admin de sp-build : `wrap sp-cal-wrap`, sections en boîtes `sp-box`, formulaire en `form-table` WordPress (libellés à gauche, champs `regular-text` / `large-text`, aides en `p.description`), liste des grades en `wp-list-table widefat striped`, boutons natifs WordPress (✏️ / 🗑️ en `button-small`, suppression en `sp-btn-del`).
- Les messages (succès / erreur) utilisent désormais les notices WordPress natives (`notice notice-success is-dismissible`, `notice notice-error`), comme dans sp-build.
- Nouveau fichier `assets/css/admin.css`, chargé uniquement sur cette page : copie des règles générales de `sp-build/assets/css/admin.css` (`.sp-cal-wrap`, `.sp-box`, `.sp-btn-del`, `.sp-muted`) pour que le rendu soit identique même si sp-build n'est pas actif, plus les pastilles de ceinture de la liste (auparavant dans un `<style>` inline avec des `!important`).
- Suppression du thème sombre de l'admin dans `assets/css/style.css` (≈180 lignes de règles `.claira-tkd-admin*` en `!important`) : `style.css` ne sert plus qu'au parcours public et au cahier de révision, et n'est plus chargé dans le back-office.
- Version passée à 1.3.1 pour forcer le rechargement des feuilles de style.

## 2026-09-14 — Cahier de révision imprimable généré depuis la base

- Nouveau shortcode `[claira_tkd_parcours_tableau age="Enfant"]` (`includes/print-view.php`) : reproduit le rendu des anciens fichiers statiques `technique_enfant.html` / `technique_adoadulte.html` (tableau complet, pastilles de couleur par ceinture, bilingue coréen/français), mais généré à la volée depuis les grades enregistrés en base plutôt que maintenu à la main dans deux fichiers HTML séparés.
- Objectif : ces deux fichiers servaient de "cahier de révision" téléchargeable/imprimable pour les élèves (mise en place avant que le plugin n'existe). Plutôt que de les regénérer automatiquement à chaque modification (ce qui aurait recréé une seconde source de vérité à synchroniser, avec des questions d'écriture disque côté hébergeur), le même rendu est maintenant produit directement par le plugin à chaque affichage : une seule source de vérité, toujours à jour.
- Extraction de `includes/import.php` : la liste des rangs keup par tranche d'âge (précédemment dupliquée dans `admin-page.php`) devient `claira_tkd_get_keup_options_by_age()`, réutilisée à la fois par le formulaire d'admin et par le tri des lignes du tableau imprimable.
- Ajout d'un rendu spécifique pour l'impression (`@media print` dans `assets/css/style.css`) : fond blanc et texte noir à l'impression, plutôt que le thème sombre de l'affichage à l'écran.
- Un grade dont le champ "Techniques jambes" est vide alors que "Techniques bras" est rempli est affiché sur une cellule fusionnée (comme les grades de révision globale / Poom dans les fichiers d'origine) — heuristique simple basée sur les données existantes, pas de nouveau champ dédié.

## 2026-09-12 — Correction : page blanche après validation d'un formulaire admin

- Bug : après avoir déplacé la gestion des grades dans une page d'admin WordPress (menu « TKD Parcours »), valider un import ou un ajout/édition menait à une page blanche.
- Cause : `wp-admin/admin.php` envoie déjà le HTML de l'en-tête (`admin-header.php`) avant d'appeler le callback de la page. Le traitement du formulaire (et son `wp_safe_redirect()`) se faisait dans ce callback, donc trop tard : les en-têtes HTTP étaient déjà envoyés, la redirection échouait silencieusement et `exit` coupait la page en plein milieu.
- Correction : le traitement du formulaire (`claira_tkd_process_admin_page_form()`) est déplacé sur le hook `load-{hook}` de la page, qui se déclenche avant tout envoi de HTML. Le message d'erreur éventuel (cas où on ne redirige pas) est transmis au rendu de la page via `claira_tkd_admin_page_message()`.

## 2026-09-12 — Gestion des grades entièrement dans le back-office

- Désactivation de l'interface d'édition native WordPress pour `tkd_grade` (`show_ui => false`) et de l'UI native de la taxonomie `tkd_age_group`, qui coexistaient de façon confuse avec le formulaire personnalisé du plugin.
- Suppression de `includes/meta-boxes.php`, devenu inutilisable (plus d'écran d'édition natif pour y accrocher la meta box).
- `includes/admin-frontend.php` renommé en `includes/admin-page.php` et transformé en page d'administration WordPress classique, enregistrée sous un nouveau menu de premier niveau **TKD Parcours** (`add_menu_page`), avec le même contenu qu'avant (import, ajout/édition, liste des grades) mais accessible uniquement depuis le back-office.
- Le shortcode front-end `[claira_tkd_admin]` est retiré : la gestion des grades n'est plus accessible depuis le site public, seul `[claira_tkd_parcours]` (affichage) reste front-end.
- Correction incidente : le script qui adapte la liste des rangs keup selon la tranche d'âge sélectionnée référençait une variable hors de portée (`wp_footer` en dehors de la fonction du formulaire) et ne fonctionnait donc jamais ; il est maintenant généré directement dans la page d'administration.
- Note pour une prochaine évolution : appliquer le style CSS général de sp-build à cette page d'administration.

## 2026-09-12 — Import en masse du référentiel technique

- Ajout de `includes/import.php` : référentiel de progression technique (Enfant, Ado/Adulte) extrait des tableaux HTML `technique_enfant.html` / `technique_adoadulte.html`, et fonction `claira_tkd_run_bulk_import()`.
- Ajout d'un bouton "Importer / Mettre à jour les grades" dans `[claira_tkd_admin]` qui crée ou met à jour tous les grades en une seule action, au lieu d'une saisie manuelle grade par grade.
- Les grades sont retrouvés par (tranche d'âge + rang keup) ; les grades Ado et Adulte partagent le même poste car le référentiel est identique pour ces deux tranches.
- Correction du libellé de rang keup `II Poom` → `Poom` pour la tranche Enfant, pour correspondre au référentiel réel.

## 2026-07-28 — Clickable grade interface

- Removed SVG hotspot overlay and replaced it with direct clickable grade buttons.
- Each grade is rendered as its own `button` element in `includes/shortcodes.php`.
- Modal behavior is managed by `assets/js/script.js` only.
- Removed obsolete hotspot files and documentation references.
