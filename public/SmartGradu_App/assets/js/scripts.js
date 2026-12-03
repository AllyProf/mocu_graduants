(function ($) {
	'use strict';

	function hideMocuPreloader() {
		var $pre = $('.preloader');
		if (!$pre.length || $pre.data('hiding')) {
			return;
		}
		$pre.data('hiding', true);
		$('.status').fadeOut();
		$pre.delay(350).fadeOut('slow');
	}

	$(window).on('load', hideMocuPreloader);
	$(function () {
		if (document.readyState === 'complete') {
			hideMocuPreloader();
		}
		setTimeout(hideMocuPreloader, 2500);

		$(document).on('click', '[data-sg-back]', function (e) {
			var referrer = document.referrer || '';
			var sameOrigin = false;
			try {
				sameOrigin = referrer && new URL(referrer).origin === window.location.origin;
			} catch (err) {
				sameOrigin = false;
			}
			if (sameOrigin && window.history.length > 1) {
				e.preventDefault();
				window.history.back();
			}
		});

		/*
		 * Hide bottom tab bar while typing.
		 * Flutter/Android WebViews often resize the WebView with the keyboard, so
		 * visualViewport inset stays ~0 — focus is the reliable signal.
		 */
		(function bindKeyboardOpen() {
			function isEditable(el) {
				if (!el || el === document.body || el === document.documentElement) {
					return false;
				}
				var tag = (el.tagName || '').toLowerCase();
				if (tag === 'textarea') {
					return true;
				}
				if (tag === 'input') {
					var type = (el.getAttribute('type') || 'text').toLowerCase();
					return type !== 'button' && type !== 'submit' && type !== 'checkbox' &&
						type !== 'radio' && type !== 'file' && type !== 'hidden' &&
						type !== 'reset' && type !== 'image' && type !== 'range' &&
						type !== 'color';
				}
				return !!el.isContentEditable;
			}

			function sync() {
				document.body.classList.toggle('sg-keyboard-open', isEditable(document.activeElement));
			}

			document.addEventListener('focusin', sync, true);
			document.addEventListener('focusout', function () {
				setTimeout(sync, 50);
			}, true);
			sync();
		})();
	});
})(jQuery);
