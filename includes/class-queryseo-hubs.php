<?php
/**
 * Directory pages: one page per category, per city and per category in a city,
 * built from the listings. In preview only administrators can open them; published
 * without indexing, everyone can open them but Google is told not to index them.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Directory pages.
 */
class QuerySEO_Hubs {

	/**
	 * Page being shown.
	 *
	 * @var array|null
	 */
	private static $current = null;

	/**
	 * Whether the structured data of the page went inside the graph of Rank Math or Yoast SEO.
	 *
	 * @var bool
	 */
	private static $schema_merged = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrite' ), 20 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'request', array( __CLASS__, 'existing_content_first' ) );
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'no_redirect' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'listing_block' ), 31 );
		add_filter( 'rank_math/sitemap/index', array( __CLASS__, 'sitemap_index_entry' ) );
		add_filter( 'wpseo_sitemap_index', array( __CLASS__, 'sitemap_index_entry' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 20, 2 );
	}

	/**
	 * Mode of the directory pages: off, preview, noindex (published without indexing) or live.
	 *
	 * @return string
	 */
	public static function mode() {
		$settings = QuerySEO_Settings::get();
		return in_array( $settings['hubs_mode'], array( 'off', 'preview', 'noindex', 'live' ), true ) ? $settings['hubs_mode'] : 'off';
	}

	/**
	 * Whether directory pages are shown to the current visitor.
	 *
	 * @return bool
	 */
	public static function visible() {
		$mode = self::mode();
		if ( 'live' === $mode || 'noindex' === $mode ) {
			return true;
		}
		return 'preview' === $mode && current_user_can( 'manage_options' );
	}

	/**
	 * Whether the directory pages are in preview (only administrators see them).
	 *
	 * @return bool
	 */
	public static function preview() {
		return 'preview' === self::mode();
	}

	/**
	 * Whether the directory pages are published (shown to everyone and to Google).
	 *
	 * @return bool
	 */
	public static function live() {
		return 'live' === self::mode();
	}

	/**
	 * First part of the address of the directory pages.
	 *
	 * @return string
	 */
	public static function base() {
		$settings = QuerySEO_Settings::get();
		$base     = sanitize_title( $settings['hub_base'] );
		return '' !== $base ? $base : QuerySEO_Settings::default_base();
	}

	/**
	 * Address rules: /base/category/, /base/city/ and /base/category/city/.
	 *
	 * No rules are added while the directory pages are turned off, or when the word of the
	 * address is already used by a page, a post, listings, categories or WordPress itself,
	 * so existing addresses always keep working.
	 */
	public static function rewrite() {
		if ( self::rules_wanted() ) {
			$base = preg_quote( self::base(), '#' );
			add_rewrite_rule( '^' . $base . '/([^/]+)/([^/]+)/?$', 'index.php?qseo_hub=$matches[1]&qseo_hub2=$matches[2]', 'top' );
			add_rewrite_rule( '^' . $base . '/([^/]+)/?$', 'index.php?qseo_hub=$matches[1]', 'top' );
			add_rewrite_rule( '^' . $base . '-sitemap\\.xml$', 'index.php?qseo_hub=__sitemap', 'top' );
		}
		if ( get_option( 'queryseo_flush' ) ) {
			delete_option( 'queryseo_flush' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Whether the address rules of the directory pages should exist.
	 *
	 * @return bool
	 */
	private static function rules_wanted() {
		if ( 'off' === self::mode() ) {
			return false;
		}
		return '' === QuerySEO_Settings::base_conflict( self::base(), true );
	}

	/**
	 * Gives the request back to WordPress when the directory pages are off, or when a page
	 * or post already lives at the address asked for (for example, a page created after the
	 * address rules were saved). That content always wins over a directory page.
	 *
	 * @param array $query_vars Query variables of the request.
	 * @return array
	 */
	public static function existing_content_first( $query_vars ) {
		if ( empty( $query_vars['qseo_hub'] ) ) {
			return $query_vars;
		}
		$first = sanitize_title( (string) $query_vars['qseo_hub'] );
		if ( '__sitemap' === $first ) {
			return 'off' === self::mode() ? array( 'error' => '404' ) : $query_vars;
		}
		$second = isset( $query_vars['qseo_hub2'] ) ? sanitize_title( (string) $query_vars['qseo_hub2'] ) : '';
		$path   = self::base() . '/' . $first . ( '' !== $second ? '/' . $second : '' );
		$page   = get_page_by_path( $path, OBJECT, 'page' );
		if ( $page && 'trash' !== $page->post_status ) {
			return array( 'pagename' => $path );
		}
		if ( 'off' === self::mode() ) {
			return array( 'error' => '404' );
		}
		return $query_vars;
	}

	/**
	 * WordPress must not "correct" the address of a directory page or of its sitemap.
	 *
	 * @param string|false $redirect Address WordPress wants to send the visitor to.
	 * @param string       $request  Address asked for.
	 * @return string|false
	 */
	public static function no_redirect( $redirect, $request ) {
		return '' !== (string) get_query_var( 'qseo_hub' ) ? false : $redirect;
	}

	/**
	 * Query variables of the directory pages.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'qseo_hub';
		$vars[] = 'qseo_hub2';
		return $vars;
	}

	/**
	 * Saved index of the directory pages.
	 *
	 * @return array
	 */
	public static function index() {
		$hubs = get_option( QuerySEO_Analyzer::HUBS_OPTION, array() );
		return is_array( $hubs ) && ! empty( $hubs['type'] ) ? $hubs : array(
			'type'   => '',
			'cats'   => array(),
			'locs'   => array(),
			'combos' => array(),
		);
	}

	/**
	 * Address of a directory page.
	 *
	 * @param string $first  Category or city slug.
	 * @param string $second City slug, for a category in a city.
	 * @return string
	 */
	public static function url( $first, $second = '' ) {
		$path = self::base() . '/' . $first . '/' . ( '' !== $second ? $second . '/' : '' );
		return home_url( user_trailingslashit( $path ) );
	}

	/**
	 * Address of a resolved page.
	 *
	 * @param array $hub Page.
	 * @return string
	 */
	public static function page_url( $hub ) {
		if ( 'combo' === $hub['kind'] ) {
			return self::url( $hub['cat'], $hub['loc'] );
		}
		return self::url( 'cat' === $hub['kind'] ? $hub['cat'] : $hub['loc'] );
	}

	/**
	 * Address of the sitemap of the directory pages.
	 *
	 * @return string
	 */
	public static function sitemap_url() {
		return home_url( '/' . self::base() . '-sitemap.xml' );
	}

	/**
	 * Every published directory page with enough listings: address => last change.
	 *
	 * @return array
	 */
	public static function indexable_pages() {
		$hubs     = self::index();
		$settings = QuerySEO_Settings::get();
		$min      = (int) $settings['min_listings'];
		$pages    = array();
		$add      = function ( $url, $ids ) use ( &$pages, $min ) {
			if ( count( $ids ) < $min ) {
				return;
			}
			$last = 0;
			foreach ( $ids as $id ) {
				$time = (int) get_post_modified_time( 'U', true, $id );
				$last = max( $last, $time );
			}
			$pages[ $url ] = $last;
		};
		foreach ( $hubs['cats'] as $slug => $cat ) {
			$add( self::url( $slug ), $cat['ids'] );
		}
		foreach ( $hubs['locs'] as $slug => $loc ) {
			$add( self::url( $slug ), $loc['ids'] );
		}
		foreach ( $hubs['combos'] as $key => $ids ) {
			list( $cat, $loc ) = explode( '/', $key );
			$add( self::url( $cat, $loc ), $ids );
		}
		return $pages;
	}

	/**
	 * Prints the sitemap of the directory pages (only when they are published).
	 */
	private static function sitemap() {
		if ( ! self::live() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( self::indexable_pages() as $url => $last ) {
			echo "\t<url><loc>" . esc_url( $url ) . '</loc>';
			if ( $last ) {
				echo '<lastmod>' . esc_html( gmdate( 'c', $last ) ) . '</lastmod>';
			}
			echo "</url>\n";
		}
		echo '</urlset>';
		exit;
	}

	/**
	 * Adds the directory sitemap to the sitemap index of Rank Math or Yoast SEO.
	 *
	 * @param string $xml Extra entries of the index.
	 * @return string
	 */
	public static function sitemap_index_entry( $xml ) {
		if ( ! self::live() || ! self::indexable_pages() ) {
			return $xml;
		}
		$last = max( self::indexable_pages() );
		return $xml . '<sitemap><loc>' . esc_url( self::sitemap_url() ) . '</loc>' . ( $last ? '<lastmod>' . esc_html( gmdate( 'c', $last ) ) . '</lastmod>' : '' ) . '</sitemap>' . "\n";
	}

	/**
	 * Without Rank Math or Yoast SEO, the directory sitemap is announced in robots.txt.
	 *
	 * @param string $output Robots.txt.
	 * @param bool   $public Whether the site is public.
	 * @return string
	 */
	public static function robots_txt( $output, $public ) {
		if ( $public && self::live() && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'WPSEO_VERSION' ) ) {
			$output .= "\nSitemap: " . esc_url_raw( self::sitemap_url() ) . "\n";
		}
		return $output;
	}

	/**
	 * Name used for the listings in titles ("Businesses in Murcia").
	 *
	 * @param array $hubs Index.
	 * @return string
	 */
	private static function plural( $hubs ) {
		$settings = QuerySEO_Settings::get();
		if ( '' !== trim( $settings['hub_plural'] ) ) {
			return trim( $settings['hub_plural'] );
		}
		$object = get_post_type_object( $hubs['type'] );
		return $object ? $object->labels->name : __( 'Listings', 'queryseo' );
	}

	/**
	 * Works out which page an address asks for.
	 *
	 * @param string $first  First part.
	 * @param string $second Second part.
	 * @return array|null
	 */
	public static function resolve( $first, $second ) {
		$hubs   = self::index();
		$first  = sanitize_title( $first );
		$second = sanitize_title( $second );

		if ( '' !== $second ) {
			if ( isset( $hubs['cats'][ $first ], $hubs['locs'][ $second ], $hubs['combos'][ $first . '/' . $second ] ) ) {
				return array(
					'kind' => 'combo',
					'cat'  => $first,
					'loc'  => $second,
					/* translators: 1: category, 2: city. */
					'title' => sprintf( __( '%1$s in %2$s', 'queryseo' ), $hubs['cats'][ $first ]['name'], $hubs['locs'][ $second ]['name'] ),
					'ids'  => $hubs['combos'][ $first . '/' . $second ],
				);
			}
			return null;
		}
		if ( isset( $hubs['cats'][ $first ] ) ) {
			return array(
				'kind'  => 'cat',
				'cat'   => $first,
				'loc'   => '',
				'title' => $hubs['cats'][ $first ]['name'],
				'ids'   => $hubs['cats'][ $first ]['ids'],
			);
		}
		if ( isset( $hubs['locs'][ $first ] ) ) {
			return array(
				'kind'  => 'loc',
				'cat'   => '',
				'loc'   => $first,
				/* translators: 1: name of the listings, 2: city. */
				'title' => sprintf( __( '%1$s in %2$s', 'queryseo' ), self::plural( $hubs ), $hubs['locs'][ $first ]['name'] ),
				'ids'   => $hubs['locs'][ $first ]['ids'],
			);
		}
		return null;
	}

	/**
	 * Shows a directory page, or a "not found" page when it does not exist or is not visible.
	 */
	public static function route() {
		$first = (string) get_query_var( 'qseo_hub' );
		if ( '' === $first ) {
			return;
		}
		if ( '__sitemap' === $first ) {
			self::sitemap();
			return;
		}
		$hub = self::resolve( $first, (string) get_query_var( 'qseo_hub2' ) );
		if ( ! $hub || ! self::visible() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$settings          = QuerySEO_Settings::get();
		$hub['indexable']  = count( $hub['ids'] ) >= (int) $settings['min_listings'];
		self::$current     = $hub;

		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_home = false;
		status_header( 200 );
		if ( self::preview() ) {
			nocache_headers();
		}

		$url         = self::page_url( $hub );
		$title       = $hub['title'] . ' – ' . get_bloginfo( 'name' );
		$description = self::intro( $hub, self::index(), count( $hub['ids'] ) );
		$noindex     = ! self::live() || ! $hub['indexable'];

		// Also as a header, in case the theme does not print the robots tag.
		if ( $noindex && ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, follow', true );
		}

		// Title, description, canonical address and robots for WordPress, Rank Math and Yoast SEO.
		$give_title = function () use ( $title ) {
			return $title;
		};
		$give_desc  = function () use ( $description ) {
			return $description;
		};
		$give_url   = function () use ( $url ) {
			return $url;
		};
		add_filter( 'pre_get_document_title', $give_title, 99 );
		add_filter( 'rank_math/frontend/title', $give_title, 99 );
		add_filter( 'wpseo_title', $give_title, 99 );
		add_filter( 'rank_math/frontend/description', $give_desc, 99 );
		add_filter( 'wpseo_metadesc', $give_desc, 99 );
		add_filter( 'rank_math/frontend/canonical', $give_url, 99 );
		add_filter( 'wpseo_canonical', $give_url, 99 );
		add_filter( 'rank_math/opengraph/url', $give_url, 99 );
		add_filter( 'wpseo_opengraph_url', $give_url, 99 );
		add_filter(
			'rank_math/frontend/robots',
			function ( $robots ) use ( $noindex ) {
				$robots['index']  = $noindex ? 'noindex' : 'index';
				$robots['follow'] = 'follow';
				return $robots;
			},
			99
		);
		add_filter(
			'wpseo_robots',
			function () use ( $noindex ) {
				return $noindex ? 'noindex, follow' : 'index, follow';
			},
			99
		);
		add_filter(
			'wp_robots',
			function ( $robots ) use ( $noindex ) {
				if ( $noindex ) {
					$robots['noindex'] = true;
					$robots['follow']  = true;
				}
				return $robots;
			},
			99
		);
		if ( ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'WPSEO_VERSION' ) ) {
			add_action(
				'wp_head',
				function () use ( $url, $description ) {
					echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
					echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
				},
				5
			);
		}
		// Structured data: inside the graph of Rank Math or Yoast SEO, replacing the page they
		// would describe by mistake (they take a directory page for the blog); otherwise on its own.
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'rank_math_schema' ), 99, 2 );
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'yoast_schema' ), 99, 2 );
		add_action( 'wp_head', array( __CLASS__, 'schema' ), 99 );
		$give_type = function () {
			return 'website';
		};
		add_filter( 'rank_math/opengraph/type', $give_type, 99 );
		add_filter( 'wpseo_opengraph_type', $give_type, 99 );
		add_filter(
			'template_include',
			function () {
				return QUERYSEO_DIR . 'templates/hub.php';
			},
			99
		);
	}

	/**
	 * Featured listings of QueryPress Pro: whether the add-on is active, its label and colours.
	 *
	 * @return array|null Null without QueryPress Pro.
	 */
	public static function featured_style() {
		if ( ! class_exists( 'QueryPress_Pro_Featured' ) || ! method_exists( 'QueryPress_Pro_Featured', 'is_featured' ) ) {
			return null;
		}
		$label = '';
		$color = '';
		if ( class_exists( 'QueryPress_Pro' ) && method_exists( 'QueryPress_Pro', 'get_setting' ) ) {
			$label = trim( (string) QueryPress_Pro::get_setting( 'featured_label' ) );
			$color = (string) QueryPress_Pro::get_setting( 'featured_color' );
		}
		$color = sanitize_hex_color( $color );
		$color = $color ? $color : '#f2a900';
		$text  = ( class_exists( 'QueryPress_Pro' ) && method_exists( 'QueryPress_Pro', 'is_dark_color' ) && QueryPress_Pro::is_dark_color( $color ) ) ? '#ffffff' : '#1f2933';
		return array(
			'label' => '' !== $label ? $label : __( 'Featured', 'queryseo' ),
			'color' => $color,
			'text'  => $text,
		);
	}

	/**
	 * Name of a directory page for something in a place ("Dentists in Murcia").
	 *
	 * @param string $what  Category, or name of the listings.
	 * @param string $where City.
	 * @return string
	 */
	private static function in_place( $what, $where ) {
		/* translators: 1: category or name of the listings, 2: city. */
		return sprintf( __( '%1$s in %2$s', 'queryseo' ), $what, $where );
	}

	/**
	 * Whether a listing is featured in QueryPress Pro.
	 *
	 * @param int $id Listing.
	 * @return bool
	 */
	public static function is_featured( $id ) {
		return class_exists( 'QueryPress_Pro_Featured' ) && method_exists( 'QueryPress_Pro_Featured', 'is_featured' ) && QueryPress_Pro_Featured::is_featured( (int) $id );
	}

	/**
	 * Listings of a page in the order they are shown: featured ones first, the rest as they were.
	 *
	 * @param array $ids Listing IDs.
	 * @return array
	 */
	public static function ordered_ids( $ids ) {
		if ( ! self::featured_style() ) {
			return array_values( $ids );
		}
		$featured = array();
		$rest     = array();
		foreach ( $ids as $id ) {
			if ( self::is_featured( $id ) ) {
				$featured[] = $id;
			} else {
				$rest[] = $id;
			}
		}
		return array_merge( $featured, $rest );
	}

	/**
	 * HTML of the page being shown.
	 *
	 * @return string
	 */
	public static function render() {
		$hub = self::$current;
		if ( ! $hub ) {
			return '';
		}
		QuerySEO_Frontend::style();
		$hubs     = self::index();
		$settings = QuerySEO_Settings::get();
		$min      = (int) $settings['min_listings'];
		$count    = count( $hub['ids'] );
		$html     = '';

		if ( self::preview() ) {
			$html .= '<p class="qseo-preview-note">' . esc_html__( 'QuerySEO preview: only administrators can open this page. Visitors and Google get a "not found" page.', 'queryseo' ) . '</p>';
		} elseif ( 'noindex' === self::mode() && current_user_can( 'manage_options' ) ) {
			$html .= '<p class="qseo-preview-note">' . esc_html__( 'Only administrators see this note: directory pages are published without indexing. Visitors can open this page, but Google is told not to index it and it is not in any sitemap.', 'queryseo' ) . '</p>';
		}
		if ( ! $hub['indexable'] && 'noindex' !== self::mode() && current_user_can( 'manage_options' ) ) {
			/* translators: %d: minimum number of listings. */
			$text  = self::live()
				/* translators: %d: minimum number of listings. */
				? __( 'Only administrators see this note: this page has fewer than %d listings, so it stays out of Google (noindex) and out of the sitemap.', 'queryseo' )
				/* translators: %d: minimum number of listings. */
				: __( 'This page has fewer than %d listings: when published it will stay out of Google.', 'queryseo' );
			$html .= '<p class="qseo-preview-note qseo-warn">' . esc_html( sprintf( $text, $min ) ) . '</p>';
		}

		// Breadcrumbs: home > category > city.
		$crumbs = array( '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'queryseo' ) . '</a>' );
		if ( 'combo' === $hub['kind'] ) {
			$crumbs[] = '<a href="' . esc_url( self::url( $hub['cat'] ) ) . '">' . esc_html( $hubs['cats'][ $hub['cat'] ]['name'] ) . '</a>';
		}
		$crumbs[] = '<span aria-current="page">' . esc_html( $hub['title'] ) . '</span>';
		$html    .= '<nav class="qseo-crumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'queryseo' ) . '">' . implode( ' › ', $crumbs ) . '</nav>';

		$html .= '<h1 class="qseo-hub-title">' . esc_html( $hub['title'] ) . '</h1>';
		$html .= '<p class="qseo-hub-intro">' . esc_html( self::intro( $hub, $hubs, $count ) ) . '</p>';

		// Listings.
		$skip       = '';
		$location   = QuerySEO_Settings::location_source( $hubs['type'] );
		if ( 'cat' !== $hub['kind'] && 0 === strpos( $location, 'meta:' ) ) {
			$skip = substr( $location, 5 );
		}
		$any_image = false;
		foreach ( $hub['ids'] as $id ) {
			if ( has_post_thumbnail( $id ) ) {
				$any_image = true;
				break;
			}
		}
		$featured_style = self::featured_style();
		$cards_style    = $featured_style ? ' style="--qseo-featured:' . esc_attr( $featured_style['color'] ) . ';--qseo-featured-text:' . esc_attr( $featured_style['text'] ) . '"' : '';
		$html          .= '<div class="qseo-cards"' . $cards_style . '>';
		foreach ( self::ordered_ids( $hub['ids'] ) as $id ) {
			if ( 'publish' !== get_post_status( $id ) ) {
				continue;
			}
			$url      = get_permalink( $id );
			$featured = $featured_style && self::is_featured( $id );
			$classes  = 'qseo-card' . ( $featured ? ' qseo-featured' : '' ) . ( ( has_post_thumbnail( $id ) || $any_image ) ? ' qseo-has-img' : '' );
			$html    .= '<article class="' . esc_attr( $classes ) . '">';
			if ( $featured ) {
				$html .= '<span class="qseo-featured-badge"><span aria-hidden="true">★</span> ' . esc_html( $featured_style['label'] ) . '</span>';
			}
			if ( has_post_thumbnail( $id ) ) {
				$html .= '<a href="' . esc_url( $url ) . '" class="qseo-card-img">' . get_the_post_thumbnail( $id, 'medium' ) . '</a>';
			} elseif ( $any_image ) {
				$html .= '<a href="' . esc_url( $url ) . '" class="qseo-card-img qseo-card-empty" aria-hidden="true" tabindex="-1"></a>';
			}
			$html .= '<h2><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h2>';
			$html .= self::card_fields( $id, $skip );
			$html .= '<a class="qseo-card-btn" href="' . esc_url( $url ) . '">' . esc_html__( 'View listing', 'queryseo' ) . '</a>';
			$html .= '</article>';
		}
		$html .= '</div>';

		// Related directory pages: the web of links between categories and cities.
		$related = self::related( $hub, $hubs, $min );
		if ( $related ) {
			$html .= '<aside class="qseo-related"><p class="qseo-related-title">' . esc_html__( 'Also in the directory', 'queryseo' ) . '</p><ul>';
			foreach ( $related as $link ) {
				$html .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a> <span class="qseo-n">(' . esc_html( number_format_i18n( $link[2] ) ) . ')</span></li>';
			}
			$html .= '</ul></aside>';
		}

		return $html;
	}

	/**
	 * Opening sentence of a directory page, with the numbers of the directory.
	 *
	 * @param array $hub   Page.
	 * @param array $hubs  Index.
	 * @param int   $count Listings on the page.
	 * @return string
	 */
	public static function intro( $hub, $hubs, $count ) {
		if ( 'combo' === $hub['kind'] ) {
			$cat = $hubs['cats'][ $hub['cat'] ];
			$loc = $hubs['locs'][ $hub['loc'] ];
			/* translators: 1: listings on the page, 2: category, 3: city, 4: listings in the category, 5: listings in the city. */
			return sprintf( __( '%1$d listings of %2$s in %3$s. In the whole directory there are %4$d in %2$s and %5$d in %3$s.', 'queryseo' ), $count, $cat['name'], $loc['name'], count( $cat['ids'] ), count( $loc['ids'] ) );
		}
		$other = array();
		foreach ( array_keys( $hubs['combos'] ) as $key ) {
			list( $cat, $loc ) = explode( '/', $key );
			if ( 'cat' === $hub['kind'] && $cat === $hub['cat'] ) {
				$other[ $loc ] = true;
			} elseif ( 'loc' === $hub['kind'] && $loc === $hub['loc'] ) {
				$other[ $cat ] = true;
			}
		}
		if ( 'cat' === $hub['kind'] ) {
			/* translators: 1: listings, 2: category, 3: number of cities. */
			return sprintf( _n( '%1$d listings in %2$s, in %3$d city.', '%1$d listings in %2$s, in %3$d cities.', count( $other ), 'queryseo' ), $count, $hub['title'], count( $other ) );
		}
		/* translators: 1: listings, 2: city, 3: number of categories. */
		return sprintf( _n( '%1$d listings in %2$s, in %3$d category.', '%1$d listings in %2$s, in %3$d categories.', count( $other ), 'queryseo' ), $count, $hubs['locs'][ $hub['loc'] ]['name'], count( $other ) );
	}

	/**
	 * Structured data of the page: a collection with its list of listings, and its breadcrumbs.
	 *
	 * @return array Two pieces of a schema graph, or none when no page is being shown.
	 */
	public static function schema_pieces() {
		$hub = self::$current;
		if ( ! $hub ) {
			return array();
		}
		$hubs  = self::index();
		$url   = self::page_url( $hub );
		$list  = array();
		$index = 0;
		foreach ( self::ordered_ids( $hub['ids'] ) as $id ) {
			if ( 'publish' !== get_post_status( $id ) ) {
				continue;
			}
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => ++$index,
				'url'      => get_permalink( $id ),
				'name'     => get_the_title( $id ),
			);
		}
		$crumbs = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Home', 'queryseo' ),
				'item'     => home_url( '/' ),
			),
		);
		if ( 'combo' === $hub['kind'] ) {
			$crumbs[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $hubs['cats'][ $hub['cat'] ]['name'],
				'item'     => self::url( $hub['cat'] ),
			);
		}
		$crumbs[] = array(
			'@type'    => 'ListItem',
			'position' => count( $crumbs ) + 1,
			'name'     => $hub['title'],
			'item'     => $url,
		);
		return array(
			array(
				'@type'       => 'CollectionPage',
				'@id'         => $url . '#webpage',
				'url'         => $url,
				'name'        => $hub['title'],
				'description' => self::intro( $hub, $hubs, count( $hub['ids'] ) ),
				'isPartOf'    => array( '@id' => home_url( '/' ) . '#website' ),
				'breadcrumb'  => array( '@id' => $url . '#breadcrumb' ),
				'mainEntity'  => array(
					'@type'           => 'ItemList',
					'numberOfItems'   => count( $list ),
					'itemListElement' => $list,
				),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $url . '#breadcrumb',
				'itemListElement' => $crumbs,
			),
		);
	}

	/**
	 * Whether a piece of a schema graph describes the page itself (and must give way to ours).
	 *
	 * @param mixed $piece Piece.
	 * @return bool
	 */
	private static function is_page_piece( $piece ) {
		if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
			return false;
		}
		$page_types = array( 'WebPage', 'CollectionPage', 'ItemPage', 'SearchResultsPage', 'ProfilePage', 'BreadcrumbList', 'Article', 'BlogPosting', 'NewsArticle', 'Blog' );
		return (bool) array_intersect( (array) $piece['@type'], $page_types );
	}

	/**
	 * Rank Math: our page and breadcrumbs replace the ones it would print.
	 *
	 * @param array $data   Pieces of the graph.
	 * @param mixed $jsonld Rank Math object.
	 * @return array
	 */
	public static function rank_math_schema( $data, $jsonld = null ) {
		$pieces = self::schema_pieces();
		if ( ! $pieces || ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $data as $key => $piece ) {
			if ( self::is_page_piece( $piece ) ) {
				unset( $data[ $key ] );
			}
		}
		$data['WebPage']        = $pieces[0];
		$data['BreadcrumbList'] = $pieces[1];
		self::$schema_merged    = true;
		return $data;
	}

	/**
	 * Yoast SEO: our page and breadcrumbs replace the ones it would print.
	 *
	 * @param array $graph   Pieces of the graph.
	 * @param mixed $context Yoast context.
	 * @return array
	 */
	public static function yoast_schema( $graph, $context = null ) {
		$pieces = self::schema_pieces();
		if ( ! $pieces || ! is_array( $graph ) ) {
			return $graph;
		}
		$graph = array_values(
			array_filter(
				$graph,
				function ( $piece ) {
					return ! self::is_page_piece( $piece );
				}
			)
		);
		$graph[]             = $pieces[0];
		$graph[]             = $pieces[1];
		self::$schema_merged = true;
		return $graph;
	}

	/**
	 * Prints the structured data on its own, when no SEO plugin took it into its graph.
	 */
	public static function schema() {
		if ( self::$schema_merged ) {
			return;
		}
		$pieces = self::schema_pieces();
		if ( ! $pieces ) {
			return;
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $pieces,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
	}

	/**
	 * A few data of a listing for its card (fields of Paco Live Search & Directory when available).
	 *
	 * @param int    $id   Listing.
	 * @param string $skip Meta key not to show (the city on a city page).
	 * @return string HTML.
	 */
	private static function card_fields( $id, $skip = '' ) {
		$html = '';
		if ( class_exists( 'QueryPress_Plugin' ) && method_exists( 'QueryPress_Plugin', 'format_field_value' ) ) {
			$shown = 0;
			foreach ( (array) QueryPress_Plugin::get_fields() as $field ) {
				if ( empty( $field['key'] ) ) {
					continue;
				}
				$meta_key = QueryPress_Plugin::get_meta_key( $field['key'] );
				if ( $meta_key === $skip ) {
					continue;
				}
				$raw = get_post_meta( $id, $meta_key, true );
				if ( ! is_scalar( $raw ) || '' === trim( (string) $raw ) ) {
					continue;
				}
				$label = ! empty( $field['label'] ) ? $field['label'] : $field['key'];
				$html .= '<li><span>' . esc_html( $label ) . ':</span> ' . esc_html( QueryPress_Plugin::format_field_value( $field, $raw ) ) . '</li>';
				++$shown;
				if ( $shown >= 3 ) {
					break;
				}
			}
			if ( '' !== $html ) {
				return '<ul class="qseo-card-fields">' . $html . '</ul>';
			}
		}
		$excerpt = get_the_excerpt( $id );
		return '' !== $excerpt ? '<p>' . esc_html( wp_trim_words( $excerpt, 20 ) ) . '</p>' : '';
	}

	/**
	 * Directory pages to link from a page: up to its category, across to its cities or categories.
	 *
	 * @param array $hub  Current page.
	 * @param array $hubs Index.
	 * @param int   $min  Minimum listings.
	 * @return array List of array( url, label, count ).
	 */
	private static function related( $hub, $hubs, $min ) {
		$links = array();
		if ( 'cat' === $hub['kind'] ) {
			foreach ( $hubs['combos'] as $key => $ids ) {
				list( $cat, $loc ) = explode( '/', $key );
				if ( $cat === $hub['cat'] && count( $ids ) >= $min ) {
					$links[] = array( self::url( $cat, $loc ), self::in_place( $hubs['cats'][ $cat ]['name'], $hubs['locs'][ $loc ]['name'] ), count( $ids ) );
				}
			}
		} elseif ( 'loc' === $hub['kind'] ) {
			foreach ( $hubs['combos'] as $key => $ids ) {
				list( $cat, $loc ) = explode( '/', $key );
				if ( $loc === $hub['loc'] && count( $ids ) >= $min ) {
					$links[] = array( self::url( $cat, $loc ), self::in_place( $hubs['cats'][ $cat ]['name'], $hubs['locs'][ $loc ]['name'] ), count( $ids ) );
				}
			}
		} else {
			$links[] = array( self::url( $hub['cat'] ), $hubs['cats'][ $hub['cat'] ]['name'], count( $hubs['cats'][ $hub['cat'] ]['ids'] ) );
			$links[] = array( self::url( $hub['loc'] ), self::in_place( self::plural( $hubs ), $hubs['locs'][ $hub['loc'] ]['name'] ), count( $hubs['locs'][ $hub['loc'] ]['ids'] ) );
			foreach ( $hubs['combos'] as $key => $ids ) {
				list( $cat, $loc ) = explode( '/', $key );
				if ( $cat === $hub['cat'] && $loc !== $hub['loc'] && count( $ids ) >= $min ) {
					$links[] = array( self::url( $cat, $loc ), self::in_place( $hubs['cats'][ $cat ]['name'], $hubs['locs'][ $loc ]['name'] ), count( $ids ) );
				}
			}
		}
		return array_slice( $links, 0, 12 );
	}

	/**
	 * At the end of each listing: links up to its directory pages.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function listing_block( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || ! self::visible() ) {
			return $content;
		}
		$hubs = self::index();
		$id   = get_the_ID();
		if ( get_post_type( $id ) !== $hubs['type'] ) {
			return $content;
		}
		$links = array();
		foreach ( $hubs['combos'] as $key => $ids ) {
			if ( in_array( (int) $id, $ids, true ) ) {
				list( $cat, $loc ) = explode( '/', $key );
				$links[]           = array( self::url( $cat, $loc ), self::in_place( $hubs['cats'][ $cat ]['name'], $hubs['locs'][ $loc ]['name'] ) );
				$links[]           = array( self::url( $cat ), $hubs['cats'][ $cat ]['name'] );
				$links[]           = array( self::url( $loc ), self::in_place( self::plural( $hubs ), $hubs['locs'][ $loc ]['name'] ) );
			}
		}
		if ( ! $links ) {
			return $content;
		}
		QuerySEO_Frontend::style();
		$items = '';
		$seen  = array();
		foreach ( $links as $link ) {
			if ( isset( $seen[ $link[0] ] ) ) {
				continue;
			}
			$seen[ $link[0] ] = true;
			$items           .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></li>';
		}
		$note = self::preview() ? '<p class="qseo-preview-note">' . esc_html__( 'QuerySEO preview: only administrators see this block.', 'queryseo' ) . '</p>' : '';
		return $content . '<aside class="qseo-related">' . $note . '<p class="qseo-related-title">' . esc_html__( 'See more like this', 'queryseo' ) . '</p><ul>' . $items . '</ul></aside>';
	}
}
