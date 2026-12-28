<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phone, Email and Website field types.
 *
 * Their values are clickable in the results and on the record page: a phone number calls,
 * an email opens the mail app and a website opens in a new tab. They use the same hooks
 * an add-on would use, so they are stored, indexed and searched like any other field.
 *
 * These three types were part of QueryPress Pro before version 1.3.0. The keys are the
 * same ("phone", "email", "url"), so fields created with the Pro keep working as they are.
 * While a QueryPress Pro older than 0.19.0 is active, it keeps handling them, so values
 * are never turned into links twice.
 */
class QueryPress_Field_Types {

	public static function init() {
		if ( ! self::is_handled_here() ) {
			return;
		}

		add_filter( 'querypress_field_types', array( __CLASS__, 'add_types' ), 5 );
		add_action( 'querypress_render_field_input', array( __CLASS__, 'render_input' ), 10, 4 );
		add_filter( 'querypress_sanitize_field_value', array( __CLASS__, 'sanitize' ), 10, 3 );
		add_filter( 'querypress_format_field_value', array( __CLASS__, 'format' ), 10, 3 );
		add_filter( 'querypress_field_value_html', array( __CLASS__, 'value_html' ), 10, 5 );
	}

	/**
	 * False while an older QueryPress Pro, which still brings these types, is active.
	 *
	 * @return bool
	 */
	public static function is_handled_here() {
		return ! ( defined( 'QUERYPRESS_PRO_VERSION' ) && version_compare( QUERYPRESS_PRO_VERSION, '0.19.0', '<' ) );
	}

	/**
	 * The three types (key => label).
	 *
	 * @return array
	 */
	public static function get_types() {
		return array(
			'phone' => __( 'Phone', 'paco-live-search' ),
			'email' => __( 'Email', 'paco-live-search' ),
			'url'   => __( 'Website', 'paco-live-search' ),
		);
	}

	/**
	 * Type key of a field when it is one of these three, otherwise ''.
	 *
	 * @param array $field Field definition.
	 * @return string
	 */
	private static function type_of( $field ) {
		$type = ( is_array( $field ) && isset( $field['type'] ) ) ? (string) $field['type'] : '';
		return array_key_exists( $type, self::get_types() ) ? $type : '';
	}

	/**
	 * Adds the types to the list in "Fields", right after Text and Number.
	 *
	 * @param array $types Existing types.
	 * @return array
	 */
	public static function add_types( $types ) {
		if ( ! is_array( $types ) ) {
			$types = array();
		}

		return array_merge( $types, self::get_types() );
	}

	/**
	 * Input in the record editor.
	 *
	 * @param array  $field Field definition.
	 * @param mixed  $value Saved value.
	 * @param string $id    HTML id.
	 * @param string $name  HTML name.
	 */
	public static function render_input( $field, $value, $id, $name ) {
		$type  = self::type_of( $field );
		$value = is_scalar( $value ) ? (string) $value : '';

		$inputs = array(
			'phone' => array( 'tel', __( 'e.g. +34 968 000 000', 'paco-live-search' ) ),
			'email' => array( 'email', __( 'e.g. info@example.com', 'paco-live-search' ) ),
			'url'   => array( 'url', __( 'e.g. https://example.com', 'paco-live-search' ) ),
		);

		if ( ! isset( $inputs[ $type ] ) ) {
			return;
		}

		printf(
			'<input type="%1$s" name="%2$s" id="%3$s" value="%4$s" class="regular-text" placeholder="%5$s">',
			esc_attr( $inputs[ $type ][0] ),
			esc_attr( $name ),
			esc_attr( $id ),
			esc_attr( $value ),
			esc_attr( $inputs[ $type ][1] )
		);
	}

	/**
	 * Cleans the value before it is saved. Values that are not valid are saved empty.
	 *
	 * @param string $value Value already cleaned as text.
	 * @param array  $field Field definition.
	 * @param string $raw   Original value.
	 * @return string
	 */
	public static function sanitize( $value, $field, $raw ) {
		$type = self::type_of( $field );
		$raw  = trim( (string) $raw );

		switch ( $type ) {
			case 'phone':
				// Only digits, spaces and + ( ) - . are kept.
				$phone = trim( preg_replace( '/[^0-9+()\-. ]/', '', $raw ) );
				return preg_match( '/\d/', $phone ) ? $phone : '';

			case 'email':
				$email = sanitize_email( $raw );
				return is_email( $email ) ? $email : '';

			case 'url':
				if ( '' === $raw ) {
					return '';
				}
				if ( ! preg_match( '#^https?://#i', $raw ) ) {
					$raw = 'https://' . $raw;
				}
				return (string) esc_url_raw( $raw, array( 'http', 'https' ) );
		}

		return $value;
	}

	/**
	 * Text shown for a website: "https://www.example.com/" becomes "example.com".
	 *
	 * @param string $text  Text to show.
	 * @param array  $field Field definition.
	 * @param string $raw   Saved value.
	 * @return string
	 */
	public static function format( $text, $field, $raw ) {
		$raw = trim( (string) $raw );

		if ( 'url' !== self::type_of( $field ) || '' === $raw ) {
			return $text;
		}

		$short = rtrim( (string) preg_replace( '#^https?://(www\.)?#i', '', $raw ), '/' );

		return str_replace( $raw, $short, $text );
	}

	/**
	 * Makes the value clickable in the results and on the record page.
	 *
	 * @param string $html    Escaped text of the value.
	 * @param array  $field   Field definition.
	 * @param string $raw     Saved value.
	 * @param string $context 'card' or 'single'.
	 * @param int    $post_id Record ID.
	 * @return string
	 */
	public static function value_html( $html, $field, $raw, $context, $post_id ) {
		$raw = trim( (string) $raw );

		if ( '' === $raw ) {
			return $html;
		}

		switch ( self::type_of( $field ) ) {
			case 'phone':
				$number = preg_replace( '/[^0-9+]/', '', $raw );
				if ( '' !== $number ) {
					return '<a class="qp-link qp-link-phone" href="' . esc_url( 'tel:' . $number, array( 'tel' ) ) . '">' . $html . '</a>';
				}
				break;

			case 'email':
				if ( is_email( $raw ) ) {
					return '<a class="qp-link qp-link-email" href="' . esc_url( 'mailto:' . $raw, array( 'mailto' ) ) . '">' . $html . '</a>';
				}
				break;

			case 'url':
				$url = esc_url( $raw, array( 'http', 'https' ) );
				if ( '' !== $url ) {
					return '<a class="qp-link qp-link-url" href="' . $url . '" target="_blank" rel="noopener nofollow">' . $html . '</a>';
				}
				break;
		}

		return $html;
	}
}
