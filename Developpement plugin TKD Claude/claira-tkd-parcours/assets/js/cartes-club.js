/**
 * Claira TKD Parcours : cartes de révision des keups (jeu du club, 1.19.0 ; lien de l'application 1.19.1).
 * Le candidat choisit sa catégorie et son grade visé, puis tire ses cartes parmi les grades déjà acquis :
 * Débutant, Milieu, Rouges (1.40.0) : 2 bras, 2 jambes, 1 mixte (sans Joutchoum Seugui) et le poomsae imposé (Ado-Adulte : + 1 poomsae tiré).
 * Ado-Adulte dès le 3e keup acquis (1.22.0) : cartes de Kibon FFTDA du 1er Dan, 2 + 2 + 2, et 1 poomsae du club.
 * Chaque carte part de Tchoumbi Seugui (Kyorugui Tchoumbi Seugui pour les jambes), comme les cartes FFTDA.
 * Shortcode [claira_cartes_club]. Données : data/cartes-club.js. Tout reste dans le navigateur : rien n'est envoyé au site.
 */
( function () {
	'use strict';

	var D = window.ClairaCartesClub;
	if ( ! D ) { return; }
	var CLE = 'claira-cartes-club';
	var COULEUR = { B: 's', J: 'i', M: 'm', P: 'p' }; // couleurs du Kibon (kibon-dan.css) + poomsae (cartes-club.css)
	var COURT = { B: 'Bras', J: 'Jambes', M: 'Mixte', P: 'Poomsae', BJ: 'Bras ou jambes' };
	var JANG = [ '', 'Il', 'Y', 'Sam', 'Sa', 'Oh', 'Yuk', 'Tchil', 'Pal' ];
	var L = window.ClairaCartesLexique || null; // lexique des keups (1.21.0, data/cartes-club-lexique.js) : facultatif

	/* ---- Lexique : traduction d'une technique touchée (même rendu que le Kibon Dan) ---- */

	function cleMot( m ) { return m.toLowerCase(); }
	/** Lexique (club ou Kibon FFTDA) : { techniques, fiche( technique ) }, ou null s'il n'est pas chargé. */
	function lexique( src ) {
		if ( ! src || ! src.mots || ! src.techniques ) { return null; }
		var mots = {}, doutes = ( src.doutes || [] ).map( cleMot );
		Object.keys( src.mots ).forEach( function ( k ) { mots[ cleMot( k ) ] = [ k, src.mots[ k ] ]; } );
		/** Expressions connues d'une technique, la plus longue d'abord : [ [ 'Pyon Son Kkeut', 'bout des doigts…' ], … ]. */
		function decouper( technique ) {
			var r = technique.split( ' ' ), out = [], n, e;
			while ( r.length ) {
				for ( n = r.length; n > 1 && ! mots[ cleMot( r.slice( 0, n ).join( ' ' ) ) ]; n-- ) { /* plus court */ }
				e = mots[ cleMot( r.slice( 0, n ).join( ' ' ) ) ];
				out.push( [ r.slice( 0, n ).join( ' ' ), e ? e[ 1 ] : '' ] );
				r = r.slice( n );
			}
			return out;
		}
		function incertain( technique ) {
			return decouper( technique ).some( function ( m ) { return doutes.indexOf( cleMot( m[ 0 ] ) ) !== -1; } );
		}
		return { techniques: src.techniques, fiche: function ( technique ) {
			return el( 'div', { class: 'claira-kibon-fiche' }, [
				el( 'p', { class: 'claira-kibon-fiche-titre' }, [ el( 'b', { text: technique } ), incertain( technique ) ? el( 'em', { class: 'claira-kibon-doute', text: 'à confirmer' } ) : null ] ),
				el( 'p', { text: src.techniques[ technique ] || '' } ),
				el( 'ul', {}, decouper( technique ).map( function ( m ) { return el( 'li', {}, [ el( 'b', { text: m[ 0 ] } ), ' : ' + ( m[ 1 ] || '—' ) ] ); } ) )
			] );
		} };
	}
	var LEX_CLUB = lexique( L ), LEX_FFTDA = lexique( window.ClairaKibonLexique );
	/* 1.28.0 : vidéo d'une technique (vidéothèque, thème « Techniques », titre = nom de la technique). Clé : lettres seules en
	   majuscules, comme claira_tkd_cle_technique() ; les cartes du club et FFTDA ont la même orthographe. */
	var VIDEOS_TECH = {}, VIDEOS_CARTES = {};
	function cleTechnique( t ) { return String( t ).normalize( 'NFD' ).replace( /[^a-z]/gi, '' ).toUpperCase(); }
	function videoTechnique( t ) { var v = VIDEOS_TECH[ cleTechnique( t ) ]; return v ? videoBloc( v, t ) : null; }
	/** 1.30.0 : clé de la vidéo d'une carte entière (« R-B3 » ; cartes FFTDA : celle du Kibon Dan, « 1s3 »). */
	function cleCarte( c ) { return c.g === 'P' ? '' : ( c.p === 'F' ? '1' + { B: 's', J: 'i', M: 'm' }[ c.g ] + c.n : c.id ); }
	function videoBloc( v, t, texte ) {
		var zone = el( 'div', { class: 'claira-kibon-video' } );
		zone.appendChild( el( 'button', { type: 'button', class: 'claira-qcm-btn', text: texte || '▶ Voir la vidéo', onclick: function () {
			zone.innerHTML = '';
			zone.appendChild( v.fichier
				? el( 'video', { src: v.fichier, controls: true, playsinline: true, muted: true, autoplay: true, loop: true, preload: 'auto', title: t } )
				: el( 'iframe', { src: v.lecteur, title: t, allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen', allowfullscreen: true, referrerpolicy: 'strict-origin-when-cross-origin' } ) );
			zone.appendChild( el( 'p', { class: 'claira-qcm-source' }, [ el( 'a', { href: v.lien || v.fichier, target: '_blank', rel: 'noopener noreferrer', text: 'Ouvrir la vidéo à part' } ), v.auteur ? ' – ' + v.auteur : null ] ) );
		} } ) );
		return zone;
	}
	/** Passage : toucher une technique (ou la position de départ) de la grande carte ouvre sa traduction dessous (pas les poomsae). */
	function rendreTouchable( grande, c ) {
		var lex = c.p === 'F' ? LEX_FFTDA : LEX_CLUB;
		if ( ! lex || c.g === 'P' ) { return; }
		var noeuds = [ grande.querySelector( '.claira-kibon-depart' ) ].concat( Array.prototype.slice.call( grande.querySelectorAll( '.claira-kibon-etapes > span' ) ) );
		var zone = el( 'div', { class: 'claira-kibon-sens', 'aria-live': 'polite' }, [ el( 'p', { class: 'claira-kibon-consigne', text: 'Touche une technique pour voir sa traduction.' } ) ] );
		grande.parentNode.insertBefore( zone, grande.nextSibling );
		[ [ c.depart, 1 ] ].concat( c.etapes ).forEach( function ( e, i ) {
			var t = e[ 0 ], n = noeuds[ i ];
			if ( ! n || ! t || e[ 1 ] === 2 || ! lex.techniques[ t ] ) { return; }
			function ouvrir() {
				noeuds.forEach( function ( x ) { x.classList.toggle( 'is-ouvert', x === n ); } );
				zone.innerHTML = '';
				zone.appendChild( lex.fiche( t ) );
				var vid = videoTechnique( t );
				if ( vid ) { zone.appendChild( vid ); }
			}
			n.setAttribute( 'role', 'button' );
			n.setAttribute( 'tabindex', '0' );
			n.classList.add( 'est-touchable' );
			n.addEventListener( 'click', ouvrir );
			n.addEventListener( 'keydown', function ( ev ) { if ( ev.key === 'Enter' || ev.key === ' ' ) { ev.preventDefault(); ouvrir(); } } );
		} );
	}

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

	/** Entier au hasard de 0 à n - 1, sans biais. */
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
	function nomKeup( k ) { return k <= 0 ? ( D.poom || [] )[ -k ] : ( k === 1 ? '1er keup' : k + 'e keup' ); }
	/** Plus petit grade visé de la liste : 1er keup, ou Sam Poom (-2) chez les Enfants (1.24.0). */
	function viseMin( cat ) { return cat === 'e' && D.poom ? 1 - D.poom.length : 1; }
	/* Couleurs des ceintures (1.19.2) : pastille dans la liste (emoji) et à côté (rond dessiné). */
	var TEINTE = { blanc: [ '⚪', '#ffffff' ], jaune: [ '🟡', '#f5c518' ], orange: [ '🟠', '#f28c28' ], vert: [ '🟢', '#2e9e44' ],
		violet: [ '🟣', '#7b3fa0' ], bleu: [ '🔵', '#1f5fbf' ], rouge: [ '🔴', '#d4000f' ], noir: [ '⚫', '#111111' ] };

	/* ---- Règles ---- */

	/** Palier d'après le keup acquis, ou null (aucun grade acquis). */
	function palierDe( cat, acquis ) {
		var r = null;
		Object.keys( D.paliers ).forEach( function ( p ) {
			var b = D.paliers[ p ][ cat ];
			if ( b && acquis <= b[ 0 ] && acquis >= b[ 1 ] ) { r = p; }
		} );
		return r;
	}

	/** Cartes du jeu : { id: 'M-B3', p, g, n, e, a, depart, etapes: [ [ texte, 1 position / 2 consigne / 0 ] ] }. */
	var CARTES = D.cartes.map( function ( c ) {
		return { id: c.p + '-' + c.g + c.n, p: c.p, g: c.g, n: c.n, e: c.e, a: c.a, depart: ( D.depart || {} )[ c.g ] || '', etapes: c.et, etapesA: c.etA };
	} );
	/* Palier F (1.22.0) : les 24 cartes de Kibon FFTDA du 1er Dan, telles quelles (data/kibon-dan.js), dès le 3e keup acquis (Enfant aussi depuis la 1.26.1). */
	var KIBON = window.ClairaKibonDonnees, VERS = { s: 'B', i: 'J', m: 'M' };
	if ( D.paliers.F && KIBON && KIBON.cartes && KIBON.cartes[ 1 ] ) {
		Object.keys( VERS ).forEach( function ( k ) {
			( KIBON.cartes[ 1 ][ k ] || [] ).forEach( function ( s, i ) {
				CARTES.push( { id: 'F-' + VERS[ k ] + ( i + 1 ), p: 'F', g: VERS[ k ], n: i + 1, groupe: KIBON.groupes[ k ], e: D.paliers.F.e ? D.paliers.F.e[ 0 ] : 0, a: D.paliers.F.a[ 0 ], depart: KIBON.depart[ k ],
					etapes: s.split( '|' ).map( function ( t ) { return [ t, t.charAt( 0 ) === '(' ? 2 : ( /SEUGUI$/.test( t ) ? 1 : 0 ) ]; } ) } );
			} );
		} );
	}

	/** 1.40.0 (demande de l'utilisateur) : les enchaînements mixtes du club ne passent jamais par Joutchoum Seugui
	    (cartes FFTDA jamais modifiées ; cartes bras en Joutchoum toujours tirables). */
	function sansCavalier( c, g ) {
		return g === 'M' && c.p !== 'F' && ( c.etapes || [] ).some( function ( e ) { return /^Joutchoum Seugui$/i.test( e[ 0 ] ); } );
	}

	/** Cartes tirables : palier du candidat, toutes les techniques acquises. */
	function tirables( cat, acquis, g ) {
		var p = palierDe( cat, acquis );
		return CARTES.filter( function ( c ) {
			return c.p === p && ( g === 'BJ' ? c.g !== 'M' : c.g === g ) && c[ cat ] > 0 && c[ cat ] >= acquis && ! sansCavalier( c, g );
		} ).map( function ( c ) {
			// 1.37.0 : version Ado-Adulte de la carte (etA), sinon la carte telle quelle.
			if ( cat !== 'a' || ! c.etapesA ) { return c; }
			var x = {};
			Object.keys( c ).forEach( function ( k ) { x[ k ] = c[ k ]; } );
			x.etapes = c.etapesA;
			return x;
		} );
	}

	/** Poomsae acquis : la version la plus avancée de chaque Taegeuk (partiel remplacé par l'entier). */
	function poomsaeAcquis( cat, acquis ) {
		var par = {};
		D.poomsae[ cat ].forEach( function ( x ) { if ( x[ 0 ] >= acquis ) { par[ x[ 1 ] ] = x; } } );
		return Object.keys( par ).map( function ( t ) {
			var x = par[ t ];
			return { id: 'P-' + x[ 1 ] + ( x[ 2 ] ? '-' + x[ 0 ] : '' ), p: 'P', g: 'P', n: x[ 1 ], cle: 't' + x[ 1 ],
				nom: 'Taegeuk ' + x[ 1 ] + ' Jang (' + JANG[ x[ 1 ] ] + ' Jang)', partie: x[ 2 ] };
		} );
	}

	/** Ce que le candidat tire : [ [ groupe, nombre, cartes possibles ] ]. */
	/** Grade visé dont on reprend le tirage (D.reprend), sinon le grade lui-même. */
	function base( cat, vise ) { return ( D.reprend && D.reprend[ cat ] && D.reprend[ cat ][ vise ] ) || vise; }

	function programme( cat, vise ) {
		if ( vise <= 0 ) { return programmePoom( -vise ); }
		var acquis = base( cat, vise ) + 1, p = palierDe( cat, acquis ), l = [];
		if ( ! p ) { return l; }
		var tir = ( cat === 'a' && D.paliers[ p ].tirageA ) || D.paliers[ p ].tirage; // tirageA : Ado-Adulte (1.36.0, plus utilisé depuis la 1.40.0)
		Object.keys( tir ).forEach( function ( g ) {
			var t = tirables( cat, acquis, g );
			if ( t.length ) { l.push( [ g, tir[ g ], t ] ); } // aucun éventail vide (ex. : pas encore de carte mixte au tout premier grade)
		} );
		// 1.27.0 (demande de l'utilisateur) : le poomsae du grade visé est imposé (le plus avancé de ceux qu'on doit savoir en
		// portant le grade actuel ; Ado-Adulte : 10 − grade actuel), plus de tirage parmi les anciens.
		if ( D.paliers[ p ].poomsae ) {
			var imp = poomsaeAcquis( cat, acquis ).reduce( function ( m, x ) { return ! m || x.n > m.n ? x : m; }, null );
			l.push( [ 'P', 1, imp ? [ imp ] : [], 'Poomsae du grade (imposé)' ] );
			// 1.34.0 (demande de l'utilisateur, schéma FFTDA) : Ado-Adulte, en plus un poomsae inférieur déjà acquis tiré au sort.
			if ( cat === 'a' && imp ) {
				var inf = poomsaeAcquis( cat, acquis ).filter( function ( x ) { return x.n < imp.n; } );
				if ( inf.length ) { l.push( [ 'P', 1, inf, 'Poomsae inférieur (tiré au sort)' ] ); }
			}
		}
		return l;
	}
	/** Poom visé (1.24.0) : 2 + 2 + 2 cartes FFTDA du 1er Dan sous le titre du Poom, puis les poomsae de l'examen du Dan
	    correspondant (Il Poom = 1er Dan…), un éventail par poomsae : [ 'P', 1, possibles, 'Poomsae – Imposé' ]. */
	function programmePoom( i ) {
		var titre = 'Kibon – ' + D.poom[ i ], l = [];
		[ 'B', 'J', 'M' ].forEach( function ( g ) {
			l.push( [ g, 2, CARTES.filter( function ( c ) { return c.p === 'F' && c.g === g; } ).map( function ( c ) {
				var x = {};
				Object.keys( c ).forEach( function ( k ) { x[ k ] = c[ k ]; } );
				x.titre = titre;
				return x;
			} ) ] );
		} );
		if ( window.ClairaKibon && window.ClairaKibon.tirerPoomsae ) {
			window.ClairaKibon.tirerPoomsae( i + 1 ).forEach( function ( e ) {
				l.push( [ 'P', 1, e.parmi.map( function ( k ) {
					var t = /^t(\d)$/.exec( k );
					return { id: 'PD-' + k, p: 'P', g: 'P', n: t ? +t[ 1 ] : 0, cle: k, partie: e.role, titre: 'Examen – ' + D.poom[ i ],
						nom: t ? 'Taegeuk ' + t[ 1 ] + ' Jang (' + JANG[ +t[ 1 ] ] + ' Jang)' : k.charAt( 0 ).toUpperCase() + k.slice( 1 ) };
				} ), 'Poomsae – ' + e.role ] );
			} );
		}
		return l;
	}

	/* ---- Cartes ---- */

	function contenu( c ) {
		if ( c.g === 'P' ) {
			return [
				// Poomsae de l'examen d'un Poom (1.24.0) : titre du Poom, rôle (Imposé, Tiré au sort) en tête.
				el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: c.titre || 'Carte du club' } ), el( 'span', { text: 'Poomsae' } ) ] ),
				el( 'span', { class: 'claira-kibon-depart', text: c.titre ? 'Poomsae ' + c.partie.toLowerCase() : 'Poomsae tiré' } ),
				el( 'span', { class: 'claira-kibon-etapes' }, [ el( 'span', { text: c.nom } ), c.partie && ! c.titre ? el( 'span', { class: 'est-consigne', text: c.partie } ) : null ] )
			];
		}
		return [
			// Cartes FFTDA (1.23.1) : écrites exactement comme dans l'onglet Dan (kibon-dan.js), sans la lettre du groupe.
			el( 'span', { class: 'claira-kibon-bandeau' }, [ el( 'b', { text: c.titre || ( c.p === 'F' ? 'Kibon – 1er Dan' : 'Carte du club – ' + D.paliers[ c.p ].nom ) } ), el( 'span', { text: c.groupe || D.groupes[ c.g ] } ) ] ),
			el( 'span', { class: 'claira-kibon-depart', text: ( c.p === 'F' ? '' : c.g ) + c.n + ( c.depart ? '. ' + c.depart : '' ) } ),
			el( 'span', { class: 'claira-kibon-etapes' }, c.etapes.map( function ( e ) {
				return el( 'span', { class: e[ 1 ] === 1 ? 'est-position' : ( e[ 1 ] === 2 ? 'est-consigne' : '' ), text: e[ 0 ] } );
			} ) )
		];
	}
	function recto( c, plus ) { return el( 'span', { class: 'claira-kibon-face claira-kibon-recto ' + ( plus || '' ) }, contenu( c ) ); }
	function lecture( c ) {
		return c.g === 'P' ? 'Poomsae : ' + c.nom + ( c.partie ? ', ' + c.partie : '' ) : ( c.groupe || D.groupes[ c.g ] ) + ', carte ' + ( c.p === 'F' ? '' : c.g ) + c.n + ' : ' + ( c.depart ? c.depart + ', ' : '' ) + c.etapes.map( function ( e ) { return e[ 0 ]; } ).join( ', ' );
	}
	function carteRetournable( c, texte, label ) {
		return el( 'button', { type: 'button', class: 'claira-kibon-carte g-' + COULEUR[ c.g ], 'aria-label': label || ( COURT[ c.g ] + ', carte face cachée' ) }, [
			el( 'span', { class: 'claira-kibon-tourne' }, [
				el( 'span', { class: 'claira-kibon-face claira-kibon-dos' }, [ el( 'b', { text: texte } ), el( 'small', { text: COURT[ c.g ] } ) ] ),
				recto( c )
			] )
		] );
	}

	/* ---- Écran ---- */

	function monter( conteneur, options ) {
		var memo = lire();
		var cat = memo.cat === 'a' ? 'a' : 'e';
		var vise = memo.vise >= viseMin( cat ) && memo.vise <= D.vises[ cat ] ? memo.vise : D.vises[ cat ];
		var etats = memo.etats || {};
		// Arrivée depuis l'application du club (1.19.1) : #cartes=e (Enfant) ou #cartes=a (Ado, Adulte), grade visé
		// facultatif (#cartes=e-7). Les grades de sp_build ne suivent pas la numérotation des cahiers : l'application
		// n'envoie que la catégorie. Rien de personnel dans l'adresse.
		var lien = /^#cartes=([ea])(?:-(\d{1,2}))?$/.exec( window.location.hash );
		if ( lien && lien[ 1 ] !== cat ) { cat = lien[ 1 ]; vise = D.vises[ cat ]; }
		if ( lien && +lien[ 2 ] >= 1 && +lien[ 2 ] <= D.vises[ cat ] ) { vise = +lien[ 2 ]; }
		if ( lien ) { ecrire( { cat: cat, vise: vise, etats: etats } ); }
		var minuteurs = [], videos = ( options.videos || {} ).poomsae || {}, grades = options.grades || {};
		VIDEOS_TECH = ( options.videos || {} ).techniques || {};
		VIDEOS_CARTES = ( options.videos || {} ).cartes || {};
		function ceinture( k ) { var g = ( grades[ cat ] || {} )[ k ]; return g && g.couleurs && g.couleurs.length ? g : null; }
		function libelle( k ) {
			var g = ceinture( k );
			return nomKeup( k ) + ( g ? ' – ' + g.couleurs.map( function ( c ) { return TEINTE[ c ][ 0 ]; } ).join( '' ) + ' ' + g.nom : '' );
		}
		function pastille( k ) {
			var g = ceinture( k );
			if ( ! g ) { return null; }
			var t = g.couleurs.map( function ( c ) { return TEINTE[ c ][ 1 ]; } );
			return el( 'span', { class: 'claira-cartes-pastille', 'aria-hidden': 'true', style: 'background:' + ( t.length > 1 ? 'linear-gradient(90deg,' + t[ 0 ] + ' 50%,' + t[ 1 ] + ' 50%)' : t[ 0 ] ) } );
		}

		var app = el( 'div', { class: 'claira-kibon claira-cartes-club' } );
		conteneur.innerHTML = '';
		conteneur.appendChild( app );

		function sauver() { ecrire( { cat: cat, vise: vise, etats: etats } ); }
		function apres( ms, f ) { minuteurs.push( setTimeout( f, calme() ? Math.min( ms, 60 ) : ms ) ); }
		function vider() { minuteurs.forEach( clearTimeout ); minuteurs = []; app.innerHTML = ''; }
		function bouton( texte, f, principal ) {
			return el( 'button', { type: 'button', class: 'claira-qcm-btn ' + ( principal ? 'claira-qcm-btn-principal' : '' ), text: texte, onclick: f } );
		}
		function retour() { return el( 'p', { class: 'claira-kibon-retour' }, [ bouton( '← ' + D.categories[ cat ] + ', ' + nomKeup( vise ) + ( ceinture( vise ) ? ' (' + ceinture( vise ).nom + ')' : '' ) + ' visé', accueil ) ] ); }
		function enHaut() { app.scrollIntoView( { behavior: calme() ? 'auto' : 'smooth', block: 'start' } ); }
		function nbTotal( prog ) { return prog.reduce( function ( s, x ) { return s + Math.min( x[ 1 ], x[ 2 ].length ); }, 0 ); }
		function voirVideo( c ) {
			var v = videos[ c.cle ];
			if ( ! v ) { return el( 'p', { class: 'claira-qcm-info', text: 'Pas encore de vidéo de ce poomsae dans la vidéothèque.' } ); }
			var zone = el( 'div', { class: 'claira-kibon-video' } );
			zone.appendChild( bouton( '▶ Voir la vidéo', function () {
				zone.innerHTML = '';
				zone.appendChild( el( 'iframe', { src: v.lecteur, title: c.nom, allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen', allowfullscreen: true, referrerpolicy: 'strict-origin-when-cross-origin' } ) );
				zone.appendChild( el( 'p', { class: 'claira-qcm-source' }, [ el( 'a', { href: v.lien, target: '_blank', rel: 'noopener noreferrer', text: 'Ouvrir la vidéo à part' } ), v.auteur ? ' – ' + v.auteur : null ] ) );
			} ) );
			return zone;
		}

		function aide() {
			var l = [
				[ 'Ton grade visé', 'son programme est toujours demandé en entier. Les cartes, elles, ne portent que sur les grades déjà acquis.' ],
				[ 'Je tire mes cartes', 'les cartes sont mélangées face cachée, tu touches celles que tu veux, comme le jour du passage.' ],
				[ 'Tirage automatique', 'le hasard choisit pour toi.' ],
				[ 'Chaque carte', 'se fait en ' + D.allersRetours + ' allers-retours (4 pour les cartes FFTDA, comme à l’examen Dan). Les positions sont en bleu.' ],
				L ? [ 'Un mot oublié', 'quand la carte est affichée en grand, touche la ligne pour voir sa traduction.' ] : null,
				[ 'Ce qu’on tire', 'Jusqu’au 4e keup acquis : 5 cartes, 2 bras, 2 jambes et 1 mixte (un enchaînement position-bras-pied-position-bras, jamais en Joutchoum Seugui), puis le poomsae du grade visé (imposé). À partir du 3e keup acquis : les cartes de Kibon FFTDA du 1er Dan (2 bras, 2 jambes, 2 mixtes) et le poomsae imposé. Ado, Adulte : en plus du poomsae imposé, un poomsae inférieur déjà appris est tiré au sort. Enfant, Il, Y ou Sam Poom visé : les mêmes cartes FFTDA, et les poomsae de l’examen du 1er, 2e ou 3e Dan. Au passage, les cartes sont notées ensemble (« Kibon ») et les poomsae à part.' ],
				[ 'Chaque carte commence', 'en Tchoumbi Seugui (position de préparation), ou en Kyorugui Tchoumbi Seugui (garde de combat) pour les jambes, comme les cartes de la FFTDA.' ],
				[ 'Tes résultats', 'restent sur cet appareil : le club ne les voit pas.' ]
			];
			return el( 'details', { class: 'claira-kibon-aide' }, [ el( 'summary', { text: '💡 Comment ça marche ?' } ),
				el( 'ul', {}, l.filter( Boolean ).map( function ( x ) { return el( 'li', {}, [ el( 'b', { text: x[ 0 ] } ), ' : ' + x[ 1 ] ] ); } ) ) ] );
		}

		function accueil() {
			vider();
			var choix = el( 'div', { class: 'claira-kibon-dans', role: 'group', 'aria-label': 'Catégorie' } );
			Object.keys( D.categories ).forEach( function ( k ) {
				choix.appendChild( el( 'button', { type: 'button', class: k === cat ? 'is-actif' : '', 'aria-pressed': k === cat ? 'true' : 'false', text: D.categories[ k ], onclick: function () {
					cat = k; if ( vise > D.vises[ cat ] || vise < viseMin( cat ) ) { vise = D.vises[ cat ]; } sauver(); accueil();
				} } ) );
			} );
			app.appendChild( choix );
			var liste = el( 'select', { class: 'claira-qcm-select', id: 'claira-cartes-grade', onchange: function () { vise = +liste.value; sauver(); accueil(); } } );
			for ( var k = D.vises[ cat ]; k >= viseMin( cat ); k-- ) { liste.appendChild( el( 'option', { value: String( k ), selected: k === vise, text: libelle( k ) } ) ); }
			app.appendChild( el( 'p', { class: 'claira-cartes-vise' }, [ el( 'label', { for: 'claira-cartes-grade' }, [ 'Grade que je passe :' ] ), el( 'span', { class: 'claira-cartes-choix' }, [ liste, pastille( vise ) ] ) ] ) );
			if ( base( cat, vise ) !== vise ) { app.appendChild( el( 'p', { class: 'claira-qcm-info', text: 'Premier passage : les cartes reprennent le tirage du ' + nomKeup( base( cat, vise ) ) + '.' } ) ); }

			var prog = programme( cat, vise ), p = vise <= 0 ? 'K' : palierDe( cat, base( cat, vise ) + 1 ), nb = {};
			// 1.40.0 (demande de l'utilisateur) : le nombre de cartes ne compte que bras, jambes et mixtes ; les poomsae à part.
			var nbCartes = 0, nbPoom = 0;
			prog.forEach( function ( x ) {
				var n = Math.min( x[ 1 ], x[ 2 ].length );
				if ( x[ 0 ] === 'P' ) { nbPoom += n; return; }
				nb[ x[ 0 ] ] = ( nb[ x[ 0 ] ] || 0 ) + n; nbCartes += n;
			} );
			app.appendChild( el( 'p', {}, [ el( 'b', { text: 'Palier ' + D.paliers[ p ].nom + ' : ' } ),
				nbCartes + ' carte' + ( nbCartes > 1 ? 's' : '' ) + ' (' + Object.keys( nb ).map( function ( g ) { return nb[ g ] + ' ' + COURT[ g ].toLowerCase() + ( nb[ g ] > 1 && g === 'M' ? 's' : '' ); } ).join( ', ' ) + ')'
				+ ( nbPoom ? ' et ' + nbPoom + ' poomsae' : '' ) + '. Le programme du ' + nomKeup( vise ) + ' est demandé en entier en plus.' ] ) );
			app.appendChild( aide() );
			var toutes = [];
			prog.forEach( function ( x ) { toutes = toutes.concat( x[ 2 ] ); } );
			var revoir = toutes.filter( function ( c ) { return etats[ c.id ] === 0; } );
			var sues = toutes.filter( function ( c ) { return etats[ c.id ] === 1; } ).length;
			app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
				bouton( '🎴 Je tire mes cartes', tirage, true ),
				bouton( '🎲 Tirage automatique', function () { montrerMain( tirer( prog ), true ); } ),
				bouton( '📚 Mes cartes possibles (' + toutes.length + ')', function () { liste2( toutes, false ); } ),
				revoir.length ? bouton( '🔁 À revoir (' + revoir.length + ')', function () { liste2( revoir, true ); } ) : null
			] ) );
			app.appendChild( el( 'p', { class: 'claira-kibon-progres' }, [
				el( 'span', { class: 'claira-kibon-jauge' }, [ el( 'span', { style: 'width:' + Math.round( 100 * sues / Math.max( 1, toutes.length ) ) + '%' } ) ] ),
				el( 'span', { text: sues + ' carte' + ( sues > 1 ? 's' : '' ) + ' sue' + ( sues > 1 ? 's' : '' ) + ' sur ' + toutes.length } ),
				( sues || revoir.length ) ? el( 'button', { type: 'button', class: 'claira-kibon-zero', text: '↺ Repartir à zéro', onclick: function () {
					// 1.33.0 (demande de l'utilisateur) : efface les « Je la sais / À revoir » de ce grade visé seulement, sur cet appareil.
					if ( ! window.confirm( 'Repartir à zéro ? Les résultats du ' + nomKeup( vise ) + ' (' + sues + ' sue' + ( sues > 1 ? 's' : '' ) + ', ' + revoir.length + ' à revoir) seront effacés de cet appareil.' ) ) { return; }
					toutes.forEach( function ( c ) { delete etats[ c.id ]; } );
					sauver();
					accueil();
				} } ) : null
			] ) );
			app.appendChild( el( 'p', { class: 'claira-qcm-source', text: p === 'K'
				? 'Cartes de Kibon du 1er Dan de la FFTDA (fftda.fr, Réglementation) et poomsae de l’examen Dan correspondant, comme l’onglet « Ceintures noires ». Traductions écrites par le club. Entraînement libre : ce n’est pas le tirage officiel du passage.'
				: p === 'F'
				? 'Cartes de Kibon du 1er Dan de la FFTDA (fftda.fr, Réglementation), pour préparer la ceinture noire ; poomsae du club. Traductions écrites par le club. Entraînement libre : ce n’est pas le tirage officiel du passage.'
				: 'Cartes du club, composées avec les techniques des cahiers techniques et les positions des Taegeuk, sur le modèle des cartes de Kibon de la FFTDA. Entraînement libre : ce n’est pas le tirage officiel du passage.' } ) );
		}

		/* Tirage d'un coup. */
		function tirer( prog ) {
			var main = [];
			prog.forEach( function ( x ) { main = main.concat( melanger( x[ 2 ] ).slice( 0, x[ 1 ] ) ); } );
			return main;
		}

		/* Le candidat choisit : cartes mélangées face cachée, il retourne le bon nombre dans chaque groupe. */
		function tirage() {
			vider();
			app.appendChild( retour() );
			var prog = programme( cat, vise ), total = nbTotal( prog ), main = [];
			var compte = el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite' } );
			var suite = el( 'div', { class: 'claira-kibon-actions', hidden: true } );
			app.appendChild( compte );
			function maj() {
				var reste = total - main.length;
				compte.textContent = reste ? 'Touche tes cartes : encore ' + reste + ' à tirer.' : 'Tes cartes sont tirées !';
				suite.hidden = reste > 0;
				suite.hidden = true;
				// 1.35.0 (demande de l'utilisateur) : plus d'étape « C'est à moi », le tableau des épreuves (« À faire ») suit le tirage.
				if ( ! reste ) { apres( 1100, function () { passage( main, null, function () { return [ bouton( '🔀 Remélanger', tirage ) ]; } ); } ); }
			}
			prog.forEach( function ( x ) {
				var g = x[ 0 ], besoin = Math.min( x[ 1 ], x[ 2 ].length ), pris = 0;
				var zone = el( 'div', { class: 'claira-kibon-eventail is-melange' } );
				var titre = el( 'h4', { class: 'claira-kibon-titre g-' + COULEUR[ g === 'BJ' ? 'B' : g ] }, [ x[ 3 ] || ( g === 'BJ' ? 'Bras ou jambes' : ( D.groupes[ g ] || 'Poomsae' ) ), el( 'span', { text: ' 0 / ' + besoin } ) ] );
				melanger( x[ 2 ] ).forEach( function ( c, rang ) {
					var b = carteRetournable( c, '?', COURT[ g ] + ', carte cachée ' + ( rang + 1 ) );
					b.style.setProperty( '--rang', rang );
					b.addEventListener( 'click', function () {
						if ( pris >= besoin || b.classList.contains( 'is-retournee' ) ) { return; }
						pris++;
						main.push( c );
						b.classList.add( 'is-retournee' );
						b.setAttribute( 'aria-label', lecture( c ) );
						titre.lastChild.textContent = ' ' + pris + ' / ' + besoin;
						vibrer( 20 );
						if ( pris === besoin ) { zone.classList.add( 'is-complet' ); }
						maj();
					} );
					zone.appendChild( b );
				} );
				app.appendChild( titre );
				app.appendChild( zone );
			} );
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( main ); }, true ) );
			suite.appendChild( bouton( '🔀 Remélanger', tirage ) );
			app.appendChild( suite );
			maj();
			enHaut();
		}

		/* Tirage automatique : les cartes tremblent puis se retournent une à une. */
		function montrerMain( main, roulette ) {
			vider();
			app.appendChild( retour() );
			var compte = el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: roulette ? 'Le hasard choisit…' : 'Touche une carte pour la retourner.' } );
			var zone = el( 'div', { class: 'claira-kibon-main' } );
			var suite = el( 'div', { class: 'claira-kibon-actions', hidden: roulette } );
			app.appendChild( compte );
			app.appendChild( zone );
			main.forEach( function ( c, k ) {
				var b = carteRetournable( c, '?' );
				zone.appendChild( b );
				function ouvrir() {
					if ( b.classList.contains( 'is-retournee' ) ) { return; }
					b.classList.remove( 'is-roulette' );
					b.classList.add( 'is-retournee' );
					b.setAttribute( 'aria-label', lecture( c ) );
					vibrer( 20 );
				}
				if ( ! roulette ) { b.addEventListener( 'click', ouvrir ); return; }
				b.classList.add( 'is-roulette' );
				apres( 900 + 450 * k, ouvrir );
				// 1.35.0 (demande de l'utilisateur) : plus d'étape « C'est à moi », le tableau des épreuves (« À faire ») suit le tirage.
				if ( k === main.length - 1 ) { apres( 1800 + 450 * k, function () { passage( main, null, function () {
					return [ bouton( '🎲 Nouveau tirage', function () { montrerMain( tirer( programme( cat, vise ) ), true ); } ) ];
				} ); } ); }
			} );
			suite.appendChild( bouton( '▶ C’est à moi', function () { passage( main ); }, true ) );
			suite.appendChild( bouton( '🎲 Nouveau tirage', function () { montrerMain( tirer( programme( cat, vise ) ), true ); } ) );
			app.appendChild( suite );
			enHaut();
		}

		/* Passage (1.30.0, demande de l'utilisateur) : comme à un passage fédéral, le candidat fait ses épreuves dans l'ordre
		   qu'il veut. Tableau des épreuves → une carte (allers-retours ; 1 exécution pour un poomsae) → retour au tableau. */
		function passage( main, revenir, extras ) {
			var res = main.map( function () { return null; } );
			function faites() { return res.filter( function ( r ) { return r !== null; } ).length; }
			function tableau() {
				vider();
				app.appendChild( retour() );
				var f = faites();
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: f ? f + ' / ' + main.length + ' épreuves faites : choisis la suivante.' : 'Fais tes épreuves dans l’ordre que tu veux : touche celle par laquelle tu commences.' } ) );
				var zone = el( 'div', { class: 'claira-kibon-main' } );
				main.forEach( function ( c, j ) {
					var etat = res[ j ] === 1 ? '✔ Sue' : ( res[ j ] === 0 ? '↻ À revoir' : 'À faire' );
					var b = carteRetournable( c, '?', lecture( c ) + ', ' + etat );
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
				var c = main[ j ], faits = 0, n = c.g === 'P' ? 1 : ( D.paliers[ c.p ] && D.paliers[ c.p ].allersRetours ) || D.allersRetours;
				app.appendChild( el( 'p', { class: 'claira-kibon-retour' }, [ revenir ? bouton( '← Retour aux cartes', revenir ) : bouton( '← Toutes les épreuves', tableau ) ] ) );
				app.appendChild( el( 'p', { class: 'claira-kibon-compte', 'aria-live': 'polite', text: revenir ? 'Entraînement sur cette carte' : 'Épreuve ' + ( j + 1 ) + ' / ' + main.length } ) );
				var grande = el( 'div', { class: 'claira-kibon-grande is-arrivee g-' + COULEUR[ c.g ] }, [ recto( c, 'est-seule' ) ] );
				app.appendChild( grande );
				rendreTouchable( grande, c );
				if ( c.g === 'P' ) { app.appendChild( voirVideo( c ) ); }
				var vc = VIDEOS_CARTES[ cleCarte( c ) ];
				if ( vc ) { app.appendChild( videoBloc( vc, lecture( c ), '▶ Voir l’enchaînement' ) ); }
				var points = el( 'div', { class: 'claira-kibon-points', role: 'group', 'aria-label': c.g === 'P' ? 'Exécution faite' : 'Allers-retours faits' } );
				for ( var i = 1; i <= n; i++ ) { points.appendChild( point( i ) ); }
				function point( m ) {
					return el( 'button', { type: 'button', text: String( m ), 'aria-label': ( c.g === 'P' ? 'Exécution ' : 'Aller-retour ' ) + m, onclick: function () {
						faits = faits === m ? m - 1 : m;
						vibrer( faits === n ? 60 : 15 );
						Array.prototype.forEach.call( points.children, function ( p, k ) { p.classList.toggle( 'is-fait', k < faits ); p.setAttribute( 'aria-pressed', k < faits ? 'true' : 'false' ); } );
					} } );
				}
				app.appendChild( el( 'p', { class: 'claira-kibon-consigne', text: c.g === 'P' ? 'Fais le poomsae, puis touche le rond.' : 'Allers-retours : touche un rond à chaque fois.' } ) );
				app.appendChild( points );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions is-verdict' }, [
					bouton( c.g === 'P' ? '✔ Je le sais' : '✔ Je la sais', function () { noter( j, 1 ); }, true ),
					bouton( '↻ À revoir', function () { noter( j, 0 ); } )
				] ) );
				enHaut();
			}
			function noter( j, v ) {
				res[ j ] = v;
				etats[ main[ j ].id ] = v;
				sauver();
				if ( revenir ) { revenir(); } else if ( faites() === main.length ) { fin(); } else { tableau(); }
			}
			function fin() {
				vider();
				var bons = res.filter( function ( r ) { return r === 1; } ).length;
				app.appendChild( retour() );
				app.appendChild( el( 'div', { class: 'claira-qcm-bilan ' + ( bons >= main.length / 2 ? 'is-reussi' : 'is-echec' ) }, [
					el( 'p', { class: 'claira-kibon-etoiles', 'aria-hidden': 'true', text: '★'.repeat( bons ) + '☆'.repeat( main.length - bons ) } ),
					el( 'p', { class: 'claira-qcm-score', text: bons + ' / ' + main.length } ),
					el( 'p', { text: bons === main.length ? 'Bravo, passage complet !' : 'Épreuves sues dans ce tirage.' } )
				] ) );
				var rates = main.filter( function ( c, j ) { return res[ j ] !== 1; } );
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [
					rates.length ? bouton( '🔁 Refaire les épreuves à revoir', function () { passage( rates ); }, true ) : null,
					bouton( '🎴 Nouveau tirage', tirage, ! rates.length ),
					bouton( '🎲 Tirage automatique', function () { montrerMain( tirer( programme( cat, vise ) ), true ); } )
				] ) );
				enHaut();
			}
			if ( revenir ) { montrer( 0 ); } else { tableau(); }
		}

		/* Liste des cartes possibles (ou à revoir). 1.32.0 : « M’entraîner » sur chaque carte, retour au même endroit (focus). */
		function liste2( cartes, seulementRevoir, focus ) {
			vider();
			app.appendChild( retour() );
			app.appendChild( el( 'p', { class: 'claira-kibon-compte', text: ( seulementRevoir ? 'À revoir : ' : 'Cartes possibles pour le ' + nomKeup( vise ) + ' : ' ) + cartes.length } ) );
			[ 'B', 'J', 'M', 'P' ].forEach( function ( g ) {
				var l = cartes.filter( function ( c ) { return c.g === g; } );
				if ( ! l.length ) { return; }
				app.appendChild( el( 'h4', { class: 'claira-kibon-titre g-' + COULEUR[ g ], text: D.groupes[ g ] || 'Poomsae' } ) );
				app.appendChild( el( 'div', { class: 'claira-kibon-main claira-cartes-liste' }, l.map( function ( c ) {
					var etat = etats[ c.id ];
					return el( 'div', { class: 'claira-cartes-tuile g-' + COULEUR[ c.g ] + ( etat === 1 ? ' is-sue' : '' ), 'data-carte': c.id }, [ recto( c, 'est-seule' ),
						etat === undefined ? null : el( 'p', { class: 'claira-cartes-etat', text: etat ? '✔ sue' : '↻ à revoir' } ),
						bouton( '▶ M’entraîner', function () { passage( [ c ], function () { liste2( cartes, seulementRevoir, c.id ); } ); } ) ] );
				} ) ) );
			} );
			if ( seulementRevoir ) {
				app.appendChild( el( 'div', { class: 'claira-kibon-actions' }, [ bouton( '▶ Travailler ces cartes', function () { passage( melanger( cartes ) ); }, true ) ] ) );
			}
			if ( focus ) {
				var cible = app.querySelector( '[data-carte="' + focus + '"]' );
				if ( cible ) { cible.scrollIntoView( { block: 'center' } ); return; }
			}
			enHaut();
		}

		accueil();
	}

	window.ClairaCartesClub.outils = { base: base, palierDe: palierDe, tirables: tirables, poomsaeAcquis: poomsaeAcquis, programme: programme };

	function init() {
		document.querySelectorAll( '.claira-cartes-club-app' ).forEach( function ( n ) {
			var v = {};
			try { v = JSON.parse( n.getAttribute( 'data-videos' ) || '{}' ); } catch ( e ) { /* sans vidéo */ }
			var g = {};
			try { g = JSON.parse( n.getAttribute( 'data-grades' ) || '{}' ); } catch ( e ) { /* sans couleurs */ }
			monter( n, { videos: v, grades: g } );
			onglets( n );
		} );
	}

	/* Kibon de l'examen Dan (1.20.0) : onglet « Ceintures noires » à côté des keups, monté par kibon-dan.js.
	   Lien partagé #kibon=… (tirage) : on arrive sur cet onglet. */
	function onglets( keup ) {
		var dan = keup.parentNode.querySelector( '.claira-cartes-dan-app' );
		if ( ! dan || ! window.ClairaKibon ) { return; }
		var v = {};
		try { v = JSON.parse( dan.getAttribute( 'data-videos' ) || '{}' ); } catch ( e ) { /* sans vidéo */ }
		var liste = [ [ 'keup', 'Grades keup', keup ], [ 'dan', 'Ceintures noires (Dan)', dan ] ];
		var barre = el( 'div', { class: 'claira-qcm-onglets', role: 'tablist' } );
		function ouvrir( id ) {
			liste.forEach( function ( o, i ) {
				var oui = o[ 0 ] === id;
				barre.children[ i ].classList.toggle( 'is-actif', oui );
				barre.children[ i ].setAttribute( 'aria-selected', oui ? 'true' : 'false' );
				o[ 2 ].hidden = ! oui;
			} );
		}
		liste.forEach( function ( o ) {
			o[ 2 ].setAttribute( 'role', 'tabpanel' );
			barre.appendChild( el( 'button', { type: 'button', role: 'tab', text: o[ 1 ], onclick: function () { ouvrir( o[ 0 ] ); } } ) );
		} );
		keup.parentNode.insertBefore( barre, keup );
		window.ClairaKibon.monter( dan, { videos: v } );
		ouvrir( window.ClairaKibon.demande() ? 'dan' : 'keup' );
	}
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', init ); } else { init(); }
}() );
