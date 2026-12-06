/* Elegant Menus – admin screen */
(function ($) {
	'use strict';

	var $box = $('#yem_settings');
	var $slot = $('#yem-stage-slot');
	var timer = null;
	var request = null;
	var silent = false;

	function current() {
		var root = $slot.find('.yem')[0];
		return root && root.yem ? root.yem : null;
	}

	function refresh() {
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
			})
			.always(function () {
				$('#yem-stage').removeClass('is-loading');
				request = null;
			});
	}

	function schedule() {
		if (silent) return;
		window.clearTimeout(timer);
		timer = window.setTimeout(refresh, 280);
	}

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

	// Quick styles
	$box.on('click', '.yem-quick__item', function () {
		var preset = YEM_ADMIN.presets[$(this).data('preset')];
		if (!preset) return;
		silent = true;
		$.each(preset.values, function (key, value) {
			var $f = $box.find('[name="yem[' + key + ']"]').not('[type="hidden"]');
			if (!$f.length) return;
			if ($f.is(':checkbox')) {
				$f.prop('checked', !!value);
			} else if ($f.hasClass('yem-color')) {
				$f.wpColorPicker('color', value);
			} else {
				$f.val(value);
				if ($f.is('[type="range"]')) $f.siblings('output').text(value);
			}
		});
		silent = false;
		$box.find('.yem-quick__item').removeClass('is-active');
		$(this).addClass('is-active');
		refresh();
	});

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
