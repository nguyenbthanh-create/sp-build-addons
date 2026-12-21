/**
 * Claira TKD Parcours : Kibon (examen Dan FFTDA, module A).
 * Tirage au sort des cartes comme à l'examen, cartes à retourner, impression et projection.
 * Utilisé par l'onglet « Kibon » de [claira_qcm_dan] (voir qcm-dan.js) et par TKD Parcours > QCM Dan.
 * Données : data/kibon-dan.js. Tout se passe dans le navigateur, rien n'est envoyé au site.
 */
( function () {
	'use strict';

	var D = window.ClairaKibonDonnees;
	var L = window.ClairaKibonLexique || null; // lexique (1.16.0) : facultatif
	var ORDRE = [ 's', 'i', 'm' ];
	var COURT = { s: 'Membres supérieurs', i: 'Membres inférieurs', m: 'Mixte', p: 'Poomsae', k: 'Hanbon kyorugi', h: 'Hosinsul' };
	// Module C (1.38.0) : data/kibon-dan.js, window.ClairaOppositionDonnees. Une exécution par carte, faite dans l'ordre.
	var OPP = window.ClairaOppositionDonnees || null;
	function uneFois( c ) { return c.g === 'p' || c.g === 'k' || c.g === 'h'; }
	var PAR_GROUPE = 2, ALLERS_RETOURS = 4;
	var CLE = 'claira-kibon';

	function el( tag, attrs, enfants ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( v === null || v === undefined || v === false ) { return; }
			if ( k === 'text' ) { n.textContent = v; }
			else if ( k === 'class' ) { n.className = v; }
			else if ( k.indexOf( 'on' ) === 0 ) { n.addEventListener( k.slice( 2 ), v ); }
			else { n.setAttribute( k, v === true ? '' : v ); }
		} );
		( enfants || [] ).forEach( function ( c ) { if ( c ) { n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c ); } } );
		return n;
	}

	/** Entier au hasard de 0 à n - 1 : générateur du navigateur, sans biais. */
	function hasard( n ) {
		var c = window.crypto, t, max;
		if ( ! c || ! c.getRandomValues ) { return Math.floor( Math.random() * n ); }
		t = new Uint32Array( 1 );
		max = Math.floor( 4294967296 / n ) * n;
		do { c.getRandomValues( t ); } while ( t[ 0 ] >= max );
		return t[ 0 ] % n;
	}

	function melanger( t ) {
		var a = t.slice(), i, j, x;
		for ( i = a.length - 1; i > 0; i-- ) { j = hasard( i + 1 ); x = a[ i ]; a[ i ] = a[ j ]; a[ j ] = x; }
		return a;
	}

	function lire() { try { return JSON.parse( window.localStorage.getItem( CLE ) ) || {}; } catch ( e ) { return {}; } }
	function ecrire( v ) { try { window.localStorage.setItem( CLE, JSON.stringify( v ) ); } catch ( e ) { /* stockage indisponible */ } }
	function vibrer( d ) { try { if ( navigator.vibrate ) { navigator.vibrate( d ); } } catch ( e ) { /* rien */ } }
	function calme() { try { return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches; } catch ( e ) { return false; } }
	function nomDan( d ) { return d === 1 ? '1er Dan' : d + 'e Dan'; }

	/** Carte = { id: '1s3', dan, g, n (1 à 8), etapes }. */
	function carte( dan, g, n ) { return { id: dan + g + n, dan: dan, g: g, n: n, etapes: D.cartes[ dan ][ g ][ n - 1 ].split( '|' ) }; }
	function cartesDe( dan ) {
		var l = [];
		ORDRE.forEach( function ( g ) { D.cartes[ dan ][ g ].forEach( function ( _, k ) { l.push( carte( dan, g, k + 1 ) ); } ); } );
		return l;
	}

	/* ---- Module C : Hanbon kyorugi (id K1 à K6, commun à tous les Dan) et Hosinsul (id H2-1 = 2e Dan, attaque 1) ---- */
	function cartesHanbon() {
		return OPP.hanbon.contres.map( function ( x, k ) { return { id: 'K' + ( k + 1 ), g: 'k', n: k + 1, titre: x[ 0 ], detail: x[ 1 ] }; } );
	}
	function cartesHosinsul( dan ) {
		var h = OPP.hosinsul[ dan ];
		return h.attaques.map( function ( a, k ) { return { id: 'H' + dan + '-' + ( k + 1 ), g: 'h', dan: dan, n: k + 1, attaque: a, consigne: h.consigne || '' }; } );
	}
	/** Les 5 enchaînements de l'examen : attaques du Dan, puis les techniques des Dan précédents « demandées par le jury » (tirées ici au hasard). */
	function passageHosinsul( dan ) {
		var avant = [], d;
		for ( d = 1; d < dan; d++ ) { avant = avant.concat( cartesHosinsul( d ) ); }
		return cartesHosinsul( dan ).concat( melanger( avant ).slice( 0, OPP.hosinsul[ dan ].rappel ).map( function ( c ) {
			return Object.assign( {}, c, { jury: true } );
		} ) );
	}
	function contenu( c ) {
		if ( c.g === 'k' ) {
			return [
				el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: 'Hanbon kyorugi' } ), el( 'span', { text: 'Contre ' + c.n + ' / 6' } ) ] ),
				el( 'span', { class: 'claira-kibon-depart', text: 'Attaque : ' + OPP.hanbon.attaque } ),
				el( 'span', { class: 'claira-kibon-etapes' }, [
					el( 'span', { class: 'est-consigne', text: '(' + OPP.hanbon.attaqueFr + ')' } ),
					el( 'span', { text: 'Contre : ' + c.titre } ),
					el( 'span', { class: 'est-consigne', text: '(' + c.detail + ')' } )
				] )
			];
		}
		if ( c.g === 'h' ) {
			return [
				el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: 'Hosinsul – ' + nomDan( c.dan ) } ), el( 'span', { text: c.jury ? 'Demandée par le jury' : 'Attaque codifiée' } ) ] ),
				el( 'span', { class: 'claira-kibon-depart', text: c.n + '. ' + c.attaque } ),
				el( 'span', { class: 'claira-kibon-etapes' }, [
					c.consigne ? el( 'span', { class: 'est-consigne', text: '(' + c.consigne + ')' } ) : null,
					c.jury ? el( 'span', { class: 'est-consigne', text: '(Programme du ' + nomDan( c.dan ) + ')' } ) : null,
					el( 'span', { text: 'Riposte libre' } )
				] )
			];
		}
		// 1.30.0 : épreuve de poomsae du tirage (imposé, tiré au sort ou proposé par le candidat).
		if ( c.g === 'p' ) {
			var p = c.poomsae;
			return [
				el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: 'Poomsae – ' + nomDan( c.dan ) } ), el( 'span', { text: p.role } ) ] ),
				el( 'span', { class: 'claira-kibon-depart', text: 'Poomsae ' + p.role.toLowerCase() } ),
				el( 'span', { class: 'claira-kibon-etapes' }, [ el( 'span', { text: p.cle ? POOMSAE[ p.cle ] : 'Au choix : ' + p.parmi.map( function ( x ) { return POOMSAE[ x ]; } ).join( ', ' ) } ) ] )
			];
		}
		return [
			el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: 'Kibon – ' + nomDan( c.dan ) } ), el( 'span', { text: D.groupes[ c.g ] } ) ] ),
			el( 'span', { class: 'claira-kibon-depart', text: c.n + '. ' + D.depart[ c.g ] } ),
			el( 'span', { class: 'claira-kibon-etapes' }, c.etapes.map( function ( e ) {
				var cls = e.charAt( 0 ) === '(' ? 'est-consigne' : ( / SEUGUI$/.test( e ) ? 'est-position' : '' );
				return el( 'span', { class: cls, text: e } );
			} ) )
		];
	}
	function recto( c, plus ) { return el( 'span', { class: 'claira-kibon-face claira-kibon-recto ' + ( plus || '' ) }, contenu( c ) ); }
	function dos( c, texte ) { return el( 'span', { class: 'claira-kibon-face claira-kibon-dos' }, [ el( 'b', { text: texte } ), el( 'small', { text: COURT[ c.g ] } ) ] ); }
	function lecture( c ) {
		if ( c.g === 'p' ) { return 'Poomsae ' + c.poomsae.role.toLowerCase() + ' : ' + ( c.poomsae.cle ? POOMSAE[ c.poomsae.cle ] : 'au choix' ); }
		if ( c.g === 'k' ) { return 'Hanbon kyorugi, contre ' + c.n + ' : ' + c.titre; }
		if ( c.g === 'h' ) { return 'Hosinsul ' + nomDan( c.dan ) + ', attaque ' + c.n + ' : ' + c.attaque; }
		return D.groupes[ c.g ] + ', carte ' + c.n + ' : ' + c.etapes.join( ', ' );
	}

	/* ---- Lexique ---- */

	/** Découpe une technique en expressions connues, la plus longue d'abord : [ [ 'SAN TEUL', 'montagne' ], … ]. */
	function decouper( technique ) {
		var r = technique.replace( ' (SUITE)', '' ).split( ' ' ), out = [], n, e;
		while ( r.length ) {
			for ( n = r.length; n > 1 && ! L.mots[ r.slice( 0, n ).join( ' ' ) ]; n-- ) { /* plus court */ }
			e = r.slice( 0, n ).join( ' ' );
			out.push( [ e, L.mots[ e ] || '' ] );
			r = r.slice( n );
		}
		return out;
	}
	function incertain( technique ) {
		return decouper( technique ).some( function ( m ) { return L.doutes.indexOf( m[ 0 ] ) !== -1; } );
	}
	function badge() { return el( 'em', { class: 'claira-kibon-doute', text: 'à confirmer' } ); }

	/** Fiche d'une technique : traduction, puis mot à mot. */
	function fiche( technique ) {
		var mots = decouper( technique );
		return el( 'div', { class: 'claira-kibon-fiche' }, [
			el( 'p', { class: 'claira-kibon-fiche-titre' }, [ el( 'b', { text: technique } ), incertain( technique ) ? badge() : null ] ),
			el( 'p', { text: L.techniques[ technique ] || '' } ),
			el( 'ul', {}, mots.map( function ( m ) {
				return el( 'li', {}, [ el( 'b', { text: m[ 0 ] } ), ' : ' + ( m[ 1 ] || '—' ) ] );
			} ) )
		] );
	}

	/** Techniques d'un Dan (cartes et position de départ), sans doublon. */
	function techniquesDe( dan ) {
		var vues = {};
		cartesDe( dan ).forEach( function ( c ) {
			[ D.depart[ c.g ] ].concat( c.etapes ).forEach( function ( e ) { if ( e.charAt( 0 ) !== '(' && L.techniques[ e ] ) { vues[ e ] = true; } } );
		} );
		return Object.keys( vues ).sort();
	}
	function motsDe( dan ) {
		var vus = {};
		techniquesDe( dan ).forEach( function ( t ) { decouper( t ).forEach( function ( m ) { if ( m[ 1 ] ) { vus[ m[ 0 ] ] = true; } } ); } );
		return Object.keys( vus ).sort();
	}

	/** Questions du quiz : 4 choix, mauvais choix pris d'abord dans la même famille (même dernier mot). */
	function questionsQuiz( dan, quoi, sens, nombre ) {
		var dico = quoi === 'mots' ? L.mots : L.techniques;
		var cles = ( quoi === 'mots' ? motsDe( dan ) : techniquesDe( dan ) ).filter( function ( k ) {
			return quoi === 'mots' ? L.doutes.indexOf( k ) === -1 : ! incertain( k );
		} );
		function famille( k ) { return k.replace( ' (SUITE)', '' ).split( ' ' ).pop(); }
		return melanger( cles ).slice( 0, nombre ).map( function ( k ) {
			var fr = {}, choix = [ k ];
			fr[ dico[ k ] ] = true; // jamais deux choix de même sens
			function ajouter( autre ) { if ( choix.length < 4 && ! fr[ dico[ autre ] ] ) { fr[ dico[ autre ] ] = true; choix.push( autre ); } }
			melanger( cles.filter( function ( c ) { return famille( c ) === famille( k ); } ) ).forEach( ajouter );
			melanger( cles ).forEach( ajouter );
			var versFr = sens === 'fr' ? false : ( sens === 'co' ? true : hasard( 2 ) === 0 );
			return { cle: k, versFr: versFr, choix: melanger( choix ), dico: dico };
		} );
	}

	/** Carte qui se retourne. */
	function carteRetournable( c, texte, attrs ) {
		var b = el( 'button', { type: 'button', class: 'claira-kibon-carte g-' + c.g, 'aria-label': ( attrs && attrs.label ) || ( COURT[ c.g ] + ', carte face cachée' ) }, [
			el( 'span', { class: 'claira-kibon-tourne' }, [ dos( c, texte ), recto( c ) ] )
		] );
		return b;
	}

	/* ---- Lien d'un tirage : #kibon=1-s3.7-i1.4-m2.8 (rien d'enregistré sur le site) ---- */

	function codeDe( main ) {
		return main[ 0 ].dan + '-' + ORDRE.map( function ( g ) {
			return g + main.filter( function ( c ) { return c.g === g; } ).map( function ( c ) { return c.n; } ).join( '.' );
		} ).join( '-' );
	}
	function mainDuCode( code ) {
		var m = /^([1-5])-s([1-8])\.([1-8])-i([1-8])\.([1-8])-m([1-8])\.([1-8])$/.exec( code || '' );
		if ( ! m || m[ 2 ] === m[ 3 ] || m[ 4 ] === m[ 5 ] || m[ 6 ] === m[ 7 ] ) { return null; }
		return [ carte( +m[ 1 ], 's', +m[ 2 ] ), carte( +m[ 1 ], 's', +m[ 3 ] ), carte( +m[ 1 ], 'i', +m[ 4 ] ),
			carte( +m[ 1 ], 'i', +m[ 5 ] ), carte( +m[ 1 ], 'm', +m[ 6 ] ), carte( +m[ 1 ], 'm', +m[ 7 ] ) ];
	}
	function codeAdresse() {
		var m = /^#kibon(?:=([\w.-]+))?$/.exec( window.location.hash );
		return m ? { code: m[ 1 ] || '' } : null;
	}

	/* ---- Poomsae de l'examen (règlement CSDGE, annexe 1, novembre 2024) ---- */

	var POOMSAE = { koryo: 'Koryo', keumgang: 'Keumgang', taebaek: 'Taebaek', pyongwon: 'Pyongwon' };
	var JANG = [ '', 'Il', 'Y', 'Sam', 'Sa', 'Oh', 'Yuk', 'Tchil', 'Pal' ];
	[ 1, 2, 3, 4, 5, 6, 7, 8 ].forEach( function ( n ) { POOMSAE[ 't' + n ] = 'Taegeuk ' + n + ' Jang (' + JANG[ n ] + ' Jang)'; } );
	function taegeuk( a, b ) { var l = []; for ( ; a <= b; a++ ) { l.push( 't' + a ); } return l; }
	var EXAMEN = {
		1: [ { role: 'Imposé', parmi: [ 't8' ] }, { role: 'Tiré au sort', parmi: taegeuk( 1, 7 ) } ],
		2: [ { role: 'Imposé', parmi: [ 'koryo' ] }, { role: 'Tiré au sort', parmi: taegeuk( 1, 8 ) } ],
		3: [ { role: 'Imposé', parmi: [ 'koryo' ] }, { role: 'Imposé', parmi: [ 'keumgang' ] }, { role: 'Tiré au sort', parmi: taegeuk( 1, 8 ) } ],
		4: [ { role: 'Imposé', parmi: [ 'taebaek' ] }, { role: 'Tiré au sort', parmi: [ 'keumgang', 'koryo' ] }, { role: 'Tiré au sort', parmi: taegeuk( 1, 8 ) } ],
		5: [ { role: 'Imposé', parmi: [ 'pyongwon' ] }, { role: 'Proposé par le candidat', parmi: [ 'koryo', 'keumgang', 'taebaek' ], choix: true }, { role: 'Tiré au sort', parmi: taegeuk( 4, 8 ) } ]
	};
	/** Épreuves de poomsae ajoutées au tirage du Dan (1.30.0) : celles de l'examen, imposés et tirés au sort. */
	function poomsaeDuTirage( dan ) {
		return tirerPoomsae( dan ).map( function ( p, i ) { return { id: 'P' + dan + '-' + i, dan: dan, g: 'p', poomsae: p }; } );
	}
	function tirerPoomsae( dan ) {
		return EXAMEN[ dan ].map( function ( e ) {
			return { role: e.role, parmi: e.parmi, choix: !! e.choix, cle: e.choix ? '' : e.parmi[ hasard( e.parmi.length ) ], tire: ! e.choix && e.parmi.length > 1 };
		} );
	}

	/* ---- Écran principal ---- */

	function monter( conteneur, options ) {
		var memo = lire();
		var dan = memo.dan >= 1 && memo.dan <= 5 ? memo.dan : 1;
		var etats = memo.etats || {};           // id => 1 (sue) ou 0 (à revoir)
		var minuteurs = [], demonte = false;

		var app = el( 'div', { class: 'claira-kibon' } );
		conteneur.innerHTML = '';
		conteneur.appendChild( app );

		function sauver() { ecrire( { dan: dan, etats: etats } ); }
		function apres( ms, f ) { minuteurs.push( setTimeout( function () { if ( ! demonte ) { f(); } }, calme() ? Math.min( ms, 60 ) : ms ) ); }
		function vider() {
			minuteurs.forEach( clearTimeout );
			minuteurs = [];
			app.innerHTML = '';
		}
		function bouton( texte, f, principal ) {
			return el( 'button', { type: 'button', class: ( options.admin ? 'button ' + ( principal ? 'button-primary' : '' ) : 'claira-qcm-btn ' + ( principal ? 'claira-qcm-btn-principal' : '' ) ), text: texte, onclick: f } );
		}
		/* Vidéo : le lecteur (youtube-nocookie) n'est chargé qu'au clic. */
		var videos = options.videos || {};
		function voirVideo( v, titre, texte ) {
			var zone = el( 'div', { class: 'claira-kibon-video' } );
			zone.appendChild( bouton( texte || '▶ Voir la vidéo', function () {
				zone.innerHTML = '';
				// 1.29.0 : fichier du club (MP4, lu en boucle sans le son) ou lecteur YouTube / Vimeo.
				zone.appendChild( v.fichier
				? el( 'video', { src: v.fichier, controls: true, playsinline: true, muted: true, autoplay: true, loop: true, preload: 'auto', title: titre } )
				: el( 'iframe', { src: v.lecteur, title: titre, allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen', allowfullscreen: true, referrerpolicy: 'strict-origin-when-cross-origin' } ) );
				zone.appendChild( el( 'p', { class: 'claira-qcm-source' }, [ el( 'a', { href: v.lien || v.fichier, target: '_blank', rel: 'noopener noreferrer', text: 'Ouvrir la vidéo à part' } ), v.auteur ? ' – ' + v.auteur : null ] ) );
			} ) );
			return zone;
		}
		function retour() { return el( 'p', { class: 'claira-kibon-retour' }, [ bouton( '← Kibon ' + nomDan( dan ), accueil ) ] ); }
		function enHaut() { app.scrollIntoView( { behavior: calme() ? 'auto' : 'smooth', block: 'start' } ); }

		/* Mode d'emploi, replié sur l'accueil. */
		function aide() {
			function bloc( titre, lignes ) {
				return [ el( 'h5', { text: titre } ), el( 'ul', {}, lignes.map( function ( l ) {
					var i = l.indexOf( ' : ' );
					return i === -1 ? el( 'li', { text: l } ) : el( 'li', {}, [ el( 'b', { text: l.slice( 0, i ) } ), l.slice( i ) ] );
				} ) ) ];
			}
			return el( 'details', { class: 'claira-kibon-aide' }, [ el( 'summary', { text: '💡 Comment ça marche ?' } ) ].concat(
				bloc( '1. Tirer 6 cartes', [
					'Je tire mes cartes : tu retournes toi-même 2 cartes cachées par groupe, comme à l’examen.',
					'Tirage automatique : le hasard choisit les 6 cartes.',
					'Couleurs : jaune = membres supérieurs, vert = membres inférieurs, bleu = mixte.'
				] ),
				bloc( '2. Une fois tirées : touche une carte « À faire »', [
					'Bandeau blanc : la position de départ.',
					'Lignes : à faire de haut en bas. En bleu les positions, en blanc les techniques, en pointillé une consigne.',
					'Un mot oublié : touche la ligne pour voir sa traduction.'
				] ),
				bloc( '3. Les ronds 1, 2, 3, 4', [
					'Ce sont les ' + ALLERS_RETOURS + ' allers-retours : touche un rond après chacun.',
					'C’est un aide-mémoire, sans note ni chronomètre. Retoucher le dernier rond coché l’enlève.'
				] ),
				bloc( '4. Tu te juges toi-même', [
					'✔ Je la sais : enchaînement fait sans hésiter.',
					'↻ À revoir : un oubli, une erreur ou une hésitation. La carte revient avec le bouton « À revoir ».'
				] ),
				bloc( '5. À la fin', [
					'Tu vois ton score et tu peux refaire seulement les cartes à revoir.',
					'Tout reste sur cet appareil : le club et les entraîneurs ne voient pas tes résultats.'
				] )
			) );
		}

		function accueil() {
			vider();
			var toutes = cartesDe( dan );
			var sues = toutes.filter( function ( c ) { return etats[ c.id ] === 1; } ).length;
			var revoir = toutes.filter( function ( c ) { return etats[ c.id ] === 0; } );
			var choix = el( 'div', { class: 'claira-kibon-dans', role: 'group', 'aria-label': 'Choix du Dan' } );
			[ 1, 2, 3, 4, 5 ].forEach( function ( d ) {
				choix.appendChild( el( 'button', { type: 'button', class: d === dan ? 'is-actif' : '', 'aria-pressed': d === dan ? 'true' : 'false', text: nomDan( d ), onclick: function () { dan = d; sauver(); accueil(); } } ) );
			} );
			app.appendChild( choix );
			app.appendChild( el( 'p', { text: 'Comme à l’examen : 6 cartes tirées au sort, 2 par groupe. Chaque enchaînement se fait ' + ALLERS_RETOURS + ' fois en aller-retour, et le jury note aussi la terminologie.' } ) );
			app.appendChild( aide() );
			app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
				bouton( '🎴 Je tire mes cartes', function () { tirage(); }, true ),
				bouton( '🎲 Tirage automatique', function () { tirageAuto(); } ),
				bouton( '📚 Toutes les cartes', function () { liste( false ); } ),
				revoir.length ? bouton( '🔁 À revoir (' + revoir.length + ')', function () { liste( true ); } ) : null,
				L ? bouton( '📖 Lexique', lexique ) : null,
				L ? bouton( '❓ Quiz', quiz ) : null,
				bouton( '🥋 Poomsae', poomsae ),
				OPP ? bouton( '🤝 Hanbon et Hosinsul', moduleC ) : null
			] ) );
			if ( options.admin ) {
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					bouton( '🖨 Imprimer les 24 cartes', function () { imprimer( toutes ); } ),
					bouton( '📽 Projeter un tirage', function () { projeter( tirer() ); } )
				] ) );
			} else {
				app.appendChild( el( 'p', { class: 'claira-kibon-progres' }, [
					el( 'span', { class: 'claira-kibon-jauge' }, [ el( 'span', { style: 'width:' + Math.round( 100 * sues / toutes.length ) + '%' } ) ] ),
					el( 'span', { text: sues + ' carte' + ( sues > 1 ? 's' : '' ) + ' sue' + ( sues > 1 ? 's' : '' ) + ' sur ' + toutes.length } ),
					( sues || revoir.length ) ? el( 'button', { type: 'button', class: 'claira-kibon-zero', text: '↺ Repartir à zéro', onclick: function () {
						// 1.33.0 (demande de l'utilisateur) : efface les « Je la sais / À revoir » de ce Dan seulement, sur cet appareil.
						if ( ! window.confirm( 'Repartir à zéro ? Les résultats du ' + nomDan( dan ) + ' (' + sues + ' sue' + ( sues > 1 ? 's' : '' ) + ', ' + revoir.length + ' à revoir) seront effacés de cet appareil.' ) ) { return; }
						toutes.forEach( function ( c ) { delete etats[ c.id ]; } );
						sauver();
						accueil();
					} } ) : null
				] ) );
			}
			app.appendChild( el( 'p', { class: 'claira-qcm-source', text: 'Source : cartes de Kibon et tableau de synthèse de la CSDGE FFTDA (fftda.fr, réglementation). À partir de 60 ans, des aménagements sont prévus (coups de pied au niveau moyen, sautés remplacés au sol).' } ) );
		}

		/* Tirage d'un coup, dans l'ordre des groupes. */
		function tirer() {
			var main = [];
			ORDRE.forEach( function ( g ) {
				melanger( [ 1, 2, 3, 4, 5, 6, 7, 8 ] ).slice( 0, PAR_GROUPE ).forEach( function ( n ) { main.push( carte( dan, g, n ) ); } );
			} );
			return main;
		}

		/* Le candidat choisit lui-même : 8 cartes mélangées, face cachée, il en retourne 2 par groupe. */
		function tirage() {
			vider();
			app.appendChild( retour() );
			var compte = el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite' } );
			app.appendChild( compte );
			var main = { s: [], i: [], m: [] };
			var suite = el( 'div', { class: 'claira-kibon-actions', hidden: true } );
			var pm = poomsaeDuTirage( dan );
			var zonePoomsae = el( 'div', { hidden: true }, [ el( 'h4', { class: 'claira-kibon-titre g-p', text: 'Poomsae' } ), el( 'div', { class: 'claira-kibon-main' }, pm.map( function ( c ) {
				var b = carteRetournable( c, '?', { label: lecture( c ) } ); b.classList.add( 'is-retournee' ); return b;
			} ) ) ] );
			function total() { return main.s.length + main.i.length + main.m.length; }
			function maj() {
				var reste = 6 - total();
				compte.textContent = reste ? 'Touche 2 cartes dans chaque groupe : encore ' + reste + ' à tirer.' : 'Tes 6 cartes sont tirées, et voici tes poomsae !';
				suite.hidden = reste > 0;
				zonePoomsae.hidden = reste > 0;
				suite.hidden = true;
				// 1.35.0 (demande de l'utilisateur) : plus d'étape « C'est à moi », le tableau des épreuves (« À faire ») suit le tirage.
				if ( ! reste ) { apres( 1400, function () { passage( main.s.concat( main.i, main.m, pm ), null, function () { return [ bouton( '🔀 Remélanger', tirage ) ]; } ); } ); }
			}
			ORDRE.forEach( function ( g ) {
				var zone = el( 'div', { class: 'claira-kibon-eventail is-melange g-' + g } );
				var titre = el( 'h4', { class: 'claira-kibon-titre g-' + g }, [ D.groupes[ g ], el( 'span', { text: ' 0 / ' + PAR_GROUPE } ) ] );
				melanger( [ 1, 2, 3, 4, 5, 6, 7, 8 ] ).forEach( function ( n, rang ) {
					var c = carte( dan, g, n );
					var b = carteRetournable( c, '?', { label: COURT[ g ] + ', carte cachée ' + ( rang + 1 ) } );
					b.style.setProperty( '--rang', rang );
					b.addEventListener( 'click', function () {
						if ( main[ g ].length >= PAR_GROUPE || b.classList.contains( 'is-retournee' ) ) { return; }
						main[ g ].push( c );
						b.classList.add( 'is-retournee' );
						b.setAttribute( 'aria-label', lecture( c ) );
						titre.lastChild.textContent = ' ' + main[ g ].length + ' / ' + PAR_GROUPE;
						vibrer( 20 );
						if ( main[ g ].length === PAR_GROUPE ) { zone.classList.add( 'is-complet' ); }
						maj();
					} );
					zone.appendChild( b );
				} );
				app.appendChild( titre );
				app.appendChild( zone );
			} );
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( main.s.concat( main.i, main.m, pm ) ); }, true ) );
			suite.appendChild( bouton( '🔀 Remélanger', tirage ) );
			app.appendChild( zonePoomsae );
			app.appendChild( suite );
			maj();
			enHaut();
		}

		/* Tirage automatique : les cartes défilent comme une roulette puis s'arrêtent une à une. */
		function tirageAuto() { montrerMain( tirer(), true ); }

		function montrerMain( main, roulette ) {
			vider();
			app.appendChild( retour() );
			var compte = el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: roulette ? 'Le hasard choisit…' : 'Tirage ' + nomDan( dan ) + ' : touche une carte pour la retourner.' } );
			var zone = el( 'div', { class: 'claira-kibon-main' } );
			var suite = el( 'div', { class: 'claira-kibon-actions', hidden: roulette } );
			app.appendChild( compte );
			app.appendChild( zone );
			var tout = main.concat( poomsaeDuTirage( main[ 0 ].dan ) );
			tout.forEach( function ( c, k ) {
				var b = carteRetournable( c, '?' );
				zone.appendChild( b );
				var num = b.querySelector( '.claira-kibon-dos b' );
				function ouvrir() {
					if ( b.classList.contains( 'is-retournee' ) ) { return; }
					b.classList.remove( 'is-roulette' );
					b.classList.add( 'is-retournee' );
					b.setAttribute( 'aria-label', lecture( c ) );
					vibrer( 20 );
				}
				if ( ! roulette ) { b.addEventListener( 'click', ouvrir ); return; }
				b.classList.add( 'is-roulette' );
				var tic = calme() || c.g === 'p' ? null : setInterval( function () { num.textContent = String( 1 + hasard( 8 ) ); }, 80 );
				minuteurs.push( tic ); // clearTimeout arrête aussi un setInterval
				apres( 900 + 450 * k, function () {
					clearInterval( tic );
					if ( c.g !== 'p' ) { num.textContent = String( c.n ); }
					apres( 180, ouvrir );
					// 1.35.0 (demande de l'utilisateur) : plus d'étape « C'est à moi », le tableau des épreuves (« À faire ») suit le tirage.
					if ( k === tout.length - 1 ) { apres( 900, function () { passage( tout, null, function () {
						return [ bouton( '🎲 Nouveau tirage', tirageAuto ), options.admin ? bouton( '📽 Projeter ce tirage', function () { projeter( main ); } ) : null, boutonLien( main ) ];
					} ); } ); }
				} );
			} );
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( tout ); }, true ) );
			suite.appendChild( bouton( '🎲 Nouveau tirage', tirageAuto ) );
			if ( options.admin ) { suite.appendChild( bouton( '📽 Projeter ce tirage', function () { projeter( main ); } ) ); }
			suite.appendChild( boutonLien( main ) );
			app.appendChild( suite );
			enHaut();
		}

		function boutonLien( main ) {
			var page = options.pageUrl || ( options.admin ? '' : window.location.href.split( '#' )[ 0 ] );
			if ( ! page ) { return null; }
			var b = bouton( '🔗 Copier le lien du tirage', function () {
				var lien = page.split( '#' )[ 0 ] + '#kibon=' + codeDe( main );
				function dit( ok ) { if ( ok ) { b.textContent = '✔ Lien copié'; } else { window.prompt( 'Lien du tirage :', lien ); } }
				if ( navigator.clipboard && navigator.clipboard.writeText ) { navigator.clipboard.writeText( lien ).then( function () { dit( true ); }, function () { dit( false ); } ); } else { dit( false ); }
			} );
			return b;
		}

		/* Passage (1.30.0, demande de l'utilisateur) : comme à un passage fédéral, le candidat fait ses épreuves dans l'ordre
		   qu'il veut. Tableau des épreuves → une épreuve (4 allers-retours ; 1 exécution pour un poomsae) → retour au tableau.
		   1.32.0 : passage( [ carte ], revenir ) = s'entraîner sur une seule carte depuis « Toutes les cartes », puis revenir() à la liste. */
		function passage( main, revenir, extras, finBoutons ) {
			var res = main.map( function () { return null; } ), debut = Date.now();
			function faites() { return res.filter( function ( r ) { return r !== null; } ).length; }
			function tableau() {
				vider();
				app.appendChild( retour() );
				var f = faites();
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: f ? f + ' / ' + main.length + ' épreuves faites : choisis la suivante.' : 'Fais tes épreuves dans l’ordre que tu veux : touche celle par laquelle tu commences.' } ) );
				var zone = el( 'div', { class: 'claira-kibon-main' } );
				main.forEach( function ( c, j ) {
					var etat = res[ j ] === 1 ? '✔ Sue' : ( res[ j ] === 0 ? '↻ À revoir' : 'À faire' );
					var b = carteRetournable( c, '?', { label: lecture( c ) + ', ' + etat } );
					b.classList.add( 'is-retournee' );
					if ( res[ j ] !== null ) { b.classList.add( res[ j ] ? 'is-sue' : 'is-a-revoir' ); }
					b.appendChild( el( 'span', { class: 'claira-kibon-statut', text: etat } ) );
					b.addEventListener( 'click', function () { montrer( j ); } );
					zone.appendChild( b );
				} );
				app.appendChild( zone );
				if ( f ) { app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( 'Terminer le passage', fin ) ] ) ); }
				else if ( extras ) { app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, extras() ) ); }
				enHaut();
			}
			function montrer( j ) {
				vider();
				var c = main[ j ], faits = 0, n = uneFois( c ) ? 1 : ALLERS_RETOURS, i;
				app.appendChild( el( 'p', { class: 'claira-kibon-retour' }, [ revenir ? bouton( '← Retour aux cartes', revenir ) : bouton( '← Toutes les épreuves', tableau ) ] ) );
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: revenir ? 'Entraînement sur cette carte' : 'Épreuve ' + ( j + 1 ) + ' / ' + main.length } ) );
				var grande = el( 'div', { class: 'claira-kibon-grande is-arrivee g-' + c.g }, [ recto( c, 'est-seule' ) ] );
				app.appendChild( grande );
				if ( c.g === 'p' ) {
					var p = c.poomsae;
					if ( p.choix ) {
						app.appendChild( el( 'p', { class: 'claira-kibon-consigne', text: 'Choisis le poomsae que tu proposes au jury :' } ) );
						app.appendChild( el( 'p', { class: 'claira-kibon-dans' }, p.parmi.map( function ( x ) {
							return el( 'button', { type: 'button', class: x === p.cle ? 'is-actif' : '', text: POOMSAE[ x ], onclick: function () { p.cle = x; montrer( j ); } } );
						} ) ) );
					}
					if ( p.cle ) {
						var vp = ( videos.poomsae || {} )[ p.cle ];
						app.appendChild( vp ? voirVideo( vp, POOMSAE[ p.cle ] ) : el( 'p', { class: 'claira-qcm-info', text: 'Pas encore de vidéo de ce poomsae dans la vidéothèque.' } ) );
					}
				} else if ( uneFois( c ) ) {
					// 1.39.0 : vidéo de la carte du module C (TKD Parcours → Vidéos des techniques, « vidéo d'une carte »).
					if ( ( videos.cartes || {} )[ c.id ] ) { app.appendChild( voirVideo( videos.cartes[ c.id ], lecture( c ) ) ); }
				} else {
					if ( L ) { rendreTouchable( grande, c ); }
					if ( ( videos.kibon || {} )[ c.id ] ) { app.appendChild( voirVideo( videos.kibon[ c.id ], 'Kibon ' + nomDan( c.dan ) + ', ' + D.groupes[ c.g ] + ', carte ' + c.n, '▶ Voir l’enchaînement' ) ); }
				}
				var points = el( 'div', { class: 'claira-kibon-points', role: 'group', 'aria-label': uneFois( c ) ? 'Exécution faite' : 'Allers-retours faits' } );
				for ( i = 1; i <= n; i++ ) { points.appendChild( point( i ) ); }
				function point( m ) {
					return el( 'button', { type: 'button', text: String( m ), 'aria-label': ( uneFois( c ) ? 'Exécution ' : 'Aller-retour ' ) + m, onclick: function () {
						faits = faits === m ? m - 1 : m;
						vibrer( faits === n ? 60 : 15 );
						Array.prototype.forEach.call( points.children, function ( x, k ) { x.classList.toggle( 'is-fait', k < faits ); x.setAttribute( 'aria-pressed', k < faits ? 'true' : 'false' ); } );
					} } );
				}
				app.appendChild( el( 'p', { class: 'claira-kibon-consigne', text: c.g === 'p' ? 'Fais le poomsae, puis touche le rond.' : ( uneFois( c ) ? 'Avec ton partenaire, fais l’enchaînement, puis touche le rond.' : 'Allers-retours : touche un rond à chaque fois.' ) } ) );
				app.appendChild( points );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions is-verdict' }, [
					bouton( c.g === 'p' ? '✔ Je le sais' : ( uneFois( c ) ? '✔ Maîtrisé' : '✔ Je la sais' ), function () { noter( j, 1 ); }, true ),
					bouton( '↻ À revoir', function () { noter( j, 0 ); } )
				] ) );
				enHaut();
			}
			function noter( j, v ) {
				res[ j ] = v;
				if ( main[ j ].g !== 'p' ) { etats[ main[ j ].id ] = v; sauver(); }
				if ( revenir ) { revenir(); } else if ( faites() === main.length ) { fin(); } else { tableau(); }
			}
			function fin() {
				vider();
				var bons = res.filter( function ( r ) { return r === 1; } ).length, s = Math.round( ( Date.now() - debut ) / 1000 );
				var tout = bons === main.length;
				app.appendChild( retour() );
				app.appendChild( el( 'div', { class: 'claira-qcm-bilan ' + ( bons >= main.length / 2 ? 'is-reussi' : 'is-echec' ) }, [
					el( 'p', { class: 'claira-kibon-etoiles', 'aria-hidden': 'true', text: '★'.repeat( bons ) + '☆'.repeat( main.length - bons ) } ),
					el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + main.length } ),
					el( 'p', { text: ( tout ? 'Bravo, passage complet !' : 'Épreuves sues dans ce tirage.' ) + ' ' + Math.floor( s / 60 ) + ' min ' + ( s % 60 ) + ' s' } )
				] ) );
				if ( tout && ! calme() ) { fete(); }
				var rates = main.filter( function ( c, j ) { return res[ j ] !== 1; } );
				if ( finBoutons ) { app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ rates.length ? bouton( '🔁 Refaire les épreuves à revoir', function () { passage( rates, null, null, finBoutons ); }, true ) : null ].concat( finBoutons() ) ) ); enHaut(); return; }
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					rates.length ? bouton( '🔁 Refaire les épreuves à revoir', function () { passage( rates ); }, true ) : null,
					bouton( '🎴 Nouveau tirage', function () { tirage(); }, ! rates.length ),
					bouton( '🎲 Tirage automatique', tirageAuto )
				] ) );
				enHaut();
			}
			if ( revenir ) { montrer( 0 ); } else { tableau(); }
		}

		/* Passage : toucher une technique ouvre sa traduction sous la carte. */
		function rendreTouchable( grande, c ) {
			var zone = el( 'div', { class: 'claira-kibon-sens', 'aria-live': 'polite' }, [ el( 'p', { class: 'claira-kibon-consigne', text: 'Touche une technique pour voir sa traduction.' } ) ] );
			grande.parentNode.insertBefore( zone, grande.nextSibling );
			var noeuds = [ grande.querySelector( '.claira-kibon-depart' ) ].concat( Array.prototype.slice.call( grande.querySelectorAll( '.claira-kibon-etapes > span' ) ) );
			[ D.depart[ c.g ] ].concat( c.etapes ).forEach( function ( t, i ) {
				if ( ! L.techniques[ t ] ) { return; }
				var n = noeuds[ i ];
				function ouvrir() {
					noeuds.forEach( function ( x ) { x.classList.toggle( 'is-ouvert', x === n ); } );
					zone.innerHTML = '';
					zone.appendChild( fiche( t ) );
					// 1.28.0 : vidéo de la technique (vidéothèque, thème « Techniques »), même clé que claira_tkd_cle_technique().
					var v = ( videos.techniques || {} )[ String( t ).normalize( 'NFD' ).replace( /[^a-z]/gi, '' ).toUpperCase() ];
					if ( v ) { zone.appendChild( voirVideo( v, t ) ); }
				}
				n.setAttribute( 'role', 'button' );
				n.setAttribute( 'tabindex', '0' );
				n.classList.add( 'est-touchable' );
				n.addEventListener( 'click', ouvrir );
				n.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); ouvrir(); } } );
			} );
		}

		/* Poomsae du Dan : imposés, proposé, tiré au sort ; vidéos de la vidéothèque du club. */
		/* Module C (1.38.0) : Hanbon kyorugi et Hosinsul. Les ripostes sont libres : la carte donne l'attaque, le candidat
		   travaille sa réponse avec un partenaire et se note (« Maîtrisé » / « À revoir », gardé sur l'appareil). */
		function moduleC() {
			vider();
			app.appendChild( retour() );
			var choix = el( 'div', { class: 'claira-kibon-dans', role: 'group', 'aria-label': 'Choix du Dan' } );
			[ 1, 2, 3, 4, 5 ].forEach( function ( d ) {
				choix.appendChild( el( 'button', { type: 'button', class: d === dan ? 'is-actif' : '', 'aria-pressed': d === dan ? 'true' : 'false', text: nomDan( d ), onclick: function () { dan = d; sauver(); moduleC(); } } ) );
			} );
			app.appendChild( choix );
			function finC() { return [ bouton( '← Hanbon et Hosinsul', moduleC ) ]; }
			function etat( c ) { return ( ( videos.cartes || {} )[ c.id ] ? ' 🎬' : '' ) + ( etats[ c.id ] === 1 ? ' ✔' : ( etats[ c.id ] === 0 ? ' ↻' : '' ) ); }
			function ligne( c ) {
				return el( 'li', {}, [ el( 'button', { type: 'button', class: 'claira-kibon-lien', text: ( c.g === 'k' ? 'Contre ' + c.n + ' : ' + c.titre : c.n + '. ' + c.attaque ) + etat( c ), onclick: function () { passage( [ c ], moduleC ); } } ) ] );
			}
			var h = OPP.hosinsul[ dan ], hb = OPP.hanbon;

			app.appendChild( el( 'h4', { class: 'claira-kibon-titre g-k', text: 'Hanbon kyorugi – 20 points' } ) );
			app.appendChild( el( 'p', { text: 'Avec un partenaire désigné, 6 contres dans l’ordre et à la suite sur l’attaque ' + hb.attaque + ' (' + hb.attaqueFr + ') : 2 avec au moins une technique de membre supérieur, 2 avec au moins un coup de pied au sol, 2 avec un coup de pied sauté. Les mêmes pour tous les Dan.' } ) );
			app.appendChild( el( 'ol', { class: 'claira-kibon-liste-c' }, cartesHanbon().map( ligne ) ) );
			app.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Le jury note : ' + hb.criteres + ' ' + hb.seniors } ) );
			app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( '🤝 Faire les 6 contres', function () { passage( cartesHanbon(), null, null, finC ); }, true ) ] ) );

			app.appendChild( el( 'h4', { class: 'claira-kibon-titre g-h', text: 'Hosinsul ' + nomDan( dan ) + ' – 20 points' } ) );
			app.appendChild( el( 'p', { text: 'Gestes de self-défense libres, seules les attaques sont codifiées. 5 enchaînements dans l’ordre et à la suite' + ( h.consigne ? ' — ' + h.consigne.toLowerCase() + ' :' : ' :' ) } ) );
			app.appendChild( el( 'ol', { class: 'claira-kibon-liste-c' }, cartesHosinsul( dan ).map( ligne ) ) );
			if ( h.rappel ) {
				var avant = [], d;
				for ( d = 1; d < dan; d++ ) { avant = avant.concat( cartesHosinsul( d ) ); }
				app.appendChild( el( 'p', { text: '+ ' + h.rappel + ' techniques du programme ' + ( dan === 2 ? 'du 1er Dan' : 'des Dan précédents' ) + ', demandées par le jury (' + avant.length + ' possibles) :' } ) );
				var plus = el( 'details', { class: 'claira-kibon-plus' }, [ el( 'summary', { text: 'Voir les ' + avant.length + ' attaques des Dan précédents' } ), el( 'ol', { class: 'claira-kibon-liste-c' }, avant.map( function ( c ) {
					var li = ligne( c ); li.firstChild.textContent = nomDan( c.dan ) + ' – ' + li.firstChild.textContent; return li;
				} ) ) ] );
				app.appendChild( plus );
			}
			app.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Le jury note : ' + OPP.hosinsulCriteres + ' ' + OPP.binomes } ) );
			app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( h.rappel ? '🛡 Passage Hosinsul (le hasard joue le jury)' : '🛡 Faire les 5 enchaînements', function () { passage( passageHosinsul( dan ), null, null, finC ); }, true ) ] ) );
			app.appendChild( el( 'p', { class: 'claira-qcm-source', text: 'Source : règlement des Dan de la CSDGE FFTDA (amendé le 21/11/2024) et tableau de synthèse des examens de Dan (19/09/2025), fftda.fr, réglementation. La FFTDA ne publie pas de ripostes types : elles sont libres et se travaillent avec l’entraîneur.' } ) );
			enHaut();
		}

		function poomsae() {
			var tirage2 = tirerPoomsae( dan ), tousVus = false;
			function dessiner( anime ) {
				vider();
				app.appendChild( retour() );
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', text: 'Poomsae du ' + nomDan( dan ) + ' : 20 points chacun.' } ) );
				tirage2.forEach( function ( p ) {
					var nom = el( 'p', { class: 'claira-kibon-poomsae-nom', text: p.cle ? POOMSAE[ p.cle ] : '' } );
					var corps = el( 'div' );
					var bloc = el( 'article', { class: 'claira-kibon-poomsae' }, [ el( 'p', { class: 'claira-kibon-poomsae-role', text: p.role } ), nom, corps ] );
					app.appendChild( bloc );
					function video() {
						corps.innerHTML = '';
						if ( p.choix ) {
							corps.appendChild( el( 'p', { class: 'claira-kibon-dans' }, p.parmi.map( function ( k ) {
								return el( 'button', { type: 'button', class: k === p.cle ? 'is-actif' : '', text: POOMSAE[ k ], onclick: function () { p.cle = k; nom.textContent = POOMSAE[ k ]; video(); } } );
							} ) ) );
						}
						if ( ! p.cle ) { return; }
						var v = ( videos.poomsae || {} )[ p.cle ];
						corps.appendChild( v ? voirVideo( v, POOMSAE[ p.cle ] ) : el( 'p', { class: 'claira-qcm-info', text: 'Pas encore de vidéo dans la vidéothèque.' } ) );
					}
					if ( anime && p.tire && ! calme() ) {
						nom.classList.add( 'is-roulette' );
						var tic = setInterval( function () { nom.textContent = POOMSAE[ p.parmi[ hasard( p.parmi.length ) ] ]; }, 90 );
						minuteurs.push( tic );
						apres( 1500, function () { clearInterval( tic ); nom.classList.remove( 'is-roulette' ); nom.textContent = POOMSAE[ p.cle ]; vibrer( 20 ); video(); } );
					} else { video(); }
				} );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					bouton( '🎲 Nouveau tirage', function () { tirage2 = tirerPoomsae( dan ); dessiner( true ); }, true ),
					bouton( tousVus ? 'Masquer la liste' : 'Voir tous les poomsae du programme', function () { tousVus = ! tousVus; dessiner( false ); } )
				] ) );
				if ( tousVus ) {
					var vus = {};
					EXAMEN[ dan ].forEach( function ( e ) { e.parmi.forEach( function ( k ) { vus[ k ] = true; } ); } );
					Object.keys( POOMSAE ).filter( function ( k ) { return vus[ k ]; } ).forEach( function ( k ) {
						var v = ( videos.poomsae || {} )[ k ];
						app.appendChild( el( 'article', { class: 'claira-kibon-poomsae' }, [ el( 'p', { class: 'claira-kibon-poomsae-nom', text: POOMSAE[ k ] } ), v ? voirVideo( v, POOMSAE[ k ] ) : el( 'p', { class: 'claira-qcm-info', text: 'Pas encore de vidéo dans la vidéothèque.' } ) ] ) );
					} );
				}
				app.appendChild( el( 'p', { class: 'claira-qcm-source', text: 'Programme : règlement CSDGE FFTDA (annexe 1). Vidéos : vidéothèque du club. En cas d’erreur de diagramme, le jury demande une nouvelle exécution, notée sur 10.' } ) );
			}
			dessiner( true );
			enHaut();
		}

		function avertissement() {
			return el( 'p', { class: 'claira-qcm-source', text: 'Traductions rédigées pour le club, non officielles. « à confirmer » : sens à vérifier avec un entraîneur.' } );
		}

		/* Lexique du Dan choisi, avec recherche dans les deux langues. */
		function lexique() {
			vider();
			app.appendChild( retour() );
			var champ = el( 'input', { type: 'search', class: 'claira-qcm-champ', placeholder: 'Mot coréen ou français…', 'aria-label': 'Chercher dans le lexique', oninput: dessiner } );
			app.appendChild( el( 'p', {}, [ champ ] ) );
			var zone = el( 'div' );
			app.appendChild( zone );
			app.appendChild( avertissement() );
			function net( s ) { return s.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).replace( /’/g, "'" ); }
			function dessiner() {
				var q = net( champ.value.trim() ), n = 0;
				zone.innerHTML = '';
				[ [ 'Mots', motsDe( dan ), L.mots ], [ 'Techniques', techniquesDe( dan ), L.techniques ] ].forEach( function ( p ) {
					var l = p[ 1 ].filter( function ( k ) { return ! q || net( k + ' ' + p[ 2 ][ k ] ).indexOf( q ) !== -1; } );
					if ( ! l.length ) { return; }
					n += l.length;
					zone.appendChild( el( 'h4', { class: 'claira-kibon-titre', text: p[ 0 ] + ' du ' + nomDan( dan ) + ' (' + l.length + ')' } ) );
					zone.appendChild( el( 'dl', { class: 'claira-kibon-lexique' }, l.map( function ( k ) {
						var doute = p[ 2 ] === L.mots ? L.doutes.indexOf( k ) !== -1 : incertain( k );
						return el( 'div', {}, [ el( 'dt', { text: k } ), el( 'dd', {}, [ p[ 2 ][ k ], doute ? badge() : null ] ) ] );
					} ) ) );
				} );
				if ( ! n ) { zone.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Rien trouvé dans le lexique du ' + nomDan( dan ) + '.' } ) ); }
			}
			dessiner();
			enHaut();
		}

		/* Quiz : choix de ce qu'on révise et du sens, puis 10 questions à réponse immédiate. */
		function quiz() {
			vider();
			app.appendChild( retour() );
			function liste2( options2 ) { return el( 'select', { class: 'claira-qcm-select' }, options2.map( function ( o ) { return el( 'option', { value: o[ 0 ], text: o[ 1 ] } ); } ) ); }
			var quoi = liste2( [ [ 'techniques', 'Techniques entières' ], [ 'mots', 'Mots seuls' ] ] );
			var sens = liste2( [ [ 'mixte', 'Les deux sens, mélangés' ], [ 'co', 'Coréen → français' ], [ 'fr', 'Français → coréen' ] ] );
			app.appendChild( el( 'div', { class: 'claira-qcm-accueil' }, [
				el( 'p', { text: 'Quiz de terminologie du ' + nomDan( dan ) + ' : 10 questions tirées au hasard, 4 réponses.' } ),
				el( 'p', { class: 'claira-qcm-ligne' }, [ quoi, sens, bouton( '▶ Commencer', function () {
					jouer( questionsQuiz( dan, quoi.value, sens.value, 10 ), function () { return questionsQuiz( dan, quoi.value, sens.value, 10 ); } );
				}, true ) ] )
			] ) );
			app.appendChild( avertissement() );
			enHaut();
		}

		function jouer( questions, nouvelles ) {
			var k = 0, bons = 0, rates = [];
			function montrer() {
				var q = questions[ k ], repondu = false;
				vider();
				app.appendChild( retour() );
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', text: 'Question ' + ( k + 1 ) + ' / ' + questions.length + ' – ' + bons + ' juste' + ( bons > 1 ? 's' : '' ) } ) );
				app.appendChild( el( 'p', { class: 'claira-kibon-question', text: q.versFr ? q.cle : q.dico[ q.cle ] } ) );
				var zone = el( 'div', { class: 'claira-qcm-propositions' } );
				var suite = el( 'div', { class: 'claira-kibon-actions', 'aria-live': 'polite' } );
				var boutons = q.choix.map( function ( c ) {
					var b = el( 'button', { type: 'button', class: 'claira-qcm-proposition', text: q.versFr ? q.dico[ c ] : c, onclick: function () {
						if ( repondu ) { return; }
						repondu = true;
						var juste = c === q.cle;
						boutons.forEach( function ( x, i ) { x.disabled = true; if ( q.choix[ i ] === q.cle ) { x.classList.add( 'is-bonne' ); } } );
						if ( juste ) { bons++; vibrer( 20 ); } else { b.classList.add( 'is-fausse' ); rates.push( q ); vibrer( [ 40, 60, 40 ] ); }
						suite.appendChild( el( 'strong', { class: 'claira-kibon-verdict ' + ( juste ? 'est-juste' : 'est-faux' ), text: juste ? '✔ Juste' : '✘ ' + q.cle + ' : ' + q.dico[ q.cle ] } ) );
						var suivant = bouton( k + 1 < questions.length ? 'Suivante ▶' : 'Voir le résultat', function () { k++; if ( k < questions.length ) { montrer(); } else { fin(); } }, true );
						suite.appendChild( suivant );
						suivant.focus( { preventScroll: true } );
					} } );
					return b;
				} );
				boutons.forEach( function ( b ) { zone.appendChild( b ); } );
				app.appendChild( zone );
				app.appendChild( suite );
				if ( ! k ) { enHaut(); }
			}
			function fin() {
				vider();
				app.appendChild( retour() );
				app.appendChild( el( 'div', { class: 'claira-qcm-bilan ' + ( bons >= questions.length / 2 ? 'is-reussi' : 'is-echec' ) }, [
					el( 'p', { class: 'claira-kibon-etoiles', 'aria-hidden': 'true', text: '★'.repeat( bons ) + '☆'.repeat( questions.length - bons ) } ),
					el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + questions.length } )
				] ) );
				if ( bons === questions.length && ! calme() ) { fete(); }
				if ( rates.length ) {
					app.appendChild( el( 'h4', { class: 'claira-kibon-titre', text: 'À retenir' } ) );
					app.appendChild( el( 'dl', { class: 'claira-kibon-lexique' }, rates.map( function ( q ) {
						return el( 'div', {}, [ el( 'dt', { text: q.cle } ), el( 'dd', { text: q.dico[ q.cle ] } ) ] );
					} ) ) );
				}
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					rates.length ? bouton( '🔁 Refaire mes erreurs', function () { jouer( melanger( rates ), nouvelles ); }, true ) : null,
					bouton( '❓ Nouveau quiz', function () { jouer( nouvelles(), nouvelles ); }, ! rates.length )
				] ) );
				enHaut();
			}
			montrer();
		}

		function fete() {
			var zone = el( 'div', { class: 'claira-kibon-fete', 'aria-hidden': 'true' } ), i, p;
			for ( i = 0; i < 36; i++ ) {
				p = el( 'i', {} );
				p.style.left = hasard( 100 ) + '%';
				p.style.animationDelay = ( hasard( 80 ) / 100 ) + 's';
				p.style.background = [ '#D4000F', '#f0b400', '#1f7a3a', '#1b5fa8' ][ hasard( 4 ) ];
				zone.appendChild( p );
			}
			app.appendChild( zone );
			apres( 3200, function () { zone.remove(); } );
		}

		/* Toutes les cartes (ou seulement « à revoir »), visibles ou à retourner. */
		function liste( seulementRevoir, focus, cacher ) {
			vider();
			app.appendChild( retour() );
			var cachees = el( 'input', { type: 'checkbox', onchange: dessiner } );
			cachees.checked = !! cacher;
			app.appendChild( el( 'label', { class: 'claira-qcm-filtre' }, [ cachees, ' Cacher les enchaînements (je les récite, puis je retourne la carte)' ] ) );
			var zone = el( 'div' );
			app.appendChild( zone );
			function dessiner() {
				zone.innerHTML = '';
				ORDRE.forEach( function ( g ) {
					var l = cartesDe( dan ).filter( function ( c ) { return c.g === g && ( ! seulementRevoir || etats[ c.id ] === 0 ); } );
					if ( ! l.length ) { return; }
					zone.appendChild( el( 'h4', { class: 'claira-kibon-titre g-' + g, text: D.groupes[ g ] } ) );
					var grille = el( 'div', { class: 'claira-kibon-main' } );
					l.forEach( function ( c ) {
						var b = carteRetournable( c, String( c.n ), { label: COURT[ g ] + ', carte ' + c.n + ' face cachée' } );
						// 1.32.0 : carte retournée → « M’entraîner » (allers-retours, traductions, Je la sais / À revoir), retour à la liste au même endroit.
						var go = bouton( '▶ M’entraîner', function () { passage( [ c ], function () {
							if ( seulementRevoir && ! cartesDe( dan ).some( function ( x ) { return etats[ x.id ] === 0; } ) ) { accueil(); } else { liste( seulementRevoir, c.id, cachees.checked ); }
						} ); } );
						go.classList.add( 'claira-kibon-entrainer' );
						if ( etats[ c.id ] !== undefined ) {
							b.classList.add( etats[ c.id ] ? 'is-sue' : 'is-a-revoir' );
							b.appendChild( el( 'span', { class: 'claira-kibon-statut', text: etats[ c.id ] ? '✔ Sue' : '↻ À revoir' } ) );
						}
						function etat() {
							var vue = b.classList.contains( 'is-retournee' );
							b.setAttribute( 'aria-label', vue ? lecture( c ) : COURT[ g ] + ', carte ' + c.n + ' face cachée' );
							go.hidden = ! vue;
						}
						if ( ! cachees.checked ) { b.classList.add( 'is-retournee' ); }
						b.addEventListener( 'click', function () { b.classList.toggle( 'is-retournee' ); etat(); } );
						etat();
						grille.appendChild( el( 'div', { class: 'claira-kibon-case', 'data-carte': c.id }, [ b, go ] ) );
					} );
					zone.appendChild( grille );
				} );
				// 1.30.1 : poomsae de l'examen du Dan, imposés et ceux qui peuvent sortir (règlement CSDGE).
				if ( seulementRevoir ) { return; }
				zone.appendChild( el( 'h4', { class: 'claira-kibon-titre g-p', text: 'Poomsae' } ) );
				zone.appendChild( el( 'p', { class: 'claira-kibon-consigne', text: 'Les imposés du ' + nomDan( dan ) + ', puis tous ceux qui peuvent sortir au tirage au sort ou être proposés par le candidat.' } ) );
				var gp = el( 'div', { class: 'claira-kibon-main' } );
				EXAMEN[ dan ].forEach( function ( e, i ) {
					e.parmi.forEach( function ( k ) {
						var c = { id: 'L' + dan + '-' + i + '-' + k, dan: dan, g: 'p', poomsae: { role: e.role, parmi: e.parmi, cle: k } };
						var dosTexte = e.choix ? 'Au choix' : ( e.parmi.length > 1 ? 'Au sort' : 'Imposé' );
						var b = carteRetournable( c, dosTexte, { label: 'Poomsae, ' + dosTexte.toLowerCase() + ', face cachée' } );
						function etat() { b.setAttribute( 'aria-label', b.classList.contains( 'is-retournee' ) ? lecture( c ) : 'Poomsae, ' + dosTexte.toLowerCase() + ', face cachée' ); }
						if ( ! cachees.checked ) { b.classList.add( 'is-retournee' ); }
						b.addEventListener( 'click', function () { b.classList.toggle( 'is-retournee' ); etat(); } );
						etat();
						var v = ( videos.poomsae || {} )[ k ];
						gp.appendChild( el( 'div', {}, [ b, v ? voirVideo( v, POOMSAE[ k ], '▶ Vidéo' ) : null ] ) );
					} );
				} );
				zone.appendChild( gp );
			}
			dessiner();
			if ( seulementRevoir ) {
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( '▶ Travailler ces cartes', function () {
					passage( melanger( cartesDe( dan ).filter( function ( c ) { return etats[ c.id ] === 0; } ) ) );
				}, true ) ] ) );
			}
			if ( focus ) {
				var cible = app.querySelector( '[data-carte="' + focus + '"]' );
				if ( cible ) { cible.scrollIntoView( { block: 'center' } ); return; }
			}
			enHaut();
		}

		/* Arrivée par un lien de tirage. */
		var ad = codeAdresse();
		var mainLien = ad && mainDuCode( ad.code );
		if ( mainLien ) { dan = mainLien[ 0 ].dan; montrerMain( mainLien, false ); } else { accueil(); }

		return { fermer: function () { demonte = true; vider(); } };
	}

	/* ---- Impression : 8 cartes par feuille A4, à découper ---- */

	function imprimer( cartes ) {
		var zone = document.getElementById( 'claira-qcm-impression' ) || document.body.appendChild( el( 'div', { id: 'claira-qcm-impression' } ) );
		zone.innerHTML = '';
		for ( var i = 0; i < cartes.length; i += 8 ) {
			zone.appendChild( el( 'div', { class: 'claira-kibon-feuille' }, cartes.slice( i, i + 8 ).map( function ( c ) {
				return el( 'div', { class: 'claira-kibon-imprimee g-' + c.g }, [ recto( c, 'est-seule' ) ] );
			} ) ) );
		}
		document.body.classList.add( 'claira-qcm-imprime' );
		var fini = function () { document.body.classList.remove( 'claira-qcm-imprime' ); window.removeEventListener( 'afterprint', fini ); };
		window.addEventListener( 'afterprint', fini );
		window.print();
	}

	/* ---- Projection plein écran : une carte à la fois, retournée à la demande ---- */

	function projeter( main ) {
		var k = 0, visible = false;
		var corps = el( 'div', { class: 'claira-qcm-projection-corps' } );
		var pied = el( 'div', { class: 'claira-qcm-projection-pied' } );
		var ecran = el( 'div', { class: 'claira-qcm-projection claira-kibon-projection', tabindex: '-1' }, [
			el( 'div', { class: 'claira-qcm-projection-tete' }, [ el( 'span', { text: 'Kibon – ' + nomDan( main[ 0 ].dan ) } ),
				el( 'button', { type: 'button', class: 'claira-qcm-fermer', text: '✕', title: 'Fermer (Échap)', onclick: fermer } ) ] ),
			corps, pied
		] );
		document.body.appendChild( ecran );
		if ( ecran.requestFullscreen ) { ecran.requestFullscreen().catch( function () {} ); }
		ecran.focus();
		function montrer() {
			var c = main[ k ];
			corps.innerHTML = '';
			corps.appendChild( el( 'p', { class: 'claira-qcm-projection-num', text: 'Carte ' + ( k + 1 ) + ' / ' + main.length } ) );
			var b = carteRetournable( c, '?' );
			b.addEventListener( 'click', basculer );
			corps.appendChild( b );
			if ( visible ) { void b.offsetWidth; b.classList.add( 'is-retournee' ); }
			pied.innerHTML = '';
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: '◀', disabled: k === 0, onclick: function () { aller( -1 ); } } ) );
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn claira-qcm-btn-principal', text: 'Retourner la carte (Espace)', onclick: basculer } ) );
			pied.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: '▶', disabled: k === main.length - 1, onclick: function () { aller( 1 ); } } ) );
		}
		function aller( d ) { k = Math.max( 0, Math.min( main.length - 1, k + d ) ); visible = false; montrer(); }
		function basculer() {
			visible = ! visible;
			corps.querySelector( '.claira-kibon-carte' ).classList.toggle( 'is-retournee', visible );
		}
		function clavier( e ) {
			if ( e.key === 'ArrowRight' || e.key === 'PageDown' ) { aller( 1 ); }
			else if ( e.key === 'ArrowLeft' || e.key === 'PageUp' ) { aller( -1 ); }
			else if ( e.key === ' ' ) { e.preventDefault(); basculer(); }
			else if ( e.key === 'Escape' && ! document.fullscreenElement ) { fermer(); }
		}
		function fermer() {
			document.removeEventListener( 'keydown', clavier );
			if ( document.fullscreenElement ) { document.exitFullscreen().catch( function () {} ); }
			ecran.remove();
		}
		document.addEventListener( 'keydown', clavier );
		montrer();
	}

	if ( ! D ) { return; }
	window.ClairaKibon = { monter: monter, demande: function () { return !! codeAdresse(); }, mainDuCode: mainDuCode, codeDe: codeDe, hasard: hasard, questionsQuiz: questionsQuiz, tirerPoomsae: tirerPoomsae };

	/* Tableau de bord : <div class="claira-kibon-admin" data-page="…"> */
	function init() {
		document.querySelectorAll( '.claira-kibon-admin' ).forEach( function ( n ) {
			var v = {};
			try { v = JSON.parse( n.getAttribute( 'data-videos' ) || '{}' ); } catch ( e ) { /* sans vidéo */ }
			monter( n, { admin: true, pageUrl: n.getAttribute( 'data-page' ) || '', videos: v } );
		} );
		// Formulaire des vidéos : nom de chaque carte.
		document.querySelectorAll( '[data-kibon-carte]' ).forEach( function ( n ) {
			var m = /^([1-5])([sim])([1-8])$/.exec( n.getAttribute( 'data-kibon-carte' ) );
			if ( m ) { n.textContent = m[ 3 ] + '. ' + carte( +m[ 1 ], m[ 2 ], +m[ 3 ] ).etapes.join( ' – ' ); }
		} );
	}
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', init ); } else { init(); }
}() );
