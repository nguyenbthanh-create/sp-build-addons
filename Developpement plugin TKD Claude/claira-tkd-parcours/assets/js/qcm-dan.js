/**
 * Claira TKD Parcours : module « QCM Dan » (Module B FFTDA).
 * Moteur de recherche + examen blanc, entièrement dans le navigateur.
 * Utilisé par le tableau de bord (mode « admin ») et le shortcode (mode « site »).
 */
( function () {
	'use strict';

	/* ------------------------------------------------------------------
	 * Outils
	 * ---------------------------------------------------------------- */

	function el( tag, attrs, enfants ) {
		var n = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( k ) {
				var v = attrs[ k ];
				if ( v === null || v === undefined || v === false ) { return; }
				if ( k === 'text' ) { n.textContent = v; }
				else if ( k === 'html' ) { n.innerHTML = v; }
				else if ( k === 'class' ) { n.className = v; }
				else if ( k.indexOf( 'on' ) === 0 ) { n.addEventListener( k.slice( 2 ), v ); }
				else { n.setAttribute( k, v === true ? '' : v ); }
			} );
		}
		( enfants || [] ).forEach( function ( c ) {
			if ( c === null || c === undefined || c === false ) { return; }
			n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
		} );
		return n;
	}

	function echap( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function melanger( t ) {
		var a = t.slice(), i, j, x;
		for ( i = a.length - 1; i > 0; i-- ) {
			j = Math.floor( Math.random() * ( i + 1 ) );
			x = a[ i ]; a[ i ] = a[ j ]; a[ j ] = x;
		}
		return a;
	}

	var stockage = {
		lire: function ( cle, defaut ) {
			try { var v = window.localStorage.getItem( cle ); return v ? JSON.parse( v ) : defaut; } catch ( e ) { return defaut; }
		},
		ecrire: function ( cle, v ) {
			try { window.localStorage.setItem( cle, JSON.stringify( v ) ); } catch ( e ) { /* stockage indisponible */ }
		}
	};

	var LETTRES = [ 'A', 'B', 'C', 'D' ];

	/* ------------------------------------------------------------------
	 * Moteur de recherche
	 * ---------------------------------------------------------------- */

	var MOTS_VIDES = ( 'a au aux avec ce ces cet cette d de des du elle en est et etre il ils je l la le les leur leurs ' +
		'lui ma mais me mes moi mon n ne nos notre nous on ou par pas pour qu que quel quelle quelles quels qui quoi ' +
		'sa se ses si son sont sur ta te tes toi ton tu un une vos votre vous y combien comment quand doit doivent ' +
		'dans peut peuvent faut t selon parmi lequel laquelle lesquels lesquelles quoi dont cela ceci ca c s date dates' ).split( ' ' );
	var VIDES = {};
	MOTS_VIDES.forEach( function ( m ) { VIDES[ m ] = true; } );

	// Variantes d'écriture ramenées à une forme unique.
	var SYNONYMES = {
		poumse: 'poomsae', pumse: 'poomsae', poomse: 'poomsae', poumsae: 'poomsae',
		kyorugi: 'combat', kyeorugi: 'combat', kyorougui: 'combat', gyeorugi: 'combat',
		tkd: 'taekwondo', taekwon: 'taekwondo',
		jo: 'olympique', jeux: 'olympique', olympiques: 'olympique', olympisme: 'olympique',
		cnosf: 'cnosf', wt: 'wt', wtf: 'wt',
		kukiwon: 'kukkiwon', kukkiwom: 'kukkiwon',
		federal: 'federation', federale: 'federation', federaux: 'federation', federations: 'federation',
		medecin: 'medical', medicale: 'medical', medicaux: 'medical',
		arbitrage: 'arbitre', arbitres: 'arbitre', arbitrer: 'arbitre',
		// « date de création de la FFTDA » (retour d'examen, 18/11/2026) : création, créée, fondée, fondation ont le même sens.
		// Lu avant la racine : « fond » seul (« sur le fond ») n'est pas touché.
		creation: 'creer', creations: 'creer', cree: 'creer', creee: 'creer', crees: 'creer', creees: 'creer', creez: 'creer', creant: 'creer',
		fonde: 'creer', fondee: 'creer', fondes: 'creer', fondees: 'creer', fondation: 'creer', fonder: 'creer',
		// Niveau 1 (18/11/2026, relecture des 3 483 mots des quiz) : mêmes sens, autres écritures.
		antidopage: 'dopage', babies: 'baby',
		premier: '1er', premiere: '1er', premiers: '1er', premieres: '1er', '1ere': '1er', '1re': '1er',
		deuxieme: '2e', '2eme': '2e', troisieme: '3e', '3eme': '3e', quatrieme: '4e', '4eme': '4e',
		cinquieme: '5e', '5eme': '5e', sixieme: '6e', '6eme': '6e',
		feminine: 'feminin', feminins: 'feminin', feminines: 'feminin', femme: 'feminin', femmes: 'feminin', fille: 'feminin', filles: 'feminin',
		masculine: 'masculin', masculins: 'masculin', masculines: 'masculin', homme: 'masculin', hommes: 'masculin', garcon: 'masculin', garcons: 'masculin',
		taeguk: 'taegeuk', taegueug: 'taegeuk', taegeug: 'taegeuk', taegeuks: 'taegeuk',
		koryeo: 'koryo', kumgang: 'keumgang', chagi: 'chagui',
		tarif: 'prix', tarifs: 'prix', cout: 'prix', couts: 'prix',
		payer: 'paiement', paye: 'paiement', payant: 'paiement', payants: 'paiement', paiements: 'paiement',
		ministre: 'ministere', valable: 'validite', valables: 'validite'
	};

	// Niveau 2 (18/11/2026) : mots voisins, cherchés en plus du mot tapé mais comptés moins fort (0,6),
	// pour que les questions qui contiennent le mot exact restent devant. Clé : mot tapé (normalisé) ;
	// valeur : mots ou expressions (une expression est cherchée telle quelle dans le texte normalisé).
	var VOISINS_BRUTS = {
		adherent: [ 'licencie', 'membre', 'pratiquant' ], adherente: [ 'licencie', 'membre', 'pratiquant' ],
		adherents: [ 'licencie', 'membre', 'pratiquant' ],
		professeur: [ 'enseignant', 'entraineur', 'educateur', 'coach', 'encadrant' ],
		prof: [ 'enseignant', 'entraineur', 'educateur', 'coach', 'encadrant' ],
		moniteur: [ 'enseignant', 'entraineur', 'educateur', 'encadrant' ],
		instructeur: [ 'enseignant', 'entraineur', 'educateur', 'encadrant' ],
		veteran: [ 'masters' ], veterans: [ 'masters' ],
		athlete: [ 'sportif', 'competiteur' ], athletes: [ 'sportif', 'competiteur' ],
		noire: [ 'dan' ], kup: [ 'keup' ], gup: [ 'keup' ],
		// « ceinture noire » = dan, « ceinture » peut viser le grade (retour d'examen 30/11/2026 : « ceinture noire organisme »).
		ceinture: [ 'dan', 'grade', 'keup' ],
		// Vie associative : l'assemblée générale est l'organe délibérant/souverain (recherches sans résultat du 30/11/2026).
		deliberatif: [ 'assemblee generale' ], deliberante: [ 'assemblee generale' ], deliberant: [ 'assemblee generale' ],
		souverain: [ 'assemblee generale' ], souveraine: [ 'assemblee generale' ], decisionnaire: [ 'assemblee generale' ],
		tournoi: [ 'competition', 'championnat', 'open', 'coupe' ], tournois: [ 'competition', 'championnat', 'open', 'coupe' ],
		juge: [ 'arbitre' ], juges: [ 'arbitre' ], arbitre: [ 'juge' ],
		punition: [ 'sanction', 'amende', 'suspension', 'radiation' ], exclusion: [ 'sanction', 'suspension', 'radiation' ],
		harcelement: [ 'violences' ], abus: [ 'violences' ], agression: [ 'violences' ], maltraitance: [ 'violences' ],
		age: [ 'ans' ],
		ag: [ 'assemblee generale' ], cd: [ 'comite directeur' ], cio: [ 'comite international olympique' ],
		cnosf: [ 'comite national olympique' ], cdt: [ 'comite departemental' ],
		para: [ 'paralympique', 'handicap' ], handi: [ 'paralympique', 'handicap' ],
		parataekwondo: [ 'paralympique', 'handicap', 'para' ], handisport: [ 'paralympique', 'handicap', 'para' ]
	};
	var VOISINS = null; // Construit au premier usage, une fois racine() définie : clé = racine du mot tapé.
	function voisins( m ) {
		if ( ! VOISINS ) {
			VOISINS = {};
			Object.keys( VOISINS_BRUTS ).forEach( function ( k ) {
				var r = racine( k );
				VOISINS[ r ] = ( VOISINS[ r ] || [] ).concat( VOISINS_BRUTS[ k ] );
			} );
		}
		return VOISINS[ m ] || [];
	}

	// Sigles à points (« D.A.C. », « C.Q.P. M.A.M. », « D.E.J.E.P.S. ») : écrits ainsi dans les quiz FFTDA,
	// ils devenaient des lettres isolées et « DAC » ne trouvait rien (retour du 18/11/2026).
	// Sans « lookbehind » (absent des anciens Safari) : le caractère qui précède est capturé et rendu tel quel.
	var SIGLE = /(^|[^A-Za-z])([A-Za-z](?:\.[A-Za-z])+\.?)(?![A-Za-z])/g;

	function normaliser( s ) {
		return String( s ).replace( SIGLE, function ( _, avant, sigle ) { return avant + sigle.replace( /\./g, '' ); } ).toLowerCase()
			.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' )
			.replace( /œ/g, 'oe' ).replace( /æ/g, 'ae' )
			.replace( /[’'`]/g, ' ' )
			.replace( /[^a-z0-9]+/g, ' ' )
			.replace( /\btae (geug|geuk|guk|gueug)\b/g, 'taegeuk' ) // « Tae Geug » écrit en deux mots dans certains quiz
			.trim();
	}

	// Racine légère : pluriels et quelques terminaisons courantes.
	function racine( m ) {
		m = SYNONYMES[ m ] || m;
		if ( /^\d+$/.test( m ) ) { return m; }
		if ( m.length > 4 ) { m = m.replace( /(aux)$/, 'al' ).replace( /([^s])s$/, '$1' ).replace( /x$/, '' ); }
		if ( m.length > 5 ) { m = m.replace( /(ement|ements)$/, '' ).replace( /(ee|es|e)$/, '' ); }
		return SYNONYMES[ m ] || m;
	}

	function mots( s, garderVides ) {
		return normaliser( s ).split( ' ' ).filter( function ( m ) {
			return m && ( garderVides || ! VIDES[ m ] );
		} ).map( racine );
	}

	function levenshtein1( a, b ) { // distance <= 1 ?
		if ( Math.abs( a.length - b.length ) > 1 ) { return false; }
		var i = 0, j = 0, diff = 0;
		while ( i < a.length && j < b.length ) {
			if ( a[ i ] === b[ j ] ) { i++; j++; continue; }
			if ( ++diff > 1 ) { return false; }
			if ( a.length > b.length ) { i++; } else if ( b.length > a.length ) { j++; } else { i++; j++; }
		}
		return diff + ( a.length - i ) + ( b.length - j ) <= 1;
	}

	// Compléments du club pour certaines questions (data/qcm-dan.js est régénéré depuis les PDF FFTDA : ne rien y écrire).
	// « mots » : mots-clés cachés qui font trouver la question ; « note » : encadré « À retenir » sous la question.
	// 18/11/2026 : la création de la FFTDA est demandée à l'examen ; les quiz officiels ont deux questions, deux dates.
	var NOTE_FFTDA = 'Deux dates officielles, chacune avec sa question dans les quiz FFTDA : le 14 octobre 1994, la FFTDA est fondée ' +
		'(statuts déposés à la Préfecture de Police de Paris, article 1er des statuts) ; le 1er septembre 1995, le CNT se transforme en FFTDA ' +
		'(historique fédéral). Aux annales 2e Dan 2022/2023, « Quelle est la date de création de la FFTDA ? » est rangée dans l\'historique : ' +
		'réponse attendue, le 1er septembre 1995. Seul un énoncé qui cite les statuts appelle le 14 octobre 1994.';
	var COMPLEMENTS = {
		'quiz_historique_federal_fftda#10': { mots: 'création fondation naissance date FFTDA fédération', note: NOTE_FFTDA },
		'quiz_statuts_fftda#1': { mots: 'création naissance date', note: NOTE_FFTDA },
		// « laïcité et valeurs républicaines » (recherche sans résultat 30/11/2026) : ces mots étaient dans deux thèmes
		// séparés (guide Laïcité d'un côté, Contrat d'engagement républicain de l'autre) ; aucune question ne les réunissait.
		'quiz_laicite_2025_copie#7': { mots: 'valeurs républicaines république neutralité principes de la République' }
	};

	// Questions du club (18/11/2026) : posées aux annales FFTDA 2e Dan 2022/2023 (« QCM 2e Dan MAJ sept 2023 », énoncés sans réponses)
	// mais absentes des 32 quiz officiels. Réponses vérifiées sur fftda.fr (Historique fédéral) ou auprès de World Taekwondo.
	// Même forme que data/qcm-dan.js : [ n°, question, réponses, index de la bonne, source ] ; thème ajouté à la fin (les n° des autres ne bougent pas).
	var THEME_CLUB = {
		id: 'club_annales', nom: 'Connaissances complémentaires (non officiel)', titre: 'Questions des annales absentes des quiz officiels',
		// Non officiel (choix de l'utilisateur, 18/11/2026) : jamais dans un examen blanc, ni tiré au sort, ni sélectionnable.
		officiel: false,
		source: 'Annales FFTDA 1er et 2e Dan 2022/2023 et sujets de vie associative relevés via les recherches des candidats ; réponses : fftda.fr — Historique fédéral (https://www.fftda.fr/fr/99-historique-federal.html), règlements de compétition (https://www.fftda.fr/fr/16-reglement-inscription-derogation.html) et formations.fftda.fr', pdf: ''
	};
	var QUESTIONS_CLUB = [
		[ 1, 'Quelle est la date de création de la FFTDA ?',
			[ 'Le 8 octobre 1994', 'Le 1er septembre 1995', 'Le 21 juin 1996', 'Le 28 mai 1973' ], 1,
			'fftda.fr/fr/99 – 1995 (annales 2e Dan, n° 2)' ],
		[ 2, 'Combien de présidents la FFTDA a-t-elle élus depuis 1996, d\'après l\'historique fédéral ?',
			[ '3', '4 : Paul Viscogliosi, Roger Piarulli, Denis Odjo et Hassane Sadok', '5', '6' ], 1,
			'fftda.fr/fr/99 – 1996 à 2020 (annales 2e Dan, n° 1), liste vue le 18/11/2026' ],
		[ 3, 'Qui est le premier Français à remporter un titre de Champion du Monde, en 1993 à New York ?',
			[ 'Pascal Gentil', 'Mikaël Meloul', 'Myriam Baverel', 'Gwladys Épangue' ], 1,
			'fftda.fr/fr/99 – 1993, catégorie mi-lourds (annales 2e Dan, n° 4)' ],
		[ 4, 'À quelle date précise la Fédération Mondiale de Taekwondo (WTF, aujourd\'hui World Taekwondo) a-t-elle été créée ?',
			[ 'Le 28 mai 1973', 'Le 8 octobre 1973', 'Le 28 mai 1980', 'Le 1er septembre 1972' ], 0,
			'World Taekwondo, publication des 40 ans (2013) ; fftda.fr/fr/99 donne l\'année 1973 (annales 2e Dan, n° 5)' ],
		[ 5, 'En quelle année a eu lieu la première démonstration de Taekwondo en France ?',
			[ '1969', '1968', '1973', '1984' ], 1,
			'fftda.fr/fr/99 – 1968, Coupe de France de Karaté à Fontainebleau (annales 2e Dan, n° 6)' ],
		// Arbitrage (ajout du 18/11/2026) : annales 1er et 2e Dan 2022/2023, partie arbitrage. Réponses lues dans les textes FFTDA
		// de fftda.fr → Compétition → Règlement / Inscription / Dérogation (sources datées : à revoir à chaque nouvelle version).
		[ 6, 'Sur quelle base est défini le nombre de qualifiés de chaque Ligue aux championnats de France combat (cadets, juniors, seniors) ?',
			[ 'Les résultats de la Ligue au championnat de France précédent', 'Le nombre de licenciés de la Ligue la saison précédente',
				'Le nombre de clubs affiliés dans la Ligue', 'Un quota fixe de 3 qualifiés par catégorie pour toutes les Ligues' ], 1,
			'Réglementation des compétitions FFTDA, version du 30/09/2025, art. 2.5.2.1 (annales, arbitrage n° 2)' ],
		[ 7, 'Quels sont les points valides en combat pour les catégories cadets, juniors et seniors ?',
			[ 'Poing au plastron 1 ; pied au plastron 2 ; pied retourné au plastron 4 ; pied à la tête 3 ; pied retourné à la tête 5 ; 1 point à l\'adversaire par Gam-jeom',
				'Poing au plastron 1 ; pied au plastron 1 ; pied à la tête 2 ; tout coup retourné 3',
				'Poing au plastron 2 ; pied au plastron 3 ; pied à la tête 4 ; pied retourné à la tête 6',
				'Plastron uniquement : poing 1, pied 2, pied retourné 4 ; la tête ne marque pas' ], 0,
			'Règles d\'arbitrage des compétitions combats FFTDA, CD octobre 2022, art. 12.3 (annales, arbitrage n° 3)' ],
		[ 8, 'Quelle est la forme des aires de compétition utilisées officiellement en combat (kyorugi) et en poomsae ?',
			[ 'Combat : rond de 8 m de diamètre ; poomsae : carré de 8 m × 8 m',
				'Combat : aire de combat carrée de 8 m × 8 m ou octogonale (environ 8 m) ; poomsae : carré de 10 m × 10 m (12 m × 12 m par équipes)',
				'Combat et poomsae : carré de 12 m × 12 m', 'Combat : octogone de 10 m ; poomsae : rectangle de 10 m × 8 m' ], 1,
			'Règles d\'arbitrage combats FFTDA 2022, art. 3.1 ; Règlement compétitions poomsae FFTDA, sept. 2025 (annales, arbitrage n° 4)' ],
		[ 9, 'En compétition combat juniors et seniors, quelles sont les zones de point autorisées ?',
			[ 'Le plastron uniquement, au poing et au pied',
				'Le tronc protégé par le plastron (poing et pied) et la tête au-dessus du cou (pied seulement)',
				'Le tronc, la tête et les cuisses',
				'La tête uniquement au pied et le dos au poing' ], 1,
			'Règles d\'arbitrage combats FFTDA 2022, art. 11.2 et 12.1 (annales, arbitrage n° 6)' ],
		[ 10, 'Lors de la pesée générale d\'une compétition combat seniors, combien de fois un compétiteur peut-il se peser ?',
			[ 'Une seule fois, sans aucun rattrapage', 'Autant de fois qu\'il le souhaite pendant deux heures',
				'Une fois ; s\'il n\'a pas le poids, une nouvelle pesée est possible dans le temps de pesée accordé', 'Trois fois au maximum' ], 2,
			'Règles d\'arbitrage combats FFTDA 2022, art. 9.4 (annales, arbitrage n° 7)' ],
		[ 11, 'Combien y a-t-il de catégories de poids en compétition kyorugi individuel juniors masculins ?',
			[ '8', '4', '10', '12' ], 2,
			'Catégories d\'âge et de poids combat FFTDA, saison 2026/2027 (annales, arbitrage n° 10)' ],
		[ 12, 'Combien y a-t-il de catégories de poids en compétition kyorugi individuel seniors féminines ?',
			[ '10', '8', '6', '5' ], 1,
			'Catégories d\'âge et de poids combat FFTDA, saison 2026/2027 (annales, arbitrage n° 11)' ],
		[ 13, 'En combat avec le système de pointage électronique (P.S.S.), par quoi sont validés les coups de pied et les coups de poing au plastron ?',
			[ 'Les deux par le plastron électronique', 'Les deux par les juges',
				'Le coup de pied par le plastron électronique (PSS) ; le coup de poing par les juges, avec leurs boîtiers de pointage',
				'Les deux par l\'arbitre central' ], 2,
			'Règles d\'arbitrage combats FFTDA 2022, art. 12.2.3 et 13.1 (annales, arbitrage n° 13)' ],
		[ 14, 'En compétition kyorugi, quand le coach peut-il demander un recours vidéo ?',
			[ 'À tout moment, pour contester n\'importe quel point',
				'Dans des cas précis (pénalité contre son combattant, coup de pied à la tête non compté, points additionnels, erreur de temps…), jamais pour un coup au plastron compté par le PSS',
				'Uniquement à la fin de chaque round', 'Seulement pour contester un point au plastron enregistré par le PSS' ], 1,
			'Règles d\'arbitrage combats FFTDA 2022, art. 21.1 et 21.2 (annales, arbitrage n° 14)' ],
		[ 15, 'Quelles sont les conséquences d\'un Gam-jeom (avertissement) pour un combattant cadet, junior ou senior ?',
			[ 'Un point est retiré à son propre score ; 3 Gam-jeom entraînent la disqualification',
				'Un point est donné à l\'adversaire ; 5 Gam-jeom dans un round font perdre ce round (meilleur des 3 rounds), 10 Gam-jeom font perdre le match',
				'Aucun point ; c\'est un simple rappel à l\'ordre', 'Deux points sont donnés à l\'adversaire ; 4 Gam-jeom font perdre le match' ], 1,
			'Règles d\'arbitrage combats FFTDA 2022, art. 14.3, 14.7 et 14.7.1 (annales, arbitrage n° 15)' ],
		// Vie associative (ajout du 30/11/2026) : sujets vus par des candidats sur l'examen blanc IzziDan et cherchés sans succès
		// dans l'outil (journal « recherches sans résultat »). Réponses vérifiées sur fftda.fr et formations.fftda.fr.
		[ 16, 'Qu\'est-ce que la licence FFTDA et que garantit-elle au pratiquant ?',
			[ 'Un simple reçu du paiement de la cotisation au club',
				'Le titre fédéral, valable une saison sportive (1er septembre au 31 août), obligatoire pour pratiquer et incluant la garantie d\'assurance Responsabilité Civile',
				'Un diplôme de grade délivré après un examen', 'Une adhésion facultative réservée aux compétiteurs' ], 1,
			'fftda.fr — Pratiquer > Les indispensables pour pratiquer > La licence' ],
		[ 17, 'Dans une association de club de Taekwondo (loi 1901), quel est l\'organe souverain qui délibère et vote les décisions importantes (comptes, budget, élection du comité directeur) ?',
			[ 'Le bureau directeur, seul', 'L\'assemblée générale des membres',
				'Le président, qui décide seul', 'La Ligue régionale de rattachement' ], 1,
			'Loi du 1er juillet 1901 ; statuts types FFTDA (fftda.fr/fr/51 – Créer un club)' ],
		// N° 18 reformulée le 30/11/2026 (remarque de l'utilisateur) : « enseigner » prêtait à confusion, le D.A.C. sert à assister.
		[ 18, 'Quel est le premier diplôme fédéral permettant d\'être l\'enseignant principal (bénévole) d\'un club de Taekwondo ?',
			[ 'Le Diplôme d\'Assistant Club (D.A.C.)', 'Le Diplôme d\'Instructeur Fédéral (D.I.F.)',
				'Le Certificat de Qualification Professionnelle (C.Q.P. M.A.M.)', 'Le D.E.J.E.P.S.' ], 1,
			'formations.fftda.fr/fr/17 – D.I.F. (prérogatives) et /fr/16 – D.A.C.' ],
		// N° 19 (30/11/2026) : question vue par l'utilisateur sur l'examen blanc IzziDan. Durée absente des textes publics
		// de fftda.fr (pages /fr/104 et /fr/425, art. 8 et 9 du RI) ; « valable 8 ans » est annoncé par des clubs FFTDA.
		[ 19, 'Quelle est la durée de validité du passeport sportif FFTDA ?',
			[ 'Une saison sportive, du 1er septembre au 31 août', '4 ans', '8 ans', 'Toute la vie sportive du pratiquant, sans limite' ], 2,
			'Clubs FFTDA (p. ex. Kang Ho Taekwondo Ingré, obligations fédérales 2026/2027) ; non écrit sur fftda.fr au 30/11/2026' ]
	];
	var NOTES_CLUB = {
		'club_annales#1': NOTE_FFTDA,
		'club_annales#2': 'Liste de l\'historique fédéral au 18/11/2026. Denis Odjo, d\'abord président par intérim (4 juillet 2015), est élu le 18 décembre 2016. Vérifiez qu\'aucune élection n\'a eu lieu depuis.',
		'club_annales#6': 'Barème : moins de 1 000 licenciés, 1 qualifié par catégorie ; 1 000 à 1 999, 2 ; 2 000 à 2 999, 3 ; 3 000 à 4 499, 4 ; 4 500 à 6 999, 5 ; 7 000 à 9 999, 6 ; plus de 10 000, 8.',
		'club_annales#11': 'Juniors masculins : -45, -48, -51, -55, -59, -63, -68, -73, -78 et +78 kg. Il existe aussi 5 catégories « olympiques » juniors. Vérifiez la grille de la saison en cours.',
		'club_annales#12': 'Seniors féminines : -46, -49, -53, -57, -62, -67, -73 et +73 kg. Il existe aussi 4 catégories olympiques (-49, -57, -67, +67). Vérifiez la grille de la saison en cours.',
		'club_annales#14': 'Un recours par combat ; le coach le garde si sa demande est acceptée. Seule l\'action des 5 secondes avant la demande est revue.',
		'club_annales#5': 'Ne pas confondre : 1968, démonstration de l\'équipe coréenne à Fontainebleau ; 1969, le Taekwondo est introduit en France par Maître Lee Kwan Young.',
		'club_annales#16': 'La licence est individuelle et annuelle. Elle vaut assurance Responsabilité Civile ; les garanties individuelles complémentaires (SMACL) restent optionnelles et proposées par le club. À ne pas confondre avec le passeport sportif, qui suit le parcours sportif du licencié.',
		'club_annales#17': 'Vrai pour toute association loi 1901 : l\'assemblée générale est l\'organe souverain. Le comité directeur (ou bureau) administre entre deux AG, mais ne remplace pas l\'AG pour approuver les comptes ou élire les dirigeants.',
		'club_annales#18': 'Ne pas confondre. D.A.C. (dès 16 ans, ceinture rouge 3e keup, valable 2 saisons) : assister le professeur principal, le remplacer ponctuellement si majeur. D.I.F. (dès 18 ans, 1er Dan, diplôme permanent) : enseigner bénévolement comme enseignant principal, créer un club, délivrer les keups. C.Q.P. M.A.M. puis D.E.J.E.P.S. : enseigner contre rémunération. Si l\'énoncé parle d\'assister, c\'est le D.A.C. ; s\'il parle d\'enseigner ou d\'être responsable des cours, c\'est le D.I.F.',
		'club_annales#19': 'Ne pas confondre : la licence vaut une saison (1er septembre au 31 août) et se reprend chaque année ; le passeport (20 €, dès 6 ans) dure 8 ans et doit être validé chaque saison par la licence. Réponse donnée par les clubs : aucun texte public de la FFTDA ne l\'écrit à ce jour, à confirmer auprès de la Ligue.'
	};
	Object.keys( NOTES_CLUB ).forEach( function ( id ) { COMPLEMENTS[ id ] = { note: NOTES_CLUB[ id ] }; } );
	COMPLEMENTS[ 'club_annales#6' ].mots = 'quota quotas qualification'; // l'énoncé des annales parle de « quotas »
	// Mots-clés cachés (vie associative, 30/11/2026) : ce que les candidats ont tapé sans trouver.
	COMPLEMENTS[ 'club_annales#16' ].mots = 'caractériser caractéristiques rôle définition à quoi sert titre licence';
	COMPLEMENTS[ 'club_annales#17' ].mots = 'organe délibératif délibérant délibération décisionnaire décisionnel souverain pouvoir décision assemblée générale club association';
	COMPLEMENTS[ 'club_annales#18' ].mots = 'premier degré premier niveau enseigner enseignement enseignant association responsable cours bénévole diplôme instructeur';
	COMPLEMENTS[ 'club_annales#19' ].mots = 'durée validité valable combien de temps années expiration renouveler passeport sportif';

	// Épreuve B (08/12/2026) : examen blanc QCU IzziDan, 30 questions mises à disposition des candidats Dan ; le jour de l'examen,
	// ce sont ces questions qui tournent au QCU (épreuve B). Officielles : dans la recherche, les examens blancs et le choix des thèmes.
	// Énoncés et propositions recopiés MOT POUR MOT depuis les captures de l'utilisateur (pas de reformulation : les candidats
	// dès 14 ans doivent retrouver l'énoncé de l'examen). Seule la bonne réponse est choisie par nous, appuyée sur les quiz FFTDA.
	// Ajouté APRÈS le thème du club, pour ne pas décaler les numéros de thème déjà enregistrés dans les navigateurs.
	// N° 1 : pas de capture. N° 22 et 25 : proposition D coupée sur la capture (texte à compléter).
	var THEME_IZZI = {
		id: 'izzidan_epreuve_b', nom: 'Épreuve B — examen blanc QCU IzziDan', titre: 'Questions de l’examen blanc QCU IzziDan (épreuve B)',
		source: 'Examen blanc QCU IzziDan (épreuve B de l’examen Dan), captures du 08/12/2026 ; bonnes réponses : quiz officiels FFTDA', pdf: '',
		// Recherche (08/12/2026, demande de l'utilisateur) : ces questions passent devant les autres qui trouvent autant de mots.
		prioritaire: true
	};
	var SRC_IZZI = 'Examen blanc QCU IzziDan (épreuve B), n° ';
	var QUESTIONS_IZZI = [
		// Arbitrage (n° 2 à 15) : toutes présentes dans le quiz officiel « Arbitres et juges ».
		[ 2, 'Sur quoi repose la crédibilité des arbitres FFTDA ?',
			[ 'Expérience, âge et grade sportif', 'Compétence, exemplarité, respect, rectitude et politesse (code moral)',
				'Certification internationale et condition physique', 'Nombre de compétitions arbitrées' ], 1, '2 ; quiz Arbitres et juges FFTDA n° 1' ],
		[ 3, 'Quel organisme organise l’examen de l’Arbitre International ?',
			[ 'La CNA de la FFTDA', 'La Fédération Mondiale de TKD (W.T)', 'Le C.I.O.', 'La Fédération Européenne (WTE)' ], 1, '3 ; quiz Arbitres et juges FFTDA n° 19' ],
		[ 4, 'Grade min. pour l’Arbitre National 2e Degré (AN2) ?',
			[ '1er Keup', '1er Dan', '2e Dan', '3e Dan' ], 1, '4 ; quiz Arbitres et juges FFTDA n° 14' ],
		[ 5, 'Les JAL diplômés peuvent être convoqués par la Fédération en :',
			[ 'Compétitions nationales seniors', 'Compétitions nationales benjamins, minimes et cadets', 'Compétitions internationales', 'Compétitions de ligue uniquement' ], 1,
			'5 ; quiz Arbitres et juges FFTDA n° 5' ],
		[ 6, 'Épreuve supplémentaire à l’examen JAN par rapport au JAL / AdL ?',
			[ 'Soutenance de dossier', 'Test de condition physique', 'Examen oral en anglais', 'Recours vidéo' ], 1, '6 ; quiz Arbitres et juges FFTDA n° 10' ],
		[ 7, 'Grade min. pour l’Arbitre National 3e Degré (AN3) ?',
			[ '3e Keup', '1er Keup', '1er Dan', '2e Dan' ], 1, '7 ; quiz Arbitres et juges FFTDA n° 12' ],
		[ 8, 'Que se passe-t-il automatiquement quand un JAN atteint 18 ans ?',
			[ 'Il repasse l’examen AdL', 'Il est promu AN3 sous réserve des conditions du titre', 'Il perd son titre de JAN', 'Il obtient automatiquement l’AN2' ], 1,
			'8 ; quiz Arbitres et juges FFTDA n° 11' ],
		[ 9, 'Âge minimum pour le titre de Juge de Ligue Poumsé ?',
			[ '16 ans', '17 ans', '18 ans', '21 ans' ], 2, '9 ; quiz Arbitres et juges FFTDA n° 25' ],
		[ 10, 'Grade min. pour devenir Arbitre de Ligue (AdL) ?',
			[ '6e Keup', '4e Keup', '3e Keup', '1er Keup' ], 1, '10 ; quiz Arbitres et juges FFTDA n° 6' ],
		[ 11, 'Grade min. pour devenir Jeune Arbitre de Ligue (JAL) ?',
			[ '3e Keup', '4e Keup', '6e Keup', '1er Dan' ], 2, '11 ; quiz Arbitres et juges FFTDA n° 3' ],
		[ 12, 'Âge minimum pour le titre de Jeune Arbitre de Ligue (JAL) ?',
			[ '10 ans', '12 ans', '14 ans', '16 ans' ], 1, '12 ; quiz Arbitres et juges FFTDA n° 4' ],
		[ 13, 'Pour AN1 : l’examen QCM et mise en situation sont réalisés en :',
			[ 'Anglais', 'Français', 'Coréen', 'Langue du candidat' ], 0, '13 ; quiz Arbitres et juges FFTDA n° 16' ],
		[ 14, 'Grade min. pour le titre de Jeune Arbitre National (JAN) ?',
			[ '6e Keup', '4e Keup', '3e Keup', '1er Dan' ], 2, '14 ; quiz Arbitres et juges FFTDA n° 9' ],
		[ 15, 'Grade min. pour devenir Jeune Juge Poumsé ?',
			[ '4e Keup', '3e Keup', '1er Keup', '1er Dan' ], 1, '15 ; quiz Arbitres et juges FFTDA n° 21' ],
		// Théorie (n° 16 à 30).
		[ 16, 'Quel organisme délivre les grades « ceinture noire » en France ?',
			[ 'La F.F.T.D.A.', 'La C.S.D.G.E.', 'Le Ministère des Sports', 'Le Kukkiwon' ], 1, '16 ; quiz CSDGE FFTDA n° 1' ],
		[ 17, 'Indiquer la date de création de la F.F.T.D.A.',
			[ '8 octobre 1994', '30 juin 1995', '1er septembre 1995', '6 octobre 1995' ], 2, '17 ; quiz Historique fédéral FFTDA n° 10' ],
		[ 18, 'Identifier les dates de validité de la licence sportive fédérale.',
			[ 'Du 1er septembre au 31 août', 'Du 1er janvier au 31 décembre', 'Du 1er septembre au 30 juin', 'Du 1er septembre au 31 décembre' ], 0,
			'18 ; quiz Licence FFTDA n° 1' ],
		[ 19, 'Caractériser la licence.',
			[ 'Obligatoire, possible d’en avoir plusieurs selon les clubs', 'Contrat entre le licencié et la fédération du 1er sept. au 31 août',
				'Permet de changer de club comme on veut', 'Délivrée par la fédération à vie' ], 1, '19 ; quiz Licence FFTDA n° 1' ],
		[ 20, 'Tout club de TKD / DA s’organise sous la forme d’une association régie par :',
			[ 'La loi du 9 avril 1908', 'La loi du 1er juillet 1901', 'La loi du 9 décembre 1905', 'La loi du 16 juillet 1984' ], 1,
			'20 ; quiz Créer un club FFTDA n° 1' ],
		[ 21, 'Nommer le responsable et représentant légal d’un club.',
			[ 'Le/la trésorier(ière)', 'L’enseignant(e)', 'Le/la président(e)', 'Le/la secrétaire' ], 2, '21 ; loi du 1er juillet 1901, statuts types FFTDA' ],
		[ 22, 'Propositions exactes concernant l’enseignant d’une asso. affiliée FFTDA.',
			[ 'Doit être licencié dans le club où il enseigne', 'Peut ne pas être licencié dans le club où il enseigne avoir une carte pro si rémunération',
				'Peut être membre du bureau directeur du club', '(proposition D coupée sur la capture)' ], 1,
			'22 ; quiz Créer un club FFTDA n° 16 et 17, Carte professionnelle FFTDA' ],
		[ 23, 'Indiquer le(s) rôle(s) de la licence.',
			[ 'Assurer le titulaire et permettre de participer aux actions de la FFTDA', 'S’affilier',
				'Assurance individuelle pour les tuteurs légaux', 'Obtenir un passeport sportif' ], 0, '23 ; quiz Licence FFTDA' ],
		[ 24, 'Nommer des disciplines associées de la FFTDA.',
			[ 'Seul l’hapkido est une DA', 'Poumsé', 'Hapkido - Tang Soo Do - Soo Bahk Do', 'Body TKD' ], 2, '24 ; quiz Historique fédéral FFTDA n° 20' ],
		[ 25, 'Quels objectifs doivent respecter les éducateurs (bonnes conduites fédérales) ?',
			[ 'Préserver l’intégrité des président(e)s', 'Préserver l’intégrité morale et Physique des pratiquants',
				'Intervenir dans la vie privée des pratiquants', 'Ce n’est ni leur rôle ni leur… (fin coupée sur la capture)' ], 1,
			'25 ; Contrat d’engagement républicain FFTDA' ],
		[ 26, 'Quel est le 1er niveau de formation proposé par la FFTDA pour enseigner ?',
			[ 'Le P.S.C.', 'Les Q.F. (qualifications fédérales)', 'Le D.A.C.', 'Le D.I.F.' ], 2, '26 ; quiz Filière de formation FFTDA n° 4 à 9' ],
		[ 27, 'Quels concepts garantit la laïcité et les valeurs républicaines ?',
			[ 'L’égalité dans le club', 'La liberté dans le club', 'L’égalité, la liberté et la fraternité dans la société française', 'La fraternité dans le club' ], 2,
			'27 ; quiz Laïcité FFTDA, devise de la République' ],
		[ 28, 'Caractériser l’assemblée générale d’un club.',
			[ 'L’enseignant décide seul des orientations du club', 'Organe délibératif annuel composé des membres de l’association',
				'C’est la fête de fin de saison du club', 'Réunion mensuelle obligatoire' ], 1, '28 ; loi du 1er juillet 1901, quiz Créer un club FFTDA' ],
		[ 29, 'Indiquer les droits liés à l’affiliation des clubs.',
			[ 'Participer aux compétitions, stages, formations de la FFTDA', 'Bénéficier de garanties en Responsabilité Pénale',
				'Obtenir des locaux pour les entraînements', 'Recevoir des subventions de la fédération' ], 0, '29 ; fftda.fr — Affilier son club' ],
		[ 30, 'Caractériser le passeport sportif.',
			[ 'Document uniquement pour les compétiteurs', 'Document non obligatoire pour la pratique',
				'Valable 8 saisons sportives, retrace le parcours sportif du licencié', 'Document uniquement pour les mineurs' ], 2,
			'30 ; quiz Passeport sportif FFTDA (parcours sportif)' ]
	].map( function ( q ) { q[ 4 ] = SRC_IZZI + q[ 4 ]; return q; } );
	// Mots cachés : abréviations des énoncés IzziDan (« Grade min. », « asso. », « DA », « TKD ») et mots que les candidats tapent.
	var MOTS_IZZI = {
		2: 'arbitre arbitrage code moral', 3: 'arbitre international examen', 4: 'minimum requis arbitre national AN2 deuxième degré',
		5: 'jeune arbitre de ligue convocation convoqués', 6: 'jeune arbitre national examen épreuve', 7: 'minimum requis arbitre national AN3 troisième degré',
		8: 'jeune arbitre national majorité majeur', 9: 'juge poomsae âge', 10: 'minimum requis arbitre de ligue', 11: 'minimum requis jeune arbitre de ligue',
		12: 'jeune arbitre âge', 13: 'arbitre national premier degré AN1 langue anglaise', 14: 'minimum requis jeune arbitre national', 15: 'minimum requis juge poomsae',
		16: 'grade dan délivre délivrance commission spécialisée dans grades équivalents CSDGE FFTDA', 17: 'création fondation naissance date FFTDA fédération',
		18: 'durée validité saison licence', 19: 'licence caractéristiques définition contrat', 20: 'association loi 1901 taekwondo disciplines associées',
		21: 'président représentant légal responsable association', 22: 'enseignant association bureau directeur licencié carte professionnelle rémunération',
		23: 'licence rôle assurance', 24: 'disciplines associées DA hapkido tang soo do soo bahk do', 25: 'éducateurs objectifs intégrité morale physique pratiquants bonnes conduites',
		26: 'premier niveau formation enseigner diplôme assistant club DAC', 27: 'laïcité valeurs républicaines liberté égalité fraternité devise',
		28: 'assemblée générale organe délibératif association', 29: 'affiliation club droits', 30: 'passeport sportif durée validité 8 saisons'
	};
	var NOTES_IZZI = {
		16: 'En France, le seul organisme habilité à délivrer un dan est la Commission Spécialisée des Dan et Grades Équivalents (CSDGE) de la FFTDA (quiz CSDGE n° 1).',
		17: NOTE_FFTDA,
		22: 'Un enseignant n’est licencié que dans un seul club, même s’il entraîne dans plusieurs ; il ne peut pas faire partie du bureau directeur ; rémunéré, il doit avoir une carte professionnelle (quiz Créer un club et Carte professionnelle).',
		26: 'Premier diplôme pour enseigner : le D.A.C. (Diplôme d’Assistant Club, dès 16 ans et 3e keup), pour assister le professeur. Le D.I.F. vient ensuite (enseignant principal bénévole).'
	};
	Object.keys( MOTS_IZZI ).forEach( function ( n ) {
		COMPLEMENTS[ 'izzidan_epreuve_b#' + n ] = { mots: MOTS_IZZI[ n ], note: NOTES_IZZI[ n ] || '' };
	} );

	// Ajoute le thème et les questions du club aux données FFTDA (une seule fois).
	function ajouterClub( donnees ) {
		if ( donnees.clubAjoute ) { return donnees; }
		var t = donnees.themes.length;
		donnees.themes.push( THEME_CLUB );
		QUESTIONS_CLUB.forEach( function ( q ) { donnees.questions.push( [ t ].concat( q ) ); } );
		donnees.themes.push( THEME_IZZI );
		QUESTIONS_IZZI.forEach( function ( q ) { donnees.questions.push( [ t + 1 ].concat( q ) ); } );
		donnees.clubAjoute = true;
		return donnees;
	}

	function Moteur( donnees ) {
		var self = this;
		this.themes = donnees.themes;
		this.questions = donnees.questions.map( function ( a, i ) {
			var th = donnees.themes[ a[ 0 ] ];
			return { i: i, t: a[ 0 ], n: a[ 1 ], q: a[ 2 ], r: a[ 3 ], ok: a[ 4 ], src: a[ 5 ], id: th.id + '#' + a[ 1 ], off: th.officiel !== false, prio: th.prioritaire === true };
		} );
		// Questions officielles FFTDA seules : celles des examens blancs.
		this.officielles = this.questions.filter( function ( q ) { return q.off; } );
		this.parId = {};
		this.questions.forEach( function ( q ) { self.parId[ q.id ] = q; } );

		// Index inversé : mot -> { question: poids max }.
		// Poids : question 4, bonne réponse 3, autres réponses 1, source et thème 1 (énoncé passé à 4 le 18/11/2026 :
		// à égalité, la question qui parle du sujet passe devant celle qui ne le cite que dans une réponse).
		this.index = {};
		this.questions.forEach( function ( q ) {
			var champs = [ [ q.q, 4 ], [ q.r[ q.ok ], 3 ], [ q.src + ' ' + self.themes[ q.t ].nom, 1 ] ];
			var plus = COMPLEMENTS[ q.id ];
			if ( plus ) { q.note = plus.note || ''; if ( plus.mots ) { champs.push( [ plus.mots, 4 ] ); } }
			q.r.forEach( function ( r, k ) { if ( k !== q.ok ) { champs.push( [ r, 1 ] ); } } );
			q.texte = normaliser( [ q.q ].concat( q.r, [ q.src ] ).join( ' ' ) );
			champs.forEach( function ( c ) {
				mots( c[ 0 ], true ).forEach( function ( m ) {
					var p = self.index[ m ] || ( self.index[ m ] = {} );
					if ( ! p[ q.i ] || p[ q.i ] < c[ 1 ] ) { p[ q.i ] = c[ 1 ]; }
				} );
			} );
		} );
		this.vocabulaire = Object.keys( this.index );
	}

	// Mots de l'index qui correspondent à un mot cherché : identique, préfixe (3 lettres et plus), ou une faute de frappe (5 lettres et plus).
	Moteur.prototype.variantes = function ( m ) {
		if ( m.length < 4 ) { return this.index[ m ] ? [ m ] : []; }
		return this.vocabulaire.filter( function ( v ) {
			if ( v === m ) { return true; }
			if ( m.length >= 4 && v.indexOf( m ) === 0 ) { return true; }
			return m.length >= 5 && levenshtein1( m, v );
		} );
	};

	/**
	 * Recherche.
	 * opts.mode : 'tous' (tous les mots), 'un' (au moins un mot) ; une question collée
	 * (5 mots utiles ou plus) est classée par pertinence. Les "guillemets" imposent une expression exacte.
	 * opts.theme : index de thème ou -1.
	 */
	Moteur.prototype.chercher = function ( texte, opts ) {
		var self = this, expressions = [], reste, termes, scores = {}, trouves = {}, surligner = {};
		opts = opts || {};
		reste = String( texte ).replace( /"([^"]+)"/g, function ( _, e ) { expressions.push( normaliser( e ) ); return ' '; } );
		termes = mots( reste, false );
		if ( ! termes.length ) { termes = mots( reste, true ); }
		// Dédoublonne.
		termes = termes.filter( function ( m, k ) { return termes.indexOf( m ) === k; } );

		var candidats = this.questions.filter( function ( q ) {
			if ( opts.theme >= 0 && q.t !== opts.theme ) { return false; }
			return expressions.every( function ( e ) { return e && q.texte.indexOf( e ) !== -1; } );
		} );
		var ok = {};
		candidats.forEach( function ( q ) { ok[ q.i ] = true; scores[ q.i ] = 0; trouves[ q.i ] = 0; } );

		if ( ! termes.length ) {
			return { liste: candidats, termes: [], expressions: expressions, surligner: surligner, phrase: false };
		}

		termes.forEach( function ( m ) {
			var vu = {};
			self.variantes( m ).forEach( function ( v ) {
				surligner[ v ] = true;
				var p = self.index[ v ];
				Object.keys( p ).forEach( function ( i ) {
					if ( ! ok[ i ] ) { return; }
					var poids = p[ i ] * ( v === m ? 1 : 0.8 );
					if ( ! vu[ i ] || vu[ i ] < poids ) { vu[ i ] = poids; }
				} );
			} );
			// Niveau 2 : mots voisins (poids 0,6) ; une expression est cherchée dans le texte entier.
			voisins( m ).forEach( function ( v ) {
				if ( v.indexOf( ' ' ) !== -1 ) {
					candidats.forEach( function ( q ) {
						if ( q.texte.indexOf( v ) !== -1 && ( ! vu[ q.i ] || vu[ q.i ] < 1.8 ) ) { vu[ q.i ] = 1.8; }
					} );
					v.split( ' ' ).forEach( function ( w ) { surligner[ racine( w ) ] = true; } );
					return;
				}
				var r = racine( v ), p = self.index[ r ];
				if ( ! p ) { return; }
				surligner[ r ] = true;
				Object.keys( p ).forEach( function ( i ) {
					if ( ! ok[ i ] ) { return; }
					var poids = p[ i ] * 0.6;
					if ( ! vu[ i ] || vu[ i ] < poids ) { vu[ i ] = poids; }
				} );
			} );
			Object.keys( vu ).forEach( function ( i ) { scores[ i ] += vu[ i ]; trouves[ i ] += 1; } );
		} );

		var phrase = termes.length >= 5;
		var minimum = opts.mode === 'un' ? 1 : ( phrase ? Math.ceil( termes.length * 0.5 ) : termes.length );
		var liste = candidats.filter( function ( q ) { return trouves[ q.i ] >= minimum; } );
		// Niveau 3 : aucune question n'a tous les mots → les plus proches (au moins un mot), si l'appelant le demande.
		var repli = false;
		if ( ! liste.length && opts.repli && minimum > 1 ) {
			liste = candidats.filter( function ( q ) { return trouves[ q.i ] >= 1; } );
			repli = liste.length > 0;
		}
		// Question collée mot pour mot (18/11/2026) : elle passe en tête, devant les questions proches
		// (10 questions officielles sur 724 sortaient en 2e position, derrière une variante plus longue).
		var collee = normaliser( reste );
		function exacte( q ) {
			if ( ! q.qn ) { q.qn = normaliser( q.q ); }
			return collee.length > 8 && q.qn === collee ? 1 : 0;
		}
		// Questions IzziDan (épreuve B) en tête (08/12/2026), parmi celles qui trouvent le plus de mots cherchés :
		// une question IzziDan qui ne trouve qu'une partie des mots ne passe pas devant une question qui les trouve tous.
		var meilleur = 0;
		liste.forEach( function ( q ) { if ( trouves[ q.i ] > meilleur ) { meilleur = trouves[ q.i ]; } } );
		function devant( q ) { return q.prio && trouves[ q.i ] === meilleur ? 1 : 0; }
		liste.sort( function ( a, b ) {
			return ( exacte( b ) - exacte( a ) ) || ( devant( b ) - devant( a ) ) || ( trouves[ b.i ] - trouves[ a.i ] ) || ( scores[ b.i ] - scores[ a.i ] ) || ( a.i - b.i );
		} );
		if ( ( phrase || repli ) && liste.length > 15 ) { liste = liste.slice( 0, 15 ); }
		return { liste: liste, termes: termes, expressions: expressions, surligner: surligner, phrase: phrase, repli: repli };
	};

	// Texte HTML avec les mots trouvés surlignés.
	function surligne( texte, res ) {
		if ( ! res || ( ! Object.keys( res.surligner ).length && ! res.expressions.length ) ) { return echap( texte ); }
		var html = String( texte ).replace( /\p{L}(?:\.\p{L})+\.?(?!\p{L})|[\p{L}\p{N}]+|[^\p{L}\p{N}]+/gu, function ( morceau ) {
			if ( ! /[\p{L}\p{N}]/u.test( morceau ) ) { return echap( morceau ); }
			var n = normaliser( morceau ), r = racine( n );
			return ( res.surligner[ n ] || res.surligner[ r ] ) ? '<mark>' + echap( morceau ) + '</mark>' : echap( morceau );
		} );
		return html;
	}

	/* ------------------------------------------------------------------
	 * Affichage d'une question (recherche)
	 * ---------------------------------------------------------------- */

	function carteQuestion( moteur, q, res, options ) {
		options = options || {};
		var th = moteur.themes[ q.t ];
		var reponses = el( 'ol', { class: 'claira-qcm-reponses', type: 'A' } );
		q.r.forEach( function ( r, k ) {
			reponses.appendChild( el( 'li', {
				class: k === q.ok ? 'is-bonne' : '',
				html: '<span class="claira-qcm-lettre">' + LETTRES[ k ] + '</span> ' + surligne( r, res ) + ( k === q.ok ? ' <span class="claira-qcm-coche" aria-label="Bonne réponse">✔</span>' : '' )
			} ) );
		} );
		var tete = el( 'div', { class: 'claira-qcm-carte-tete' }, [
			options.selection && q.off ? el( 'label', { class: 'claira-qcm-choix', title: 'Ajouter à la sélection' }, [
				el( 'input', { type: 'checkbox', 'data-id': q.id, checked: options.selection.has( q.id ), onchange: function ( e ) { options.onSelect( q.id, e.target.checked ); } } )
			] ) : null,
			el( 'span', { class: 'claira-qcm-theme', text: th.nom + ' · n° ' + q.n } ),
			q.off ? null : el( 'span', { class: 'claira-qcm-non-officiel', text: 'Non officiel · hors examen blanc' } )
		] );
		return el( 'article', { class: 'claira-qcm-carte' + ( options.selection && options.selection.has( q.id ) ? ' is-choisie' : '' ) }, [
			tete,
			el( 'p', { class: 'claira-qcm-question', html: surligne( q.q, res ) } ),
			reponses,
			q.note ? el( 'p', { class: 'claira-qcm-note', text: '💡 À retenir : ' + q.note } ) : null,
			el( 'p', { class: 'claira-qcm-source' }, [
				'Source : ' + q.src + ( th.pdf ? ' — ' : '' ),
				th.pdf ? el( 'a', { href: th.pdf, target: '_blank', rel: 'noopener', text: 'quiz FFTDA (PDF)' } ) : null
			] )
		] );
	}

	function zoneRecherche( moteur, conteneur, options ) {
		options = options || {};
		var champ = el( 'input', { type: 'search', class: 'claira-qcm-champ', placeholder: 'Mot(s) clé(s) ou question complète…', 'aria-label': 'Rechercher dans les questions' } );
		var selectTheme = el( 'select', { class: 'claira-qcm-select', 'aria-label': 'Thème' }, [ el( 'option', { value: '-1', text: 'Tous les thèmes (' + moteur.questions.length + ' questions)' } ) ] );
		moteur.themes.forEach( function ( t, k ) {
			var nb = moteur.questions.filter( function ( q ) { return q.t === k; } ).length;
			selectTheme.appendChild( el( 'option', { value: String( k ), text: t.nom + ' (' + nb + ')' } ) );
		} );
		var modeTous = el( 'input', { type: 'radio', name: 'claira-qcm-mode-' + Math.random().toString( 36 ).slice( 2 ), value: 'tous', checked: true } );
		var modeUn = el( 'input', { type: 'radio', name: modeTous.name, value: 'un' } );
		var bouton = el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Afficher les résultats' } );
		// Croix d'effacement (retour du 18/11/2026) : vide le champ et les résultats, garde le clavier ouvert.
		var effacer = el( 'button', { type: 'button', class: 'claira-qcm-effacer', 'aria-label': 'Effacer la recherche', title: 'Effacer', text: '✕', hidden: true } );
		function majEffacer() { effacer.hidden = ! champ.value; }
		champ.addEventListener( 'input', majEffacer );
		effacer.addEventListener( 'click', function () {
			champ.value = '';
			majEffacer();
			info.textContent = '';
			resultats.innerHTML = '';
			dernier = null;
			if ( options.onResultats ) { options.onResultats( [] ); }
			champ.focus();
		} );
		var info = el( 'p', { class: 'claira-qcm-info', 'aria-live': 'polite' } );
		var resultats = el( 'div', { class: 'claira-qcm-resultats' } );
		var dernier = null;

		function lancer() {
			var texte = champ.value.trim(), theme = parseInt( selectTheme.value, 10 );
			if ( ! texte && theme < 0 ) {
				info.textContent = 'Saisissez un mot, ou choisissez un thème pour afficher toutes ses questions.';
				resultats.innerHTML = '';
				dernier = null;
				if ( options.onResultats ) { options.onResultats( [] ); }
				return;
			}
			var mode = modeUn.checked ? 'un' : 'tous';
			var res = moteur.chercher( texte, { mode: mode, theme: theme, repli: true } );
			dernier = res;
			afficher();
			// Recherche restée sans résultat (même rattrapée par le repli) : signalée (page du site seulement, voir noterSansResultat).
			if ( ( ! res.liste.length || res.repli ) && texte && options.surVide ) {
				options.surVide( texte, mode, theme >= 0 ? moteur.themes[ theme ].id : '' );
			}
		}

		function afficher() {
			if ( ! dernier ) { return; }
			var res = dernier;
			resultats.innerHTML = '';
			var n = res.liste.length;
			info.textContent = n === 0
				? 'Aucune question trouvée. Essayez un autre mot, moins de mots, ou « Au moins un mot ».'
				: res.repli
					? 'Aucune question ne contient tous vos mots ; voici ' + ( n > 1 ? 'les ' + n + ' plus proches.' : 'la plus proche.' )
					: n + ' question' + ( n > 1 ? 's' : '' ) + ( res.phrase ? ' (les plus proches de votre question, par pertinence)' : '' ) + '.';
			var max = Math.min( n, 200 );
			for ( var k = 0; k < max; k++ ) {
				resultats.appendChild( carteQuestion( moteur, res.liste[ k ], res, options ) );
			}
			if ( n > max ) { resultats.appendChild( el( 'p', { class: 'claira-qcm-info', text: ( n - max ) + ' autres résultats : précisez la recherche.' } ) ); }
			if ( options.onResultats ) { options.onResultats( res.liste ); }
		}

		bouton.addEventListener( 'click', lancer );
		champ.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); lancer(); } } );
		selectTheme.addEventListener( 'change', lancer );
		modeTous.addEventListener( 'change', lancer );
		modeUn.addEventListener( 'change', lancer );

		conteneur.appendChild( el( 'div', { class: 'claira-qcm-barre' }, [
			el( 'div', { class: 'claira-qcm-ligne' }, [ el( 'span', { class: 'claira-qcm-champ-zone' }, [ champ, effacer ] ), bouton ] ),
			el( 'div', { class: 'claira-qcm-ligne claira-qcm-options' }, [
				selectTheme,
				el( 'label', {}, [ modeTous, ' Tous les mots' ] ),
				el( 'label', {}, [ modeUn, ' Au moins un mot' ] ),
				el( 'span', { class: 'claira-qcm-aide', text: 'Astuce : "entre guillemets" pour une expression exacte.' } )
			] )
		] ) );
		conteneur.appendChild( info );
		conteneur.appendChild( resultats );
		return {
			rafraichir: afficher,
			champ: champ,
			chercher: function ( texte ) { champ.value = texte; majEffacer(); lancer(); }
		};
	}

	/* ------------------------------------------------------------------
	 * Examen (en ligne) : une question par écran, chronomètre, correction
	 * ---------------------------------------------------------------- */

	// Prépare des questions avec réponses mélangées : { q, ordre: [indices d'origine] }.
	function preparer( liste, melangerReponses ) {
		return liste.map( function ( q ) {
			return { q: q, ordre: melangerReponses ? melanger( [ 0, 1, 2, 3 ] ) : [ 0, 1, 2, 3 ] };
		} );
	}

	function lancerExamen( moteur, conteneur, items, minutes, titre, surFin ) {
		var reponses = new Array( items.length ).fill( -1 );
		var courant = 0, fin = Date.now() + minutes * 60000, minuteur = null, termine = false;
		conteneur.innerHTML = '';

		var chrono = el( 'span', { class: 'claira-qcm-chrono', role: 'timer' } );
		var compteur = el( 'span', { class: 'claira-qcm-compteur' } );
		var zone = el( 'div', { class: 'claira-qcm-ecran' } );
		var grille = el( 'div', { class: 'claira-qcm-grille', 'aria-label': 'Aller à la question' } );
		var prec = el( 'button', { type: 'button', class: 'claira-qcm-btn', text: '◀ Précédente' } );
		var suiv = el( 'button', { type: 'button', class: 'claira-qcm-btn', text: 'Suivante ▶' } );
		var rendre = el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Terminer et voir la correction' } );

		conteneur.appendChild( el( 'div', { class: 'claira-qcm-examen' }, [
			el( 'div', { class: 'claira-qcm-examen-tete' }, [ el( 'strong', { text: titre } ), compteur, chrono ] ),
			zone,
			el( 'div', { class: 'claira-qcm-nav' }, [ prec, suiv, rendre ] ),
			grille
		] ) );

		items.forEach( function ( _, k ) {
			grille.appendChild( el( 'button', { type: 'button', text: String( k + 1 ), onclick: function () { courant = k; montrer(); } } ) );
		} );

		function montrer() {
			var it = items[ courant ];
			zone.innerHTML = '';
			// Nouvelle question bien visible (retour du 18/11/2026) : sur téléphone, la réponse touchée
			// laissait son encadré rouge sur la proposition suivante au même endroit. Voir aussi le CSS.
			if ( document.activeElement && document.activeElement.blur ) { document.activeElement.blur(); }
			zone.classList.remove( 'is-nouvelle' );
			void zone.offsetWidth; // relance l'animation
			zone.classList.add( 'is-nouvelle' );
			compteur.textContent = 'Question ' + ( courant + 1 ) + ' / ' + items.length;
			zone.appendChild( el( 'p', { class: 'claira-qcm-question', text: it.q.q } ) );
			var liste = el( 'div', { class: 'claira-qcm-propositions', role: 'radiogroup' } );
			it.ordre.forEach( function ( orig, pos ) {
				liste.appendChild( el( 'button', {
					type: 'button', role: 'radio', 'aria-checked': reponses[ courant ] === orig ? 'true' : 'false',
					class: 'claira-qcm-proposition' + ( reponses[ courant ] === orig ? ' is-coche' : '' ),
					onclick: function () {
						reponses[ courant ] = orig;
						majGrille();
						if ( courant < items.length - 1 ) { courant++; }
						montrer();
					}
				}, [ el( 'span', { class: 'claira-qcm-lettre', text: LETTRES[ pos ] } ), ' ' + it.q.r[ orig ] ] ) );
			} );
			zone.appendChild( liste );
			prec.disabled = courant === 0;
			suiv.disabled = courant === items.length - 1;
			Array.prototype.forEach.call( grille.children, function ( b, k ) { b.classList.toggle( 'is-courante', k === courant ); } );
		}

		function majGrille() {
			Array.prototype.forEach.call( grille.children, function ( b, k ) { b.classList.toggle( 'is-repondue', reponses[ k ] !== -1 ); } );
		}

		function tic() {
			var reste = Math.max( 0, Math.round( ( fin - Date.now() ) / 1000 ) );
			chrono.textContent = '⏱ ' + Math.floor( reste / 60 ) + ':' + String( reste % 60 ).padStart( 2, '0' );
			chrono.classList.toggle( 'is-urgent', reste <= 60 );
			if ( reste === 0 ) { terminer( true ); }
		}

		function terminer( tempsEcoule ) {
			if ( termine ) { return; }
			var manque = reponses.filter( function ( r ) { return r === -1; } ).length;
			if ( ! tempsEcoule && manque && ! window.confirm( manque + ' question(s) sans réponse. Terminer quand même ?' ) ) { return; }
			termine = true;
			clearInterval( minuteur );
			afficherCorrection( moteur, conteneur, items, reponses, titre, tempsEcoule, Math.round( ( minutes * 60000 - Math.max( 0, fin - Date.now() ) ) / 1000 ), surFin );
		}

		prec.addEventListener( 'click', function () { if ( courant > 0 ) { courant--; montrer(); } } );
		suiv.addEventListener( 'click', function () { if ( courant < items.length - 1 ) { courant++; montrer(); } } );
		rendre.addEventListener( 'click', function () { terminer( false ); } );
		montrer();
		tic();
		minuteur = setInterval( tic, 1000 );
		conteneur.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	function afficherCorrection( moteur, conteneur, items, reponses, titre, tempsEcoule, secondes, surFin ) {
		var bons = items.filter( function ( it, k ) { return reponses[ k ] === it.q.ok; } ).length;
		var pct = Math.round( 100 * bons / items.length );
		conteneur.innerHTML = '';
		var bilan = el( 'div', { class: 'claira-qcm-bilan ' + ( pct >= 50 ? 'is-reussi' : 'is-echec' ) }, [
			el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + items.length } ),
			el( 'p', { text: pct + ' % de bonnes réponses' + ( tempsEcoule ? ' — temps écoulé' : ' — en ' + Math.floor( secondes / 60 ) + ' min ' + ( secondes % 60 ) + ' s' ) } )
		] );
		conteneur.appendChild( el( 'h3', { text: 'Correction : ' + titre } ) );
		conteneur.appendChild( bilan );

		var erreurs = el( 'div', { class: 'claira-qcm-resultats' } );
		items.forEach( function ( it, k ) {
			var q = it.q, juste = reponses[ k ] === q.ok;
			var liste = el( 'ol', { class: 'claira-qcm-reponses' } );
			it.ordre.forEach( function ( orig, pos ) {
				var cls = orig === q.ok ? 'is-bonne' : ( orig === reponses[ k ] ? 'is-fausse' : '' );
				liste.appendChild( el( 'li', { class: cls }, [ el( 'span', { class: 'claira-qcm-lettre', text: LETTRES[ pos ] } ), ' ' + q.r[ orig ] + ( orig === q.ok ? ' ✔' : ( orig === reponses[ k ] ? ' ✘ (votre réponse)' : '' ) ) ] ) );
			} );
			erreurs.appendChild( el( 'article', { class: 'claira-qcm-carte ' + ( juste ? 'is-juste' : 'is-erreur' ) }, [
				el( 'div', { class: 'claira-qcm-carte-tete' }, [
					el( 'span', { class: 'claira-qcm-theme', text: ( k + 1 ) + '. ' + moteur.themes[ q.t ].nom } ),
					el( 'span', { class: 'claira-qcm-verdict', text: juste ? 'Juste' : ( reponses[ k ] === -1 ? 'Sans réponse' : 'Faux' ) } )
				] ),
				el( 'p', { class: 'claira-qcm-question', text: q.q } ),
				liste,
				el( 'p', { class: 'claira-qcm-source', text: 'Source : ' + q.src } )
			] ) );
		} );

		var voirTout = el( 'label', { class: 'claira-qcm-filtre' }, [
			el( 'input', { type: 'checkbox', onchange: function ( e ) { erreurs.classList.toggle( 'is-erreurs-seules', ! e.target.checked ); } } ),
			' Afficher aussi les questions justes'
		] );
		erreurs.classList.add( 'is-erreurs-seules' );
		conteneur.appendChild( voirTout );
		conteneur.appendChild( erreurs );
		conteneur.appendChild( el( 'div', { class: 'claira-qcm-nav' }, [
			el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Nouvel essai', onclick: surFin } )
		] ) );
		if ( surFin.enregistrer ) { surFin.enregistrer( items, reponses ); }
		conteneur.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	/* ------------------------------------------------------------------
	 * Révision par thème (réponse immédiate)
	 * ---------------------------------------------------------------- */

	var CLE_RATEES = 'claira-qcm-ratees';

	function revision( moteur, conteneur ) {
		conteneur.innerHTML = '';
		var ratees = stockage.lire( CLE_RATEES, [] );
		var choix = el( 'select', { class: 'claira-qcm-select', 'aria-label': 'Thème à réviser' } );
		moteur.themes.forEach( function ( t, k ) { choix.appendChild( el( 'option', { value: String( k ), text: t.nom } ) ); } );
		var optRatees = el( 'option', { value: 'ratees', text: 'Mes questions ratées (' + ratees.length + ')' } );
		choix.appendChild( optRatees );
		var ordre = el( 'input', { type: 'checkbox', checked: true } );
		var zone = el( 'div', { class: 'claira-qcm-ecran' } );
		conteneur.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Choisissez un thème : chaque réponse est corrigée tout de suite. Les questions ratées sont gardées sur cet appareil pour les revoir.' } ) );
		conteneur.appendChild( el( 'div', { class: 'claira-qcm-ligne claira-qcm-options' }, [
			choix,
			el( 'label', {}, [ ordre, ' Ordre aléatoire' ] ),
			el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Commencer', onclick: commencer } )
		] ) );
		conteneur.appendChild( zone );

		var serie = [], k = 0, bons = 0;

		function commencer() {
			ratees = stockage.lire( CLE_RATEES, [] );
			var liste = choix.value === 'ratees'
				? ratees.map( function ( id ) { return moteur.parId[ id ]; } ).filter( Boolean )
				: moteur.questions.filter( function ( q ) { return q.t === parseInt( choix.value, 10 ); } );
			if ( ! liste.length ) { zone.innerHTML = ''; zone.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Aucune question à revoir pour le moment.' } ) ); return; }
			serie = preparer( ordre.checked ? melanger( liste ) : liste, true );
			k = 0; bons = 0;
			montrer();
		}

		function noter( id, juste ) {
			var t = stockage.lire( CLE_RATEES, [] ).filter( function ( x ) { return x !== id; } );
			if ( ! juste ) { t.push( id ); }
			stockage.ecrire( CLE_RATEES, t );
			optRatees.textContent = 'Mes questions ratées (' + t.length + ')';
		}

		function montrer() {
			zone.innerHTML = '';
			if ( k >= serie.length ) {
				zone.appendChild( el( 'div', { class: 'claira-qcm-bilan ' + ( bons * 2 >= serie.length ? 'is-reussi' : 'is-echec' ) }, [
					el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + serie.length } ),
					el( 'p', { text: 'Série terminée.' } )
				] ) );
				zone.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: 'Recommencer', onclick: commencer } ) );
				return;
			}
			var it = serie[ k ], q = it.q, repondu = false;
			zone.appendChild( el( 'p', { class: 'claira-qcm-compteur', text: 'Question ' + ( k + 1 ) + ' / ' + serie.length + ' · ' + bons + ' juste(s)' } ) );
			zone.appendChild( el( 'p', { class: 'claira-qcm-question', text: q.q } ) );
			var liste = el( 'div', { class: 'claira-qcm-propositions' } );
			var suite = el( 'div', { class: 'claira-qcm-nav' } );
			it.ordre.forEach( function ( orig, pos ) {
				liste.appendChild( el( 'button', {
					type: 'button', class: 'claira-qcm-proposition', 'data-orig': String( orig ),
					onclick: function () {
						if ( repondu ) { return; }
						repondu = true;
						var juste = orig === q.ok;
						if ( juste ) { bons++; }
						noter( q.id, juste );
						Array.prototype.forEach.call( liste.children, function ( b ) {
							var o = parseInt( b.getAttribute( 'data-orig' ), 10 );
							if ( o === q.ok ) { b.classList.add( 'is-bonne' ); }
							else if ( o === orig ) { b.classList.add( 'is-fausse' ); }
							b.disabled = true;
						} );
						suite.appendChild( el( 'p', { class: 'claira-qcm-source', text: ( juste ? '✔ Juste. ' : '✘ Faux. ' ) + 'Source : ' + q.src } ) );
						suite.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Question suivante ▶', onclick: function () { k++; montrer(); } } ) );
					}
				}, [ el( 'span', { class: 'claira-qcm-lettre', text: LETTRES[ pos ] } ), ' ' + q.r[ orig ] ] ) );
			} );
			zone.appendChild( liste );
			zone.appendChild( suite );
		}
	}

	/* ------------------------------------------------------------------
	 * Tableau de bord : sélection, tirage, impression, projection
	 * ---------------------------------------------------------------- */

	var CLE_SELECTION = 'claira-qcm-selection-admin';

	function tableauDeBord( moteur, racineEl ) {
		var selection = new Set( stockage.lire( CLE_SELECTION, [] ).filter( function ( id ) { return moteur.parId[ id ]; } ) );
		var derniersResultats = [];
		var app = racineEl.querySelector( '.claira-qcm-app' );
		app.innerHTML = '';

		var colRecherche = el( 'div', { class: 'claira-qcm-col-recherche' } );
		var panneau = el( 'aside', { class: 'claira-qcm-panneau' } );
		app.appendChild( el( 'div', { class: 'claira-qcm-admin-grille' }, [ colRecherche, panneau ] ) );

		function sauver() { stockage.ecrire( CLE_SELECTION, Array.from( selection ) ); majPanneau(); }
		function basculer( id, oui ) {
			if ( oui ) { selection.add( id ); } else { selection.delete( id ); }
			var c = app.querySelector( 'input[data-id="' + id + '"]' );
			if ( c ) { c.closest( '.claira-qcm-carte' ).classList.toggle( 'is-choisie', oui ); }
			sauver();
		}

		var recherche = zoneRecherche( moteur, colRecherche, {
			selection: selection,
			onSelect: basculer,
			onResultats: function ( l ) { derniersResultats = l; majPanneau(); }
		} );

		// --- Panneau de sélection ---
		var nbSel = el( 'p', { class: 'claira-qcm-nb' } );
		var btnToutRes = el( 'button', { type: 'button', class: 'button', text: 'Ajouter tous les résultats' } );
		var btnVider = el( 'button', { type: 'button', class: 'button', text: 'Vider' } );
		var melangeRep = el( 'input', { type: 'checkbox', checked: true } );
		var melangeQ = el( 'input', { type: 'checkbox' } );
		var titre = el( 'input', { type: 'text', class: 'widefat', placeholder: 'Titre (ex. Examen blanc 1er Dan)' } );
		var duree = el( 'input', { type: 'number', min: '1', max: '120', value: '15', class: 'small-text' } );

		var nbTirage = el( 'input', { type: 'number', min: '1', max: '200', value: '30', class: 'small-text' } );
		var themesTirage = el( 'div', { class: 'claira-qcm-themes-tirage' } );
		moteur.themes.forEach( function ( t, k ) {
			if ( t.officiel === false ) { return; } // pas de tirage parmi les questions non officielles
			themesTirage.appendChild( el( 'label', {}, [ el( 'input', { type: 'checkbox', value: String( k ), checked: true } ), ' ' + t.nom ] ) );
		} );

		btnToutRes.addEventListener( 'click', function () {
			derniersResultats.forEach( function ( q ) { selection.add( q.id ); } );
			sauver(); recherche.rafraichir();
		} );
		btnVider.addEventListener( 'click', function () {
			if ( selection.size && ! window.confirm( 'Vider la sélection de ' + selection.size + ' questions ?' ) ) { return; }
			selection.clear(); sauver(); recherche.rafraichir();
		} );

		function questionsChoisies() {
			var l = Array.from( selection ).map( function ( id ) { return moteur.parId[ id ]; } ).filter( function ( q ) { return q && q.off; } );
			return melangeQ.checked ? melanger( l ) : l;
		}
		function exiger() {
			if ( ! selection.size ) { window.alert( 'Sélectionnez d’abord des questions (cases à cocher) ou faites un tirage au sort.' ); return false; }
			return true;
		}

		function tirer() {
			var ths = Array.prototype.filter.call( themesTirage.querySelectorAll( 'input' ), function ( c ) { return c.checked; } ).map( function ( c ) { return parseInt( c.value, 10 ); } );
			var pool = moteur.officielles.filter( function ( q ) { return ths.indexOf( q.t ) !== -1; } );
			var n = Math.max( 1, Math.min( parseInt( nbTirage.value, 10 ) || 30, pool.length ) );
			if ( ! pool.length ) { window.alert( 'Cochez au moins un thème.' ); return; }
			if ( selection.size && ! window.confirm( 'Remplacer la sélection actuelle (' + selection.size + ' questions) par ' + n + ' questions tirées au sort ?' ) ) { return; }
			selection.clear();
			melanger( pool ).slice( 0, n ).forEach( function ( q ) { selection.add( q.id ); } );
			sauver(); recherche.rafraichir();
		}

		function voirSelection() {
			var res = { liste: Array.from( selection ).map( function ( id ) { return moteur.parId[ id ]; } ).filter( Boolean ) };
			recherche.champ.value = '';
			recherche.champ.dispatchEvent( new Event( 'input' ) ); // cache la croix d'effacement
			var r = colRecherche.querySelector( '.claira-qcm-resultats' );
			var info = colRecherche.querySelector( '.claira-qcm-info' );
			r.innerHTML = '';
			info.textContent = 'Sélection : ' + res.liste.length + ' question(s).';
			res.liste.forEach( function ( q ) { r.appendChild( carteQuestion( moteur, q, null, { selection: selection, onSelect: basculer } ) ); } );
		}

		function enregistrer() {
			if ( ! exiger() ) { return; }
			var f = document.getElementById( 'claira-qcm-form-enregistrer' );
			if ( ! f ) { return; }
			f.elements.ids.value = Array.from( selection ).join( ',' );
			f.elements.titre.value = titre.value.trim();
			f.elements.duree.value = duree.value;
			f.submit();
		}

		function majPanneau() {
			nbSel.textContent = selection.size + ' question' + ( selection.size > 1 ? 's' : '' ) + ' sélectionnée' + ( selection.size > 1 ? 's' : '' );
			btnToutRes.disabled = ! derniersResultats.length;
		}

		panneau.appendChild( el( 'h2', { text: 'Composer un examen blanc' } ) );
		panneau.appendChild( nbSel );
		panneau.appendChild( el( 'p', { class: 'claira-qcm-boutons' }, [
			el( 'button', { type: 'button', class: 'button', text: 'Voir la sélection', onclick: voirSelection } ), btnToutRes, btnVider
		] ) );
		panneau.appendChild( el( 'details', { class: 'claira-qcm-tirage' }, [
			el( 'summary', { text: 'Tirage au sort' } ),
			el( 'p', {}, [ 'Nombre de questions : ', nbTirage, ' ',
				el( 'button', { type: 'button', class: 'button', text: '30', onclick: function () { nbTirage.value = 30; } } ), ' ',
				el( 'button', { type: 'button', class: 'button', text: '15 (5e-6e Dan)', onclick: function () { nbTirage.value = 15; } } ) ] ),
			el( 'p', {}, [
				el( 'button', { type: 'button', class: 'button-link', text: 'Tout cocher', onclick: function () { themesTirage.querySelectorAll( 'input' ).forEach( function ( c ) { c.checked = true; } ); } } ), ' · ',
				el( 'button', { type: 'button', class: 'button-link', text: 'Tout décocher', onclick: function () { themesTirage.querySelectorAll( 'input' ).forEach( function ( c ) { c.checked = false; } ); } } )
			] ),
			themesTirage,
			el( 'p', {}, [ el( 'button', { type: 'button', class: 'button button-secondary', text: 'Tirer au sort', onclick: tirer } ) ] )
		] ) );
		panneau.appendChild( el( 'h3', { text: 'Options' } ) );
		panneau.appendChild( el( 'p', {}, [ el( 'label', {}, [ melangeRep, ' Mélanger l’ordre des réponses' ] ) ] ) );
		panneau.appendChild( el( 'p', {}, [ el( 'label', {}, [ melangeQ, ' Mélanger l’ordre des questions' ] ) ] ) );
		panneau.appendChild( el( 'p', {}, [ titre ] ) );
		panneau.appendChild( el( 'p', {}, [ 'Durée : ', duree, ' min' ] ) );
		panneau.appendChild( el( 'h3', { text: 'Faire passer l’examen' } ) );
		panneau.appendChild( el( 'div', { class: 'claira-qcm-formes' }, [
			el( 'button', { type: 'button', class: 'button button-primary', text: '🖨 Imprimer le sujet', onclick: function () { if ( exiger() ) { imprimer( false ); } } } ),
			el( 'button', { type: 'button', class: 'button', text: '🖨 Imprimer sujet + corrigé', onclick: function () { if ( exiger() ) { imprimer( true ); } } } ),
			el( 'button', { type: 'button', class: 'button', text: '📽 Projeter (en salle)', onclick: function () { if ( exiger() ) { projeter( moteur, preparer( questionsChoisies(), melangeRep.checked ), titreOuDefaut(), parseInt( duree.value, 10 ) || 15 ); } } } ),
			el( 'button', { type: 'button', class: 'button', text: '⏱ Tester ici en ligne', onclick: function () { if ( exiger() ) { testerIci(); } } } ),
			el( 'button', { type: 'button', class: 'button', text: '🔗 Enregistrer comme examen en ligne', onclick: enregistrer } )
		] ) );
		panneau.appendChild( el( 'p', { class: 'description', text: 'Le lien d’un examen enregistré ouvre la même série sur la page du site qui contient [claira_qcm_dan], avec le chronomètre et la correction.' } ) );

		function titreOuDefaut() { return titre.value.trim() || 'Examen blanc — QCM Dan'; }

		function testerIci() {
			var zone = el( 'div', { class: 'claira-qcm claira-qcm-test' } );
			app.innerHTML = '';
			app.appendChild( zone );
			var retour = function () { tableauDeBord( moteur, racineEl ); };
			lancerExamen( moteur, zone, preparer( questionsChoisies(), melangeRep.checked ), parseInt( duree.value, 10 ) || 15, titreOuDefaut(), retour );
		}

		function imprimer( avecCorrige ) {
			var items = preparer( questionsChoisies(), melangeRep.checked );
			var t = titreOuDefaut(), h = '';
			h += '<div class="claira-qcm-feuille"><h1>' + echap( t ) + '</h1>';
			h += '<p class="claira-qcm-entete">Nom : ………………………………… Prénom : ………………………… Date : ……/……/…………  Durée : ' + echap( duree.value ) + ' min — ' + items.length + ' questions — une seule réponse par question.</p>';
			h += '<ol class="claira-qcm-sujet">';
			items.forEach( function ( it ) {
				h += '<li><p>' + echap( it.q.q ) + '</p><ul>';
				it.ordre.forEach( function ( orig, pos ) { h += '<li>☐ <b>' + LETTRES[ pos ] + '</b> ' + echap( it.q.r[ orig ] ) + '</li>'; } );
				h += '</ul></li>';
			} );
			h += '</ol></div>';
			if ( avecCorrige ) {
				h += '<div class="claira-qcm-feuille claira-qcm-saut"><h1>Corrigé — ' + echap( t ) + '</h1><table class="claira-qcm-grille-corrige"><tr>';
				items.forEach( function ( it, k ) {
					h += '<td><b>' + ( k + 1 ) + '</b> ' + LETTRES[ it.ordre.indexOf( it.q.ok ) ] + '</td>';
					if ( ( k + 1 ) % 10 === 0 && k + 1 < items.length ) { h += '</tr><tr>'; }
				} );
				h += '</tr></table><ol class="claira-qcm-sujet">';
				items.forEach( function ( it ) {
					h += '<li><p>' + echap( it.q.q ) + '</p><p><b>' + LETTRES[ it.ordre.indexOf( it.q.ok ) ] + '</b> ' + echap( it.q.r[ it.q.ok ] ) + '<br><small>' + echap( moteur.themes[ it.q.t ].nom ) + ' — ' + echap( it.q.src ) + '</small></p></li>';
				} );
				h += '</ol></div>';
			}
			var zone = document.getElementById( 'claira-qcm-impression' ) || document.body.appendChild( el( 'div', { id: 'claira-qcm-impression' } ) );
			zone.innerHTML = h;
			document.body.classList.add( 'claira-qcm-imprime' );
			var fini = function () { document.body.classList.remove( 'claira-qcm-imprime' ); window.removeEventListener( 'afterprint', fini ); };
			window.addEventListener( 'afterprint', fini );
			window.print();
		}

		// Recharger la sélection d'un examen enregistré.
		document.querySelectorAll( '.claira-qcm-charger' ).forEach( function ( b ) {
			b.onclick = function () {
				selection.clear();
				b.getAttribute( 'data-ids' ).split( ',' ).forEach( function ( id ) { if ( moteur.parId[ id ] ) { selection.add( id ); } } );
				sauver(); voirSelection();
				racineEl.scrollIntoView( { behavior: 'smooth' } );
			};
		} );

		// Recherches sans résultat (tableau sous l'outil) : la recherche refaite avec les questions
		// actuelles, et un bouton pour la relancer dans l'outil.
		document.querySelectorAll( '.claira-qcm-vide' ).forEach( function ( tr ) {
			var texte = tr.getAttribute( 'data-texte' ) || '', thId = tr.getAttribute( 'data-theme' ) || '', t = -1;
			moteur.themes.forEach( function ( th, k ) { if ( th.id === thId ) { t = k; } } );
			var n = moteur.chercher( texte, { mode: tr.getAttribute( 'data-mode' ) === 'un' ? 'un' : 'tous', theme: t } ).liste.length;
			var etat = tr.querySelector( '.claira-qcm-vide-etat' );
			if ( etat ) {
				etat.textContent = ( t >= 0 ? 'Thème ' + moteur.themes[ t ].nom + ' : ' : '' )
					+ ( n ? 'trouve maintenant ' + n + ' question' + ( n > 1 ? 's' : '' ) : 'toujours aucun résultat' );
				etat.style.color = n ? '#1f7a3a' : '';
			}
			var b = tr.querySelector( '.claira-qcm-vide-chercher' );
			if ( b ) {
				b.onclick = function () {
					recherche.chercher( texte );
					racineEl.scrollIntoView( { behavior: 'smooth' } );
				};
			}
		} );

		majPanneau();
		recherche.champ.focus();
	}

	/* Projection plein écran : une question à la fois, réponse révélée à la demande. */
	function projeter( moteur, items, titre, minutes ) {
		var k = 0, revele = false, fin = null, minuteur = null;
		var ecran = el( 'div', { class: 'claira-qcm-projection', tabindex: '-1' } );
		var chrono = el( 'button', { type: 'button', class: 'claira-qcm-chrono', title: 'Démarrer / remettre à zéro le chronomètre', text: '⏱ ' + minutes + ':00' } );
		var corps = el( 'div', { class: 'claira-qcm-projection-corps' } );
		var pied = el( 'div', { class: 'claira-qcm-projection-pied' } );
		ecran.appendChild( el( 'div', { class: 'claira-qcm-projection-tete' }, [ el( 'span', { text: titre } ), chrono,
			el( 'button', { type: 'button', class: 'claira-qcm-fermer', text: '✕', title: 'Fermer (Échap)', onclick: fermer } ) ] ) );
		ecran.appendChild( corps );
		ecran.appendChild( pied );
		document.body.appendChild( ecran );
		if ( ecran.requestFullscreen ) { ecran.requestFullscreen().catch( function () {} ); }
		ecran.focus();

		chrono.addEventListener( 'click', function () {
			if ( minuteur ) { clearInterval( minuteur ); minuteur = null; chrono.textContent = '⏱ ' + minutes + ':00'; return; }
			fin = Date.now() + minutes * 60000;
			minuteur = setInterval( function () {
				var r = Math.max( 0, Math.round( ( fin - Date.now() ) / 1000 ) );
				chrono.textContent = '⏱ ' + Math.floor( r / 60 ) + ':' + String( r % 60 ).padStart( 2, '0' );
				chrono.classList.toggle( 'is-urgent', r <= 60 );
				if ( ! r ) { clearInterval( minuteur ); minuteur = null; }
			}, 500 );
		} );

		function montrer() {
			var it = items[ k ];
			corps.innerHTML = '';
			corps.appendChild( el( 'p', { class: 'claira-qcm-projection-num', text: 'Question ' + ( k + 1 ) + ' / ' + items.length } ) );
			corps.appendChild( el( 'p', { class: 'claira-qcm-projection-question', text: it.q.q } ) );
			var l = el( 'ol', { class: 'claira-qcm-projection-reponses' } );
			it.ordre.forEach( function ( orig, pos ) {
				l.appendChild( el( 'li', { class: revele && orig === it.q.ok ? 'is-bonne' : ( revele ? 'is-pale' : '' ) }, [ el( 'b', { text: LETTRES[ pos ] } ), ' ' + it.q.r[ orig ] ] ) );
			} );
			corps.appendChild( l );
			if ( revele ) { corps.appendChild( el( 'p', { class: 'claira-qcm-projection-source', text: 'Source : ' + it.q.src } ) ); }
			pied.innerHTML = '';
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: '◀', disabled: k === 0, onclick: function () { aller( -1 ); } } ) );
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: revele ? 'Masquer la réponse' : 'Afficher la réponse (Espace)', onclick: basculer } ) );
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: '▶', disabled: k === items.length - 1, onclick: function () { aller( 1 ); } } ) );
		}
		function aller( d ) { k = Math.max( 0, Math.min( items.length - 1, k + d ) ); revele = false; montrer(); }
		function basculer() { revele = ! revele; montrer(); }
		function clavier( e ) {
			if ( e.key === 'ArrowRight' || e.key === 'PageDown' ) { aller( 1 ); }
			else if ( e.key === 'ArrowLeft' || e.key === 'PageUp' ) { aller( -1 ); }
			else if ( e.key === ' ' || e.key === 'r' || e.key === 'R' ) { e.preventDefault(); basculer(); }
			else if ( e.key === 'Escape' && ! document.fullscreenElement ) { fermer(); }
		}
		function fermer() {
			clearInterval( minuteur );
			document.removeEventListener( 'keydown', clavier );
			if ( document.fullscreenElement ) { document.exitFullscreen().catch( function () {} ); }
			ecran.remove();
		}
		document.addEventListener( 'keydown', clavier );
		montrer();
	}

	/* ------------------------------------------------------------------
	 * Site : onglets Rechercher / Examen blanc / Réviser par thème
	 * ---------------------------------------------------------------- */

	/* Recherche sans résultat : envoyée au site pour l'encadrement (18/11/2026), une seule fois par
	 * texte et par visite. Session de l'application (adhérent) ou compte du club ; aucune autre donnée. */
	function noterSansResultat( cfg ) {
		var envoyes = {};
		return function ( texte, mode, theme ) {
			if ( ! cfg.journal || ! window.fetch ) { return; }
			var cle = texte.toLowerCase() + '|' + mode + '|' + theme;
			if ( envoyes[ cle ] ) { return; }
			envoyes[ cle ] = true;
			var entetes = { 'Content-Type': 'application/json' }, jwt = null, entr = null;
			try {
				jwt = window.localStorage.getItem( 'spcal_jwt' );
				entr = window.localStorage.getItem( 'spcal_trainer_token' );
			} catch ( e ) { /* stockage indisponible */ }
			if ( jwt ) { entetes[ 'X-Spcal-Jwt' ] = jwt; }
			if ( entr ) { entetes[ 'X-Spcal-Entraineur' ] = entr; }
			if ( cfg.restNonce ) { entetes[ 'X-WP-Nonce' ] = cfg.restNonce; }
			fetch( cfg.journal, { method: 'POST', headers: entetes, credentials: 'same-origin', body: JSON.stringify( { texte: texte, mode: mode, theme: theme } ) } )
				[ 'catch' ]( function () { /* sans conséquence pour l'adhérent */ } );
		};
	}

	function site( moteur, racineEl, cfg ) {
		var app = racineEl.querySelector( '.claira-qcm-app' );
		app.innerHTML = '';

		// Examen enregistré (lien ?examen=CODE) : on lance directement l'écran d'accueil de cet examen.
		if ( cfg.examen ) {
			var items = cfg.examen.ids.map( function ( id ) { return moteur.parId[ id ]; } ).filter( function ( q ) { return q && q.off; } );
			var zoneEx = el( 'div' );
			var accueil = function () {
				zoneEx.innerHTML = '';
				zoneEx.appendChild( el( 'div', { class: 'claira-qcm-accueil' }, [
					el( 'h3', { text: cfg.examen.titre } ),
					el( 'p', { text: items.length + ' questions — ' + cfg.examen.duree + ' minutes — une seule bonne réponse par question.' } ),
					el( 'p', { class: 'claira-qcm-info', text: 'Le chronomètre démarre au clic. À la fin du temps, la copie est corrigée automatiquement.' } ),
					el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Commencer l’examen', onclick: function () {
						lancerExamen( moteur, zoneEx, preparer( items, true ), cfg.examen.duree, cfg.examen.titre, accueil );
					} } )
				] ) );
			};
			app.appendChild( zoneEx );
			accueil();
			return;
		}

		var onglets = [
			{ id: 'chercher', nom: 'Rechercher' },
			{ id: 'examen', nom: 'Examen blanc' },
			{ id: 'theme', nom: 'Réviser par thème' }
		];
		// Kibon (module A) : cartes et tirage au sort, voir kibon-dan.js.
		if ( window.ClairaKibon ) { onglets.push( { id: 'kibon', nom: 'Kibon et poomsae' } ); }
		var barre = el( 'div', { class: 'claira-qcm-onglets', role: 'tablist' } );
		var panneaux = {};
		onglets.forEach( function ( o ) {
			barre.appendChild( el( 'button', { type: 'button', role: 'tab', 'data-onglet': o.id, text: o.nom, onclick: function () { ouvrir( o.id ); } } ) );
			panneaux[ o.id ] = el( 'div', { class: 'claira-qcm-panneau-onglet', role: 'tabpanel', hidden: true } );
		} );
		app.appendChild( barre );
		onglets.forEach( function ( o ) { app.appendChild( panneaux[ o.id ] ); } );

		zoneRecherche( moteur, panneaux.chercher, { surVide: noterSansResultat( cfg ) } );

		function accueilExamen() {
			var p = panneaux.examen;
			p.innerHTML = '';
			var nb = el( 'select', { class: 'claira-qcm-select' }, [
				el( 'option', { value: String( cfg.questions ), text: cfg.questions + ' questions (1er à 4e Dan)' } ),
				el( 'option', { value: '15', text: '15 questions (5e et 6e Dan)' } )
			] );
			p.appendChild( el( 'div', { class: 'claira-qcm-accueil' }, [
				el( 'p', { text: 'Comme le jour de l’épreuve sur IzziDan : questions tirées au hasard parmi les ' + moteur.officielles.length + ' questions officielles (quiz FFTDA et examen blanc QCU IzziDan), ' + cfg.duree + ' minutes, une seule bonne réponse par question.' } ),
				el( 'p', { class: 'claira-qcm-ligne' }, [ nb,
					el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Lancer l’examen blanc', onclick: function () {
						var n = parseInt( nb.value, 10 );
						lancerExamen( moteur, p, preparer( melanger( moteur.officielles ).slice( 0, n ), true ), cfg.duree, 'Examen blanc — ' + n + ' questions', accueilExamen );
					} } ) ] )
			] ) );
		}
		accueilExamen();
		revision( moteur, panneaux.theme );
		// Kibon public depuis 1.20.0 : il vit sur la page des cartes de révision ; ici, un lien vers elle,
		// et un ancien lien de tirage partagé (#kibon=…) y est renvoyé.
		if ( panneaux.kibon && cfg.cartesUrl ) {
			if ( window.ClairaKibon.demande() ) { window.location.replace( cfg.cartesUrl.split( '#' )[ 0 ] + window.location.hash ); return; }
			panneaux.kibon.appendChild( el( 'div', { class: 'claira-qcm-accueil' }, [
				el( 'p', { text: 'Le tirage des cartes de Kibon, le lexique, le quiz et les poomsae de l’examen sont maintenant sur la page publique des cartes de révision, onglet « Ceintures noires (Dan) ».' } ),
				el( 'p', {}, [ el( 'a', { class: 'claira-qcm-btn claira-qcm-btn-principal', href: cfg.cartesUrl.split( '#' )[ 0 ] + '#kibon', text: '🎴 Ouvrir les cartes Dan' } ) ] )
			] ) );
		} else if ( panneaux.kibon ) { window.ClairaKibon.monter( panneaux.kibon, { videos: cfg.videos } ); }

		function ouvrir( id ) {
			Array.prototype.forEach.call( barre.children, function ( b ) {
				var oui = b.getAttribute( 'data-onglet' ) === id;
				b.classList.toggle( 'is-actif', oui );
				b.setAttribute( 'aria-selected', oui ? 'true' : 'false' );
			} );
			Object.keys( panneaux ).forEach( function ( k ) { panneaux[ k ].hidden = k !== id; } );
		}
		// Lien #kibon ou #kibon=… (tirage partagé) : on arrive directement sur l'onglet.
		ouvrir( panneaux.kibon && window.ClairaKibon.demande() ? 'kibon' : 'chercher' );
	}

	/* ------------------------------------------------------------------
	 * Démarrage
	 * ---------------------------------------------------------------- */

	function demarrer( racineEl ) {
		var cfg;
		try { cfg = JSON.parse( racineEl.getAttribute( 'data-config' ) ); } catch ( e ) { return; }
		// Questions fournies par data/qcm-dan.js (chargé juste avant ce fichier).
		var donnees = window.ClairaQcmDonnees;
		if ( ! donnees || ! donnees.questions ) {
			racineEl.querySelector( '.claira-qcm-app' ).innerHTML = '<p class="claira-qcm-info">Impossible de charger les questions. Rechargez la page.</p>';
			return;
		}
		var moteur = new Moteur( ajouterClub( donnees ) );
		if ( cfg.mode === 'admin' ) { tableauDeBord( moteur, racineEl ); return; }
		boutonRetour( racineEl, cfg );
		// Site : réservé aux adhérents (contrôle de assets/js/qcm-acces.js, imprimé dans <head>).
		attendreAcces( function ( ok ) {
			if ( ok ) { site( moteur, racineEl, cfg ); } else { refus( racineEl, cfg ); }
		} );
	}

	/* « ← Retour à l'application » (17/11/2026) : l'application installée sur l'écran d'accueil
	 * (mode autonome) n'a pas de bouton « Précédent ». Affiché dans ce mode, ou si l'on arrive
	 * depuis la page de l'application (bouton « Réviser le QCM Dan » de son Accueil). */
	function boutonRetour( racineEl, cfg ) {
		if ( ! cfg.appUrl ) { return; }
		var CLE = 'claira_qcm_depuis_app', vient = false, autonome = false;
		try {
			vient = !! document.referrer && new URL( document.referrer ).pathname === new URL( cfg.appUrl, location.href ).pathname;
			if ( vient ) { window.sessionStorage.setItem( CLE, '1' ); } else { vient = window.sessionStorage.getItem( CLE ) === '1'; }
		} catch ( e ) { /* ancien navigateur ou stockage indisponible */ }
		try { autonome = window.navigator.standalone === true || window.matchMedia( '(display-mode: standalone)' ).matches; } catch ( e ) { /* rien */ }
		if ( ! vient && ! autonome ) { return; }
		racineEl.insertBefore(
			el( 'p', { class: 'claira-qcm-retour' }, [ el( 'a', { class: 'claira-qcm-btn', href: cfg.appUrl, text: '← Retour à l’application' } ) ] ),
			racineEl.firstChild
		);
	}

	function attendreAcces( suite ) {
		var d = document.documentElement, fait = false;
		function fin( ok ) { if ( ! fait ) { fait = true; suite( ok ); } }
		if ( d.classList.contains( 'claira-qcm-ok' ) ) { fin( true ); return; }
		if ( d.classList.contains( 'claira-qcm-non' ) ) { fin( false ); return; }
		document.addEventListener( 'claira-qcm-acces', function ( e ) { fin( !! e.detail ); } );
		setTimeout( function () { fin( d.classList.contains( 'claira-qcm-ok' ) ); }, 10000 );
	}

	function refus( racineEl, cfg ) {
		var app = racineEl.querySelector( '.claira-qcm-app' );
		app.innerHTML = '';
		app.appendChild( el( 'div', { class: 'claira-qcm-accueil claira-qcm-refus' }, [
			el( 'h3', { text: 'Réservé aux adhérents du club' } ),
			el( 'p', { text: 'La révision du QCM Dan est ouverte aux adhérents Ado et Adulte dont l’adhésion est à jour.' } ),
			el( 'p', { text: 'Connectez-vous d’abord à l’application du club sur cet appareil avec votre lien personnel, puis revenez sur cette page.' } ),
			cfg.appUrl ? el( 'p', {}, [ el( 'a', { class: 'claira-qcm-btn claira-qcm-btn-principal', href: cfg.appUrl, text: 'Ouvrir l’application du club' } ) ] ) : null
		] ) );
	}

	function init() { document.querySelectorAll( '.claira-qcm[data-config]' ).forEach( demarrer ); }
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', init ); } else { init(); }

	// Exposé pour les tests.
	window.ClairaQcm = { Moteur: Moteur, normaliser: normaliser, racine: racine };
}() );
