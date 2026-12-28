<?php
/**
 * "QueryPress family" page of QuerySEO, under its own menu.
 *
 * It only shows information on its own page: no notices elsewhere, nothing is installed
 * or activated on its own, and nothing is sent anywhere. The "Install" and "Activate"
 * buttons use the standard WordPress screens, so the user always decides.
 *
 * When Paco Live Search & Directory is active it already has a full "QueryPress family"
 * page, so this page is not added and the family is never shown twice.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * QueryPress family page.
 */
class QuerySEO_Family {

	const PAGE = 'queryseo-family';

	/**
	 * Hook suffix of the page, to load its styles only there.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		// Priority 20: after the other submenus, so it is the last entry of the menu.
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Adds the page, unless Paco Live Search & Directory already shows the family.
	 */
	public static function register_menu() {
		if ( self::hub_active() ) {
			return;
		}

		self::$hook = (string) add_submenu_page(
			'queryseo',
			__( 'QueryPress family', 'queryseo' ),
			__( 'QueryPress family', 'queryseo' ),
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

		wp_register_style( 'queryseo-family', false, array(), QUERYSEO_VERSION );
		wp_enqueue_style( 'queryseo-family' );
		wp_add_inline_style(
			'queryseo-family',
			'.qseo-family .qseo-fam-intro{max-width:760px;font-size:14px}'
			. '.qseo-family h2{margin:28px 0 4px}'
			. '.qseo-family .qseo-fam-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;max-width:1100px;margin:14px 0}'
			. '.qseo-family .qseo-fam{display:flex;flex-direction:column;gap:8px;padding:18px;background:#fff;border:1px solid #c3c4c7;border-top:4px solid #2271b1;border-radius:8px}'
			. '.qseo-family .qseo-fam.is-pro{border-top-color:#dba617}'
			. '.qseo-family .qseo-fam-head{display:flex;align-items:center;gap:10px}'
			. '.qseo-family .qseo-fam-head .dashicons{flex:0 0 auto;font-size:28px;width:28px;height:28px;color:#2271b1}'
			. '.qseo-family .qseo-fam.is-pro .qseo-fam-head .dashicons{color:#b8860b}'
			. '.qseo-family .qseo-fam h3{margin:0;font-size:15px}'
			. '.qseo-family .qseo-fam p{margin:0;color:#50575e}'
			. '.qseo-family .qseo-fam .qseo-fam-desc{flex:1}'
			. '.qseo-family .qseo-fam-status{display:inline-block;width:fit-content;padding:2px 10px;font-size:12px;font-weight:600;border-radius:999px;background:#f0f0f1;color:#50575e}'
			. '.qseo-family .qseo-fam-status.is-on{background:#edfaef;color:#00691a}'
			. '.qseo-family .qseo-fam-link{font-size:13px}'
			. '.qseo-family .qseo-fam-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:4px}'
			. '.qseo-family .qseo-fam-note{box-sizing:border-box;max-width:1100px;padding:12px 16px;background:#fff;border-left:4px solid #2271b1;box-shadow:0 1px 1px rgba(0,0,0,.04)}'
		);
	}

	/**
	 * Whether Paco Live Search & Directory shows its own family page.
	 *
	 * @return bool
	 */
	public static function hub_active() {
		return class_exists( 'QueryPress_Family' ) && defined( 'QUERYPRESS_VERSION' );
	}

	/**
	 * Free plugins of the family, published on WordPress.org.
	 *
	 * @return array[]
	 */
	public static function free_plugins() {
		$plugins = array(
			array(
				'slug'  => 'paco-live-search',
				'file'  => 'paco-live-search/paco-live-search.php',
				'name'  => 'Paco Live Search & Directory',
				'icon'  => 'dashicons-search',
				'desc'  => __( 'The base of the family: your own fields, records, categories and a live search with filters. QuerySEO uses its records, categories and city field for the directory pages and the structured data on its own.', 'queryseo' ),
				'admin' => 'admin.php?page=querypress',
			),
			array(
				'slug'  => 'querycompare',
				'file'  => 'querycompare/querycompare.php',
				'name'  => 'QueryCompare',
				'icon'  => 'dashicons-editor-table',
				'desc'  => __( 'Visitors pick a few listings and compare them side by side, with the differences highlighted.', 'queryseo' ),
				'admin' => 'options-general.php?page=querycompare',
			),
			array(
				'slug'  => 'querylinkhealth',
				'file'  => 'querylinkhealth/querylinkhealth.php',
				'name'  => 'QueryLinkHealth',
				'icon'  => 'dashicons-heart',
				'desc'  => __( 'Finds broken website and booking links in your listings, plus expired listings and listings nobody has reviewed in months, all in one health panel.', 'queryseo' ),
				'admin' => 'admin.php?page=querylinkhealth',
			),
			array(
				'slug'  => 'queryseo',
				'file'  => plugin_basename( QUERYSEO_FILE ),
				'name'  => 'QuerySEO',
				'icon'  => 'dashicons-networking',
				'desc'  => __( 'Pillar pages, topic clusters and the internal links each topic is missing, plus orphan pages, cannibalization and directory pages.', 'queryseo' ),
				'admin' => '',
				'self'  => true,
			),
		);

		/**
		 * Filters the free plugins listed on the "QueryPress family" page.
		 *
		 * @param array[] $plugins Plugins: slug, file, name, icon, desc and admin (settings page).
		 */
		return (array) apply_filters( 'queryseo_family_plugins', $plugins );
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
				'desc'   => __( 'For Paco Live Search & Directory: your own design and layouts, contact buttons, featured records, sorting, CSV import and a Pro Directory plan where visitors send their own listings.', 'queryseo' ),
				'active' => defined( 'QUERYPRESS_PRO_VERSION' ),
				/* translators: Address of the QueryPress Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querypress-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querypress-pro-addon/', 'queryseo' ),
			),
			array(
				'name'   => 'QueryCompare Pro',
				'icon'   => 'dashicons-awards',
				'desc'   => __( 'Marks the best option of each row, matches your brand design, improves the mobile view and lets visitors share the comparison or download it as a PDF.', 'queryseo' ),
				'active' => defined( 'QUERYCOMPARE_PRO_VERSION' ),
				/* translators: Address of the QueryCompare Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querycompare-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querycompare-pro-addon/', 'queryseo' ),
			),
			array(
				'name'   => 'QueryLinkHealth Pro',
				'icon'   => 'dashicons-yes-alt',
				'desc'   => __( 'Listing owners get an e-mail when their website fails or their listing is about to expire, visitors see a "Verified website" badge and can report a problem, and automatic rules hide broken links.', 'queryseo' ),
				'active' => defined( 'QUERYLINKHEALTH_PRO_VERSION' ),
				/* translators: Address of the QueryLinkHealth Pro page. Translate it to the page in your language if there is one, for example https://querypress.es/querylinkhealth-pro/ for Spanish. */
				'url'    => __( 'https://querypress.es/en/querylinkhealth-pro-addon/', 'queryseo' ),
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
	 * Prints the page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap qseo-family">
			<h1><?php esc_html_e( 'QueryPress family', 'queryseo' ); ?></h1>
			<p class="qseo-fam-intro">
				<?php esc_html_e( 'Plugins made to work together, by the same author. Install only the ones you need: they detect each other on their own, with nothing to connect or set up. One author, one style and updates that keep them in step.', 'queryseo' ); ?>
			</p>

			<h2><?php esc_html_e( 'Free plugins', 'queryseo' ); ?></h2>
			<div class="qseo-fam-grid">
				<?php foreach ( self::free_plugins() as $plugin ) : ?>
					<?php
					if ( empty( $plugin['slug'] ) || empty( $plugin['file'] ) || empty( $plugin['name'] ) ) {
						continue;
					}
					$is_self = ! empty( $plugin['self'] );
					$state   = $is_self ? 'active' : self::plugin_state( $plugin['file'] );
					$wporg   = 'https://wordpress.org/plugins/' . rawurlencode( $plugin['slug'] ) . '/';
					?>
					<div class="qseo-fam">
						<div class="qseo-fam-head">
							<span class="dashicons <?php echo esc_attr( isset( $plugin['icon'] ) ? $plugin['icon'] : 'dashicons-admin-plugins' ); ?>" aria-hidden="true"></span>
							<h3><?php echo esc_html( $plugin['name'] ); ?></h3>
						</div>

						<?php if ( $is_self ) : ?>
							<span class="qseo-fam-status is-on"><?php esc_html_e( 'Active · this plugin', 'queryseo' ); ?></span>
						<?php elseif ( 'active' === $state ) : ?>
							<span class="qseo-fam-status is-on"><?php esc_html_e( 'Active ✓', 'queryseo' ); ?></span>
						<?php elseif ( 'installed' === $state ) : ?>
							<span class="qseo-fam-status"><?php esc_html_e( 'Installed, not active', 'queryseo' ); ?></span>
						<?php else : ?>
							<span class="qseo-fam-status"><?php esc_html_e( 'Free on WordPress.org', 'queryseo' ); ?></span>
						<?php endif; ?>

						<p class="qseo-fam-desc"><?php echo esc_html( isset( $plugin['desc'] ) ? $plugin['desc'] : '' ); ?></p>

						<?php if ( ! $is_self ) : ?>
							<div class="qseo-fam-actions">
								<?php if ( 'active' === $state && ! empty( $plugin['admin'] ) ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( admin_url( $plugin['admin'] ) ); ?>"><?php esc_html_e( 'Settings', 'queryseo' ); ?></a>
								<?php elseif ( 'installed' === $state && current_user_can( 'activate_plugins' ) ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin['file'] ) ), 'activate-plugin_' . $plugin['file'] ) ); ?>"><?php esc_html_e( 'Activate', 'queryseo' ); ?></a>
								<?php elseif ( 'missing' === $state && current_user_can( 'install_plugins' ) ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $plugin['slug'] ) ), 'install-plugin_' . $plugin['slug'] ) ); ?>"><?php esc_html_e( 'Install now', 'queryseo' ); ?></a>
								<?php endif; ?>
								<a class="qseo-fam-link" href="<?php echo esc_url( $wporg ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Details on WordPress.org', 'queryseo' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<h2><?php esc_html_e( 'Optional Pro add-ons', 'queryseo' ); ?></h2>
			<p class="qseo-fam-intro"><?php esc_html_e( 'The free plugins are complete and have no limits. The Pro add-ons add design and extra features on top, and keep working if you stop renewing them.', 'queryseo' ); ?></p>
			<div class="qseo-fam-grid">
				<?php foreach ( self::pro_addons() as $addon ) : ?>
					<div class="qseo-fam is-pro">
						<div class="qseo-fam-head">
							<span class="dashicons <?php echo esc_attr( $addon['icon'] ); ?>" aria-hidden="true"></span>
							<h3><?php echo esc_html( $addon['name'] ); ?></h3>
						</div>
						<?php if ( $addon['active'] ) : ?>
							<span class="qseo-fam-status is-on"><?php esc_html_e( 'Active ✓', 'queryseo' ); ?></span>
						<?php endif; ?>
						<p class="qseo-fam-desc"><?php echo esc_html( $addon['desc'] ); ?></p>
						<?php if ( ! $addon['active'] ) : ?>
							<div class="qseo-fam-actions">
								<a class="button" href="<?php echo esc_url( $addon['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'queryseo' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<p class="qseo-fam-note">
				<?php esc_html_e( 'More plugins of the family are on the way. Every new one will connect to the others on its own, with nothing to set up.', 'queryseo' ); ?>
			</p>
		</div>
		<?php
	}
}
