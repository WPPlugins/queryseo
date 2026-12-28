<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page "Quick start": creates a ready-made directory from a template in one click.
 *
 * A template adds the fields it needs (it never changes or removes existing ones),
 * its categories, a few sample records and a page with the search. Sample records are
 * marked so they can be removed later with one button. Nothing runs on its own:
 * everything starts from a button on this page.
 */
class QueryPress_Setup {

	const PAGE        = 'querypress-start';
	const ACTION      = 'querypress_apply_template';
	const ACTION_DEL  = 'querypress_delete_samples';
	const SAMPLE_META = '_qp_sample'; // Not under the field prefix, so it never looks like a field value.

	public static function init() {
		// Priority 9, after the main menu: it appears right below "Fields".
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 9 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_' . self::ACTION_DEL, array( __CLASS__, 'handle_delete_samples' ) );
		add_action( 'admin_notices', array( __CLASS__, 'empty_site_notice' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			QueryPress_Plugin::MENU_SLUG,
			__( 'Quick start', 'paco-live-search' ),
			__( 'Quick start', 'paco-live-search' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Templates
	 * ------------------------------------------------------------------ */

	/**
	 * Money format for the sample data. Translators choose USD or EUR.
	 *
	 * @return array Prefix and suffix.
	 */
	private static function money() {
		/* translators: Currency used in the sample data of the quick start templates. Translate as "EUR" to show prices like "25 €", or keep "USD" to show "$ 25". */
		$currency = _x( 'USD', 'sample data currency', 'paco-live-search' );

		if ( 'EUR' === strtoupper( trim( $currency ) ) ) {
			return array(
				'prefix' => '',
				'suffix' => '€',
			);
		}

		return array(
			'prefix' => '$',
			'suffix' => '',
		);
	}

	/**
	 * Builds a field definition with the same keys the Fields screen uses.
	 */
	private static function field( $key, $label, $type, $searchable, $filterable, $prefix = '', $suffix = '' ) {
		return array(
			'key'          => $key,
			'label'        => $label,
			'type'         => $type,
			'options'      => array(),
			'searchable'   => (bool) $searchable,
			'filterable'   => (bool) $filterable,
			'show_in_card' => true,
			'prefix'       => $prefix,
			'suffix'       => $suffix,
		);
	}

	/**
	 * Builds a sample record.
	 */
	private static function record( $title, $content, $category, $values ) {
		return array(
			'title'    => $title,
			'content'  => $content,
			'category' => $category,
			'values'   => $values,
		);
	}

	/**
	 * All templates. Each one: title, description, icon, record names, URL base,
	 * page title, fields, categories and sample records.
	 *
	 * @return array
	 */
	public static function get_templates() {
		$money = self::money();

		$templates = array(
			'business'    => array(
				'title'       => __( 'Business directory', 'paco-live-search' ),
				'description' => __( 'Restaurants, shops and local services with city, address, phone, website and average price.', 'paco-live-search' ),
				'icon'        => 'dashicons-store',
				'singular'    => __( 'Business', 'paco-live-search' ),
				'plural'      => __( 'Businesses', 'paco-live-search' ),
				'slug'        => _x( 'businesses', 'URL base of the business directory template', 'paco-live-search' ),
				'page_title'  => __( 'Business directory', 'paco-live-search' ),
				'fields'      => array(
					self::field( 'city', __( 'City', 'paco-live-search' ), 'text', true, true ),
					self::field( 'address', __( 'Address', 'paco-live-search' ), 'text', true, false ),
					self::field( 'phone', __( 'Phone', 'paco-live-search' ), 'phone', false, false ),
					self::field( 'website', __( 'Website', 'paco-live-search' ), 'url', false, false ),
					self::field( 'price', __( 'Average price', 'paco-live-search' ), 'number', false, true, $money['prefix'], $money['suffix'] ),
				),
				'categories'  => array(
					'restaurants' => __( 'Restaurants', 'paco-live-search' ),
					'cafes'       => __( 'Cafés', 'paco-live-search' ),
					'shops'       => __( 'Shops', 'paco-live-search' ),
				),
				'records'     => array(
					self::record(
						__( 'The Olive Tree', 'paco-live-search' ),
						__( 'Mediterranean cooking with local produce and a quiet terrace.', 'paco-live-search' ),
						'restaurants',
						array(
							'city'    => 'Madrid',
							'address' => __( '12 Main Street', 'paco-live-search' ),
							'phone'   => '600 000 001',
							'website' => 'https://example.com/',
							'price'   => '28',
						)
					),
					self::record(
						__( 'Harbour Fish House', 'paco-live-search' ),
						__( 'Fresh fish and rice dishes a few steps from the port.', 'paco-live-search' ),
						'restaurants',
						array(
							'city'    => 'Valencia',
							'address' => __( '4 Harbour Road', 'paco-live-search' ),
							'phone'   => '600 000 002',
							'website' => 'https://example.org/',
							'price'   => '35',
						)
					),
					self::record(
						__( 'Corner Coffee Lab', 'paco-live-search' ),
						__( 'Specialty coffee, homemade cakes and fast wifi.', 'paco-live-search' ),
						'cafes',
						array(
							'city'    => 'Madrid',
							'address' => __( '3 Flower Square', 'paco-live-search' ),
							'phone'   => '600 000 003',
							'website' => 'https://example.net/',
							'price'   => '6',
						)
					),
					self::record(
						__( 'Sunrise Bakery', 'paco-live-search' ),
						__( 'Breakfasts, fresh bread and pastries every morning.', 'paco-live-search' ),
						'cafes',
						array(
							'city'    => 'Sevilla',
							'address' => __( '21 Market Street', 'paco-live-search' ),
							'phone'   => '600 000 004',
							'website' => 'https://example.com/',
							'price'   => '8',
						)
					),
					self::record(
						__( 'Green Leaf Market', 'paco-live-search' ),
						__( 'Organic fruit, vegetables and local products.', 'paco-live-search' ),
						'shops',
						array(
							'city'    => 'Valencia',
							'address' => __( '7 Garden Avenue', 'paco-live-search' ),
							'phone'   => '600 000 005',
							'website' => 'https://example.org/',
							'price'   => '15',
						)
					),
				),
			),
			'real_estate' => array(
				'title'       => __( 'Real estate listings', 'paco-live-search' ),
				'description' => __( 'Homes for sale or rent with city, price, bedrooms and area.', 'paco-live-search' ),
				'icon'        => 'dashicons-admin-home',
				'singular'    => __( 'Property', 'paco-live-search' ),
				'plural'      => __( 'Properties', 'paco-live-search' ),
				'slug'        => _x( 'properties', 'URL base of the real estate template', 'paco-live-search' ),
				'page_title'  => __( 'Properties', 'paco-live-search' ),
				'fields'      => array(
					self::field( 'city', __( 'City', 'paco-live-search' ), 'text', true, true ),
					self::field( 'price', __( 'Price', 'paco-live-search' ), 'number', false, true, $money['prefix'], $money['suffix'] ),
					self::field( 'bedrooms', __( 'Bedrooms', 'paco-live-search' ), 'number', false, true ),
					self::field( 'area', __( 'Area', 'paco-live-search' ), 'number', false, true, '', 'm²' ),
				),
				'categories'  => array(
					'for-sale' => __( 'For sale', 'paco-live-search' ),
					'for-rent' => __( 'For rent', 'paco-live-search' ),
				),
				'records'     => array(
					self::record(
						__( 'Bright apartment in the city centre', 'paco-live-search' ),
						__( 'Renovated apartment with a balcony, close to shops and transport.', 'paco-live-search' ),
						'for-sale',
						array(
							'city'     => 'Madrid',
							'price'    => '245000',
							'bedrooms' => '2',
							'area'     => '78',
						)
					),
					self::record(
						__( 'Family house with garden', 'paco-live-search' ),
						__( 'Quiet area, private garden and garage for two cars.', 'paco-live-search' ),
						'for-sale',
						array(
							'city'     => 'Valencia',
							'price'    => '389000',
							'bedrooms' => '4',
							'area'     => '160',
						)
					),
					self::record(
						__( 'Studio near the university', 'paco-live-search' ),
						__( 'Furnished studio, ideal for students. Utilities included.', 'paco-live-search' ),
						'for-rent',
						array(
							'city'     => 'Sevilla',
							'price'    => '650',
							'bedrooms' => '1',
							'area'     => '35',
						)
					),
					self::record(
						__( 'Penthouse with sea views', 'paco-live-search' ),
						__( 'Large terrace, two bathrooms and a shared pool.', 'paco-live-search' ),
						'for-rent',
						array(
							'city'     => 'Valencia',
							'price'    => '1450',
							'bedrooms' => '3',
							'area'     => '110',
						)
					),
				),
			),
			'catalog'     => array(
				'title'       => __( 'Product catalog', 'paco-live-search' ),
				'description' => __( 'Products with brand and price, to search and compare without an online shop.', 'paco-live-search' ),
				'icon'        => 'dashicons-cart',
				'singular'    => __( 'Product', 'paco-live-search' ),
				'plural'      => __( 'Products', 'paco-live-search' ),
				'slug'        => _x( 'products', 'URL base of the product catalog template', 'paco-live-search' ),
				'page_title'  => __( 'Product catalog', 'paco-live-search' ),
				'fields'      => array(
					self::field( 'brand', __( 'Brand', 'paco-live-search' ), 'text', true, true ),
					self::field( 'model', __( 'Model', 'paco-live-search' ), 'text', true, false ),
					self::field( 'price', __( 'Price', 'paco-live-search' ), 'number', false, true, $money['prefix'], $money['suffix'] ),
				),
				'categories'  => array(
					'electronics' => __( 'Electronics', 'paco-live-search' ),
					'home'        => __( 'Home', 'paco-live-search' ),
					'sport'       => __( 'Sport', 'paco-live-search' ),
				),
				'records'     => array(
					self::record(
						__( 'Wireless headphones', 'paco-live-search' ),
						__( 'Noise cancelling and up to 30 hours of battery.', 'paco-live-search' ),
						'electronics',
						array(
							'brand' => 'Sonora',
							'model' => 'S300',
							'price' => '89',
						)
					),
					self::record(
						__( 'Mechanical keyboard', 'paco-live-search' ),
						__( 'Compact layout with backlit keys.', 'paco-live-search' ),
						'electronics',
						array(
							'brand' => 'Keyline',
							'model' => 'K87',
							'price' => '69',
						)
					),
					self::record(
						__( 'Robot vacuum cleaner', 'paco-live-search' ),
						__( 'Maps your home and empties itself.', 'paco-live-search' ),
						'home',
						array(
							'brand' => 'Pulse',
							'model' => 'R2',
							'price' => '210',
						)
					),
					self::record(
						__( 'Running watch', 'paco-live-search' ),
						__( 'GPS, heart rate and a week of battery.', 'paco-live-search' ),
						'sport',
						array(
							'brand' => 'Summit',
							'model' => 'Trail 5',
							'price' => '165',
						)
					),
				),
			),
			'events'      => array(
				'title'       => __( 'Events and courses', 'paco-live-search' ),
				'description' => __( 'Workshops, talks and courses with city, date and price.', 'paco-live-search' ),
				'icon'        => 'dashicons-calendar-alt',
				'singular'    => __( 'Event', 'paco-live-search' ),
				'plural'      => __( 'Events', 'paco-live-search' ),
				'slug'        => _x( 'events', 'URL base of the events template', 'paco-live-search' ),
				'page_title'  => __( 'Events', 'paco-live-search' ),
				'fields'      => array(
					self::field( 'city', __( 'City', 'paco-live-search' ), 'text', true, true ),
					self::field( 'date', __( 'Date', 'paco-live-search' ), 'text', true, false ),
					self::field( 'price', __( 'Price', 'paco-live-search' ), 'number', false, true, $money['prefix'], $money['suffix'] ),
				),
				'categories'  => array(
					'workshops' => __( 'Workshops', 'paco-live-search' ),
					'talks'     => __( 'Talks', 'paco-live-search' ),
					'courses'   => __( 'Courses', 'paco-live-search' ),
				),
				'records'     => array(
					self::record(
						__( 'Photography workshop', 'paco-live-search' ),
						__( 'Learn to use light and composition in one afternoon.', 'paco-live-search' ),
						'workshops',
						array(
							'city'  => 'Madrid',
							'date'  => __( 'March 14', 'paco-live-search' ),
							'price' => '45',
						)
					),
					self::record(
						__( 'Talk: starting a small business', 'paco-live-search' ),
						__( 'Practical tips from people who have done it.', 'paco-live-search' ),
						'talks',
						array(
							'city'  => 'Sevilla',
							'date'  => __( 'April 2', 'paco-live-search' ),
							'price' => '0',
						)
					),
					self::record(
						__( 'Beginner web design course', 'paco-live-search' ),
						__( 'Four sessions to build your first website.', 'paco-live-search' ),
						'courses',
						array(
							'city'  => 'Valencia',
							'date'  => __( 'May 6', 'paco-live-search' ),
							'price' => '120',
						)
					),
					self::record(
						__( 'Cooking workshop', 'paco-live-search' ),
						__( 'Seasonal recipes, ready in under 30 minutes.', 'paco-live-search' ),
						'workshops',
						array(
							'city'  => 'Valencia',
							'date'  => __( 'June 10', 'paco-live-search' ),
							'price' => '35',
						)
					),
				),
			),
		);

		/**
		 * Lets add-ons add or change quick start templates.
		 *
		 * @param array $templates Templates keyed by ID.
		 */
		return apply_filters( 'querypress_setup_templates', $templates );
	}

	/* ---------------------------------------------------------------------
	 * State
	 * ------------------------------------------------------------------ */

	/**
	 * How many records exist in any status except trash and auto-draft.
	 */
	private static function count_records() {
		$counts = wp_count_posts( QueryPress_Plugin::CPT );
		$total  = 0;

		foreach ( array( 'publish', 'draft', 'pending', 'private', 'future' ) as $status ) {
			if ( isset( $counts->$status ) ) {
				$total += (int) $counts->$status;
			}
		}

		return $total;
	}

	/**
	 * IDs of the sample records created by a template.
	 */
	private static function get_sample_ids() {
		return get_posts(
			array(
				'post_type'      => QueryPress_Plugin::CPT,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only on this admin page, with few records.
				'meta_key'       => self::SAMPLE_META,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Apply
	 * ------------------------------------------------------------------ */

	/**
	 * Creates everything a template needs. Existing fields with the same key are kept
	 * as they are, and existing categories are reused.
	 *
	 * @param string $template_id Template key.
	 * @param array  $options     with_samples, with_page and with_names (booleans).
	 * @return array|WP_Error Summary: fields, categories, records, page_id.
	 */
	public static function apply_template( $template_id, $options ) {
		$templates = self::get_templates();

		if ( ! isset( $templates[ $template_id ] ) ) {
			return new WP_Error( 'querypress_no_template', __( 'That template does not exist.', 'paco-live-search' ) );
		}

		$tpl     = $templates[ $template_id ];
		$empty   = 0 === self::count_records();
		$summary = array(
			'fields'     => 0,
			'categories' => 0,
			'records'    => 0,
			'page_id'    => 0,
		);

		// 1. Fields: only add the ones that do not exist yet.
		$fields   = QueryPress_Plugin::get_fields();
		$existing = array();
		foreach ( $fields as $field ) {
			if ( isset( $field['key'] ) ) {
				$existing[ $field['key'] ] = true;
			}
		}

		$types = QueryPress_Plugin::get_field_types();
		foreach ( $tpl['fields'] as $field ) {
			if ( isset( $existing[ $field['key'] ] ) || ! isset( $types[ $field['type'] ] ) ) {
				continue;
			}
			$fields[]                  = $field;
			$existing[ $field['key'] ] = true;
			++$summary['fields'];
		}

		if ( $summary['fields'] > 0 ) {
			update_option( QueryPress_Plugin::OPTION_FIELDS, $fields, false );
		}

		// 2. Record names and URL base. The URL base only changes while there are no records,
		// so no existing address ever changes.
		if ( ! empty( $options['with_names'] ) ) {
			$stored = get_option( QueryPress_Plugin::OPTION_SETTINGS, array() );
			$stored = is_array( $stored ) ? $stored : array();

			$stored['label_singular'] = $tpl['singular'];
			$stored['label_plural']   = $tpl['plural'];

			$new_slug = sanitize_title( $tpl['slug'] );
			if ( $empty && '' !== $new_slug && QueryPress_Plugin::get_setting( 'slug' ) !== $new_slug ) {
				$stored['slug']        = $new_slug;
				$stored['needs_flush'] = 1;
			}

			update_option( QueryPress_Plugin::OPTION_SETTINGS, $stored, true );
		}

		// 3. Categories: reuse them if a category with that name already exists.
		$term_ids = array();
		foreach ( $tpl['categories'] as $cat_key => $cat_name ) {
			$found = term_exists( $cat_name, QueryPress_Plugin::TAXONOMY );

			if ( $found ) {
				$term_ids[ $cat_key ] = (int) ( is_array( $found ) ? $found['term_id'] : $found );
				continue;
			}

			$created = wp_insert_term( $cat_name, QueryPress_Plugin::TAXONOMY );
			if ( ! is_wp_error( $created ) ) {
				$term_ids[ $cat_key ] = (int) $created['term_id'];
				++$summary['categories'];
			}
		}

		// 4. Sample records, marked so they can be removed later.
		if ( ! empty( $options['with_samples'] ) ) {
			foreach ( $tpl['records'] as $record ) {
				$post_id = wp_insert_post(
					array(
						'post_type'    => QueryPress_Plugin::CPT,
						'post_status'  => 'publish',
						'post_title'   => $record['title'],
						'post_content' => $record['content'],
					),
					true
				);

				if ( is_wp_error( $post_id ) || ! $post_id ) {
					continue;
				}

				update_post_meta( $post_id, self::SAMPLE_META, 1 );

				foreach ( $record['values'] as $key => $value ) {
					update_post_meta( $post_id, QueryPress_Plugin::get_meta_key( $key ), wp_slash( (string) $value ) );
				}

				if ( isset( $term_ids[ $record['category'] ] ) ) {
					wp_set_object_terms( $post_id, array( $term_ids[ $record['category'] ] ), QueryPress_Plugin::TAXONOMY );
				}

				/** This action is documented in admin/class-qp-metaboxes.php */
				do_action( 'querypress_record_saved', $post_id );

				++$summary['records'];
			}
		}

		// 5. A page with the search. If the site already had records, the page only shows
		// the categories of this template, so other content does not get mixed in.
		if ( ! empty( $options['with_page'] ) ) {
			$shortcode = '[querypress]';
			$category  = '';

			if ( ! $empty ) {
				$slugs = array();
				foreach ( $term_ids as $term_id ) {
					$term = get_term( $term_id, QueryPress_Plugin::TAXONOMY );
					if ( $term && ! is_wp_error( $term ) && '' !== $term->slug ) {
						$slugs[] = $term->slug;
					}
				}
				if ( ! empty( $slugs ) ) {
					$category  = implode( ',', $slugs );
					$shortcode = '[querypress category="' . $category . '"]';
				}
			}

			// With the block editor the page gets the "Live Search" block, so whoever opens it
			// finds the block and its options. With the classic editor, the shortcode.
			if ( function_exists( 'use_block_editor_for_post_type' ) && use_block_editor_for_post_type( 'page' ) && function_exists( 'get_comment_delimited_block_content' ) ) {
				$content = get_comment_delimited_block_content( QueryPress_Block::NAME, '' !== $category ? array( 'category' => $category ) : array(), '' );
			} else {
				$content = "<!-- wp:shortcode -->\n" . $shortcode . "\n<!-- /wp:shortcode -->";
			}

			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $tpl['page_title'],
					'post_content' => $content,
				),
				true
			);

			if ( ! is_wp_error( $page_id ) && $page_id ) {
				$summary['page_id'] = (int) $page_id;

				// Use it as the results page if none was chosen yet.
				if ( ! QueryPress_Plugin::get_setting( 'results_page' ) ) {
					$stored                 = get_option( QueryPress_Plugin::OPTION_SETTINGS, array() );
					$stored                 = is_array( $stored ) ? $stored : array();
					$stored['results_page'] = (int) $page_id;
					update_option( QueryPress_Plugin::OPTION_SETTINGS, $stored, true );
				}
			}
		}

		/**
		 * Fires after a quick start template was applied.
		 *
		 * @param string $template_id Template key.
		 * @param array  $summary     What was created.
		 */
		do_action( 'querypress_template_applied', $template_id, $summary );

		return $summary;
	}

	/**
	 * Deletes the sample records. Fields, categories and pages are kept.
	 *
	 * @return int Records deleted.
	 */
	public static function delete_samples() {
		$deleted = 0;

		foreach ( self::get_sample_ids() as $post_id ) {
			if ( wp_delete_post( (int) $post_id, true ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/* ---------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------ */

	private static function require_cap() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'paco-live-search' ), '', array( 'response' => 403 ) );
		}
	}

	private static function back( $args ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_apply() {
		self::require_cap();
		check_admin_referer( self::ACTION, 'querypress_nonce' );

		$template_id = isset( $_POST['querypress_template'] ) ? sanitize_key( wp_unslash( $_POST['querypress_template'] ) ) : '';

		$result = self::apply_template(
			$template_id,
			array(
				'with_samples' => ! empty( $_POST['querypress_with_samples'] ),
				'with_page'    => ! empty( $_POST['querypress_with_page'] ),
				'with_names'   => ! empty( $_POST['querypress_with_names'] ),
			)
		);

		if ( is_wp_error( $result ) ) {
			self::back( array( 'qp_done' => 'error' ) );
		}

		self::back(
			array(
				'qp_done'    => 'ok',
				'qp_fields'  => (int) $result['fields'],
				'qp_records' => (int) $result['records'],
				'qp_page'    => (int) $result['page_id'],
			)
		);
	}

	public static function handle_delete_samples() {
		self::require_cap();
		check_admin_referer( self::ACTION_DEL, 'querypress_nonce' );

		self::back( array( 'qp_deleted' => self::delete_samples() ) );
	}

	/* ---------------------------------------------------------------------
	 * Notice on empty sites
	 * ------------------------------------------------------------------ */

	/**
	 * On the plugin's own screens, while there are no fields and no records,
	 * points to the quick start page. It disappears by itself once there is content.
	 */
	public static function empty_site_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		$page      = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is shown.
		$is_plugin = QueryPress_Plugin::CPT === $screen->post_type
			|| QueryPress_Plugin::TAXONOMY === $screen->taxonomy
			|| ( '' !== $page && 0 === strpos( $page, 'querypress' ) );

		if ( ! $is_plugin || self::PAGE === $page ) {
			return;
		}

		if ( ! empty( QueryPress_Plugin::get_fields() ) || self::count_records() > 0 ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Starting from scratch?', 'paco-live-search' ),
			esc_html__( 'Choose a template and get a working directory with fields, categories, sample records and a search page in one click.', 'paco-live-search' ),
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'Choose a template', 'paco-live-search' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	private static function render_result_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only shows the result of the redirect.
		if ( isset( $_GET['qp_deleted'] ) ) {
			$count = absint( $_GET['qp_deleted'] );
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of sample records deleted. */
						_n( '%d sample record deleted.', '%d sample records deleted.', $count, 'paco-live-search' ),
						$count
					)
				)
			);
			return;
		}

		$done = isset( $_GET['qp_done'] ) ? sanitize_key( wp_unslash( $_GET['qp_done'] ) ) : '';

		if ( 'error' === $done ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'That template does not exist.', 'paco-live-search' ) . '</p></div>';
			return;
		}

		if ( 'ok' !== $done ) {
			return;
		}

		$fields  = isset( $_GET['qp_fields'] ) ? absint( $_GET['qp_fields'] ) : 0;
		$records = isset( $_GET['qp_records'] ) ? absint( $_GET['qp_records'] ) : 0;
		$page_id = isset( $_GET['qp_page'] ) ? absint( $_GET['qp_page'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$parts = array(
			sprintf(
				/* translators: %d: number of fields created. */
				_n( '%d field created', '%d fields created', $fields, 'paco-live-search' ),
				$fields
			),
			sprintf(
				/* translators: %d: number of sample records created. */
				_n( '%d sample record', '%d sample records', $records, 'paco-live-search' ),
				$records
			),
		);

		echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Your directory is ready.', 'paco-live-search' ) . '</strong> ' . esc_html( implode( ' · ', $parts ) ) . '</p><p>';

		if ( $page_id && 'page' === get_post_type( $page_id ) ) {
			printf(
				'<a class="button button-primary" href="%1$s" target="_blank" rel="noopener">%2$s</a> ',
				esc_url( get_permalink( $page_id ) ),
				esc_html__( 'View the search page', 'paco-live-search' )
			);
		}

		printf(
			'<a class="button" href="%1$s">%2$s</a> <a class="button" href="%3$s">%4$s</a>',
			esc_url( admin_url( 'edit.php?post_type=' . QueryPress_Plugin::CPT ) ),
			esc_html__( 'Edit the records', 'paco-live-search' ),
			esc_url( admin_url( 'admin.php?page=' . QueryPress_Admin::PAGE_FIELDS ) ),
			esc_html__( 'Review the fields', 'paco-live-search' )
		);

		echo '</p></div>';
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$templates   = self::get_templates();
		$has_records = self::count_records() > 0;
		$has_fields  = ! empty( QueryPress_Plugin::get_fields() );
		$samples     = self::get_sample_ids();
		?>
		<div class="wrap querypress-start">
			<h1><?php esc_html_e( 'Quick start', 'paco-live-search' ); ?></h1>
			<?php self::render_result_notice(); ?>

			<p class="description" style="font-size:14px;max-width:760px">
				<?php esc_html_e( 'Pick what you want to build. The plugin creates the fields, the categories, a few sample records and a page with the search, so you can see it working right away and then adapt it.', 'paco-live-search' ); ?>
			</p>

			<?php if ( $has_fields || $has_records ) : ?>
				<div class="notice notice-warning inline"><p>
					<?php esc_html_e( 'You already have content. A template only adds what is missing: your fields, records and categories are never changed or deleted.', 'paco-live-search' ); ?>
				</p></div>
			<?php endif; ?>

			<style>
				.querypress-start .qp-tpl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;max-width:1100px;margin:20px 0}
				.querypress-start .qp-tpl{display:flex;flex-direction:column;gap:8px;padding:18px;background:#fff;border:1px solid #c3c4c7;border-radius:8px}
				.querypress-start .qp-tpl .dashicons{font-size:32px;width:32px;height:32px;color:#2271b1}
				.querypress-start .qp-tpl h2{margin:0;font-size:16px}
				.querypress-start .qp-tpl p{margin:0;color:#50575e;flex:1}
				.querypress-start .qp-tpl ul{margin:0;color:#50575e;font-size:12px}
				.querypress-start .qp-opts{max-width:1100px;padding:14px 18px;background:#fff;border:1px solid #c3c4c7;border-radius:8px}
				.querypress-start .qp-opts label{display:block;margin:6px 0}
			</style>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION, 'querypress_nonce' ); ?>

				<div class="qp-opts">
					<strong><?php esc_html_e( 'Options', 'paco-live-search' ); ?></strong>
					<label><input type="checkbox" name="querypress_with_samples" value="1" checked> <?php esc_html_e( 'Add sample records (you can delete them later with one click)', 'paco-live-search' ); ?></label>
					<label><input type="checkbox" name="querypress_with_page" value="1" <?php checked( ! $has_records ); ?>> <?php esc_html_e( 'Create a page with the search', 'paco-live-search' ); ?></label>
					<label><input type="checkbox" name="querypress_with_names" value="1" <?php checked( ! $has_records ); ?>> <?php esc_html_e( 'Use the record names of the template (for example "Business" and "Businesses")', 'paco-live-search' ); ?></label>
					<?php if ( $has_records ) : ?>
						<p class="description"><?php esc_html_e( 'The URL base of your records is not changed, because you already have records.', 'paco-live-search' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="qp-tpl-grid">
					<?php foreach ( $templates as $id => $tpl ) : ?>
						<div class="qp-tpl">
							<span class="dashicons <?php echo esc_attr( $tpl['icon'] ); ?>" aria-hidden="true"></span>
							<h2><?php echo esc_html( $tpl['title'] ); ?></h2>
							<p><?php echo esc_html( $tpl['description'] ); ?></p>
							<ul>
								<li>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: list of field names, e.g. "City, Price". */
											__( 'Fields: %s', 'paco-live-search' ),
											implode( ', ', wp_list_pluck( $tpl['fields'], 'label' ) )
										)
									);
									?>
								</li>
								<li>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: list of category names. */
											__( 'Categories: %s', 'paco-live-search' ),
											implode( ', ', $tpl['categories'] )
										)
									);
									?>
								</li>
							</ul>
							<p style="flex:0">
								<button type="submit" name="querypress_template" value="<?php echo esc_attr( $id ); ?>" class="button button-primary">
									<?php esc_html_e( 'Create this directory', 'paco-live-search' ); ?>
								</button>
							</p>
						</div>
					<?php endforeach; ?>
				</div>
			</form>

			<?php if ( ! empty( $samples ) ) : ?>
				<h2><?php esc_html_e( 'Sample records', 'paco-live-search' ); ?></h2>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of sample records. */
							_n( 'There is %d sample record. When you have added your own, delete it with this button. Fields, categories and pages are kept.', 'There are %d sample records. When you have added your own, delete them with this button. Fields, categories and pages are kept.', count( $samples ), 'paco-live-search' ),
							count( $samples )
						)
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Delete the sample records? This cannot be undone.', 'paco-live-search' ) ) ); ?>);">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_DEL ); ?>">
					<?php wp_nonce_field( self::ACTION_DEL, 'querypress_nonce' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Delete sample records', 'paco-live-search' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
