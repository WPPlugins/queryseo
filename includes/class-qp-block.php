<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Live Search" block for the block editor.
 *
 * It is a server-rendered block: the page saves only its options, and the search is
 * printed with the same code as the [querypress] shortcode. So everything that works
 * with the shortcode (live search, filters, add-ons) works the same with the block.
 */
class QueryPress_Block {

	const NAME          = 'querypress/search';
	const SCRIPT_HANDLE = 'querypress-block-editor';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			self::SCRIPT_HANDLE,
			QUERYPRESS_URL . 'blocks/search/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-server-side-render' ),
			QUERYPRESS_VERSION,
			true
		);
		wp_set_script_translations( self::SCRIPT_HANDLE, 'paco-live-search' );
		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.querypressBlock = ' . wp_json_encode( self::editor_data() ) . ';', 'before' );

		// The editor preview uses the same styles as the front end.
		if ( ! wp_style_is( QueryPress_Shortcode::STYLE_HANDLE, 'registered' ) ) {
			wp_register_style( QueryPress_Shortcode::STYLE_HANDLE, QUERYPRESS_URL . 'public/css/public.css', array(), QUERYPRESS_VERSION );
		}

		register_block_type(
			QUERYPRESS_PATH . 'blocks/search',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * What the "Search in" option of the block can offer.
	 *
	 * @return array
	 */
	private static function editor_data() {
		$types = array();
		foreach ( QueryPress_Plugin::get_search_post_types() as $type ) {
			$object = get_post_type_object( $type );
			if ( $object ) {
				$types[] = array(
					'value' => $type,
					'label' => $object->labels->name,
				);
			}
		}

		return array(
			'types'   => $types,
			'records' => (string) QueryPress_Plugin::get_setting( 'label_plural' ),
		);
	}

	/**
	 * Prints the search with the options of the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$atts = array(
			'show_filters'         => empty( $attributes['showFilters'] ) && isset( $attributes['showFilters'] ) ? 'no' : 'yes',
			'show_category_filter' => empty( $attributes['showCategoryFilter'] ) && isset( $attributes['showCategoryFilter'] ) ? 'no' : 'yes',
		);

		$source = isset( $attributes['source'] ) ? preg_replace( '/[^a-z0-9_,\-]/', '', strtolower( (string) $attributes['source'] ) ) : '';
		if ( '' !== $source ) {
			$atts['source'] = $source;
		}

		if ( '' === $source && ! empty( $attributes['category'] ) ) {
			// One slug, or several separated by commas (the Quick start page may use several).
			$slugs = array_filter( array_map( 'sanitize_title', explode( ',', (string) $attributes['category'] ) ) );
			if ( $slugs ) {
				$atts['category'] = implode( ',', $slugs );
			}
		}

		if ( ! empty( $attributes['perPage'] ) ) {
			$atts['per_page'] = max( 1, min( 100, absint( $attributes['perPage'] ) ) );
		}

		if ( isset( $attributes['form'] ) && in_array( $attributes['form'], array( 'wide', 'compact' ), true ) ) {
			$atts['form'] = $attributes['form'];
		}

		/**
		 * Filters the shortcode attributes used by the "Live Search" block.
		 *
		 * @param array $atts       Shortcode attributes.
		 * @param array $attributes Block attributes.
		 */
		$atts = (array) apply_filters( 'querypress_block_shortcode_atts', $atts, $attributes );

		$shortcode = '[' . QueryPress_Shortcode::TAG;
		foreach ( $atts as $key => $value ) {
			$key = sanitize_key( $key );
			if ( '' === $key || ! is_scalar( $value ) ) {
				continue;
			}
			$shortcode .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
		}
		$shortcode .= ']';

		// A full-width search without its own alignment uses the wide size of block themes.
		$extra = array();
		$width = QueryPress_Plugin::get_form_width( isset( $atts['form'] ) ? $atts['form'] : '' );
		if ( 'wide' === $width && empty( $attributes['align'] ) && QueryPress_Shortcode::use_wide_align() ) {
			$extra['class'] = 'alignwide';
		}

		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( $extra ) : 'class="wp-block-querypress-search' . ( $extra ? ' alignwide' : '' ) . '"';

		// Running it through do_shortcode() keeps the filters add-ons use on the shortcode (designs, layouts...).
		QueryPress_Shortcode::$in_block = true;
		$html                           = do_shortcode( $shortcode );
		QueryPress_Shortcode::$in_block = false;

		return '<div ' . $wrapper . '>' . $html . '</div>';
	}
}
