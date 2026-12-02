/* Billetterie HelloAsso – application de contrôle à l'entrée (plein écran, installable, hors ligne). */
(function () {
	'use strict';
	var CFG = window.BHA_APP;
	var root = document.getElementById('app');

	/* ================= Outils ================= */
	function h(tag, attrs, kids) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			var v = attrs[k];
			if (v == null || v === false) return;
			if (k === 'class') e.className = v;
			else if (k === 'text') e.textContent = v;
			else if (k.indexOf('on') === 0) e.addEventListener(k.slice(2), v);
			else e.setAttribute(k, v === true ? '' : v);
		});
		(kids || []).forEach(function (c) { if (c != null) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
		return e;
	}
	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function load(k, d) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } }
	function save(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch (e) { return false; } }
	function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
	var canHash = !!(window.crypto && crypto.subtle && window.TextEncoder);
	function sha256(t) {
		return crypto.subtle.digest('SHA-256', new TextEncoder().encode(t)).then(function (b) {
			return Array.prototype.map.call(new Uint8Array(b), function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
		});
	}
	function nowHM() { var d = new Date(); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }

	/* ================= État ================= */
	var S = load('bha_app_setup', {});          // { event, entrance, device }
	var events = [];
	var offline = false;
	var tickets = [];                           // liste de l'événement (aussi utilisée hors ligne)
	var byHash = {};
	var live = null, feed = [], lastFeedId = 0;
	var tab = 'scan';
	var QUEUE = 'bha_app_queue';

	function ev() { for (var i = 0; i < events.length; i++) if (events[i].id === S.event) return events[i]; return null; }
	function entrance() { var e = ev(); if (!e) return null; for (var i = 0; i < e.entrances.length; i++) if (e.entrances[i].id === S.entrance) return e.entrances[i]; return null; }
	// t.g : porte imposée à l'invitation, qui remplace celle de la place.
	function accepts(ent, t) { return !ent || (t.g ? ent.id === t.g : (ent.all || (ent.sections || []).indexOf(t.sec) !== -1)); }
	// Entrées que ce compte peut tenir (« any » : choix libre, y compris « toutes entrées »).
	function mine(e) { return e.any === false ? e.entrances.filter(function (x) { return (e.mine || []).indexOf(x.id) !== -1; }) : e.entrances; }
	function entranceOk() { var e = ev(); return !!e && (e.any !== false || mine(e).some(function (x) { return x.id === S.entrance; })); }
	function entrancesFor(t) {
		var e = ev(); if (!e) return [];
		var sec = t.sec;
		if (t.g) return e.entrances.filter(function (x) { return x.id === t.g; }).map(function (x) { return x.name; });
		var l = e.entrances.filter(function (x) { return !x.all && (x.sections || []).indexOf(sec) !== -1; });
		if (!l.length) l = e.entrances.filter(function (x) { return x.all; });
		return l.map(function (x) { return x.name; });
	}

	/* ================= Réseau ================= */
	function api(path, body, timeout) {
		var opts = { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'X-WP-Nonce': CFG.nonce } };
		if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
		var ctrl = window.AbortController ? new AbortController() : null;
		if (ctrl) opts.signal = ctrl.signal;
		var timer = setTimeout(function () { if (ctrl) ctrl.abort(); }, timeout || 6000);
		return fetch(CFG.api + path, opts).then(function (r) {
			return r.text().then(function (txt) {
				var j = null;
				try { j = JSON.parse(txt); } catch (e) {}
				// Serveur en panne ou réponse illisible (page d'erreur, portail wifi…) : comme une coupure réseau.
				if (!j || typeof j !== 'object' || r.status >= 500) throw new Error('server');
				clearTimeout(timer);
				if (!r.ok) { j.http = r.status; throw j; }
				setOnline(true);
				return j;
			});
		}).catch(function (err) {
			clearTimeout(timer);
			if (err && err.http) throw err;
			setOnline(false);
			var e = new Error('network'); e.network = true; throw e;
		});
	}
	function setOnline(on) {
		if (offline === !on) return;
		offline = !on;
		renderStatus();
		if (on) sync();
	}

	/* ================= Liste des billets (+ hors ligne) ================= */
	function ticketsKey() { return 'bha_app_tickets_' + S.event; }
	/** Liste gardée sur le téléphone : sans les numéros de téléphone des acheteurs. */
	function saveTickets(at) {
		return save(ticketsKey(), { at: at, list: tickets.map(function (t) { var c = Object.assign({}, t); delete c.ph; return c; }) });
	}
	/** Efface les listes des événements passés (gardées : celles des événements encore proposés). */
	function purgeLists() {
		try {
			Object.keys(localStorage).forEach(function (k) {
				if (k.indexOf('bha_app_tickets_') !== 0) return;
				var id = k.slice(16);
				if (!events.some(function (e) { return String(e.id) === id; })) localStorage.removeItem(k);
			});
		} catch (e) {}
	}
	/** Déconnexion : rien ne reste sur le téléphone, sauf des entrées pas encore envoyées. */
	function clearPhone() {
		try {
			Object.keys(localStorage).forEach(function (k) {
				if (k.indexOf('bha_app_tickets_') === 0 || k === 'bha_app_alerts') localStorage.removeItem(k);
			});
		} catch (e) {}
	}
	function indexTickets() { byHash = {}; tickets.forEach(function (t) { byHash[t.h] = t; }); }
	function loadTickets() {
		var c = load(ticketsKey(), null);
		if (c) { tickets = c.list; indexTickets(); }
		return api('/app/tickets?event_id=' + S.event).then(function (d) {
			// On garde les entrées faites hors ligne pas encore envoyées.
			var pend = {};
			load(QUEUE, []).forEach(function (q) { if (q.event_id === S.event && q.h) pend[q.h] = q.time; });
			d.tickets.forEach(function (t) { if (pend[t.h] && t.s === 'valid') { t.s = 'used'; t.a = pend[t.h]; } });
			tickets = d.tickets; indexTickets();
			if (!saveTickets(d.at)) toast('Stockage du téléphone plein : mode hors ligne limité');
			S.listAt = d.at; renderStatus();
			if (tab === 'list') renderList();
		}).catch(function () { renderStatus(); });
	}

	/* ================= Synchronisation des entrées hors ligne ================= */
	var syncing = false;
	function sync() {
		var q = load(QUEUE, []);
		if (!q.length || syncing) return;
		syncing = true;
		var it = q[0];
		var path = it.ticket_id ? '/app/checkin' : '/app/scan';
		api(path, { code: it.code, ticket_id: it.ticket_id, event_id: it.event_id, entrance: it.entrance, device: it.device, force: it.force ? 1 : 0 }).then(function (res) {
			if (res.result === 'used' && !it.uncertain) addAlert('Double entrée probable (scanné ailleurs pendant la coupure) : ' + (res.name || '') + ' — ' + (res.seat || ''));
			else if (res.result === 'invalid' || res.result === 'wrong') addAlert('Entrée hors ligne refusée par le serveur : ' + res.message + ' — ' + (res.name || ''));
			var rest = load(QUEUE, []); rest.shift(); save(QUEUE, rest);
			syncing = false; renderStatus();
			if (rest.length) sync();
		}).catch(function (e) {
			syncing = false;
			if (!e.network) { addAlert('Synchronisation impossible (' + (e.message || 'erreur') + '). Rechargez l\'application une fois connecté.'); }
			renderStatus();
		});
	}

	/* ================= Son / vibration ================= */
	var audio;
	function beep(kind) {
		try {
			audio = audio || new (window.AudioContext || window.webkitAudioContext)();
			var tones = { ok: [[880, .12]], used: [[300, .25], [300, .25]], invalid: [[200, .5]], wrong: [[660, .15], [440, .15], [660, .15]] }[kind] || [[500, .1]];
			var t = audio.currentTime;
			tones.forEach(function (x) {
				var o = audio.createOscillator(), g = audio.createGain();
				o.frequency.value = x[0]; o.type = kind === 'ok' ? 'sine' : 'square'; g.gain.value = .14;
				o.connect(g); g.connect(audio.destination); o.start(t); o.stop(t + x[1]); t += x[1] + .06;
			});
		} catch (e) {}
		if (navigator.vibrate) navigator.vibrate({ ok: 80, used: [200, 80, 200], invalid: [400], wrong: [100, 60, 100, 60, 100] }[kind] || 50);
	}

	/* ================= Vérification d'un billet ================= */
	var busy = false, lastCode = '', lastAt = 0;
	function normalize(raw) {
		var c = (raw || '').trim().toLowerCase();
		if (c.indexOf('bha1:') === 0) c = c.slice(5);
		return c.replace(/[\s\-.]+/g, '');
	}

	function check(raw, force, ticketId) {
		var code = ticketId ? '' : normalize(raw);
		if (!ticketId && !code) return;
		if (busy) return;
		if (!ticketId && !force && code === lastCode && Date.now() - lastAt < 3500) return;
		lastCode = code; lastAt = Date.now();
		busy = true;
		var done = function () { busy = false; };
		var body = { code: code, ticket_id: ticketId || 0, event_id: S.event, entrance: S.entrance || '', device: S.device || '', force: force ? 1 : 0 };
		if (offline) { checkOffline(body, false).then(done, done); return; }
		showResult({ result: 'wait', message: 'Vérification…' });
		api(ticketId ? '/app/checkin' : '/app/scan', body, 5000).then(function (res) {
			markLocal(res);
			showResult(res, body);
			done();
		}).catch(function (e) {
			if (e.network) { checkOffline(body, true).then(done, done); return; }
			showResult({ result: 'invalid', message: e.http === 403 ? 'Session expirée : rechargez l\'application' : (e.message || 'Erreur serveur') });
			done();
		});
	}

	function markLocal(res) {
		if (res.result !== 'ok' || !res.ticket_id) return;
		tickets.forEach(function (t) { if (t.id === res.ticket_id) { t.s = 'used'; t.a = nowHM(); t.by = CFG.user; } });
		saveTickets(S.listAt);
	}

	/** Contrôle sans réseau, avec la liste du téléphone et les règles d'entrée. */
	function checkOffline(body, uncertain) {
		if (!tickets.length) { showResult({ result: 'invalid', message: 'Pas de réseau et liste des billets non téléchargée' }); return Promise.resolve(); }
		var find = body.ticket_id
			? Promise.resolve(tickets.filter(function (t) { return t.id === body.ticket_id; })[0])
			: (canHash && /^[a-f0-9]{32}$/.test(body.code) ? sha256(body.code).then(function (hh) { return byHash[hh]; }) : Promise.resolve(null));
		return find.then(function (t) {
			var res;
			if (!t) res = { result: 'invalid', message: /^[a-f0-9]{32}$/.test(body.code) ? 'Billet inconnu' : 'QR code non reconnu' };
			else {
				var info = { name: t.n, seat: t.p, category: t.c, ticket_id: t.id };
				var ent = entrance();
				if (t.s === 'used') res = Object.assign({ result: 'used', message: 'DÉJÀ SCANNÉ' + (t.a ? ' à ' + t.a : '') + (t.by ? ' par ' + t.by : '') }, info);
				else if (t.s !== 'valid') res = Object.assign({ result: 'invalid', message: t.s === 'cancelled' ? 'Billet annulé' : 'Billet en conflit' }, info);
				else if (!accepts(ent, t) && !(body.force && ent.mode === 'warn')) {
					var go = entrancesFor(t);
					res = Object.assign({ result: 'wrong', message: 'MAUVAISE ENTRÉE', direct: go.length ? 'Diriger vers : ' + go.join(' ou ') : '', can_force: ent.mode === 'warn' }, info);
				} else {
					res = Object.assign({ result: 'ok', message: body.ticket_id ? 'Entrée validée manuellement' : (body.force ? 'Entrée validée (hors secteur)' : 'Entrée validée') }, info);
					t.s = 'used'; t.a = nowHM(); t.by = CFG.user;
					saveTickets(S.listAt);
					var q = load(QUEUE, []);
					q.push({ code: body.code, ticket_id: body.ticket_id, h: t.h, event_id: S.event, entrance: body.entrance, device: body.device, force: body.force, time: t.a, uncertain: uncertain });
					if (!save(QUEUE, q)) addAlert('Attention : entrée non mémorisée (stockage plein)');
				}
			}
			res.offline = true;
			showResult(res, body);
			renderStatus();
		});
	}

	/* ================= Écran de résultat ================= */
	var resultTimer;
	function showResult(res, body) {
		var ov = $('#result');
		clearTimeout(resultTimer);
		ov.className = 'result is-' + res.result;
		ov.innerHTML = '';
		var icons = { ok: '✓', used: '✕', invalid: '✕', wrong: '⇄', wait: '…' };
		var titles = { ok: res.message || 'Entrée validée', used: 'DÉJÀ SCANNÉ', invalid: res.message || 'Billet invalide', wrong: 'MAUVAISE ENTRÉE', wait: res.message };
		ov.appendChild(h('div', { class: 'r-icon', text: icons[res.result] || '•' }));
		ov.appendChild(h('div', { class: 'r-title', text: titles[res.result] }));
		if (res.result === 'used') ov.appendChild(h('div', { class: 'r-sub', text: res.message.replace('DÉJÀ SCANNÉ', '').trim() }));
		if (res.name) ov.appendChild(h('div', { class: 'r-name', text: res.name }));
		if (res.seat) ov.appendChild(h('div', { class: 'r-seat', text: res.seat }));
		if (res.category) ov.appendChild(h('div', { class: 'r-cat', text: res.category }));
		if (res.direct) ov.appendChild(h('div', { class: 'r-direct', text: '➜ ' + res.direct }));
		if (res.offline) ov.appendChild(h('div', { class: 'r-tag', text: 'Vérifié hors ligne' }));
		if (res.result !== 'wait') beep(res.result);
		if (res.result === 'wrong' && res.can_force && body) {
			ov.appendChild(h('div', { class: 'r-actions' }, [
				h('button', { class: 'btn btn-light', text: 'Fermer', onclick: function (e) { e.stopPropagation(); hideResult(); } }),
				h('button', { class: 'btn btn-force', text: 'Valider quand même', onclick: function (e) {
					e.stopPropagation(); lastCode = '';
					check(body.code, true, body.ticket_id);
				} })
			]));
			resultTimer = setTimeout(hideResult, 10000);
		} else if (res.result !== 'wait') {
			resultTimer = setTimeout(hideResult, res.result === 'ok' ? 2200 : 4500);
		}
		ov.hidden = false;
		if (res.result !== 'wait') { lastFeedPoll = 0; }
	}
	function hideResult() { var ov = $('#result'); if (ov) ov.hidden = true; }

	/* ================= Alertes locales ================= */
	var alerts = load('bha_app_alerts', []);
	function addAlert(msg) { alerts.unshift({ t: nowHM(), m: msg }); alerts = alerts.slice(0, 30); save('bha_app_alerts', alerts); toast(msg); if (tab === 'live') renderLive(); }
	function toast(msg) {
		var t = h('div', { class: 'toast', text: msg });
		document.body.appendChild(t);
		setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 400); }, 4500);
	}

	/* ================= Interface ================= */
	function renderStatus() {
		var bar = $('#status');
		if (!bar) return;
		var q = load(QUEUE, []).length;
		bar.className = 'status ' + (offline ? 'is-off' : 'is-on');
		bar.textContent = (offline ? '● HORS LIGNE' : '● En ligne') + (q ? ' · ' + q + ' en attente' : '') + (tickets.length ? ' · ' + tickets.length + ' billets sur le téléphone' : ' · liste non téléchargée');
	}

	function shell() {
		root.innerHTML = '';
		var e = ev(), ent = entrance();
		root.appendChild(h('header', { class: 'top' }, [
			h('button', { class: 'top-ev', onclick: setup }, [
				h('span', { class: 'top-title', text: e ? e.title : 'Choisir un événement' }),
				h('span', { class: 'top-ent', text: (ent ? ent.name + (ent.all ? '' : ' · ' + (ent.mode === 'warn' ? 'avertissement' : 'bloquant')) : 'Toutes entrées') + (S.device ? ' · ' + S.device : '') })
			]),
			h('span', { class: 'top-user', text: CFG.user })
		]));
		root.appendChild(h('div', { id: 'status', class: 'status' }));
		root.appendChild(h('main', { id: 'view' }));
		root.appendChild(h('nav', { class: 'tabs' }, [
			tabBtn('scan', '⌁', 'Scanner'), tabBtn('live', '◔', 'Direct'), tabBtn('list', '☰', 'Billets')
		]));
		root.appendChild(h('div', { id: 'result', class: 'result', hidden: true, onclick: hideResult }));
		renderStatus();
		show(tab);
	}
	var ICONS = {
		scan: '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
		live: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>'
	};
	function tabBtn(id, ico, label) {
		var b = h('button', { class: 'tab' + (tab === id ? ' is-active' : ''), 'data-tab': id, onclick: function () { show(id); } }, [h('span', { class: 'tab-ico' }), h('span', { text: label })]);
		b.firstChild.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + ICONS[id] + '</svg>';
		return b;
	}
	function show(id) {
		if (tab === 'scan' && id !== 'scan') stopCamera();
		tab = id;
		document.querySelectorAll('.tab').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-tab') === id); });
		({ scan: renderScan, live: renderLive, list: renderList })[id]();
		if (id === 'live') pollLive(true);
	}

	/* ---------- Configuration (événement / entrée / téléphone) ---------- */
	function setup() {
		stopCamera();
		root.innerHTML = '';
		var sel = h('select', { id: 'su-ev' });
		events.forEach(function (e) { sel.appendChild(h('option', { value: e.id, text: e.title + ' — ' + e.date })); });
		if (S.event) sel.value = S.event;
		var entBox = h('div', { class: 'su-ents' });
		function fillEnts() {
			var e = events.filter(function (x) { return String(x.id) === sel.value; })[0];
			entBox.innerHTML = '';
			var opts = (e && e.any === false ? [] : [{ id: '', name: 'Toutes entrées (pas de contrôle de secteur)' }]).concat(e ? mine(e) : []);
			if (!opts.length) { entBox.appendChild(h('p', { class: 'warn', text: 'Aucune entrée ne vous est attribuée pour cet événement.' })); return; }
			opts.forEach(function (o) {
				var lbl = o.id ? o.name + (o.all ? ' — toutes zones' : ' — ' + (o.mode === 'warn' ? 'avertissement' : 'bloquant')) : o.name;
				var secs = o.id && !o.all ? (o.sections || []).map(function (sid) { var s = e.sections.filter(function (x) { return x.id === sid; })[0]; return s ? s.name : sid; }).join(', ') : '';
				entBox.appendChild(h('label', { class: 'su-ent' }, [
					h('input', { type: 'radio', name: 'su-ent', value: o.id, checked: (S.entrance || '') === o.id }),
					h('span', {}, [h('strong', { text: lbl }), secs ? h('small', { text: secs }) : null])
				]));
			});
			if (!entBox.querySelector('input:checked')) entBox.querySelector('input').checked = true;
		}
		sel.addEventListener('change', fillEnts);
		var dev = h('input', { id: 'su-dev', type: 'text', placeholder: 'ex. Porte 1 – Julie', value: S.device || '' });
		root.appendChild(h('div', { class: 'setup' }, [
			h('div', { class: 'setup-logo', text: '✓' }),
			h('h1', { text: 'Contrôle à l\'entrée' }),
			h('p', { class: 'muted', text: CFG.asso }),
			events.length ? null : h('p', { class: 'warn', text: offline ? 'Pas de réseau : connectez-vous une première fois avec du réseau.' : 'Aucun événement en cours.' }),
			h('label', { class: 'field' }, [h('span', { text: 'Événement' }), sel]),
			h('div', { class: 'field' }, [h('span', { text: 'Mon entrée' }), entBox]),
			h('label', { class: 'field' }, [h('span', { text: 'Nom de ce téléphone (affiché dans le direct)' }), dev]),
			h('button', { class: 'btn btn-primary btn-big', text: 'Commencer', onclick: function () {
				if (!sel.value || !entBox.querySelector('input:checked')) return;
				var changed = String(S.event) !== sel.value;
				S.event = +sel.value;
				S.entrance = (entBox.querySelector('input:checked') || {}).value || '';
				S.device = dev.value.trim().slice(0, 40);
				save('bha_app_setup', S);
				if (changed) { tickets = []; byHash = {}; lastFeedId = 0; feed = []; }
				tab = 'scan'; shell(); loadTickets();
			} }),
			h('p', { class: 'muted small' }, [
				'Connecté : ' + CFG.user + ' · ',
				h('a', { href: CFG.logout, text: 'Se déconnecter', onclick: function (e) {
					if (load(QUEUE, []).length && !confirm('Des entrées n\'ont pas encore été envoyées au serveur. Se déconnecter quand même ?')) { e.preventDefault(); return; }
					clearPhone();
				} }),
				CFG.admin ? ' · ' : null, CFG.admin ? h('a', { href: CFG.admin, text: 'Administration' }) : null
			])
		]));
		if (events.length) fillEnts();
	}

	/* ---------- Onglet Scanner ---------- */
	var qr = null, camOn = false;
	function renderScan() {
		var v = $('#view'); v.innerHTML = '';
		var ent = entrance();
		v.appendChild(h('div', { class: 'scan' }, [
			ent ? h('div', { class: 'scan-ent', text: 'Entrée : ' + ent.name + (ent.all ? ' (toutes zones)' : '') }) : null,
			h('div', { id: 'reader', class: 'reader' }),
			h('button', { id: 'cam-btn', class: 'btn btn-primary btn-big', text: camOn ? 'Arrêter la caméra' : 'Activer la caméra', onclick: function () { camOn ? stopCamera() : startCamera(); } }),
			h('form', { class: 'manual', onsubmit: function (e) { e.preventDefault(); var i = $('#code'); lastCode = ''; check(i.value); i.value = ''; } }, [
				h('input', { id: 'code', type: 'text', inputmode: 'text', autocomplete: 'off', placeholder: 'Code du billet (sous le QR code)' }),
				h('button', { class: 'btn', type: 'submit', text: 'OK' })
			])
		]));
		if (camOn) { camOn = false; startCamera(); }
	}
	function startCamera() {
		if (!window.Html5Qrcode) return toast('Lecteur QR indisponible');
		qr = qr || new Html5Qrcode('reader', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
		qr.start({ facingMode: 'environment' }, { fps: 12, qrbox: function (w, hh) { var s = Math.floor(Math.min(w, hh) * .78); return { width: s, height: s }; } },
			function (txt) { check(txt); }, function () {})
			.then(function () { camOn = true; var b = $('#cam-btn'); if (b) b.textContent = 'Arrêter la caméra'; })
			.catch(function () { toast('Caméra inaccessible : autorisez la caméra (site en HTTPS).'); });
	}
	function stopCamera() {
		if (qr && camOn) { qr.stop().catch(function () {}); }
		camOn = false; qr = null;
		var b = $('#cam-btn'); if (b) b.textContent = 'Activer la caméra';
	}

	/* ---------- Onglet Direct ---------- */
	var lastFeedPoll = 0;
	function pollLive(force) {
		if (!S.event) return;
		var interval = tab === 'live' ? 4000 : 15000;
		if (!force && Date.now() - lastFeedPoll < interval) return;
		lastFeedPoll = Date.now();
		api('/app/live?event_id=' + S.event + '&since=' + lastFeedId).then(function (d) {
			live = d;
			if (d.feed.length) { lastFeedId = d.feed[0].id; feed = d.feed.concat(feed).slice(0, 60); }
			if (tab === 'live') renderLive();
		}).catch(function () { if (tab === 'live') renderLive(); });
	}
	function stat(label, val, cls) { return h('div', { class: 'stat ' + (cls || '') }, [h('div', { class: 'stat-val', text: String(val) }), h('div', { class: 'stat-lbl', text: label })]); }
	function renderLive() {
		var v = $('#view'); v.innerHTML = '';
		if (!live) { v.appendChild(h('p', { class: 'muted center', text: offline ? 'Hors ligne : le direct reprendra au retour du réseau.' : 'Chargement…' })); return; }
		var pct = live.sold ? Math.round(live.entered / live.sold * 100) : 0;
		var box = h('div', { class: 'live' });
		box.appendChild(h('div', { class: 'stats' }, [stat('Entrés', live.entered, 'is-ok'), stat('Attendus', live.sold), stat('Encore dehors', live.outside, 'is-wait'), stat('Places à vendre', live.remaining)]));
		box.appendChild(h('div', { class: 'progress' }, [h('div', { class: 'progress-bar', style: 'width:' + pct + '%' }), h('span', { text: pct + ' % des spectateurs sont entrés' })]));
		box.appendChild(h('h2', { text: 'Par secteur' }));
		var tbl = h('div', { class: 'rows' });
		live.sections.forEach(function (s) {
			var p = s.sold ? Math.round(s.entered / s.sold * 100) : 0;
			tbl.appendChild(h('div', { class: 'row' }, [
				h('div', { class: 'row-main' }, [h('strong', { text: s.name }), h('span', { class: 'muted', text: s.entered + ' / ' + s.sold + ' entrés · ' + s.remaining + ' à vendre' })]),
				h('div', { class: 'mini' }, [h('div', { style: 'width:' + p + '%' })])
			]));
		});
		box.appendChild(tbl);
		if (live.entrances.length) {
			box.appendChild(h('h2', { text: 'Par entrée' }));
			var et = h('div', { class: 'rows' });
			live.entrances.forEach(function (e) {
				et.appendChild(h('div', { class: 'row' }, [h('div', { class: 'row-main' }, [h('strong', { text: e.name }), h('span', { class: 'muted', text: e.entered + ' entrés' + (e.redirected ? ' · ' + e.redirected + ' réorientés' : '') })])]));
			});
			box.appendChild(et);
		}
		var al = live.alerts;
		if (al.used || al.invalid || al.forced || alerts.length) {
			box.appendChild(h('h2', { text: 'Alertes' }));
			box.appendChild(h('p', { class: 'muted', text: al.used + ' billet(s) présenté(s) deux fois · ' + al.invalid + ' refusé(s) · ' + al.forced + ' validé(s) hors secteur' }));
			alerts.slice(0, 5).forEach(function (a) { box.appendChild(h('div', { class: 'alert', text: a.t + ' — ' + a.m })); });
		}
		box.appendChild(h('h2', { text: 'Derniers scans (tous les téléphones)' }));
		var fl = h('div', { class: 'feed' });
		if (!feed.length) fl.appendChild(h('p', { class: 'muted', text: 'Aucun scan pour le moment.' }));
		feed.slice(0, 40).forEach(function (f) {
			fl.appendChild(h('div', { class: 'feed-it is-' + f.result }, [
				h('span', { class: 'feed-t', text: f.time }),
				h('span', { class: 'feed-m', text: f.message }),
				h('span', { class: 'feed-d', text: [f.entrance, f.device].filter(Boolean).join(' · ') })
			]));
		});
		box.appendChild(fl);
		box.appendChild(h('p', { class: 'muted small center', text: 'Mis à jour à ' + live.at + (offline ? ' (hors ligne)' : '') }));
		v.appendChild(box);
	}

	/* ---------- Onglet Billets ---------- */
	var filter = 'all', query = '';
	function renderList() {
		var v = $('#view'); v.innerHTML = '';
		var input = h('input', { type: 'search', class: 'search', placeholder: 'Nom, n° de billet, place, table…', value: query });
		var listBox = h('div', { class: 'tlist' });
		function chips() {
			return h('div', { class: 'chips' }, [['all', 'Tous'], ['out', 'Pas entrés'], ['in', 'Entrés']].map(function (c) {
				return h('button', { class: 'chip' + (filter === c[0] ? ' is-active' : ''), text: c[1], onclick: function () { filter = c[0]; renderList(); } });
			}));
		}
		function draw() {
			listBox.innerHTML = '';
			var q = norm(query).trim();
			var rows = tickets.filter(function (t) {
				if (filter === 'out' && t.s !== 'valid') return false;
				if (filter === 'in' && t.s !== 'used') return false;
				if (!q) return true;
				return norm(t.n + ' ' + t.b + ' ' + t.no + ' ' + t.p + ' ' + t.c).indexOf(q) !== -1;
			});
			var entered = tickets.filter(function (t) { return t.s === 'used'; }).length;
			listBox.appendChild(h('p', { class: 'muted small', text: rows.length + ' billet(s) · ' + entered + ' / ' + tickets.filter(function (t) { return t.s === 'valid' || t.s === 'used'; }).length + ' entrés' }));
			rows.slice(0, 150).forEach(function (t) {
				listBox.appendChild(h('button', { class: 'trow is-' + t.s, onclick: function () { detail(t); } }, [
					h('span', { class: 'trow-dot' }),
					h('span', { class: 'trow-main' }, [h('strong', { text: t.n || '—' }), h('small', { text: t.p + ' · ' + t.c })]),
					h('span', { class: 'trow-st', text: t.s === 'used' ? 'Entré ' + t.a : (t.s === 'valid' ? '' : (t.s === 'cancelled' ? 'Annulé' : 'Conflit')) })
				]));
			});
			if (rows.length > 150) listBox.appendChild(h('p', { class: 'muted small center', text: 'Affinez la recherche pour voir les ' + (rows.length - 150) + ' autres.' }));
		}
		input.addEventListener('input', function () { query = input.value; draw(); });
		v.appendChild(h('div', { class: 'list' }, [input, chips(), listBox]));
		if (!tickets.length) listBox.appendChild(h('p', { class: 'muted center', text: 'Chargement de la liste…' }));
		else draw();
	}
	function detail(t) {
		var sheet = h('div', { class: 'sheet-bg', onclick: function (e) { if (e.target === sheet) sheet.remove(); } });
		var st = { valid: 'Pas encore entré', used: 'Entré à ' + t.a + (t.by ? ' (' + t.by + ')' : ''), cancelled: 'Billet annulé', conflict: 'Billet en conflit' }[t.s];
		var rows = [['Billet', 'N° ' + t.no], ['Placement', t.p], ['Tarif', t.c], ['Acheteur', t.b + (t.ph ? ' · ' + t.ph : '')], ['Statut', st]];
		var ent = entrance();
		var body = h('div', { class: 'sheet' }, [
			h('h3', { text: t.n || '—' }),
			h('dl', {}, [].concat.apply([], rows.map(function (r) { return [h('dt', { text: r[0] }), h('dd', { text: r[1] })]; }))),
			ent && !accepts(ent, t) && t.s === 'valid' ? h('p', { class: 'warn', text: 'Ce billet n\'est pas pour cette entrée' + (entrancesFor(t).length ? ' (➜ ' + entrancesFor(t).join(' ou ') + ')' : '') + '.' }) : null,
			t.s === 'valid' ? h('button', { class: 'btn btn-primary btn-big', text: 'Valider l\'entrée manuellement', onclick: function () {
				if (!confirm('Valider l\'entrée de ' + t.n + ' sans scanner son billet ?')) return;
				sheet.remove(); show('scan'); check('', false, t.id);
			} }) : null,
			h('button', { class: 'btn btn-light btn-big', text: 'Fermer', onclick: function () { sheet.remove(); } })
		]);
		sheet.appendChild(body);
		document.body.appendChild(sheet);
	}

	/* ================= Démarrage ================= */
	function boot() {
		root.appendChild(h('p', { class: 'muted center pad', text: 'Chargement…' }));
		var cached = load('bha_app_events', []);
		api('/app/bootstrap').then(function (d) {
			events = d.events; save('bha_app_events', events); purgeLists();
		}).catch(function () { events = cached; }).then(function () {
			if (!S.event || !ev() || !entranceOk()) { setup(); return; }
			shell(); loadTickets(); sync();
		});
		setInterval(function () { pollLive(false); }, 2000);
		setInterval(function () { if (S.event && tab !== 'list') loadTickets(); }, 60000);
		setInterval(sync, 15000);
		window.addEventListener('online', function () { setOnline(true); });
		window.addEventListener('offline', function () { setOnline(false); });
		// Service worker limité à /billetterie-scan/ (jamais au site entier).
		if ('serviceWorker' in navigator && CFG.scope.indexOf('/billetterie-scan/') !== -1) navigator.serviceWorker.register(CFG.sw, { scope: CFG.scope }).catch(function () {});
		document.addEventListener('visibilitychange', function () { if (document.hidden) stopCamera(); });
	}
	boot();
})();
