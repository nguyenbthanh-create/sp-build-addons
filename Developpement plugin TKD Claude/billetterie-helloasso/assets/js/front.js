/* Billetterie HelloAsso – widget de réservation (site public et invitations dans l'administration). */
(function () {
	'use strict';
	var P = window.BHAPlan;
	var money = P.money;

	function el(tag, attrs, text) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'class') e.className = attrs[k];
			else e.setAttribute(k, attrs[k]);
		});
		if (text != null) e.textContent = text;
		return e;
	}

	function init(root) {
		var cfg = JSON.parse(root.getAttribute('data-bha-config'));
		var admin = cfg.mode !== 'online';
		var zones = P.zonesById(cfg.layout);
		var avail = cfg.avail;
		var cart = [];       // { key, seat, section, label, place, zone, price, first, last }
		var promo = null;    // { code, type, value, label }
		var autoTokens = []; // jetons signés des places proposées par le placement automatique
		var uid = 0;

		var form = root.querySelector('.bha-form');
		var cartEl = root.querySelector('.bha-cart');
		var totalsEl = root.querySelector('.bha-totals');
		var errorEl = root.querySelector('.bha-error');
		var payBtn = root.querySelector('.bha-pay');
		var hint = root.querySelector('.bha-hint');
		var modeSel = form.querySelector('[name=mode]');

		function mode() { return admin ? (modeSel ? modeSel.value : 'invitation') : 'online'; }

		// ---- Légende ----
		var legend = root.querySelector('.bha-legend');
		cfg.layout.zones.forEach(function (z) {
			var item = el('span', { class: 'bha-legend-item' });
			var dot = el('span', { class: 'bha-dot' });
			dot.style.background = z.color;
			item.appendChild(dot);
			// « Zone : tarif 1 · tarif 2 » ; si un seul tarif qui porte le nom de la zone : « Zone – prix ».
			var single = z.prices.length === 1 && z.prices[0].name.trim().toLowerCase() === z.name.trim().toLowerCase();
			item.appendChild(document.createTextNode(single ? z.name + ' – ' + money(z.prices[0].price) : z.name + ' : ' + z.prices.map(function (p) { return p.name + ' ' + money(p.price); }).join(' · ')));
			legend.appendChild(item);
		});
		var tk = el('span', { class: 'bha-legend-item' });
		tk.appendChild(el('span', { class: 'bha-dot bha-dot-taken' }));
		tk.appendChild(document.createTextNode(admin ? 'Vendue / réservée' : 'Indisponible'));
		legend.appendChild(tk);
		if (admin) {
			var bk = el('span', { class: 'bha-legend-item' });
			bk.appendChild(el('span', { class: 'bha-dot bha-dot-blocked' }));
			bk.appendChild(document.createTextNode('Bloquée (hors vente en ligne)'));
			legend.appendChild(bk);
		}

		// ---- Plan ----
		function inCart(id) { return cart.some(function (c) { return c.seat === id; }); }
		/** Billets comptés dans le maximum par commande (les menus enfants en supplément n'y comptent pas). */
		function countMain() { return cart.filter(function (c) { return !c.extra; }).length; }
		function tablesInCart(sid, size) {
			var gs = {};
			cart.forEach(function (c) { if (c.table === sid && c.size === size) gs[c.group] = 1; });
			return Object.keys(gs).length;
		}
		function remainingTable(sid, size) {
			var a = ((avail.tables || {})[sid] || { sizes: [] }).sizes.filter(function (x) { return x.size === size; })[0];
			return (a ? (admin ? a.total : a.online) : 0) - tablesInCart(sid, size);
		}
		function countFree(sid) { return cart.filter(function (c) { return c.section === sid; }).length; }
		function remaining(sid) {
			var a = avail.free[sid] || { online: 0, total: 0 };
			return (admin ? a.total : a.online) - countFree(sid);
		}

		var plan = P.render(root.querySelector('.bha-plan'), cfg.layout, {
			seatState: function (id, seat) {
				if (inCart(id)) return 'selected';
				if (avail.taken.indexOf(id) !== -1) return 'taken';
				if (seat.blocked) return admin ? 'blocked-free' : 'blocked';
				return 'free';
			},
			onSeat: function (id, seat) {
				showError('');
				if (cfg.seatMode === 'auto') return showError('Les places sont attribuées automatiquement : utilisez « Trouver les meilleures places » ci-dessus.');
				if (inCart(id)) { cart = cart.filter(function (c) { return c.seat !== id; }); return refresh(); }
				if (avail.taken.indexOf(id) !== -1 || (seat.blocked && !admin)) return;
				if (countMain() >= cfg.maxPerOrder) return showError('Maximum ' + cfg.maxPerOrder + ' billets par commande.');
				cart.push({ key: ++uid, seat: id, label: (seat.section.name ? seat.section.name + ' · ' : '') + seat.label, zone: seat.zone, price: seat.zone.prices[0] ? seat.zone.prices[0].id : '', first: '', last: '' });
				refresh();
			},
			onFree: function (sec) {
				showError('');
				if (remaining(sec.id) <= 0) return showError('Plus de place disponible en ' + sec.name + '.');
				if (countMain() >= cfg.maxPerOrder) return showError('Maximum ' + cfg.maxPerOrder + ' billets par commande.');
				var z = zones[sec.zone];
				cart.push({ key: ++uid, section: sec.id, label: sec.name + ' · placement libre', zone: z, price: z.prices[0] ? z.prices[0].id : '', first: '', last: '' });
				refresh();
			},
			onTable: function (sec, size) {
				showError('');
				if (remainingTable(sec.id, size) <= 0) return showError('Plus de table de ' + size + ' disponible.');
				if (countMain() + size > cfg.maxPerOrder) return showError('Une table de ' + size + ' dépasse le maximum de ' + cfg.maxPerOrder + ' billets par commande.');
				var z = zones[sec.zone];
				var g = 'g' + (++uid);
				// Tarif par défaut des adultes : le premier qui n'est pas le menu enfant en supplément.
				var adult = z.prices.filter(function (p) { return p.id !== sec.extra_price; })[0] || z.prices[0];
				for (var j = 0; j < size; j++) {
					cart.push({ key: ++uid, table: sec.id, sec: sec, size: size, group: g, seat: '', label: sec.name + ' · table de ' + size + ' — adulte ' + (j + 1) + '/' + size, zone: z, price: adult ? adult.id : '', first: '', last: '' });
				}
				refresh();
			},
			tableInfo: function (sec) {
				var a = (avail.tables || {})[sec.id] || { sizes: [] };
				return a.sizes.map(function (sz) {
					return { size: sz.size, remaining: remainingTable(sec.id, sz.size), inCart: tablesInCart(sec.id, sz.size) };
				});
			},
			freeInfo: function (sec) {
				var n = remaining(sec.id);
				var inc = countFree(sec.id);
				return {
					text: n <= 0 && !inc ? 'Complet' : (n + ' place' + (n > 1 ? 's' : '') + ' restante' + (n > 1 ? 's' : '') + (inc ? ' · ' + inc + ' dans votre sélection' : '') + (n > 0 ? ' — cliquez pour ajouter' : '')),
					disabled: n <= 0
				};
			}
		});

		// ---- Placement automatique ----
		var autoBox = root.querySelector('.bha-auto');
		var seatZones = {};
		cfg.layout.sections.forEach(function (s) {
			if (s.type === 'free' || s.type === 'tables' || !s.rows) return;
			s.rows.forEach(function (r) { r.cells.forEach(function (c) { if (c && zones[c.z]) seatZones[c.z] = zones[c.z]; }); });
		});
		if (autoBox && cfg.seatMode !== 'plan' && Object.keys(seatZones).length) {
			autoBox.hidden = false;
			var tabs = autoBox.querySelector('.bha-auto-tabs');
			var panel = autoBox.querySelector('.bha-auto-panel');
			var zSel = autoBox.querySelector('.bha-auto-zone');
			var qty = autoBox.querySelector('.bha-auto-qty');
			var aBtn = autoBox.querySelector('.bha-auto-btn');
			var aMsg = autoBox.querySelector('.bha-auto-msg');
			qty.max = String(cfg.maxPerOrder);
			Object.keys(seatZones).forEach(function (id) { zSel.appendChild(el('option', { value: id }, seatZones[id].name)); });
			if (cfg.seatMode === 'both') {
				[['plan', 'Je choisis mes places sur le plan'], ['auto', 'Placement automatique']].forEach(function (t, i) {
					var b = el('button', { type: 'button', role: 'tab', class: 'bha-auto-tab' + (i === 0 ? ' is-active' : '') }, t[1]);
					b.addEventListener('click', function () {
						tabs.querySelectorAll('.bha-auto-tab').forEach(function (x) { x.classList.remove('is-active'); });
						b.classList.add('is-active');
						panel.hidden = t[0] === 'plan';
						aMsg.textContent = t[0] === 'plan' ? '' : 'Indiquez la zone et le nombre de places : nous vous plaçons côte à côte, au mieux.';
					});
					tabs.appendChild(b);
				});
				panel.hidden = true;
			} else {
				tabs.hidden = true;
				aMsg.textContent = 'Les places sont attribuées automatiquement : indiquez la zone et le nombre de places.';
			}
			aBtn.addEventListener('click', function () {
				showError('');
				var z = zSel.value, n = parseInt(qty.value, 10) || 1;
				// On remplace les places de cette zone déjà dans la sélection.
				cart = cart.filter(function (c) { return !(c.seat && c.zone.id === z); });
				if (countMain() + n > cfg.maxPerOrder) { refresh(); return showError('Maximum ' + cfg.maxPerOrder + ' billets par commande.'); }
				aBtn.disabled = true;
				fetch(cfg.api + '/auto-seats', {
					method: 'POST', headers: headers(), credentials: 'same-origin',
					body: JSON.stringify({ event_id: cfg.eventId, zone: z, qty: n, admin: admin ? 1 : 0, exclude: cart.filter(function (c) { return c.seat; }).map(function (c) { return c.seat; }) })
				})
					.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
					.then(function (res) {
						if (!res.ok) { aMsg.textContent = ''; refresh(); return showError(res.body.message || 'Aucune place trouvée.'); }
						if (res.body.token) autoTokens.push(res.body.token);
						res.body.seats.forEach(function (id) {
							var s = plan.seats[id] && plan.seats[id].seat;
							if (!s) return;
							cart.push({ key: ++uid, seat: id, label: (s.section.name ? s.section.name + ' · ' : '') + s.label, zone: s.zone, price: s.zone.prices[0] ? s.zone.prices[0].id : '', first: '', last: '' });
						});
						aMsg.textContent = (res.body.together ? 'Places côte à côte trouvées : ' : 'Pas assez de places côte à côte, places les plus proches possibles : ') + res.body.seats.join(', ') + (cfg.seatMode === 'both' ? '. Vous pouvez les modifier sur le plan.' : '.');
						refresh();
						cartEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
					})
					.catch(function () { showError('Connexion impossible, merci de réessayer.'); })
					.then(function () { aBtn.disabled = false; });
			});
		}

		// ---- Panier ----
		function priceOf(item) {
			if (mode() === 'invitation') return { name: 'Invitation', price: 0 };
			for (var i = 0; i < item.zone.prices.length; i++) if (item.zone.prices[i].id === item.price) return item.zone.prices[i];
			return item.zone.prices[0] || { name: '', price: 0 };
		}

		function renderCart() {
			cartEl.innerHTML = '';
			hint.hidden = cart.length > 0;
			cart.forEach(function (item, i) {
				var line = el('div', { class: 'bha-line' });
				var head = el('div', { class: 'bha-line-head' });
				var dot = el('span', { class: 'bha-dot' });
				dot.style.background = item.zone.color;
				head.appendChild(dot);
				head.appendChild(el('strong', {}, 'Billet ' + (i + 1) + ' — ' + item.label));
				var x = el('button', { type: 'button', class: 'bha-remove', 'aria-label': 'Retirer ce billet' }, '×');
				x.addEventListener('click', function () {
					if (item.extra) {
						cart.splice(cart.indexOf(item), 1);
					} else if (item.table) {
						// Une table se vend entière : on retire tous ses convives.
						if (!confirm('Retirer toute la table de ' + item.size + ' de votre sélection ?')) return;
						cart = cart.filter(function (c) { return c.group !== item.group; });
					} else {
						cart.splice(cart.indexOf(item), 1);
					}
					refresh();
				});
				if (item.table && !item.extra) x.setAttribute('aria-label', 'Retirer toute la table');
				head.appendChild(x);
				line.appendChild(head);

				var row = el('div', { class: 'bha-line-fields' });
				// Tarif
				var tw = el('label', { class: 'bha-line-price' });
				tw.appendChild(document.createTextNode('Tarif'));
				var extraId = item.sec ? item.sec.extra_price : '';
				if (mode() === 'invitation') {
					tw.appendChild(el('span', { class: 'bha-fixed' }, 'Invitation – 0,00 €'));
				} else if (item.extra) {
					var ep = priceOf(item);
					tw.appendChild(el('span', { class: 'bha-fixed' }, ep.name + ' – ' + money(ep.price)));
				} else {
					var sel = el('select', { 'aria-label': 'Tarif du billet ' + (i + 1) });
					item.zone.prices.forEach(function (p) {
						if (item.table && p.id === extraId) return; // le menu enfant ne remplace pas un adulte
						var o = el('option', { value: p.id }, p.name + ' – ' + money(p.price));
						if (p.id === item.price) o.selected = true;
						sel.appendChild(o);
					});
					sel.addEventListener('change', function () { item.price = sel.value; renderTotals(); });
					tw.appendChild(sel);
				}
				row.appendChild(tw);
				// Participant
				['first', 'last'].forEach(function (f) {
					var l = el('label', {});
					l.appendChild(document.createTextNode((f === 'first' ? 'Prénom' : 'Nom') + ' du participant' + (admin ? '' : ' *')));
					var inp = el('input', { type: 'text', autocomplete: 'off' });
					inp.value = item[f];
					if (admin) inp.placeholder = 'si vide : destinataire';
					inp.addEventListener('input', function () { item[f] = inp.value; });
					l.appendChild(inp);
					row.appendChild(l);
				});
				line.appendChild(row);
				if (!admin) {
					var me = el('button', { type: 'button', class: 'bha-link' }, 'Utiliser mes coordonnées');
					me.addEventListener('click', function () {
						item.first = (form.querySelector('[name=first_name]').value || '').trim();
						item.last = (form.querySelector('[name=last_name]').value || '').trim();
						if (!item.first && !item.last) return showError('Remplissez d\'abord vos coordonnées plus bas.');
						renderCart();
					});
					line.appendChild(me);
				}
				cartEl.appendChild(line);

				// Après le dernier convive d'une table : menus enfants en supplément.
				var next = cart[i + 1];
				if (item.table && item.sec && item.sec.extra_price && item.sec.extra_max > 0 && (!next || next.group !== item.group)) {
					var nExtra = cart.filter(function (c) { return c.group === item.group && c.extra; }).length;
					var ep2 = null;
					item.zone.prices.forEach(function (p) { if (p.id === item.sec.extra_price) ep2 = p; });
					if (ep2) {
						var box = el('div', { class: 'bha-extra' });
						box.appendChild(el('span', { class: 'bha-extra-lbl' }, 'Menus enfants en supplément (' + money(ep2.price) + ' chacun, max ' + item.sec.extra_max + ' par table)'));
						var minus = el('button', { type: 'button', class: 'bha-qty-btn', 'aria-label': 'Un menu enfant de moins' }, '−');
						var plus = el('button', { type: 'button', class: 'bha-qty-btn', 'aria-label': 'Un menu enfant de plus' }, '+');
						minus.disabled = nExtra <= 0;
						plus.disabled = nExtra >= item.sec.extra_max;
						minus.addEventListener('click', function () {
							for (var k = cart.length - 1; k >= 0; k--) { if (cart[k].group === item.group && cart[k].extra) { cart.splice(k, 1); break; } }
							refresh();
						});
						plus.addEventListener('click', function () {
							var last = 0;
							cart.forEach(function (c, idx) { if (c.group === item.group) last = idx; });
							cart.splice(last + 1, 0, { key: ++uid, table: item.table, sec: item.sec, size: item.size, group: item.group, extra: true, seat: '', label: item.sec.name + ' · menu enfant en supplément', zone: item.zone, price: item.sec.extra_price, first: '', last: '' });
							refresh();
						});
						box.appendChild(minus);
						box.appendChild(el('strong', { class: 'bha-qty' }, String(nExtra)));
						box.appendChild(plus);
						cartEl.appendChild(box);
					}
				}
			});
		}

		function amounts() {
			var sub = 0;
			cart.forEach(function (it) { sub += priceOf(it).price; });
			// Remise : même calcul que BHA_Promos::discount() (tarifs concernés, % / € par commande / € par billet).
			var disc = 0, count = 0;
			if (promo && mode() === 'online') {
				var esum = 0, eper = 0;
				cart.forEach(function (it) {
					var p = priceOf(it);
					if (promo.scope && promo.scope.length && promo.scope.indexOf(it.zone.id + ':' + it.price) === -1) return;
					count++; esum += p.price; eper += Math.min(promo.value, p.price);
				});
				if (promo.type === 'percent') disc = Math.round(esum * Math.min(100, promo.value) / 100);
				else if (promo.per === 'ticket') disc = eper;
				else disc = count ? promo.value : 0;
				disc = Math.max(0, Math.min(esum, disc));
			}
			// Vente hors ligne (administration) : remise individuelle en % ou en €.
			var mdisc = 0, mlabel = '';
			if (mode() === 'manual') {
				var dv = parseFloat(String((form.querySelector('[name=discount]') || {}).value || '0').replace(',', '.')) || 0;
				var dt = (form.querySelector('[name=discount_type]') || {}).value || 'percent';
				if (dv > 0) {
					mdisc = dt === 'percent' ? Math.round(sub * Math.min(100, dv) / 100) : Math.round(dv * 100);
					mdisc = Math.max(0, Math.min(sub, mdisc));
					mlabel = dt === 'percent' ? Math.min(100, dv).toString().replace('.', ',') + ' %' : money(Math.round(dv * 100));
				}
			}
			var net = sub - disc - mdisc;
			var fee = mode() === 'online' && net > 0 ? cfg.fee : 0;
			return { sub: sub, disc: disc, count: count, mdisc: mdisc, mlabel: mlabel, fee: fee, total: net + fee };
		}

		function renderTotals() {
			var a = amounts();
			totalsEl.innerHTML = '';
			function row(label, val, cls) {
				var r = el('div', { class: 'bha-trow' + (cls ? ' ' + cls : '') });
				r.appendChild(el('span', {}, label));
				r.appendChild(el('span', {}, val));
				totalsEl.appendChild(r);
			}
			if (cart.length) {
				row(cart.length + ' billet' + (cart.length > 1 ? 's' : ''), money(a.sub));
				if (a.disc) row('Code ' + promo.code + ' (' + promo.label + (promo.scope && promo.scope.length ? ', ' + a.count + ' billet' + (a.count > 1 ? 's' : '') + ' concerné' + (a.count > 1 ? 's' : '') : '') + ')', '−' + money(a.disc), 'is-discount');
				else if (promo && mode() === 'online') row('Code ' + promo.code + ' : ne s\'applique à aucun billet choisi (valable sur : ' + promo.where + ')', '', 'is-promo-none');
				if (a.mdisc) row('Remise (' + a.mlabel + ')', '−' + money(a.mdisc), 'is-discount');
				if (a.fee) row(cfg.feeLabel, money(a.fee));
			}
			row('Total', money(a.total), 'is-total');
			payBtn.disabled = !cart.length;
			if (!admin) payBtn.textContent = cart.length && a.total === 0 ? 'Réserver gratuitement' : 'Payer ' + (cart.length ? money(a.total) + ' ' : '') + 'avec HelloAsso';
		}

		function refresh() { plan.paint(); renderCart(); renderTotals(); }

		function showError(msg) {
			errorEl.textContent = msg || '';
			errorEl.hidden = !msg;
			if (msg) errorEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
		}

		function headers() {
			var h = { 'Content-Type': 'application/json' };
			if (cfg.nonce) h['X-WP-Nonce'] = cfg.nonce;
			return h;
		}

		// ---- Disponibilités (rafraîchies toutes les 30 s) ----
		function reload() {
			fetch(cfg.api + '/events/' + cfg.eventId + '/availability', { cache: 'no-store', credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (d) {
					if (!d || !d.taken) return;
					avail = d;
					var lost = cart.filter(function (c) { return c.seat && avail.taken.indexOf(c.seat) !== -1; });
					if (lost.length) {
						cart = cart.filter(function (c) { return lost.indexOf(c) === -1; });
						showError('Ces places viennent d\'être réservées par quelqu\'un d\'autre : ' + lost.map(function (c) { return c.seat; }).join(', '));
					}
					refresh();
				})
				.catch(function () {});
		}
		setInterval(reload, 30000);
		// Si la page a été servie depuis un cache, on récupère tout de suite les disponibilités réelles.
		reload();

		// ---- Code promo ----
		var promoBtn = root.querySelector('.bha-promo-btn');
		if (promoBtn) {
			var promoIn = root.querySelector('.bha-promo-input');
			var promoMsg = root.querySelector('.bha-promo-msg');
			promoBtn.addEventListener('click', function () {
				var code = promoIn.value.trim();
				promoMsg.className = 'bha-promo-msg';
				if (!code) { promo = null; promoMsg.textContent = ''; return renderTotals(); }
				promoBtn.disabled = true;
				fetch(cfg.api + '/promo', { method: 'POST', headers: headers(), body: JSON.stringify({ code: code, event_id: cfg.eventId }) })
					.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
					.then(function (res) {
						if (res.ok) {
							promo = res.body;
							promoMsg.textContent = 'Code appliqué : ' + promo.label + (promo.scope && promo.scope.length ? ' — valable sur : ' + promo.where : '');
							promoMsg.classList.add('is-ok');
						} else {
							promo = null;
							promoMsg.textContent = res.body.message || 'Code invalide';
							promoMsg.classList.add('is-error');
						}
						renderTotals();
					})
					.catch(function () { promoMsg.textContent = 'Vérification impossible'; })
					.then(function () { promoBtn.disabled = false; });
			});
			promoIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); promoBtn.click(); } });
		}

		var discBox = form.querySelector('.bha-manual-discount');
		var gateBox = form.querySelector('.bha-invite-gate');
		function toggleDiscount() { if (discBox) discBox.hidden = mode() !== 'manual'; if (gateBox) gateBox.hidden = mode() !== 'invitation'; }
		if (modeSel) modeSel.addEventListener('change', function () { toggleDiscount(); renderCart(); renderTotals(); });
		['discount', 'discount_type'].forEach(function (n) {
			var f = form.querySelector('[name=' + n + ']');
			if (f) { f.addEventListener('input', renderTotals); f.addEventListener('change', renderTotals); }
		});
		toggleDiscount();

		// ---- Validation & envoi ----
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			showError('');
			var fd = new FormData(form);
			var buyer = {
				first_name: (fd.get('first_name') || '').trim(),
				last_name: (fd.get('last_name') || '').trim(),
				email: (fd.get('email') || '').trim(),
				phone: (fd.get('phone') || '').trim()
			};
			if (!cart.length) return showError('Choisissez au moins une place.');
			if (!admin) {
				var missing = cart.some(function (c) { return !c.first.trim() || !c.last.trim(); });
				if (missing) return showError('Merci d\'indiquer le prénom et le nom du participant pour chaque billet.');
			}
			if (!buyer.first_name || !buyer.last_name || !/^\S+@\S+\.\S+$/.test(buyer.email)) {
				return showError('Merci de renseigner le prénom, le nom et une adresse e-mail valide.');
			}
			if (cfg.phoneRequired && buyer.phone.replace(/\D/g, '').length < 9) {
				return showError('Merci de renseigner un numéro de téléphone valide.');
			}
			if (!admin && !fd.get('accept_terms')) return showError('Merci d\'accepter les CGV pour continuer.');

			var data = Object.assign({
				event_id: cfg.eventId,
				items: cart.map(function (c) {
					return { seat: c.seat || '', section: c.section || '', table: c.table || '', size: c.size || 0, group: c.group || '', extra: c.extra ? 1 : 0, price: c.price, first: c.first.trim(), last: c.last.trim() };
				})
			}, buyer);
			var url = cfg.api + '/reserve';
			if (admin) {
				url = cfg.api + '/admin/book';
				data.mode = mode();
				data.message = fd.get('message') || '';
				if (data.mode === 'invitation') data.entrance = fd.get('entrance') || '';
				if (data.mode === 'manual') {
					data.payment = fd.get('payment') || '';
					if (!data.payment) return showError('Choisissez la nature du paiement.');
					data.discount = fd.get('discount') || '';
					data.discount_type = fd.get('discount_type') || 'percent';
				}
			} else {
				data.promo = promo ? promo.code : '';
				data.website = fd.get('website') || '';
				data.accept_terms = fd.get('accept_terms') ? 1 : 0;
				data.return_url = cfg.returnUrl;
				data.auto_tokens = autoTokens;
			}

			payBtn.disabled = true;
			var old = payBtn.textContent;
			payBtn.textContent = admin ? 'Création en cours…' : 'Redirection vers le paiement…';
			fetch(url, { method: 'POST', headers: headers(), credentials: 'same-origin', body: JSON.stringify(data) })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
				.then(function (res) {
					if (res.ok && res.body.redirect) { window.location.href = res.body.redirect; return; }
					var b = res.body || {};
					if (b.data && b.data.taken && b.data.taken.length) {
						b.data.taken.forEach(function (id) { if (avail.taken.indexOf(id) === -1) avail.taken.push(id); });
						cart = cart.filter(function (c) { return !c.seat || avail.taken.indexOf(c.seat) === -1; });
					}
					reload();
					showError(b.message || 'Une erreur est survenue, merci de réessayer.');
					payBtn.textContent = old;
					refresh();
				})
				.catch(function () {
					showError('Connexion impossible, merci de réessayer.');
					payBtn.textContent = old;
					payBtn.disabled = false;
				});
		});

		refresh();
	}

	function boot() { document.querySelectorAll('.bha-widget[data-bha-config]').forEach(init); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
