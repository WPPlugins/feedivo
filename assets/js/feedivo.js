/* Feedivo — plugin-specific frontend glue: the AJAX "load more" button.
   Lightbox + carousel live in the shared feed-frontend.js (copied verbatim
   from Feedivo at build time, enqueued as a dependency of this script). */
(function () {
	'use strict';

	var settings = window.feedivoFront || { ajaxUrl: '', nonce: '', i18n: {} };

	/* Self-heal against "remove unused CSS" optimizers: rules for states the
	   scanner never rendered look unused and get stripped from the generated
	   stylesheet. Two probes, because the damage comes in two kinds — one
	   sentinel would miss the other:

	   - the lightbox only exists after a click, so its rules get dropped;
	   - container queries get rewritten. Observed in the wild: `max-width`
	     blocks emptied while their wrapper stayed, and the `min-width`
	     wrapper removed outright, which leaves the tablet rule applying at
	     every width and silently costs every carousel one column.

	   When either probe fails the stylesheets are re-added at runtime — links
	   injected by JS are invisible to server-side HTML optimizers. */

	// The lightbox is a fixed-position overlay.
	function lightboxIntact() {
		var probe = document.createElement('div');
		probe.className = 'feedivo-lightbox';
		// Inline !important beats the stylesheet's `display: flex !important`,
		// so an intact page never flashes the full-screen overlay.
		probe.style.setProperty('display', 'none', 'important');
		document.body.appendChild(probe);
		var intact = window.getComputedStyle(probe).position === 'fixed';
		document.body.removeChild(probe);
		return intact;
	}

	/* Below 540px of container width a carousel shows exactly one tile, so the
	   tile is as wide as its track — whatever the column count and gap. Every
	   competing formula in the stylesheet yields a far smaller tile, so a
	   mangled container query shows up as a width that is not the full track.
	   Measured from the rendered box, not from flexBasis: browsers disagree on
	   whether they resolve a percentage in the computed value. */
	function layoutIntact() {
		var width = 300;
		var host = document.createElement('div');
		host.className = 'feed-embed';
		host.setAttribute('aria-hidden', 'true');
		host.style.cssText = 'position:absolute!important;left:-9999px!important;top:0!important;'
			+ 'width:' + width + 'px!important;pointer-events:none!important;';

		var track = document.createElement('div');
		track.className = 'feed-layout feed-layout--carousel feed-variant--tiles';
		track.style.setProperty('--feed-cols', '4');
		var card = document.createElement('div');
		card.className = 'post-card';
		track.appendChild(card);
		host.appendChild(track);
		document.body.appendChild(host);

		// Without any of our CSS a plain div fills its parent and would pass on
		// width alone — so the track has to be a flex container as well.
		var isFlex = window.getComputedStyle(track).display === 'flex';
		var intact = isFlex && Math.abs(card.getBoundingClientRect().width - width) < 2;
		document.body.removeChild(host);
		return intact;
	}

	function ensureStyles() {
		var urls = settings.cssUrls || [];
		if (!urls.length || !document.querySelector('.feed-embed, .feedivo-feed')) {
			return;
		}

		if (lightboxIntact() && layoutIntact()) {
			return;
		}

		urls.forEach(function (href, index) {
			var id = 'feedivo-css-fallback-' + index;
			if (document.getElementById(id)) {
				return;
			}
			var link = document.createElement('link');
			link.id = id;
			link.rel = 'stylesheet';
			link.href = href;
			document.head.appendChild(link);
		});
	}

	// Probe only after `load`: asynchronously loaded CSS has been applied by
	// then — probing earlier would re-add styles a deferred stylesheet was
	// about to bring anyway.
	if (document.readyState === 'complete') {
		ensureStyles();
	} else {
		window.addEventListener('load', ensureStyles);
	}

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
