<?php
/**
 * Text helpers: normalisation, words, topic vectors and similarity. Everything runs on the site itself.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text helper.
 */
class QuerySEO_Text {

	/**
	 * Lowercase, accents removed, punctuation turned into spaces.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function fold( $text ) {
		$text = remove_accents( wp_strip_all_tags( (string) $text ) );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$text = preg_replace( '/[^a-z0-9]+/u', ' ', $text );
		return trim( (string) $text );
	}

	/**
	 * Visible text of a post: no styles, scripts, tags or shortcodes.
	 *
	 * @param string $content Raw content.
	 * @return string
	 */
	public static function visible_text( $content ) {
		$content = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', ' ', (string) $content );
		$content = strip_shortcodes( (string) $content );
		$content = wp_strip_all_tags( $content, true );
		return html_entity_decode( $content, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Number of words in a text.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function word_count( $text ) {
		$words = preg_split( '/\s+/u', trim( (string) $text ), -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $words ) ? count( $words ) : 0;
	}

	/**
	 * Common words in Spanish and English that say nothing about the topic.
	 *
	 * @return array Word => true.
	 */
	public static function stopwords() {
		static $list = null;
		if ( null === $list ) {
			$words = 'de la el en y a los las del se un una por con para es al lo como mas pero sus su le ya o este esta si porque muy sin sobre tambien me hasta hay donde quien desde todo nos durante todos uno les ni contra otros ese eso ante ellos e esto antes algunos que unos yo otro otras otra tanto esa estos mucho quienes nada muchos cual poco ella estar estas algunas algo nosotros mi mis tu te ti tus ellas cada puede pueden hace hacer como cuando entre ser son fue han sido tiene tienen sea asi aqui solo cosa cosas tu tus usted vez veces the and of to in a is for on that with as are this it be by or from at your you can an how what which all more not will has have was were its our their they them into out about any but also when so if do does no up one two get use using best free guia guide paso pasos step steps';
			$list  = array_fill_keys( explode( ' ', $words ), true );
		}
		return $list;
	}

	/**
	 * Meaningful words of a text, without the common ones.
	 *
	 * @param string $text Text.
	 * @return array List of words.
	 */
	public static function tokens( $text ) {
		$stop   = self::stopwords();
		$tokens = array();
		foreach ( explode( ' ', self::fold( $text ) ) as $word ) {
			if ( strlen( $word ) < 3 || isset( $stop[ $word ] ) || ctype_digit( $word ) ) {
				continue;
			}
			// Plurals count as the singular: directorios = directorio, listings = listing.
			if ( strlen( $word ) > 4 && 's' === substr( $word, -1 ) && 'ss' !== substr( $word, -2 ) ) {
				$word = substr( $word, 0, -1 );
			}
			$tokens[] = $word;
		}
		return $tokens;
	}

	/**
	 * Topic vector of a page: title and focus keyword weigh more than the body.
	 *
	 * @param string $title   Title.
	 * @param string $keyword Focus keyword.
	 * @param string $body    Visible text.
	 * @return array Word => weight, the 60 strongest.
	 */
	public static function vector( $title, $keyword, $body ) {
		$vector = array();
		foreach ( self::tokens( $title ) as $word ) {
			$vector[ $word ] = ( isset( $vector[ $word ] ) ? $vector[ $word ] : 0 ) + 3;
		}
		foreach ( self::tokens( $keyword ) as $word ) {
			$vector[ $word ] = ( isset( $vector[ $word ] ) ? $vector[ $word ] : 0 ) + 3;
		}
		$words = preg_split( '/\s+/u', (string) $body, -1, PREG_SPLIT_NO_EMPTY );
		$words = is_array( $words ) ? array_slice( $words, 0, 1500 ) : array();
		foreach ( self::tokens( implode( ' ', $words ) ) as $word ) {
			$vector[ $word ] = ( isset( $vector[ $word ] ) ? $vector[ $word ] : 0 ) + 1;
		}
		arsort( $vector );
		return array_slice( $vector, 0, 60, true );
	}

	/**
	 * Weighs a vector by how rare each word is on the site: words every page uses
	 * (the brand, "WordPress") say nothing about the topic and count almost nothing.
	 *
	 * @param array $vector Vector.
	 * @param array $df     Word => number of pages that use it.
	 * @param int   $total  Number of pages.
	 * @return array
	 */
	public static function weigh( $vector, $df, $total ) {
		$weighed = array();
		foreach ( $vector as $word => $weight ) {
			$pages = isset( $df[ $word ] ) ? $df[ $word ] : 1;
			$idf   = log( ( $total + 1 ) / ( $pages + 1 ) );
			if ( $idf > 0 ) {
				$weighed[ $word ] = $weight * $idf;
			}
		}
		return $weighed;
	}

	/**
	 * Adds a vector into another.
	 *
	 * @param array $sum    Running sum.
	 * @param array $vector Vector to add.
	 * @return array
	 */
	public static function add( $sum, $vector ) {
		foreach ( $vector as $word => $weight ) {
			$sum[ $word ] = ( isset( $sum[ $word ] ) ? $sum[ $word ] : 0 ) + $weight;
		}
		return $sum;
	}

	/**
	 * Cosine similarity between two vectors (0 to 1).
	 *
	 * @param array $a Vector.
	 * @param array $b Vector.
	 * @return float
	 */
	public static function cosine( $a, $b ) {
		if ( empty( $a ) || empty( $b ) ) {
			return 0.0;
		}
		$dot = 0.0;
		foreach ( $a as $word => $weight ) {
			if ( isset( $b[ $word ] ) ) {
				$dot += $weight * $b[ $word ];
			}
		}
		$na = 0.0;
		foreach ( $a as $weight ) {
			$na += $weight * $weight;
		}
		$nb = 0.0;
		foreach ( $b as $weight ) {
			$nb += $weight * $weight;
		}
		return ( $na > 0 && $nb > 0 ) ? $dot / ( sqrt( $na ) * sqrt( $nb ) ) : 0.0;
	}

	/**
	 * Share of meaningful title words two titles have in common (0 to 100).
	 *
	 * @param string $a Title.
	 * @param string $b Title.
	 * @return array array( percentage, shared words ).
	 */
	public static function title_overlap( $a, $b ) {
		$wa = array_unique( self::tokens( $a ) );
		$wb = array_unique( self::tokens( $b ) );
		if ( count( $wa ) < 2 || count( $wb ) < 2 ) {
			return array( 0, 0 );
		}
		$shared = count( array_intersect( $wa, $wb ) );
		$union  = count( array_unique( array_merge( $wa, $wb ) ) );
		return array( $union ? (int) round( 100 * $shared / $union ) : 0, $shared );
	}

	/**
	 * Normalised internal URL used to match links with pages.
	 *
	 * @param string $url URL or path.
	 * @return string Empty when the URL is external.
	 */
	public static function url_key( $url ) {
		$url = trim( html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url || '#' === $url[0] || preg_match( '#^(mailto|tel|javascript):#i', $url ) ) {
			return '';
		}
		$home      = wp_parse_url( home_url( '/' ) );
		$home_host = isset( $home['host'] ) ? strtolower( preg_replace( '/^www\./i', '', $home['host'] ) ) : '';

		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		$parts = wp_parse_url( $url );
		if ( false === $parts ) {
			return '';
		}
		if ( isset( $parts['host'] ) ) {
			$host = strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) );
			if ( $host !== $home_host ) {
				return '';
			}
		} elseif ( ! isset( $parts['path'] ) || '/' !== substr( $parts['path'], 0, 1 ) ) {
			return '';
		}
		$path = isset( $parts['path'] ) ? strtolower( rawurldecode( $parts['path'] ) ) : '/';
		$path = '/' . trim( $path, '/' );
		return $path;
	}
}
