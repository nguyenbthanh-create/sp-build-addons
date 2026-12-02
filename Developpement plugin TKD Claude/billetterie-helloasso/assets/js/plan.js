/* Billetterie HelloAsso – rendu du plan de salle (partagé site public / administration). */
(function (root) {
	'use strict';

	var U = 34; // 1 unité de grille = 34 px

	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) e.className = cls;
		if (text != null) e.textContent = text;
		return e;
	}

	/** Numérotation d'un rang : { indexCellule: numéro }. Même logique que BHA_DB::row_numbers(). */
	function rowNumbers(row) {
		var idx = [];
		row.cells.forEach(function (c, i) { if (c) idx.push(i); });
		if (row.dir === 'rtl') idx.reverse();
		var n = row.start == null ? 1 : +row.start, step = +row.step || 1, out = {};
		idx.forEach(function (i) {
			var c = row.cells[i];
			out[i] = c.n != null && c.n !== '' ? String(c.n) : String(n);
			n += step;
		});
		return out;
	}

	/** Décalage d'un rang, en places (le réglage est en demi-places, pour le quinconce). */
	function rowShift(row) { return (+row.shift || 0) / 2; }
	/** Largeur utile d'un bloc (en places), décalages compris. */
	function rowsWidth(sec) {
		var w = 0;
		(sec.rows || []).forEach(function (r) { w = Math.max(w, r.cells.length + rowShift(r)); });
		return w;
	}

	function sectionWidth(sec) {
		if (sec.type === 'free' || sec.type === 'tables') return sec.w;
		return Math.ceil(rowsWidth(sec)) + 2; // libellés de rang à gauche et à droite
	}
	function sectionHeight(sec) {
		return (sec.type === 'free' || sec.type === 'tables') ? sec.h : (sec.rows || []).length + 1; // + titre
	}

	function extent(layout) {
		var w = layout.stage.x + layout.stage.w, h = layout.stage.y + layout.stage.h;
		layout.sections.forEach(function (s) {
			w = Math.max(w, s.x + sectionWidth(s));
			h = Math.max(h, s.y + sectionHeight(s));
		});
		return { w: w, h: h };
	}

	function zonesById(layout) {
		var z = {};
		layout.zones.forEach(function (zone) { z[zone.id] = zone; });
		return z;
	}

	function money(c) {
		return (c / 100).toFixed(2).replace('.', ',') + ' €';
	}

	/**
	 * Dessine le plan.
	 * opts.seatState(id, seat) → 'free' | 'taken' | 'blocked' | 'selected' | 'blocked-free'
	 * opts.onSeat(id, seat) ; opts.onFree(section) ; opts.freeInfo(section) → texte
	 */
	function render(container, layout, opts) {
		var zones = zonesById(layout);
		var ext = extent(layout);
		container.innerHTML = '';
		var plan = el('div', 'bha-plan-inner');
		plan.style.width = ext.w * U + 'px';
		plan.style.height = ext.h * U + 'px';

		var st = layout.stage;
		var stage = el('div', 'bha-stage', st.label || 'SCÈNE');
		stage.style.left = st.x * U + 'px';
		stage.style.top = st.y * U + 'px';
		stage.style.width = st.w * U - 6 + 'px';
		stage.style.height = st.h * U - 6 + 'px';
		plan.appendChild(stage);

		var seats = {}; // id → {btn, seat}
		var frees = {}; // sectionId → {box, info}
		var tabs = {};  // sectionId → {box, list, sec}

		layout.sections.forEach(function (sec) {
			var box = el('div', 'bha-sec bha-sec-' + sec.type + (sec.style === 'gradin' ? ' is-gradin' : ''));
			box.style.left = sec.x * U + 'px';
			box.style.top = sec.y * U + 'px';
			box.style.width = sectionWidth(sec) * U + 'px';
			box.style.height = sectionHeight(sec) * U + 'px';

			if (sec.type === 'tables') {
				var tz = zones[sec.zone] || { color: '#888', name: '' };
				box.style.setProperty('--zone', tz.color);
				var inner = el('div', 'bha-tables-box');
				inner.appendChild(el('strong', 'bha-free-name', sec.name));
				inner.appendChild(el('span', 'bha-free-sub', sec.label || 'Réservation par table entière · placement par l\'organisation'));
				var list = el('div', 'bha-table-btns');
				inner.appendChild(list);
				box.appendChild(inner);
				tabs[sec.id] = { box: box, list: list, sec: sec };
				plan.appendChild(box);
				return;
			}
			if (sec.type === 'free') {
				var z = zones[sec.zone] || { color: '#888', name: '' };
				box.style.setProperty('--zone', z.color);
				var btn = el('button', 'bha-free-btn');
				btn.type = 'button';
				btn.appendChild(el('strong', 'bha-free-name', sec.name));
				btn.appendChild(el('span', 'bha-free-sub', 'Placement libre'));
				var info = el('span', 'bha-free-info');
				btn.appendChild(info);
				btn.addEventListener('click', function () { if (opts.onFree) opts.onFree(sec); });
				box.appendChild(btn);
				frees[sec.id] = { box: box, btn: btn, info: info, sec: sec };
				plan.appendChild(box);
				return;
			}

			box.appendChild(el('div', 'bha-sec-title', sec.name || ''));
			var w = sectionWidth(sec) - 2;
			sec.rows.forEach(function (row) {
				var r = el('div', 'bha-row');
				r.appendChild(el('span', 'bha-row-label', row.label));
				var shift = rowShift(row);
				if (shift) { var sp = el('span', 'bha-shift'); sp.style.width = shift * U + 'px'; r.appendChild(sp); }
				var nums = rowNumbers(row);
				var rest = w - shift - row.cells.length;
				for (var i = 0; i < row.cells.length; i++) {
					var cell = row.cells[i];
					if (!cell || !zones[cell.z]) { r.appendChild(el('span', 'bha-gap')); continue; }
					var zone = zones[cell.z];
					var num = nums[i];
					var id = row.label + '-' + num;
					var seat = {
						id: id, row: row.label, num: num, zone: zone, section: sec,
						blocked: !!cell.b, label: 'Rang ' + row.label + ' – Place ' + num
					};
					var b = el('button', 'bha-seat', num);
					b.type = 'button';
					b.style.setProperty('--seat', zone.color);
					b.setAttribute('aria-label', (sec.name ? sec.name + ', ' : '') + seat.label + ', ' + zone.name);
					b.title = (sec.name ? sec.name + ' · ' : '') + seat.label + ' · ' + zone.name;
					(function (id, seat) {
						b.addEventListener('click', function () { if (opts.onSeat) opts.onSeat(id, seat); });
					})(id, seat);
					seats[id] = { btn: b, seat: seat };
					r.appendChild(b);
				}
				if (rest > 0) { var sp2 = el('span', 'bha-shift'); sp2.style.width = rest * U + 'px'; r.appendChild(sp2); }
				r.appendChild(el('span', 'bha-row-label', row.label));
				box.appendChild(r);
			});
			plan.appendChild(box);
		});

		container.appendChild(plan);

		function paint() {
			Object.keys(seats).forEach(function (id) {
				var s = seats[id];
				var state = opts.seatState ? opts.seatState(id, s.seat) : 'free';
				s.btn.className = 'bha-seat is-' + state;
				s.btn.disabled = state === 'taken' || state === 'blocked';
				s.btn.setAttribute('aria-pressed', state === 'selected' ? 'true' : 'false');
			});
			Object.keys(tabs).forEach(function (id) {
				var t = tabs[id];
				var info = opts.tableInfo ? opts.tableInfo(t.sec) : [];
				t.list.innerHTML = '';
				var any = false;
				info.forEach(function (i) {
					var b = el('button', 'bha-table-btn');
					b.type = 'button';
					b.textContent = '+ Table de ' + i.size + (i.inCart ? ' (' + i.inCart + ' dans votre sélection)' : '');
					var small = el('span', 'bha-table-left', i.remaining > 0 ? i.remaining + ' table' + (i.remaining > 1 ? 's' : '') + ' restante' + (i.remaining > 1 ? 's' : '') : 'Complet');
					b.appendChild(small);
					b.disabled = i.remaining <= 0;
					if (i.remaining > 0) any = true;
					b.addEventListener('click', function () { if (opts.onTable) opts.onTable(t.sec, i.size); });
					t.list.appendChild(b);
				});
				t.box.classList.toggle('is-full', !any);
			});
			Object.keys(frees).forEach(function (id) {
				var f = frees[id];
				var txt = opts.freeInfo ? opts.freeInfo(f.sec) : '';
				f.info.textContent = txt.text || '';
				f.btn.disabled = !!txt.disabled;
				f.box.classList.toggle('is-full', !!txt.disabled);
			});
		}

		// ---- Zoom (loupe) et déplacement à la main ----
		var wrap = container.parentNode;
		var view = { s: 1, x: 0, y: 0, fitS: 1, zoomed: false };
		var MAX = 3;
		plan.style.position = 'absolute';
		plan.style.left = '0';
		plan.style.top = '0';

		var tools = el('div', 'bha-zoom');
		function zbtn(label, title, fn) {
			var b = el('button', 'bha-zoom-btn', label);
			b.type = 'button';
			b.title = title;
			b.setAttribute('aria-label', title);
			b.addEventListener('click', fn);
			tools.appendChild(b);
			return b;
		}
		zbtn('+', 'Zoomer', function () { zoomAt(1.3, container.clientWidth / 2, container.clientHeight / 2); });
		var zl = el('span', 'bha-zoom-level', '100 %');
		tools.appendChild(zl);
		zbtn('−', 'Dézoomer', function () { zoomAt(1 / 1.3, container.clientWidth / 2, container.clientHeight / 2); });
		zbtn('⤢', 'Voir tout le plan', function () { view.zoomed = false; fit(); });
		wrap.appendChild(tools);
		var hint = el('div', 'bha-zoom-hint', 'Glissez pour vous déplacer · loupe ou Ctrl + molette pour zoomer');
		wrap.appendChild(hint);

		function apply() {
			plan.style.transform = 'translate(' + view.x + 'px,' + view.y + 'px) scale(' + view.s + ')';
			zl.textContent = Math.round(view.s / view.fitS * 100) + ' %';
			container.classList.toggle('is-pannable', ext.w * U * view.s > container.clientWidth + 1 || ext.h * U * view.s > container.clientHeight + 1);
		}
		// Empêche de perdre le plan hors du cadre (marge de 40 px).
		function clamp() {
			var W = container.clientWidth, H = container.clientHeight;
			var pw = ext.w * U * view.s, ph = ext.h * U * view.s;
			view.x = pw <= W ? (W - pw) / 2 : Math.min(40, Math.max(W - pw - 40, view.x));
			view.y = ph <= H ? (H - ph) / 2 : Math.min(40, Math.max(H - ph - 40, view.y));
		}
		function fit() {
			var W = Math.max(200, wrap.clientWidth - 2);
			view.fitS = Math.min(1, W / (ext.w * U));
			container.style.width = '100%';
			container.style.height = Math.round(Math.min(Math.max(ext.h * U * view.fitS + 24, 260), window.innerHeight * 0.75)) + 'px';
			if (!view.zoomed) { view.s = view.fitS; view.x = 0; view.y = 0; }
			clamp();
			apply();
		}
		function zoomAt(f, cx, cy) {
			var ns = Math.max(view.fitS * 0.8, Math.min(MAX, view.s * f));
			var k = ns / view.s;
			view.x = cx - (cx - view.x) * k;
			view.y = cy - (cy - view.y) * k;
			view.s = ns;
			view.zoomed = true;
			clamp();
			apply();
		}

		// Souris / doigt : un pointeur = déplacement, deux pointeurs = pincement pour zoomer.
		var pts = {}, drag = null, pinch = null;
		function local(e) { var r = container.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
		container.addEventListener('pointerdown', function (e) {
			if (e.button > 0) return;
			var onButton = e.target.closest && e.target.closest('button');
			pts[e.pointerId] = local(e);
			var ids = Object.keys(pts);
			if (ids.length === 2) {
				var a = pts[ids[0]], b = pts[ids[1]];
				pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), s: view.s };
				drag = null;
			} else if (!onButton) {
				// Cliquer sur une place reste un clic : on ne déplace que depuis le fond du plan.
				drag = { x: e.clientX, y: e.clientY, vx: view.x, vy: view.y, moved: false };
				container.setPointerCapture(e.pointerId);
			}
		});
		container.addEventListener('pointermove', function (e) {
			if (!pts[e.pointerId]) return;
			pts[e.pointerId] = local(e);
			var ids = Object.keys(pts);
			if (pinch && ids.length === 2) {
				var a = pts[ids[0]], b = pts[ids[1]];
				var d = Math.hypot(a.x - b.x, a.y - b.y);
				zoomAt((pinch.s * d / pinch.d) / view.s, (a.x + b.x) / 2, (a.y + b.y) / 2);
				e.preventDefault();
				return;
			}
			if (drag) {
				var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
				if (!drag.moved && Math.abs(dx) + Math.abs(dy) < 4) return;
				drag.moved = true;
				container.classList.add('is-dragging');
				view.x = drag.vx + dx;
				view.y = drag.vy + dy;
				clamp();
				apply();
			}
		});
		function end(e) {
			delete pts[e.pointerId];
			if (Object.keys(pts).length < 2) pinch = null;
			if (!Object.keys(pts).length) { drag = null; container.classList.remove('is-dragging'); }
		}
		container.addEventListener('pointerup', end);
		container.addEventListener('pointercancel', end);
		// Ctrl + molette (ou pincement sur pavé tactile) : zoom sous la souris. La molette seule fait défiler la page.
		container.addEventListener('wheel', function (e) {
			if (!e.ctrlKey && !e.metaKey) return;
			e.preventDefault();
			var p = local(e);
			zoomAt(e.deltaY < 0 ? 1.15 : 1 / 1.15, p.x, p.y);
		}, { passive: false });

		fit();
		window.addEventListener('resize', fit);

		paint();
		return { paint: paint, seats: seats, frees: frees };
	}

	root.BHAPlan = {
		U: U,
		rowNumbers: rowNumbers,
		rowShift: rowShift,
		rowsWidth: rowsWidth,
		sectionWidth: sectionWidth,
		sectionHeight: sectionHeight,
		extent: extent,
		zonesById: zonesById,
		money: money,
		render: render
	};
})(window);
