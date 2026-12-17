/**
 * EliteStuff Notification & Countdown Bar — Admin Live Preview & Controls (v1.0.0)
 * Pure DOM API rendering (zero innerHTML).
 */
(function (win, doc) {
	'use strict';

	// Bind confirmation prompts for destructive admin forms (zero inline onsubmit JS).
	doc.querySelectorAll('form[data-esncb-confirm]').forEach(function (f) {
		f.addEventListener('submit', function (e) {
			var msg = f.getAttribute('data-esncb-confirm');
			if (msg && !win.confirm(msg)) {
				e.preventDefault();
			}
		});
	});

	var form = doc.getElementById('esncb-admin-form');
	var mount = doc.getElementById('esncb-pv-mount');
	var stage = doc.getElementById('esncb-pv-stage');
	var stateLbl = doc.getElementById('esncb-pv-state-label');
	if (!form || !mount || !stage) {
		return;
	}

	var data = win.ESNCB_ADMIN || { presets: {}, i18n: {} };
	var forcedProfile = 'auto';
	var SVG_NS = 'http://www.w3.org/2000/svg';

	var ICON_SPECS = {
		deals: { fill: 'none', sw: '2.1', nodes: [['path', { d: 'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z' }], ['line', { x1: '7', y1: '7', x2: '7.01', y2: '7' }]] },
		bolt: { fill: 'none', sw: '2.1', nodes: [['polygon', { points: '13 2 3 14 12 14 11 22 21 10 12 10 13 2' }]] },
		shop: { fill: 'none', sw: '2', nodes: [['path', { d: 'M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z' }], ['line', { x1: '3', y1: '6', x2: '21', y2: '6' }], ['path', { d: 'M16 10a4 4 0 0 1-8 0' }]] },
		gift: { fill: 'none', sw: '2', nodes: [['polyline', { points: '20 12 20 22 4 22 4 12' }], ['rect', { x: '2', y: '7', width: '20', height: '5' }], ['line', { x1: '12', y1: '22', x2: '12', y2: '7' }], ['path', { d: 'M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z' }], ['path', { d: 'M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z' }]] },
		megaphone: { fill: 'none', sw: '2', nodes: [['path', { d: 'M3 11l18-5v12L3 14v-3z' }], ['path', { d: 'M11.6 16.8a3 3 0 1 1-5.8-1.6' }]] },
		sparkles: { fill: 'none', sw: '2', nodes: [['path', { d: 'M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3z' }]] },
		arrow: { fill: 'none', sw: '2.2', nodes: [['line', { x1: '5', y1: '12', x2: '19', y2: '12' }], ['polyline', { points: '12 5 19 12 12 19' }]] },
		youtube: { fill: 'currentColor', sw: '', nodes: [['path', { d: 'M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z' }]] },
		instagram: { fill: 'none', sw: '2', nodes: [['rect', { x: '2', y: '2', width: '20', height: '20', rx: '5', ry: '5' }], ['path', { d: 'M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z' }], ['line', { x1: '17.5', y1: '6.5', x2: '17.51', y2: '6.5' }]] },
		x_social: { fill: 'currentColor', sw: '', nodes: [['path', { d: 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z' }]] },
		whatsapp: { fill: 'none', sw: '2', nodes: [['path', { d: 'M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z' }]] },
		mail: { fill: 'none', sw: '2', nodes: [['rect', { x: '2', y: '4', width: '20', height: '16', rx: '2' }], ['polyline', { points: '22,6 12,13 2,6' }]] },
		calculator: { fill: 'none', sw: '2', nodes: [['rect', { x: '4', y: '2', width: '16', height: '20', rx: '2' }], ['line', { x1: '8', y1: '6', x2: '16', y2: '6' }], ['line', { x1: '8', y1: '10', x2: '8.01', y2: '10' }], ['line', { x1: '12', y1: '10', x2: '12.01', y2: '10' }], ['line', { x1: '16', y1: '10', x2: '16.01', y2: '10' }], ['line', { x1: '8', y1: '14', x2: '8.01', y2: '14' }], ['line', { x1: '12', y1: '14', x2: '12.01', y2: '14' }], ['line', { x1: '16', y1: '14', x2: '16.01', y2: '14' }]] }
	};

	function createSvg(spec, cls) {
		var svg = doc.createElementNS(SVG_NS, 'svg');
		if (cls) { svg.setAttribute('class', cls); }
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('fill', spec.fill);
		svg.setAttribute('aria-hidden', 'true');
		if (spec.sw) {
			svg.setAttribute('stroke', 'currentColor');
			svg.setAttribute('stroke-width', spec.sw);
			svg.setAttribute('stroke-linecap', 'round');
			svg.setAttribute('stroke-linejoin', 'round');
		}
		for (var i = 0; i < spec.nodes.length; i++) {
			var n = doc.createElementNS(SVG_NS, spec.nodes[i][0]);
			var attrs = spec.nodes[i][1];
			for (var k in attrs) {
				if (Object.prototype.hasOwnProperty.call(attrs, k)) {
					n.setAttribute(k, attrs[k]);
				}
			}
			svg.appendChild(n);
		}
		return svg;
	}

	function val(name) {
		var el = form.querySelector('[name="' + name + '"]');
		return el ? el.value : '';
	}

	function checked(name) {
		var el = form.querySelector('[name="' + name + '"]');
		return !!(el && el.checked);
	}

	function radioVal(name) {
		var el = form.querySelector('[name="' + name + '"]:checked');
		return el ? el.value : 'normal';
	}

	function safeHex(v, fb) {
		return /^#[0-9a-fA-F]{6}$/.test(v) ? v : fb;
	}

	function collectButtons(prefix) {
		var out = [];
		for (var i = 0; i < 4; i++) {
			var en = checked(prefix + '[' + i + '][enabled]');
			var label = val(prefix + '[' + i + '][label]').trim();
			var url = val(prefix + '[' + i + '][url]').trim();
			if (!en || !label || !url) {
				continue;
			}
			out.push({
				label: label,
				icon: val(prefix + '[' + i + '][icon]') || 'none',
				style: val(prefix + '[' + i + '][style]') === 'highlight' ? 'highlight' : 'subtle'
			});
		}
		return out;
	}

	function p2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function makeUnit(num, suffix) {
		var sp = doc.createElement('span');
		sp.className = 'esncb-unit';
		var b = doc.createElement('b');
		b.className = 'esncb-val';
		b.textContent = p2(num);
		var it = doc.createElement('i');
		it.className = 'esncb-u';
		it.textContent = suffix;
		sp.appendChild(b);
		sp.appendChild(it);
		return sp;
	}

	function makeColon() {
		var c = doc.createElement('span');
		c.className = 'esncb-colon';
		c.textContent = ':';
		return c;
	}

	function renderPreview() {
		var mode = radioVal('mode');
		var isSale = forcedProfile === 'sale' || (forcedProfile === 'auto' && (mode === 'sale' || mode === 'scheduled'));
		var behavior = val('long_text_behavior');
		var fontSize = val('font_size');
		var dismissible = checked('dismissible');
		var useSaleBtns = checked('sale_use_own_btns');

		var bg = safeHex(isSale ? val('sale_bg') : val('normal_bg'), '#1b3b2c');
		var txtCol = safeHex(isSale ? val('sale_text_color') : val('normal_text_color'), '#ffffff');
		var accBg = safeHex(isSale ? val('sale_accent_bg') : val('normal_accent_bg'), '#fbbc34');
		var accTxt = safeHex(isSale ? val('sale_accent_txt') : val('normal_accent_txt'), '#14261c');
		var badge = (isSale ? val('sale_badge') : val('normal_badge')).trim();
		var text = (isSale ? val('sale_text') : val('normal_text')).trim();
		var coupon = (isSale ? val('sale_coupon') : val('normal_coupon')).trim();
		var showClock = isSale && checked('sale_show_clock');
		var clockLbl = val('sale_clock_label').trim();
		var btns = (isSale && useSaleBtns) ? collectButtons('sale_buttons') : collectButtons('normal_buttons');

		if (stateLbl) {
			stateLbl.textContent = isSale
				? ((data.i18n && data.i18n.showingSale) || '(Previewing Sale Day + Countdown)')
				: ((data.i18n && data.i18n.showingNormal) || '(Previewing Normal Day Bar)');
		}

		var d = 1, h = 14, m = 32, s = 18;
		var endRaw = val('sale_end');
		if (endRaw) {
			var endMs = Date.parse(endRaw);
			if (!isNaN(endMs)) {
				var diff = Math.max(0, Math.floor((endMs - Date.now()) / 1000));
				d = Math.floor(diff / 86400);
				h = Math.floor((diff % 86400) / 3600);
				m = Math.floor((diff % 3600) / 60);
				s = diff % 60;
			}
		}

		while (mount.firstChild) {
			mount.removeChild(mount.firstChild);
		}

		var barDiv = doc.createElement('div');
		barDiv.className = 'esncb-bar' +
			(isSale ? ' esncb-is-sale' : '') +
			(behavior === 'ticker' ? ' esncb-is-ticker' : '') +
			(dismissible ? ' esncb-has-close' : '') +
			(fontSize === 'compact' ? ' esncb-size-compact' : (fontSize === 'comfortable' ? ' esncb-size-comfortable' : ''));
		barDiv.style.setProperty('--esncb-bg', bg);
		barDiv.style.setProperty('--esncb-txt', txtCol);
		barDiv.style.setProperty('--esncb-accent-bg', accBg);
		barDiv.style.setProperty('--esncb-accent-txt', accTxt);

		var inner = doc.createElement('div');
		inner.className = 'esncb-inner';

		// Message group
		var msgGroup = doc.createElement('div');
		msgGroup.className = 'esncb-msg-group';

		if (badge) {
			var badgeSpan = doc.createElement('span');
			badgeSpan.className = 'esncb-badge';
			var dot = doc.createElement('span');
			dot.className = 'esncb-live-dot';
			var btxt = doc.createElement('span');
			btxt.className = 'esncb-badge-txt';
			btxt.textContent = badge;
			badgeSpan.appendChild(dot);
			badgeSpan.appendChild(btxt);
			msgGroup.appendChild(badgeSpan);
		}

		if (behavior === 'ticker') {
			var vp = doc.createElement('div');
			vp.className = 'esncb-ticker-viewport';
			var track = doc.createElement('div');
			track.className = 'esncb-ticker-track';
			track.style.setProperty('--esncb-ticker-dur', Math.max(15, Math.round(text.length * 0.22)) + 's');

			for (var t = 0; t < 2; t++) {
				var spMsg = doc.createElement('span');
				spMsg.className = 'esncb-msg';
				spMsg.textContent = text;
				var sep = doc.createElement('span');
				sep.className = 'esncb-ticker-sep';
				sep.textContent = '\u2022';
				track.appendChild(spMsg);
				track.appendChild(sep);
			}
			vp.appendChild(track);
			msgGroup.appendChild(vp);
		} else {
			var pMsg = doc.createElement('p');
			pMsg.className = 'esncb-msg';
			pMsg.textContent = text;
			msgGroup.appendChild(pMsg);
		}

		// Action group
		var actGroup = doc.createElement('div');
		actGroup.className = 'esncb-action-group';

		if (coupon) {
			var cBtn = doc.createElement('button');
			cBtn.type = 'button';
			cBtn.className = 'esncb-coupon';
			var cCode = doc.createElement('span');
			cCode.className = 'esncb-coupon-code';
			cCode.textContent = coupon;
			var cIc = doc.createElement('span');
			cIc.className = 'esncb-coupon-ic';
			cIc.appendChild(createSvg({ fill: 'none', sw: '2', nodes: [['rect', { x: '9', y: '9', width: '13', height: '13', rx: '2', ry: '2' }], ['path', { d: 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1' }]] }, ''));
			cBtn.appendChild(cCode);
			cBtn.appendChild(cIc);
			actGroup.appendChild(cBtn);
		}

		if (showClock) {
			var clk = doc.createElement('div');
			clk.className = 'esncb-clock';
			if (clockLbl) {
				var clbl = doc.createElement('span');
				clbl.className = 'esncb-clock-lbl';
				clbl.textContent = clockLbl;
				clk.appendChild(clbl);
			}
			var units = doc.createElement('div');
			units.className = 'esncb-clock-units';
			if (d > 0) {
				units.appendChild(makeUnit(d, 'd'));
				units.appendChild(makeColon());
			}
			units.appendChild(makeUnit(h, 'h'));
			units.appendChild(makeColon());
			units.appendChild(makeUnit(m, 'm'));
			units.appendChild(makeColon());
			units.appendChild(makeUnit(s, 's'));
			clk.appendChild(units);
			actGroup.appendChild(clk);
		}

		if (btns.length) {
			var slot = doc.createElement('div');
			slot.className = 'esncb-buttons-slot';
			var bWrap = doc.createElement('div');
			bWrap.className = 'esncb-buttons';
			for (var j = 0; j < btns.length; j++) {
				var b = btns[j];
				var a = doc.createElement('a');
				a.className = b.style === 'highlight' ? 'esncb-btn esncb-btn--highlight' : 'esncb-btn esncb-btn--subtle';
				a.setAttribute('href', '#preview');
				a.addEventListener('click', function (ev) { ev.preventDefault(); });
				if (ICON_SPECS[b.icon]) {
					a.appendChild(createSvg(ICON_SPECS[b.icon], 'esncb-btn-ic'));
				}
				var bt = doc.createElement('span');
				bt.className = 'esncb-btn-txt';
				bt.textContent = b.label;
				a.appendChild(bt);
				bWrap.appendChild(a);
			}
			slot.appendChild(bWrap);
			actGroup.appendChild(slot);
		}

		inner.appendChild(msgGroup);
		inner.appendChild(actGroup);
		barDiv.appendChild(inner);

		if (dismissible) {
			var closeB = doc.createElement('button');
			closeB.type = 'button';
			closeB.className = 'esncb-close';
			closeB.setAttribute('aria-label', (data.i18n && data.i18n.closeLabel) || 'Close');
			closeB.appendChild(createSvg({ fill: 'none', sw: '2.2', nodes: [['line', { x1: '18', y1: '6', x2: '6', y2: '18' }], ['line', { x1: '6', y1: '6', x2: '18', y2: '18' }]] }, ''));
			barDiv.appendChild(closeB);
		}

		mount.appendChild(barDiv);
	}

	// Preset buttons
	doc.querySelectorAll('.esncb-preset-chip').forEach(function (chip) {
		chip.addEventListener('click', function () {
			var target = chip.getAttribute('data-preset-target');
			var key = chip.getAttribute('data-preset-key');
			var p = data.presets && data.presets[key];
			if (!p) {
				return;
			}
			var map = target === 'sale'
				? { bg: 'sale_bg', text: 'sale_text_color', accent_bg: 'sale_accent_bg', accent_txt: 'sale_accent_txt' }
				: { bg: 'normal_bg', text: 'normal_text_color', accent_bg: 'normal_accent_bg', accent_txt: 'normal_accent_txt' };

			Object.keys(map).forEach(function (k) {
				var inp = form.querySelector('[name="' + map[k] + '"]');
				if (inp) {
					inp.value = p[k];
				}
			});
			renderPreview();
		});
	});

	// Sale own buttons toggle
	var saleOwnCb = doc.getElementById('sale_use_own_btns');
	var saleBtnsWrap = doc.getElementById('esncb-sale-btns-wrap');
	if (saleOwnCb && saleBtnsWrap) {
		saleOwnCb.addEventListener('change', function () {
			saleBtnsWrap.classList.toggle('esncb-hidden', !saleOwnCb.checked);
			renderPreview();
		});
	}

	// Character counters
	['normal_text', 'sale_text'].forEach(function (id) {
		var ta = doc.getElementById(id);
		var counter = doc.querySelector('[data-char-for="' + id + '"]');
		if (ta && counter) {
			ta.addEventListener('input', function () {
				counter.textContent = String(ta.value.length);
			});
		}
	});

	// Preview viewport & mode switches
	doc.querySelectorAll('[data-pv-view]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			doc.querySelectorAll('[data-pv-view]').forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');
			stage.classList.toggle('is-mobile', btn.getAttribute('data-pv-view') === 'mobile');
		});
	});

	doc.querySelectorAll('[data-pv-profile]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			doc.querySelectorAll('[data-pv-profile]').forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');
			forcedProfile = btn.getAttribute('data-pv-profile');
			renderPreview();
		});
	});

	form.addEventListener('input', renderPreview);
	form.addEventListener('change', renderPreview);
	renderPreview();
})(window, document);
