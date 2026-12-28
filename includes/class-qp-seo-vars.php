<?php
/**
 * Your fields as variables in the titles and descriptions of Rank Math and Yoast SEO.
 *
 * Paco Live Search does not print any SEO tag of its own here: it only gives the SEO
 * plugin the site already uses some extra variables, so each record can get a title
 * and a description built from its own data. Example in Rank Math:
 * "%title% in %qp_city% · %qp_price%". In Yoast SEO the same variable is %%qp_city%%.
 *
 * @package PacoLiveSearch
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QueryPress_SEO_Vars {

	const PREFIX = 'qp_';

	public static function init() {
		add_action( 'rank_math/vars/register_extra_replacements', array( __CLASS__, 'register_rank_math' ) );
		add_action( 'wpseo_register_extra_replacements', array( __CLASS__, 'register_yoast' ) );
	}

	/**
	 * Which supported SEO plugins are active.
	 *
	 * @return array List with 'rank_math' and/or 'yoast'.
	 */
	public static function active_plugins() {
		$active = array();
		if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
			$active[] = 'rank_math';
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			$active[] = 'yoast';
		}
		return $active;
	}

	/**
	 * The variables: one per field, plus the category and a summary.
	 *
	 * @return array name => array( 'label' => ..., 'description' => ..., 'field' => field key or '' )
	 */
	public static function get_vars() {
		$vars = array();

		foreach ( QueryPress_Plugin::get_fields() as $field ) {
			if ( empty( $field['key'] ) ) {
				continue;
			}
			$label = isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $field['key'];
			$name  = self::PREFIX . str_replace( '-', '_', $field['key'] );

			$vars[ $name ] = array(
				/* translators: %s: field label, for example "City". */
				'label'       => sprintf( __( 'Record field: %s', 'paco-live-search' ), $label ),
				/* translators: %s: field label, for example "City". */
				'description' => sprintf( __( 'The value of the "%s" field of the record, with its prefix and suffix.', 'paco-live-search' ), $label ),
				'field'       => $field['key'],
			);
		}

		// A field called "category" or "summary" keeps its own variable.
		$vars += array(
			self::PREFIX . 'category' => array(
				'label'       => __( 'Record category', 'paco-live-search' ),
				'description' => __( 'The first category of the record.', 'paco-live-search' ),
				'field'       => '',
			),
			self::PREFIX . 'summary'  => array(
				'label'       => __( 'Record summary', 'paco-live-search' ),
				'description' => __( 'The fields shown in the results card, one after another (for example "City: Murcia · Price: 20 €"). Useful for descriptions.', 'paco-live-search' ),
				'field'       => '',
			),
		);

		/**
		 * Lets you add or remove SEO variables.
		 *
		 * @param array $vars Variables: name => label, description and field key.
		 */
		return apply_filters( 'querypress_seo_vars', $vars );
	}

	/**
	 * Rank Math: %qp_city%.
	 */
	public static function register_rank_math() {
		if ( ! function_exists( 'rank_math_register_var_replacement' ) ) {
			return;
		}
		foreach ( self::get_vars() as $name => $var ) {
			rank_math_register_var_replacement(
				$name,
				array(
					'name'        => $var['label'],
					'description' => $var['description'],
					'variable'    => $name,
					'example'     => self::example( $name ),
				),
				function ( $args = null ) use ( $name ) {
					return QueryPress_SEO_Vars::value( $name, $args );
				}
			);
		}
	}

	/**
	 * A real value from one of the records, to show as the example in the SEO plugin
	 * settings. Only worked out in the admin, and only once per variable.
	 *
	 * @param string $name Variable name.
	 * @return string
	 */
	public static function example( $name ) {
		static $cache = array();

		if ( ! is_admin() ) {
			return '';
		}
		if ( isset( $cache[ $name ] ) ) {
			return $cache[ $name ];
		}

		$vars  = self::get_vars();
		$query = array(
			'post_type'              => QueryPress_Plugin::CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		if ( isset( $vars[ $name ] ) && '' !== $vars[ $name ]['field'] ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin only, one record, once per page load.
			$query['meta_query'] = array(
				array(
					'key'     => QueryPress_Plugin::get_meta_key( $vars[ $name ]['field'] ),
					'value'   => '',
					'compare' => '!=',
				),
			);
		}

		$ids            = get_posts( $query );
		$cache[ $name ] = empty( $ids ) ? '' : self::value( $name, get_post( $ids[0] ) );

		return $cache[ $name ];
	}

	/**
	 * Yoast SEO: %%qp_city%%.
	 */
	public static function register_yoast() {
		if ( ! function_exists( 'wpseo_register_var_replacement' ) ) {
			return;
		}
		foreach ( self::get_vars() as $name => $var ) {
			wpseo_register_var_replacement(
				$name,
				function ( $var_name = '', $args = null ) use ( $name ) {
					return QueryPress_SEO_Vars::value( $name, $args );
				},
				'advanced',
				$var['description']
			);
		}
	}

	/**
	 * The record the SEO plugin is building the title or description for.
	 *
	 * @param mixed $args What the SEO plugin passes (often the post).
	 * @return int Record ID, or 0 if it is not a record.
	 */
	private static function record_id( $args ) {
		$id = 0;

		if ( is_object( $args ) && isset( $args->ID ) ) {
			$id = (int) $args->ID;
		} elseif ( is_array( $args ) && isset( $args['ID'] ) ) {
			$id = (int) $args['ID'];
		}
		if ( ! $id && is_singular() ) {
			$id = (int) get_queried_object_id();
		}
		if ( ! $id ) {
			$id = (int) get_the_ID();
		}

		return ( $id && QueryPress_Plugin::CPT === get_post_type( $id ) ) ? $id : 0;
	}

	/**
	 * Plain text of a field value, for a title: normal spaces, no HTML.
	 */
	private static function field_text( $field, $post_id ) {
		$raw = get_post_meta( $post_id, QueryPress_Plugin::get_meta_key( $field['key'] ), true );
		if ( is_array( $raw ) ) {
			$raw = implode( ', ', array_filter( array_map( 'strval', $raw ) ) );
		}
		if ( '' === trim( (string) $raw ) ) {
			return '';
		}
		$text = QueryPress_Plugin::format_field_value( $field, $raw );
		$text = str_replace( "\xC2\xA0", ' ', wp_strip_all_tags( $text ) );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}

	/**
	 * Value of a variable for the current record. Empty outside the records.
	 *
	 * @param string $name Variable name, for example qp_city.
	 * @param mixed  $args What the SEO plugin passes.
	 * @return string
	 */
	public static function value( $name, $args = null ) {
		$post_id = self::record_id( $args );
		if ( ! $post_id ) {
			return '';
		}

		$value = '';
		$vars  = self::get_vars();

		if ( isset( $vars[ $name ] ) && '' !== $vars[ $name ]['field'] ) {
			$field = QueryPress_Plugin::get_field( $vars[ $name ]['field'] );
			if ( $field ) {
				$value = self::field_text( $field, $post_id );
			}
		} elseif ( self::PREFIX . 'category' === $name ) {
			$terms = get_the_terms( $post_id, QueryPress_Plugin::TAXONOMY );
			if ( is_array( $terms ) && ! empty( $terms ) ) {
				$value = $terms[0]->name;
			}
		} elseif ( self::PREFIX . 'summary' === $name ) {
			$parts = array();
			foreach ( QueryPress_Plugin::get_fields() as $field ) {
				if ( empty( $field['key'] ) || empty( $field['show_in_card'] ) ) {
					continue;
				}
				$text = self::field_text( $field, $post_id );
				if ( '' !== $text ) {
					$label   = isset( $field['label'] ) ? trim( $field['label'] ) : '';
					$parts[] = '' !== $label ? $label . ': ' . $text : $text;
				}
			}
			$value = implode( ' · ', $parts );
		}

		/**
		 * Lets you change the value of an SEO variable.
		 *
		 * @param string $value   Plain text.
		 * @param string $name    Variable name.
		 * @param int    $post_id Record ID.
		 */
		return (string) apply_filters( 'querypress_seo_var_value', $value, $name, $post_id );
	}

	/**
	 * Box on the Fields screen with the variables, written the way the active
	 * SEO plugin expects them. Shown only when Rank Math or Yoast is active.
	 */
	public static function render_admin_box() {
		$active = self::active_plugins();
		if ( empty( $active ) ) {
			return;
		}

		$is_rank_math = in_array( 'rank_math', $active, true );
		$wrap         = $is_rank_math ? '%' : '%%';
		$plugin_name  = $is_rank_math ? 'Rank Math' : 'Yoast SEO';
		$vars         = self::get_vars();
		?>
		<div class="card" style="max-width:100%;margin-top:20px;">
			<h2><?php esc_html_e( 'Your fields in your SEO titles', 'paco-live-search' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: SEO plugin name, Rank Math or Yoast SEO. */
					esc_html__( '%s can use these variables in the title and the description of your records, so each one gets its own, built from its data. Add them in the SEO title templates of your records, or in a single record.', 'paco-live-search' ),
					esc_html( $plugin_name )
				);
				?>
			</p>
			<div style="overflow-x:auto;">
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Variable', 'paco-live-search' ); ?></th>
							<th><?php esc_html_e( 'What it shows', 'paco-live-search' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $vars as $name => $var ) : ?>
							<tr>
								<td><code><?php echo esc_html( $wrap . $name . $wrap ); ?></code></td>
								<td><?php echo esc_html( $var['description'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="description">
				<?php
				$example_field = '';
				foreach ( $vars as $name => $var ) {
					if ( '' !== $var['field'] ) {
						$example_field = $wrap . $name . $wrap;
						break;
					}
				}
				$title_var = $is_rank_math ? '%title%' : '%%title%%';
				$sep_var   = $is_rank_math ? '%sep%' : '%%sep%%';
				$site_var  = $is_rank_math ? '%sitename%' : '%%sitename%%';
				if ( '' !== $example_field ) {
					printf(
						/* translators: %s: example title template. */
						esc_html__( 'Example of a title: %s', 'paco-live-search' ),
						'<code>' . esc_html( $title_var . ' · ' . $example_field . ' ' . $sep_var . ' ' . $site_var ) . '</code>'
					);
					echo '<br>';
				}
				printf(
					/* translators: %s: example description template. */
					esc_html__( 'Example of a description: %s', 'paco-live-search' ),
					'<code>' . esc_html( $wrap . self::PREFIX . 'summary' . $wrap ) . '</code>'
				);
				?>
			</p>
		</div>
		<?php
	}
}
