/**
 * EliteStuff Notification & Countdown Bar — Frontend Controller (v1.0.0)
 * Zero dependencies, zero innerHTML DOM construction, cache-proof countdown & unique tracking.
 */
(function (win, doc) {
	'use strict';

	var bar = doc.getElementById('esncb-bar');
	var cfg = win.ESNCB_CONFIG;
	if (!bar || !cfg || typeof cfg !== 'object') {
		return;
	}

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

	function createIconEl(key) {
		var spec = ICON_SPECS[key];
		if (!spec) {
			return null;
		}
		var svg = doc.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('class', 'esncb-btn-ic');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('fill', spec.fill);
		svg.setAttribute('aria-hidden', 'true');
		svg.setAttribute('focusable', 'false');
		if (spec.sw) {
			svg.setAttribute('stroke', 'currentColor');
			svg.setAttribute('stroke-width', spec.sw);
			svg.setAttribute('stroke-linecap', 'round');
			svg.setAttribute('stroke-linejoin', 'round');
		}
		for (var i = 0; i < spec.nodes.length; i++) {
			var el = doc.createElementNS(SVG_NS, spec.nodes[i][0]);
			var attrs = spec.nodes[i][1];
			for (var k in attrs) {
				if (Object.prototype.hasOwnProperty.call(attrs, k)) {
					el.setAttribute(k, attrs[k]);
				}
			}
			svg.appendChild(el);
		}
		return svg;
	}

	function isSafeUrl(url) {
		var u = String(url || '').trim();
		if (!u) {
			return false;
		}
		if (u.charAt(0) === '/' && u.charAt(1) !== '/') {
			return true;
		}
		if (u.charAt(0) === '#') {
			return true;
		}
		return /^(https?:|mailto:|tel:)/i.test(u);
	}

	function isFlag(v) {
		return v === true || v === 1 || v === '1' || v === 'true';
	}

	var optSticky = isFlag(cfg.sticky);
	var optDismissible = isFlag(cfg.dismissible);
	var optTicker = isFlag(cfg.ticker);

	// Fallback mount when theme omits wp_body_open() (only for top placement)
	if (bar.getAttribute('data-esncb-fallback') === '1' && cfg.position !== 'bottom' && doc.body && doc.body.firstChild !== bar) {
		doc.body.insertBefore(bar, doc.body.firstChild);
	}

	var DISMISS_KEY = 'esncb_dismissed_until';

	if (optDismissible) {
		try {
			var until = parseInt(win.localStorage.getItem(DISMISS_KEY) || '0', 10);
			if (until > Date.now()) {
				bar.classList.add('esncb-is-hidden');
				doc.body.classList.remove('esncb-has-sticky', 'esncb-has-bottom');
				return;
			}
		} catch (e) {
			// Ignore restricted storage environments.
		}
	}

	var badgeEl = bar.querySelector('.esncb-badge');
	var badgeTxtEl = bar.querySelector('.esncb-badge-txt');
	var msgPrimary = bar.querySelector('.esncb-msg-primary');
	var msgClone = bar.querySelector('.esncb-msg-clone');
	var couponBtn = bar.querySelector('.esncb-coupon');
	var couponCodeEl = bar.querySelector('.esncb-coupon-code');
	var couponStatusEl = bar.querySelector('.esncb-coupon-status');
	var clockEl = bar.querySelector('.esncb-clock');
	var clockLblEl = bar.querySelector('.esncb-clock-lbl');
	var daysUnit = bar.querySelector('.esncb-unit-days');
	var daysColon = bar.querySelector('.esncb-colon-days');
	var valD = bar.querySelector('[data-unit="d"]');
	var valH = bar.querySelector('[data-unit="h"]');
	var valM = bar.querySelector('[data-unit="m"]');
	var valS = bar.querySelector('[data-unit="s"]');
	var btnSlot = bar.querySelector('.esncb-buttons-slot');
	var closeBtn = bar.querySelector('.esncb-close');
	var tickerTrack = bar.querySelector('.esncb-ticker-track');

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function renderButtons(buttons) {
		if (!btnSlot) {
			return;
		}
		while (btnSlot.firstChild) {
			btnSlot.removeChild(btnSlot.firstChild);
		}
		if (!buttons || !buttons.length) {
			return;
		}

		var group = doc.createElement('div');
		group.className = 'esncb-buttons';
		group.setAttribute('role', 'group');
		group.setAttribute('aria-label', (cfg.i18n && cfg.i18n.quickLinks) || 'Quick links');

		for (var i = 0; i < buttons.length; i++) {
			var b = buttons[i];
			if (!b || !b.label || !isSafeUrl(b.url)) {
				continue;
			}
			var a = doc.createElement('a');
			a.className = b.style === 'highlight' ? 'esncb-btn esncb-btn--highlight' : 'esncb-btn esncb-btn--subtle';
			a.setAttribute('href', b.url);
			a.setAttribute('data-esncb-label', b.label);
			if (b.new_tab) {
				a.setAttribute('target', '_blank');
				a.setAttribute('rel', 'noopener noreferrer');
			}
			var iconEl = createIconEl(b.icon);
			if (iconEl) {
				a.appendChild(iconEl);
			}
			var span = doc.createElement('span');
			span.className = 'esncb-btn-txt';
			span.textContent = b.label;
			a.appendChild(span);
			group.appendChild(a);
		}
		btnSlot.appendChild(group);
	}

	function updateTickerSpeed(text) {
		if (!optTicker || !tickerTrack) {
			return;
		}
		var len = (text || '').length;
		var secs = Math.max(15, Math.min(46, Math.round(len * 0.22)));
		tickerTrack.style.setProperty('--esncb-ticker-dur', secs + 's');
	}

	var currentState = bar.getAttribute('data-esncb-state') || 'normal';

	function applyState(state) {
		currentState = state;
		bar.setAttribute('data-esncb-state', state);

		if (state === 'hidden') {
			bar.classList.add('esncb-is-hidden');
			doc.body.classList.remove('esncb-has-sticky', 'esncb-has-bottom');
			syncFixedMetrics();
			return;
		}

		bar.classList.remove('esncb-is-hidden');
		var isSale = state === 'sale';
		var isEnded = state === 'ended';
		var prof = (isSale || isEnded) ? cfg.profiles.sale : cfg.profiles.normal;
		if (!prof) {
			return;
		}

		bar.classList.toggle('esncb-is-sale', isSale);
		bar.style.setProperty('--esncb-bg', prof.bg);
		bar.style.setProperty('--esncb-txt', prof.text_color);
		bar.style.setProperty('--esncb-accent-bg', prof.accent_bg);
		bar.style.setProperty('--esncb-accent-txt', prof.accent_txt);

		var badge = isEnded ? '' : (prof.badge || '');
		if (badgeEl && badgeTxtEl) {
			badgeTxtEl.textContent = badge;
			badgeEl.hidden = badge === '';
		}

		var txt = isEnded ? (cfg.endedText || '') : (prof.text || '');
		if (msgPrimary) {
			msgPrimary.textContent = txt;
		}
		if (msgClone) {
			msgClone.textContent = txt;
		}
		updateTickerSpeed(txt);

		var coupon = isEnded ? '' : (prof.coupon || '');
		if (couponBtn && couponCodeEl) {
			couponCodeEl.textContent = coupon;
			couponBtn.setAttribute('data-esncb-coupon', coupon);
			couponBtn.hidden = coupon === '';
			if (couponStatusEl) {
				couponStatusEl.textContent = '';
			}
		}

		if (clockEl) {
			var showClock = isSale && isFlag(prof.show_clock) && parseInt(cfg.endTs || 0, 10) > 0;
			clockEl.hidden = !showClock;
			if (clockLblEl && prof.clock_label !== undefined) {
				clockLblEl.textContent = prof.clock_label;
				clockLblEl.hidden = prof.clock_label === '';
			}
		}

		renderButtons(prof.buttons || []);
		syncFixedMetrics();
	}

	function evaluateState(nowSec) {
		var mode = cfg.mode || 'normal';
		var startTs = parseInt(cfg.startTs || 0, 10);
		var endTs = parseInt(cfg.endTs || 0, 10);

		if (mode === 'sale') {
			if (endTs > 0 && nowSec >= endTs) {
				if (cfg.onExpire === 'hide') {
					return 'hidden';
				}
				if (cfg.onExpire === 'message') {
					return 'ended';
				}
				return 'normal';
			}
			return 'sale';
		}

		if (mode === 'scheduled') {
			if (startTs > 0 && nowSec < startTs) {
				return 'normal';
			}
			if (endTs > 0 && nowSec >= endTs) {
				if (cfg.onExpire === 'hide') {
					return 'hidden';
				}
				if (cfg.onExpire === 'message') {
					return 'ended';
				}
				return 'normal';
			}
			if (startTs > 0 || endTs > 0) {
				return 'sale';
			}
		}

		return 'normal';
	}

	function tick() {
		var nowSec = Math.floor(Date.now() / 1000);
		var nextState = evaluateState(nowSec);
		if (nextState !== currentState) {
			applyState(nextState);
		}

		if (nextState === 'sale' && cfg.endTs > 0 && clockEl && !clockEl.hidden) {
			var diff = Math.max(0, cfg.endTs - nowSec);
			var d = Math.floor(diff / 86400);
			var h = Math.floor((diff % 86400) / 3600);
			var m = Math.floor((diff % 3600) / 60);
			var s = diff % 60;

			if (daysUnit && daysColon) {
				var hideD = d <= 0;
				daysUnit.hidden = hideD;
				daysColon.hidden = hideD;
			}
			if (valD) { valD.textContent = pad2(d); }
			if (valH) { valH.textContent = pad2(h); }
			if (valM) { valM.textContent = pad2(m); }
			if (valS) { valS.textContent = pad2(s); }
		}
	}

	function syncFixedMetrics() {
		var hidden = bar.classList.contains('esncb-is-hidden') || win.getComputedStyle(bar).display === 'none';
		if (hidden || !optSticky) {
			doc.body.classList.remove('esncb-has-sticky', 'esncb-has-bottom');
			doc.documentElement.style.setProperty('--esncb-h', '0px');
			return;
		}
		var barH = bar.offsetHeight || 0;
		doc.documentElement.style.setProperty('--esncb-h', barH + 'px');

		if (cfg.position === 'bottom') {
			bar.classList.add('esncb-pos-bottom');
			doc.body.classList.remove('esncb-has-sticky');
			doc.body.classList.add('esncb-has-bottom');
		} else {
			bar.classList.add('esncb-is-sticky');
			doc.body.classList.remove('esncb-has-bottom');
			doc.body.classList.add('esncb-has-sticky');
			var adminBar = doc.getElementById('wpadminbar');
			var adminH = 0;
			if (adminBar && win.getComputedStyle(adminBar).position === 'fixed') {
				adminH = adminBar.offsetHeight || 0;
			}
			doc.documentElement.style.setProperty('--esncb-admin-h', adminH + 'px');
		}
	}

	// Dismiss handler
	if (closeBtn) {
		closeBtn.addEventListener('click', function () {
			bar.classList.add('esncb-is-hidden');
			doc.body.classList.remove('esncb-has-sticky', 'esncb-has-bottom');
			syncFixedMetrics();
			try {
				var hrs = Math.max(1, parseInt(cfg.dismissHours || 12, 10));
				win.localStorage.setItem(DISMISS_KEY, String(Date.now() + hrs * 3600 * 1000));
			} catch (e) {
				// Ignore storage restrictions.
			}
		});
	}

	// Click-to-Copy Coupon Pill
	var copyTimer = null;
	if (couponBtn) {
		couponBtn.addEventListener('click', function () {
			var code = (couponBtn.getAttribute('data-esncb-coupon') || '').trim();
			if (!code) {
				return;
			}
			var done = function () {
				if (couponStatusEl) {
					couponStatusEl.textContent = (cfg.i18n && cfg.i18n.copied) || 'Copied!';
					clearTimeout(copyTimer);
					copyTimer = setTimeout(function () {
						couponStatusEl.textContent = '';
					}, 2200);
				}
				var mode = currentState === 'sale' ? 'sale' : 'normal';
				sendTrack('coupon_copy', code, mode);
			};

			if (win.navigator && win.navigator.clipboard && win.navigator.clipboard.writeText) {
				win.navigator.clipboard.writeText(code).then(done).catch(function () {
					fallbackCopy(code);
					done();
				});
			} else {
				fallbackCopy(code);
				done();
			}
		});
	}

	function fallbackCopy(text) {
		try {
			var ta = doc.createElement('textarea');
			ta.value = text;
			ta.setAttribute('readonly', 'readonly');
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			doc.body.appendChild(ta);
			ta.select();
			doc.execCommand('copy');
			doc.body.removeChild(ta);
		} catch (e) {
			// Ignore copy error.
		}
	}

	// ---------- Privacy-Safe Unique-Visitor Analytics ----------
	function getVisitorId() {
		var key = 'esncb_vid';
		try {
			var existing = win.localStorage.getItem(key);
			if (existing && /^v_[a-f0-9]{16,32}$/.test(existing)) {
				return existing;
			}
			var rand = '';
			if (win.crypto && win.crypto.getRandomValues) {
				var arr = new Uint8Array(12);
				win.crypto.getRandomValues(arr);
				for (var i = 0; i < arr.length; i++) {
					rand += ('0' + arr[i].toString(16)).slice(-2);
				}
			} else {
				for (var j = 0; j < 24; j++) {
					rand += Math.floor(Math.random() * 16).toString(16);
				}
			}
			var vid = 'v_' + rand;
			win.localStorage.setItem(key, vid);
			return vid;
		} catch (e) {
			return '';
		}
	}

	function wasSent(dedupeKey) {
		var sk = 'esncb_sent_e' + String(cfg.resetEpoch || 1);
		try {
			var map = JSON.parse(win.localStorage.getItem(sk) || '{}');
			return !!map[dedupeKey];
		} catch (e) {
			return false;
		}
	}

	function markSent(dedupeKey) {
		var sk = 'esncb_sent_e' + String(cfg.resetEpoch || 1);
		try {
			var map = JSON.parse(win.localStorage.getItem(sk) || '{}');
			map[dedupeKey] = 1;
			win.localStorage.setItem(sk, JSON.stringify(map));
		} catch (e) {
			// Server still deduplicates uniquely.
		}
	}

	function sendTrack(eventType, label, mode) {
		if (!cfg.trackUrl) {
			return;
		}
		var normKey = eventType + ':' + (eventType === 'impression' ? mode : String(label || '').toLowerCase().trim());
		if (wasSent(normKey)) {
			return;
		}
		markSent(normKey);

		var payload = {
			event: eventType,
			label: label || '',
			mode: mode === 'sale' ? 'sale' : 'normal',
			vid: getVisitorId()
		};

		if (win.dataLayer && typeof win.dataLayer.push === 'function') {
			win.dataLayer.push({
				event: 'esncb_' + eventType,
				esncb_mode: payload.mode,
				esncb_label: payload.label
			});
		}

		var body = JSON.stringify(payload);
		try {
			if (win.navigator && win.navigator.sendBeacon) {
				var blob = new Blob([body], { type: 'text/plain;charset=UTF-8' });
				if (win.navigator.sendBeacon(cfg.trackUrl, blob)) {
					return;
				}
			}
		} catch (e) {
			// Fall back to fetch keepalive.
		}

		try {
			if (win.fetch) {
				win.fetch(cfg.trackUrl, {
					method: 'POST',
					headers: { 'Content-Type': 'text/plain;charset=UTF-8' },
					body: body,
					keepalive: true,
					credentials: 'same-origin'
				}).catch(function () {});
			}
		} catch (e) {
			// Ignore network errors silently.
		}
	}

	function trackBarImpression() {
		if (bar.classList.contains('esncb-is-hidden') || currentState === 'hidden' || win.getComputedStyle(bar).display === 'none') {
			return;
		}
		var mode = currentState === 'sale' ? 'sale' : 'normal';
		sendTrack('impression', '', mode);
	}

	bar.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest('a.esncb-btn') : null;
		if (!btn) {
			return;
		}
		var lbl = (btn.getAttribute('data-esncb-label') || btn.textContent || '').trim();
		if (!lbl) {
			return;
		}
		var mode = currentState === 'sale' ? 'sale' : 'normal';
		sendTrack('click', lbl, mode);
	});

	updateTickerSpeed(msgPrimary ? msgPrimary.textContent : '');
	tick();
	syncFixedMetrics();
	trackBarImpression();

	if (cfg.mode === 'sale' || cfg.mode === 'scheduled') {
		win.setInterval(tick, 1000);
	}

	if (optSticky) {
		win.addEventListener('resize', syncFixedMetrics, { passive: true });
		if (typeof ResizeObserver !== 'undefined') {
			var ro = new ResizeObserver(syncFixedMetrics);
			ro.observe(bar);
		}
	}
})(window, document);
