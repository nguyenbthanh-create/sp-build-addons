# Mise à jour des cartes de Kibon

`claira-tkd-parcours/data/kibon-dan.js` : 120 cartes (5 Dan × 3 groupes × 8), relevées le 02/12/2026 sur
fftda.fr > Réglementation (« Cartes de Kibon » 1er à 5e Dan, et tableau « Kibon » 2022).

**Le texte copiable des PDF de cartes est faux** (anciennes versions cachées sous l'image) : lire l'image des cartes,
et s'aider du tableau 2022, dont le texte est propre.

Contrôle après une modification :

1. `pdftotext -enc UTF-8 -layout KIBON_2022.pdf tableau.txt`
2. `php verifier.php tableau.txt` : compare les 120 cartes, à l'orthographe près.

Écarts normaux entre cartes et tableau (les cartes font foi) :

- 2e Dan, membres supérieurs 1 : le tableau oublie MAKI (seul écart affiché par `verifier.php`) ;
- 2e Dan, membres inférieurs 7 : « une cible ou sa main » (tableau : raquette) ;
- 2e Dan, membres inférieurs 8 : « pas chassé » masqué sur la carte, gardé avec la mention du tableau ;
- 5e Dan, membres supérieurs 8 : « (SUITE) » ajouté sur la carte.

Orthographes harmonisées : MOMTONG, PYOJOK (dont PYO JEUK TCHAGUI), SONNAL, SEUGUI, FOULYEU, HAKDARI, KOKKI, KAOUI,
NOULO, DANG KYEU, TCHIREUGUI (dont TCHILEUGUI), NELYEU TCHIGUI (dont NERYOCHIGUI), DWITT, KEUMGANG, BATANG SON, JOUMOK, PYON SON KEUT,
SAN TEUL, YOP MAKI, DOUBONN. Laissées telles quelles, faute de certitude : SOKKOT / SOK OH, Y OH / Y HO, MONG ET.

## Lexique

`data/kibon-lexique.js` : après toute modification, `php verifier-lexique.php`. Pour confirmer un sens, retirer l'expression de la liste `doutes`.
