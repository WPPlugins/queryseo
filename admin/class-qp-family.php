<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page "QueryPress family": the other plugins of the family and how they connect.
 *
 * It only shows information on its own page: no notices elsewhere, nothing is installed
 * or activated on its own, and nothing is sent anywhere. The "Install" and "Activate"
 * buttons use the standard WordPress screens, so the user always decides.
 */
class QueryPress_Family {

	const PAGE = 'querypress-family';

	/**
	 * Hook suffix of the page, to load its styles only there.
	 *
	 * @var string
	 */
	private static $hook = '';

	public static function init() {
		// Priority 20: after the other submenus, so it is the last entry of the menu.
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function register_menu() {
		self::$hook = (string) add_submenu_page(
			QueryPress_Plugin::MENU_SLUG,
			__( 'QueryPress family', 'paco-live-search' ),
			__( 'QueryPress family', 'paco-live-search' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Styles of the page, only on this page.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( '' === self::$hook || self::$hook !== $hook ) {
			return;
		}

		wp_register_style( 'querypress-family', false, array(), QUERYPRESS_VERSION );
		wp_enqueue_style( 'querypress-family' );
		wp_add_inline_style(
			'querypress-family',
			'.querypress-family .qp-fam-intro{max-width:760px;font-size:14px}'
			. '.querypress-family h2{margin:28px 0 4px}'
			. '.querypress-family .qp-fam-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;max-width:1100px;margin:14px 0}'
			. '.querypress-family .qp-fam{display:flex;flex-direction:column;gap:8px;padding:18px;background:#fff;border:1px solid #c3c4c7;border-top:4px solid #2271b1;border-radius:8px}'
			. '.querypress-family .qp-fam.is-pro{border-top-color:#dba617}'
			. '.querypress-family .qp-fam-head{display:flex;align-items:center;gap:10px}'
			. '.querypress-family .qp-fam-head .dashicons{flex:0 0 auto;font-size:28px;width:28px;height:28px;color:#2271b1}'
			. '.querypress-family .qp-fam.is-pro .qp-fam-head .dashicons{color:#b8860b}'
			. '.querypress-family .qp-fam h3{margin:0;font-size:15px}'
			. '.querypress-family .qp-fam p{margin:0;color:#50575e}'
			. '.querypress-family .qp-fam .qp-fam-desc{flex:1}'
			. '.querypress-family .qp-fam-status{display:inline-block;width:fit-content;padding:2px 10px;font-size:12px;font-weight:600;border-radius:999px;background:#f0f0f1;color:#50575e}'
			. '.querypress-family .qp-fam-status.is-on{background:#edfaef;color:#00691a}'
			. '.querypress-family .qp-fam-link{font-size:13px}'
			. '.querypress-family .qp-fam-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:4px}'
			. '.querypress-family .qp-fam-note{box-sizing:border-box;max-width:1100px;padding:12px 16px;background:#fff;border-left:4px solid #2271b1;box-shadow:0 1px 1px rgba(0,0,0,.04)}'
		);
	}

	/**
	 * Free plugins of the family, published on WordPress.org.
	 *
	 * @return array[]
	 */
	public static function free_plugins() {
		$plugins = array(
			array(
				'slug'  => 'querycompare',
				'file'  => 'querycompare/querycompare.php',
				'name'  => 'QueryCompare',
				'icon'  => 'dashicons-columns',
				'desc'  => __( 'Visitors pick a few records and compare them side by side, with the differences highlighted. Your fields appear in QueryCompare on their own, ready to tick.', 'paco-live-search' ),
				'admin' => 'options-general.php?page=querycompare',
			),
			array(
				'slug'  => 'querylinkhealth',
				'file'  => 'querylinkhealth/querylinkhealth.php',
				'name'  => 'QueryLinkHealth',
				'icon'  => 'dashicons-heart',
				'desc'  => __( 'Finds broken website and booking links in your records, plus expired records and records nobody has reviewed in months, all in one health panel. Your link fields are detected on their own.', 'paco-live-search' ),
				'admin' => 'admin.php?page=querylinkhealth',
			),
			array(
				'slug'  => 'queryseo',
				'file'  => 'queryseo/queryseo.php',
				'name'  => 'QuerySEO',
				'icon'  => 'dashicons-networking',
				'desc'  => __( 'Pillar pages, topic clusters and the internal links each topic is missing. With your records it can build a page per category and per city, linked to every record, with its structured data.', 'paco-live-search' ),
				'admin' => 'admin.php?page=queryseo',
			),
		);

		/**
		 * Filters the free plugins listed on the "QueryPress family" page.
		 *
		 * @param array[] $plugins Plugins: slug, file, name, icon, desc and admin (settings page).
		 */
		return (array) apply_filters( 'querypress_family_plugins', $plugins );
	}

	/**
	 * Paid add-ons of the family, sold on querypress.es.
	 *
	 * @return array[]
	 */
	public static function pro_addons() {
		return array(
			array(
				'name'   => 'QueryPress Pro',
				'icon'   => 'dashicons-art',
				'desc'   => __( 'Your own design and layouts, contact buttons (call, WhatsApp, directions), featured records, sorting, CSV import and record pages ready for Google.', 'paco-live-search' ),
				'active' => defined( 'QUERYPRESS_PRO_VERSION' ),
				/* translators: Address of the QueryPress Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querypress-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querypress-pro-addon/', 'paco-live-search' ),
			),
			array(
				'name'   => __( 'Pro Directory', 'paco-live-search' ),
				'icon'   => 'dashicons-groups',
				'desc'   => __( 'Everything in QueryPress Pro, plus a directory that grows on its own: visitors sign up, send their listings with a photo and edit them, you approve them in one click and, if you like, charge to feature them with WooCommerce.', 'paco-live-search' ),
				'active' => class_exists( 'QueryPress_Pro_Directory' ) && method_exists( 'QueryPress_Pro_Directory', 'is_unlocked' ) && QueryPress_Pro_Directory::is_unlocked(),
				/* translators: Address of the Pro Directory page. Translate it to the page in your language if there is one, for example https://querypress.es/querypress-pro-directorio/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querypress-pro-directory/', 'paco-live-search' ),
			),
			array(
				'name'   => 'QueryCompare Pro',
				'icon'   => 'dashicons-awards',
				'desc'   => __( 'Marks the best option of each row, matches your brand design, improves the mobile view and lets visitors share the comparison or download it as a PDF.', 'paco-live-search' ),
				'active' => defined( 'QUERYCOMPARE_PRO_VERSION' ),
				/* translators: Address of the QueryCompare Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querycompare-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querycompare-pro-addon/', 'paco-live-search' ),
			),
			array(
				'name'   => 'QueryLinkHealth Pro',
				'icon'   => 'dashicons-yes-alt',
				'desc'   => __( 'Listing owners get an e-mail when their website fails or their listing is about to expire, visitors see a "Verified website" badge and can report a problem, and automatic rules hide broken links.', 'paco-live-search' ),
				'active' => defined( 'QUERYLINKHEALTH_PRO_VERSION' ),
				/* translators: Address of the QueryLinkHealth Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querylinkhealth-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querylinkhealth-pro-addon/', 'paco-live-search' ),
			),
		);
	}

	/**
	 * Whether a plugin is installed, active, or neither.
	 *
	 * @param string $file Plugin file, e.g. "querycompare/querycompare.php".
	 * @return string 'active', 'installed' or 'missing'.
	 */
	private static function plugin_state( $file ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( is_plugin_active( $file ) ) {
			return 'active';
		}

		$installed = get_plugins();

		return isset( $installed[ $file ] ) ? 'installed' : 'missing';
	}

	/**
	 * What a free plugin of the family does with this directory, once it is active.
	 *
	 * @param string $slug Plugin slug.
	 * @return string Plain text, or '' when there is nothing to add.
	 */
	private static function connection_text( $slug ) {
		$type   = get_post_type_object( QueryPress_Plugin::CPT );
		$plural = $type ? $type->labels->name : __( 'Records', 'paco-live-search' );
		// The name goes in the middle of a sentence: "your records", not "your Records".
		$plural = function_exists( 'mb_strtolower' ) ? mb_strtolower( $plural ) : strtolower( $plural );

		if ( 'querylinkhealth' === $slug ) {
			return self::linkhealth_text( $plural );
		}

		if ( 'queryseo' === $slug ) {
			return self::seo_text( $plural );
		}

		if ( 'querycompare' !== $slug || ! class_exists( 'QueryCompare_Settings' ) || ! method_exists( 'QueryCompare_Settings', 'enabled_post_types' ) ) {
			return '';
		}

		if ( in_array( QueryPress_Plugin::CPT, (array) QueryCompare_Settings::enabled_post_types(), true ) ) {
			return sprintf(
				/* translators: %s: name of the records, e.g. "Records" or "Businesses". */
				__( 'Connected: visitors can compare your %s.', 'paco-live-search' ),
				$plural
			);
		}

		return sprintf(
			/* translators: 1: number of fields, 2: name of the records, e.g. "Records". */
			_n(
				'Your %1$d field is already detected. To start, tick "%2$s" in its settings.',
				'Your %1$d fields are already detected. To start, tick "%2$s" in its settings.',
				count( QueryPress_Plugin::get_fields() ),
				'paco-live-search'
			),
			count( QueryPress_Plugin::get_fields() ),
			$plural
		);
	}

	/**
	 * What QueryLinkHealth does with this directory, once it is active.
	 *
	 * @param string $plural Name of the records, in lower case.
	 * @return string
	 */
	private static function linkhealth_text( $plural ) {
		if ( ! class_exists( 'QueryLinkHealth_Settings' ) || ! method_exists( 'QueryLinkHealth_Settings', 'enabled_types' ) ) {
			return '';
		}

		if ( isset( QueryLinkHealth_Settings::enabled_types()[ QueryPress_Plugin::CPT ] ) ) {
			return sprintf(
				/* translators: %s: name of the records, e.g. "records" or "businesses". */
				__( 'Connected: your %s are checked for broken links, expiry dates and reviews.', 'paco-live-search' ),
				$plural
			);
		}

		$links = 0;
		foreach ( QueryPress_Plugin::get_fields() as $field ) {
			if ( isset( $field['type'] ) && 'url' === $field['type'] ) {
				++$links;
			}
		}

		if ( $links ) {
			return sprintf(
				/* translators: 1: number of website fields, 2: name of the records, e.g. "records". */
				_n(
					'Your %1$d website field is already detected. To start, tick your %2$s in its settings.',
					'Your %1$d website fields are already detected. To start, tick your %2$s in its settings.',
					$links,
					'paco-live-search'
				),
				$links,
				$plural
			);
		}

		return sprintf(
			/* translators: %s: name of the records, e.g. "records". */
			__( 'To start, tick your %s in its settings.', 'paco-live-search' ),
			$plural
		);
	}

	/**
	 * What QuerySEO does with this directory, once it is active.
	 *
	 * @param string $plural Name of the records, in lower case.
	 * @return string
	 */
	private static function seo_text( $plural ) {
		if ( ! class_exists( 'QuerySEO_Settings' ) || ! method_exists( 'QuerySEO_Settings', 'get' ) ) {
			return '';
		}

		$settings = QuerySEO_Settings::get();
		$types    = isset( $settings['post_types'] ) ? (array) $settings['post_types'] : array();

		if ( in_array( QueryPress_Plugin::CPT, $types, true ) ) {
			return sprintf(
				/* translators: %s: name of the records, e.g. "records" or "businesses". */
				__( 'Connected: your %s are part of the map of your site, ready for directory pages and structured data.', 'paco-live-search' ),
				$plural
			);
		}

		return sprintf(
			/* translators: %s: name of the records, e.g. "records". */
			__( 'To start, tick your %s in its settings.', 'paco-live-search' ),
			$plural
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap querypress-family">
			<h1><?php esc_html_e( 'QueryPress family', 'paco-live-search' ); ?></h1>
			<p class="qp-fam-intro">
				<?php esc_html_e( 'Plugins made to work together, by the same author. Install only the ones you need: they detect your fields and records on their own, with nothing to connect or set up. One author, one style and updates that keep them in step.', 'paco-live-search' ); ?>
			</p>

			<h2><?php esc_html_e( 'Free plugins', 'paco-live-search' ); ?></h2>
			<div class="qp-fam-grid">
				<div class="qp-fam">
					<div class="qp-fam-head">
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<h3>Paco Live Search &amp; Directory</h3>
					</div>
					<span class="qp-fam-status is-on"><?php esc_html_e( 'Active · the base of the family', 'paco-live-search' ); ?></span>
					<p class="qp-fam-desc"><?php esc_html_e( 'Your fields, records, categories and the live search with filters. The other plugins of the family build on it.', 'paco-live-search' ); ?></p>
				</div>

				<?php foreach ( self::free_plugins() as $plugin ) : ?>
					<?php
					if ( empty( $plugin['slug'] ) || empty( $plugin['file'] ) || empty( $plugin['name'] ) ) {
						continue;
					}
					$state      = self::plugin_state( $plugin['file'] );
					$connection = 'active' === $state ? self::connection_text( $plugin['slug'] ) : '';
					$wporg      = 'https://wordpress.org/plugins/' . rawurlencode( $plugin['slug'] ) . '/';
					?>
					<div class="qp-fam">
						<div class="qp-fam-head">
							<span class="dashicons <?php echo esc_attr( isset( $plugin['icon'] ) ? $plugin['icon'] : 'dashicons-admin-plugins' ); ?>" aria-hidden="true"></span>
							<h3><?php echo esc_html( $plugin['name'] ); ?></h3>
						</div>

						<?php if ( 'active' === $state ) : ?>
							<span class="qp-fam-status is-on"><?php esc_html_e( 'Active ✓', 'paco-live-search' ); ?></span>
						<?php elseif ( 'installed' === $state ) : ?>
							<span class="qp-fam-status"><?php esc_html_e( 'Installed, not active', 'paco-live-search' ); ?></span>
						<?php else : ?>
							<span class="qp-fam-status"><?php esc_html_e( 'Free on WordPress.org', 'paco-live-search' ); ?></span>
						<?php endif; ?>

						<p class="qp-fam-desc"><?php echo esc_html( isset( $plugin['desc'] ) ? $plugin['desc'] : '' ); ?></p>

						<?php if ( '' !== $connection ) : ?>
							<p><strong><?php echo esc_html( $connection ); ?></strong></p>
						<?php endif; ?>

						<div class="qp-fam-actions">
							<?php if ( 'active' === $state && ! empty( $plugin['admin'] ) ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( admin_url( $plugin['admin'] ) ); ?>"><?php esc_html_e( 'Settings', 'paco-live-search' ); ?></a>
							<?php elseif ( 'installed' === $state && current_user_can( 'activate_plugins' ) ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin['file'] ) ), 'activate-plugin_' . $plugin['file'] ) ); ?>"><?php esc_html_e( 'Activate', 'paco-live-search' ); ?></a>
							<?php elseif ( 'missing' === $state && current_user_can( 'install_plugins' ) ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $plugin['slug'] ) ), 'install-plugin_' . $plugin['slug'] ) ); ?>"><?php esc_html_e( 'Install now', 'paco-live-search' ); ?></a>
							<?php endif; ?>
							<a class="qp-fam-link" href="<?php echo esc_url( $wporg ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Details on WordPress.org', 'paco-live-search' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<h2><?php esc_html_e( 'Optional Pro add-ons', 'paco-live-search' ); ?></h2>
			<p class="qp-fam-intro"><?php esc_html_e( 'The free plugins are complete and have no limits. The Pro add-ons add design and extra features on top, and keep working if you stop renewing them.', 'paco-live-search' ); ?></p>
			<div class="qp-fam-grid">
				<?php foreach ( self::pro_addons() as $addon ) : ?>
					<div class="qp-fam is-pro">
						<div class="qp-fam-head">
							<span class="dashicons <?php echo esc_attr( $addon['icon'] ); ?>" aria-hidden="true"></span>
							<h3><?php echo esc_html( $addon['name'] ); ?></h3>
						</div>
						<?php if ( $addon['active'] ) : ?>
							<span class="qp-fam-status is-on"><?php esc_html_e( 'Active ✓', 'paco-live-search' ); ?></span>
						<?php endif; ?>
						<p class="qp-fam-desc"><?php echo esc_html( $addon['desc'] ); ?></p>
						<?php if ( ! $addon['active'] ) : ?>
							<div class="qp-fam-actions">
								<a class="button" href="<?php echo esc_url( $addon['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'paco-live-search' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<p class="qp-fam-note">
				<?php esc_html_e( 'More plugins of the family are on the way. Every new one will connect to your directory on its own, with nothing to set up.', 'paco-live-search' ); ?>
			</p>
		</div>
		<?php
	}
}
