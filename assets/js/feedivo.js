/* Feedivo — plugin-specific frontend glue: the AJAX "load more" button.
   Lightbox + carousel live in the shared feed-frontend.js (copied verbatim
   from Feedivo at build time, enqueued as a dependency of this script). */
(function () {
	'use strict';

	var settings = window.feedivoFront || { ajaxUrl: '', nonce: '', i18n: {} };

	function loadMore(button) {
		var wrap = button.closest('.feedivo-feed');
		if (!wrap) {
			return;
		}

		var page = parseInt(wrap.getAttribute('data-feedivo-page') || '1', 10) + 1;
		var label = button.textContent;

		button.disabled = true;
		button.textContent = settings.i18n.loading || 'Loading…';

		var body = new FormData();
		body.append('action', 'feedivo_load_more');
		body.append('nonce', settings.nonce);
		body.append('term', wrap.getAttribute('data-feedivo-term') || '0');
		body.append('page', String(page));
		body.append('overrides', wrap.getAttribute('data-feedivo-overrides') || '{}');

		fetch(settings.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (result) {
				if (!result || !result.success) {
					// A cached page can outlive the nonce — reload once to refresh it.
					if (result && result.data && result.data.code === 'nonce_expired' && !sessionStorage.getItem('feedivoReloaded')) {
						sessionStorage.setItem('feedivoReloaded', '1');
						window.location.reload();
						return;
					}
					button.disabled = false;
					button.textContent = label;
					return;
				}

				sessionStorage.removeItem('feedivoReloaded');
				wrap.querySelector('.feedivo-items').insertAdjacentHTML('beforeend', result.data.html || '');
				wrap.setAttribute('data-feedivo-page', String(page));

				// New tiles need their masonry row span, otherwise they all
				// stack onto row 1.
				if (window.FeedivoFrontend && window.FeedivoFrontend.initMasonry) {
					window.FeedivoFrontend.initMasonry(wrap);
				}

				if (result.data.has_more) {
					button.disabled = false;
					button.textContent = label;
				} else {
					// Remove the whole wrap (like the web widget) — an empty
					// wrap would keep its top margin.
					var wrapEl = button.closest('.feed-loadmore-wrap') || button;
					wrapEl.parentNode.removeChild(wrapEl);
				}
			})
			.catch(function () {
				button.disabled = false;
				button.textContent = label;
			});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('.feed-loadmore');
		if (button && button.closest('.feedivo-feed')) {
			event.preventDefault();
			loadMore(button);
		}
	});
})();
