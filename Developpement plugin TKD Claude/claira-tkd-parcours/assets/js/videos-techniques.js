/*
 * 1.29.0 — Vidéos des techniques (1.30.0 : et des cartes, fichier ou lien YouTube) : réduction dans le navigateur puis envoi (TKD Parcours → Vidéos des techniques).
 *
 * La vidéo choisie est lue par le navigateur (élément <video>), chaque image est réduite (720p au plus, 30 images/s)
 * puis réencodée en H.264 par l'encodeur du navigateur (WebCodecs) ; le fichier MP4 est assemblé ici (sans le son,
 * « moov » en tête pour une lecture immédiate). Rien n'est envoyé avant que l'entraîneur ait vu le résultat.
 * Navigateurs : Chrome, Edge, Safari 16.4+, Firefox 130+. Sinon : envoi tel quel d'un MP4 de 10 Mo au plus.
 */
( function () {
	'use strict';

	var CFG = window.ClairaVideosTechniques || {};
	var MAX_S = CFG.maxSecondes || 30, MAX_O = CFG.maxOctets || 10485760;
	var LARGE = 1280, ETROIT = 720, IPS = 30, DEBIT = 2000000;

	function el( tag, attrs, enfants ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( v === null || v === undefined || v === false ) { return; }
			if ( k === 'text' ) { n.textContent = v; } else if ( k === 'class' ) { n.className = v; } else if ( k.indexOf( 'on' ) === 0 ) { n.addEventListener( k.slice( 2 ), v ); } else { n.setAttribute( k, v === true ? '' : v ); }
		} );
		( enfants || [] ).forEach( function ( c ) { if ( c ) { n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c ); } } );
		return n;
	}
	function cle( t ) { return String( t || '' ).normalize( 'NFD' ).replace( /[^a-z]/gi, '' ).toUpperCase(); }
	function mo( o ) { return ( o / 1048576 ).toFixed( 1 ).replace( '.', ',' ) + ' Mo'; }
	function sec( s ) { return ( Math.round( s * 10 ) / 10 ).toString().replace( '.', ',' ) + ' s'; }

	function compatible() {
		return typeof window.VideoEncoder === 'function' && typeof window.VideoFrame === 'function' &&
			'requestVideoFrameCallback' in HTMLVideoElement.prototype;
	}

	/* ---------- Assemblage MP4 (une piste vidéo H.264, un seul bloc de données) ---------- */

	function u8( a ) { return new Uint8Array( a ); }
	function u16( n ) { return u8( [ ( n >> 8 ) & 255, n & 255 ] ); }
	function u32( n ) { return u8( [ ( n >>> 24 ) & 255, ( n >>> 16 ) & 255, ( n >>> 8 ) & 255, n & 255 ] ); }
	function txt( s ) { return u8( s.split( '' ).map( function ( c ) { return c.charCodeAt( 0 ); } ) ); }
	function joindre( parts ) {
		var n = 0, o = 0, out;
		parts.forEach( function ( p ) { n += p.length; } );
		out = new Uint8Array( n );
		parts.forEach( function ( p ) { out.set( p, o ); o += p.length; } );
		return out;
	}
	function boite( type, parts ) { var corps = joindre( parts ); return joindre( [ u32( corps.length + 8 ), txt( type ), corps ] ); }
	function pleine( type, version, flags, parts ) { return boite( type, [ u8( [ version, ( flags >> 16 ) & 255, ( flags >> 8 ) & 255, flags & 255 ] ) ].concat( parts ) ); }
	function zeros( n ) { return new Uint8Array( n ); }
	var MATRICE = [ 0x00010000, 0, 0, 0, 0x00010000, 0, 0, 0, 0x40000000 ].map( u32 );

	function mp4( echantillons, description, largeur, hauteur ) {
		var ECH = 90000, n = echantillons.length, i;
		var ts = echantillons.map( function ( e ) { return Math.round( e.ts * ECH / 1e6 ); } );
		var deltas = [];
		for ( i = 0; i < n; i++ ) { deltas.push( i < n - 1 ? Math.max( 1, ts[ i + 1 ] - ts[ i ] ) : Math.round( ECH / IPS ) ); }
		var dureeT = deltas.reduce( function ( a, b ) { return a + b; }, 0 ), dureeMs = Math.round( dureeT * 1000 / ECH );
		var stts = [], cles = [];
		deltas.forEach( function ( d ) { if ( stts.length && stts[ stts.length - 1 ][ 1 ] === d ) { stts[ stts.length - 1 ][ 0 ]++; } else { stts.push( [ 1, d ] ); } } );
		echantillons.forEach( function ( e, k ) { if ( e.cle ) { cles.push( k + 1 ); } } );
		var total = echantillons.reduce( function ( a, e ) { return a + e.data.length; }, 0 );

		var ftyp = boite( 'ftyp', [ txt( 'isom' ), u32( 512 ), txt( 'isom' ), txt( 'iso2' ), txt( 'avc1' ), txt( 'mp41' ) ] );
		function moov( decalage ) {
			var avc1 = boite( 'avc1', [ zeros( 6 ), u16( 1 ), zeros( 16 ), u16( largeur ), u16( hauteur ), u32( 0x00480000 ), u32( 0x00480000 ), u32( 0 ), u16( 1 ), zeros( 32 ), u16( 0x0018 ), u16( 0xffff ), boite( 'avcC', [ description ] ) ] );
			var stbl = boite( 'stbl', [
				pleine( 'stsd', 0, 0, [ u32( 1 ), avc1 ] ),
				pleine( 'stts', 0, 0, [ u32( stts.length ) ].concat( [].concat.apply( [], stts.map( function ( s ) { return [ u32( s[ 0 ] ), u32( s[ 1 ] ) ]; } ) ) ) ),
				pleine( 'stss', 0, 0, [ u32( cles.length ) ].concat( cles.map( u32 ) ) ),
				pleine( 'stsc', 0, 0, [ u32( 1 ), u32( 1 ), u32( n ), u32( 1 ) ] ),
				pleine( 'stsz', 0, 0, [ u32( 0 ), u32( n ) ].concat( echantillons.map( function ( e ) { return u32( e.data.length ); } ) ) ),
				pleine( 'stco', 0, 0, [ u32( 1 ), u32( decalage ) ] )
			] );
			var minf = boite( 'minf', [ pleine( 'vmhd', 0, 1, [ zeros( 8 ) ] ), boite( 'dinf', [ pleine( 'dref', 0, 0, [ u32( 1 ), pleine( 'url ', 0, 1, [] ) ] ) ] ), stbl ] );
			var mdia = boite( 'mdia', [
				pleine( 'mdhd', 0, 0, [ u32( 0 ), u32( 0 ), u32( ECH ), u32( dureeT ), u16( 0x55c4 ), u16( 0 ) ] ),
				pleine( 'hdlr', 0, 0, [ u32( 0 ), txt( 'vide' ), zeros( 12 ), txt( 'VideoHandler' ), zeros( 1 ) ] ),
				minf
			] );
			var tkhd = pleine( 'tkhd', 0, 3, [ u32( 0 ), u32( 0 ), u32( 1 ), u32( 0 ), u32( dureeMs ), zeros( 8 ), u16( 0 ), u16( 0 ), u16( 0 ), u16( 0 ) ].concat( MATRICE, [ u32( largeur * 65536 ), u32( hauteur * 65536 ) ] ) );
			var mvhd = pleine( 'mvhd', 0, 0, [ u32( 0 ), u32( 0 ), u32( 1000 ), u32( dureeMs ), u32( 0x00010000 ), u16( 0x0100 ), zeros( 10 ) ].concat( MATRICE, [ zeros( 24 ), u32( 2 ) ] ) );
			return boite( 'moov', [ mvhd, boite( 'trak', [ tkhd, mdia ] ) ] );
		}
		var m = moov( 0 );
		m = moov( ftyp.length + m.length + 8 );
		return new Blob( [ ftyp, m, u32( total + 8 ), txt( 'mdat' ) ].concat( echantillons.map( function ( e ) { return e.data; } ) ), { type: 'video/mp4' } );
	}

	/* ---------- Réduction : lecture image par image, réencodage par le navigateur ---------- */

	function attendre( cible, evt ) { return new Promise( function ( ok ) { cible.addEventListener( evt, ok, { once: true } ); } ); }
	function pair( x ) { return Math.max( 2, Math.round( x / 2 ) * 2 ); }

	async function codecPossible( l, h ) {
		var liste = [ 'avc1.42001f', 'avc1.4d001f', 'avc1.42002a', 'avc1.640028' ], i, r;
		for ( i = 0; i < liste.length; i++ ) {
			try {
				r = await VideoEncoder.isConfigSupported( { codec: liste[ i ], width: l, height: h, bitrate: DEBIT, framerate: IPS, avc: { format: 'avc' } } );
				if ( r && r.supported ) { return liste[ i ]; }
			} catch ( e ) { /* suivant */ }
		}
		return null;
	}

	async function reduire( video, debut, fin, progres ) {
		var vl = video.videoWidth, vh = video.videoHeight;
		var k = Math.min( 1, LARGE / Math.max( vl, vh ), ETROIT / Math.min( vl, vh ) );
		var l = pair( vl * k ), h = pair( vh * k );
		var codec = await codecPossible( l, h );
		if ( ! codec ) { throw new Error( 'Ton navigateur ne sait pas encoder en H.264.' ); }
		var toile = document.createElement( 'canvas' ); toile.width = l; toile.height = h;
		var ctx = toile.getContext( '2d' );
		var echantillons = [], description = null, erreur = null;
		var enc = new VideoEncoder( {
			output: function ( chunk, meta ) {
				if ( meta && meta.decoderConfig && meta.decoderConfig.description && ! description ) {
					var d = meta.decoderConfig.description;
					description = new Uint8Array( d.buffer ? d.buffer.slice( d.byteOffset, d.byteOffset + d.byteLength ) : d.slice( 0 ) );
				}
				var b = new Uint8Array( chunk.byteLength ); chunk.copyTo( b );
				echantillons.push( { data: b, ts: chunk.timestamp, cle: chunk.type === 'key' } );
			},
			error: function ( e ) { erreur = e; }
		} );
		enc.configure( { codec: codec, width: l, height: h, bitrate: DEBIT, framerate: IPS, avc: { format: 'avc' }, latencyMode: 'quality' } );

		video.muted = true;
		video.pause();
		video.currentTime = debut;
		await attendre( video, 'seeked' );
		var nb = 0, dernier = -1, fini;
		var termine = new Promise( function ( ok ) { fini = ok; } );
		function image( maintenant, meta ) {
			var t = meta.mediaTime;
			if ( erreur || t >= fin || video.ended ) { fini(); return; }
			if ( t >= debut && ( dernier < 0 || t - dernier >= 1 / IPS - 0.004 ) ) {
				ctx.drawImage( video, 0, 0, l, h );
				var f = new VideoFrame( toile, { timestamp: Math.round( ( t - debut ) * 1e6 ) } );
				enc.encode( f, { keyFrame: nb % ( IPS * 2 ) === 0 } );
				f.close();
				nb++; dernier = t;
				progres( Math.min( 1, ( t - debut ) / ( fin - debut ) ) );
			}
			video.requestVideoFrameCallback( image );
		}
		video.requestVideoFrameCallback( image );
		video.addEventListener( 'ended', function () { fini(); }, { once: true } );
		await video.play();
		await termine;
		video.pause();
		await enc.flush();
		enc.close();
		if ( erreur ) { throw erreur; }
		if ( ! echantillons.length || ! description ) { throw new Error( 'Aucune image encodée.' ); }
		echantillons.sort( function ( a, b ) { return a.ts - b.ts; } );
		return { blob: mp4( echantillons, description, l, h ), largeur: l, hauteur: h, images: nb };
	}

	/* ---------- Écran ---------- */

	function nomDan( d ) { return d === 1 ? '1er Dan' : d + 'e Dan'; }

	/** Cartes proposées (1.30.0) : [ groupe d'options, [ [ clé, libellé ], … ] ]. */
	function listeCartes() {
		var l = [], C = window.ClairaCartesClub, K = window.ClairaKibonDonnees;
		if ( C && C.cartes ) {
			[ 'D', 'M', 'R' ].forEach( function ( p ) {
				var opts = C.cartes.filter( function ( c ) { return c.p === p; } ).map( function ( c ) {
					var depart = ( C.depart || {} )[ c.g ] || '';
					return [ c.p + '-' + c.g + c.n, 'Club ' + C.paliers[ p ].nom + ' – ' + C.groupes[ c.g ] + ' ' + c.g + c.n + ' : ' + [ depart ].concat( c.et.map( function ( e ) { return e[ 0 ]; } ) ).filter( Boolean ).join( ', ' ) ];
				} );
				if ( opts.length ) { l.push( [ 'Cartes du club – ' + C.paliers[ p ].nom, opts ] ); }
			} );
		}
		if ( K && K.cartes ) {
			[ 1, 2, 3, 4, 5 ].forEach( function ( d ) {
				var opts = [];
				[ 's', 'i', 'm' ].forEach( function ( g ) {
					( ( K.cartes[ d ] || {} )[ g ] || [] ).forEach( function ( s, i ) {
						opts.push( [ d + g + ( i + 1 ), 'Kibon ' + nomDan( d ) + ' – ' + K.groupes[ g ] + ', carte ' + ( i + 1 ) + ' : ' + [ K.depart[ g ] ].concat( s.split( '|' ) ).join( ', ' ) ] );
					} );
				} );
				if ( opts.length ) { l.push( [ 'Kibon FFTDA – ' + nomDan( d ) + ( d === 1 ? ' (aussi dans les cartes du club, dès le 3e keup)' : '' ), opts ] ); }
			} );
		}
		// 1.39.0 : module C (data/kibon-dan.js) ; une attaque du Hosinsul garde sa vidéo quand le jury la demande à un Dan supérieur.
		var O = window.ClairaOppositionDonnees;
		if ( O ) {
			l.push( [ 'Hanbon kyorugi (tous les Dan)', O.hanbon.contres.map( function ( x, k ) {
				return [ 'K' + ( k + 1 ), 'Hanbon kyorugi – contre ' + ( k + 1 ) + ' : ' + x[ 0 ] + ' (sur ' + O.hanbon.attaque + ')' ];
			} ) ] );
			[ 1, 2, 3, 4, 5 ].forEach( function ( d ) {
				var h = O.hosinsul[ d ];
				if ( h ) { l.push( [ 'Hosinsul – ' + nomDan( d ), h.attaques.map( function ( a, k ) { return [ 'H' + d + '-' + ( k + 1 ), 'Hosinsul ' + nomDan( d ) + ' – ' + ( k + 1 ) + '. ' + a ]; } ) ] ); }
			} );
		}
		return l;
	}

	function monter( racine ) {
		var existantes = CFG.existantes || {}, cartesFaites = CFG.cartes || {};
		var noms = [], vus = {};
		[ window.ClairaCartesLexique, window.ClairaKibonLexique ].forEach( function ( lx ) {
			Object.keys( ( lx && lx.techniques ) || {} ).forEach( function ( t ) { if ( ! vus[ cle( t ) ] ) { vus[ cle( t ) ] = 1; noms.push( t ); } } );
		} );
		noms.sort( function ( a, b ) { return a.localeCompare( b, 'fr', { sensitivity: 'base' } ); } );
		var libelles = {};

		racine.innerHTML = '';
		function radio( nom, valeur, texte, coche ) {
			return el( 'label', { style: 'margin-right:16px;' }, [ el( 'input', { type: 'radio', name: nom, value: valeur, checked: coche } ), ' ' + texte ] );
		}
		var zoneQuoi = el( 'p', {}, [ el( 'strong', { text: 'Vidéo pour' } ), el( 'br' ),
			radio( 'claira-vtech-quoi', 'technique', 'une technique', true ), radio( 'claira-vtech-quoi', 'carte', 'une carte (enchaînement)', false ) ] );
		var liste = el( 'datalist', { id: 'claira-vtech-noms' }, noms.map( function ( t ) { return el( 'option', { value: t } ); } ) );
		var champNom = el( 'input', { type: 'text', class: 'regular-text', list: 'claira-vtech-noms', placeholder: 'ex. Dolyeu Tchagui', autocomplete: 'off' } );
		var blocTechnique = el( 'p', {}, [ el( 'label', {}, [ el( 'strong', { text: 'Technique' } ), el( 'br' ), champNom ] ) ] );
		var choixCarte = el( 'select', { style: 'max-width:100%;' }, [ el( 'option', { value: '', text: '— Choisis la carte —' } ) ].concat( listeCartes().map( function ( g ) {
			return el( 'optgroup', { label: g[ 0 ] }, g[ 1 ].map( function ( o ) { libelles[ o[ 0 ] ] = o[ 1 ]; return el( 'option', { value: o[ 0 ], text: ( cartesFaites[ o[ 0 ] ] ? '🎬 ' : '' ) + o[ 1 ] } ); } ) );
		} ) ) );
		var blocCarte = el( 'p', { style: 'display:none;' }, [ el( 'label', {}, [ el( 'strong', { text: 'Carte' } ), el( 'br' ), choixCarte ] ), el( 'br' ), el( 'span', { class: 'description', text: '🎬 = la carte a déjà une vidéo. Filme l’enchaînement en entier, de la position de départ à la dernière technique.' } ) ] );
		var avisNom = el( 'p', { class: 'description' } );
		var zoneSource = el( 'p', {}, [ el( 'strong', { text: 'Source' } ), el( 'br' ),
			radio( 'claira-vtech-source', 'fichier', 'un fichier (réduit par ton navigateur)', true ), radio( 'claira-vtech-source', 'lien', 'un lien YouTube ou Vimeo', false ) ] );
		var champLien = el( 'input', { type: 'url', class: 'regular-text', placeholder: 'https://youtu.be/…' } );
		var boutonLien = el( 'button', { type: 'button', class: 'button button-primary', text: 'Enregistrer le lien' } );
		var blocLien = el( 'div', { style: 'display:none;' }, [ el( 'p', {}, [ el( 'label', {}, [ el( 'strong', { text: 'Lien' } ), el( 'br' ), champLien ] ) ] ),
			el( 'p', { class: 'description', text: 'La vidéo doit être publique ou « non répertoriée » sur YouTube.' } ), el( 'p', {}, [ boutonLien ] ) ] );
		var champFichier = el( 'input', { type: 'file', accept: 'video/*' } );
		var apercu = el( 'video', { controls: true, muted: true, playsinline: true, preload: 'metadata', style: 'display:none;max-width:100%;max-height:320px;background:#000;' } );
		var champDebut = el( 'input', { type: 'number', min: '0', step: '0.1', value: '0', style: 'width:6em;' } );
		var champFin = el( 'input', { type: 'number', min: '0', step: '0.1', value: '0', style: 'width:6em;' } );
		var zoneCoupe = el( 'p', { style: 'display:none;' }, [ 'Garder de ', champDebut, ' s à ', champFin, ' s ', el( 'span', { class: 'description', text: '(' + MAX_S + ' s au plus)' } ) ] );
		var etat = el( 'p', { 'aria-live': 'polite' } );
		var resultat = el( 'div' );
		var boutonReduire = el( 'button', { type: 'button', class: 'button button-primary', disabled: true, text: 'Réduire la vidéo' } );
		var blocFichier = el( 'div', {}, [ el( 'p', {}, [ el( 'label', {}, [ el( 'strong', { text: 'Vidéo' } ), el( 'br' ), champFichier ] ) ] ), apercu, zoneCoupe, el( 'p', {}, [ boutonReduire ] ) ] );
		var fichier = null, objetUrl = null, sortieUrl = null;

		function quoi() { var r = racine.querySelector( 'input[name="claira-vtech-quoi"]:checked' ); return r ? r.value : 'technique'; }
		function source() { var r = racine.querySelector( 'input[name="claira-vtech-source"]:checked' ); return r ? r.value : 'fichier'; }
		function cible() { return quoi() === 'carte' ? choixCarte.value : champNom.value.trim(); }
		function majNom() {
			if ( quoi() === 'carte' ) {
				avisNom.textContent = ! choixCarte.value ? '' : ( cartesFaites[ choixCarte.value ] ? 'Cette carte a déjà une vidéo : elle sera remplacée.' : 'La vidéo s’affichera sous cette carte pendant le passage.' );
				return;
			}
			var n = champNom.value.trim();
			avisNom.textContent = ! n ? '' : Object.keys( existantes ).some( function ( k ) { return k === cle( n ) || cle( existantes[ k ] ) === cle( n ); } )
				? 'Une vidéo existe déjà pour cette technique : elle sera remplacée.'
				: ( vus[ cle( n ) ] ? 'Technique des cartes : la vidéo s’affichera au toucher.' : 'Nom absent des cartes : vérifie l’orthographe (celle des cartes FFTDA).' );
		}
		function pret() { boutonReduire.disabled = ! ( fichier && cible() && compatible() ); boutonLien.disabled = ! ( cible() && champLien.value.trim() ); }
		function majVue() {
			blocTechnique.style.display = quoi() === 'technique' ? '' : 'none';
			blocCarte.style.display = quoi() === 'carte' ? '' : 'none';
			blocFichier.style.display = source() === 'fichier' ? '' : 'none';
			blocLien.style.display = source() === 'lien' ? '' : 'none';
			majNom(); pret();
		}
		racine.addEventListener( 'change', function ( e ) { if ( e.target && e.target.type === 'radio' ) { majVue(); } } );
		champNom.addEventListener( 'input', function () { majNom(); pret(); } );
		choixCarte.addEventListener( 'change', function () { majNom(); pret(); } );
		champLien.addEventListener( 'input', pret );
		champFichier.addEventListener( 'change', function () {
			fichier = champFichier.files && champFichier.files[ 0 ];
			resultat.innerHTML = ''; etat.textContent = '';
			if ( objetUrl ) { URL.revokeObjectURL( objetUrl ); }
			if ( ! fichier ) { apercu.style.display = 'none'; zoneCoupe.style.display = 'none'; pret(); return; }
			objetUrl = URL.createObjectURL( fichier );
			apercu.src = objetUrl; apercu.style.display = '';
			apercu.onloadedmetadata = function () {
				var d = apercu.duration || 0;
				champDebut.value = '0'; champFin.value = String( Math.round( Math.min( d, MAX_S ) * 10 ) / 10 );
				champDebut.max = champFin.max = String( Math.round( d * 10 ) / 10 );
				zoneCoupe.style.display = '';
				etat.textContent = 'Vidéo d’origine : ' + mo( fichier.size ) + ', ' + sec( d ) + ', ' + apercu.videoWidth + '×' + apercu.videoHeight + '.' +
					( d > MAX_S ? ' Elle sera coupée à ' + MAX_S + ' s : choisis le passage à garder.' : '' );
			};
			apercu.onerror = function () { etat.textContent = 'Ce navigateur ne sait pas lire cette vidéo. Essaie un autre navigateur ou exporte-la en MP4 depuis le téléphone.'; };
			pret();
			if ( ! compatible() ) { proposerTelQuel(); }
		} );

		function envoyer( blob, lien ) {
			var fd = new FormData();
			fd.append( 'action', 'claira_tkd_vtech_envoi' );
			fd.append( 'nonce', CFG.nonce );
			fd.append( 'quoi', quoi() );
			if ( quoi() === 'carte' ) {
				fd.append( 'carte', choixCarte.value );
				fd.append( 'technique', libelles[ choixCarte.value ] || choixCarte.value );
			} else {
				fd.append( 'technique', champNom.value.trim() );
			}
			if ( blob ) { fd.append( 'video', blob, 'video.mp4' ); } else { fd.append( 'lien', lien ); }
			etat.textContent = 'Envoi en cours…';
			var boutons = Array.prototype.slice.call( racine.querySelectorAll( 'button' ) );
			boutons.forEach( function ( b ) { b.disabled = true; } );
			return fetch( CFG.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json().catch( function () { return { success: false, data: { message: 'Réponse inattendue du serveur (' + r.status + ').' } }; } ); } )
				.then( function ( j ) {
					etat.textContent = ( j && j.data && j.data.message ) || ( j && j.success ? 'Vidéo enregistrée.' : 'Envoi refusé.' );
					if ( j && j.success ) { setTimeout( function () { window.location.reload(); }, 1500 ); } else { boutons.forEach( function ( b ) { b.disabled = false; } ); pret(); }
				} )
				.catch( function () { etat.textContent = 'Envoi impossible (connexion ?).'; boutons.forEach( function ( b ) { b.disabled = false; } ); pret(); } );
		}
		boutonLien.addEventListener( 'click', function () { envoyer( null, champLien.value.trim() ); } );

		function proposerTelQuel() {
			resultat.innerHTML = '';
			var ok = fichier && /mp4$/i.test( fichier.type || fichier.name ) && fichier.size <= MAX_O;
			resultat.appendChild( el( 'p', { class: 'notice notice-warning inline', style: 'padding:8px 12px;', text: 'Ton navigateur ne sait pas réduire la vidéo (il faut Chrome, Edge, Safari 16.4 ou Firefox récent). ' +
				( ok ? 'Ce fichier est un MP4 de ' + mo( fichier.size ) + ' : il peut être envoyé tel quel (le serveur vérifie la durée et la taille de l’image).' : 'Réduis-la d’abord (export 720p du téléphone) : MP4 de ' + mo( MAX_O ) + ' au plus. Ou utilise un lien YouTube.' ) } ) );
			if ( ok ) { resultat.appendChild( el( 'button', { type: 'button', class: 'button button-primary', text: 'Envoyer tel quel', onclick: function () { if ( ! cible() ) { etat.textContent = quoi() === 'carte' ? 'Choisis la carte.' : 'Indique le nom de la technique.'; return; } envoyer( fichier ); } } ) ); }
		}

		boutonReduire.addEventListener( 'click', async function () {
			var d = apercu.duration || 0;
			var debut = Math.max( 0, parseFloat( champDebut.value ) || 0 ), fin = Math.min( d, parseFloat( champFin.value ) || d );
			if ( fin - debut > MAX_S ) { fin = debut + MAX_S; champFin.value = String( Math.round( fin * 10 ) / 10 ); }
			if ( fin - debut < 0.5 ) { etat.textContent = 'Le passage gardé est trop court.'; return; }
			boutonReduire.disabled = true; champFichier.disabled = true; resultat.innerHTML = '';
			etat.textContent = 'Réduction… 0 % (la vidéo défile, ne change pas d’onglet)';
			try {
				var r = await reduire( apercu, debut, fin, function ( p ) { etat.textContent = 'Réduction… ' + Math.round( p * 100 ) + ' % (la vidéo défile, ne change pas d’onglet)'; } );
				if ( sortieUrl ) { URL.revokeObjectURL( sortieUrl ); }
				sortieUrl = URL.createObjectURL( r.blob );
				etat.textContent = 'Vidéo réduite : ' + mo( r.blob.size ) + ' (au lieu de ' + mo( fichier.size ) + '), ' + r.largeur + '×' + r.hauteur + ', sans le son. Vérifie-la avant l’envoi.';
				resultat.appendChild( el( 'video', { src: sortieUrl, controls: true, muted: true, playsinline: true, style: 'max-width:100%;max-height:320px;background:#000;display:block;margin:8px 0;' } ) );
				if ( r.blob.size > MAX_O ) {
					resultat.appendChild( el( 'p', { class: 'notice notice-error inline', style: 'padding:8px 12px;', text: 'Encore trop lourde (' + mo( MAX_O ) + ' au plus) : garde un passage plus court.' } ) );
				} else {
					resultat.appendChild( el( 'p', {}, [ el( 'button', { type: 'button', class: 'button button-primary', text: 'Envoyer cette vidéo', onclick: function () { envoyer( r.blob ); } } ) ] ) );
				}
			} catch ( e ) {
				etat.textContent = 'Réduction impossible : ' + ( e && e.message ? e.message : e );
				proposerTelQuel();
			}
			boutonReduire.disabled = false; champFichier.disabled = false;
		} );

		[ zoneQuoi, liste, blocTechnique, blocCarte, avisNom, zoneSource, blocLien, blocFichier, etat, resultat ].forEach( function ( n ) { racine.appendChild( n ); } );
		if ( ! compatible() ) { racine.insertBefore( el( 'p', { class: 'description', text: 'Ce navigateur ne sait pas réduire les vidéos : un MP4 déjà léger (' + mo( MAX_O ) + ' au plus, 30 s, 720p) pourra être envoyé tel quel, ou utilise un lien YouTube.' } ), racine.firstChild ); }
		majVue();
	}

	window.ClairaVideosTechniques = Object.assign( CFG, { mp4: mp4, reduire: reduire, compatible: compatible } );
	var r = document.getElementById( 'claira-vtech-app' );
	if ( r ) { monter( r ); }
}() );
