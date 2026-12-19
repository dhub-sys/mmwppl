/*!
 * Elegant Menus for YOOtheme – front-end controller (no dependencies)
 */
(function () {
	'use strict';

	var FOCUSABLE = 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])';
	var reduceMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
	var locks = 0;
	var instances = [];

	function each(list, fn) {
		Array.prototype.forEach.call(list, fn);
	}

	function lockScroll() {
		if (locks++ > 0) return;
		var html = document.documentElement;
		html.style.setProperty('--yem-sbw', (window.innerWidth - html.clientWidth) + 'px');
		html.classList.add('yem-locked');
	}

	function unlockScroll() {
		if (--locks > 0) return;
		locks = 0;
		document.documentElement.classList.remove('yem-locked');
	}

	// Soft lock for "open below the navbar": the page scrollbar stays where it is (hiding
	// it would shift the fixed/sticky header and leave a gap next to the panel); wheel,
	// touch and scroll keys simply stop moving the page while the menu is open.
	var SCROLL_KEYS = { ' ': 1, PageUp: 1, PageDown: 1, Home: 1, End: 1, ArrowUp: 1, ArrowDown: 1 };
	function canScroll(el, dy) {
		for (; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
			var st = window.getComputedStyle(el).overflowY;
			if ((st === 'auto' || st === 'scroll') && el.scrollHeight > el.clientHeight + 1) {
				if (dy < 0 ? el.scrollTop > 0 : el.scrollTop + el.clientHeight < el.scrollHeight - 1) return true;
			}
		}
		return false;
	}
	function softLock(panel) {
		var lastY = 0;
		var h = {
			wheel: function (e) {
				if (!(panel.contains(e.target) && canScroll(e.target, e.deltaY))) e.preventDefault();
			},
			touchstart: function (e) { lastY = e.touches[0].clientY; },
			touchmove: function (e) {
				var y = e.touches[0].clientY, dy = lastY - y;
				lastY = y;
				if (!(panel.contains(e.target) && canScroll(e.target, dy))) e.preventDefault();
			},
			keydown: function (e) {
				if (!SCROLL_KEYS[e.key]) return;
				var t = e.target;
				if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT|BUTTON)$/.test(t.tagName))) return;
				var dy = (e.key === 'ArrowUp' || e.key === 'PageUp' || e.key === 'Home' || (e.key === ' ' && e.shiftKey)) ? -1 : 1;
				if (!(panel.contains(t) && canScroll(t, dy))) e.preventDefault();
			}
		};
		var o = { passive: false };
		window.addEventListener('wheel', h.wheel, o);
		window.addEventListener('touchstart', h.touchstart, { passive: true });
		window.addEventListener('touchmove', h.touchmove, o);
		window.addEventListener('keydown', h.keydown, o);
		return function () {
			window.removeEventListener('wheel', h.wheel, o);
			window.removeEventListener('touchstart', h.touchstart, { passive: true });
			window.removeEventListener('touchmove', h.touchmove, o);
			window.removeEventListener('keydown', h.keydown, o);
		};
	}

	function isVisible(el) {
		if (!el.getClientRects().length) return false;
		return window.getComputedStyle(el).visibility !== 'hidden';
	}

	function ElegantMenu(root) {
		this.root = root;
		this.toggle = root.querySelector('.yem-toggle');
		this.panel = root.querySelector('.yem-panel');
		if (!this.toggle || !this.panel) return;

		var opts = {};
		try { opts = JSON.parse(root.getAttribute('data-yem') || '{}'); } catch (e) { /* ignore */ }

		this.duration = parseInt(opts.duration, 10) || 900;
		this.preview = root.classList.contains('yem--preview');
		this.closeBtn = this.panel.querySelector('.yem-close');
		this.viewport = this.panel.querySelector('.yem-viewport');
		this.drill = this.panel.classList.contains('yem-sub--drilldown');
		this.isOpen = false;
		this.stack = [];
		this.timers = [];

		this._onKey = this.onKey.bind(this);
		this._onResize = this.onResize.bind(this);
		this._onToggle = this.onToggle.bind(this);
		this._onPanelClick = this.onPanelClick.bind(this);

		// Portal: escape headers with transforms / sticky stacking contexts.
		if (!this.preview) document.body.appendChild(this.panel);

		// "Open below the navbar": the panel starts under the header, the page burger closes it.
		this.below = !!opts.below;
		this.baseSide = this.panel.classList.contains('yem-layout--offcanvas-left') ? 'left'
			: (this.panel.classList.contains('yem-layout--offcanvas-right') ? 'right' : '');

		// "Inside the YOOtheme navbar": move the burger into the visible header.
		this.navbarOpts = opts.navbar || null;
		if (this.navbarOpts && !this.preview) {
			if (this.navbarOpts.side === 'left') root.classList.add('yem-side--left');
			this._placeTimer = null;
			this._onPlace = function () {
				window.clearTimeout(this._placeTimer);
				this._placeTimer = window.setTimeout(this.place.bind(this), 120);
			}.bind(this);
			this.place();
			window.addEventListener('resize', this._onPlace);
			window.addEventListener('load', this._onPlace);
		}

		if (this.drill && this.viewport) this.flatten();

		this.rootList = this.viewport ? this.viewport.querySelector('.yem-list') : null;
		this.current = this.rootList;
		if (this.rootList) this.rootList.classList.add('is-current');

		this.toggle.addEventListener('click', this._onToggle);
		this.panel.addEventListener('click', this._onPanelClick);

		root.yem = this;
		instances.push(this);
	}

	function visible(el) {
		return !!el && el.getClientRects().length > 0 && window.getComputedStyle(el).visibility !== 'hidden';
	}

	function all(selector) {
		try {
			return Array.prototype.slice.call(document.querySelectorAll(selector));
		} catch (e) {
			return [];
		}
	}

	ElegantMenu.prototype = {
		/*
		 * Puts the burger inside the navbar that is currently shown (YOOtheme renders
		 * separate desktop and mobile headers), so it is vertically centred, scrolls
		 * and sticks with the navbar and never floats outside it.
		 */
		place: function () {
			if (this.isOpen) return;
			var root = this.root;
			var o = this.navbarOpts;
			var notOurs = function (el) { return !el.closest('.yem-panel') && el !== root && !root.contains(el); };

			// Already inside a visible navbar (e.g. widget in the Navbar position): keep it there.
			var current = root.parentElement && root.parentElement.closest('.uk-navbar, .uk-navbar-container');
			if (current && visible(current)) {
				root.classList.add('is-placed');
				root.classList.remove('is-fallback');
				return;
			}

			var side = o.side === 'left' ? '.uk-navbar-left' : '.uk-navbar-right';
			var candidates = o.selector ? all(o.selector) : [];
			if (!candidates.filter(visible).length) {
				candidates = all('.tm-header-mobile ' + side + ', .tm-header ' + side + ', ' + side);
			}
			var target = candidates.filter(notOurs).filter(visible)[0];
			var navRoot = false;

			if (!target) {
				// No left/right area in this header layout: use the navbar itself.
				target = all('.tm-header-mobile .uk-navbar, .tm-header .uk-navbar, .uk-navbar').filter(notOurs).filter(visible)[0];
				navRoot = !!target;
			}

			root.classList.toggle('is-in-navbar-root', navRoot);

			if (!target) {
				// Not a YOOtheme / UIkit header: fall back to a fixed corner.
				root.classList.add('is-placed', 'is-fallback');
				return;
			}

			root.classList.remove('is-fallback');
			if (root.parentNode !== target) {
				if (o.side === 'left') target.insertBefore(root, target.firstChild);
				else target.appendChild(root);
			}
			root.classList.add('is-placed');
		},

		dur: function () {
			return reduceMotion.matches ? 0 : this.duration;
		},

		later: function (fn, ms) {
			this.timers.push(window.setTimeout(fn, ms));
		},

		clearTimers: function () {
			each(this.timers, function (t) { window.clearTimeout(t); });
			this.timers = [];
		},

		/* Drill-down: move every nested list into the viewport as its own panel. */
		flatten: function () {
			var self = this;
			each(this.panel.querySelectorAll('.yem-sub-wrap'), function (wrap) {
				var inner = wrap.firstElementChild;
				var list = inner && inner.firstElementChild;
				if (!list || !list.classList.contains('yem-list')) return;
				list.id = wrap.id;
				wrap.removeAttribute('id');
				self.viewport.appendChild(list);
				wrap.parentNode.removeChild(wrap);
			});
		},

		onToggle: function (e) {
			e.preventDefault();
			if (this.isOpen) this.close(true); else this.open();
		},

		onPanelClick: function (e) {
			var t = e.target;
			if (t.closest('.yem-close') || t.closest('[data-yem-close]')) {
				this.close(true);
				return;
			}

			var subBtn = t.closest('.yem-sub-toggle');
			if (subBtn) {
				e.preventDefault();
				this.openSub(subBtn);
				return;
			}

			if (t.closest('.yem-back')) {
				e.preventDefault();
				this.back();
				return;
			}

			var link = t.closest('a.yem-link');
			if (!link) return;

			var href = link.getAttribute('href') || '';
			var item = link.closest('.yem-item');
			var btn = item && item.querySelector('.yem-row > .yem-sub-toggle');

			// Parent items without a real URL open their submenu.
			if (btn && (href === '' || href === '#' || /#$/.test(href))) {
				e.preventDefault();
				this.openSub(btn);
				return;
			}

			if (this.preview) {
				e.preventDefault();
				return;
			}

			// In-page anchors: close so the target becomes visible.
			if (link.hash && link.pathname === window.location.pathname && link.host === window.location.host) {
				this.close(false);
			}
		},

		// Top edge for "open below the navbar": the bottom of the header that holds the
		// burger, relative to the panel's containing block. 0 = not possible here.
		// Right-to-left pages (Arabic, Hebrew…): the off-canvas opens on the side where
		// the burger is, whether or not the theme mirrored its header.
		applySide: function () {
			if (!this.baseSide) return;
			var side = this.baseSide;
			if (window.getComputedStyle(this.panel).direction === 'rtl' && this.toggle.getClientRects().length) {
				var t = this.toggle.getBoundingClientRect();
				var box = this.preview && this.panel.offsetParent ? this.panel.offsetParent.getBoundingClientRect() : { left: 0, width: window.innerWidth };
				side = (t.left + t.width / 2 - box.left) < box.width / 2 ? 'left' : 'right';
			}
			var cl = this.panel.classList;
			if (cl.contains('yem-layout--offcanvas-' + side)) return;
			// switch sides with transitions off, so nothing slides across while hidden
			cl.add('is-resetting');
			cl.toggle('yem-layout--offcanvas-left', side === 'left');
			cl.toggle('yem-layout--offcanvas-right', side === 'right');
			void this.panel.offsetWidth;
			if (!this.isOpen) cl.remove('is-resetting');
		},

		releaseScroll: function () {
			if (this._unsoft) { this._unsoft(); this._unsoft = null; }
			if (this._hardLock) { unlockScroll(); this._hardLock = false; }
		},

		belowTop: function () {
			if (!this.below || !this.toggle.getClientRects().length) return 0;
			var header = this.toggle.closest('.uk-navbar-container, .tm-header, .tm-header-mobile, .yem-stage__header, header, nav') || this.toggle.parentElement;
			if (!header) return 0;
			var bottom = header.getBoundingClientRect().bottom;
			var base = 0;
			if (this.preview && this.panel.offsetParent) base = this.panel.offsetParent.getBoundingClientRect().top;
			var top = Math.round(bottom - base);
			var room = (this.preview && this.panel.offsetParent ? this.panel.offsetParent.clientHeight : window.innerHeight) - top;
			return top > 0 && room > 200 ? top : 0;
		},

		applyBelow: function () {
			var top = this.belowTop();
			this.isBelow = top > 0;
			this.panel.classList.toggle('is-below', this.isBelow);
			this.panel.style.top = this.isBelow ? top + 'px' : '';
		},

		position: function () {
			var t = this.toggle.getBoundingClientRect();
			var p = this.panel.getBoundingClientRect();
			// The surface: whole panel, a modal window or an off-canvas side. Measured on
			// .yem-content, which has the same box but is never moved by the opening
			// animation (the card glide, for instance, starts with .yem-bg off-screen).
			var boxEl = this.panel.querySelector('.yem-content') || this.panel.querySelector('.yem-bg');
			var b = boxEl ? boxEl.getBoundingClientRect() : p;
			var visible = t.width > 0 && t.height > 0;
			var tx = t.left + t.width / 2;
			var ty = t.top + t.height / 2;
			var inside = visible && tx >= b.left && tx <= b.right && ty >= b.top && ty <= b.bottom;

			// Circle origin relative to the surface; from outside it, start at the nearest edge.
			var cx = visible ? Math.min(Math.max(tx, b.left), b.right) - b.left : b.width - 44;
			var cy = visible ? Math.min(Math.max(ty, b.top), b.bottom) - b.top : 44;
			var r = Math.sqrt(Math.pow(Math.max(cx, b.width - cx), 2) + Math.pow(Math.max(cy, b.height - cy), 2));

			this.panel.style.setProperty('--yem-ox', cx + 'px');
			this.panel.style.setProperty('--yem-oy', cy + 'px');
			this.panel.style.setProperty('--yem-r', Math.ceil(r + 4) + 'px');

			this.closeInside = inside;
			if (!this.closeBtn) return inside;
			var s = this.closeBtn.style;
			if (!inside) {
				// Burger outside the modal / off-canvas: close button goes in its top corner.
				s.top = (b.top - p.top + 16) + 'px';
				s.right = (p.right - b.right + 16) + 'px';
				s.left = 'auto';
				s.bottom = 'auto';
				return inside;
			}
			s.top = (t.top - p.top) + 'px';
			s.bottom = 'auto';
			if (this.root.classList.contains('yem-labelpos--left')) {
				s.right = (p.right - t.right) + 'px';
				s.left = 'auto';
			} else {
				s.left = (t.left - p.left) + 'px';
				s.right = 'auto';
			}
			return inside;
		},

		open: function () {
			if (this.isOpen) return;
			var self = this;
			var panel = this.panel;

			this.isOpen = true;
			this.clearTimers();
			this.resetSubs();
			this.applySide();
			this.applyBelow();
			this.position();

			panel.classList.remove('is-closing', 'is-resetting');
			panel.removeAttribute('inert');
			panel.setAttribute('aria-hidden', 'false');
			void panel.offsetWidth; // commit the start state before transitioning

			panel.classList.add('is-open');
			this.root.classList.add('is-open');
			// Morph the page burger only when the close button sits on top of it.
			this.toggle.classList.toggle('is-active', this.isBelow || this.closeInside !== false);
			this.toggle.setAttribute('aria-expanded', 'true');

			window.requestAnimationFrame(function () {
				window.requestAnimationFrame(function () {
					if (self.isOpen && self.closeBtn) self.closeBtn.classList.add('is-active');
				});
			});

			if (!this.preview) {
				if (this._unsoft) { this._unsoft(); this._unsoft = null; }
				if (this._hardLock) { unlockScroll(); this._hardLock = false; }
				if (this.isBelow) this._unsoft = softLock(panel);
				else { lockScroll(); this._hardLock = true; }
			}
			document.addEventListener('keydown', this._onKey);
			window.addEventListener('resize', this._onResize);

			this.later(function () {
				var first = self.focusables()[0];
				if (first) first.focus({ preventScroll: true });
			}, this.dur() * 0.55);
			this.later(function () { panel.classList.add('is-ready'); }, this.dur());

			this.emit('yem:open');
		},

		close: function (returnFocus) {
			if (!this.isOpen) return;
			var self = this;
			var panel = this.panel;

			this.isOpen = false;
			this.clearTimers();

			panel.classList.remove('is-open', 'is-ready');
			panel.classList.add('is-closing');
			this.root.classList.remove('is-open');
			this.toggle.classList.remove('is-active');
			this.toggle.setAttribute('aria-expanded', 'false');
			if (this.closeBtn) this.closeBtn.classList.remove('is-active');

			document.removeEventListener('keydown', this._onKey);
			window.removeEventListener('resize', this._onResize);

			if (returnFocus && (panel.contains(document.activeElement) || document.activeElement === this.toggle)) {
				this.toggle.focus({ preventScroll: true });
			}

			this.later(function () {
				panel.classList.add('is-resetting');
				panel.classList.remove('is-closing');
				panel.setAttribute('inert', '');
				panel.setAttribute('aria-hidden', 'true');
				self.resetSubs();
				self.releaseScroll();
				self.panel.classList.remove('is-below');
				self.panel.style.top = '';
				self.isBelow = false;
				window.requestAnimationFrame(function () {
					window.requestAnimationFrame(function () { panel.classList.remove('is-resetting'); });
				});
			}, this.dur() * 1.45 + 20);

			this.emit('yem:close');
		},

		openSub: function (btn) {
			if (this.drill) {
				var id = btn.getAttribute('aria-controls');
				var target = id ? this.panel.querySelector('[id="' + id + '"]') : null;
				if (!target || target === this.current) return;

				this.current.classList.remove('is-current');
				this.current.classList.add('is-prev');
				this.stack.push(this.current);
				target.classList.remove('is-prev');
				target.classList.add('is-current');
				this.current = target;
				btn.setAttribute('aria-expanded', 'true');

				var self = this;
				window.requestAnimationFrame(function () {
					var back = target.querySelector('.yem-back') || self.focusables(target)[0];
					if (back) back.focus({ preventScroll: true });
				});
				return;
			}

			// Accordion: one open branch per level.
			var item = btn.closest('.yem-item');
			if (!item) return;
			var expand = !item.classList.contains('is-expanded');

			each(item.parentNode.children, function (sib) {
				if (sib !== item && sib.classList.contains('is-expanded')) {
					sib.classList.remove('is-expanded');
					var b = sib.querySelector('.yem-row > .yem-sub-toggle');
					if (b) b.setAttribute('aria-expanded', 'false');
					each(sib.querySelectorAll('.is-expanded'), function (n) { n.classList.remove('is-expanded'); });
				}
			});

			item.classList.toggle('is-expanded', expand);
			btn.setAttribute('aria-expanded', expand ? 'true' : 'false');
			if (!expand) {
				each(item.querySelectorAll('.is-expanded'), function (n) { n.classList.remove('is-expanded'); });
			}
		},

		back: function () {
			if (!this.stack.length) return;
			var leaving = this.current;
			var prev = this.stack.pop();

			leaving.classList.remove('is-current');
			prev.classList.remove('is-prev');
			prev.classList.add('is-current');
			this.current = prev;

			var opener = prev.querySelector('[aria-controls="' + leaving.id + '"]');
			if (opener) {
				opener.setAttribute('aria-expanded', 'false');
				window.requestAnimationFrame(function () { opener.focus({ preventScroll: true }); });
			}
		},

		resetSubs: function () {
			var self = this;
			if (this.drill && this.viewport) {
				each(this.viewport.children, function (list) {
					list.classList.remove('is-current', 'is-prev');
				});
				if (this.rootList) this.rootList.classList.add('is-current');
				this.current = this.rootList;
				this.stack = [];
			} else {
				each(this.panel.querySelectorAll('.is-expanded'), function (n) { n.classList.remove('is-expanded'); });
			}
			each(this.panel.querySelectorAll('.yem-sub-toggle'), function (b) { b.setAttribute('aria-expanded', 'false'); });
			void self;
		},

		focusables: function (scope) {
			return Array.prototype.filter.call((scope || this.panel).querySelectorAll(FOCUSABLE), isVisible);
		},

		onKey: function (e) {
			if (e.key === 'Escape' || e.key === 'Esc') {
				e.preventDefault();
				if (this.drill && this.stack.length && this.panel.contains(document.activeElement)) {
					this.back();
				} else {
					this.close(true);
				}
				return;
			}
			if (e.key !== 'Tab') return;

			var items = this.focusables();
			// Below the navbar the page burger is the close button, so it joins the focus loop.
			if (this.isBelow) items.unshift(this.toggle);
			if (!items.length) return;
			var first = items[0];
			var last = items[items.length - 1];
			var active = document.activeElement;

			if (this.isBelow) {
				// The toggle lives in the header, far from the panel in the DOM: step manually.
				e.preventDefault();
				var i = items.indexOf(active);
				var next = i < 0 ? 0 : (i + (e.shiftKey ? -1 : 1) + items.length) % items.length;
				items[next].focus();
				return;
			}
			if (!this.panel.contains(active)) {
				e.preventDefault();
				first.focus();
			} else if (e.shiftKey && active === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && active === last) {
				e.preventDefault();
				first.focus();
			}
		},

		onResize: function () {
			if (!this.isOpen) return;
			if (!this.toggle.getClientRects().length) {
				this.close(false);
				return;
			}
			if (this.below) this.applyBelow();
			this.position();
		},

		emit: function (name) {
			var ev;
			try {
				ev = new CustomEvent(name, { bubbles: true, detail: { menu: this } });
			} catch (e) {
				ev = document.createEvent('CustomEvent');
				ev.initCustomEvent(name, true, false, { menu: this });
			}
			this.root.dispatchEvent(ev);
		},

		destroy: function () {
			this.clearTimers();
			this.releaseScroll();
			this.isOpen = false;
			document.removeEventListener('keydown', this._onKey);
			window.removeEventListener('resize', this._onResize);
			this.toggle.removeEventListener('click', this._onToggle);
			if (this._onPlace) {
				window.removeEventListener('resize', this._onPlace);
				window.removeEventListener('load', this._onPlace);
				window.clearTimeout(this._placeTimer);
			}
			this.panel.removeEventListener('click', this._onPanelClick);
			if (this.panel.parentNode && !this.root.contains(this.panel)) {
				this.panel.parentNode.removeChild(this.panel);
			}
			var i = instances.indexOf(this);
			if (i > -1) instances.splice(i, 1);
			delete this.root.yem;
		}
	};

	function init(context) {
		var created = [];
		each((context || document).querySelectorAll('.yem:not([data-yem-ready])'), function (root) {
			root.setAttribute('data-yem-ready', '');
			var menu = new ElegantMenu(root);
			if (menu.panel) created.push(menu);
		});
		return created;
	}

	window.ElegantMenus = {
		init: init,
		instances: instances,
		/* Open/close any instance from your own links: ElegantMenus.open('yem-12-1') */
		open: function (id) { var r = document.getElementById(id); if (r && r.yem) r.yem.open(); },
		close: function (id) { var r = document.getElementById(id); if (r && r.yem) r.yem.close(true); }
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(); });
	} else {
		init();
	}
})();
