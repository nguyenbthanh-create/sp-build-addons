/* Billetterie HelloAsso – contrôle d'accès par QR code, avec mode hors ligne de secours.
 *
 * En ligne : chaque billet est vérifié par le serveur (validation atomique, un seul passage).
 * Hors ligne : le téléphone vérifie avec la liste téléchargée (empreintes SHA-256 des codes),
 * mémorise les entrées et les envoie au serveur dès que le réseau revient.
 */
(function () {
	'use strict';
	var $ = function (id) { return document.getElementById(id); };
	var select = $('bha-scan-event');
	if (!select) return;

	var result = $('bha-scan-result');
	var scanner = null;
	var busy = false;
	var lastCode = '', lastAt = 0;
	var resetTimer;
	var offline = false;      // dernier appel serveur en échec réseau
	var syncing = false;
	var TIMEOUT = 5000;       // au-delà, on considère le réseau comme coupé
	var canHash = !!(window.crypto && crypto.subtle && window.TextEncoder);

	/* ---------- Stockage local (try/catch : navigation privée, stockage plein…) ---------- */
	function load(key, def) { try { var v = localStorage.getItem(key); return v ? JSON.parse(v) : def; } catch (e) { return def; } }
	function save(key, v) { try { localStorage.setItem(key, JSON.stringify(v)); return true; } catch (e) { return false; } }
	function listKey() { return 'bha_offline_list_' + select.value; }
	var QUEUE = 'bha_offline_queue';

	/* ---------- Son / vibration ---------- */
	var audio;
	function beep(ok) {
		try {
			audio = audio || new (window.AudioContext || window.webkitAudioContext)();
			var o = audio.createOscillator(), g = audio.createGain();
			o.frequency.value = ok ? 880 : 220;
			o.type = ok ? 'sine' : 'square';
			g.gain.value = 0.15;
			o.connect(g); g.connect(audio.destination);
			o.start(); o.stop(audio.currentTime + (ok ? 0.15 : 0.5));
		} catch (e) {}
		if (navigator.vibrate) navigator.vibrate(ok ? 80 : [200, 80, 200]);
	}

	/* ---------- Affichage ---------- */
	function show(state, msg, info) {
		result.className = 'bha-scan-result is-' + state;
		result.querySelector('.bha-scan-icon').textContent = state === 'ok' ? '✓' : (state === 'idle' ? '⌁' : (state === 'wait' ? '…' : '✕'));
		result.querySelector('.bha-scan-msg').textContent = msg;
		var box = result.querySelector('.bha-scan-info');
		box.innerHTML = '';
		if (info) {
			[info.direct, info.seat, info.category, info.name].filter(Boolean).forEach(function (t) {
				var d = document.createElement('div'); d.textContent = t; box.appendChild(d);
			});
			if (info.offline) {
				var o = document.createElement('div'); o.className = 'bha-scan-offline-tag'; o.textContent = 'Vérifié hors ligne'; box.appendChild(o);
			}
		}
		clearTimeout(resetTimer);
		if (state !== 'idle' && state !== 'wait') {
			resetTimer = setTimeout(function () { show('idle', 'En attente d\'un billet…'); }, 4000);
		}
	}

	function stats(s) {
		if (!s) return;
		$('bha-scan-entered').textContent = s.entered;
		$('bha-scan-sold').textContent = s.sold;
	}

	function log(res, extra) {
		var li = document.createElement('li');
		li.className = 'is-' + res.result;
		li.textContent = new Date().toLocaleTimeString() + ' — ' + (extra ? extra + ' — ' : '') + res.message + (res.seat ? ' — ' + res.seat : '') + (res.name ? ' — ' + res.name : '');
		var ul = $('bha-scan-log');
		ul.insertBefore(li, ul.firstChild);
		while (ul.children.length > 50) ul.removeChild(ul.lastChild);
	}

	function netStatus() {
		var bar = $('bha-scan-net');
		if (!bar) return;
		var q = load(QUEUE, []).length;
		var l = load(listKey(), null);
		var n = l ? Object.keys(l.tickets).length : 0;
		bar.className = 'bha-scan-net ' + (offline ? 'is-offline' : 'is-online');
		var parts = [offline ? '● HORS LIGNE – vérification avec la liste du téléphone' : '● En ligne'];
		if (q) parts.push(q + ' entrée' + (q > 1 ? 's' : '') + ' en attente d\'envoi');
		parts.push(n ? 'Liste hors ligne : ' + n + ' billets (mise à jour ' + l.time + ')' : 'Liste hors ligne : pas encore téléchargée');
		if (!canHash) parts.push('⚠ mode hors ligne indisponible (le site doit être en HTTPS)');
		bar.textContent = parts.join('  ·  ');
	}

	/* ---------- Appels serveur (avec délai maximum) ---------- */
	function api(path, opts) {
		opts = opts || {};
		opts.headers = Object.assign({ 'X-WP-Nonce': BHA_SCAN.nonce, 'Content-Type': 'application/json' }, opts.headers || {});
		opts.credentials = 'same-origin';
		var ctrl = window.AbortController ? new AbortController() : null;
		if (ctrl) opts.signal = ctrl.signal;
		var timer = setTimeout(function () { if (ctrl) ctrl.abort(); }, TIMEOUT);
		return fetch(BHA_SCAN.api + path, opts)
			.then(function (r) {
				return r.text().then(function (txt) {
					var j = null;
					try { j = JSON.parse(txt); } catch (e) {}
					// Serveur en panne ou réponse illisible : comme une coupure réseau.
					if (!j || typeof j !== 'object' || r.status >= 500) throw new Error('server');
					clearTimeout(timer);
					if (!r.ok) { j.httpError = true; throw j; }
					return j;
				});
			}).catch(function (e) {
				clearTimeout(timer);
				if (e && e.httpError) throw e;
				var err = new Error('network'); err.network = true; throw err;
			});
	}

	/* ---------- Liste hors ligne ---------- */
	function refreshList() {
		var ev = select.value;
		return api('/scan-list?event_id=' + encodeURIComponent(ev)).then(function (d) {
			// On conserve les entrées faites hors ligne et pas encore envoyées.
			var pending = load(QUEUE, []).filter(function (q) { return String(q.event_id) === String(ev); });
			var old = load(listKey(), null);
			pending.forEach(function (q) {
				if (d.tickets[q.hash]) { d.tickets[q.hash].s = 'used'; d.tickets[q.hash].a = q.time; }
			});
			if (!save('bha_offline_list_' + ev, { at: Date.now(), time: new Date().toLocaleTimeString().slice(0, 5), tickets: d.tickets })) {
				log({ result: 'invalid', message: 'Impossible d\'enregistrer la liste hors ligne sur ce téléphone (stockage indisponible)' });
			}
			if (offline) { offline = false; }
			netStatus();
			return old;
		}).catch(function (e) { if (e && e.network) { offline = true; } netStatus(); });
	}

	function sha256(text) {
		return crypto.subtle.digest('SHA-256', new TextEncoder().encode(text)).then(function (buf) {
			return Array.prototype.map.call(new Uint8Array(buf), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
		});
	}

	function normalize(raw) {
		var c = (raw || '').trim().toLowerCase();
		if (c.indexOf('bha1:') === 0) c = c.slice(5);
		return c.replace(/[\s\-.]+/g, '');
	}

	/** Vérification locale (réseau coupé). */
	// uncertain = la requête en ligne a expiré : le serveur a peut-être déjà enregistré l'entrée.
	function checkOffline(code, uncertain) {
		if (!canHash) {
			show('invalid', 'Réseau indisponible et mode hors ligne impossible (site non HTTPS)');
			beep(false);
			return Promise.resolve();
		}
		var list = load(listKey(), null);
		if (!list) {
			show('invalid', 'Réseau indisponible et liste hors ligne non téléchargée');
			beep(false);
			return Promise.resolve();
		}
		if (!/^[a-f0-9]{32}$/.test(code)) {
			var bad = { result: 'invalid', message: 'QR code non reconnu' };
			show('invalid', bad.message); beep(false); log(bad, 'hors ligne');
			return Promise.resolve();
		}
		return sha256(code).then(function (h) {
			var t = list.tickets[h];
			var info = t ? { seat: t.p, category: t.c, name: t.n, offline: true } : { offline: true };
			var res;
			if (!t) res = { result: 'invalid', message: 'Billet inconnu' };
			else if (t.s === 'used') res = { result: 'used', message: 'DÉJÀ SCANNÉ' + (t.a ? ' (' + t.a + ')' : '') };
			else if (t.s === 'cancelled') res = { result: 'invalid', message: 'Billet annulé' };
			else if (t.s === 'conflict') res = { result: 'invalid', message: 'Billet en conflit – voir la billetterie' };
			else if (t.x) res = { result: 'wrong', message: 'MAUVAISE ENTRÉE', direct: t.d };
			else {
				res = { result: 'ok', message: 'Entrée validée' };
				t.s = 'used';
				t.a = new Date().toLocaleTimeString().slice(0, 5);
				save(listKey(), list);
				var q = load(QUEUE, []);
				q.push({ code: code, hash: h, event_id: +select.value, time: t.a, uncertain: !!uncertain });
				if (!save(QUEUE, q)) log({ result: 'invalid', message: 'Attention : entrée non mémorisée (stockage plein)' });
			}
			Object.assign(res, info);
			show(res.result, res.message, res);
			beep(res.result === 'ok');
			log(res, 'hors ligne');
			netStatus();
		});
	}

	/** Envoi au serveur des entrées faites hors ligne. */
	function sync() {
		var q = load(QUEUE, []);
		if (!q.length || syncing) return;
		syncing = true;
		var item = q[0];
		api('/scan', { method: 'POST', body: JSON.stringify({ code: item.code, event_id: item.event_id }) })
			.then(function (res) {
				offline = false;
				if (res.result === 'used' && item.uncertain) {
					// La requête d'origine était bien arrivée au serveur avant la coupure : pas de double entrée.
					log({ result: 'ok', message: 'Entrée confirmée par le serveur', seat: res.seat, name: res.name }, 'synchro');
				} else if (res.result === 'used') {
					log({ result: 'used', message: 'ATTENTION double entrée probable : billet aussi scanné ailleurs pendant la coupure (' + res.message + ')', seat: res.seat, name: res.name }, 'synchro');
				} else if (res.result !== 'ok') {
					log({ result: 'invalid', message: 'Entrée hors ligne refusée par le serveur : ' + res.message, seat: res.seat, name: res.name }, 'synchro');
				}
				stats(res.stats);
				var rest = load(QUEUE, []);
				rest.shift();
				save(QUEUE, rest);
				syncing = false;
				netStatus();
				if (rest.length) sync();
			})
			.catch(function (e) {
				syncing = false;
				if (e && e.network) { offline = true; }
				else {
					// Erreur côté serveur (ex. session expirée) : on garde l'entrée et on prévient.
					log({ result: 'invalid', message: 'Synchronisation impossible : ' + ((e && e.message) || 'erreur serveur') + ' — rechargez la page une fois le réseau revenu' });
				}
				netStatus();
			});
	}

	/* ---------- Vérification d'un billet ---------- */
	function check(raw) {
		var code = normalize(raw);
		if (!code || busy) return;
		// Évite de traiter 10 fois le même QR resté devant la caméra.
		if (code === lastCode && Date.now() - lastAt < 3500) return;
		lastCode = code; lastAt = Date.now();
		busy = true;
		var done = function () { busy = false; };

		if (offline) {
			checkOffline(code).then(done, done);
			return;
		}
		show('wait', 'Vérification…');
		api('/scan', { method: 'POST', body: JSON.stringify({ code: code, event_id: +select.value }) })
			.then(function (res) {
				show(res.result, res.message, res);
				beep(res.result === 'ok');
				log(res);
				stats(res.stats);
				// On tient aussi la liste locale à jour.
				if (res.result === 'ok' && canHash) {
					sha256(code).then(function (h) {
						var l = load(listKey(), null);
						if (l && l.tickets[h]) { l.tickets[h].s = 'used'; l.tickets[h].a = new Date().toLocaleTimeString().slice(0, 5); save(listKey(), l); }
					});
				}
				done();
			})
			.catch(function (err) {
				if (err && err.network) {
					// Réseau coupé : bascule automatique en mode hors ligne.
					offline = true;
					netStatus();
					checkOffline(code, true).then(done, done);
					return;
				}
				show('invalid', (err && err.message) || 'Erreur serveur – réessayez');
				beep(false);
				done();
			});
	}

	function loadStats() {
		api('/scan-stats?event_id=' + encodeURIComponent(select.value))
			.then(function (r) { stats(r.stats); if (offline) { offline = false; netStatus(); } sync(); })
			.catch(function (e) { if (e && e.network && !offline) { offline = true; netStatus(); } });
	}

	select.addEventListener('change', function () {
		var u = new URL(location.href); u.searchParams.set('event', select.value); history.replaceState(null, '', u);
		loadStats();
		refreshList();
	});
	var btn = $('bha-scan-refresh');
	if (btn) btn.addEventListener('click', function () { btn.disabled = true; refreshList().then(function () { btn.disabled = false; }); });
	window.addEventListener('online', function () { loadStats(); });
	window.addEventListener('offline', function () { offline = true; netStatus(); });

	// Listes de plus de 3 jours : effacées de ce téléphone.
	try {
		Object.keys(localStorage).forEach(function (k) {
			if (k.indexOf('bha_offline_list_') !== 0) return;
			var l = load(k, {});
			if (!l.at || Date.now() - l.at > 3 * 86400000) localStorage.removeItem(k);
		});
	} catch (e) {}

	netStatus();
	loadStats();
	refreshList();
	setInterval(loadStats, 15000);        // détecte le retour du réseau + synchronise
	setInterval(refreshList, 5 * 60000);  // liste hors ligne à jour toutes les 5 minutes

	/* ---------- Caméra ---------- */
	$('bha-scan-start').addEventListener('click', function () {
		if (!window.Html5Qrcode) { show('invalid', 'Lecteur QR indisponible'); return; }
		scanner = scanner || new Html5Qrcode('bha-reader', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
		scanner.start(
			{ facingMode: 'environment' },
			{ fps: 12, qrbox: function (w, h) { var s = Math.floor(Math.min(w, h) * 0.75); return { width: s, height: s }; } },
			check,
			function () {}
		).then(function () {
			$('bha-scan-start').hidden = true;
			$('bha-scan-stop').hidden = false;
		}).catch(function (e) {
			show('invalid', 'Caméra inaccessible : autorisez la caméra et vérifiez que le site est en HTTPS.');
			console.error(e);
		});
	});
	$('bha-scan-stop').addEventListener('click', function () {
		if (!scanner) return;
		scanner.stop().then(function () {
			$('bha-scan-start').hidden = false;
			$('bha-scan-stop').hidden = true;
		});
	});

	$('bha-scan-manual').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = $('bha-scan-code');
		lastCode = ''; // une saisie manuelle est toujours traitée
		check(f.value);
		f.value = '';
		f.focus();
	});
})();
