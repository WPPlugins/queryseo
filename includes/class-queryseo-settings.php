<?php
/**
 * Settings: which content is analysed and how listings are grouped.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings helper.
 */
class QuerySEO_Settings {

	const OPTION = 'queryseo_settings';

	/**
	 * Post types that hold articles and pages (grouped by topic).
	 *
	 * @return array
	 */
	public static function article_types() {
		return array( 'post', 'page' );
	}

	/**
	 * Public post types that can be analysed.
	 *
	 * @return array Name => label.
	 */
	public static function available_types() {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$types[ $type->name ] = $type->labels->name;
		}
		return $types;
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$types = array();
		foreach ( array_keys( self::available_types() ) as $name ) {
			$types[] = $name;
		}
		return array(
			'post_types'    => $types,
			'location'      => array(),
			'min_listings'  => 3,
			'title_overlap'   => 60,
			'topic_precision' => 'normal',
			'links_mode'      => 'off',
			'hubs_mode'       => 'off',
			'hub_base'        => self::default_base(),
			'hub_plural'      => '',
			'schema_types'    => array(),
			'schema_mode'     => 'off',
		);
	}

	/**
	 * What a listing can be in structured data.
	 *
	 * @return array Schema type => label.
	 */
	public static function schema_kinds() {
		return array(
			''                  => __( 'Nothing (no structured data)', 'queryseo' ),
			'LocalBusiness'     => __( 'Local business', 'queryseo' ),
			'Product'           => __( 'Product', 'queryseo' ),
			'RealEstateListing' => __( 'Property for sale or rent', 'queryseo' ),
			'Course'            => __( 'Course', 'queryseo' ),
		);
	}

	/**
	 * Kinds of local business, the most common ones of schema.org.
	 *
	 * @return array Schema type => label, sorted by label.
	 */
	public static function business_kinds() {
		$kinds = array(
			'LocalBusiness'             => __( 'Other business (general)', 'queryseo' ),
			'AccountingService'         => __( 'Accountant or tax advisor', 'queryseo' ),
			'Attorney'                  => __( 'Lawyer', 'queryseo' ),
			'AutoDealer'                => __( 'Car dealer', 'queryseo' ),
			'AutoRepair'                => __( 'Car repair', 'queryseo' ),
			'Bakery'                    => __( 'Bakery', 'queryseo' ),
			'BarOrPub'                  => __( 'Bar or pub', 'queryseo' ),
			'BeautySalon'               => __( 'Beauty salon', 'queryseo' ),
			'BookStore'                 => __( 'Bookshop', 'queryseo' ),
			'CafeOrCoffeeShop'          => __( 'Café', 'queryseo' ),
			'ChildCare'                 => __( 'Childcare', 'queryseo' ),
			'ClothingStore'             => __( 'Clothing shop', 'queryseo' ),
			'Dentist'                   => __( 'Dentist', 'queryseo' ),
			'DaySpa'                    => __( 'Spa', 'queryseo' ),
			'Electrician'               => __( 'Electrician', 'queryseo' ),
			'ElectronicsStore'          => __( 'Electronics shop', 'queryseo' ),
			'ExerciseGym'               => __( 'Gym', 'queryseo' ),
			'Florist'                   => __( 'Florist', 'queryseo' ),
			'FurnitureStore'            => __( 'Furniture shop', 'queryseo' ),
			'GeneralContractor'         => __( 'Builder or renovations', 'queryseo' ),
			'GroceryStore'              => __( 'Grocery shop or supermarket', 'queryseo' ),
			'HairSalon'                 => __( 'Hairdresser', 'queryseo' ),
			'HardwareStore'             => __( 'Hardware shop', 'queryseo' ),
			'Hotel'                     => __( 'Hotel', 'queryseo' ),
			'HVACBusiness'              => __( 'Heating and air conditioning', 'queryseo' ),
			'InsuranceAgency'           => __( 'Insurance agency', 'queryseo' ),
			'Locksmith'                 => __( 'Locksmith', 'queryseo' ),
			'LodgingBusiness'           => __( 'Accommodation', 'queryseo' ),
			'MedicalClinic'             => __( 'Medical clinic', 'queryseo' ),
			'MovingCompany'             => __( 'Removals company', 'queryseo' ),
			'Optician'                  => __( 'Optician', 'queryseo' ),
			'PetStore'                  => __( 'Pet shop', 'queryseo' ),
			'Pharmacy'                  => __( 'Pharmacy', 'queryseo' ),
			'Physician'                 => __( 'Doctor', 'queryseo' ),
			'Plumber'                   => __( 'Plumber', 'queryseo' ),
			'ProfessionalService'       => __( 'Professional services', 'queryseo' ),
			'RealEstateAgent'           => __( 'Estate agent', 'queryseo' ),
			'Restaurant'                => __( 'Restaurant', 'queryseo' ),
			'Store'                     => __( 'Shop (other)', 'queryseo' ),
			'TravelAgency'              => __( 'Travel agency', 'queryseo' ),
			'VeterinaryCare'            => __( 'Vet', 'queryseo' ),
		);
		$general = array_slice( $kinds, 0, 1, true );
		$rest    = array_slice( $kinds, 1, null, true );
		uasort( $rest, 'strnatcasecmp' );
		return $general + $rest;
	}

	/**
	 * Fields each kind of listing can fill in its structured data.
	 *
	 * @param string $kind A key of schema_kinds().
	 * @return array Field => label.
	 */
	public static function schema_fields( $kind ) {
		$rating = array(
			'rating'       => __( 'Average rating', 'queryseo' ),
			'rating_count' => __( 'Number of ratings', 'queryseo' ),
		);
		switch ( $kind ) {
			case 'LocalBusiness':
				return array(
					'street'      => __( 'Street address', 'queryseo' ),
					'city'        => __( 'City or town', 'queryseo' ),
					'postal'      => __( 'Postal code', 'queryseo' ),
					'region'      => __( 'Province or region', 'queryseo' ),
					'phone'       => __( 'Phone', 'queryseo' ),
					'email'       => __( 'Email', 'queryseo' ),
					'website'     => __( 'Website', 'queryseo' ),
					'price_range' => __( 'Price range', 'queryseo' ),
				) + $rating;
			case 'Product':
				return array(
					'price' => __( 'Price', 'queryseo' ),
					'brand' => __( 'Brand', 'queryseo' ),
					'sku'   => __( 'Reference (SKU)', 'queryseo' ),
				) + $rating;
			case 'RealEstateListing':
				return array(
					'price'     => __( 'Price', 'queryseo' ),
					'city'      => __( 'City or town', 'queryseo' ),
					'floor'     => __( 'Floor area (m²)', 'queryseo' ),
					'rooms'     => __( 'Bedrooms', 'queryseo' ),
					'bathrooms' => __( 'Bathrooms', 'queryseo' ),
				);
			case 'Course':
				return array(
					'provider' => __( 'Who teaches it', 'queryseo' ),
					'duration' => __( 'Duration', 'queryseo' ),
					'price'    => __( 'Price', 'queryseo' ),
				) + $rating;
		}
		return array();
	}

	/**
	 * Words that give a field away by its name or label (accents and case ignored).
	 * Checked in this order, so "number of ratings" is found before "rating".
	 *
	 * @return array Field => regular expression.
	 */
	private static function field_clues() {
		return array(
			'rating_count' => '/\b(opiniones|resenas|reviews|votos|votes|num(ero)? (de )?(valoraciones|opiniones|votos)|rating count|review count)\b/',
			'rating'       => '/\b(valoracion|valoracion media|rating|puntuacion|estrellas|stars|nota media)\b/',
			'price_range'  => '/\b(rango de precios?|price range|precio medio|nivel de precios?)\b/',
			'price'        => '/\b(precio|price|coste|cost|tarifa|importe|pvp)\b/',
			'brand'        => '/\b(marca|brand|fabricante|manufacturer)\b/',
			'sku'          => '/\b(sku|referencia|ref|codigo de producto|product code|ean)\b/',
			'postal'       => '/\b(codigo postal|cod postal|cp|postal|zip|postcode)\b/',
			'street'       => '/\b(direccion|address|calle|domicilio|street)\b/',
			'city'         => '/\b(ciudad|city|localidad|municipio|poblacion|town|location|ubicacion)\b/',
			'region'       => '/\b(provincia|region|comunidad|state|county)\b/',
			'phone'        => '/\b(telefono|phone|tel|movil|mobile|whatsapp)\b/',
			'email'        => '/\b(email|e mail|correo|mail)\b/',
			'website'      => '/\b(web|website|pagina web|sitio web|url)\b/',
			'floor'        => '/\b(superficie|metros|m2|area|floor|size|tamano)\b/',
			'rooms'        => '/\b(habitaciones|dormitorios|rooms|bedrooms)\b/',
			'bathrooms'    => '/\b(banos|bathrooms|aseos)\b/',
			'provider'     => '/\b(centro|academia|escuela|provider|proveedor|impartido|profesor|teacher|school)\b/',
			'duration'     => '/\b(duracion|duration|horas|hours)\b/',
		);
	}

	/**
	 * Fields of a listing type guessed from their names, for one kind of structured data.
	 *
	 * @param string $post_type Post type.
	 * @param string $kind      A key of schema_kinds().
	 * @return array Field => source key ('' when nothing fits).
	 */
	public static function guess_fields( $post_type, $kind ) {
		$fields  = self::schema_fields( $kind );
		$sources = self::location_sources( $post_type );
		$guess   = array_fill_keys( array_keys( $fields ), '' );
		$used    = array();

		if ( isset( $guess['city'] ) ) {
			$city = self::location_source( $post_type );
			if ( '' !== $city ) {
				$guess['city'] = $city;
				$used[ $city ] = true;
			}
		}
		foreach ( self::field_clues() as $field => $clue ) {
			if ( ! isset( $guess[ $field ] ) || '' !== $guess[ $field ] ) {
				continue;
			}
			// Ratings are never guessed: the owner must choose them, knowing they come from real users.
			if ( 'rating' === $field || 'rating_count' === $field ) {
				foreach ( $sources as $key => $label ) {
					if ( preg_match( $clue, QuerySEO_Text::fold( $label ) ) ) {
						$used[ $key ] = true;
					}
				}
				continue;
			}
			foreach ( $sources as $key => $label ) {
				if ( isset( $used[ $key ] ) ) {
					continue;
				}
				if ( preg_match( $clue, QuerySEO_Text::fold( $label ) ) || preg_match( $clue, QuerySEO_Text::fold( preg_replace( '/^(tax|meta):/', '', $key ) ) ) ) {
					$guess[ $field ] = $key;
					$used[ $key ]    = true;
					break;
				}
			}
		}
		return $guess;
	}

	/**
	 * Default word for the address of the directory pages: "explorar" on Spanish sites, "explore" on the rest.
	 * Sites that already saved an address keep it.
	 *
	 * @return string
	 */
	public static function default_base() {
		return 0 === strpos( (string) get_locale(), 'es' ) ? 'explorar' : 'explore';
	}

	/**
	 * Default currency for the structured data, from the site language.
	 *
	 * @return string ISO 4217 code.
	 */
	public static function default_currency() {
		$by_locale = array(
			'en_US' => 'USD',
			'en_GB' => 'GBP',
			'en_CA' => 'CAD',
			'en_AU' => 'AUD',
			'es_MX' => 'MXN',
			'es_AR' => 'ARS',
			'es_CO' => 'COP',
			'es_CL' => 'CLP',
			'es_PE' => 'PEN',
			'es_UY' => 'UYU',
			'pt_BR' => 'BRL',
			'de_CH' => 'CHF',
		);
		$locale = function_exists( 'get_locale' ) ? get_locale() : '';
		return isset( $by_locale[ $locale ] ) ? $by_locale[ $locale ] : 'EUR';
	}

	/**
	 * What the listings of a type are in structured data, and which field fills each part.
	 *
	 * @param string $post_type Post type.
	 * @return array With 'type' (a key of schema_kinds()), 'business' (a key of business_kinds()),
	 *               'currency' (ISO 4217) and 'fields' (kind => field => source key, saved or guessed).
	 */
	public static function schema_type( $post_type ) {
		$settings = self::get();
		$saved    = isset( $settings['schema_types'][ $post_type ] ) && is_array( $settings['schema_types'][ $post_type ] ) ? $settings['schema_types'][ $post_type ] : array();
		$type     = isset( $saved['type'] ) && isset( self::schema_kinds()[ $saved['type'] ] ) ? $saved['type'] : '';
		$business = isset( $saved['business'] ) && isset( self::business_kinds()[ $saved['business'] ] ) ? $saved['business'] : 'LocalBusiness';
		$currency = isset( $saved['currency'] ) && preg_match( '/^[A-Z]{3}$/', (string) $saved['currency'] ) ? $saved['currency'] : self::default_currency();
		$sources  = self::location_sources( $post_type );
		$fields   = array();
		foreach ( array_keys( self::schema_kinds() ) as $kind ) {
			if ( '' === $kind ) {
				continue;
			}
			$guess = self::guess_fields( $post_type, $kind );
			foreach ( $guess as $field => $source ) {
				if ( isset( $saved['fields'][ $kind ] ) && is_array( $saved['fields'][ $kind ] ) && array_key_exists( $field, $saved['fields'][ $kind ] ) ) {
					$chosen = (string) $saved['fields'][ $kind ][ $field ];
					$guess[ $field ] = ( '' === $chosen || isset( $sources[ $chosen ] ) ) ? $chosen : $source;
				}
			}
			$fields[ $kind ] = $guess;
		}
		return array(
			'type'     => $type,
			'business' => $business,
			'currency' => $currency,
			'fields'   => $fields,
		);
	}

	/**
	 * Current settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Words WordPress keeps for its own addresses.
	 *
	 * @return array
	 */
	private static function reserved_words() {
		$words = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'feed', 'rss', 'rss2', 'atom', 'rdf', 'comments', 'page', 'search', 'author', 'category', 'tag', 'type', 'embed', 'attachment', 'trackback', 'sitemap', 'sitemaps', 'wp-sitemap', 'robots', 'favicon' );
		foreach ( array( 'category_base', 'tag_base' ) as $option ) {
			$base = trim( (string) get_option( $option, '' ), '/' );
			if ( '' !== $base ) {
				$words[] = strtok( $base, '/' );
			}
		}
		return $words;
	}

	/**
	 * First part of an address rule ("directory" for "directory/%postname%").
	 *
	 * @param mixed $slug Slug.
	 * @return string
	 */
	private static function first_part( $slug ) {
		$slug = trim( (string) $slug, '/' );
		if ( '' === $slug ) {
			return '';
		}
		return sanitize_title( (string) strtok( $slug, '/' ) );
	}

	/**
	 * What already uses a word as the first part of its addresses, if anything.
	 * Directory pages using that word would take those addresses over (or lose them).
	 *
	 * @param string $word       Word for the address of the directory pages.
	 * @param bool   $with_pages Also look for a page or post with that address (one database query).
	 * @return string Description of what uses it ("the addresses of your Records"), or '' when it is free.
	 */
	public static function base_conflict( $word, $with_pages = true ) {
		$word = sanitize_title( $word );
		if ( '' === $word ) {
			return '';
		}

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$used = array();
			if ( ! empty( $type->rewrite ) ) {
				$used[] = ( is_array( $type->rewrite ) && ! empty( $type->rewrite['slug'] ) ) ? self::first_part( $type->rewrite['slug'] ) : self::first_part( $type->name );
			}
			if ( ! empty( $type->has_archive ) ) {
				$used[] = is_string( $type->has_archive ) ? self::first_part( $type->has_archive ) : self::first_part( $type->name );
			}
			if ( in_array( $word, $used, true ) ) {
				/* translators: %s: name of a type of content, such as "Records". */
				return sprintf( __( 'the addresses of your "%s"', 'queryseo' ), $type->labels->name );
			}
		}

		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			if ( empty( $taxonomy->rewrite ) || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$slug = ( is_array( $taxonomy->rewrite ) && ! empty( $taxonomy->rewrite['slug'] ) ) ? $taxonomy->rewrite['slug'] : $taxonomy->name;
			if ( self::first_part( $slug ) === $word ) {
				/* translators: %s: name of a taxonomy, such as "Categories". */
				return sprintf( __( 'the addresses of your "%s"', 'queryseo' ), $taxonomy->labels->name );
			}
		}

		$page = $with_pages ? get_page_by_path( $word, OBJECT, array( 'page', 'post' ) ) : null;
		if ( $page && 'trash' !== $page->post_status ) {
			/* translators: %s: title of a page. */
			return sprintf( __( 'the page "%s"', 'queryseo' ), get_the_title( $page ) );
		}

		if ( in_array( $word, self::reserved_words(), true ) ) {
			return __( 'WordPress itself', 'queryseo' );
		}
		return '';
	}

	/**
	 * Saves sanitized settings.
	 *
	 * @param array $input Raw input.
	 * @return string Word for the address that was refused because something already uses it, or ''.
	 */
	public static function save( $input ) {
		$available = array_keys( self::available_types() );
		$types     = array();
		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $type ) {
				$type = sanitize_key( $type );
				if ( in_array( $type, $available, true ) ) {
					$types[] = $type;
				}
			}
		}

		$location = array();
		if ( isset( $input['location'] ) && is_array( $input['location'] ) ) {
			foreach ( $input['location'] as $type => $source ) {
				$type = sanitize_key( $type );
				if ( in_array( $type, $available, true ) ) {
					$location[ $type ] = sanitize_text_field( $source );
				}
			}
		}

		$schema_types = array();
		if ( isset( $input['schema_types'] ) && is_array( $input['schema_types'] ) ) {
			$kinds      = self::schema_kinds();
			$businesses = self::business_kinds();
			foreach ( $input['schema_types'] as $type => $choice ) {
				$type = sanitize_key( $type );
				if ( ! in_array( $type, $available, true ) || ! is_array( $choice ) ) {
					continue;
				}
				$kind     = isset( $choice['type'] ) ? (string) $choice['type'] : '';
				$business = isset( $choice['business'] ) ? (string) $choice['business'] : 'LocalBusiness';
				$currency = isset( $choice['currency'] ) ? strtoupper( preg_replace( '/[^a-z]/i', '', (string) $choice['currency'] ) ) : '';
				$sources  = self::location_sources( $type );
				$fields   = array();
				foreach ( array_keys( $kinds ) as $each ) {
					if ( '' === $each || empty( $choice['fields'][ $each ] ) || ! is_array( $choice['fields'][ $each ] ) ) {
						continue;
					}
					foreach ( array_keys( self::schema_fields( $each ) ) as $field ) {
						if ( ! isset( $choice['fields'][ $each ][ $field ] ) ) {
							continue;
						}
						$source = sanitize_text_field( (string) $choice['fields'][ $each ][ $field ] );
						$fields[ $each ][ $field ] = ( '' === $source || isset( $sources[ $source ] ) ) ? $source : '';
					}
				}
				$schema_types[ $type ] = array(
					'type'     => isset( $kinds[ $kind ] ) ? $kind : '',
					'business' => isset( $businesses[ $business ] ) ? $business : 'LocalBusiness',
					'currency' => preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : self::default_currency(),
					'fields'   => $fields,
				);
			}
		}

		// The address of the directory pages must not take over addresses that already exist.
		$refused  = '';
		$base     = ( isset( $input['hub_base'] ) && '' !== sanitize_title( $input['hub_base'] ) ) ? sanitize_title( $input['hub_base'] ) : self::default_base();
		$previous = sanitize_title( self::get()['hub_base'] );
		if ( $base !== $previous && '' !== self::base_conflict( $base ) ) {
			$refused = $base;
			$base    = ( '' !== $previous && '' === self::base_conflict( $previous ) ) ? $previous : self::default_base();
		}

		$settings = array(
			'post_types'    => $types,
			'location'      => $location,
			'min_listings'  => isset( $input['min_listings'] ) ? max( 1, min( 50, absint( $input['min_listings'] ) ) ) : 3,
			'title_overlap'   => isset( $input['title_overlap'] ) ? max( 30, min( 95, absint( $input['title_overlap'] ) ) ) : 60,
			'hubs_mode'       => ( isset( $input['hubs_mode'] ) && in_array( $input['hubs_mode'], array( 'off', 'preview', 'noindex', 'live' ), true ) ) ? $input['hubs_mode'] : 'off',
			'hub_base'        => $base,
			'hub_plural'      => isset( $input['hub_plural'] ) ? sanitize_text_field( $input['hub_plural'] ) : '',
			'schema_types'    => $schema_types,
			'schema_mode'     => ( isset( $input['schema_mode'] ) && in_array( $input['schema_mode'], array( 'off', 'preview', 'live' ), true ) ) ? $input['schema_mode'] : 'off',
			'links_mode'      => ( isset( $input['links_mode'] ) && in_array( $input['links_mode'], array( 'off', 'preview', 'live' ), true ) ) ? $input['links_mode'] : 'off',
			'topic_precision' => ( isset( $input['topic_precision'] ) && in_array( $input['topic_precision'], array( 'broad', 'normal', 'strict' ), true ) ) ? $input['topic_precision'] : 'normal',
		);
		update_option( self::OPTION, $settings, false );
		update_option( 'queryseo_flush', 1, false );
		QuerySEO_Analyzer::schedule();
		return $refused;
	}

	/**
	 * Selected post types that are directories or catalogs (everything but posts and pages).
	 *
	 * @return array
	 */
	public static function listing_types() {
		$settings = self::get();
		return array_values( array_diff( (array) $settings['post_types'], self::article_types() ) );
	}

	/**
	 * Selected post types that hold articles and pages.
	 *
	 * @return array
	 */
	public static function selected_article_types() {
		$settings = self::get();
		return array_values( array_intersect( (array) $settings['post_types'], self::article_types() ) );
	}

	/**
	 * Fields that can act as the "city" of a listing type.
	 *
	 * @param string $post_type Post type.
	 * @return array Source key => label.
	 */
	public static function location_sources( $post_type ) {
		$sources = array();

		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
			if ( 'post_format' === $taxonomy->name || ( empty( $taxonomy->public ) && empty( $taxonomy->show_ui ) ) ) {
				continue;
			}
			$sources[ 'tax:' . $taxonomy->name ] = $taxonomy->labels->name;
		}

		if ( class_exists( 'QueryPress_Plugin' ) && defined( 'QueryPress_Plugin::CPT' ) && QueryPress_Plugin::CPT === $post_type ) {
			foreach ( (array) QueryPress_Plugin::get_fields() as $field ) {
				if ( empty( $field['key'] ) ) {
					continue;
				}
				$label                                  = ! empty( $field['label'] ) ? $field['label'] : $field['key'];
				$sources[ 'meta:' . QueryPress_Plugin::get_meta_key( $field['key'] ) ] = $label;
			}
		}

		if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
			foreach ( (array) acf_get_field_groups( array( 'post_type' => $post_type ) ) as $group ) {
				foreach ( (array) acf_get_fields( $group ) as $acf_field ) {
					if ( empty( $acf_field['name'] ) ) {
						continue;
					}
					$sources[ 'meta:' . $acf_field['name'] ] = ! empty( $acf_field['label'] ) ? $acf_field['label'] : $acf_field['name'];
				}
			}
		}

		return $sources;
	}

	/**
	 * The field used as "city" for a listing type: the saved one, or one guessed from its name.
	 *
	 * @param string $post_type Post type.
	 * @return string Source key, or '' when none.
	 */
	public static function location_source( $post_type ) {
		$settings = self::get();
		$sources  = self::location_sources( $post_type );

		if ( isset( $settings['location'][ $post_type ] ) ) {
			$saved = $settings['location'][ $post_type ];
			return ( '' === $saved || isset( $sources[ $saved ] ) ) ? $saved : '';
		}

		foreach ( $sources as $key => $label ) {
			$haystack = QuerySEO_Text::fold( $key . ' ' . $label );
			if ( preg_match( '/\b(ciudad|city|localidad|municipio|poblacion|town|location|ubicacion|provincia|zona)\b/', $haystack ) ) {
				return $key;
			}
		}
		return '';
	}
}
