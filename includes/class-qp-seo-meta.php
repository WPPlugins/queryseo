<?php
/**
 * Automatic description of the record pages, for Google and for social networks.
 *
 * - Without an SEO plugin: prints the description, the title and the image shown
 *   when a record is shared (Open Graph), only on record pages.
 * - With an SEO plugin (Rank Math, Yoast SEO, All in One SEO, SEOPress…): prints
 *   nothing. It only gives that plugin a description when its own would be empty.
 *
 * @package PacoLiveSearch
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QueryPress_SEO_Meta {

	public static function init() {
		if ( ! self::is_handled_here() ) {
			return;
		}

		add_action( 'wp_head', array( __CLASS__, 'print_head' ), 4 );

		// Empty descriptions of the SEO plugins get ours.
		add_filter( 'wpseo_metadesc', array( __CLASS__, 'fill_description' ), 20 );
		add_filter( 'wpseo_opengraph_desc', array( __CLASS__, 'fill_description' ), 20 );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'fill_description' ), 20 );
		add_filter( 'aioseo_description', array( __CLASS__, 'fill_description' ), 20 );
		add_filter( 'seopress_titles_desc', array( __CLASS__, 'fill_description' ), 20 );
	}

	/**
	 * QueryPress Pro before 0.20.0 does this itself: then the free plugin stays out of the way,
	 * so a record never gets two descriptions.
	 *
	 * @return bool
	 */
	public static function is_handled_here() {
		if ( defined( 'QUERYPRESS_PRO_VERSION' ) && version_compare( QUERYPRESS_PRO_VERSION, '0.20.0', '<' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Is the option on? (Live Search > Settings, on by default.)
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) QueryPress_Plugin::get_setting( 'seo_meta' );
	}

	/**
	 * Is an SEO plugin active? Then it prints the tags and we only fill empty descriptions.
	 *
	 * @return bool
	 */
	public static function seo_plugin_active() {
		$active = defined( 'WPSEO_VERSION' )
			|| class_exists( 'RankMath' )
			|| defined( 'RANK_MATH_VERSION' )
			|| defined( 'AIOSEO_VERSION' )
			|| defined( 'SEOPRESS_VERSION' )
			|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
			|| defined( 'SLIM_SEO_VER' )
			|| defined( 'SQ_VERSION' )
			|| defined( 'WDS_VERSION' );

		/**
		 * Lets you tell the plugin that another SEO plugin prints the description.
		 *
		 * @param bool $active Whether an SEO plugin is active.
		 */
		return (bool) apply_filters( 'querypress_seo_plugin_active', $active );
	}

	/**
	 * Name of the active SEO plugin, for the settings screen, or ''.
	 *
	 * @return string
	 */
	public static function seo_plugin_name() {
		if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'The SEO Framework';
		}
		if ( defined( 'SLIM_SEO_VER' ) ) {
			return 'Slim SEO';
		}
		if ( defined( 'SQ_VERSION' ) ) {
			return 'Squirrly SEO';
		}
		if ( defined( 'WDS_VERSION' ) ) {
			return 'SmartCrawl';
		}
		return self::seo_plugin_active() ? __( 'your SEO plugin', 'paco-live-search' ) : '';
	}

	/**
	 * Are we on the page of one record?
	 *
	 * @return bool
	 */
	private static function is_record_page() {
		return ! is_admin() && is_singular( QueryPress_Plugin::CPT );
	}

	/**
	 * Cuts a text to about $length characters, at the end of a word.
	 *
	 * @param string $text   Text.
	 * @param int    $length Maximum length.
	 * @return string
	 */
	private static function cut( $text, $length = 155 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );

		if ( function_exists( 'mb_strlen' ) ) {
			if ( mb_strlen( $text ) <= $length ) {
				return $text;
			}
			$text = mb_substr( $text, 0, $length + 1 );
		} else {
			if ( strlen( $text ) <= $length ) {
				return $text;
			}
			$text = substr( $text, 0, $length + 1 );
		}

		$space = strrpos( $text, ' ' );
		if ( false !== $space && $space > 40 ) {
			$text = substr( $text, 0, $space );
		}

		return rtrim( $text, " \t,.;:-·" ) . '…';
	}

	/**
	 * Description of a record: its excerpt, or the start of its text, or its data
	 * ("Bar Central. City: Murcia · Price: 20 €").
	 *
	 * @param int $post_id Record ID.
	 * @return string
	 */
	public static function get_description( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || QueryPress_Plugin::CPT !== $post->post_type ) {
			return '';
		}

		$text = '';

		if ( '' !== trim( (string) $post->post_excerpt ) ) {
			$text = self::cut( wp_strip_all_tags( $post->post_excerpt ) );
		} else {
			$content = trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
			if ( '' !== $content ) {
				$text = self::cut( html_entity_decode( $content, ENT_QUOTES, 'UTF-8' ) );
			} else {
				// The same summary as the %qp_summary% variable, so both always match.
				$summary = QueryPress_SEO_Vars::value( QueryPress_SEO_Vars::PREFIX . 'summary', $post );
				if ( '' !== $summary ) {
					$text = self::cut( wp_strip_all_tags( get_the_title( $post ) ) . '. ' . $summary );
				}
			}
		}

		/**
		 * Lets you change the automatic description of a record.
		 *
		 * @param string $text    Description (plain text).
		 * @param int    $post_id Record ID.
		 */
		return (string) apply_filters( 'querypress_seo_description', $text, (int) $post->ID );
	}

	/**
	 * Gives our description to an SEO plugin when its own is empty (only on record pages).
	 *
	 * @param string $description Description of the SEO plugin.
	 * @return string
	 */
	public static function fill_description( $description ) {
		if ( ! self::enabled() || ! self::is_record_page() ) {
			return $description;
		}
		if ( is_string( $description ) && '' !== trim( $description ) ) {
			return $description;
		}

		$ours = self::get_description( get_queried_object_id() );

		return '' !== $ours ? $ours : $description;
	}

	/**
	 * Featured image of a record: URL, width and height, or null.
	 *
	 * @param int $post_id Record ID.
	 * @return array|null
	 */
	private static function image( $post_id ) {
		$thumb = get_post_thumbnail_id( $post_id );
		if ( ! $thumb ) {
			return null;
		}

		$src = wp_get_attachment_image_src( $thumb, 'large' );
		if ( ! $src || empty( $src[0] ) ) {
			return null;
		}

		return array(
			'url'    => $src[0],
			'width'  => isset( $src[1] ) ? (int) $src[1] : 0,
			'height' => isset( $src[2] ) ? (int) $src[2] : 0,
		);
	}

	/**
	 * Description and social tags on the record page, only when no SEO plugin prints them.
	 */
	public static function print_head() {
		if ( ! self::enabled() || ! self::is_record_page() || self::seo_plugin_active() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return;
		}

		$title       = wp_strip_all_tags( get_the_title( $post_id ) );
		$description = self::get_description( $post_id );
		$image       = self::image( $post_id );

		echo "\n<!-- Paco Live Search -->\n";

		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}

		echo '<meta property="og:type" content="article">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( get_permalink( $post_id ) ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( wp_strip_all_tags( get_bloginfo( 'name' ) ) ) . '">' . "\n";

		if ( '' !== $description ) {
			echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
		}

		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image['url'] ) . '">' . "\n";
			if ( $image['width'] && $image['height'] ) {
				echo '<meta property="og:image:width" content="' . (int) $image['width'] . '">' . "\n";
				echo '<meta property="og:image:height" content="' . (int) $image['height'] . '">' . "\n";
			}
		}

		echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}
}
