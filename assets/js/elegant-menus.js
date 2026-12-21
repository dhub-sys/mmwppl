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

	/* ==================================================================
	   Navbar menu with dropdowns (cascade, drill-down, columns, mega)
	   ================================================================== */
	var canHover = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : { matches: true };

	function NavbarMenu(root) {
		var self = this;
		this.root = root;
		root.yem = this;
		try { this.opts = JSON.parse(root.getAttribute('data-yem-nb') || '{}'); } catch (e) { this.opts = {}; }
		this.type = this.opts.dropdown || 'columns';
		this.preview = root.classList.contains('yem-nb--preview');
		this.openTop = null;
		this.isOpen = false;
		this.timers = {};
		this.roots = [root];

		if (this.opts.replace) this.place();
		this.setWidth();

		this.tops = [];
		this.roots.forEach(function (r) { self.tops = self.tops.concat(Array.prototype.slice.call(r.querySelectorAll('.yem-nb__top'))); });
		this.tops.forEach(function (li) {
			var link = li.querySelector(':scope > .yem-nb__link');
			var dd = li.querySelector(':scope > .yem-nb__dd');
			li._link = link;
			li._dd = dd;
			if (!dd) {
				li.addEventListener('mouseenter', function () { if (self.hoverMode()) self.later('top', function () { self.closeAll(); }, 120); });
				return;
			}
			li.addEventListener('mouseenter', function () {
				if (!self.hoverMode()) return;
				self.cancel('close');
				if (self.openTop && self.openTop !== li) self.openDropdown(li);
				else self.later('top', function () { self.openDropdown(li); }, 70);
			});
			li.addEventListener('mouseleave', function () {
				if (!self.hoverMode()) return;
				self.cancel('top');
				self.later('close', function () { self.closeAll(); }, 320);
			});
			link.addEventListener('click', function (e) {
				// touch, or "open on click": the first tap opens, a second one follows the link
				if (self.hoverMode() && li.classList.contains('is-open')) return;
				if (!li.classList.contains('is-open')) {
					e.preventDefault();
					self.openDropdown(li);
				} else if (!link.getAttribute('href') || link.getAttribute('href') === '#') {
					e.preventDefault();
					self.closeAll();
				}
			});
			var toggle = li.querySelector(':scope > .yem-nb__toggle');
			if (toggle) {
				toggle.addEventListener('click', function () {
					if (li.classList.contains('is-open')) self.closeAll();
					else { self.openDropdown(li); self.focusFirst(li); }
				});
			}
		});

		this.roots.forEach(function (root) {
			// nested items: cascade and columns open on hover, drill / mega on their buttons
			root.addEventListener('mouseover', function (e) {
				if (!self.hoverMode() || (self.type !== 'cascade' && self.type !== 'columns')) return;
				var item = e.target.closest && e.target.closest('.yem-nb__item');
				if (!item || !self.contains(item) || item === self._hoverItem) return;
				self._hoverItem = item;
				self.later('item', function () { self.openItem(item); }, self.type === 'columns' ? 90 : 110);
			});
			root.addEventListener('mouseleave', function () { self._hoverItem = null; self.cancel('item'); });
			root.addEventListener('click', function (e) {
				var t = e.target.closest ? e.target : null;
				if (!t) return;
				// the whole row acts as the item's link
				var row = t.closest('.yem-nb__row');
				if (row && self.contains(row) && !t.closest('a, button')) {
					var link = row.querySelector(':scope > a.yem-link');
					if (link) link.click();
					return;
				}
				var next = t.closest('.yem-nb__next'), back = t.closest('.yem-nb__back');
				if (next && self.contains(next)) {
					var it = next.closest('.yem-nb__item');
					if (self.type === 'drill') self.drill(it, true);
					else self.expand(it);
					return;
				}
				if (back && self.contains(back)) { self.back(true); return; }
				// touch / click mode: first tap on a parent item opens it
				var a = t.closest('.yem-nb__item.has-children > .yem-nb__row > a.yem-link');
				if (a && (self.type === 'cascade' || self.type === 'columns') && !self.hoverMode()) {
					var li = a.parentNode.parentNode;
					if (!li.classList.contains('is-open')) { e.preventDefault(); self.openItem(li); }
				}
			});
			root.addEventListener('keydown', function (e) { self.onKey(e); });
			root.addEventListener('focusout', function (e) {
				if (self.openTop && e.relatedTarget && !self.openTop.contains(e.relatedTarget)) self.closeAll();
			});

		});
		this._onDoc = function (e) { if (self.openTop && !self.contains(e.target)) self.closeAll(); };
		this._onEsc = function (e) {
			if (e.key !== 'Escape' || !self.openTop || self.contains(e.target)) return;
			self.closeAll();
		};
		document.addEventListener('keydown', this._onEsc);
		this._onResize = function () {
			window.clearTimeout(self._rt);
			self._rt = window.setTimeout(function () { self.measure(); if (self.openTop) self.position(); }, 100);
		};
		this._onScroll = function () { if (self.openTop && self.isWide()) self.position(); };
		document.addEventListener('click', this._onDoc);
		window.addEventListener('resize', this._onResize);
		window.addEventListener('scroll', this._onScroll, { passive: true });
		window.addEventListener('load', this._onResize);
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { self.measure(); });
		this.measure();
	}

	NavbarMenu.prototype = {
		hoverMode: function () { return this.opts.trigger !== 'click' && canHover.matches; },
		isWide: function () { return this.wide; },

		// Dropdown width: "theme" follows YOOtheme's navbar (dropbar on = full width under
		// the header, off = under the item); "style": columns and mega full width.
		themeDropbar: function () {
			var nav = this.root.closest('[uk-navbar]') || document.querySelector('.tm-header [uk-navbar]') || document.querySelector('[uk-navbar]');
			if (!nav) return null;
			return /dropbar["']?\s*:\s*["']?(true|1)\b/.test(nav.getAttribute('uk-navbar') || '');
		},
		setWidth: function () {
			var mode = this.opts.ddwidth || 'style', style = this.type === 'columns' || this.type === 'mega', wide;
			if (mode === 'full') wide = true;
			else if (mode === 'item') wide = false;
			else if (mode === 'theme' && !this.preview) { var d = this.themeDropbar(); wide = d === null ? style : d; }
			else wide = style;
			this.wide = wide;
			this.roots.forEach(function (r) {
				r.classList.toggle('yem-nb--wide', wide);
				r.classList.toggle('yem-nb--narrow', !wide);
			});
		},
		later: function (k, fn, ms) { this.cancel(k); this.timers[k] = window.setTimeout(fn, ms); },
		cancel: function (k) { window.clearTimeout(this.timers[k]); },

		contains: function (el) {
			return this.roots.some(function (r) { return r.contains(el); });
		},

		/*
		 * Into the YOOtheme header, where its own menu goes: the position follows the
		 * header layout of the YOOtheme customizer (or "Position in the header").
		 * Split layouts (logo in the middle) share the items on both sides of the logo.
		 */
		place: function () {
			var o = this.opts, root = this.root;
			var header = document.querySelector('.tm-header') || document.body;
			var q = function (sel, ctx) { try { return (ctx || header).querySelector(sel); } catch (e) { return null; } };
			var themeNavs = function (box) { return box ? Array.prototype.slice.call(box.querySelectorAll('.uk-navbar-nav:not(.yem-nb__menu)')) : []; };
			var hide = function (list) { list.forEach(function (n) { n.classList.add('yem-replaced'); }); };
			// into a box: where the theme menu was, otherwise after the logo (left) / before widgets (right)
			var put = function (el, box, side) {
				var navs = themeNavs(box);
				if (navs.length) { navs[0].parentNode.insertBefore(el, navs[0]); hide(navs); }
				else if (side === 'right') box.insertBefore(el, box.firstChild);
				else box.appendChild(el);
			};

			if (o.selector) {
				var t = q(o.selector) || q(o.selector, document);
				if (t && t.parentNode) { t.parentNode.insertBefore(root, t); t.classList.add('yem-replaced'); return; }
			}

			var LAYOUTS = {
				'horizontal-left': 'left', 'horizontal-center': 'center', 'horizontal-right': 'right',
				'horizontal-justify': 'justify', 'horizontal-center-logo': 'split',
				'stacked-center-a': 'center', 'stacked-center-b': 'center', 'stacked-center-c': 'center',
				'stacked-center-split-a': 'split', 'stacked-center-split-b': 'split',
				'stacked-left': 'left', 'stacked-justify': 'justify'
			};
			var pos = o.position && o.position !== 'auto' ? o.position : LAYOUTS[o.layout];
			var navbar = q('.uk-navbar-container .uk-navbar') || q('.uk-navbar');
			var anyTheme = themeNavs(header)[0];

			if (pos === 'split') {
				var l = q('.uk-navbar-center-left', navbar), r = q('.uk-navbar-center-right', navbar);
				if (l && r) { this.split(l, r, put); return; }
				pos = 'center';
			}
			if (pos === 'justify') {
				root.classList.add('yem-nb--justify');
				pos = q(':scope > .uk-navbar-right', navbar) ? 'right' : 'left';
			}
			if (pos) {
				var box = q(':scope > .uk-navbar-' + pos, navbar) || q('.uk-navbar-' + pos, navbar);
				if (!box && navbar) {
					// the layout has no such box (e.g. "center" in a left layout): make one
					box = document.createElement('div');
					box.className = 'uk-navbar-' + pos;
					if (pos === 'left') navbar.insertBefore(box, navbar.firstChild); else navbar.appendChild(box);
				}
				if (box) {
					put(root, box, pos);
					if (anyTheme && !anyTheme.classList.contains('yem-replaced')) anyTheme.classList.add('yem-replaced');
					return;
				}
			}
			if (anyTheme) { anyTheme.parentNode.insertBefore(root, anyTheme); anyTheme.classList.add('yem-replaced'); return; }
			var any = q('.uk-navbar-right') || q('.uk-navbar-center') || q('.uk-navbar-left');
			if (any) any.appendChild(root);
		},

		// a second wrapper takes the second half of the items, on the other side of the logo
		split: function (left, right, put) {
			var root2 = this.root.cloneNode(false);
			root2.id = this.root.id + '-b';
			var nav = this.root.querySelector('.yem-nb__nav'), ul = nav.querySelector('.yem-nb__menu');
			var nav2 = nav.cloneNode(false), ul2 = ul.cloneNode(false);
			nav2.appendChild(ul2);
			root2.appendChild(nav2);
			var items = Array.prototype.slice.call(ul.children);
			items.slice(Math.ceil(items.length / 2)).forEach(function (li) { ul2.appendChild(li); });
			put(this.root, left, 'left');
			put(root2, right, 'right');
			root2.yem = this;
			this.roots.push(root2);
		},

		// where the words sit inside each top link: the line is drawn right under them
		// "extra left / right space": added to the item's own padding (read from the theme
		// at this breakpoint), so the theme's inset dividers and backgrounds stay in place
		pad: function () {
			var root = this.root;
			if (!root.classList.contains('yem-nb--ipad')) return;
			var extra = parseFloat(getComputedStyle(root).getPropertyValue('--yem-nb-ipad')) || 0;
			root.classList.add('yem-nb--ipadjs');
			this.tops.forEach(function (li) {
				var a = li._link;
				if (!a) return;
				a.style.removeProperty('padding-left');
				a.style.removeProperty('padding-right');
				if (!extra) return;
				var cs = getComputedStyle(a);
				var l = parseFloat(cs.paddingLeft) || 0, r = parseFloat(cs.paddingRight) || 0;
				a.style.setProperty('padding-left', (l + extra) + 'px');
				a.style.setProperty('padding-right', (r + extra) + 'px');
			});
		},

		measure: function () {
			this.pad();
			var inside = this.root.classList.contains('yem-nb--planein');
			var rtl = getComputedStyle(this.root).direction === 'rtl';
			this.tops.forEach(function (li) {
				var a = li._link, label = a && a.querySelector('.yem-nb__label');
				if (!label) return;
				var r = document.createRange();
				r.selectNodeContents(label);
				var t = r.getBoundingClientRect(), b = a.getBoundingClientRect();
				if (!t.width || !b.width) return;
				// positions are relative to the padding box: leave the borders out
				var cs = getComputedStyle(a);
				var x0 = t.left - b.left - (parseFloat(cs.borderLeftWidth) || 0);
				var x1 = b.right - t.right - (parseFloat(cs.borderRightWidth) || 0);
				var fb = b.bottom - t.bottom - (parseFloat(cs.borderBottomWidth) || 0);
				if (inside) {
					// the line ends a plane-width early, so the plane lands at the end of the word
					var room = (parseFloat(getComputedStyle(a, '::after').width) || 0) + 3;
					if (rtl) x0 += room; else x1 += room;
				}
				a.style.setProperty('--x0', x0.toFixed(1) + 'px');
				a.style.setProperty('--x1', x1.toFixed(1) + 'px');
				a.style.setProperty('--fb', fb.toFixed(1) + 'px');
			});
		},

		openDropdown: function (li) {
			if (this.openTop === li) return;
			if (this.openTop) this.closeTop(this.openTop, true);
			this.cancel('close');
			this.openTop = li;
			this.isOpen = true;
			li.classList.add('is-open');
			li._link.setAttribute('aria-expanded', 'true');
			var tg = li.querySelector(':scope > .yem-nb__toggle');
			if (tg) tg.setAttribute('aria-expanded', 'true');
			this.position();
			if (this.type === 'drill') this.drillReset(li, false);
			this.lift(true);
			this.emit('elegantmenus:open');
		},

		closeTop: function (li, instant) {
			var self = this;
			li.classList.remove('is-open', 'is-flip');
			li._link.setAttribute('aria-expanded', 'false');
			var tg = li.querySelector(':scope > .yem-nb__toggle');
			if (tg) tg.setAttribute('aria-expanded', 'false');
			each(li.querySelectorAll('.yem-nb__item.is-open'), function (it) { self.setItem(it, false); });
			var wide = li.querySelector('.yem-nb__wide');
			if (wide) wide.classList.remove('is-crowded');
			if (this.type === 'drill') {
				window.setTimeout(function () { if (!li.classList.contains('is-open')) self.drillReset(li, true); }, instant ? 0 : 450);
			}
		},

		closeAll: function () {
			this.cancel('top'); this.cancel('close'); this.cancel('item');
			this._hoverItem = null;
			if (!this.openTop) return;
			this.closeTop(this.openTop);
			this.openTop = null;
			this.isOpen = false;
			this.lift(false);
			this.emit('elegantmenus:close');
		},

		// A z-index only counts inside its stacking context: the header (UIkit sticky,
		// z-index 980) is one, so a page sticky stacked above the header would cover the
		// dropdown whatever its own z-index. While a dropdown is open, the header's
		// stacking contexts are raised to the dropdown z-index, then given back.
		lift: function (on) {
			var self = this;
			window.clearTimeout(this._liftT);
			if (!on) {
				this._liftT = window.setTimeout(function () {
					if (self.isOpen || !self._lifted) return;
					self._lifted.forEach(function (x) { x.el.style.zIndex = x.z; });
					self._lifted = null;
				}, this.dur ? this.dur() + 60 : 500);
				return;
			}
			if (this._lifted || !this.openTop) return;
			var dd = this.openTop.querySelector(':scope > .yem-nb__dd');
			var z = dd ? parseInt(getComputedStyle(dd).zIndex, 10) : 0;
			if (!z) return;
			var list = [];
			for (var el = this.root.parentElement; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
				var cs = getComputedStyle(el);
				if (cs.position === 'static' || cs.zIndex === 'auto') continue;
				if ((parseInt(cs.zIndex, 10) || 0) >= z) continue;
				list.push({ el: el, z: el.style.zIndex });
				el.style.zIndex = String(z);
			}
			this._lifted = list;
		},

		/* admin preview API */
		// deferred, so the click that asked for it does not count as a click outside
		open: function () {
			var self = this, li = this.tops.filter(function (t) { return t._dd; })[0];
			if (li) window.setTimeout(function () { self.openDropdown(li); }, 0);
		},
		close: function () { this.closeAll(); },

		position: function () {
			var li = this.openTop;
			if (!li) return;
			var dd = li._dd;
			if (this.isWide()) {
				var anchor = this.root.closest('.uk-navbar-container') || this.root.closest('.yem-stage__header') || this.root.closest('header') || this.root;
				var stage = this.root.closest('.yem-stage');
				var ar = anchor.getBoundingClientRect();
				var left = 0, width = document.documentElement.clientWidth;
				if (stage) { var sr = stage.getBoundingClientRect(); left = sr.left; width = sr.width; }
				// "fixed" is relative to the window unless an ancestor is transformed (e.g. an
				// animated sticky header): a zero-size probe tells where its origin really is.
				var probe = document.createElement('span');
				probe.style.cssText = 'position:fixed;top:0;left:0;width:0;height:0;visibility:hidden;pointer-events:none';
				li.appendChild(probe);
				var pr = probe.getBoundingClientRect();
				li.removeChild(probe);
				dd.style.setProperty('--t', (ar.bottom - pr.top) + 'px');
				dd.style.setProperty('--l', (left - pr.left) + 'px');
				dd.style.setProperty('--w', width + 'px');
				// cascade / drill in a full-width bar: the list stays under its item, as in a YOOtheme dropbar
				if (this.type === 'cascade' || this.type === 'drill') {
					var lr = li._link.getBoundingClientRect(), rtl = getComputedStyle(this.root).direction === 'rtl';
					var pad = parseFloat(getComputedStyle(this.root).getPropertyValue('--yem-nb-pad')) || 0;
					var ix = rtl ? (left + width) - lr.right - pad : lr.left - left - pad;
					dd.style.setProperty('--ix', Math.max(0, ix) + 'px');
				}
				this.fitColumns(li);
				return;
			}
			if (this.type === 'columns') this.fitColumns(li);
			// cascade / drill: stay inside the window
			li.classList.remove('is-flip');
			var rect = dd.getBoundingClientRect(), vw = document.documentElement.clientWidth;
			if (rect.right > vw - 8 || rect.left < 8) li.classList.add('is-flip');
		},

		// one nested item open per level (cascade, columns)
		openItem: function (item) {
			var self = this, list = item.parentNode;
			each(list.children, function (sib) {
				if (sib !== item && sib.classList && sib.classList.contains('is-open')) {
					self.setItem(sib, false);
					each(sib.querySelectorAll('.yem-nb__item.is-open'), function (d) { self.setItem(d, false); });
				}
			});
			if (item.classList.contains('has-children') && !item.classList.contains('is-open')) {
				this.setItem(item, true);
				if (this.type === 'cascade') this.flipItem(item);
			}
			if (this.type === 'columns' && this.openTop) this.fitColumns(this.openTop);
		},

		setItem: function (item, on) {
			item.classList.toggle('is-open', on);
			if (!on) item.classList.remove('is-flip');
			var a = item.querySelector(':scope > .yem-nb__row > a[aria-expanded]');
			if (a) a.setAttribute('aria-expanded', on ? 'true' : 'false');
		},

		flipItem: function (item) {
			var sub = item.querySelector(':scope > .yem-nb__list');
			if (!sub) return;
			// keep flying the way the parent level went; turn only at the edge of the window
			var parent = item.parentNode.closest('.yem-nb__item, .yem-nb__top');
			var prefer = !!(parent && parent.classList.contains('is-flip'));
			var vw = document.documentElement.clientWidth;
			var out = function () { var r = sub.getBoundingClientRect(); return r.right > vw - 8 || r.left < 8; };
			item.classList.toggle('is-flip', prefer);
			if (out()) item.classList.toggle('is-flip', !prefer);
			if (out()) item.classList.toggle('is-flip', prefer);
		},

		// columns: the panel grows with the tallest open column; the card steps aside when columns need its room
		fitColumns: function (li) {
			if (this.type !== 'columns') return;
			var cols = li.querySelector('.yem-nb__cols'), wide = li.querySelector('.yem-nb__wide');
			if (!cols) return;
			var h = 0, rtl = getComputedStyle(this.root).direction === 'rtl', edge = rtl ? Infinity : 0;
			each(cols.querySelectorAll('.yem-nb__list'), function (ul) {
				if (ul.parentNode !== cols && !ul.parentNode.classList.contains('is-open')) return;
				h = Math.max(h, ul.offsetHeight);
				var r = ul.getBoundingClientRect();
				edge = rtl ? Math.min(edge, r.left) : Math.max(edge, r.right);
			});
			cols.style.minHeight = h + 'px';
			// under the item: the dropdown grows with the columns that are open
			if (!this.wide && li._dd) {
				var dr = li._dd.getBoundingClientRect(), padEnd = 40;
				var need = Math.ceil((rtl ? dr.right - edge : edge - dr.left) + padEnd);
				li._dd.style.width = Math.min(document.documentElement.clientWidth - 16, need) + 'px';
				li.classList.remove('is-flip');
				var nr = li._dd.getBoundingClientRect();
				if (nr.right > document.documentElement.clientWidth - 8 || nr.left < 8) li.classList.add('is-flip');
				return;
			}
			var card = wide && wide.querySelector('.yem-nb__card');
			if (card) {
				var c = card.getBoundingClientRect();
				wide.classList.toggle('is-crowded', rtl ? edge < c.right - 1 : edge > c.left + 1);
			}
		},

		/* drill-down */
		drillLists: function (li) {
			var lists = [li.querySelector('.yem-nb__drill > .yem-nb__list')];
			each(li.querySelectorAll('.yem-nb__item.is-drilled'), function (it) { lists.push(it.querySelector(':scope > .yem-nb__list')); });
			return lists;
		},
		drillUpdate: function (li) {
			var lists = this.drillLists(li), cur = lists[lists.length - 1];
			var wrap = li.querySelector('.yem-nb__drill'), rootList = lists[0];
			rootList.style.setProperty('--d', lists.length - 1);
			wrap.style.height = cur.offsetHeight + 'px';
			lists.forEach(function (ul, i) { if (i < lists.length - 1) ul.setAttribute('data-behind', ''); else ul.removeAttribute('data-behind'); });
		},
		drill: function (item, focus) {
			var li = this.openTop;
			if (!li) return;
			item.classList.add('is-drilled');
			var btn = item.querySelector(':scope > .yem-nb__row > .yem-nb__next');
			if (btn) btn.setAttribute('aria-expanded', 'true');
			this.drillUpdate(li);
			if (focus) {
				var sub = item.querySelector(':scope > .yem-nb__list');
				window.setTimeout(function () { var b = sub && sub.querySelector('.yem-nb__back, a.yem-link'); if (b) b.focus({ preventScroll: true }); }, 60);
			}
		},
		back: function (focus) {
			var li = this.openTop;
			if (!li) return;
			var drilled = li.querySelectorAll('.yem-nb__item.is-drilled');
			var last = drilled[drilled.length - 1];
			if (!last) return;
			// slide back first, hide the level when it has left
			last.classList.add('is-leaving');
			last.classList.remove('is-drilled');
			var btn = last.querySelector(':scope > .yem-nb__row > .yem-nb__next');
			if (btn) btn.setAttribute('aria-expanded', 'false');
			var sub = last.querySelector(':scope > .yem-nb__list');
			if (sub) sub.style.visibility = 'visible';
			this.drillUpdate(li);
			window.setTimeout(function () { if (sub) sub.style.visibility = ''; last.classList.remove('is-leaving'); }, 420);
			if (focus && btn) btn.focus({ preventScroll: true });
		},
		drillReset: function (li, full) {
			if (full) each(li.querySelectorAll('.yem-nb__item.is-drilled'), function (it) {
				it.classList.remove('is-drilled');
				var b = it.querySelector(':scope > .yem-nb__row > .yem-nb__next');
				if (b) b.setAttribute('aria-expanded', 'false');
			});
			var wrap = li.querySelector('.yem-nb__drill');
			if (wrap) { wrap.style.transition = 'none'; this.drillUpdate(li); wrap.offsetHeight; wrap.style.transition = ''; }
		},

		/* mega: level 4 opens in place */
		expand: function (item) {
			var on = !item.classList.contains('is-expanded');
			item.classList.toggle('is-expanded', on);
			var btn = item.querySelector(':scope > .yem-nb__row > .yem-nb__next');
			if (btn) btn.setAttribute('aria-expanded', on ? 'true' : 'false');
		},

		/* keyboard */
		focusFirst: function (li) {
			var self = this;
			window.setTimeout(function () {
				var l = self.visibleLinks(li._dd)[0];
				if (l) l.focus({ preventScroll: true });
			}, 30);
		},
		visibleLinks: function (scope) {
			return Array.prototype.filter.call(scope.querySelectorAll('a[href], button:not(.yem-nb__toggle)'), function (el) {
				if (!el.getClientRects().length) return false;
				var cs = getComputedStyle(el);
				if (cs.visibility === 'hidden') return false;
				var behind = el.closest('[data-behind]');
				return !(behind && el.closest('.yem-nb__list') === behind);
			});
		},
		onKey: function (e) {
			var k = e.key, t = e.target, self = this;
			var rtl = getComputedStyle(this.root).direction === 'rtl';
			var fwd = rtl ? 'ArrowLeft' : 'ArrowRight', bwd = rtl ? 'ArrowRight' : 'ArrowLeft';
			var top = t.closest('.yem-nb__top');
			if (!top) return;
			if (k === 'Escape' && this.openTop) {
				var o = this.openTop;
				this.closeAll();
				o._link.focus();
				e.preventDefault();
				return;
			}
			var inDd = top._dd && top._dd.contains(t);
			if (!inDd) {
				var i = this.tops.indexOf(top);
				if (k === fwd || k === bwd) {
					var n = this.tops[(i + (k === fwd ? 1 : -1) + this.tops.length) % this.tops.length];
					if (n) { if (this.openTop) this.closeAll(); n._link.focus(); e.preventDefault(); }
				} else if (k === 'ArrowDown' && top._dd) {
					e.preventDefault();
					this.openDropdown(top);
					this.focusFirst(top);
				}
				return;
			}
			var list = t.closest('.yem-nb__list') || top._dd;
			var item = t.closest('.yem-nb__item');
			if (k === 'ArrowDown' || k === 'ArrowUp') {
				var scope = this.type === 'mega' ? top._dd : list;
				var links = this.visibleLinks(scope).filter(function (el) {
					return self.type === 'mega' || el.closest('.yem-nb__list') === list;
				});
				var p = links.indexOf(t);
				if (p < 0) return;
				e.preventDefault();
				if (k === 'ArrowUp' && p === 0 && list.getAttribute('data-level') === '2') { top._link.focus(); return; }
				var nx = links[Math.max(0, Math.min(links.length - 1, p + (k === 'ArrowDown' ? 1 : -1)))];
				if (nx) nx.focus({ preventScroll: true });
			} else if (k === fwd && item && item.classList.contains('has-children')) {
				e.preventDefault();
				if (this.type === 'drill') this.drill(item, true);
				else if (this.type === 'mega') { if (!item.classList.contains('is-expanded')) this.expand(item); }
				else {
					this.openItem(item);
					var sub = item.querySelector(':scope > .yem-nb__list');
					window.setTimeout(function () { var f = sub && self.visibleLinks(sub).filter(function (el) { return el.closest('.yem-nb__list') === sub; })[0]; if (f) f.focus({ preventScroll: true }); }, 40);
				}
			} else if (k === bwd) {
				if (this.type === 'drill') { if (list.getAttribute('data-level') !== '2') { e.preventDefault(); this.back(true); } return; }
				if (this.type === 'mega') { if (item && item.classList.contains('is-expanded')) { e.preventDefault(); this.expand(item); } return; }
				var parent = list.parentNode && list.parentNode.closest && list.parentNode.closest('.yem-nb__item');
				if (parent && top.contains(parent)) {
					e.preventDefault();
					this.setItem(parent, false);
					var pa = parent.querySelector(':scope > .yem-nb__row > a.yem-link');
					if (pa) pa.focus({ preventScroll: true });
				}
			}
		},

		emit: function (name) {
			var ev;
			try { ev = new CustomEvent(name, { bubbles: true, detail: { menu: this } }); }
			catch (err) { ev = document.createEvent('CustomEvent'); ev.initCustomEvent(name, true, false, { menu: this }); }
			this.root.dispatchEvent(ev);
		},

		destroy: function () {
			for (var k in this.timers) window.clearTimeout(this.timers[k]);
			document.removeEventListener('click', this._onDoc);
			document.removeEventListener('keydown', this._onEsc);
			window.removeEventListener('resize', this._onResize);
			window.removeEventListener('scroll', this._onScroll);
			window.removeEventListener('load', this._onResize);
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
		each((context || document).querySelectorAll('.yem-nb:not([data-yem-ready])'), function (root) {
			root.setAttribute('data-yem-ready', '');
			var nav = new NavbarMenu(root);
			instances.push(nav);
			created.push(nav);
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
