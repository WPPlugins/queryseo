<?php
/**
 * A polite, one-time request for a review on WordPress.org.
 *
 * It only appears to administrators, only on the plugin's own screens, only after
 * the plugin has been in use for a week and the site has been analyzed at least
 * once, and it can be postponed or closed for good. Nothing is
 * offered in exchange for a review.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Review request notice.
 */
class QuerySEO_Review {

	const OPTION_INSTALLED = 'queryseo_installed_at';
	const USER_META        = 'queryseo_review';
	const ACTION           = 'queryseo_review';
	const MIN_DAYS         = 7;
	const SNOOZE_DAYS      = 30;
	const REVIEW_URL       = 'https://wordpress.org/support/plugin/queryseo/reviews/#new-post';

	/**
	 * Hooks.
	 */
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
	 * Whether the current admin screen is one of the plugin's own screens
	 * (the QuerySEO screen and its tabs).
	 *
	 * @return bool
	 */
	private static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		return 'toplevel_page_queryseo' === $screen->id;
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

		// Only when the plugin is really in use: the site has been analyzed at least once.
		$map = get_option( 'queryseo_map' );

		return is_array( $map ) && ! empty( $map['generated'] );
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

	/**
	 * Prints the notice.
	 */
	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		?>
		<div class="notice notice-info queryseo-review-notice">
			<p>
				<strong><?php esc_html_e( 'Thanks for using QuerySEO!', 'queryseo' ); ?></strong>
				<?php esc_html_e( 'You have been using it for a while now. If it is useful to you, would you leave a short review on WordPress.org? It helps other people find the plugin and only takes a minute.', 'queryseo' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::action_url( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'queryseo' ); ?></a>
				<a class="button" href="<?php echo esc_url( self::action_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'queryseo' ); ?></a>
				<a class="button-link" style="margin-left:8px" href="<?php echo esc_url( self::action_url( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'queryseo' ); ?></a>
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
			wp_die( esc_html__( 'You do not have permission to do this.', 'queryseo' ), '', array( 'response' => 403 ) );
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

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=queryseo' ) );
		exit;
	}
}
