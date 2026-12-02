/**
 * Claira TKD Parcours : Kibon (examen Dan FFTDA, module A).
 * Tirage au sort des cartes comme à l'examen, cartes à retourner, impression et projection.
 * Utilisé par l'onglet « Kibon » de [claira_qcm_dan] (voir qcm-dan.js) et par TKD Parcours > QCM Dan.
 * Données : data/kibon-dan.js. Tout se passe dans le navigateur, rien n'est envoyé au site.
 */
( function () {
	'use strict';

	var D = window.ClairaKibonDonnees;
	var ORDRE = [ 's', 'i', 'm' ];
	var COURT = { s: 'Membres supérieurs', i: 'Membres inférieurs', m: 'Mixte' };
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

	function contenu( c ) {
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
	function lecture( c ) { return D.groupes[ c.g ] + ', carte ' + c.n + ' : ' + c.etapes.join( ', ' ); }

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
		function retour() { return el( 'p', { class: 'claira-kibon-retour' }, [ bouton( '← Kibon ' + nomDan( dan ), accueil ) ] ); }
		function enHaut() { app.scrollIntoView( { behavior: calme() ? 'auto' : 'smooth', block: 'start' } ); }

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
			app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
				bouton( '🎴 Je tire mes cartes', function () { tirage(); }, true ),
				bouton( '🎲 Tirage automatique', function () { tirageAuto(); } ),
				bouton( '📚 Toutes les cartes', function () { liste( false ); } ),
				revoir.length ? bouton( '🔁 À revoir (' + revoir.length + ')', function () { liste( true ); } ) : null
			] ) );
			if ( options.admin ) {
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					bouton( '🖨 Imprimer les 24 cartes', function () { imprimer( toutes ); } ),
					bouton( '📽 Projeter un tirage', function () { projeter( tirer() ); } )
				] ) );
			} else {
				app.appendChild( el( 'p', { class: 'claira-kibon-progres' }, [
					el( 'span', { class: 'claira-kibon-jauge' }, [ el( 'span', { style: 'width:' + Math.round( 100 * sues / toutes.length ) + '%' } ) ] ),
					el( 'span', { text: sues + ' carte' + ( sues > 1 ? 's' : '' ) + ' sue' + ( sues > 1 ? 's' : '' ) + ' sur ' + toutes.length } )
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
			function total() { return main.s.length + main.i.length + main.m.length; }
			function maj() {
				var reste = 6 - total();
				compte.textContent = reste ? 'Touche 2 cartes dans chaque groupe : encore ' + reste + ' à tirer.' : 'Tes 6 cartes sont tirées !';
				suite.hidden = reste > 0;
				if ( ! reste ) { apres( 700, function () { suite.scrollIntoView( { behavior: calme() ? 'auto' : 'smooth', block: 'center' } ); } ); }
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
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( main.s.concat( main.i, main.m ) ); }, true ) );
			suite.appendChild( bouton( '🔀 Remélanger', tirage ) );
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
			main.forEach( function ( c, k ) {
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
				var tic = calme() ? null : setInterval( function () { num.textContent = String( 1 + hasard( 8 ) ); }, 80 );
				minuteurs.push( tic ); // clearTimeout arrête aussi un setInterval
				apres( 900 + 450 * k, function () {
					clearInterval( tic );
					num.textContent = String( c.n );
					apres( 180, ouvrir );
					if ( k === main.length - 1 ) { apres( 900, function () { compte.textContent = 'Tes 6 cartes sont tirées !'; suite.hidden = false; } ); }
				} );
			} );
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( main ); }, true ) );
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

		/* Passage : une carte à la fois, 4 allers-retours à cocher, puis « je sais » ou « à revoir ». */
		function passage( main ) {
			var k = 0, bilan = [], debut = Date.now();
			function montrer() {
				vider();
				var c = main[ k ], faits = 0;
				app.appendChild( retour() );
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: 'Carte ' + ( k + 1 ) + ' / ' + main.length } ) );
				app.appendChild( el( 'div', { class: 'claira-kibon-grande is-arrivee g-' + c.g }, [ recto( c, 'est-seule' ) ] ) );
				var points = el( 'div', { class: 'claira-kibon-points', role: 'group', 'aria-label': 'Allers-retours faits' } );
				var i;
				for ( i = 1; i <= ALLERS_RETOURS; i++ ) { points.appendChild( point( i ) ); }
				function point( n ) {
					return el( 'button', { type: 'button', text: String( n ), 'aria-label': 'Aller-retour ' + n, onclick: function () {
						faits = faits === n ? n - 1 : n;
						vibrer( faits === ALLERS_RETOURS ? 60 : 15 );
						Array.prototype.forEach.call( points.children, function ( p, j ) { p.classList.toggle( 'is-fait', j < faits ); p.setAttribute( 'aria-pressed', j < faits ? 'true' : 'false' ); } );
					} } );
				}
				app.appendChild( el( 'p', { class: 'claira-kibon-consigne', text: 'Allers-retours : touche un rond à chaque fois.' } ) );
				app.appendChild( points );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions is-verdict' }, [
					bouton( '✔ Je la sais', function () { noter( 1 ); }, true ),
					bouton( '↻ À revoir', function () { noter( 0 ); } )
				] ) );
				enHaut();
			}
			function noter( v ) {
				etats[ main[ k ].id ] = v;
				bilan.push( v );
				sauver();
				k++;
				if ( k < main.length ) { montrer(); } else { fin(); }
			}
			function fin() {
				vider();
				var bons = bilan.filter( Boolean ).length, s = Math.round( ( Date.now() - debut ) / 1000 );
				var tout = bons === main.length;
				app.appendChild( retour() );
				app.appendChild( el( 'div', { class: 'claira-qcm-bilan ' + ( bons >= main.length / 2 ? 'is-reussi' : 'is-echec' ) }, [
					el( 'p', { class: 'claira-kibon-etoiles', 'aria-hidden': 'true', text: '★'.repeat( bons ) + '☆'.repeat( main.length - bons ) } ),
					el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + main.length } ),
					el( 'p', { text: ( tout ? 'Bravo, tirage complet !' : 'Cartes sues dans ce tirage.' ) + ' ' + Math.floor( s / 60 ) + ' min ' + ( s % 60 ) + ' s' } )
				] ) );
				if ( tout && ! calme() ) { fete(); }
				var rates = main.filter( function ( c, j ) { return ! bilan[ j ]; } );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					rates.length ? bouton( '🔁 Refaire les cartes à revoir', function () { passage( rates ); }, true ) : null,
					bouton( '🎴 Nouveau tirage', function () { tirage(); }, ! rates.length ),
					bouton( '🎲 Tirage automatique', tirageAuto )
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
		function liste( seulementRevoir ) {
			vider();
			app.appendChild( retour() );
			var cachees = el( 'input', { type: 'checkbox', onchange: dessiner } );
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
						function etat() { b.setAttribute( 'aria-label', b.classList.contains( 'is-retournee' ) ? lecture( c ) : COURT[ g ] + ', carte ' + c.n + ' face cachée' ); }
						if ( ! cachees.checked ) { b.classList.add( 'is-retournee' ); }
						b.addEventListener( 'click', function () { b.classList.toggle( 'is-retournee' ); etat(); } );
						etat();
						grille.appendChild( b );
					} );
					zone.appendChild( grille );
				} );
			}
			dessiner();
			if ( seulementRevoir ) {
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( '▶ Travailler ces cartes', function () {
					passage( melanger( cartesDe( dan ).filter( function ( c ) { return etats[ c.id ] === 0; } ) ) );
				}, true ) ] ) );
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
	window.ClairaKibon = { monter: monter, demande: function () { return !! codeAdresse(); }, mainDuCode: mainDuCode, codeDe: codeDe, hasard: hasard };

	/* Tableau de bord : <div class="claira-kibon-admin" data-page="…"> */
	function init() {
		document.querySelectorAll( '.claira-kibon-admin' ).forEach( function ( n ) {
			monter( n, { admin: true, pageUrl: n.getAttribute( 'data-page' ) || '' } );
		} );
	}
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', init ); } else { init(); }
}() );
