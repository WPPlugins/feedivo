/* Editor UI for the "Feedivo Feed" block. The preview is rendered by the server
   through the same renderer as the frontend, so the editor shows the markup a
   visitor gets. */
(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var el = wp.element.createElement;
	var useRef = wp.element.useRef;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var data = window.feedivoBlock || {};
	var feeds = Array.isArray(data.feeds) ? data.feeds : [];

	function feedOptions() {
		var list = [{ value: '', label: __('— Select a feed —', 'feedivo') }];
		feeds.forEach(function (feed) {
			list.push({ value: feed.uuid, label: feed.name });
		});
		return list;
	}

	function isKnown(uuid) {
		return feeds.some(function (feed) {
			return feed.uuid === uuid;
		});
	}

	/* The markup already carries the carousel chrome; the frontend script wires
	   it up and computes the masonry spans. The editor renders inside an iframe,
	   so that script has to run in the iframe's own document to measure
	   elements correctly. */
	function enhance(node) {
		if (!node) {
			return;
		}
		var doc = node.ownerDocument;
		var view = doc && doc.defaultView;
		if (!view) {
			return;
		}

		// No motion in the editor: the preview shows the layout, not the animation.
		Array.prototype.forEach.call(node.querySelectorAll('.feed-layout'), function (layout) {
			layout.setAttribute('data-feed-autoplay', 'off');
		});

		if (view.FeedivoFrontend) {
			view.FeedivoFrontend.initMasonry(node);
			view.FeedivoFrontend.initCarousels(node);
			return;
		}

		if (!data.frontendScript) {
			return;
		}

		var pending = doc.getElementById('feedivo-preview-script');
		if (pending) {
			pending.addEventListener('load', function () {
				enhance(node);
			});
			return;
		}

		var script = doc.createElement('script');
		script.id = 'feedivo-preview-script';
		script.src = data.frontendScript;
		script.onload = function () {
			enhance(node);
		};
		(doc.head || doc.body).appendChild(script);
	}

	function Edit(props) {
		var uuid = props.attributes.feedUuid || '';
		var ref = useRef(null);
		var blockProps = wp.blockEditor.useBlockProps({ ref: ref });

		useEffect(function () {
			var node = ref.current;
			if (!node || !window.MutationObserver) {
				return undefined;
			}
			// The rendered markup arrives asynchronously and changes with every
			// re-render. Disconnecting while enhancing keeps a future DOM edit
			// in there from triggering the observer again.
			var observer = new window.MutationObserver(function () {
				observer.disconnect();
				enhance(node);
				observer.observe(node, { childList: true, subtree: true });
			});
			enhance(node);
			observer.observe(node, { childList: true, subtree: true });

			return function () {
				observer.disconnect();
			};
		}, [uuid]);

		var selector = el(components.SelectControl, {
			label: __('Feed', 'feedivo'),
			value: uuid,
			options: feedOptions(),
			onChange: function (value) {
				props.setAttributes({ feedUuid: value });
			},
			help: __('Appearance (style, columns, captions, …) is configured per feed in Feedivo.', 'feedivo'),
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true
		});

		var inspector = el(
			wp.blockEditor.InspectorControls,
			null,
			el(components.PanelBody, { title: __('Feed', 'feedivo') }, selector)
		);

		if (!feeds.length) {
			return el(
				'div',
				blockProps,
				el(
					components.Placeholder,
					{
						icon: 'format-gallery',
						label: __('Feedivo Feed', 'feedivo'),
						instructions: __('No feeds available yet. They show up here once this site is connected in the Feedivo settings and the first sync has run.', 'feedivo')
					},
					data.settingsUrl
						? el(
								components.Button,
								{ variant: 'primary', href: data.settingsUrl },
								__('Open Feedivo settings', 'feedivo')
						  )
						: null
				)
			);
		}

		var missing = '' !== uuid && !isKnown(uuid);

		if ('' === uuid || missing) {
			return el(
				'div',
				blockProps,
				inspector,
				el(
					components.Placeholder,
					{
						icon: 'format-gallery',
						label: __('Feedivo Feed', 'feedivo'),
						instructions: missing
							? __('This feed is not available on this site. It may have been removed in Feedivo, or the sync has not run yet.', 'feedivo')
							: __('Choose the feed you want to show.', 'feedivo')
					},
					selector
				)
			);
		}

		if (!ServerSideRender) {
			return el('div', blockProps, inspector, el(components.Spinner, null));
		}

		return el(
			'div',
			blockProps,
			inspector,
			// Disabled keeps clicks inside the preview from opening the lightbox.
			el(
				components.Disabled,
				null,
				el(ServerSideRender, {
					block: 'feedivo/feed',
					attributes: { feedUuid: uuid }
				})
			)
		);
	}

	wp.blocks.registerBlockType('feedivo/feed', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp);
