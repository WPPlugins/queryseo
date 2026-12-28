<?php
/**
 * Structured data of each listing: local business, product, property or course,
 * filled with the fields chosen in Settings. In preview only administrators get it.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Structured data of the listings.
 */
class QuerySEO_Schema {

	/**
	 * Piece of the listing being shown, built once.
	 *
	 * @var array|null
	 */
	private static $piece = null;

	/**
	 * Whether the piece went inside the graph of Rank Math or Yoast SEO.
	 *
	 * @var bool
	 */
	private static $merged = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'setup' ) );
	}

	/**
	 * Mode of the structured data of listings: off, preview or live.
	 *
	 * @return string
	 */
	public static function mode() {
		$settings = QuerySEO_Settings::get();
		return in_array( $settings['schema_mode'], array( 'off', 'preview', 'live' ), true ) ? $settings['schema_mode'] : 'off';
	}

	/**
	 * Whether the structured data is printed for the current visitor.
	 *
	 * @return bool
	 */
	public static function visible() {
		$mode = self::mode();
		return 'live' === $mode || ( 'preview' === $mode && current_user_can( 'manage_options' ) );
	}

	/**
	 * On a listing with a kind chosen in Settings, prepares its structured data.
	 */
	public static function setup() {
		if ( is_admin() || ! is_singular() || ! self::visible() ) {
			return;
		}
		$id = get_queried_object_id();
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$type = get_post_type( $id );
		if ( ! in_array( $type, QuerySEO_Settings::listing_types(), true ) ) {
			return;
		}
		$piece = self::build( $id );
		if ( ! $piece ) {
			return;
		}
		self::$piece  = $piece;
		self::$merged = false;
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'rank_math' ), 99, 2 );
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'yoast' ), 99, 2 );
		add_action( 'wp_head', array( __CLASS__, 'print_alone' ), 99 );
		// QueryPress Pro marks the same listing on its own: it steps aside so Google gets one description.
		add_filter( 'querypress_pro_schema', array( __CLASS__, 'step_aside' ), 99, 2 );
	}

	/**
	 * Structured data of QueryPress Pro for the listing QuerySEO is already describing: none.
	 * QueryPress Pro prints nothing when it gets an empty array.
	 *
	 * @param array $data    Structured data of QueryPress Pro.
	 * @param int   $post_id Listing.
	 * @return array
	 */
	public static function step_aside( $data, $post_id = 0 ) {
		if ( self::$piece && (int) $post_id === (int) get_queried_object_id() ) {
			return array();
		}
		return $data;
	}

	/**
	 * Text of a field of a listing: a taxonomy ("tax:name") or a custom field ("meta:key").
	 *
	 * @param int    $id     Listing.
	 * @param string $source Source key, as chosen in Settings.
	 * @param bool   $first  Only the first term of a taxonomy.
	 * @return string
	 */
	public static function value( $id, $source, $first = false ) {
		if ( '' === (string) $source ) {
			return '';
		}
		if ( 0 === strpos( $source, 'tax:' ) ) {
			$terms = get_the_terms( $id, substr( $source, 4 ) );
			if ( ! is_array( $terms ) || ! $terms ) {
				return '';
			}
			$names = wp_list_pluck( $terms, 'name' );
			return $first ? (string) reset( $names ) : implode( ', ', $names );
		}
		if ( 0 === strpos( $source, 'meta:' ) ) {
			$raw = get_post_meta( $id, substr( $source, 5 ), true );
			if ( is_array( $raw ) ) {
				$raw = implode( ', ', array_filter( array_map( 'strval', array_filter( $raw, 'is_scalar' ) ) ) );
			}
			return is_scalar( $raw ) ? trim( wp_strip_all_tags( (string) $raw ) ) : '';
		}
		return '';
	}

	/**
	 * A number written by a person: "1.299,50 €", "1,299.50", "249 €", "4,5".
	 *
	 * @param string $text Text.
	 * @return float|null Null when there is no number.
	 */
	public static function number( $text ) {
		if ( ! preg_match( '/\d[\d.,\s]*/', (string) $text, $match ) ) {
			return null;
		}
		$number = preg_replace( '/\s+/', '', rtrim( $match[0], '.,' ) );
		$dot    = strrpos( $number, '.' );
		$comma  = strrpos( $number, ',' );
		if ( false !== $dot && false !== $comma ) {
			// The last sign is the decimal one.
			$decimal = $dot > $comma ? '.' : ',';
		} elseif ( false !== $comma ) {
			// "4,5" or "1299,50" are decimals; "1,299" or "12,000,000" are thousands.
			$decimal = preg_match( '/^\d{1,3}(,\d{3})+$/', $number ) ? '' : ',';
		} elseif ( false !== $dot ) {
			$decimal = preg_match( '/^\d{1,3}(\.\d{3})+$/', $number ) ? '' : '.';
		} else {
			$decimal = '';
		}
		$thousands = ( ',' === $decimal ) ? '.' : ',';
		$number    = str_replace( $thousands, '', $number );
		if ( '' === $decimal ) {
			$number = str_replace( array( '.', ',' ), '', $number );
		} elseif ( ',' === $decimal ) {
			$number = str_replace( ',', '.', $number );
		}
		return is_numeric( $number ) ? (float) $number : null;
	}

	/**
	 * A duration written by a person ("20 horas", "3 weeks", "90 min") as ISO 8601.
	 *
	 * @param string $text Text.
	 * @return string Empty when it cannot be read.
	 */
	public static function duration( $text ) {
		$folded = QuerySEO_Text::fold( $text );
		if ( ! preg_match( '/(\d+)\s*(h|horas?|hours?|min|minutos?|minutes?|dias?|days?|semanas?|weeks?|mes|meses|months?)\b/', $folded, $match ) ) {
			return '';
		}
		$amount = (int) $match[1];
		$unit   = $match[2];
		if ( preg_match( '/^(h|hora|horas|hour|hours)$/', $unit ) ) {
			return 'PT' . $amount . 'H';
		}
		if ( preg_match( '/^(min|minuto|minutos|minute|minutes)$/', $unit ) ) {
			return 'PT' . $amount . 'M';
		}
		if ( preg_match( '/^(dia|dias|day|days)$/', $unit ) ) {
			return 'P' . $amount . 'D';
		}
		if ( preg_match( '/^(semana|semanas|week|weeks)$/', $unit ) ) {
			return 'P' . $amount . 'W';
		}
		return 'P' . $amount . 'M';
	}

	/**
	 * Price with its currency, as an Offer.
	 *
	 * @param string $text     Price as written.
	 * @param string $currency ISO 4217 code.
	 * @param string $url      Address of the listing.
	 * @return array|null
	 */
	private static function offer( $text, $currency, $url ) {
		$price = self::number( $text );
		if ( null === $price ) {
			return null;
		}
		return array(
			'@type'         => 'Offer',
			'price'         => self::number_out( $price ),
			'priceCurrency' => $currency,
			'url'           => $url,
		);
	}

	/**
	 * A number for JSON: whole numbers without decimals.
	 *
	 * @param float $number Number.
	 * @return int|float
	 */
	private static function number_out( $number ) {
		return floor( $number ) === $number ? (int) $number : round( $number, 2 );
	}

	/**
	 * Average rating, only when both the rating and the number of ratings are filled in.
	 *
	 * @param int   $id     Listing.
	 * @param array $fields Field => source.
	 * @return array|null
	 */
	private static function rating( $id, $fields ) {
		if ( empty( $fields['rating'] ) || empty( $fields['rating_count'] ) ) {
			return null;
		}
		$value = self::number( self::value( $id, $fields['rating'] ) );
		$count = self::number( self::value( $id, $fields['rating_count'] ) );
		if ( null === $value || null === $count || $value <= 0 || $count < 1 ) {
			return null;
		}
		$best = $value <= 5 ? 5 : ( $value <= 10 ? 10 : 100 );
		return array(
			'@type'       => 'AggregateRating',
			'ratingValue' => self::number_out( $value ),
			'bestRating'  => $best,
			'worstRating' => $best >= 10 ? 0 : 1,
			'ratingCount' => (int) $count,
		);
	}

	/**
	 * Structured data of a listing, from the kind and fields chosen in Settings.
	 *
	 * @param int $id Listing.
	 * @return array|null Null when its type has no kind chosen.
	 */
	public static function build( $id ) {
		$schema = QuerySEO_Settings::schema_type( get_post_type( $id ) );
		$kind   = $schema['type'];
		if ( '' === $kind ) {
			return null;
		}
		$fields = $schema['fields'][ $kind ];
		$url    = get_permalink( $id );
		$get    = function ( $field, $first = false ) use ( $id, $fields ) {
			return isset( $fields[ $field ] ) ? self::value( $id, $fields[ $field ], $first ) : '';
		};

		$piece = array(
			'@type' => 'LocalBusiness' === $kind ? $schema['business'] : $kind,
			'@id'   => $url . '#listing',
			'name'  => wp_strip_all_tags( get_the_title( $id ) ),
			'url'   => $url,
		);
		$excerpt = trim( wp_strip_all_tags( get_the_excerpt( $id ) ) );
		if ( '' !== $excerpt ) {
			$piece['description'] = wp_trim_words( $excerpt, 40, '…' );
		}
		if ( has_post_thumbnail( $id ) ) {
			$image = get_the_post_thumbnail_url( $id, 'large' );
			if ( $image ) {
				$piece['image'] = $image;
			}
		}

		switch ( $kind ) {
			case 'Product':
				$brand = $get( 'brand', true );
				if ( '' !== $brand ) {
					$piece['brand'] = array(
						'@type' => 'Brand',
						'name'  => $brand,
					);
				}
				$sku = $get( 'sku', true );
				if ( '' !== $sku ) {
					$piece['sku'] = $sku;
				}
				$offer = self::offer( $get( 'price' ), $schema['currency'], $url );
				if ( $offer ) {
					$piece['offers'] = $offer;
				}
				break;

			case 'LocalBusiness':
				$address = array_filter(
					array(
						'streetAddress'   => $get( 'street' ),
						'addressLocality' => $get( 'city', true ),
						'postalCode'      => $get( 'postal' ),
						'addressRegion'   => $get( 'region', true ),
					)
				);
				if ( $address ) {
					$piece['address'] = array( '@type' => 'PostalAddress' ) + $address;
				}
				foreach ( array( 'phone' => 'telephone', 'email' => 'email', 'price_range' => 'priceRange' ) as $field => $property ) {
					$text = $get( $field );
					if ( '' !== $text ) {
						$piece[ $property ] = $text;
					}
				}
				$website = $get( 'website' );
				if ( '' !== $website && wp_http_validate_url( $website ) ) {
					$piece['sameAs'] = esc_url_raw( $website );
				}
				break;

			case 'RealEstateListing':
				$offer = self::offer( $get( 'price' ), $schema['currency'], $url );
				if ( $offer ) {
					$piece['offers'] = $offer;
				}
				$place = array( '@type' => 'Accommodation' );
				$floor = self::number( $get( 'floor' ) );
				if ( null !== $floor ) {
					$place['floorSize'] = array(
						'@type'    => 'QuantitativeValue',
						'value'    => self::number_out( $floor ),
						'unitCode' => 'MTK',
					);
				}
				$rooms = self::number( $get( 'rooms' ) );
				if ( null !== $rooms ) {
					$place['numberOfBedrooms'] = (int) $rooms;
				}
				$baths = self::number( $get( 'bathrooms' ) );
				if ( null !== $baths ) {
					$place['numberOfBathroomsTotal'] = (int) $baths;
				}
				$city = $get( 'city', true );
				if ( '' !== $city ) {
					$place['address'] = array(
						'@type'           => 'PostalAddress',
						'addressLocality' => $city,
					);
				}
				if ( count( $place ) > 1 ) {
					$piece['about'] = $place;
				}
				break;

			case 'Course':
				$provider = $get( 'provider', true );
				if ( '' !== $provider ) {
					$piece['provider'] = array(
						'@type' => 'Organization',
						'name'  => $provider,
					);
				}
				$duration = self::duration( $get( 'duration' ) );
				if ( '' !== $duration ) {
					$piece['timeRequired'] = $duration;
				}
				$offer = self::offer( $get( 'price' ), $schema['currency'], $url );
				if ( $offer ) {
					$offer['category'] = ( 0.0 === (float) $offer['price'] ) ? 'Free' : 'Paid';
					$piece['offers']   = $offer;
				}
				break;
		}

		$rating = self::rating( $id, $fields );
		if ( $rating && 'RealEstateListing' !== $kind ) {
			$piece['aggregateRating'] = $rating;
		}

		/**
		 * Filters the structured data of a listing before it is printed.
		 *
		 * @param array $piece Piece of the schema graph.
		 * @param int   $id    Listing.
		 */
		return apply_filters( 'queryseo_listing_schema', $piece, $id );
	}

	/**
	 * Whether a piece of a graph says the same as ours, so it must give way:
	 * an article (what SEO plugins put on any post) or a piece of our own type.
	 *
	 * @param mixed $piece Piece.
	 * @return bool
	 */
	private static function replaced( $piece ) {
		if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
			return false;
		}
		$types = array( 'Article', 'BlogPosting', 'NewsArticle', (string) self::$piece['@type'] );
		return (bool) array_intersect( (array) $piece['@type'], $types );
	}

	/**
	 * Id of the page piece of a graph, to say this listing is what the page is about.
	 *
	 * @param array $graph Pieces.
	 * @return string
	 */
	private static function page_id( $graph ) {
		foreach ( $graph as $piece ) {
			if ( is_array( $piece ) && ! empty( $piece['@id'] ) && ! empty( $piece['@type'] ) && array_intersect( (array) $piece['@type'], array( 'WebPage', 'ItemPage' ) ) ) {
				return (string) $piece['@id'];
			}
		}
		return '';
	}

	/**
	 * Our piece, tied to the page piece of the graph when there is one.
	 *
	 * @param array $graph Pieces.
	 * @return array
	 */
	private static function piece_for( $graph ) {
		$piece   = self::$piece;
		$page_id = self::page_id( $graph );
		if ( '' !== $page_id ) {
			$piece['mainEntityOfPage'] = array( '@id' => $page_id );
		}
		return $piece;
	}

	/**
	 * Rank Math: our piece replaces its article.
	 *
	 * @param array $data   Pieces of the graph.
	 * @param mixed $jsonld Rank Math object.
	 * @return array
	 */
	public static function rank_math( $data, $jsonld = null ) {
		if ( ! self::$piece || ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $data as $key => $piece ) {
			if ( self::replaced( $piece ) ) {
				unset( $data[ $key ] );
			}
		}
		$data['QuerySEO'] = self::piece_for( $data );
		self::$merged     = true;
		return $data;
	}

	/**
	 * Yoast SEO: our piece replaces its article.
	 *
	 * @param array $graph   Pieces of the graph.
	 * @param mixed $context Yoast context.
	 * @return array
	 */
	public static function yoast( $graph, $context = null ) {
		if ( ! self::$piece || ! is_array( $graph ) ) {
			return $graph;
		}
		$graph        = array_values(
			array_filter(
				$graph,
				function ( $piece ) {
					return ! self::replaced( $piece );
				}
			)
		);
		$graph[]      = self::piece_for( $graph );
		self::$merged = true;
		return $graph;
	}

	/**
	 * Without Rank Math or Yoast SEO, the structured data goes in its own script.
	 */
	public static function print_alone() {
		if ( self::$merged || ! self::$piece ) {
			return;
		}
		$data = array( '@context' => 'https://schema.org' ) + self::$piece;
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
	}
}
