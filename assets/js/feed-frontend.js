/**
 * Feedivo Feed-Frontend — Lightbox und Karussell für eingebettete Feeds, ohne
 * Abhängigkeiten. Eingebunden vom WordPress-Plugin und vom Web-Widget.
 *
 * Die Lightbox öffnet an jedem Element mit [data-feedivo-lightbox] und liest den
 * JSON-Block der Karte (<script type="application/json" class="feedivo-post">);
 * ihr Markup entsteht in JS. Trägt ein Beitrag eine Player-URL (`embed`), wird
 * der iframe erst beim Öffnen eingesetzt.
 *
 * Beschriftungen: deutsche Vorgaben, überschreibbar über
 * window.feedivoFront.i18n.
 */
(function () {
	'use strict';

	if (window.FeedivoFrontend) {
		return;
	}

	function i18n(key, fallback) {
		var table = (window.feedivoFront && window.feedivoFront.i18n) || {};
		return table[key] || fallback;
	}

	var lightbox = null;
	var gallery = { urls: [], index: 0, alt: '' };
	var lastFocus = null;

	// Karussell: Ruhezeit zwischen zwei Schritten, Pause nach einem Eingriff,
	// Toleranz an den Ausrichtpunkten.
	var CAROUSEL_INTERVAL = 4500;
	var CAROUSEL_HOLD = 7000;
	var SNAP_EDGE = 2;

	// Marken-Glyphen als Inline-SVG.
	var PLATFORM_ICONS = {
		instagram: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/></svg>',
		facebook: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/></svg>',
		threads: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M6.321 6.016c-.27-.18-1.166-.802-1.166-.802.756-1.081 1.753-1.502 3.132-1.502.975 0 1.803.327 2.394.948s.928 1.509 1.005 2.644q.492.207.905.484c1.109.745 1.719 1.86 1.719 3.137 0 2.716-2.226 5.075-6.256 5.075C4.594 16 1 13.987 1 7.994 1 2.034 4.482 0 8.044 0 9.69 0 13.55.243 15 5.036l-1.36.353C12.516 1.974 10.163 1.43 8.006 1.43c-3.565 0-5.582 2.171-5.582 6.79 0 4.143 2.254 6.343 5.63 6.343 2.777 0 4.847-1.443 4.847-3.556 0-1.438-1.208-2.127-1.27-2.127-.236 1.234-.868 3.31-3.644 3.31-1.618 0-3.013-1.118-3.013-2.582 0-2.09 1.984-2.847 3.55-2.847.586 0 1.294.04 1.663.114 0-.637-.54-1.728-1.9-1.728-1.25 0-1.566.405-1.967.868ZM8.716 8.19c-2.04 0-2.304.87-2.304 1.416 0 .878 1.043 1.168 1.6 1.168 1.02 0 2.067-.282 2.232-2.423a6.2 6.2 0 0 0-1.528-.161"/></svg>',
		pinterest: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0a8 8 0 0 0-2.915 15.452c-.07-.633-.134-1.606.027-2.297.146-.625.938-3.977.938-3.977s-.239-.479-.239-1.187c0-1.113.645-1.943 1.448-1.943.682 0 1.012.512 1.012 1.127 0 .686-.437 1.712-.663 2.663-.188.796.4 1.446 1.185 1.446 1.422 0 2.515-1.5 2.515-3.664 0-1.915-1.377-3.254-3.342-3.254-2.276 0-3.612 1.707-3.612 3.471 0 .688.265 1.425.595 1.826a.24.24 0 0 1 .056.23c-.061.252-.196.796-.222.907-.035.146-.116.177-.268.107-1-.465-1.624-1.926-1.624-3.1 0-2.523 1.834-4.84 5.286-4.84 2.775 0 4.932 1.977 4.932 4.62 0 2.757-1.739 4.976-4.151 4.976-.811 0-1.573-.421-1.834-.919l-.498 1.902c-.181.695-.669 1.566-.995 2.097A8 8 0 1 0 8 0"/></svg>',
		youtube: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.01 2.01 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.01 2.01 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31 31 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.01 2.01 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A100 100 0 0 1 7.858 2zM6.4 5.209v4.818l4.157-2.408z"/></svg>'
	};

	function platformLabel(platform) {
		if (platform === 'youtube') {
			return 'YouTube'; // Markenschreibweise
		}
		return platform ? platform.charAt(0).toUpperCase() + platform.slice(1) : '';
	}

	// Liest den JSON-Block einer Karte; in Listenzeilen über .post-row.
	function cardPayload(card) {
		var el = card.querySelector('script.feedivo-post');
		if (!el && card.closest) {
			var row = card.closest('.post-row');
			el = row ? row.querySelector('script.feedivo-post') : null;
		}
		try {
			return JSON.parse(el ? el.textContent : '{}') || {};
		} catch (e) {
			return {};
		}
	}

	function buildLightbox() {
		if (lightbox) {
			return lightbox;
		}

		lightbox = document.createElement('div');
		lightbox.className = 'feedivo-lightbox';
		lightbox.hidden = true;
		lightbox.innerHTML =
			'<div class="feedivo-lightbox-inner" role="dialog" aria-modal="true">' +
			'<button type="button" class="feedivo-lightbox-close" aria-label="' + i18n('close', 'Schließen') + '">&times;</button>' +
			'<div class="feedivo-lightbox-media">' +
			'<button type="button" class="feedivo-lightbox-nav feedivo-lightbox-prev" aria-label="' + i18n('prev', 'Vorheriges Bild') + '" hidden>&#8249;</button>' +
			'<img src="" alt="">' +
			'<video class="feedivo-lightbox-video" controls playsinline preload="metadata" hidden></video>' +
			'<div class="feedivo-lightbox-embed" hidden></div>' +
			'<a class="feedivo-lightbox-play" href="#" target="_blank" rel="noopener noreferrer" aria-hidden="true" hidden>&#9658;</a>' +
			'<button type="button" class="feedivo-lightbox-nav feedivo-lightbox-next" aria-label="' + i18n('next', 'Nächstes Bild') + '" hidden>&#8250;</button>' +
			'<span class="feedivo-lightbox-count" hidden></span>' +
			'</div>' +
			'<div class="feedivo-lightbox-details"><div class="feedivo-lightbox-details-inner">' +
			'<span class="feedivo-lightbox-badge" hidden></span>' +
			'<p class="feedivo-lightbox-caption"></p>' +
			'<div class="feedivo-lightbox-date"></div>' +
			'<a class="feedivo-lightbox-link" href="#" target="_blank" rel="noopener noreferrer" hidden></a>' +
			'</div></div></div>';

		lightbox.addEventListener('click', function (event) {
			if (event.target === lightbox || event.target.classList.contains('feedivo-lightbox-close')) {
				closeLightbox();
			}
			if (event.target.classList.contains('feedivo-lightbox-prev')) {
				stepGallery(-1);
			}
			if (event.target.classList.contains('feedivo-lightbox-next')) {
				stepGallery(1);
			}
		});
		document.addEventListener('keydown', function (event) {
			if (lightbox.hidden) {
				return;
			}
			if (event.key === 'Escape') {
				closeLightbox();
			}
			if (event.key === 'ArrowLeft') {
				stepGallery(-1);
			}
			if (event.key === 'ArrowRight') {
				stepGallery(1);
			}
		});

		document.body.appendChild(lightbox);
		return lightbox;
	}

	function stepGallery(direction) {
		if (gallery.urls.length < 2) {
			return;
		}
		gallery.index = (gallery.index + direction + gallery.urls.length) % gallery.urls.length;
		renderGallery();
	}

	function renderGallery() {
		var img = lightbox.querySelector('img');
		var count = lightbox.querySelector('.feedivo-lightbox-count');
		img.src = gallery.urls[gallery.index] || '';
		// Alt-Text des Bildes, bei Karussells mit Position.
		var alt = gallery.alt || i18n('post', 'Beitrag');
		img.alt = gallery.urls.length > 1
			? alt + ' — ' + i18n('image', 'Bild') + ' ' + (gallery.index + 1)
				+ ' ' + i18n('of', 'von') + ' ' + gallery.urls.length
			: alt;
		count.textContent = (gallery.index + 1) + ' / ' + gallery.urls.length;
	}

	function openLightbox(card) {
		var box = buildLightbox();
		var badge = box.querySelector('.feedivo-lightbox-badge');
		var caption = box.querySelector('.feedivo-lightbox-caption');
		var date = box.querySelector('.feedivo-lightbox-date');
		var link = box.querySelector('.feedivo-lightbox-link');
		var play = box.querySelector('.feedivo-lightbox-play');

		var d = cardPayload(card);
		var platform = d.platform || '';
		var permalink = d.permalink || '';
		var isVideo = d.type === 'video';
		var label = platformLabel(platform);

		// Karussell-Beiträge führen alle Bild-URLs, alle anderen genau eine.
		gallery.urls = Array.isArray(d.gallery) ? d.gallery.slice() : [];
		gallery.index = 0;
		gallery.alt = d.alt || '';
		if (!gallery.urls.length) {
			gallery.urls = [d.media || ''];
		}

		var multiple = gallery.urls.length > 1;
		box.querySelector('.feedivo-lightbox-prev').hidden = !multiple;
		box.querySelector('.feedivo-lightbox-next').hidden = !multiple;
		box.querySelector('.feedivo-lightbox-count').hidden = !multiple;
		renderGallery();

		if (platform && PLATFORM_ICONS[platform]) {
			badge.className = 'feedivo-lightbox-badge badge-platform-' + platform;
			badge.innerHTML = PLATFORM_ICONS[platform] + '<span>' + label + '</span>';
			badge.hidden = false;
		} else {
			badge.className = 'feedivo-lightbox-badge';
			badge.hidden = true;
		}

		caption.textContent = d.caption || '';
		date.textContent = d.date || '';

		// Player-URL wird als iframe eingesetzt, eigene Videodateien laufen
		// inline, sonst bleibt es beim Vorschaubild mit Link auf das Original.
		var video = box.querySelector('.feedivo-lightbox-video');
		var embedBox = box.querySelector('.feedivo-lightbox-embed');
		var img = box.querySelector('img');
		var videoUrl = d.video || '';
		var embedUrl = d.embed || '';
		embedBox.hidden = true;
		embedBox.innerHTML = '';
		if (embedUrl) {
			img.hidden = true;
			play.hidden = true;
			video.hidden = true;
			video.removeAttribute('src');
			box.querySelector('.feedivo-lightbox-prev').hidden = true;
			box.querySelector('.feedivo-lightbox-next').hidden = true;
			box.querySelector('.feedivo-lightbox-count').hidden = true;
			var frame = document.createElement('iframe');
			frame.src = embedUrl + (embedUrl.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1&rel=0';
			frame.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture');
			frame.setAttribute('allowfullscreen', '');
			frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
			frame.title = label ? label + '-Video' : 'Video';
			embedBox.appendChild(frame);
			embedBox.hidden = false;
		} else if (isVideo && videoUrl) {
			img.hidden = true;
			play.hidden = true;
			box.querySelector('.feedivo-lightbox-prev').hidden = true;
			box.querySelector('.feedivo-lightbox-next').hidden = true;
			box.querySelector('.feedivo-lightbox-count').hidden = true;
			video.src = videoUrl;
			video.poster = d.media || '';
			video.hidden = false;
			// Wiedergabe startet mit dem Öffnen; blockt der Browser, bleiben die Controls.
			var playing = video.play();
			if (playing && playing.catch) { playing.catch(function () {}); }
		} else {
			video.hidden = true;
			video.removeAttribute('src');
			img.hidden = false;
			if (isVideo && permalink) {
				play.href = permalink;
				play.hidden = false;
			} else {
				play.hidden = true;
			}
		}

		if (permalink) {
			link.href = permalink;
			link.textContent = label
				? i18n('viewOn', 'Auf %s ansehen').replace('%s', label)
				: i18n('viewOriginal', 'Original ansehen');
			link.hidden = false;
		} else {
			link.hidden = true;
		}

		lastFocus = document.activeElement;
		document.body.classList.add('feedivo-lightbox-open');
		box.hidden = false;
		var closeBtn = box.querySelector('.feedivo-lightbox-close');
		if (closeBtn) { closeBtn.focus(); }
	}

	function closeLightbox() {
		if (lightbox) {
			lightbox.hidden = true;
			var v = lightbox.querySelector('.feedivo-lightbox-video');
			if (v) { v.pause(); v.removeAttribute('src'); v.load(); }
			// Entfernen des iframes hält den Player an.
			var e = lightbox.querySelector('.feedivo-lightbox-embed');
			if (e) { e.hidden = true; e.innerHTML = ''; }
		}
		document.body.classList.remove('feedivo-lightbox-open');
		if (lastFocus && typeof lastFocus.focus === 'function') { lastFocus.focus(); }
		lastFocus = null;
	}

	// Masonry-Versatz: jede Kachel spannt so viele 1px-Zeilen, wie sie hoch ist.
	function initMasonry(root) {
		var scope = root || document;
		var grids = scope.querySelectorAll('.feed-layout--masonry');
		Array.prototype.forEach.call(grids, function (grid) {
			grid.classList.add('is-masonry');

			function relayout() {
				// Der Zeilenabstand steckt im Span, row-gap ist 0.
				var gap = parseFloat(getComputedStyle(grid).columnGap) || 0;
				Array.prototype.forEach.call(grid.querySelectorAll('.post-card'), function (card) {
					var h = card.getBoundingClientRect().height;
					card.style.gridRowEnd = 'span ' + Math.ceil(h + gap);
				});
			}

			// Neu rechnen, sobald Bilder geladen sind oder die Breite wechselt.
			var pending = null;
			function schedule() {
				if (pending) { return; }
				pending = requestAnimationFrame(function () { pending = null; relayout(); });
			}

			if (!grid.getAttribute('data-masonry-on')) {
				grid.setAttribute('data-masonry-on', '1');
				if (typeof ResizeObserver === 'function') {
					grid._feedivoMasonryRO = new ResizeObserver(schedule);
					grid._feedivoMasonryRO.observe(grid);
				} else {
					window.addEventListener('resize', schedule);
				}
			}

			// Bei jedem Aufruf auch die seit dem letzten Lauf hinzugekommenen
			// Kacheln beobachten; ihr Bild fehlt beim Anhängen noch.
			var ro = grid._feedivoMasonryRO;
			if (ro) {
				Array.prototype.forEach.call(grid.querySelectorAll('.post-card'), function (card) {
					ro.observe(card);
				});
			}
			Array.prototype.forEach.call(grid.querySelectorAll('img'), function (img) {
				if (img.complete || img.getAttribute('data-masonry-img')) { return; }
				img.setAttribute('data-masonry-img', '1');
				img.addEventListener('load', schedule);
				img.addEventListener('error', schedule);
			});

			relayout();
		});
	}

	// Karussell: Pfeile und Automatik.
	function initCarousels(root) {
		var scope = root || document;
		var tracks = scope.querySelectorAll('.feed-layout--carousel');
		Array.prototype.forEach.call(tracks, function (track) {
			if (track.getAttribute('data-carousel-on') || !track.parentNode) {
				return;
			}
			track.setAttribute('data-carousel-on', '1');

			// Hülle um den Track als Bezugselement der Pfeile.
			var wrap = document.createElement('div');
			wrap.className = 'feed-carousel';
			track.parentNode.insertBefore(wrap, track);
			wrap.appendChild(track);

			var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var behavior = reduce ? 'auto' : 'smooth';
			var direction = 1;
			var lastFrom = -1;
			var positions = null, counted = -1, measured = -1;

			// Ausrichtpunkte des Tracks als absolute scrollLeft-Werte; ein
			// Schritt fährt immer einen davon an. Zwischengespeichert, solange
			// Kachelzahl und Trackbreite gleich bleiben.
			function snapPositions() {
				var cards = track.querySelectorAll('.post-card');
				if (positions && cards.length === counted && track.scrollWidth === measured) {
					return positions;
				}
				counted = cards.length;
				measured = track.scrollWidth;
				var base = track.getBoundingClientRect().left;
				var pos = track.scrollLeft;
				var max = Math.max(0, track.scrollWidth - track.clientWidth);
				var list = [];
				Array.prototype.forEach.call(cards, function (card) {
					var left = Math.round(Math.min(max, Math.max(0, pos + card.getBoundingClientRect().left - base)));
					if (!list.length || left - list[list.length - 1] > SNAP_EDGE) {
						list.push(left);
					}
				});
				positions = list;
				return list;
			}

			function snapTarget(dir) {
				var list = snapPositions();
				var pos = track.scrollLeft;
				for (var i = 0; i < list.length; i++) {
					var left = dir > 0 ? list[i] : list[list.length - 1 - i];
					if (dir > 0 ? left > pos + SNAP_EDGE : left < pos - SNAP_EDGE) {
						return left;
					}
				}
				return null;
			}

			function step(dir) {
				var target = snapTarget(dir);
				if (target !== null) {
					track.scrollTo({ left: target, behavior: behavior });
				}
				return target;
			}

			var prev = document.createElement('button');
			prev.type = 'button';
			prev.className = 'feed-carousel-arrow feed-carousel-prev';
			prev.setAttribute('aria-label', i18n('prev', 'Zurück'));
			prev.innerHTML = '‹';
			var next = document.createElement('button');
			next.type = 'button';
			next.className = 'feed-carousel-arrow feed-carousel-next';
			next.setAttribute('aria-label', i18n('next', 'Weiter'));
			next.innerHTML = '›';
			wrap.appendChild(prev);
			wrap.appendChild(next);

			function overflowing() { return track.scrollWidth > track.clientWidth + SNAP_EDGE; }

			function updateArrows() {
				var on = overflowing();
				prev.hidden = next.hidden = !on;
				prev.disabled = !on || snapTarget(-1) === null;
				next.disabled = !on || snapTarget(1) === null;
			}

			// Auf einen Frame zusammengefasst: `scroll` feuert während einer
			// weichen Bewegung fortlaufend, und die Pfeilprüfung liest Layout.
			var queued = false;
			function queueArrows() {
				if (queued) { return; }
				queued = true;
				requestAnimationFrame(function () { queued = false; updateArrows(); });
			}
			function remeasure() { positions = null; queueArrows(); }

			track.addEventListener('scroll', queueArrows, { passive: true });

			var ro = null, io = null;
			if (typeof ResizeObserver === 'function') {
				ro = new ResizeObserver(remeasure);
				ro.observe(track);
			} else {
				window.addEventListener('resize', remeasure);
			}
			// Bilder ohne reservierte Maße ändern die Trackbreite beim Laden.
			Array.prototype.forEach.call(track.querySelectorAll('img'), function (img) {
				if (!img.complete) { img.addEventListener('load', remeasure); }
			});
			updateArrows();

			// Automatik als Kette aus Zeitgebern; beim Fortsetzen beginnt die
			// Ruhezeit neu.
			var timer = null;
			var hovering = false;
			var holdUntil = 0;
			var onScreen = true;

			function hold() { holdUntil = Date.now() + CAROUSEL_HOLD; }
			function stop() { clearTimeout(timer); timer = null; }

			function blocked() {
				return hovering
					|| !onScreen
					|| document.hidden
					|| Date.now() < holdUntil
					|| document.body.classList.contains('feedivo-lightbox-open')
					|| keyboardFocusInside()
					|| !overflowing();
			}

			// Nur Tastaturfokus hält die Automatik an, kein Mausklick.
			function keyboardFocusInside() {
				try {
					return !!wrap.querySelector(':focus-visible');
				} catch (e) {
					return false;
				}
			}

			// Am Ende kehrt die Richtung um, statt zurückzulaufen; ebenso, wenn
			// der vorige Schritt nichts bewegt hat.
			function advance() {
				var from = track.scrollLeft;
				if (Math.abs(from - lastFrom) <= SNAP_EDGE) { direction = -direction; }
				lastFrom = from;
				if (step(direction) === null) {
					direction = -direction;
					step(direction);
				}
			}

			function run() {
				timer = null;
				// Karussell aus dem DOM entfernt: Kette beenden, Beobachter lösen.
				if (!document.body.contains(track)) {
					if (ro) { ro.disconnect(); }
					if (io) { io.disconnect(); }
					return;
				}
				if (!blocked()) { advance(); }
				timer = setTimeout(run, CAROUSEL_INTERVAL);
			}

			var autoplay = !reduce && track.getAttribute('data-feed-autoplay') !== 'off';
			function resume() { if (autoplay && timer === null) { timer = setTimeout(run, CAROUSEL_INTERVAL); } }

			prev.addEventListener('click', function () { step(-1); hold(); });
			next.addEventListener('click', function () { step(1); hold(); });

			// Zeigerereignisse statt mouseenter, damit eine Berührung die
			// Automatik nicht dauerhaft anhält.
			wrap.addEventListener('pointerenter', function (event) {
				if (event.pointerType === 'mouse') { hovering = true; stop(); }
			});
			wrap.addEventListener('pointerleave', function (event) {
				if (event.pointerType === 'mouse') { hovering = false; resume(); }
			});
			// Wischen, Ziehen und waagerechtes Rollen halten an, senkrechtes nicht.
			track.addEventListener('pointerdown', hold);
			track.addEventListener('touchstart', hold, { passive: true });
			track.addEventListener('keydown', hold);
			track.addEventListener('wheel', function (event) {
				if (Math.abs(event.deltaX) > Math.abs(event.deltaY)) { hold(); }
			}, { passive: true });

			if (autoplay) {
				if (typeof IntersectionObserver === 'function') {
					io = new IntersectionObserver(function (entries) {
						onScreen = entries[entries.length - 1].isIntersecting;
					});
					io.observe(track);
				}
				timer = setTimeout(run, CAROUSEL_INTERVAL);
			}
		});
	}

	document.addEventListener('click', function (event) {
		// Vorschaltbild eines eingebetteten Players: der Klick tauscht den Link
		// gegen den iframe. Ohne JS öffnet der Link das Original.
		var facade = event.target.closest && event.target.closest('[data-feedivo-embed]');
		if (facade) {
			event.preventDefault();
			var url = facade.getAttribute('data-feedivo-embed') || '';
			var wrap = document.createElement('div');
			wrap.className = 'feedivo-single-embed';
			var frame = document.createElement('iframe');
			frame.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1&rel=0';
			frame.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture');
			frame.setAttribute('allowfullscreen', '');
			frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
			frame.title = facade.getAttribute('data-feedivo-embed-title') || i18n('play', 'Video abspielen');
			wrap.appendChild(frame);
			facade.parentNode.replaceChild(wrap, facade);
			return;
		}

		var card = event.target.closest && event.target.closest('[data-feedivo-lightbox]');
		if (card) {
			event.preventDefault();
			openLightbox(card);
		}
	});

	function initAll(root) {
		initCarousels(root);
		initMasonry(root);
	}

	if (document.readyState !== 'loading') {
		initAll(document);
	} else {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	}

	window.FeedivoFrontend = {
		initCarousels: initCarousels,
		initMasonry: initMasonry,
		init: initAll,
		openLightbox: openLightbox,
		cardPayload: cardPayload
	};
})();
