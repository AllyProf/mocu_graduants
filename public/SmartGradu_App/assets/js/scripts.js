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

		/* Hide bottom tab bar while the soft keyboard is open (Android WebView). */
		(function bindKeyboardOpen() {
			var threshold = 120;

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
						type !== 'reset' && type !== 'image';
				}
				return !!el.isContentEditable;
			}

			function keyboardInset() {
				if (!window.visualViewport) {
					return 0;
				}
				var vv = window.visualViewport;
				return Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
			}

			function sync() {
				var typing = isEditable(document.activeElement);
				var open = typing && keyboardInset() > threshold;
				/* Fallback: focused field + no visualViewport support */
				if (typing && !window.visualViewport) {
					open = true;
				}
				document.body.classList.toggle('sg-keyboard-open', open);
			}

			document.addEventListener('focusin', sync);
			document.addEventListener('focusout', function () {
				setTimeout(sync, 80);
			});
			window.addEventListener('resize', sync);
			if (window.visualViewport) {
				window.visualViewport.addEventListener('resize', sync);
				window.visualViewport.addEventListener('scroll', sync);
			}
			sync();
		})();
	});
})(jQuery);
