/* Billetterie HelloAsso – éditeur de plan de salle (administration). */
(function () {
	'use strict';
	var input = document.getElementById('bha-layout');
	if (!input) return;
	var P = window.BHAPlan;
	var E = 28; // taille d'une case dans l'éditeur (px)

	var L;
	try { L = JSON.parse(input.value || '{}'); } catch (e) { L = {}; }
	// Normalisation défensive : le plan doit toujours avoir des positions et tailles numériques.
	function n(v, d) { v = parseInt(v, 10); return isNaN(v) ? d : v; }
	L.v = 2;
	var st0 = (L.stage && typeof L.stage === 'object') ? L.stage : {};
	L.stage = { label: st0.label != null ? String(st0.label) : (typeof L.stage === 'string' ? L.stage : 'SCÈNE'), x: n(st0.x, 0), y: n(st0.y, 0), w: Math.max(1, n(st0.w, 10)), h: Math.max(1, n(st0.h, 2)) };
	L.zones = Array.isArray(L.zones) ? L.zones : [];
	L.zones.forEach(function (z) { z.prices = Array.isArray(z.prices) ? z.prices : []; });
	L.sections = (Array.isArray(L.sections) ? L.sections : []).filter(function (s) { return s && typeof s === 'object'; });
	L.sections.forEach(function (s) {
		s.x = Math.max(0, n(s.x, 0));
		s.y = Math.max(0, n(s.y, 3));
		if (s.type === 'tables') {
			s.w = Math.max(2, n(s.w, 8)); s.h = Math.max(2, n(s.h, 5));
			s.extra_price = s.extra_price ? String(s.extra_price) : '';
			s.extra_max = Math.max(0, n(s.extra_max, 4));
			s.tables = (Array.isArray(s.tables) ? s.tables : []).map(function (t) {
				var c = Math.max(0, n(t.count, 0));
				return { size: Math.max(1, n(t.size, 8)), count: c, onsale: Math.min(c, Math.max(0, n(t.onsale, c))) };
			});
		} else if (s.type === 'free') {
			s.w = Math.max(2, n(s.w, 6)); s.h = Math.max(2, n(s.h, 4));
			s.capacity = Math.max(0, n(s.capacity, 0)); s.onsale = Math.min(s.capacity, Math.max(0, n(s.onsale, s.capacity)));
		} else {
			s.type = 'seats';
			s.rows = Array.isArray(s.rows) ? s.rows : [];
			s.rows.forEach(function (r) { r.cells = Array.isArray(r.cells) ? r.cells : []; r.shift = Math.max(0, n(r.shift, 0)); });
		}
	});

	var $ = function (id) { return document.getElementById(id); };
	var PALETTE = ['#3b7dd8', '#d9534f', '#16a34a', '#f59e0b', '#9333ea', '#0891b2', '#db2777', '#4b5563'];
	var brush = L.zones[0] ? L.zones[0].id : 'empty';
	var selected = L.sections[0] ? L.sections[0].id : 'stage';
	var painting = false, paintValue = null, dragging = null;
	var selectedRow = null; // rang survolé dans le panneau de droite (surligné sur le plan)

	function el(tag, attrs, text) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'class') e.className = attrs[k]; else e.setAttribute(k, attrs[k]);
		});
		if (text != null) e.textContent = text;
		return e;
	}
	function zone(id) { for (var i = 0; i < L.zones.length; i++) if (L.zones[i].id === id) return L.zones[i]; return null; }
	function section(id) { for (var i = 0; i < L.sections.length; i++) if (L.sections[i].id === id) return L.sections[i]; return null; }
	function newId(prefix, list) { var n = 1; while (list.some(function (o) { return o.id === prefix + n; })) n++; return prefix + n; }
	function allRowLabels() { var a = []; L.sections.forEach(function (s) { (s.rows || []).forEach(function (r) { a.push(r.label); }); }); return a; }
	function nextRowLabel() {
		var used = {}; allRowLabels().forEach(function (l) { used[l] = 1; });
		var abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		for (var i = 0; i < 26 * 27; i++) {
			var l = i < 26 ? abc[i] : abc[Math.floor(i / 26) - 1] + abc[i % 26];
			if (!used[l]) return l;
		}
		return 'R' + Date.now() % 1000;
	}
	function width(sec) { return (sec.rows || []).reduce(function (m, r) { return Math.max(m, r.cells.length); }, 0); }
	function clampInt(v, min, max) { v = parseInt(v, 10); if (isNaN(v)) v = min; return Math.max(min, Math.min(max, v)); }
	function money(c) { return (c / 100).toFixed(2).replace('.', ','); }

	/* ==================== Zones & tarifs ==================== */
	function renderZones() {
		var box = $('bha-zones');
		box.innerHTML = '';
		L.zones.forEach(function (z, zi) {
			var card = el('div', { class: 'bha-zone-card' });
			var head = el('div', { class: 'bha-zone-head' });
			var color = el('input', { type: 'color', value: z.color, title: 'Couleur' });
			color.addEventListener('input', function () { z.color = color.value; renderBrushes(); renderCanvas(); });
			var name = el('input', { type: 'text', value: z.name, class: 'bha-zone-name', placeholder: 'Nom de la zone (ex. Tribune, Fosse, Carré or)' });
			name.addEventListener('input', function () { z.name = name.value; renderBrushes(); renderProps(); });
			var del = el('button', { type: 'button', class: 'button-link-delete' }, 'Supprimer la zone');
			del.addEventListener('click', function () {
				if (!confirm('Supprimer la zone « ' + z.name + ' » ? Les sièges qui l\'utilisent deviendront des cases vides.')) return;
				L.zones.splice(zi, 1);
				L.sections.forEach(function (s) {
					(s.rows || []).forEach(function (r) { r.cells = r.cells.map(function (c) { return c && c.z === z.id ? null : c; }); });
				});
				L.sections = L.sections.filter(function (s) { return !(s.type === 'free' && s.zone === z.id); });
				if (brush === z.id) brush = 'empty';
				renderAll();
			});
			head.appendChild(color); head.appendChild(name); head.appendChild(del);
			card.appendChild(head);

			var list = el('div', { class: 'bha-prices' });
			z.prices.forEach(function (p, pi) {
				var row = el('div', { class: 'bha-price-row' });
				var pn = el('input', { type: 'text', value: p.name, placeholder: 'Tarif (ex. Adulte)' });
				pn.addEventListener('input', function () { p.name = pn.value; });
				var pv = el('input', { type: 'number', min: '0', step: '0.01', value: money(p.price).replace(',', '.') });
				pv.addEventListener('input', function () { p.price = Math.round(parseFloat(pv.value.replace(',', '.') || '0') * 100); });
				var px = el('button', { type: 'button', class: 'button-link-delete', title: 'Supprimer ce tarif' }, '×');
				px.addEventListener('click', function () {
					if (z.prices.length <= 1) return alert('Une zone doit avoir au moins un tarif.');
					z.prices.splice(pi, 1); renderZones();
				});
				row.appendChild(pn); row.appendChild(pv); row.appendChild(el('span', {}, '€')); row.appendChild(px);
				list.appendChild(row);
			});
			var add = el('button', { type: 'button', class: 'button button-small' }, '+ Tarif');
			add.addEventListener('click', function () {
				z.prices.push({ id: newId('p', z.prices), name: 'Enfant', price: 500 });
				renderZones();
			});
			list.appendChild(add);
			card.appendChild(list);
			box.appendChild(card);
		});
	}
	$('bha-add-zone').addEventListener('click', function () {
		var id = newId('z', L.zones);
		L.zones.push({ id: id, name: 'Nouvelle zone', color: PALETTE[(L.zones.length) % PALETTE.length], prices: [{ id: 'p1', name: 'Adulte', price: 1000 }] });
		brush = id;
		renderAll();
	});

	/* ==================== Pinceaux ==================== */
	var TOOLS = [
		{ id: 'empty', name: 'Vide / allée', cls: 'bha-dot-empty' },
		{ id: 'block', name: 'Bloquer (hors vente)', cls: 'bha-dot-blocked' },
		{ id: 'unblock', name: 'Débloquer', cls: 'bha-dot-unblock' },
		{ id: 'number', name: 'Numéro personnalisé', cls: 'bha-dot-number' }
	];
	function renderBrushes() {
		var box = $('bha-brushes');
		box.innerHTML = '';
		box.appendChild(el('strong', {}, 'Outil : '));
		L.zones.map(function (z) { return { id: z.id, name: z.name, color: z.color }; }).concat(TOOLS).forEach(function (t) {
			var b = el('button', { type: 'button', class: 'button bha-brush' + (brush === t.id ? ' is-active' : '') });
			var dot = el('span', { class: 'bha-dot ' + (t.cls || '') });
			if (t.color) dot.style.background = t.color;
			b.appendChild(dot);
			b.appendChild(document.createTextNode(' ' + t.name));
			b.addEventListener('click', function () { brush = t.id; renderBrushes(); });
			box.appendChild(b);
		});
	}

	/* ==================== Canevas ==================== */
	var canvas = $('bha-canvas');

	function renderCanvas() {
		canvas.innerHTML = '';
		var ext = P.extent(L);
		canvas.style.width = (ext.w + 6) * E + 'px';
		canvas.style.height = (ext.h + 4) * E + 'px';
		canvas.style.backgroundSize = E + 'px ' + E + 'px';

		var st = L.stage;
		var stage = el('div', { class: 'bha-ed-stage' + (selected === 'stage' ? ' is-selected' : '') }, st.label || 'SCÈNE');
		place(stage, st.x, st.y, st.w, st.h);
		stage.addEventListener('pointerdown', function (e) { startDrag(e, st, 'stage'); });
		canvas.appendChild(stage);

		L.sections.forEach(function (sec) {
			var box = el('div', { class: 'bha-ed-sec bha-ed-' + sec.type + (sec.style === 'gradin' ? ' is-gradin' : '') + (selected === sec.id ? ' is-selected' : '') });
			place(box, sec.x, sec.y, P.sectionWidth(sec), P.sectionHeight(sec));
			if (sec.type === 'tables') {
				var tz = zone(sec.zone) || { color: '#999', name: '?' };
				box.style.setProperty('--zone', tz.color);
				var tin = el('div', { class: 'bha-ed-free-inner bha-ed-tables-inner' });
				tin.appendChild(el('strong', {}, sec.name || 'Tables'));
				tin.appendChild(el('span', {}, tz.name + ' · vente par table entière'));
				sec.tables.forEach(function (t) {
					tin.appendChild(el('span', {}, t.count + ' table' + (t.count > 1 ? 's' : '') + ' de ' + t.size + (t.onsale < t.count ? ' (' + t.onsale + ' en vente)' : '')));
				});
				box.appendChild(tin);
				box.addEventListener('pointerdown', function (e) { startDrag(e, sec, sec.id); });
				canvas.appendChild(box);
				return;
			}
			if (sec.type === 'free') {
				var z = zone(sec.zone) || { color: '#999', name: '?' };
				box.style.setProperty('--zone', z.color);
				var inner = el('div', { class: 'bha-ed-free-inner' });
				inner.appendChild(el('strong', {}, sec.name || 'Placement libre'));
				inner.appendChild(el('span', {}, z.name + ' · ' + sec.capacity + ' places'));
				inner.appendChild(el('span', {}, (sec.onsale < sec.capacity ? sec.onsale + ' en vente en ligne' : 'toutes en vente')));
				box.appendChild(inner);
				box.addEventListener('pointerdown', function (e) { startDrag(e, sec, sec.id); });
				canvas.appendChild(box);
				return;
			}
			var title = el('div', { class: 'bha-ed-title', title: 'Glisser pour déplacer' }, '⠿ ' + (sec.name || 'Bloc'));
			title.addEventListener('pointerdown', function (e) { startDrag(e, sec, sec.id); });
			box.appendChild(title);
			var w = Math.ceil(P.rowsWidth(sec));
			sec.rows.forEach(function (row, ri) {
				var r = el('div', { class: 'bha-ed-row' + (selectedRow === row ? ' is-row-selected' : '') });
				var lab = el('button', { type: 'button', class: 'bha-ed-label', title: 'Renommer le rang' }, row.label);
				lab.addEventListener('click', function () { renameRow(row); });
				r.appendChild(lab);
				var shift = P.rowShift(row);
				if (shift) { var sp = el('span', { class: 'bha-ed-shift' }); sp.style.width = shift * E + 'px'; r.appendChild(sp); }
				var nums = P.rowNumbers(row);
				// On affiche des cases vides jusqu'au bord du bloc pour pouvoir allonger le rang au pinceau.
				var cols = Math.max(row.cells.length, Math.floor(w - shift));
				for (var ci = 0; ci < cols; ci++) {
					var c = row.cells[ci] || null;
					var z = c ? zone(c.z) : null;
					var cell = el('span', { class: 'bha-ed-cell' + (z ? ' is-seat' : '') + (c && c.b ? ' is-blocked' : '') + (c && c.n ? ' is-custom' : ''), 'data-s': sec.id, 'data-r': ri, 'data-c': ci });
					if (z) { cell.style.setProperty('--zone', z.color); cell.textContent = nums[ci]; }
					r.appendChild(cell);
				}
				var rest = w - shift - cols;
				if (rest > 0) { var sp2 = el('span', { class: 'bha-ed-shift' }); sp2.style.width = rest * E + 'px'; r.appendChild(sp2); }
				r.appendChild(el('span', { class: 'bha-ed-label bha-ed-label-r' }, row.label));
				box.appendChild(r);
			});
			box.addEventListener('pointerdown', function () { if (selected !== sec.id) { selected = sec.id; renderProps(); markSelected(); } });
			canvas.appendChild(box);
		});
		renderSummary();
	}

	function place(node, x, y, w, h) {
		node.style.left = x * E + 'px';
		node.style.top = y * E + 'px';
		node.style.width = w * E + 'px';
		node.style.height = h * E + 'px';
	}

	function markSelected() {
		renderCanvas();
	}

	// Déplacement des blocs et de la scène (souris et tactile).
	function startDrag(e, obj, id) {
		if (e.button > 0) return;
		e.preventDefault();
		selected = id;
		dragging = { obj: obj, sx: e.clientX, sy: e.clientY, ox: obj.x, oy: obj.y, moved: false };
		renderProps();
		renderCanvas();
	}
	document.addEventListener('pointermove', function (e) {
		if (dragging) {
			var dx = Math.round((e.clientX - dragging.sx) / E), dy = Math.round((e.clientY - dragging.sy) / E);
			var nx = Math.max(0, dragging.ox + dx), ny = Math.max(0, dragging.oy + dy);
			if (nx !== dragging.obj.x || ny !== dragging.obj.y) {
				dragging.obj.x = nx; dragging.obj.y = ny; dragging.moved = true;
				renderCanvas();
			}
			return;
		}
		if (painting) {
			var t = document.elementFromPoint(e.clientX, e.clientY);
			if (t && t.classList && t.classList.contains('bha-ed-cell')) paintCell(t);
		}
	});
	document.addEventListener('pointerup', function () {
		if (dragging && dragging.moved) renderProps();
		dragging = null; painting = false;
	});

	// Peinture des cases.
	canvas.addEventListener('pointerdown', function (e) {
		var t = e.target;
		if (!t.classList.contains('bha-ed-cell')) return;
		e.preventDefault();
		var sec = section(t.getAttribute('data-s'));
		var row = sec.rows[+t.getAttribute('data-r')];
		var ci = +t.getAttribute('data-c');
		var cur = row.cells[ci] || null;
		selected = sec.id;
		if (brush === 'number') {
			if (!cur) return;
			var v = prompt('Numéro de cette place (laisser vide pour la numérotation automatique) :', cur.n || '');
			if (v === null) return;
			v = v.replace(/[^A-Za-z0-9]/g, '').slice(0, 6);
			if (v) cur.n = v; else delete cur.n;
			renderAll();
			return;
		}
		// Cliquer sur une case déjà de cette zone la vide (bascule).
		paintValue = (brush !== 'empty' && brush !== 'block' && brush !== 'unblock' && cur && cur.z === brush) ? 'empty' : brush;
		painting = true;
		paintCell(t);
		renderProps();
	});

	function paintCell(t) {
		var sec = section(t.getAttribute('data-s'));
		if (!sec) return;
		var row = sec.rows[+t.getAttribute('data-r')];
		var ci = +t.getAttribute('data-c');
		while (row.cells.length <= ci) row.cells.push(null);
		var cur = row.cells[ci];
		var next;
		if (paintValue === 'empty') next = null;
		else if (paintValue === 'block') { if (!cur) return; next = Object.assign({}, cur, { b: 1 }); }
		else if (paintValue === 'unblock') { if (!cur) return; next = Object.assign({}, cur); delete next.b; }
		else next = Object.assign({}, cur || {}, { z: paintValue });
		if (JSON.stringify(cur) === JSON.stringify(next)) return;
		row.cells[ci] = next;
		renderCanvas();
	}

	function renameRow(row) {
		var v = prompt('Nom du rang (lettres / chiffres) :', row.label);
		if (!v) return;
		v = v.replace(/[^A-Za-z0-9]/g, '').slice(0, 8);
		if (!v) return;
		if (v !== row.label && allRowLabels().indexOf(v) !== -1) return alert('Le rang « ' + v + ' » existe déjà sur le plan.');
		row.label = v;
		renderAll();
	}

	/* ==================== Ajout de blocs ==================== */
	function freeSpotY() { return P.extent(L).h + 1; }
	function addSeats(style) {
		var nr = clampInt(prompt('Nombre de rangs ?', style === 'gradin' ? '5' : '8'), 1, 60);
		var nc = clampInt(prompt('Nombre de places par rang ?', '12'), 1, 80);
		var z = L.zones[0];
		if (!z) return alert('Créez d\'abord une zone tarifaire.');
		var rows = [];
		for (var i = 0; i < nr; i++) {
			var cells = [];
			for (var j = 0; j < nc; j++) cells.push({ z: (zone(brush) ? brush : z.id) });
			var lab = nextRowLabel();
			rows.push({ label: lab, start: 1, step: 1, dir: 'ltr', cells: cells });
			L.sections.push({ id: '__tmp', rows: [{ label: lab, cells: [] }] }); // réserve le nom
		}
		L.sections = L.sections.filter(function (s) { return s.id !== '__tmp'; });
		var id = newId('s', L.sections);
		L.sections.push({ id: id, name: style === 'gradin' ? 'Gradin' : 'Bloc ' + (L.sections.length + 1), type: 'seats', style: style, x: 0, y: freeSpotY(), rows: rows });
		selected = id;
		renderAll();
	}
	$('bha-add-seats').addEventListener('click', function () { addSeats('flat'); });
	$('bha-add-gradin').addEventListener('click', function () { addSeats('gradin'); });
	$('bha-add-tables').addEventListener('click', function () {
		if (!L.zones[0]) return alert('Créez d\'abord une zone tarifaire (ex. « Table VIP » avec le tarif « Adulte – repas compris » à 25 €).');
		var id = newId('s', L.sections);
		L.sections.push({ id: id, name: 'Tables VIP', type: 'tables', x: 0, y: freeSpotY(), w: 8, h: 5, zone: zone(brush) ? brush : L.zones[0].id, label: '',
			tables: [{ size: 8, count: 5, onsale: 5 }, { size: 4, count: 5, onsale: 5 }] });
		selected = id;
		renderAll();
	});
	$('bha-add-free').addEventListener('click', function () {
		if (!L.zones[0]) return alert('Créez d\'abord une zone tarifaire.');
		var cap = clampInt(prompt('Capacité (nombre de places) ?', '100'), 1, 20000);
		var id = newId('s', L.sections);
		L.sections.push({ id: id, name: 'Fosse', type: 'free', x: 0, y: freeSpotY(), w: 8, h: 4, zone: zone(brush) ? brush : L.zones[0].id, capacity: cap, onsale: cap });
		selected = id;
		renderAll();
	});

	/* ==================== Panneau de propriétés ==================== */
	function field(label, node, help) {
		var l = el('label', { class: 'bha-prop' });
		l.appendChild(el('span', {}, label));
		l.appendChild(node);
		if (help) l.appendChild(el('small', {}, help));
		return l;
	}
	function num(val, min, max, onchange) {
		var i = el('input', { type: 'number', min: String(min), max: String(max), value: String(val) });
		i.addEventListener('change', function () { onchange(clampInt(i.value, min, max)); });
		return i;
	}

	function renderProps() {
		var box = $('bha-props');
		if (selectedRow && !(section(selected) && (section(selected).rows || []).indexOf(selectedRow) !== -1)) selectedRow = null;
		box.innerHTML = '';
		if (selected === 'stage') {
			var st = L.stage;
			box.appendChild(el('h3', {}, 'Scène'));
			var lab = el('input', { type: 'text', value: st.label });
			lab.addEventListener('input', function () { st.label = lab.value; renderCanvas(); });
			box.appendChild(field('Texte', lab));
			box.appendChild(field('Largeur (cases)', num(st.w, 1, 300, function (v) { st.w = v; renderCanvas(); })));
			box.appendChild(field('Profondeur (cases)', num(st.h, 1, 100, function (v) { st.h = v; renderCanvas(); })));
			box.appendChild(el('p', { class: 'description' }, 'Faites glisser la scène sur le plan pour la déplacer.'));
			return;
		}
		var sec = section(selected);
		if (!sec) { box.appendChild(el('p', {}, 'Cliquez sur un bloc ou sur la scène pour le modifier.')); return; }

		var name = el('input', { type: 'text', value: sec.name || '' });
		name.addEventListener('input', function () { sec.name = name.value; renderCanvas(); });

		if (sec.type === 'tables') {
			box.appendChild(el('h3', {}, 'Tables (formule repas)'));
			box.appendChild(field('Nom', name));
			var tzs = el('select');
			L.zones.forEach(function (z) { var o = el('option', { value: z.id }, z.name); if (z.id === sec.zone) o.selected = true; tzs.appendChild(o); });
			tzs.addEventListener('change', function () { sec.zone = tzs.value; renderCanvas(); });
			box.appendChild(field('Zone tarifaire', tzs, 'Les tarifs de cette zone sont des prix par personne (ex. Adulte repas compris 25 €).'));
			var lbl = el('input', { type: 'text', value: sec.label || '', placeholder: 'Réservation par table entière · placement par l\'organisation' });
			lbl.addEventListener('input', function () { sec.label = lbl.value; });
			box.appendChild(field('Texte affiché sur le plan', lbl));
			box.appendChild(el('h4', {}, 'Tables vendues entières'));
			var tt = el('table', { class: 'bha-rows-table' });
			tt.innerHTML = '<thead><tr><th>Places / table</th><th>Nb de tables</th><th>Dont en vente</th><th></th></tr></thead>';
			var tbb = el('tbody');
			sec.tables.forEach(function (t, ti) {
				var tr = el('tr');
				var del = el('button', { type: 'button', class: 'button-link-delete', title: 'Supprimer cette taille' }, '×');
				del.addEventListener('click', function () { sec.tables.splice(ti, 1); renderAll(); });
				[
					num(t.size, 1, 30, function (v) { t.size = v; renderAll(); }),
					num(t.count, 0, 500, function (v) { t.count = v; if (t.onsale > v) t.onsale = v; renderAll(); }),
					num(t.onsale, 0, t.count, function (v) { t.onsale = Math.min(v, t.count); renderAll(); }),
					del
				].forEach(function (node) { var td = el('td'); td.appendChild(node); tr.appendChild(td); });
				tbb.appendChild(tr);
			});
			tt.appendChild(tbb);
			box.appendChild(tt);
			var addT = el('button', { type: 'button', class: 'button button-small' }, '+ Taille de table');
			addT.addEventListener('click', function () { sec.tables.push({ size: 6, count: 1, onsale: 1 }); renderAll(); });
			box.appendChild(addT);

			// Menus enfants en supplément (en plus des adultes de la table)
			box.appendChild(el('h4', {}, 'Menus enfants en supplément'));
			var tzone = zone(sec.zone) || { prices: [] };
			var xs = el('select');
			xs.appendChild(el('option', { value: '' }, '— Pas de menu enfant en supplément —'));
			tzone.prices.forEach(function (p) {
				var o = el('option', { value: p.id }, p.name + ' (' + (p.price / 100).toFixed(2).replace('.', ',') + ' €)');
				if (p.id === sec.extra_price) o.selected = true;
				xs.appendChild(o);
			});
			xs.addEventListener('change', function () { sec.extra_price = xs.value; renderProps(); });
			box.appendChild(field('Tarif utilisé pour le menu enfant', xs, 'Créez d\'abord ce tarif dans la zone (ex. « Menu enfant » 15 €). Il ne remplace jamais une place adulte : il s\'ajoute à la table.'));
			if (sec.extra_price) {
				box.appendChild(field('Maximum de menus enfants par table', num(sec.extra_max == null ? 4 : sec.extra_max, 0, 30, function (v) { sec.extra_max = v; })));
			}
			box.appendChild(el('p', { class: 'description' }, 'On ne peut acheter qu\'une table entière. Les tables « hors vente » restent disponibles pour les invitations. Les numéros de table se saisissent après la vente dans Billetterie → Tables.'));
			box.appendChild(field('Largeur sur le plan', num(sec.w, 2, 200, function (v) { sec.w = v; renderCanvas(); })));
			box.appendChild(field('Hauteur sur le plan', num(sec.h, 2, 200, function (v) { sec.h = v; renderCanvas(); })));
		} else if (sec.type === 'free') {
			box.appendChild(el('h3', {}, 'Bloc en placement libre'));
			box.appendChild(field('Nom', name));
			var zs = el('select');
			L.zones.forEach(function (z) { var o = el('option', { value: z.id }, z.name); if (z.id === sec.zone) o.selected = true; zs.appendChild(o); });
			zs.addEventListener('change', function () { sec.zone = zs.value; renderCanvas(); });
			box.appendChild(field('Zone tarifaire', zs));
			box.appendChild(field('Capacité totale', num(sec.capacity, 0, 20000, function (v) { sec.capacity = v; if (sec.onsale > v) sec.onsale = v; renderProps(); renderCanvas(); })));
			box.appendChild(field('Dont en vente en ligne', num(sec.onsale, 0, sec.capacity, function (v) { sec.onsale = Math.min(v, sec.capacity); renderCanvas(); }), 'Le reste est gardé pour les invitations ou débloqué plus tard.'));
			box.appendChild(field('Largeur sur le plan', num(sec.w, 2, 200, function (v) { sec.w = v; renderCanvas(); })));
			box.appendChild(field('Hauteur sur le plan', num(sec.h, 2, 200, function (v) { sec.h = v; renderCanvas(); })));
		} else {
			box.appendChild(el('h3', {}, sec.style === 'gradin' ? 'Gradin' : 'Bloc de sièges'));
			box.appendChild(field('Nom', name));
			var style = el('select');
			[['flat', 'Sièges à plat'], ['gradin', 'Gradin']].forEach(function (o) { var op = el('option', { value: o[0] }, o[1]); if ((sec.style || 'flat') === o[0]) op.selected = true; style.appendChild(op); });
			style.addEventListener('change', function () { sec.style = style.value; renderCanvas(); renderProps(); });
			box.appendChild(field('Type', style));

			var tools = el('div', { class: 'bha-prop-buttons' });
			function btn(label, fn) { var b = el('button', { type: 'button', class: 'button' }, label); b.addEventListener('click', fn); tools.appendChild(b); }
			btn('+ Rang', function () {
				var w = width(sec) || 10, cells = [];
				for (var j = 0; j < w; j++) cells.push(L.zones[0] ? { z: zone(brush) ? brush : L.zones[0].id } : null);
				sec.rows.push({ label: nextRowLabel(), start: 1, step: 1, dir: 'ltr', cells: cells });
				renderAll();
			});
			btn('+ Colonne', function () { var w = width(sec); sec.rows.forEach(function (r) { while (r.cells.length < w) r.cells.push(null); r.cells.push(null); }); renderAll(); });
			btn('− Colonne', function () { var w = width(sec); if (w > 1) sec.rows.forEach(function (r) { if (r.cells.length >= w) r.cells.length = w - 1; }); renderAll(); });
			btn('Tout bloquer', function () { sec.rows.forEach(function (r) { r.cells.forEach(function (c) { if (c) c.b = 1; }); }); renderAll(); });
			btn('Tout débloquer', function () { sec.rows.forEach(function (r) { r.cells.forEach(function (c) { if (c) delete c.b; }); }); renderAll(); });
			box.appendChild(tools);

			// Disposition et numérotation, rang par rang
			box.appendChild(el('h4', {}, 'Rangs (réglables un par un)'));
			var bulk = el('div', { class: 'bha-prop-buttons' });
			function bbtn(label, title, fn) { var b = el('button', { type: 'button', class: 'button button-small', title: title }, label); b.addEventListener('click', fn); bulk.appendChild(b); }
			bbtn('Quinconce', 'Décale un rang sur deux d\'une demi-place', function () {
				sec.rows.forEach(function (r, i) { r.shift = i % 2 ? 1 : 0; });
				renderAll();
			});
			bbtn('Aligner tout', 'Supprime tous les décalages', function () { sec.rows.forEach(function (r) { r.shift = 0; }); renderAll(); });
			bbtn('Numérotation du 1er rang → tous', 'Copie 1er n°, pas et sens du premier rang', function () {
				var f = sec.rows[0]; if (!f) return;
				sec.rows.forEach(function (r) { r.start = f.start; r.step = f.step; r.dir = f.dir; });
				renderAll();
			});
			box.appendChild(bulk);

			sec.rows.forEach(function (row, ri) {
				var card = el('div', { class: 'bha-row-card' + (selectedRow === row ? ' is-selected' : '') });
				card.addEventListener('mouseenter', function () { if (selectedRow !== row) { selectedRow = row; renderCanvas(); } });
				var seatsCount = row.cells.filter(function (c) { return c; }).length;

				// Ligne 1 : nom, nombre de places, déplacement / suppression du rang
				var l1 = el('div', { class: 'bha-row-line' });
				var lab = el('button', { type: 'button', class: 'button button-small bha-row-name', title: 'Renommer le rang' }, 'Rang ' + row.label);
				lab.addEventListener('click', function () { renameRow(row); });
				l1.appendChild(lab);
				l1.appendChild(el('span', { class: 'bha-row-count' }, seatsCount + ' pl.'));
				function ibtn(parent, label, title, fn, disabled) {
					var b = el('button', { type: 'button', class: 'button button-small bha-ibtn', title: title, 'aria-label': title }, label);
					if (disabled) b.disabled = true;
					b.addEventListener('click', fn);
					parent.appendChild(b);
				}
				ibtn(l1, '↑', 'Monter ce rang', function () { sec.rows.splice(ri, 1); sec.rows.splice(ri - 1, 0, row); renderAll(); }, ri === 0);
				ibtn(l1, '↓', 'Descendre ce rang', function () { sec.rows.splice(ri, 1); sec.rows.splice(ri + 1, 0, row); renderAll(); }, ri === sec.rows.length - 1);
				ibtn(l1, '⧉', 'Dupliquer ce rang', function () {
					var copy = JSON.parse(JSON.stringify(row));
					copy.label = nextRowLabel();
					copy.cells.forEach(function (c) { if (c) delete c.n; });
					sec.rows.splice(ri + 1, 0, copy);
					renderAll();
				});
				var del = el('button', { type: 'button', class: 'button-link-delete bha-row-del', title: 'Supprimer ce rang' }, '×');
				del.addEventListener('click', function () { if (confirm('Supprimer le rang ' + row.label + ' ?')) { sec.rows.splice(ri, 1); renderAll(); } });
				l1.appendChild(del);
				card.appendChild(l1);

				// Ligne 2 : décalage (quinconce) et ajout / retrait de places au début ou à la fin
				var l2 = el('div', { class: 'bha-row-line' });
				l2.appendChild(el('span', { class: 'bha-row-lbl' }, 'Décalage'));
				ibtn(l2, '◀', 'Décaler vers la gauche d\'une demi-place', function () { row.shift = Math.max(0, (+row.shift || 0) - 1); renderAll(); }, !(+row.shift));
				l2.appendChild(el('span', { class: 'bha-row-val' }, ((+row.shift || 0) / 2).toString().replace('.', ',')));
				ibtn(l2, '▶', 'Décaler vers la droite d\'une demi-place', function () { row.shift = Math.min(160, (+row.shift || 0) + 1); renderAll(); });
				// Nouvelle place : même zone que le rang (sinon l'outil actif, sinon la 1re zone).
				var fill = function () {
					var first = row.cells.filter(Boolean)[0];
					if (first) return { z: first.z };
					return zone(brush) ? { z: brush } : (L.zones[0] ? { z: L.zones[0].id } : null);
				};
				l2.appendChild(el('span', { class: 'bha-row-lbl' }, 'Début'));
				ibtn(l2, '+', 'Ajouter une place au début du rang', function () { row.cells.unshift(fill()); if (+row.shift >= 2) row.shift -= 2; renderAll(); });
				ibtn(l2, '−', 'Retirer la première case du rang', function () { if (row.cells.length) { row.cells.shift(); row.shift = (+row.shift || 0) + 2; } renderAll(); }, !row.cells.length);
				l2.appendChild(el('span', { class: 'bha-row-lbl' }, 'Fin'));
				ibtn(l2, '+', 'Ajouter une place à la fin du rang', function () { row.cells.push(fill()); renderAll(); });
				ibtn(l2, '−', 'Retirer la dernière case du rang', function () { row.cells.pop(); renderAll(); }, !row.cells.length);
				card.appendChild(l2);

				// Ligne 3 : numérotation
				var l3 = el('div', { class: 'bha-row-line' });
				l3.appendChild(el('span', { class: 'bha-row-lbl' }, '1er n°'));
				l3.appendChild(num(row.start == null ? 1 : row.start, 0, 9999, function (v) { row.start = v; renderAll(); }));
				var step = el('select', { title: 'Pas de numérotation' });
				[['1', '1, 2, 3…'], ['2', '+2 (pairs/impairs)']].forEach(function (o) { var op = el('option', { value: o[0] }, o[1]); if (String(row.step || 1) === o[0]) op.selected = true; step.appendChild(op); });
				step.addEventListener('change', function () { row.step = +step.value; renderAll(); });
				var dir = el('select', { title: 'Sens de numérotation' });
				[['ltr', 'g. → d.'], ['rtl', 'd. → g.']].forEach(function (o) { var op = el('option', { value: o[0] }, o[1]); if ((row.dir || 'ltr') === o[0]) op.selected = true; dir.appendChild(op); });
				dir.addEventListener('change', function () { row.dir = dir.value; renderAll(); });
				l3.appendChild(step); l3.appendChild(dir);
				card.appendChild(l3);
				box.appendChild(card);
			});
		}
		var del = el('button', { type: 'button', class: 'button bha-danger' }, 'Supprimer ce bloc');
		del.addEventListener('click', function () {
			if (!confirm('Supprimer le bloc « ' + (sec.name || '') + ' » ?')) return;
			L.sections = L.sections.filter(function (s) { return s !== sec; });
			selected = 'stage';
			renderAll();
		});
		box.appendChild(el('hr'));
		box.appendChild(del);
	}

	/* ==================== Résumé & contrôles ==================== */
	function problems() {
		var errs = [], ids = {}, labels = {};
		L.sections.forEach(function (s) {
			(s.rows || []).forEach(function (r) {
				if (labels[r.label]) errs.push('Le rang « ' + r.label + ' » existe deux fois.');
				labels[r.label] = 1;
				var nums = P.rowNumbers(r);
				Object.keys(nums).forEach(function (i) {
					var id = r.label + '-' + nums[i];
					if (ids[id]) errs.push('La place ' + id + ' existe deux fois.');
					ids[id] = 1;
				});
			});
		});
		L.zones.forEach(function (z) { if (!z.prices.length) errs.push('La zone « ' + z.name + ' » n\'a aucun tarif.'); });
		return errs;
	}

	function renderSummary() {
		var seats = 0, blocked = 0, free = 0, freeOn = 0;
		L.sections.forEach(function (s) {
			if (s.type === 'free') { free += +s.capacity; freeOn += +s.onsale; return; }
			if (s.type === 'tables') { s.tables.forEach(function (t) { free += t.size * t.count; freeOn += t.size * t.onsale; }); return; }
			s.rows.forEach(function (r) { r.cells.forEach(function (c) { if (c && zone(c.z)) { seats++; if (c.b) blocked++; } }); });
		});
		var total = seats + free, onsale = seats - blocked + freeOn;
		$('bha-capacity').textContent = 'Capacité totale : ' + total + ' places (' + seats + ' numérotées, ' + free + ' en placement libre ou à table) — en vente en ligne : ' + onsale + (total - onsale ? ' — gardées hors vente : ' + (total - onsale) : '') + '.';
		var errs = problems();
		var v = $('bha-validation');
		v.hidden = !errs.length;
		v.innerHTML = '';
		errs.slice(0, 10).forEach(function (e) { v.appendChild(el('div', {}, '⚠ ' + e)); });
	}

	$('bha-event-form').addEventListener('submit', function (e) {
		var errs = problems();
		if (errs.length) {
			e.preventDefault();
			alert('Le plan contient des erreurs :\n\n' + errs.join('\n'));
			return;
		}
		input.value = JSON.stringify(L);
	});

	function renderAll() { renderZones(); renderBrushes(); renderCanvas(); renderProps(); }
	renderAll();
})();
