<?php
/**
 * Settings screen: connect via connection ID, see connection status, sync,
 * disconnect and purge. Every state-changing action goes through
 * admin-post.php and authorize() — nonce first, then manage_options.
 *
 * @package Feedivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Feedivo_Admin_Page {

	const PAGE_SLUG = 'feedivo-settings';

	/** @var string Hook suffix of the settings page, for the asset enqueue. */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_feedivo_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_feedivo_sync_now', array( __CLASS__, 'handle_sync_now' ) );
		add_action( 'admin_post_feedivo_disconnect_integration', array( __CLASS__, 'handle_disconnect_integration' ) );
		add_action( 'admin_post_feedivo_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_feedivo_delete_data', array( __CLASS__, 'handle_delete_data' ) );
		add_action( 'admin_notices', array( __CLASS__, 'unconnected_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );

		$basename = plugin_basename( FEEDIVO_PLUGIN_FILE );
		add_filter( 'plugin_action_links_' . $basename, array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
	}

	/** Settings page URL — the submenu sits under the Feed Posts post type. */
	public static function settings_url() {
		return admin_url( 'edit.php?post_type=' . Feedivo_Post_Type::POST_TYPE . '&page=' . self::PAGE_SLUG );
	}

	/**
	 * "Settings" in front of Deactivate/Delete on the Plugins screen — the first
	 * place a user looks after activating.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::settings_url() ),
			esc_html__( 'Settings', 'feedivo' )
		);

		array_unshift( $links, $settings );

		return $links;
	}

	/**
	 * Extra links in the plugin's description cell. The filter fires for every
	 * installed plugin, so this only acts on its own row.
	 *
	 * @param string[] $links       Existing row meta.
	 * @param string   $plugin_file Plugin file the row belongs to.
	 * @return string[]
	 */
	public static function row_meta( $links, $plugin_file ) {
		if ( plugin_basename( FEEDIVO_PLUGIN_FILE ) !== $plugin_file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://feedivo.de/hilfe' ),
			esc_html__( 'Documentation', 'feedivo' )
		);
		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://feedivo.de/kontakt' ),
			esc_html__( 'Support', 'feedivo' )
		);

		return $links;
	}

	public static function add_menu() {
		self::$hook = (string) add_submenu_page(
			'edit.php?post_type=' . Feedivo_Post_Type::POST_TYPE,
			__( 'Feedivo Settings', 'feedivo' ),
			__( 'Settings', 'feedivo' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The confirmation prompts of the destructive forms on this screen.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}

		wp_enqueue_script(
			'feedivo-admin',
			FEEDIVO_PLUGIN_URL . 'assets/js/feedivo-admin.js',
			array(),
			FEEDIVO_VERSION,
			true
		);
	}

	/** Bind the connection whose ID was entered (connect and add-more share this). */
	public static function handle_connect() {
		// Nonce + capability are verified in authorize().
		self::authorize( 'feedivo_connect' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in authorize() above.
		$raw            = isset( $_POST['feedivo_integration_id'] ) ? sanitize_text_field( wp_unslash( $_POST['feedivo_integration_id'] ) ) : '';
		$integration_id = self::sanitize_integration_id( $raw );
		if ( '' === $integration_id ) {
			self::back( 'connect_invalid' );
		}

		$result = ( new Feedivo_Api_Client() )->handshake( $integration_id );
		if ( is_wp_error( $result ) ) {
			self::back( 'connect_failed', $result->get_error_message() );
		}

		$results = (array) ( $result['data']['results'] ?? array() );
		if ( array() === $results ) {
			self::back( 'connect_failed' );
		}

		foreach ( $results as $bound ) {
			$uuid = (string) ( $bound['integration']['id'] ?? '' );
			if ( '' === $uuid || empty( $bound['token'] ) ) {
				continue;
			}
			Feedivo_Settings::add_integration(
				$uuid,
				array(
					'token'        => (string) $bound['token'],
					'name'         => (string) ( $bound['integration']['name'] ?? '' ),
					'status'       => 'active',
					'connected_at' => time(),
					'last_error'   => '',
				)
			);
		}

		// First fetch runs in this request so content is visible right away.
		$ran = Feedivo_Sync::run_now();
		self::back( $ran ? 'connected' : 'connected_scheduled' );
	}

	public static function handle_sync_now() {
		self::authorize( 'feedivo_sync_now' );

		if ( ! Feedivo_Settings::is_connected() ) {
			self::back( 'not_connected' );
		}
		if ( Feedivo_Sync::is_locked() ) {
			self::back( 'sync_running' );
		}

		// The slice runs in this request so the result is visible right away;
		// run_now() falls back to scheduling when the lock is held.
		if ( ! Feedivo_Sync::run_now() ) {
			self::back( 'sync_scheduled' );
		}

		$done = 'idle' === (string) ( Feedivo_Settings::sync_state()['phase'] ?? 'idle' );
		self::back( $done ? 'synced' : 'sync_partial' );
	}

	/** Disconnect a single connection (its exclusive content is removed). */
	public static function handle_disconnect_integration() {
		// Nonce + capability are verified in authorize().
		self::authorize( 'feedivo_disconnect_integration' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in authorize() above.
		$uuid = isset( $_POST['feedivo_integration'] ) ? sanitize_text_field( wp_unslash( $_POST['feedivo_integration'] ) ) : '';
		if ( '' !== $uuid ) {
			Feedivo_Sync::disconnect_integration( $uuid );
		}

		self::back( 'integration_disconnected' );
	}

	/** Disconnect all connections and remove all synced content. */
	public static function handle_disconnect() {
		self::authorize( 'feedivo_disconnect' );

		// Release every binding on the Feedivo side first (best-effort).
		$client = new Feedivo_Api_Client();
		foreach ( Feedivo_Settings::tokens() as $token ) {
			$client->disconnect( $token );
		}

		Feedivo_Settings::disconnect();
		wp_clear_scheduled_hook( 'feedivo_sync_tick' );
		Feedivo_Sync::request_purge();

		self::back( 'disconnected' );
	}

	public static function handle_delete_data() {
		self::authorize( 'feedivo_delete_data' );

		// Deletion runs batched through the sync engine's purge phase.
		Feedivo_Sync::request_purge();
		self::back( 'purge_scheduled' );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		self::refresh_statuses();

		$connected    = Feedivo_Settings::is_connected();
		$integrations = Feedivo_Settings::integrations();
		$last_sync    = Feedivo_Settings::last_sync();
		$state        = Feedivo_Settings::sync_state();
		$next_cron    = wp_next_scheduled( 'feedivo_sync_event' );
		?>
		<div class="wrap">
			<h1>Feedivo</h1>

			<?php if ( Feedivo_Settings::has_errors() ) : ?>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'One or more connections to Feedivo are no longer valid (a token was revoked or another site connected with the same ID). Reconnect the affected ones below.', 'feedivo' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! $connected ) : ?>
				<div class="card" style="max-width: 860px;">
					<h2><?php esc_html_e( 'Connect this site to Feedivo', 'feedivo' ); ?></h2>
					<div class="notice notice-info inline">
						<p><strong><?php esc_html_e( 'New to Feedivo?', 'feedivo' ); ?></strong></p>
						<p><?php esc_html_e( 'Create a free account, connect your social media channels and build the feed you want. Then return here with its connection ID.', 'feedivo' ); ?></p>
						<p>
							<a class="button button-primary" href="<?php echo esc_url( 'https://feedivo.de/register' ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Create a free Feedivo account', 'feedivo' ); ?>
							</a>
						</p>
					</div>
					<p><?php esc_html_e( 'Enter the connection ID shown on your WordPress connection\'s page in Feedivo. Everything else — feeds, filters, appearance — is managed in Feedivo.', 'feedivo' ); ?></p>
					<?php self::render_connect_form(); ?>
				</div>
			<?php else : ?>
				<?php self::render_integrations_card( $integrations ); ?>
				<?php self::render_feeds_card(); ?>
				<?php self::render_sync_card( $state, $last_sync, $next_cron ); ?>
			<?php endif; ?>

			<div class="card" style="max-width: 860px; border-left: 4px solid #d63638;">
				<h2><?php esc_html_e( 'Danger zone', 'feedivo' ); ?></h2>
				<p><?php esc_html_e( 'Removes every synced feed post, feed category and downloaded media file from this site but keeps the connection. Feedivo itself is not affected; the next sync re-imports everything.', 'feedivo' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
					  data-feedivo-confirm="<?php echo esc_attr__( 'Really delete ALL synced posts and media from this site? This cannot be undone.', 'feedivo' ); ?>">
					<?php wp_nonce_field( 'feedivo_delete_data' ); ?>
					<input type="hidden" name="action" value="feedivo_delete_data">
					<?php submit_button( __( 'Delete all synced data', 'feedivo' ), 'delete', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/** Promote the setup path above the empty Feed Posts list. */
	public static function unconnected_notice() {
		if ( ! current_user_can( 'manage_options' ) || Feedivo_Settings::is_connected() ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base || Feedivo_Post_Type::POST_TYPE !== $screen->post_type ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p><strong><?php esc_html_e( 'Bring your social media posts into WordPress with Feedivo.', 'feedivo' ); ?></strong></p>
			<p><?php esc_html_e( 'Connect your social accounts in Feedivo, build the feed you want and add it here with one connection ID.', 'feedivo' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( 'https://feedivo.de/register' ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Create a free Feedivo account', 'feedivo' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( self::settings_url() ); ?>">
					<?php esc_html_e( 'Connect an existing Feedivo account', 'feedivo' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/** Connect / add-more form: one connection ID per handshake. */
	private static function render_connect_form() {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'feedivo_connect' ); ?>
			<input type="hidden" name="action" value="feedivo_connect">
			<p>
				<label for="feedivo_integration_id"><strong><?php esc_html_e( 'Connection ID', 'feedivo' ); ?></strong></label><br>
				<input type="text" class="regular-text code" id="feedivo_integration_id" name="feedivo_integration_id"
					   placeholder="00000000-0000-0000-0000-000000000000" required>
			</p>
			<p class="description"><?php esc_html_e( 'You find this ID on the WordPress connection\'s detail page in your Feedivo account. To connect another one later, simply enter its ID here as well.', 'feedivo' ); ?></p>
			<?php submit_button( __( 'Connect', 'feedivo' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Connected connections table with per-row disconnect + add-more form.
	 *
	 * @param array $integrations Bound connections (uuid => data).
	 */
	private static function render_integrations_card( array $integrations ) {
		$feed_counts = self::feed_counts_by_integration();
		?>
		<div class="card" style="max-width: 860px;">
			<h2><?php esc_html_e( 'Connected connections', 'feedivo' ); ?></h2>
			<table class="widefat striped" style="width: 100%;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Connection', 'feedivo' ); ?></th>
						<th><?php esc_html_e( 'Status', 'feedivo' ); ?></th>
						<th><?php esc_html_e( 'Feeds', 'feedivo' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $integrations as $uuid => $row ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $row['name'] ?? $uuid ) ); ?></td>
							<td>
								<?php $status = (string) ( $row['status'] ?? 'active' ); ?>
								<?php if ( 'active' === $status ) : ?>
									<span style="color:#00a32a;">&#9679; <?php esc_html_e( 'Active', 'feedivo' ); ?></span>
								<?php elseif ( 'paused' === $status ) : ?>
									<span style="color:#dba617;" title="<?php echo esc_attr( (string) ( $row['last_error'] ?? '' ) ); ?>">&#9679; <?php esc_html_e( 'Paused by plan', 'feedivo' ); ?></span>
								<?php else : ?>
									<span style="color:#d63638;" title="<?php echo esc_attr( (string) ( $row['last_error'] ?? '' ) ); ?>">&#9679; <?php esc_html_e( 'Needs reconnect', 'feedivo' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( (string) ( $feed_counts[ $uuid ] ?? 0 ) ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
									  data-feedivo-confirm="<?php echo esc_attr__( 'Disconnect this connection? Its feeds and their posts are removed from this site (posts shared with another connected feed are kept).', 'feedivo' ); ?>">
									<?php wp_nonce_field( 'feedivo_disconnect_integration' ); ?>
									<input type="hidden" name="action" value="feedivo_disconnect_integration">
									<input type="hidden" name="feedivo_integration" value="<?php echo esc_attr( (string) $uuid ); ?>">
									<?php submit_button( __( 'Disconnect', 'feedivo' ), 'small', 'submit', false ); ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h3><?php esc_html_e( 'Add another connection', 'feedivo' ); ?></h3>
			<?php self::render_connect_form(); ?>

			<hr>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;"
				  data-feedivo-confirm="<?php echo esc_attr__( 'Disconnect ALL connections and remove all synced content from this site? This cannot be undone.', 'feedivo' ); ?>">
				<?php wp_nonce_field( 'feedivo_disconnect' ); ?>
				<input type="hidden" name="action" value="feedivo_disconnect">
				<?php submit_button( __( 'Disconnect all connections', 'feedivo' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/** Read-only list of synced feeds with shortcodes. */
	private static function render_feeds_card() {
		$terms = get_terms( array( 'taxonomy' => Feedivo_Post_Type::TAXONOMY, 'hide_empty' => false ) );
		?>
		<div class="card" style="max-width: 860px;">
			<h2><?php esc_html_e( 'Feeds', 'feedivo' ); ?></h2>
			<?php if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) : ?>
				<table class="widefat striped" style="width: 100%;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Feed', 'feedivo' ); ?></th>
							<th><?php esc_html_e( 'Posts', 'feedivo' ); ?></th>
							<th><?php esc_html_e( 'Shortcode', 'feedivo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $terms as $term ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Feedivo_Post_Type::POST_TYPE . '&' . Feedivo_Post_Type::TAXONOMY . '=' . $term->slug ) ); ?>"><?php echo esc_html( $term->name ); ?></a></td>
								<td><?php echo esc_html( (string) $term->count ); ?></td>
								<td><code style="white-space:nowrap;">[feedivo feed="<?php echo esc_attr( (string) get_term_meta( $term->term_id, 'feedivo_uuid', true ) ); ?>"]</code></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No feeds synced yet — the first sync is running or scheduled.', 'feedivo' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param array     $state     Sync engine state.
	 * @param array     $last_sync Last sync summary.
	 * @param int|false $next_cron Next scheduled run timestamp.
	 */
	private static function render_sync_card( array $state, array $last_sync, $next_cron ) {
		?>
		<div class="card" style="max-width: 860px;">
			<h2><?php esc_html_e( 'Sync', 'feedivo' ); ?></h2>
			<p>
				<?php if ( ! empty( $state['phase'] ) && 'idle' !== $state['phase'] ) : ?>
					<?php
					printf(
						/* translators: %s: sync phase */
						esc_html__( 'Sync in progress (phase: %s).', 'feedivo' ),
						esc_html( (string) $state['phase'] )
					);
					?>
				<?php elseif ( ! empty( $last_sync['finished_at'] ) ) : ?>
					<?php
					printf(
						/* translators: 1: date/time, 2: number of posts */
						esc_html__( 'Last sync: %1$s (%2$d posts).', 'feedivo' ),
						esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last_sync['finished_at'] ) ),
						(int) ( $last_sync['posts_synced'] ?? 0 )
					);
					?>
				<?php else : ?>
					<?php esc_html_e( 'No sync has completed yet.', 'feedivo' ); ?>
				<?php endif; ?>
			</p>
			<?php if ( ! empty( $last_sync['errors'] ) ) : ?>
				<?php
				$raw_errors      = array_slice( (array) $last_sync['errors'], 0, 5 );
				$friendly_errors = array_unique( array_map( array( __CLASS__, 'friendly_error' ), array_map( 'strval', $raw_errors ) ) );
				?>
				<div class="notice notice-warning inline">
					<p><strong><?php esc_html_e( 'Last sync reported problems:', 'feedivo' ); ?></strong></p>
					<ul style="margin-left: 1.5em; list-style: disc;">
						<?php foreach ( $friendly_errors as $error ) : ?>
							<li><?php echo esc_html( $error ); ?></li>
						<?php endforeach; ?>
					</ul>
					<details style="margin: 0 0 8px;">
						<summary><?php esc_html_e( 'Technical details', 'feedivo' ); ?></summary>
						<ul style="margin-left: 1.5em; list-style: disc;">
							<?php foreach ( $raw_errors as $error ) : ?>
								<li><code><?php echo esc_html( (string) $error ); ?></code></li>
							<?php endforeach; ?>
						</ul>
					</details>
				</div>
			<?php endif; ?>
			<p class="description">
				<?php
				if ( $next_cron ) {
					printf(
						/* translators: %s: date/time of the next scheduled sync */
						esc_html__( 'Next automatic sync: %s. Feedivo syncs every 5 minutes via WP-Cron — on low-traffic sites consider a real system cron job for wp-cron.php.', 'feedivo' ),
						esc_html( wp_date( get_option( 'time_format' ), $next_cron ) )
					);
				} else {
					esc_html_e( 'No automatic sync is scheduled — re-activate the plugin.', 'feedivo' );
				}
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'feedivo_sync_now' ); ?>
				<input type="hidden" name="action" value="feedivo_sync_now">
				<?php submit_button( __( 'Sync now', 'feedivo' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the redirect notice. Read-only display of our own redirect
	 * parameters — no state is changed, so no nonce is involved; the codes are
	 * matched against a fixed map and every value is escaped on output.
	 */
	public static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only, see docblock.
		if ( empty( $_GET['feedivo_notice'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$code   = sanitize_key( wp_unslash( $_GET['feedivo_notice'] ) );
		$detail = isset( $_GET['feedivo_detail'] ) ? sanitize_text_field( wp_unslash( $_GET['feedivo_detail'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$map = array(
			'connected'               => array( 'success', __( 'Connected to Feedivo. Your content has been imported — larger feeds finish syncing in the background.', 'feedivo' ) ),
			'connected_scheduled'     => array( 'success', __( 'Connected to Feedivo. The first sync has been scheduled and will start shortly.', 'feedivo' ) ),
			'connect_invalid'         => array( 'error', __( 'Please enter a valid connection ID (you find it on the WordPress connection\'s page in Feedivo).', 'feedivo' ) ),
			'connect_failed'          => array( 'error', __( 'Connecting to Feedivo failed.', 'feedivo' ) ),
			'synced'                  => array( 'success', __( 'Content updated from Feedivo.', 'feedivo' ) ),
			'sync_partial'            => array( 'success', __( 'Content updated — larger feeds finish syncing in the background.', 'feedivo' ) ),
			'sync_scheduled'          => array( 'success', __( 'Sync scheduled — it runs in the background and may take a few minutes.', 'feedivo' ) ),
			'sync_running'            => array( 'warning', __( 'A sync is already running.', 'feedivo' ) ),
			'not_connected'           => array( 'error', __( 'Not connected to Feedivo yet.', 'feedivo' ) ),
			'integration_disconnected' => array( 'success', __( 'Connection disconnected — its content is being removed in the background.', 'feedivo' ) ),
			'disconnected'            => array( 'success', __( 'Disconnected. All synced content is being removed in the background.', 'feedivo' ) ),
			'purge_scheduled'         => array( 'success', __( 'Deletion scheduled — all synced data is being removed in the background.', 'feedivo' ) ),
		);

		if ( ! isset( $map[ $code ] ) ) {
			return;
		}

		list( $type, $message ) = $map[ $code ];

		if ( '' !== $detail ) {
			// The friendly mapping is what the user reads; the raw upstream text
			// stays available behind a collapsed "Technical details" element.
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p><p>%s</p><details style="margin: 0 0 8px;"><summary>%s</summary><p><code>%s</code></p></details></div>',
				esc_attr( $type ),
				esc_html( $message ),
				esc_html( self::friendly_error( $detail ) ),
				esc_html__( 'Technical details', 'feedivo' ),
				esc_html( $detail )
			);
			return;
		}

		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $message ) );
	}

	/**
	 * Check each connection against the API when the settings page is opened,
	 * so its real state shows up right away. Throttled; 'error' rows are
	 * skipped — a dead token only heals via a new handshake.
	 */
	private static function refresh_statuses() {
		if ( get_transient( 'feedivo_status_checked' ) ) {
			return;
		}
		set_transient( 'feedivo_status_checked', 1, MINUTE_IN_SECONDS );

		$client = new Feedivo_Api_Client();
		foreach ( Feedivo_Settings::integrations() as $uuid => $row ) {
			$token = (string) ( $row['token'] ?? '' );
			if ( '' === $token || 'error' === ( $row['status'] ?? 'active' ) ) {
				continue;
			}

			$result = $client->get_feeds( $token, 5 );
			if ( ! is_wp_error( $result ) ) {
				Feedivo_Settings::set_status( $uuid, 'active' );
				continue;
			}

			$kind = Feedivo_Api_Client::error_kind( $result );
			if ( 'transient' !== $kind ) {
				Feedivo_Settings::set_status( $uuid, 'auth' === $kind ? 'error' : 'paused', $result->get_error_message() );
			}
		}
	}

	/**
	 * Friendly message for a raw error string; the raw text stays available
	 * behind "Technical details".
	 *
	 * @param string $raw Raw error text.
	 * @return string Localised friendly message.
	 */
	private static function friendly_error( string $raw ) {
		$m = strtolower( $raw );

		foreach ( array( 'curl error', 'timed out', 'timeout', 'could not resolve', 'connection refused' ) as $needle ) {
			if ( false !== strpos( $m, $needle ) ) {
				return __( 'Feedivo could not be reached — a network problem or the service was briefly unavailable. The next sync retries automatically.', 'feedivo' );
			}
		}
		if ( false !== strpos( $m, 'verknüpfungs-id unbekannt' ) ) {
			return __( 'This connection ID is unknown. Check it on the WordPress connection\'s page in your Feedivo account.', 'feedivo' );
		}
		if ( false !== strpos( $m, 'ungültiges oder fehlendes api-token' ) ) {
			return __( 'This connection is no longer authorized — it was deleted in Feedivo or another site connected with the same ID. Reconnect it with its connection ID, or disconnect it here.', 'feedivo' );
		}
		if ( false !== strpos( $m, 'pausiert' ) ) {
			return __( 'This connection is paused by the Feedivo plan — activate it in your plan selection or upgrade. Reconnecting does not help here.', 'feedivo' );
		}
		foreach ( array( 'rate limit', 'zu viele anfragen', 'too many requests' ) as $needle ) {
			if ( false !== strpos( $m, $needle ) ) {
				return __( 'Too many requests at the moment — the next sync retries automatically.', 'feedivo' );
			}
		}
		foreach ( array( 'unexpected response', 'unerwartete antwort' ) as $needle ) {
			if ( false !== strpos( $m, $needle ) ) {
				return __( 'Unexpected response from the Feedivo API.', 'feedivo' );
			}
		}

		return __( 'The request to Feedivo failed.', 'feedivo' );
	}

	/**
	 * Normalise a pasted connection ID: trim, lowercase, hex digits and dashes.
	 *
	 * @param string $raw Raw form input.
	 * @return string Sanitised id or ''.
	 */
	private static function sanitize_integration_id( string $raw ) {
		return substr( strtolower( (string) preg_replace( '/[^0-9a-fA-F-]/', '', trim( $raw ) ) ), 0, 64 );
	}

	/**
	 * Feed count per connection, derived from term coverage.
	 *
	 * @return array<string, int> uuid => number of feeds.
	 */
	private static function feed_counts_by_integration() {
		$counts = array();
		$terms  = get_terms(
			array(
				'taxonomy'   => Feedivo_Post_Type::TAXONOMY,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $counts;
		}
		foreach ( $terms as $term_id ) {
			$covering = get_term_meta( (int) $term_id, Feedivo_Sync::TERM_COVERING, true );
			if ( is_array( $covering ) ) {
				foreach ( $covering as $uuid ) {
					$counts[ (string) $uuid ] = ( $counts[ (string) $uuid ] ?? 0 ) + 1;
				}
			}
		}
		return $counts;
	}

	/**
	 * @param string $action Nonce action of the submitting form.
	 */
	private static function authorize( string $action ) {
		check_admin_referer( $action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'feedivo' ) );
		}
	}

	/**
	 * Redirect back to the settings page with a notice code.
	 *
	 * @param string $notice Notice code.
	 * @param string $detail Optional extra message.
	 * @return never
	 */
	private static function back( string $notice, string $detail = '' ) {
		$url = add_query_arg(
			array_filter(
				array(
					'feedivo_notice' => $notice,
					'feedivo_detail' => $detail,
				)
			),
			self::settings_url()
		);
		wp_safe_redirect( $url );
		exit;
	}
}
