<?php
/**
 * A polite, one-time request for a review on WordPress.org.
 *
 * It only appears to administrators, only on the plugin's own screens, only after
 * the plugin has been in use for a while and has a few published records, and it
 * can be postponed or closed for good. Nothing is offered in exchange for a review.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QueryPress_Review {

	const OPTION_INSTALLED = 'querypress_installed_at';
	const USER_META        = 'querypress_review';
	const ACTION           = 'querypress_review';
	const MIN_DAYS         = 7;
	const MIN_RECORDS      = 3;
	const SNOOZE_DAYS      = 30;
	const REVIEW_URL       = 'https://wordpress.org/support/plugin/paco-live-search/reviews/#new-post';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'remember_install_date' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Saves the date the plugin started being used. Sites that already had the plugin
	 * before this feature existed start counting from their first visit to the dashboard.
	 */
	public static function remember_install_date() {
		if ( false === get_option( self::OPTION_INSTALLED ) ) {
			add_option( self::OPTION_INSTALLED, time(), '', 'no' );
		}
	}

	/**
	 * Whether the current admin screen belongs to the plugin.
	 *
	 * @return bool
	 */
	private static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		if ( QueryPress_Plugin::CPT === $screen->post_type || QueryPress_Plugin::TAXONOMY === $screen->taxonomy ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is shown.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return 0 === strpos( $page, QueryPress_Plugin::MENU_SLUG );
	}

	/**
	 * Whether the notice should be shown now to the current user.
	 *
	 * @return bool
	 */
	private static function should_show() {
		if ( ! current_user_can( 'manage_options' ) || ! self::is_plugin_screen() ) {
			return false;
		}

		$state = get_user_meta( get_current_user_id(), self::USER_META, true );

		if ( 'done' === $state ) {
			return false;
		}

		if ( is_numeric( $state ) && (int) $state > time() ) {
			return false; // Postponed.
		}

		$installed = (int) get_option( self::OPTION_INSTALLED, 0 );

		if ( ! $installed || ( time() - $installed ) < self::MIN_DAYS * DAY_IN_SECONDS ) {
			return false;
		}

		$counts    = wp_count_posts( QueryPress_Plugin::CPT );
		$published = isset( $counts->publish ) ? (int) $counts->publish : 0;

		if ( $published < self::MIN_RECORDS ) {
			return false;
		}

		// Sample records from the quick start templates do not count: the user must have added their own.
		$samples = get_posts(
			array(
				'post_type'      => QueryPress_Plugin::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => self::MIN_RECORDS + 50,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only runs on the plugin's screens for administrators.
				'meta_key'       => '_qp_sample',
			)
		);

		return ( $published - count( $samples ) ) >= self::MIN_RECORDS;
	}

	/**
	 * Link that records the answer and, for "Leave a review", opens WordPress.org.
	 *
	 * @param string $choice review, later or done.
	 * @return string
	 */
	private static function action_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		?>
		<div class="notice notice-info querypress-review-notice">
			<p>
				<strong><?php esc_html_e( 'Thanks for using Paco Live Search & Directory!', 'paco-live-search' ); ?></strong>
				<?php esc_html_e( 'You have been using it for a while now. If it is useful to you, would you leave a short review on WordPress.org? It helps other people find the plugin and only takes a minute.', 'paco-live-search' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::action_url( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'paco-live-search' ); ?></a>
				<a class="button" href="<?php echo esc_url( self::action_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'paco-live-search' ); ?></a>
				<a class="button-link" style="margin-left:8px" href="<?php echo esc_url( self::action_url( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'paco-live-search' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Saves the answer. "Leave a review" and "I already did" hide the notice for good;
	 * "Maybe later" hides it for a month.
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'paco-live-search' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ACTION );

		$choice  = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		$user_id = get_current_user_id();

		if ( 'later' === $choice ) {
			update_user_meta( $user_id, self::USER_META, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS );
		} else {
			update_user_meta( $user_id, self::USER_META, 'done' );
		}

		if ( 'review' === $choice ) {
			// A fixed WordPress.org address, so a plain redirect is safe here.
			wp_redirect( self::REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . QueryPress_Plugin::MENU_SLUG ) );
		exit;
	}
}
