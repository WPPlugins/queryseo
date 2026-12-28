<?php
/**
 * Admin screens: summary, map, directory, cannibalization, orphan pages and settings.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin.
 */
class QuerySEO_Admin {

	const SLUG = 'queryseo';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_queryseo_scan', array( __CLASS__, 'ajax_scan' ) );
		add_action( 'admin_post_queryseo_save_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_queryseo_set_pillar', array( __CLASS__, 'set_pillar' ) );
		add_action( 'admin_post_queryseo_override', array( __CLASS__, 'override' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( QUERYSEO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability needed to use QuerySEO.
	 *
	 * @return string
	 */
	public static function capability() {
		return (string) apply_filters( 'queryseo_capability', 'manage_options' );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_menu_page(
			__( 'QuerySEO', 'queryseo' ),
			__( 'QuerySEO', 'queryseo' ),
			self::capability(),
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-networking',
			81
		);
	}

	/**
	 * Link to the screen from the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Open', 'queryseo' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles and script, only on the QuerySEO screen.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'queryseo-admin', QUERYSEO_URL . 'assets/css/admin.css', array(), QUERYSEO_VERSION );
		wp_enqueue_script( 'queryseo-admin', QUERYSEO_URL . 'assets/js/admin.js', array(), QUERYSEO_VERSION, true );
		wp_localize_script(
			'queryseo-admin',
			'QuerySEOAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'queryseo_scan' ),
				'reading' => __( 'Reading your site…', 'queryseo' ),
				'pages'   => __( 'pages read', 'queryseo' ),
				'mapping' => __( 'Building the map…', 'queryseo' ),
				'error'   => __( 'The analysis stopped. Reload the page and try again.', 'queryseo' ),
			)
		);
	}

	/**
	 * Runs the analysis in small steps called by the screen.
	 */
	public static function ajax_scan() {
		check_ajax_referer( 'queryseo_scan', 'nonce' );
		if ( ! current_user_can( self::capability() ) ) {
			wp_send_json_error( null, 403 );
		}
		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		if ( 'start' === $step ) {
			wp_send_json_success( QuerySEO_Analyzer::start() );
		} elseif ( 'step' === $step ) {
			wp_send_json_success( QuerySEO_Analyzer::step() );
		} elseif ( 'finish' === $step ) {
			$map = QuerySEO_Analyzer::finish();
			wp_send_json_success( $map['totals'] );
		}
		wp_send_json_error( null, 400 );
	}

	/**
	 * Saves the settings form.
	 */
	public static function save_settings() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'queryseo' ) );
		}
		check_admin_referer( 'queryseo_save_settings' );
		$input = isset( $_POST['queryseo'] ) ? map_deep( wp_unslash( (array) $_POST['queryseo'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by map_deep and again in save().
		$refused = QuerySEO_Settings::save( $input );
		$args    = array(
			'page'  => self::SLUG,
			'tab'   => 'settings',
			'saved' => '1',
		);
		if ( '' !== $refused ) {
			$args['base_taken'] = $refused;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Chooses the pillar of a topic by hand, or gives the choice back to QuerySEO.
	 */
	public static function set_pillar() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'queryseo' ) );
		}
		check_admin_referer( 'queryseo_set_pillar' );
		$pillar = isset( $_GET['pillar'] ) ? absint( $_GET['pillar'] ) : 0;
		$remove = isset( $_GET['remove'] ) ? absint( $_GET['remove'] ) : 0;
		$manual = get_option( QuerySEO_Analyzer::PILLARS_OPTION, array() );
		$manual = is_array( $manual ) ? array_map( 'intval', array_values( $manual ) ) : array();
		if ( $pillar ) {
			$manual[] = $pillar;
		}
		if ( $remove ) {
			$manual = array_diff( $manual, array( $remove ) );
		}
		update_option( QuerySEO_Analyzer::PILLARS_OPTION, array_values( array_unique( $manual ) ), false );
		QuerySEO_Analyzer::rebuild();
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'tab' => 'map' ), admin_url( 'admin.php' ) ) . '#qseo-' . ( $pillar ? $pillar : $remove ) );
		exit;
	}

	/**
	 * Moves a page to another topic, takes it out of the topics, joins two topics or undoes it.
	 */
	public static function override() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'queryseo' ) );
		}
		check_admin_referer( 'queryseo_override' );
		$op     = isset( $_GET['op'] ) ? sanitize_key( wp_unslash( $_GET['op'] ) ) : '';
		$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$target = isset( $_GET['target'] ) ? sanitize_text_field( wp_unslash( $_GET['target'] ) ) : '';
		$saved  = QuerySEO_Analyzer::overrides();

		if ( $id ) {
			if ( 'move' === $op && 'out' === $target ) {
				$saved['assign'][ $id ] = 0;
			} elseif ( 'move' === $op && absint( $target ) ) {
				$saved['assign'][ $id ] = absint( $target );
			} elseif ( 'merge' === $op && absint( $target ) ) {
				$saved['merge'][ $id ] = absint( $target );
			} elseif ( 'reset' === $op ) {
				unset( $saved['assign'][ $id ], $saved['merge'][ $id ] );
			}
			update_option( QuerySEO_Analyzer::OVERRIDES_OPTION, $saved, false );
			QuerySEO_Analyzer::rebuild();
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'tab' => 'map' ), admin_url( 'admin.php' ) ) . '#qseo-' . $id );
		exit;
	}

	/**
	 * Small form to move a page to another topic or take it out of the topics.
	 *
	 * @param array  $map  Map.
	 * @param int    $id   Page.
	 * @param string $lang Language of the page.
	 * @param int    $skip Pillar of the page's own topic.
	 * @param string $op   move or merge.
	 */
	private static function move_form( $map, $id, $lang, $skip, $op = 'move' ) {
		$options = array();
		foreach ( $map['groups'] as $group ) {
			if ( $group['lang'] === $lang && (int) $group['pillar'] !== (int) $skip ) {
				$options[ $group['pillar'] ] = $group['label'];
			}
		}
		if ( 'move' !== $op && ! $options ) {
			return;
		}
		?>
		<form class="qseo-move" method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="queryseo_override">
			<input type="hidden" name="op" value="<?php echo esc_attr( $op ); ?>">
			<input type="hidden" name="id" value="<?php echo esc_attr( (string) $id ); ?>">
			<?php wp_nonce_field( 'queryseo_override', '_wpnonce', false ); ?>
			<select name="target" aria-label="<?php echo esc_attr( 'merge' === $op ? __( 'Join with another topic', 'queryseo' ) : __( 'Move to another topic', 'queryseo' ) ); ?>">
				<option value=""><?php echo esc_html( 'merge' === $op ? __( 'Join with…', 'queryseo' ) : __( 'Move to…', 'queryseo' ) ); ?></option>
				<?php foreach ( $options as $pillar => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $pillar ); ?>"><?php echo esc_html( wp_html_excerpt( $label, 60, '…' ) ); ?></option>
				<?php endforeach; ?>
				<?php if ( 'move' === $op ) : ?>
					<option value="out"><?php esc_html_e( '— Take it out of the topics —', 'queryseo' ); ?></option>
				<?php endif; ?>
			</select>
			<noscript><button type="submit" class="button button-small"><?php esc_html_e( 'Apply', 'queryseo' ); ?></button></noscript>
		</form>
		<?php
	}

	/**
	 * Link that undoes your change on a page.
	 *
	 * @param int $id Page.
	 * @return string URL.
	 */
	private static function reset_url( $id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'queryseo_override',
					'op'     => 'reset',
					'id'     => (int) $id,
				),
				admin_url( 'admin-post.php' )
			),
			'queryseo_override'
		);
	}

	/**
	 * Tabs of the screen.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'summary'  => __( 'Summary', 'queryseo' ),
			'map'      => __( 'Pillars and clusters', 'queryseo' ),
			'cannibal' => __( 'Cannibalization', 'queryseo' ),
			'orphans'  => __( 'Orphan pages', 'queryseo' ),
			'listings' => __( 'Directory', 'queryseo' ),
			'settings' => __( 'Settings', 'queryseo' ),
		);
	}

	/**
	 * The screen.
	 */
	public static function render() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'summary'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'summary';
		}
		$map = QuerySEO_Analyzer::get_map();
		?>
		<div class="wrap qseo">
			<h1 class="qseo-title"><?php esc_html_e( 'QuerySEO', 'queryseo' ); ?> <span class="qseo-version"><?php echo esc_html( QUERYSEO_VERSION ); ?></span></h1>

			<div class="qseo-readonly">
				<?php if ( 'live' === QuerySEO_Settings::get()['links_mode'] || 'live' === QuerySEO_Settings::get()['hubs_mode'] || 'live' === QuerySEO_Settings::get()['schema_mode'] ) : ?>
					<strong><?php esc_html_e( 'Published.', 'queryseo' ); ?></strong>
					<?php esc_html_e( 'What you published is visible to everyone and to Google. The map is updated by itself once a day; analyze again after big changes.', 'queryseo' ); ?>
					<?php if ( 'noindex' === QuerySEO_Settings::get()['hubs_mode'] ) : ?>
						<?php esc_html_e( 'Directory pages are visible to everyone, but Google is told not to index them and they are not in any sitemap.', 'queryseo' ); ?>
					<?php endif; ?>
				<?php elseif ( 'noindex' === QuerySEO_Settings::get()['hubs_mode'] ) : ?>
					<strong><?php esc_html_e( 'Published without indexing.', 'queryseo' ); ?></strong>
					<?php esc_html_e( 'Directory pages are visible to everyone, but Google is told not to index them and they are not in any sitemap.', 'queryseo' ); ?>
				<?php elseif ( 'preview' === QuerySEO_Settings::get()['links_mode'] || 'preview' === QuerySEO_Settings::get()['hubs_mode'] || 'preview' === QuerySEO_Settings::get()['schema_mode'] ) : ?>
					<strong><?php esc_html_e( 'Preview mode.', 'queryseo' ); ?></strong>
					<?php esc_html_e( 'What is in preview is shown only to administrators. Visitors and Google see nothing. Your content is never changed.', 'queryseo' ); ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Map only.', 'queryseo' ); ?></strong>
					<?php esc_html_e( 'QuerySEO reads your site and shows you its map. It does not add links, create pages or change any content.', 'queryseo' ); ?>
				<?php endif; ?>
			</div>

			<div class="qseo-scanbar">
				<button type="button" class="button button-primary" id="qseo-scan"><?php echo esc_html( $map ? __( 'Analyze again', 'queryseo' ) : __( 'Analyze my site', 'queryseo' ) ); ?></button>
				<span class="qseo-scan-status" id="qseo-scan-status">
					<?php
					if ( $map ) {
						/* translators: %s: date and time of the last analysis. */
						echo esc_html( sprintf( __( 'Last analysis: %s', 'queryseo' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $map['generated'] ) ) );
					} else {
						esc_html_e( 'Your site has not been analyzed yet.', 'queryseo' );
					}
					?>
				</span>
				<span class="qseo-progress" id="qseo-progress" hidden><span></span></span>
			</div>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::SLUG, 'tab' => $key ), admin_url( 'admin.php' ) ) ); ?>" class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="qseo-body">
				<?php
				if ( 'settings' === $tab ) {
					self::render_settings();
				} elseif ( ! $map ) {
					echo '<p class="qseo-empty">' . esc_html__( 'Click "Analyze my site" to see the map. It only takes a few seconds and changes nothing.', 'queryseo' ) . '</p>';
				} else {
					call_user_func( array( __CLASS__, 'render_' . $tab ), $map );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Title of a page with links to view and edit it.
	 *
	 * @param array $map Map.
	 * @param int   $id  Post ID.
	 * @return string HTML.
	 */
	private static function page_link( $map, $id ) {
		if ( ! isset( $map['info'][ $id ] ) ) {
			return '';
		}
		$info  = $map['info'][ $id ];
		$title = '' !== $info['title'] ? $info['title'] : __( '(no title)', 'queryseo' );
		$html  = '<a href="' . esc_url( $info['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $title ) . '</a>';
		$edit  = get_edit_post_link( $id );
		if ( $edit ) {
			$html .= ' <a class="qseo-edit" href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'queryseo' ) . '</a>';
		}
		if ( '' !== $info['lang'] ) {
			$html .= ' <span class="qseo-lang">' . esc_html( strtoupper( $info['lang'] ) ) . '</span>';
		}
		return $html;
	}

	/**
	 * Yes / no mark.
	 *
	 * @param bool $yes Value.
	 * @return string HTML.
	 */
	private static function mark( $yes ) {
		return $yes
			? '<span class="qseo-yes" title="' . esc_attr__( 'Yes', 'queryseo' ) . '">✓</span>'
			: '<span class="qseo-no" title="' . esc_attr__( 'No', 'queryseo' ) . '">✗</span>';
	}

	/**
	 * Summary tab.
	 *
	 * @param array $map Map.
	 */
	private static function render_summary( $map ) {
		$totals    = $map['totals'];
		$to_pillar = 0;
		$from      = 0;
		foreach ( $map['groups'] as $group ) {
			foreach ( $group['clusters'] as $cluster ) {
				$to_pillar += $cluster['to_pillar'] ? 1 : 0;
				$from      += $cluster['from_pillar'] ? 1 : 0;
			}
		}
		$cards = array(
			array( $totals['items'], __( 'Pages read', 'queryseo' ), '' ),
			array( $totals['pillars'], __( 'Topics with a pillar page', 'queryseo' ), 'map' ),
			array( $totals['clusters'], __( 'Cluster pages', 'queryseo' ), 'map' ),
			array( $totals['loose'], __( 'Pages without a topic', 'queryseo' ), 'map' ),
			array( isset( $totals['sales'] ) ? $totals['sales'] : 0, __( 'Sales pages', 'queryseo' ), 'map' ),
			array( $totals['orphans'], __( 'Orphan pages', 'queryseo' ), 'orphans' ),
			array( $totals['cannibal'], __( 'Possible cannibalization', 'queryseo' ), 'cannibal' ),
		);
		?>
		<div class="qseo-cards">
			<?php foreach ( $cards as $card ) : ?>
				<div class="qseo-card">
					<span class="qseo-big"><?php echo esc_html( number_format_i18n( $card[0] ) ); ?></span>
					<?php if ( $card[2] ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::SLUG, 'tab' => $card[2] ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $card[1] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $card[1] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $totals['clusters'] ) : ?>
			<h2><?php esc_html_e( 'How well your topics are linked', 'queryseo' ); ?></h2>
			<table class="widefat striped qseo-table qseo-narrow">
				<tbody>
					<tr>
						<td><?php esc_html_e( 'Cluster pages that link to their pillar', 'queryseo' ); ?></td>
						<td><strong><?php echo esc_html( $to_pillar . ' / ' . $totals['clusters'] ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Cluster pages their pillar links to', 'queryseo' ); ?></td>
						<td><strong><?php echo esc_html( $from . ' / ' . $totals['clusters'] ); ?></strong></td>
					</tr>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'In a well-built topic both numbers are complete: every cluster links up to its pillar and the pillar links down to every cluster. The topic links block (in Settings) adds the ones that are missing, without changing your content.', 'queryseo' ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Pillars and clusters tab.
	 *
	 * @param array $map Map.
	 */
	private static function render_map( $map ) {
		echo '<p class="description">' . esc_html__( 'QuerySEO groups your pages by what they talk about, whatever their category, and suggests the most complete page of each topic as its pillar. If you disagree, choose another one: QuerySEO will keep your choice.', 'queryseo' ) . '</p>';
		if ( empty( $map['groups'] ) ) {
			echo '<p class="qseo-empty">' . esc_html__( 'No topics found yet. A topic needs at least two pages that talk about the same thing.', 'queryseo' ) . '</p>';
		}
		$overrides = QuerySEO_Analyzer::overrides();
		$moved     = isset( $map['moved'] ) ? $map['moved'] : array();
		foreach ( $map['groups'] as $group ) {
			$pillar = $group['pillar'];
			$info   = isset( $map['info'][ $pillar ] ) ? $map['info'][ $pillar ] : null;
			?>
			<div class="qseo-group" id="qseo-<?php echo esc_attr( (string) $pillar ); ?>">
				<h2>
					<span class="qseo-muted"><?php esc_html_e( 'Topic:', 'queryseo' ); ?></span>
					<?php echo esc_html( $group['label'] ); ?>
					<?php if ( '' !== $group['lang'] ) : ?>
						<span class="qseo-lang"><?php echo esc_html( strtoupper( $group['lang'] ) ); ?></span>
					<?php endif; ?>
					<span class="qseo-count">
						<?php
						/* translators: %d: number of cluster pages. */
						echo esc_html( sprintf( _n( '%d cluster', '%d clusters', count( $group['clusters'] ), 'queryseo' ), count( $group['clusters'] ) ) );
						?>
					</span>
					<?php self::move_form( $map, $pillar, $group['lang'], $pillar, 'merge' ); ?>
					<?php if ( isset( $overrides['merge'][ $pillar ] ) ) : ?>
						<a class="qseo-small" href="<?php echo esc_url( self::reset_url( $pillar ) ); ?>"><?php esc_html_e( 'Undo join', 'queryseo' ); ?></a>
					<?php endif; ?>
				</h2>
				<table class="widefat qseo-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Page', 'queryseo' ); ?></th>
							<th><?php esc_html_e( 'Role', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Words', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Links in', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Links to the pillar', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Pillar links here', 'queryseo' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( $info ) : ?>
							<tr class="qseo-pillar-row">
								<td><?php echo wp_kses_post( self::page_link( $map, $pillar ) ); ?></td>
								<td>
									<strong><?php esc_html_e( 'Pillar', 'queryseo' ); ?></strong>
									<span class="qseo-muted"><?php echo esc_html( $group['auto'] ? __( '(suggested)', 'queryseo' ) : __( '(your choice)', 'queryseo' ) ); ?></span>
								</td>
								<td class="num"><?php echo esc_html( number_format_i18n( $info['words'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $info['inbound'] ) ); ?></td>
								<td class="num">—</td>
								<td class="num">—</td>
								<td>
									<?php if ( ! $group['auto'] ) : ?>
										<a href="<?php echo esc_url( self::pillar_url( $pillar, true ) ); ?>"><?php esc_html_e( 'Let QuerySEO choose', 'queryseo' ); ?></a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
						<?php foreach ( $group['clusters'] as $cluster ) : ?>
							<?php $cinfo = $map['info'][ $cluster['id'] ]; ?>
							<tr>
								<td><?php echo wp_kses_post( self::page_link( $map, $cluster['id'] ) ); ?></td>
								<td id="qseo-<?php echo esc_attr( (string) $cluster['id'] ); ?>"><?php esc_html_e( 'Cluster', 'queryseo' ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $cinfo['words'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $cinfo['inbound'] ) ); ?></td>
								<td class="num"><?php echo wp_kses_post( self::mark( $cluster['to_pillar'] ) ); ?></td>
								<td class="num"><?php echo wp_kses_post( self::mark( $cluster['from_pillar'] ) ); ?></td>
								<td class="qseo-actions">
									<a href="<?php echo esc_url( self::pillar_url( $cluster['id'] ) ); ?>"><?php esc_html_e( 'Make it the pillar', 'queryseo' ); ?></a>
									<?php self::move_form( $map, $cluster['id'], $group['lang'], $pillar ); ?>
									<?php if ( in_array( $cluster['id'], $moved, true ) ) : ?>
										<span class="qseo-muted"><?php esc_html_e( 'Moved by you.', 'queryseo' ); ?></span>
										<a href="<?php echo esc_url( self::reset_url( $cluster['id'] ) ); ?>"><?php esc_html_e( 'Undo', 'queryseo' ); ?></a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}

		if ( ! empty( $map['sales'] ) ) {
			?>
			<div class="qseo-group">
				<h2><?php esc_html_e( 'Sales pages', 'queryseo' ); ?> <span class="qseo-count"><?php echo esc_html( number_format_i18n( count( $map['sales'] ) ) ); ?></span></h2>
				<p class="description"><?php esc_html_e( 'Pages with a buy button. They are not pillars of a topic: your articles should send readers to them. The more relevant articles link to a sales page, the better.', 'queryseo' ); ?></p>
				<table class="widefat striped qseo-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Page', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Words', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Links in', 'queryseo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $map['sales'] as $id ) : ?>
							<tr>
								<td><?php echo wp_kses_post( self::page_link( $map, $id ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $map['info'][ $id ]['words'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $map['info'][ $id ]['inbound'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}

		if ( ! empty( $map['loose'] ) ) {
			?>
			<div class="qseo-group">
				<h2><?php esc_html_e( 'Pages without a topic', 'queryseo' ); ?> <span class="qseo-count"><?php echo esc_html( number_format_i18n( count( $map['loose'] ) ) ); ?></span></h2>
				<p class="description"><?php esc_html_e( 'Pages that do not share a topic with any other page, such as legal pages or contact. That is normal for them; if an important article appears here, it may need sister articles or the topic precision in Settings may be too strict.', 'queryseo' ); ?></p>
				<table class="widefat striped qseo-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Page', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Words', 'queryseo' ); ?></th>
							<th class="num"><?php esc_html_e( 'Links in', 'queryseo' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $map['loose'] as $id ) : ?>
							<tr id="qseo-<?php echo esc_attr( (string) $id ); ?>">
								<td><?php echo wp_kses_post( self::page_link( $map, $id ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $map['info'][ $id ]['words'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $map['info'][ $id ]['inbound'] ) ); ?></td>
								<td class="qseo-actions"><?php self::move_form( $map, $id, $map['info'][ $id ]['lang'], 0 ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}

		if ( ! empty( $map['excluded'] ) ) {
			?>
			<div class="qseo-group">
				<h2><?php esc_html_e( 'Taken out of the topics by you', 'queryseo' ); ?> <span class="qseo-count"><?php echo esc_html( number_format_i18n( count( $map['excluded'] ) ) ); ?></span></h2>
				<table class="widefat striped qseo-table">
					<tbody>
						<?php foreach ( $map['excluded'] as $id ) : ?>
							<tr id="qseo-<?php echo esc_attr( (string) $id ); ?>">
								<td><?php echo wp_kses_post( self::page_link( $map, $id ) ); ?></td>
								<td><a href="<?php echo esc_url( self::reset_url( $id ) ); ?>"><?php esc_html_e( 'Let QuerySEO place it again', 'queryseo' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}

		if ( ! empty( $map['thin'] ) ) {
			echo '<p class="qseo-muted">';
			/* translators: %d: number of pages. */
			echo esc_html( sprintf( _n( '%d page has fewer than 50 words and is not grouped into topics.', '%d pages have fewer than 50 words and are not grouped into topics.', count( $map['thin'] ), 'queryseo' ), count( $map['thin'] ) ) );
			echo '</p>';
		}
	}

	/**
	 * URL that marks a page as pillar, or gives the choice back to QuerySEO.
	 *
	 * @param int  $id     Post ID.
	 * @param bool $remove Give the choice back.
	 * @return string
	 */
	private static function pillar_url( $id, $remove = false ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'                       => 'queryseo_set_pillar',
					( $remove ? 'remove' : 'pillar' ) => (int) $id,
				),
				admin_url( 'admin-post.php' )
			),
			'queryseo_set_pillar'
		);
	}

	/**
	 * Cannibalization tab.
	 *
	 * @param array $map Map.
	 */
	private static function render_cannibal( $map ) {
		if ( empty( $map['cannibal'] ) ) {
			echo '<p class="qseo-good">' . esc_html__( 'No pages compete with each other. Every search has a single page.', 'queryseo' ) . '</p>';
			return;
		}
		?>
		<p class="description"><?php esc_html_e( 'These pages may be competing for the same search in Google. Decide which one is the main page: the other should link to it and target a different, more specific search. QuerySEO never merges, deletes or redirects pages for you.', 'queryseo' ); ?></p>
		<table class="widefat striped qseo-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Page', 'queryseo' ); ?></th>
					<th><?php esc_html_e( 'Competes with', 'queryseo' ); ?></th>
					<th><?php esc_html_e( 'Why', 'queryseo' ); ?></th>
					<th><?php esc_html_e( 'Suggested main page', 'queryseo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $map['cannibal'] as $pair ) : ?>
					<tr>
						<td><?php echo wp_kses_post( self::page_link( $map, $pair['a'] ) ); ?></td>
						<td><?php echo wp_kses_post( self::page_link( $map, $pair['b'] ) ); ?></td>
						<td>
							<?php
							$why = array();
							foreach ( $pair['reasons'] as $reason ) {
								if ( 'keyword' === $reason[0] ) {
									/* translators: %s: focus keyword. */
									$why[] = sprintf( __( 'Same focus keyword: "%s"', 'queryseo' ), $reason[1] );
								} else {
									/* translators: %d: percentage of title words in common. */
									$why[] = sprintf( __( 'Very similar titles (%d%% of words in common)', 'queryseo' ), (int) $reason[1] );
								}
							}
							echo esc_html( implode( ' · ', $why ) );
							?>
						</td>
						<td><?php echo esc_html( isset( $map['info'][ $pair['main'] ] ) ? $map['info'][ $pair['main'] ]['title'] : '' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Orphan pages tab.
	 *
	 * @param array $map Map.
	 */
	private static function render_orphans( $map ) {
		if ( empty( $map['orphans'] ) ) {
			echo '<p class="qseo-good">' . esc_html__( 'Every page receives at least one link from another page of your site.', 'queryseo' ) . '</p>';
			return;
		}
		?>
		<p class="description"><?php esc_html_e( 'No other page of your site links to these pages from its content. Google finds them harder and gives them less weight. Menus and widgets are not counted.', 'queryseo' ); ?></p>
		<table class="widefat striped qseo-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Page', 'queryseo' ); ?></th>
					<th><?php esc_html_e( 'Type', 'queryseo' ); ?></th>
					<th class="num"><?php esc_html_e( 'Words', 'queryseo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $map['orphans'] as $id ) : ?>
					<?php
					$info   = $map['info'][ $id ];
					$object = get_post_type_object( $info['type'] );
					?>
					<tr>
						<td><?php echo wp_kses_post( self::page_link( $map, $id ) ); ?></td>
						<td><?php echo esc_html( $object ? $object->labels->singular_name : $info['type'] ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $info['words'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Directory tab: listings by category and city.
	 *
	 * @param array $map Map.
	 */
	private static function render_listings( $map ) {
		if ( empty( $map['directory'] ) ) {
			echo '<p class="qseo-empty">' . esc_html__( 'No directory or catalog content is selected. Choose it in Settings, for example the records of Paco Live Search & Directory.', 'queryseo' ) . '</p>';
			return;
		}
		$settings = QuerySEO_Settings::get();
		$min      = (int) $settings['min_listings'];
		?>
		<p class="description">
			<?php
			/* translators: %d: minimum number of listings. */
			echo esc_html( sprintf( __( 'These are the pillar and cluster pages QuerySEO will be able to create for your listings. Only those with at least %d listings will be shown to Google; the rest stay out to protect your site.', 'queryseo' ), $min ) );
			?>
		</p>
		<?php
		foreach ( $map['directory'] as $type => $entry ) {
			?>
			<div class="qseo-group">
				<h2><?php echo esc_html( $entry['label'] ); ?> <span class="qseo-count"><?php echo esc_html( number_format_i18n( $entry['total'] ) ); ?></span></h2>
				<p>
					<?php
					/* translators: 1: category field, 2: city field. */
					echo esc_html( sprintf( __( 'Category: %1$s · City: %2$s', 'queryseo' ), '' !== $entry['tax_label'] ? $entry['tax_label'] : __( 'none', 'queryseo' ), '' !== $entry['loc_label'] ? $entry['loc_label'] : __( 'not chosen (see Settings)', 'queryseo' ) ) );
					?>
					<br>
					<?php
					/* translators: %d: number of pages. */
					echo esc_html( sprintf( _n( '%d possible page with enough listings.', '%d possible pages with enough listings.', $entry['indexable'], 'queryseo' ), $entry['indexable'] ) );
					if ( $entry['no_term'] || $entry['no_location'] ) {
						echo ' ';
						/* translators: 1: listings without category, 2: listings without city. */
						echo esc_html( sprintf( __( 'Without category: %1$d · without city: %2$d.', 'queryseo' ), $entry['no_term'], $entry['no_location'] ) );
					}
					?>
				</p>
				<div class="qseo-columns">
					<?php
					$with_urls = 'off' !== $settings['hubs_mode'] && QuerySEO_Hubs::index()['type'] === $type;
					$cat_urls  = array();
					$loc_urls  = array();
					$combo_urls = array();
					$combos    = array();
					foreach ( $entry['combos'] as $combo => $count ) {
						$parts = explode( "\n", $combo );
						/* translators: 1: category, 2: city. */
						$label            = sprintf( __( '%1$s in %2$s', 'queryseo' ), $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
						$combos[ $label ] = $count;
						if ( $with_urls ) {
							$combo_urls[ $label ] = QuerySEO_Hubs::url( sanitize_title( $parts[0] ), sanitize_title( isset( $parts[1] ) ? $parts[1] : '' ) );
						}
					}
					if ( $with_urls ) {
						foreach ( array_keys( $entry['terms'] ) as $name ) {
							$cat_urls[ $name ] = QuerySEO_Hubs::url( sanitize_title( $name ) );
						}
						foreach ( array_keys( $entry['locations'] ) as $name ) {
							$loc_urls[ $name ] = QuerySEO_Hubs::url( sanitize_title( $name ) );
						}
					}
					self::count_table( __( 'By category', 'queryseo' ), $entry['terms'], $min, $cat_urls );
					self::count_table( __( 'By city', 'queryseo' ), $entry['locations'], $min, $loc_urls );
					self::count_table( __( 'Category in city', 'queryseo' ), $combos, $min, $combo_urls );
					?>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * A small table of names and listing counts.
	 *
	 * @param string $title  Title.
	 * @param array  $counts Name => count.
	 * @param int    $min    Minimum to be shown to Google.
	 */
	private static function count_table( $title, $counts, $min, $urls = array() ) {
		?>
		<div>
			<h3><?php echo esc_html( $title ); ?></h3>
			<?php if ( empty( $counts ) ) : ?>
				<p class="qseo-muted"><?php esc_html_e( 'Nothing yet.', 'queryseo' ); ?></p>
			<?php else : ?>
				<table class="widefat striped qseo-table">
					<tbody>
						<?php foreach ( array_slice( $counts, 0, 30, true ) as $name => $count ) : ?>
							<tr class="<?php echo $count >= $min ? '' : 'qseo-below'; ?>">
								<td>
									<?php if ( isset( $urls[ $name ] ) ) : ?>
										<a href="<?php echo esc_url( $urls[ $name ] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $name ); ?>
									<?php endif; ?>
								</td>
								<td class="num"><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
								<td><?php echo $count >= $min ? esc_html__( 'For Google', 'queryseo' ) : esc_html__( 'Too few', 'queryseo' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( count( $counts ) > 30 ) : ?>
					<p class="qseo-muted">
						<?php
						/* translators: %d: number of rows not shown. */
						echo esc_html( sprintf( __( 'and %d more', 'queryseo' ), count( $counts ) - 30 ) );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings tab.
	 */
	private static function render_settings() {
		$settings  = QuerySEO_Settings::get();
		$available = QuerySEO_Settings::available_types();
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Settings saved. Analyze your site again to update the map.', 'queryseo' ) . '</p></div>';
		}
		$taken = isset( $_GET['base_taken'] ) ? sanitize_title( wp_unslash( $_GET['base_taken'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( '' !== $taken ) {
			$what = QuerySEO_Settings::base_conflict( $taken );
			if ( '' !== $what ) {
				echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'The address of the directory was not changed.', 'queryseo' ) . '</strong> ';
				/* translators: 1: word chosen for the address, 2: what already uses it, 3: word kept. */
				echo esc_html( sprintf( __( '"%1$s" is already used by %2$s. Directory pages with that word would take over those addresses, so QuerySEO kept "%3$s". Choose another word.', 'queryseo' ), $taken, $what, QuerySEO_Settings::get()['hub_base'] ) );
				echo '</p></div>';
			}
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="queryseo_save_settings">
			<?php wp_nonce_field( 'queryseo_save_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Content to analyze', 'queryseo' ); ?></th>
					<td>
						<?php foreach ( $available as $name => $label ) : ?>
							<label class="qseo-check">
								<input type="checkbox" name="queryseo[post_types][]" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, (array) $settings['post_types'], true ) ); ?>>
								<?php echo esc_html( $label ); ?>
								<?php if ( ! in_array( $name, QuerySEO_Settings::article_types(), true ) ) : ?>
									<span class="qseo-muted"><?php esc_html_e( '(listings)', 'queryseo' ); ?></span>
								<?php endif; ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Posts and pages are grouped by topic. Any other type is treated as directory or catalog listings.', 'queryseo' ); ?></p>
					</td>
				</tr>
				<?php foreach ( QuerySEO_Settings::listing_types() as $type ) : ?>
					<?php
					$sources = QuerySEO_Settings::location_sources( $type );
					$current = QuerySEO_Settings::location_source( $type );
					?>
					<tr>
						<th scope="row">
							<?php
							/* translators: %s: content type name. */
							echo esc_html( sprintf( __( 'City field of %s', 'queryseo' ), isset( $available[ $type ] ) ? $available[ $type ] : $type ) );
							?>
						</th>
						<td>
							<select name="queryseo[location][<?php echo esc_attr( $type ); ?>]">
								<option value=""><?php esc_html_e( 'None', 'queryseo' ); ?></option>
								<?php foreach ( $sources as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'The field that holds the city or area of each listing. QuerySEO guesses it from its name; change it if the guess is wrong.', 'queryseo' ); ?></p>
						</td>
					</tr>
					<?php $schema = QuerySEO_Settings::schema_type( $type ); ?>
					<tr>
						<th scope="row">
							<label for="qseo-schema-<?php echo esc_attr( $type ); ?>">
								<?php
								/* translators: %s: content type name. */
								echo esc_html( sprintf( __( 'What your %s are', 'queryseo' ), isset( $available[ $type ] ) ? $available[ $type ] : $type ) );
								?>
							</label>
						</th>
						<td class="qseo-schema">
							<select id="qseo-schema-<?php echo esc_attr( $type ); ?>" class="qseo-schema-type" name="queryseo[schema_types][<?php echo esc_attr( $type ); ?>][type]">
								<?php foreach ( QuerySEO_Settings::schema_kinds() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $schema['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="qseo-schema-business" <?php echo 'LocalBusiness' === $schema['type'] ? '' : 'hidden'; ?>>
								<label for="qseo-business-<?php echo esc_attr( $type ); ?>"><?php esc_html_e( 'Kind of business:', 'queryseo' ); ?></label>
								<select id="qseo-business-<?php echo esc_attr( $type ); ?>" name="queryseo[schema_types][<?php echo esc_attr( $type ); ?>][business]">
									<?php foreach ( QuerySEO_Settings::business_kinds() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $schema['business'], $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</span>
							<p class="description"><?php esc_html_e( 'Google reads this from the structured data of each listing. QuerySEO will fill it in with the fields of your listings; you choose it once for all of them.', 'queryseo' ); ?></p>
							<?php $field_sources = QuerySEO_Settings::location_sources( $type ); ?>
							<?php foreach ( QuerySEO_Settings::schema_kinds() as $kind => $kind_label ) : ?>
								<?php
								if ( '' === $kind ) {
									continue;
								}
								$prefix = 'queryseo[schema_types][' . $type . ']';
								?>
								<div class="qseo-schema-fields" data-kind="<?php echo esc_attr( $kind ); ?>" <?php echo $kind === $schema['type'] ? '' : 'hidden'; ?>>
									<p class="qseo-schema-fields-title"><?php esc_html_e( 'Which field fills each part. QuerySEO guessed them from their names, except the ratings, which you choose yourself. Change any that is wrong.', 'queryseo' ); ?></p>
									<table class="qseo-schema-map">
										<?php foreach ( QuerySEO_Settings::schema_fields( $kind ) as $field => $field_label ) : ?>
											<?php $field_id = 'qseo-f-' . $type . '-' . $kind . '-' . $field; ?>
											<tr>
												<th><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field_label ); ?></label></th>
												<td>
													<select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $prefix . '[fields][' . $kind . '][' . $field . ']' ); ?>">
														<option value=""><?php esc_html_e( '— Not used —', 'queryseo' ); ?></option>
														<?php foreach ( $field_sources as $source_key => $source_label ) : ?>
															<option value="<?php echo esc_attr( $source_key ); ?>" <?php selected( $schema['fields'][ $kind ][ $field ], $source_key ); ?>><?php echo esc_html( $source_label ); ?></option>
														<?php endforeach; ?>
													</select>
												</td>
											</tr>
										<?php endforeach; ?>
										<?php if ( isset( QuerySEO_Settings::schema_fields( $kind )['price'] ) ) : ?>
											<tr>
												<th><label for="<?php echo esc_attr( 'qseo-cur-' . $type . '-' . $kind ); ?>"><?php esc_html_e( 'Currency', 'queryseo' ); ?></label></th>
												<td><input type="text" id="<?php echo esc_attr( 'qseo-cur-' . $type . '-' . $kind ); ?>" class="qseo-currency" data-currency name="<?php echo esc_attr( $prefix . '[currency]' ); ?>" value="<?php echo esc_attr( $schema['currency'] ); ?>" maxlength="3" size="4" <?php disabled( $kind !== $schema['type'] ); ?>> <span class="description"><?php esc_html_e( 'Three letters: EUR, USD, MXN…', 'queryseo' ); ?></span></td>
											</tr>
										<?php endif; ?>
									</table>
									<?php if ( isset( QuerySEO_Settings::schema_fields( $kind )['rating'] ) ) : ?>
										<p class="description qseo-warn-text"><?php esc_html_e( 'Ratings: use them only if they come from real users of your site, and fill in both fields. Google penalises made-up ratings; without both fields QuerySEO leaves them out.', 'queryseo' ); ?></p>
									<?php endif; ?>
									<?php if ( ! $field_sources ) : ?>
										<p class="description"><?php esc_html_e( 'No fields found for this content. QuerySEO reads the fields of Paco Live Search & Directory, Advanced Custom Fields and the taxonomies.', 'queryseo' ); ?></p>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="qseo-min"><?php esc_html_e( 'Minimum listings per page', 'queryseo' ); ?></label></th>
					<td>
						<input type="number" id="qseo-min" name="queryseo[min_listings]" min="1" max="50" value="<?php echo esc_attr( (string) $settings['min_listings'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'A category or city page is only shown to Google when it has at least this many listings. Thin pages can hurt your whole site.', 'queryseo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qseo-links"><?php esc_html_e( 'Topic links', 'queryseo' ); ?></label></th>
					<td>
						<select id="qseo-links" name="queryseo[links_mode]">
							<option value="off" <?php selected( $settings['links_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'queryseo' ); ?></option>
							<option value="preview" <?php selected( $settings['links_mode'], 'preview' ); ?>><?php esc_html_e( 'Preview: only administrators see them', 'queryseo' ); ?></option>
							<option value="live" <?php selected( $settings['links_mode'], 'live' ); ?>><?php esc_html_e( 'Published: everyone and Google see them', 'queryseo' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Adds a block at the end of each page of a topic: clusters link to their pillar and to their closest sister pages, and the pillar lists its clusters. Links the text already has are skipped. In preview, visitors and Google see nothing.', 'queryseo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qseo-hubs"><?php esc_html_e( 'Directory pages', 'queryseo' ); ?></label></th>
					<td>
						<select id="qseo-hubs" name="queryseo[hubs_mode]">
							<option value="off" <?php selected( $settings['hubs_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'queryseo' ); ?></option>
							<option value="preview" <?php selected( $settings['hubs_mode'], 'preview' ); ?>><?php esc_html_e( 'Preview: only administrators see them', 'queryseo' ); ?></option>
							<option value="noindex" <?php selected( $settings['hubs_mode'], 'noindex' ); ?>><?php esc_html_e( 'Published without indexing: everyone sees them, Google does not index them', 'queryseo' ); ?></option>
							<option value="live" <?php selected( $settings['hubs_mode'], 'live' ); ?>><?php esc_html_e( 'Published: everyone and Google see them', 'queryseo' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'One page per category, per city and per category in a city, built from your listings, linked to each other and from every listing. In preview, visitors and Google get a "not found" page.', 'queryseo' ); ?></p>
						<p class="description"><?php esc_html_e( 'Published without indexing: visitors can open the pages and follow their links, but every page carries noindex and there is no sitemap. Useful to try them on your real site before letting Google in.', 'queryseo' ); ?></p>
						<?php if ( 'live' === $settings['hubs_mode'] ) : ?>
							<p>
								<?php esc_html_e( 'Sitemap of the pages with enough listings:', 'queryseo' ); ?>
								<a href="<?php echo esc_url( QuerySEO_Hubs::sitemap_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( QuerySEO_Hubs::sitemap_url() ); ?></a>
								<?php if ( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ) : ?>
									<span class="description"><?php esc_html_e( '(already added to the sitemap index of your SEO plugin)', 'queryseo' ); ?></span>
								<?php endif; ?>
							</p>
						<?php endif; ?>
						<p>
							<label for="qseo-base"><?php esc_html_e( 'Address:', 'queryseo' ); ?></label>
							<code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" id="qseo-base" name="queryseo[hub_base]" value="<?php echo esc_attr( $settings['hub_base'] ); ?>" class="regular-text" style="width:140px"><code>/…/</code>
						</p>
						<p class="description"><?php esc_html_e( 'Use a word of its own, not the one in the addresses of your listings, categories or pages: QuerySEO will not accept a word that is already in use.', 'queryseo' ); ?></p>
						<?php $base_conflict = QuerySEO_Settings::base_conflict( $settings['hub_base'] ); ?>
						<?php if ( '' !== $base_conflict ) : ?>
							<div class="notice notice-warning inline"><p>
								<?php
								/* translators: 1: word of the address, 2: what also uses it. */
								echo esc_html( sprintf( __( '"%1$s" is also used by %2$s. To protect those addresses, the directory pages are switched off until you choose another word.', 'queryseo' ), $settings['hub_base'], $base_conflict ) );
								?>
							</p></div>
						<?php endif; ?>
						<p>
							<label for="qseo-plural"><?php esc_html_e( 'Name of your listings in titles:', 'queryseo' ); ?></label>
							<input type="text" id="qseo-plural" name="queryseo[hub_plural]" value="<?php echo esc_attr( $settings['hub_plural'] ); ?>" class="regular-text" style="width:180px" placeholder="<?php esc_attr_e( 'e.g. Businesses', 'queryseo' ); ?>">
							<span class="description"><?php esc_html_e( 'Used in city pages: "Businesses in Murcia".', 'queryseo' ); ?></span>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qseo-schema-mode"><?php esc_html_e( 'Structured data of listings', 'queryseo' ); ?></label></th>
					<td>
						<select id="qseo-schema-mode" name="queryseo[schema_mode]">
							<option value="off" <?php selected( $settings['schema_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'queryseo' ); ?></option>
							<option value="preview" <?php selected( $settings['schema_mode'], 'preview' ); ?>><?php esc_html_e( 'Preview: only administrators see them', 'queryseo' ); ?></option>
							<option value="live" <?php selected( $settings['schema_mode'], 'live' ); ?>><?php esc_html_e( 'Published: everyone and Google see them', 'queryseo' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Each listing gets the structured data of what it is (chosen above, under each type of listing), filled with its fields. With Rank Math or Yoast SEO it goes inside their structured data and replaces the article they would add. In preview, only administrators get it: look at the source code of a listing while logged in.', 'queryseo' ); ?></p>
						<?php if ( class_exists( 'QueryPress_Pro_SEO' ) ) : ?>
							<p class="description"><?php esc_html_e( 'QueryPress Pro is active: on the listings QuerySEO describes, its structured data steps aside, so Google gets a single description. Where QuerySEO adds nothing, QueryPress Pro keeps working as before.', 'queryseo' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qseo-precision"><?php esc_html_e( 'Topic precision', 'queryseo' ); ?></label></th>
					<td>
						<select id="qseo-precision" name="queryseo[topic_precision]">
							<option value="broad" <?php selected( $settings['topic_precision'], 'broad' ); ?>><?php esc_html_e( 'Broad: fewer, bigger topics', 'queryseo' ); ?></option>
							<option value="normal" <?php selected( $settings['topic_precision'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'queryseo' ); ?></option>
							<option value="strict" <?php selected( $settings['topic_precision'], 'strict' ); ?>><?php esc_html_e( 'Strict: more, smaller topics', 'queryseo' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'How similar two pages must be to belong to the same topic.', 'queryseo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qseo-overlap"><?php esc_html_e( 'Similar titles from', 'queryseo' ); ?></label></th>
					<td>
						<input type="number" id="qseo-overlap" name="queryseo[title_overlap]" min="30" max="95" value="<?php echo esc_attr( (string) $settings['title_overlap'] ); ?>" class="small-text"> %
						<p class="description"><?php esc_html_e( 'Two titles with this share of words in common are flagged as possible cannibalization. Lower it to find more cases.', 'queryseo' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}
}
