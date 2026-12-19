/* Elegant Menus – admin screen */
(function ($) {
	'use strict';

	var $box = $('#yem_settings');
	var $slot = $('#yem-stage-slot');
	var timer = null;
	var request = null;
	var silent = false;

	function current() {
		var root = $slot.find('.yem, .yem-nb')[0];
		return root && root.yem ? root.yem : null;
	}

	function refresh(after) {
		var menu = current();
		var wasOpen = !!(menu && menu.isOpen);
		var data = $box.find(':input[name^="yem["]').serialize();

		if (request) request.abort();
		$('#yem-stage').addClass('is-loading');

		request = $.post(YEM_ADMIN.ajax, data + '&action=yem_preview&nonce=' + encodeURIComponent(YEM_ADMIN.nonce))
			.done(function (res) {
				if (!res || !res.success) return;
				var old = current();
				if (old) old.destroy();
				$slot.html(res.data.html);
				var created = window.ElegantMenus.init($slot[0]);
				if (wasOpen && created[0]) {
					created[0].open();
				}
				if (typeof after === 'function') after();
			})
			.always(function () {
				$('#yem-stage').removeClass('is-loading');
				request = null;
			});
	}

	var $overlay = $('#yem-overlay');
	var dirty = false;

	function overlayOpen() { return !$overlay.prop('hidden'); }

	// Only rebuild the preview while it is visible; otherwise remember to do it on open.
	function schedule() {
		if (silent) return;
		if (!overlayOpen()) { dirty = true; return; }
		window.clearTimeout(timer);
		timer = window.setTimeout(refresh, 280);
	}

	// Preview overlay, opened from the burger button in the settings bar
	function showPreview() {
		$overlay.prop('hidden', false);
		$('html').addClass('yem-overlay-open');
		$('#yem-launch').attr('aria-expanded', 'true');
		window.requestAnimationFrame(function () { $overlay.addClass('is-visible'); });
		var open = function () { var m = current(); if (m && !m.isOpen) window.setTimeout(function () { m.open(); }, 250); };
		if (dirty) { dirty = false; refresh(open); } else { open(); }
		$('#yem-overlay-close').trigger('focus');
	}
	function hidePreview() {
		var m = current();
		if (m && m.isOpen) m.close(true);
		$overlay.removeClass('is-visible');
		$('html').removeClass('yem-overlay-open');
		$('#yem-launch').attr('aria-expanded', 'false');
		window.setTimeout(function () { $overlay.prop('hidden', true); }, 250);
		$('#yem-launch').trigger('focus');
	}
	$('#yem-launch').on('click', function () { if (overlayOpen()) hidePreview(); else showPreview(); });
	$('#yem-overlay-close').on('click', hidePreview);
	// Capture phase: decide before the menu's own Esc handler runs.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape' || !overlayOpen()) return;
		var m = current();
		if (m && m.isOpen) return; // the menu closes first, a second Esc closes the preview
		hidePreview();
	}, true);

	// Tabs
	$box.on('click', '.yem-tabs__tab', function () {
		var tab = $(this).data('tab');
		$box.find('.yem-tabs__tab').removeClass('is-active').attr('aria-selected', 'false');
		$(this).addClass('is-active').attr('aria-selected', 'true');
		$box.find('.yem-tabs__panel').removeClass('is-active').filter('[data-panel="' + tab + '"]').addClass('is-active');
	});

	// Colour pickers
	$box.find('.yem-color').wpColorPicker({
		change: function (event, ui) {
			$(event.target).val(ui.color.toString());
			schedule();
		},
		clear: schedule
	});

	// Range outputs
	$box.on('input', 'input[type="range"]', function () {
		$(this).siblings('output').text(this.value);
	});

	$box.on('change input', ':input[name^="yem["]', function (e) {
		if (e.type === 'input' && this.type !== 'range' && this.type !== 'text' && this.tagName !== 'TEXTAREA') return;
		schedule();
	});

	function setField(key, value) {
		var $f = $box.find('[name="yem[' + key + ']"]').not('[type="hidden"]');
		if (!$f.length) return;
		if ($f.is(':checkbox')) {
			$f.prop('checked', !!parseInt(value, 10));
		} else if ($f.hasClass('yem-color')) {
			$f.wpColorPicker('color', value);
		} else {
			$f.val(value);
			if ($f.is('[type="range"]')) $f.siblings('output').text(value);
		}
	}

	// Quick styles: every visual key gets the style's value or its default.
	$box.on('click', '.yem-quick__item', function () {
		var preset = YEM_ADMIN.presets[$(this).data('preset')];
		if (!preset) return;
		silent = true;
		$.each(YEM_ADMIN.styleKeys, function (i, key) {
			setField(key, Object.prototype.hasOwnProperty.call(preset.values, key) ? preset.values[key] : YEM_ADMIN.defaults[key]);
		});
		silent = false;
		$box.find('.yem-quick__item').removeClass('is-active');
		$(this).addClass('is-active');
		if (typeof widthUnit === 'function') widthUnit();
		refresh();
	});

	// Background image picker
	var frame = null;
	function setImage($wrap, url) {
		$wrap.find('input').val(url).trigger('change');
		$wrap.find('.yem-image__thumb').css('background-image', url ? 'url("' + url + '")' : '');
	}
	$box.on('click', '.yem-image__pick', function () {
		var $wrap = $(this).closest('.yem-image');
		if (!window.wp || !wp.media) return;
		frame = wp.media({ title: YEM_ADMIN.pickImage, button: { text: YEM_ADMIN.useImage }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && (a.sizes['2048x2048'] || a.sizes.full || a.sizes.large) || a).url;
			setImage($wrap, url);
		});
		frame.open();
	});
	$box.on('click', '.yem-image__clear', function () {
		setImage($(this).closest('.yem-image'), '');
	});
	$box.on('change', '.yem-image input', function () {
		$(this).siblings('.yem-image__thumb').css('background-image', this.value ? 'url("' + this.value + '")' : '');
	});

	// Custom SVG icon (flight plane)
	function svgPreview($wrap) {
		var v = $.trim($wrap.find('textarea').val()), $p = $wrap.find('.yem-svg__preview').empty();
		if (/^<svg[\s>]/i.test(v.replace(/^<\?xml[^>]*>\s*/i, ''))) {
			$('<img alt="">').attr('src', 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(v)).appendTo($p);
		}
	}
	$box.on('change', '.yem-svg input[type=file]', function () {
		var file = this.files && this.files[0], $wrap = $(this).closest('.yem-svg'), input = this;
		if (!file) return;
		var reader = new FileReader();
		reader.onload = function () {
			$wrap.find('textarea').val(String(reader.result)).trigger('change');
			input.value = '';
		};
		reader.readAsText(file);
	});
	$box.on('input change', '.yem-svg textarea', function () { svgPreview($(this).closest('.yem-svg')); });
	$box.on('click', '.yem-svg__clear', function () {
		$(this).closest('.yem-svg').find('textarea').val('').trigger('change');
	});

	// Show only the width slider that matches the chosen unit
	function widthUnit() {
		var pct = $box.find('[name="yem[panel_width_unit]"]').val() === '%';
		$box.find('.yem-field[data-key="panel_width"]').toggle(!pct);
		$box.find('.yem-field[data-key="panel_width_pct"]').toggle(pct);
	}
	$box.on('change', '[name="yem[panel_width_unit]"]', widthUnit);
	widthUnit();

	// Fields and tabs with data-show='{"key":["value"]}' follow the value of that key
	function conditions() {
		$box.find('[data-show]').each(function () {
			var rules = $(this).data('show'), ok = true;
			$.each(rules, function (key, values) {
				var $f = $box.find('[name="yem[' + key + ']"]').not('[type="hidden"]');
				var v = $f.is(':checkbox') ? ($f.prop('checked') ? '1' : '0') : String($f.val());
				if ($.inArray(v, $.map(values, String)) < 0) ok = false;
			});
			$(this).toggleClass('yem-cond-hidden', !ok);
		});
		var $active = $box.find('.yem-tabs__tab.is-active');
		if ($active.hasClass('yem-cond-hidden')) $box.find('.yem-tabs__tab[data-tab="general"]').trigger('click');
	}
	$box.on('change', 'select[name^="yem["], input[type="checkbox"][name^="yem["]', conditions);
	conditions();

	// Toolbar
	$('#yem-preview-open').on('click', function () {
		var menu = current();
		if (!menu) return;
		if (menu.isOpen) menu.close(true); else menu.open();
	});

	$('.yem-admin-devices').on('click', 'button', function () {
		$(this).addClass('is-active').siblings().removeClass('is-active');
		$('#yem-stage').attr('data-device', $(this).data('device'));
		var menu = current();
		if (menu && menu.isOpen) window.setTimeout(function () { menu.position(); }, 420);
	});

	// Copy shortcode
	$(document).on('click', '.yem-copy', function () {
		var $b = $(this);
		var text = $b.data('copy');
		var done = function () {
			var old = $b.text();
			$b.text(YEM_ADMIN.copied);
			window.setTimeout(function () { $b.text(old); }, 1400);
		};
		if (navigator.clipboard) {
			navigator.clipboard.writeText(text).then(done);
		} else {
			var $t = $('<textarea>').val(text).appendTo('body').select();
			document.execCommand('copy');
			$t.remove();
			done();
		}
	});
})(jQuery);
