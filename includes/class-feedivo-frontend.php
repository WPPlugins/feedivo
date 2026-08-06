<?php
/**
 * Frontend glue: asset registration/enqueueing and the singular view of a
 * synced post (via `the_content` — theme-safe, no template override).
 *
 * @package Feedivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Feedivo_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'singular_content' ) );

		// Keep optimization plugins away from the shared stylesheet: the
		// lightbox markup only exists after a click, so "remove unused CSS"
		// features strip its rules. Optimizers that ignore all of this are
		// caught by the runtime fallback in feedivo.js.
		add_filter( 'style_loader_tag', array( __CLASS__, 'guard_style_tag' ), 10, 2 );
		add_filter( 'rocket_exclude_css', array( __CLASS__, 'exclude_css_wp_rocket' ) );
		add_filter( 'autoptimize_filter_css_exclude', array( __CLASS__, 'exclude_css_autoptimize' ) );

		// Elementor preview renders via AJAX and bypasses the late enqueue.
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function register_assets() {
		if ( wp_style_is( 'feedivo', 'registered' ) ) {
			return;
		}
		// feed-layouts.css + feed-frontend.js are copied verbatim from Feedivo
		// at build time — the shared presentation layer, no remote load.
		wp_register_style( 'feedivo-layouts', FEEDIVO_PLUGIN_URL . 'assets/css/feed-layouts.css', array(), FEEDIVO_VERSION );
		wp_register_style( 'feedivo', FEEDIVO_PLUGIN_URL . 'assets/css/feedivo.css', array( 'feedivo-layouts' ), FEEDIVO_VERSION );
		wp_register_script( 'feedivo-frontend', FEEDIVO_PLUGIN_URL . 'assets/js/feed-frontend.js', array(), FEEDIVO_VERSION, true );
		wp_register_script( 'feedivo', FEEDIVO_PLUGIN_URL . 'assets/js/feedivo.js', array( 'feedivo-frontend' ), FEEDIVO_VERSION, true );
		// The i18n table is read by both scripts (feed-frontend.js falls back
		// to German defaults when it is absent, e.g. in the web widget).
		wp_localize_script(
			'feedivo-frontend',
			'feedivoFront',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'feedivo_front' ),
				// Fallback URLs for the self-heal in feedivo.js (re-adds the
				// styles when an optimizer stripped them from the page).
				'cssUrls' => array(
					add_query_arg( 'ver', FEEDIVO_VERSION, FEEDIVO_PLUGIN_URL . 'assets/css/feed-layouts.css' ),
					add_query_arg( 'ver', FEEDIVO_VERSION, FEEDIVO_PLUGIN_URL . 'assets/css/feedivo.css' ),
				),
				'i18n'    => array(
					'close'        => __( 'Close', 'feedivo' ),
					'viewOriginal' => __( 'View original post', 'feedivo' ),
					/* translators: %s: platform name (Instagram/Facebook/Threads) */
					'viewOn'       => __( 'View on %s', 'feedivo' ),
					'loading'      => __( 'Loading…', 'feedivo' ),
					'prev'         => __( 'Previous image', 'feedivo' ),
					'next'         => __( 'Next image', 'feedivo' ),
					'play'         => __( 'Play video', 'feedivo' ),
				),
			)
		);
	}

	/**
	 * Marks the Feedivo styles as off-limits for optimization plugins.
	 * `data-noptimize` (Autoptimize), `data-no-optimize` (LiteSpeed Cache) and
	 * `data-no-minify` (WP Rocket) are each honoured by their plugin and
	 * ignored by everyone else.
	 *
	 * @param string $tag    Complete <link> tag.
	 * @param string $handle Style handle.
	 * @return string
	 */
	public static function guard_style_tag( $tag, $handle ) {
		if ( 'feedivo' !== $handle && 'feedivo-layouts' !== $handle ) {
			return $tag;
		}
		return str_replace( '<link ', '<link data-noptimize="1" data-no-optimize="1" data-no-minify="1" ', $tag );
	}

	/**
	 * WP Rocket: keep both stylesheets out of minify/combine.
	 *
	 * @param array $excluded Path patterns relative to the site root.
	 * @return array
	 */
	public static function exclude_css_wp_rocket( $excluded ) {
		$excluded   = is_array( $excluded ) ? $excluded : array();
		$base       = (string) wp_parse_url( FEEDIVO_PLUGIN_URL, PHP_URL_PATH );
		$excluded[] = $base . 'assets/css/(.*).css';
		return $excluded;
	}

	/**
	 * Autoptimize: exclude both stylesheets from aggregation/minification.
	 *
	 * @param string $excluded Comma-separated URL substrings.
	 * @return string
	 */
	public static function exclude_css_autoptimize( $excluded ) {
		$excluded = trim( (string) $excluded );
		return ( '' === $excluded ? '' : $excluded . ', ' ) . 'plugins/feedivo/assets/css';
	}

	/** Late enqueue used by the shortcode handler and the Elementor widget. */
	public static function enqueue_assets() {
		self::register_assets();
		wp_enqueue_style( 'feedivo' );
		wp_enqueue_script( 'feedivo' );
	}

	public static function maybe_enqueue() {
		if ( is_singular( Feedivo_Post_Type::POST_TYPE ) || is_tax( Feedivo_Post_Type::TAXONOMY ) ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Single feed post: extra media + source footer around the caption. The
	 * featured image stays the theme's job — injecting it here would double
	 * it up. Filter `feedivo_singular_media`: 'extra' (default) | 'all' | 'none'.
	 *
	 * @param string $content Post content (the synced caption).
	 * @return string
	 */
	public static function singular_content( $content ) {
		if ( ! is_singular( Feedivo_Post_Type::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id   = get_the_ID();
		$data      = Feedivo_Post_Type::get_data( (int) $post_id );
		$platform  = (string) ( $data['platform'] ?? '' );
		$type      = (string) ( $data['type'] ?? '' );
		$permalink = (string) ( $data['permalink'] ?? '' );
		$author    = (string) ( $data['author'] ?? '' );

		$mode = (string) apply_filters( 'feedivo_singular_media', 'extra' );

		$media = '';
		if ( 'none' !== $mode ) {
			$gallery = $data['gallery'] ?? array();
			$gallery = is_array( $gallery ) ? array_map( 'intval', $gallery ) : array();

			if ( 'all' !== $mode ) {
				$gallery = array_values( array_diff( $gallery, array( (int) get_post_thumbnail_id( $post_id ) ) ) );
			}

			if ( array() !== $gallery ) {
				$media .= '<div class="feedivo-single-gallery">';
				foreach ( $gallery as $attachment_id ) {
					$media .= wp_get_attachment_image( $attachment_id, 'large', false, array( 'loading' => 'lazy' ) );
				}
				$media .= '</div>';
			}
		}

		$embed = (string) ( $data['embed'] ?? '' );
		if ( 'video' === $type && '' !== $embed ) {
			// Click-to-load facade: no external request before the click;
			// feed-frontend.js swaps in the player iframe.
			$media .= sprintf(
				'<a class="feedivo-embed-facade" href="%s" target="_blank" rel="noopener noreferrer" data-feedivo-embed="%s" data-feedivo-embed-title="%s">%s<span class="feedivo-embed-play" aria-hidden="true">&#9658;</span><span class="screen-reader-text">%s</span></a>',
				esc_url( '' !== $permalink ? $permalink : $embed ),
				esc_url( $embed ),
				esc_attr( get_the_title( $post_id ) ),
				get_the_post_thumbnail( $post_id, 'large', array( 'loading' => 'lazy' ) ),
				esc_html__( 'Play video', 'feedivo' )
			);
		} elseif ( 'video' === $type && '' !== $permalink ) {
			$media .= sprintf(
				'<p><a class="feedivo-single-video-link" href="%s" target="_blank" rel="noopener noreferrer">&#9658; %s</a></p>',
				esc_url( $permalink ),
				esc_html__( 'Watch video on the original platform', 'feedivo' )
			);
		}

		$footer = '<footer class="feedivo-single-footer">';
		if ( '' !== $author ) {
			$footer .= '<span class="feedivo-single-author">@' . esc_html( $author ) . '</span> ';
		}
		if ( '' !== $permalink && '' !== $platform ) {
			// Brand spelling — ucfirst() alone would render "Youtube".
			$platform_label = 'youtube' === $platform ? 'YouTube' : ucfirst( $platform );
			$footer .= sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
				esc_url( $permalink ),
				sprintf(
					/* translators: %s: platform name */
					esc_html__( 'View on %s', 'feedivo' ),
					esc_html( $platform_label )
				)
			);
		}
		$footer .= '</footer>';

		return $media . $content . $footer;
	}
}
