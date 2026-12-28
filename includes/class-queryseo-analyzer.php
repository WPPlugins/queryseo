<?php
/**
 * Analyzer: reads the site in small batches and builds the map of pillars, clusters and listings.
 * It only reads: nothing on the site is changed.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site analyzer.
 */
class QuerySEO_Analyzer {

	const MAP_OPTION     = 'queryseo_map';
	const SCAN_OPTION    = 'queryseo_scan';
	const PILLARS_OPTION = 'queryseo_pillars';
	const OVERRIDES_OPTION = 'queryseo_overrides';
	const LINKS_OPTION     = 'queryseo_links';
	const HUBS_OPTION      = 'queryseo_hubs';
	const BATCH          = 25;
	const MAX_ITEMS      = 3000;

	/**
	 * Starts a new analysis: collects the IDs to read.
	 *
	 * @return array Progress.
	 */
	public static function start() {
		$settings = QuerySEO_Settings::get();
		$types    = (array) $settings['post_types'];
		$ids      = array();

		if ( ! empty( $types ) ) {
			$page = 1;
			do {
				$chunk = get_posts(
					array(
						'post_type'        => $types,
						'post_status'      => 'publish',
						'posts_per_page'   => 500,
						'paged'            => $page,
						'fields'           => 'ids',
						'orderby'          => 'ID',
						'order'            => 'ASC',
						'lang'             => '',
					)
				);
				$ids = array_merge( $ids, array_map( 'intval', $chunk ) );
				++$page;
			} while ( count( $chunk ) === 500 && count( $ids ) < self::MAX_ITEMS );
		}

		$ids = array_slice( array_values( array_unique( $ids ) ), 0, self::MAX_ITEMS );
		update_option(
			self::SCAN_OPTION,
			array(
				'ids'   => $ids,
				'pos'   => 0,
				'items' => array(),
			),
			false
		);

		return array(
			'total' => count( $ids ),
			'done'  => 0,
		);
	}

	/**
	 * Reads the next batch of pages.
	 *
	 * @return array Progress.
	 */
	public static function step() {
		$scan = get_option( self::SCAN_OPTION );
		if ( ! is_array( $scan ) || ! isset( $scan['ids'] ) ) {
			return array(
				'total' => 0,
				'done'  => 0,
			);
		}

		$batch = array_slice( $scan['ids'], $scan['pos'], self::BATCH );
		$front = self::front_page_ids();
		foreach ( $batch as $id ) {
			$item = self::read_item( $id, $front );
			if ( $item ) {
				$scan['items'][ $id ] = $item;
			}
		}
		$scan['pos'] += count( $batch );
		update_option( self::SCAN_OPTION, $scan, false );

		return array(
			'total' => count( $scan['ids'] ),
			'done'  => $scan['pos'],
		);
	}

	/**
	 * Builds and saves the map from everything read.
	 *
	 * @return array Map.
	 */
	public static function finish() {
		$scan  = get_option( self::SCAN_OPTION );
		$items = ( is_array( $scan ) && isset( $scan['items'] ) ) ? $scan['items'] : array();
		$map   = self::build( $items );
		update_option( self::MAP_OPTION, $map, false );
		delete_option( self::SCAN_OPTION );
		return $map;
	}

	/**
	 * Daily background update: starts a full analysis and works on it in short turns.
	 */
	public static function run_all() {
		self::start();
		self::work();
	}

	/**
	 * Goes on with an analysis started in the background, if one is waiting.
	 */
	public static function continue_scan() {
		$scan = get_option( self::SCAN_OPTION );
		if ( is_array( $scan ) && isset( $scan['ids'] ) ) {
			self::work();
		}
	}

	/**
	 * Reads pages for about 20 seconds. If some are left, it goes on a minute later
	 * in a new background turn, so no hosting time limit is ever reached.
	 */
	private static function work() {
		$until    = microtime( true ) + 20;
		$progress = self::step();
		while ( $progress['done'] < $progress['total'] && microtime( true ) < $until ) {
			$progress = self::step();
		}
		if ( $progress['done'] >= $progress['total'] ) {
			self::finish();
			return;
		}
		if ( ! wp_next_scheduled( 'queryseo_daily_continue' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'queryseo_daily_continue' );
		}
	}

	/**
	 * Keeps the daily background update scheduled while links or pages are published.
	 */
	public static function schedule() {
		$settings = QuerySEO_Settings::get();
		$needed   = 'off' !== $settings['links_mode'] || 'off' !== $settings['hubs_mode'];
		$next     = wp_next_scheduled( 'queryseo_daily' );
		if ( $needed && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'queryseo_daily' );
		} elseif ( ! $needed && $next ) {
			wp_clear_scheduled_hook( 'queryseo_daily' );
		}
	}

	/**
	 * Rebuilds the map from the last read data (after choosing a pillar by hand).
	 */
	public static function rebuild() {
		$map = get_option( self::MAP_OPTION );
		if ( is_array( $map ) && isset( $map['raw'] ) ) {
			update_option( self::MAP_OPTION, self::build( $map['raw'] ), false );
		}
	}

	/**
	 * Saved map, or null when the site has not been analysed yet.
	 *
	 * @return array|null
	 */
	public static function get_map() {
		$map = get_option( self::MAP_OPTION );
		return is_array( $map ) ? $map : null;
	}

	/**
	 * IDs of the front page and its translations.
	 *
	 * @return array
	 */
	private static function front_page_ids() {
		$ids = array();
		if ( 'page' === get_option( 'show_on_front' ) ) {
			$front = (int) get_option( 'page_on_front' );
			if ( $front ) {
				$ids[] = $front;
				if ( function_exists( 'pll_get_post_translations' ) ) {
					$ids = array_merge( $ids, array_map( 'intval', (array) pll_get_post_translations( $front ) ) );
				}
			}
		}
		return array_unique( $ids );
	}

	/**
	 * Language of a post (Polylang or WPML), or '' on single-language sites.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	private static function language( $id ) {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = pll_get_post_language( $id, 'slug' );
			return $lang ? (string) $lang : '';
		}
		$details = apply_filters( 'wpml_post_language_details', null, $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		if ( is_array( $details ) && ! empty( $details['language_code'] ) ) {
			return (string) $details['language_code'];
		}
		return '';
	}

	/**
	 * Whether SEO plugins mark the post as noindex.
	 *
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	private static function is_noindex( $post ) {
		if ( post_password_required( $post ) ) {
			return true;
		}
		$rank_math = get_post_meta( $post->ID, 'rank_math_robots', true );
		if ( is_array( $rank_math ) && in_array( 'noindex', $rank_math, true ) ) {
			return true;
		}
		if ( '1' === (string) get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Focus keyword from Rank Math or Yoast.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	private static function focus_keyword( $id ) {
		$keyword = (string) get_post_meta( $id, 'rank_math_focus_keyword', true );
		if ( '' !== $keyword ) {
			$parts = explode( ',', $keyword );
			return trim( $parts[0] );
		}
		return trim( (string) get_post_meta( $id, '_yoast_wpseo_focuskw', true ) );
	}

	/**
	 * Main category of a post: the primary one in Rank Math or Yoast, else the first.
	 *
	 * @param int $id Post ID.
	 * @return array array( term ID, name ) or empty.
	 */
	private static function primary_category( $id ) {
		$cats = get_the_category( $id );
		if ( empty( $cats ) ) {
			return array();
		}
		$by_id = array();
		foreach ( $cats as $cat ) {
			$by_id[ (int) $cat->term_id ] = $cat->name;
		}
		foreach ( array( 'rank_math_primary_category', '_yoast_wpseo_primary_category' ) as $key ) {
			$primary = (int) get_post_meta( $id, $key, true );
			if ( $primary && isset( $by_id[ $primary ] ) ) {
				return array( $primary, $by_id[ $primary ] );
			}
		}
		return array( (int) $cats[0]->term_id, $cats[0]->name );
	}

	/**
	 * Reads one page, post or listing.
	 *
	 * @param int   $id    Post ID.
	 * @param array $front Front page IDs.
	 * @return array|null
	 */
	private static function read_item( $id, $front ) {
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return null;
		}

		// Blocks are rendered so links inside reusable blocks (synced patterns) count too.
		$content = function_exists( 'do_blocks' ) ? do_blocks( (string) $post->post_content ) : (string) $post->post_content;
		$text    = QuerySEO_Text::visible_text( $content );
		$keyword = self::focus_keyword( $id );
		$links   = array();
		if ( preg_match_all( '/<a\s[^>]*href\s*=\s*(["\'])(.*?)\1/is', $content, $found ) ) {
			foreach ( $found[2] as $href ) {
				$key = QuerySEO_Text::url_key( $href );
				if ( '' !== $key ) {
					$links[ $key ] = true;
				}
			}
		}

		$sales = (bool) preg_match( '#https?://(checkout\.freemius\.com|buy\.stripe\.com|[a-z0-9-]+\.gumroad\.com|[a-z0-9-]+\.lemonsqueezy\.com)|[?&]add-to-cart=#i', $content );

		$item = array(
			'id'      => (int) $id,
			'sales'   => $sales,
			'type'    => $post->post_type,
			'lang'    => self::language( $id ),
			'title'   => get_the_title( $post ),
			'url'     => (string) get_permalink( $post ),
			'front'   => in_array( (int) $id, $front, true ),
			'noindex' => self::is_noindex( $post ),
			'words'   => QuerySEO_Text::word_count( $text ),
			'kw'      => $keyword,
			'vector'  => QuerySEO_Text::vector( get_the_title( $post ), $keyword, $text ),
			'links'   => array_keys( $links ),
			'cat'     => array(),
			'terms'   => array(),
			'loc'     => '',
		);
		$item['key'] = QuerySEO_Text::url_key( $item['url'] );

		if ( 'post' === $post->post_type ) {
			$item['cat'] = self::primary_category( $id );
		}

		if ( in_array( $post->post_type, QuerySEO_Settings::listing_types(), true ) ) {
			$location = QuerySEO_Settings::location_source( $post->post_type );
			$taxonomy = self::listing_taxonomy( $post->post_type, $location );
			if ( $taxonomy ) {
				$terms = get_the_terms( $id, $taxonomy );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						$item['terms'][] = $term->name;
					}
				}
			}
			$item['loc'] = self::location_value( $id, $location );
		}

		return $item;
	}

	/**
	 * Taxonomy that holds the categories of a listing type.
	 *
	 * @param string $post_type Post type.
	 * @param string $location  Location source (skipped).
	 * @return string
	 */
	public static function listing_taxonomy( $post_type, $location ) {
		$fallback = '';
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
			if ( 'post_format' === $taxonomy->name || 'tax:' . $taxonomy->name === $location ) {
				continue;
			}
			if ( ! empty( $taxonomy->hierarchical ) ) {
				return $taxonomy->name;
			}
			if ( '' === $fallback ) {
				$fallback = $taxonomy->name;
			}
		}
		return $fallback;
	}

	/**
	 * Location ("city") of a listing.
	 *
	 * @param int    $id     Post ID.
	 * @param string $source Source key.
	 * @return string
	 */
	private static function location_value( $id, $source ) {
		if ( 0 === strpos( $source, 'tax:' ) ) {
			$terms = get_the_terms( $id, substr( $source, 4 ) );
			return ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';
		}
		if ( 0 === strpos( $source, 'meta:' ) ) {
			$value = get_post_meta( $id, substr( $source, 5 ), true );
			return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
		}
		return '';
	}

	/**
	 * Pages that are part of how the site works, not of its content: blog index,
	 * privacy policy, comparison page, shop pages. They are never grouped or flagged.
	 *
	 * @return array IDs.
	 */
	private static function system_ids() {
		$ids = array( (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) );

		$compare = get_option( 'querycompare_settings', array() );
		if ( is_array( $compare ) && ! empty( $compare['compare_page'] ) ) {
			$ids[] = (int) $compare['compare_page'];
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
				$ids[] = (int) wc_get_page_id( $wc_page );
			}
		}

		$ids = array_filter( $ids );
		if ( function_exists( 'pll_get_post_translations' ) ) {
			foreach ( $ids as $id ) {
				$ids = array_merge( $ids, array_map( 'intval', (array) pll_get_post_translations( $id ) ) );
			}
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * How strict the topic grouping is.
	 *
	 * @return array array( similarity to start a topic, similarity to join one ).
	 */
	private static function thresholds() {
		$settings = QuerySEO_Settings::get();
		$levels   = array(
			'broad'  => array( 0.10, 0.07 ),
			'normal' => array( 0.15, 0.10 ),
			'strict' => array( 0.18, 0.13 ),
		);
		return isset( $levels[ $settings['topic_precision'] ] ) ? $levels[ $settings['topic_precision'] ] : $levels['normal'];
	}

	/**
	 * Average similarity between a page and the pages of a topic.
	 *
	 * @param int   $id      Page.
	 * @param array $members Topic pages.
	 * @param array $sim     Similarity matrix.
	 * @return float
	 */
	private static function fit( $id, $members, $sim ) {
		$sum   = 0.0;
		$count = 0;
		foreach ( $members as $member ) {
			if ( $member !== $id && isset( $sim[ $id ][ $member ] ) ) {
				$sum += $sim[ $id ][ $member ];
				++$count;
			}
		}
		return $count ? $sum / $count : 0.0;
	}

	/**
	 * Whether a title announces a complete guide (a natural pillar).
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	private static function is_guide_title( $title ) {
		return (bool) preg_match( '/\b(guia completa|guia definitiva|todo sobre|complete guide|ultimate guide|everything about|definitive guide)\b/', QuerySEO_Text::fold( $title ) );
	}

	/**
	 * Index of the category and city pages of the directory: which listings each one shows.
	 * Only the first listing type is used for these pages.
	 *
	 * @param array $items         Items.
	 * @param array $listing_types Listing types.
	 */
	private static function build_hubs( $items, $listing_types ) {
		$hubs = array(
			'type'   => '',
			'cats'   => array(),
			'locs'   => array(),
			'combos' => array(),
		);
		$type = $listing_types ? $listing_types[0] : '';
		if ( '' !== $type ) {
			$hubs['type'] = $type;
			foreach ( $items as $id => $item ) {
				if ( $item['type'] !== $type || $item['noindex'] ) {
					continue;
				}
				$loc_slug = '';
				if ( '' !== $item['loc'] ) {
					$loc_slug = sanitize_title( $item['loc'] );
					if ( ! isset( $hubs['locs'][ $loc_slug ] ) ) {
						$hubs['locs'][ $loc_slug ] = array(
							'name' => $item['loc'],
							'ids'  => array(),
						);
					}
					$hubs['locs'][ $loc_slug ]['ids'][] = (int) $id;
				}
				foreach ( $item['terms'] as $term ) {
					$cat_slug = sanitize_title( $term );
					if ( ! isset( $hubs['cats'][ $cat_slug ] ) ) {
						$hubs['cats'][ $cat_slug ] = array(
							'name' => $term,
							'ids'  => array(),
						);
					}
					$hubs['cats'][ $cat_slug ]['ids'][] = (int) $id;
					if ( '' !== $loc_slug ) {
						$hubs['combos'][ $cat_slug . '/' . $loc_slug ][] = (int) $id;
					}
				}
			}
		}
		update_option( self::HUBS_OPTION, $hubs, false );
	}

	/**
	 * Short, steady name of a topic: the focus keyword of its pillar, or its title.
	 *
	 * @param array $pillar Pillar item.
	 * @return string
	 */
	private static function topic_name( $pillar ) {
		$name = '' !== $pillar['kw'] ? $pillar['kw'] : $pillar['title'];
		if ( function_exists( 'mb_strtoupper' ) ) {
			return mb_strtoupper( mb_substr( $name, 0, 1 ) ) . mb_substr( $name, 1 );
		}
		return ucfirst( $name );
	}

	/**
	 * Index of the topic that holds a page.
	 *
	 * @param int   $id     Page.
	 * @param array $topics Topics.
	 * @return int|null
	 */
	private static function topic_of( $id, $topics ) {
		foreach ( $topics as $index => $members ) {
			if ( in_array( (int) $id, $members, true ) ) {
				return $index;
			}
		}
		return null;
	}

	/**
	 * Your own changes to the topics.
	 *
	 * @return array array( 'assign' => page => topic page (0 = out of topics), 'merge' => topic page => topic page ).
	 */
	public static function overrides() {
		$saved = get_option( self::OVERRIDES_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'assign' => isset( $saved['assign'] ) && is_array( $saved['assign'] ) ? $saved['assign'] : array(),
			'merge'  => isset( $saved['merge'] ) && is_array( $saved['merge'] ) ? $saved['merge'] : array(),
		);
	}

	/**
	 * Whether a page title is a legal page (privacy, cookies, terms, refunds).
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	private static function is_legal_title( $title ) {
		return (bool) preg_match( '/\b(politica de|aviso legal|terminos|condiciones|privacy|cookie|legal notice|terms|refund policy|imprint|impressum)\b/', QuerySEO_Text::fold( $title ) );
	}

	/**
	 * Groups pages of one language into topics by what they talk about.
	 *
	 * @param array $ids     Page IDs.
	 * @param array $vectors ID => weighed vector.
	 * @param array $titles  ID => weighed vector of the title and keyword.
	 * @param array $items   Items.
	 * @param float $limit   Minimum similarity.
	 * @return array array( list of topics (ID lists), similarity matrix ).
	 */
	private static function cluster( $ids, $vectors, $titles, $items, $limit ) {
		$sim   = array();
		$count = count( $ids );
		for ( $i = 0; $i < $count; $i++ ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$a     = $ids[ $i ];
				$b     = $ids[ $j ];
				// What the page says weighs 60 %, what its title and keyword promise 40 %.
				$value = 0.6 * QuerySEO_Text::cosine( $vectors[ $a ], $vectors[ $b ] ) + 0.4 * QuerySEO_Text::cosine( $titles[ $a ], $titles[ $b ] );
				if ( ! empty( $items[ $a ]['cat'] ) && ! empty( $items[ $b ]['cat'] ) && $items[ $a ]['cat'][0] === $items[ $b ]['cat'][0] ) {
					$value += 0.03;
				}
				$sim[ $a ][ $b ] = $value;
				$sim[ $b ][ $a ] = $value;
			}
		}

		// Average-linkage grouping: join the two closest groups until none are close enough.
		$groups = array();
		$size   = array();
		$link   = array();
		foreach ( $ids as $id ) {
			$groups[ $id ] = array( $id );
			$size[ $id ]   = 1;
		}
		foreach ( $ids as $a ) {
			foreach ( $ids as $b ) {
				if ( $a !== $b ) {
					$link[ $a ][ $b ] = $sim[ $a ][ $b ];
				}
			}
		}

		while ( count( $groups ) > 1 ) {
			$best  = -1;
			$pair  = null;
			$names = array_keys( $groups );
			$total = count( $names );
			for ( $i = 0; $i < $total; $i++ ) {
				for ( $j = $i + 1; $j < $total; $j++ ) {
					$value = $link[ $names[ $i ] ][ $names[ $j ] ];
					if ( $value > $best ) {
						$best = $value;
						$pair = array( $names[ $i ], $names[ $j ] );
					}
				}
			}
			if ( $best < $limit || null === $pair ) {
				break;
			}
			list( $keep, $gone ) = $pair;
			foreach ( array_keys( $groups ) as $other ) {
				if ( $other === $keep || $other === $gone ) {
					continue;
				}
				$value                   = ( $size[ $keep ] * $link[ $keep ][ $other ] + $size[ $gone ] * $link[ $gone ][ $other ] ) / ( $size[ $keep ] + $size[ $gone ] );
				$link[ $keep ][ $other ] = $value;
				$link[ $other ][ $keep ] = $value;
				unset( $link[ $other ][ $gone ] );
			}
			$groups[ $keep ] = array_merge( $groups[ $keep ], $groups[ $gone ] );
			$size[ $keep ]  += $size[ $gone ];
			unset( $groups[ $gone ], $size[ $gone ], $link[ $gone ] );
		}

		return array( array_values( $groups ), $sim );
	}

	/**
	 * Builds the map.
	 *
	 * @param array $items Items read, keyed by ID.
	 * @return array
	 */
	private static function build( $items ) {
		$settings = QuerySEO_Settings::get();
		$system   = self::system_ids();
		$by_key   = array();
		foreach ( $items as $id => $item ) {
			$items[ $id ]['system'] = in_array( (int) $id, $system, true ) || ( 'page' === $item['type'] && self::is_legal_title( $item['title'] ) );
			if ( ! isset( $items[ $id ]['sales'] ) ) {
				$items[ $id ]['sales'] = false;
			}
			if ( '' !== $item['key'] ) {
				$by_key[ $item['key'] ] = (int) $id;
			}
		}

		// Links between pages.
		$inbound = array_fill_keys( array_keys( $items ), 0 );
		$out     = array();
		foreach ( $items as $id => $item ) {
			$out[ $id ] = array();
			foreach ( $item['links'] as $key ) {
				if ( isset( $by_key[ $key ] ) && (int) $by_key[ $key ] !== (int) $id ) {
					$out[ $id ][ $by_key[ $key ] ] = true;
				}
			}
			foreach ( array_keys( $out[ $id ] ) as $target ) {
				++$inbound[ $target ];
			}
		}

		$article_types = QuerySEO_Settings::article_types();
		$listing_types = QuerySEO_Settings::listing_types();

		// Content pages, by language.
		$by_lang = array();
		$sales   = array();
		foreach ( $items as $id => $item ) {
			if ( ! in_array( $item['type'], $article_types, true ) || $item['noindex'] || $item['front'] || $item['system'] ) {
				continue;
			}
			if ( $item['sales'] ) {
				$sales[] = (int) $id;
				continue;
			}
			$by_lang[ $item['lang'] ][] = (int) $id;
		}

		$manual = get_option( self::PILLARS_OPTION, array() );
		$manual = is_array( $manual ) ? array_map( 'intval', array_values( $manual ) ) : array();
		list( $core_limit, $join_limit ) = self::thresholds();
		$overrides = self::overrides();
		$thin      = array();
		$excluded  = array();
		$moved     = array();
		$links     = array();
		$clean  = array();
		$loose  = array();
		$scores = array();

		foreach ( $by_lang as $lang => $ids ) {
			// How rare each word is among the pages of this language.
			$df = array();
			foreach ( $ids as $id ) {
				foreach ( array_keys( $items[ $id ]['vector'] ) as $word ) {
					$df[ $word ] = ( isset( $df[ $word ] ) ? $df[ $word ] : 0 ) + 1;
				}
			}
			$vectors = array();
			$titles  = array();
			foreach ( $ids as $id ) {
				$vectors[ $id ] = QuerySEO_Text::weigh( $items[ $id ]['vector'], $df, count( $ids ) );
				$titles[ $id ]  = QuerySEO_Text::weigh( QuerySEO_Text::vector( $items[ $id ]['title'], $items[ $id ]['kw'], '' ), $df, count( $ids ) );
			}

			$candidates = array();
			foreach ( $ids as $id ) {
				if ( $items[ $id ]['words'] >= 50 ) {
					$candidates[] = $id;
				} else {
					$thin[] = $id;
				}
			}
			$candidates = array_slice( $candidates, 0, 400 );

			// 1. Tight topics first, so each one is clearly about one thing.
			list( $topics, $sim ) = self::cluster( $candidates, $vectors, $titles, $items, $core_limit );

			// 2. Each page left alone joins the topic it fits best, if it fits well enough.
			$real   = array();
			$single = array();
			foreach ( $topics as $members ) {
				if ( count( $members ) > 1 ) {
					$real[] = $members;
				} else {
					$single[] = $members[0];
				}
			}
			foreach ( $single as $id ) {
				$best = -1;
				$into = -1;
				foreach ( $real as $index => $members ) {
					$value = self::fit( $id, $members, $sim );
					if ( $value > $best ) {
						$best = $value;
						$into = $index;
					}
				}
				if ( $into >= 0 && $best >= $join_limit ) {
					$real[ $into ][] = $id;
				} else {
					$real[] = array( $id );
				}
			}

			// 3. Your own decisions always win: pages moved, taken out or topics joined.
			foreach ( $overrides['merge'] as $from => $to ) {
				$from_index = self::topic_of( $from, $real );
				$to_index   = self::topic_of( $to, $real );
				if ( null !== $from_index && null !== $to_index && $from_index !== $to_index ) {
					$real[ $to_index ] = array_merge( $real[ $to_index ], $real[ $from_index ] );
					$real[ $from_index ] = array();
				}
			}
			foreach ( $overrides['assign'] as $id => $target ) {
				$id    = (int) $id;
				$index = self::topic_of( $id, $real );
				if ( null === $index ) {
					continue;
				}
				if ( 0 === (int) $target ) {
					$real[ $index ] = array_values( array_diff( $real[ $index ], array( $id ) ) );
					$excluded[]     = $id;
					continue;
				}
				$to_index = self::topic_of( (int) $target, $real );
				if ( null !== $to_index && $to_index !== $index ) {
					$real[ $index ]      = array_values( array_diff( $real[ $index ], array( $id ) ) );
					$real[ $to_index ][] = $id;
					$moved[]             = $id;
				}
			}
			$topics = array();
			foreach ( $real as $members ) {
				if ( $members ) {
					$topics[] = array_values( $members );
				}
			}

			foreach ( $topics as $members ) {
				if ( count( $members ) < 2 ) {
					$loose[] = $members[0];
					continue;
				}

				// Score each member as a possible pillar.
				$centrality = array();
				foreach ( $members as $member ) {
					$sum = 0.0;
					foreach ( $members as $other ) {
						if ( $other !== $member ) {
							$sum += $sim[ $member ][ $other ];
						}
					}
					$centrality[ $member ] = $sum / ( count( $members ) - 1 );
				}
				$top = max( $centrality );
				foreach ( $members as $member ) {
					$item               = $items[ $member ];
					$score              = ( $top > 0 ? $centrality[ $member ] / $top : 0 ) * 40;
					$score             += min( 1, $item['words'] / 2500 ) * 20;
					$score             += min( 1, $inbound[ $member ] / 8 ) * 15;
					$score             += self::is_guide_title( $item['title'] ) ? 15 : 0;
					$score             += ( '' !== $item['kw'] ) ? 5 : 0;
					$score             += ( 'page' === $item['type'] ) ? 5 : 0;
					$scores[ $member ] = (int) round( $score );
				}

				$pillar = 0;
				$auto   = true;
				$chosen = array_values( array_intersect( $members, $manual ) );
				$pool   = $chosen ? $chosen : $members;
				$auto   = empty( $chosen );
				$best   = -1;
				foreach ( $pool as $member ) {
					if ( $scores[ $member ] > $best ) {
						$best   = $scores[ $member ];
						$pillar = $member;
					}
				}

				$clusters = array();
				foreach ( $members as $member ) {
					if ( $member === $pillar ) {
						continue;
					}
					$clusters[] = array(
						'id'          => $member,
						'to_pillar'   => isset( $out[ $member ][ $pillar ] ),
						'from_pillar' => isset( $out[ $pillar ][ $member ] ),
					);
				}
				usort(
					$clusters,
					function ( $a, $b ) use ( $sim, $pillar ) {
						return $sim[ $pillar ][ $b['id'] ] <=> $sim[ $pillar ][ $a['id'] ];
					}
				);
				$clean[] = array(
					'key'      => $lang . '|p:' . $pillar,
					'lang'     => $lang,
					'label'    => self::topic_name( $items[ $pillar ] ),
					'title'    => $items[ $pillar ]['title'],
					'pillar'   => $pillar,
					'auto'     => $auto,
					'clusters' => $clusters,
				);

				// What each page of the topic will link to.
				$cluster_ids     = wp_list_pluck( $clusters, 'id' );
				$links[ $pillar ] = array(
					'role'  => 'pillar',
					'topic' => self::topic_name( $items[ $pillar ] ),
					'items' => $cluster_ids,
				);
				foreach ( $cluster_ids as $member ) {
					$siblings = array_values( array_diff( $cluster_ids, array( $member ) ) );
					usort(
						$siblings,
						function ( $a, $b ) use ( $sim, $member ) {
							return $sim[ $member ][ $b ] <=> $sim[ $member ][ $a ];
						}
					);
					$links[ $member ] = array(
						'role'   => 'cluster',
						'topic'  => self::topic_name( $items[ $pillar ] ),
						'pillar' => $pillar,
						'items'  => array_slice( $siblings, 0, 5 ),
					);
				}
			}
		}
		update_option( self::LINKS_OPTION, $links, false );
		usort(
			$clean,
			function ( $a, $b ) {
				$by_lang = strcmp( $a['lang'], $b['lang'] );
				return 0 !== $by_lang ? $by_lang : count( $b['clusters'] ) - count( $a['clusters'] );
			}
		);

		foreach ( $items as $id => $item ) {
			if ( ! isset( $scores[ $id ] ) ) {
				$score         = min( 1, $item['words'] / 2500 ) * 40 + min( 1, $inbound[ $id ] / 8 ) * 35 + ( self::is_guide_title( $item['title'] ) ? 15 : 0 ) + ( '' !== $item['kw'] ? 10 : 0 );
				$scores[ $id ] = (int) round( $score );
			}
		}

		// Pages nothing links to.
		$orphans = array();
		foreach ( $items as $id => $item ) {
			if ( $item['noindex'] || $item['front'] || $item['system'] ) {
				continue;
			}
			if ( 0 === $inbound[ $id ] && in_array( $item['type'], $article_types, true ) ) {
				$orphans[] = (int) $id;
			}
		}

		// Pages that compete for the same search.
		$cannibal  = array();
		$candidate = array();
		foreach ( $items as $id => $item ) {
			if ( in_array( $item['type'], $article_types, true ) && ! $item['noindex'] && ! $item['front'] && ! $item['system'] ) {
				$candidate[] = (int) $id;
			}
		}
		$count = count( $candidate );
		for ( $i = 0; $i < $count; $i++ ) {
			$a = $items[ $candidate[ $i ] ];
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$b = $items[ $candidate[ $j ] ];
				if ( $a['lang'] !== $b['lang'] ) {
					continue;
				}
				$reasons = array();
				$same_kw = '' !== $a['kw'] && QuerySEO_Text::fold( $a['kw'] ) === QuerySEO_Text::fold( $b['kw'] );
				if ( $same_kw ) {
					$reasons[] = array( 'keyword', $a['kw'] );
				}
				list( $overlap, $shared ) = QuerySEO_Text::title_overlap( $a['title'], $b['title'] );
				if ( $shared >= 2 && $overlap >= (int) $settings['title_overlap'] ) {
					$reasons[] = array( 'title', $overlap );
				}
				if ( ! $reasons ) {
					continue;
				}
				$main = $scores[ $a['id'] ] >= $scores[ $b['id'] ] ? $a['id'] : $b['id'];
				if ( $same_kw ) {
					// The page whose title says the keyword is the natural owner of that search.
					$kw     = QuerySEO_Text::fold( $a['kw'] );
					$a_says = false !== strpos( QuerySEO_Text::fold( $a['title'] ), $kw );
					$b_says = false !== strpos( QuerySEO_Text::fold( $b['title'] ), $kw );
					if ( $a_says && ! $b_says ) {
						$main = $a['id'];
					} elseif ( $b_says && ! $a_says ) {
						$main = $b['id'];
					}
				}
				$cannibal[] = array(
					'a'       => $a['id'],
					'b'       => $b['id'],
					'main'    => $main,
					'reasons' => $reasons,
				);
			}
		}

		// Directories: listings by category and city.
		$directory = array();
		$min       = (int) $settings['min_listings'];
		foreach ( $listing_types as $type ) {
			$object = get_post_type_object( $type );
			if ( ! $object ) {
				continue;
			}
			$location  = QuerySEO_Settings::location_source( $type );
			$sources   = QuerySEO_Settings::location_sources( $type );
			$taxonomy  = self::listing_taxonomy( $type, $location );
			$tax_label = '';
			if ( $taxonomy ) {
				$tax_object = get_taxonomy( $taxonomy );
				$tax_label  = $tax_object ? $tax_object->labels->name : $taxonomy;
			}
			$entry = array(
				'label'       => $object->labels->name,
				'tax_label'   => $tax_label,
				'loc_label'   => ( '' !== $location && isset( $sources[ $location ] ) ) ? $sources[ $location ] : '',
				'total'       => 0,
				'terms'       => array(),
				'locations'   => array(),
				'combos'      => array(),
				'no_term'     => 0,
				'no_location' => 0,
			);
			foreach ( $items as $item ) {
				if ( $item['type'] !== $type || $item['noindex'] ) {
					continue;
				}
				++$entry['total'];
				if ( empty( $item['terms'] ) ) {
					++$entry['no_term'];
				}
				if ( '' === $item['loc'] ) {
					++$entry['no_location'];
				} else {
					$entry['locations'][ $item['loc'] ] = ( isset( $entry['locations'][ $item['loc'] ] ) ? $entry['locations'][ $item['loc'] ] : 0 ) + 1;
				}
				foreach ( $item['terms'] as $term ) {
					$entry['terms'][ $term ] = ( isset( $entry['terms'][ $term ] ) ? $entry['terms'][ $term ] : 0 ) + 1;
					if ( '' !== $item['loc'] ) {
						$combo                      = $term . "\n" . $item['loc'];
						$entry['combos'][ $combo ] = ( isset( $entry['combos'][ $combo ] ) ? $entry['combos'][ $combo ] : 0 ) + 1;
					}
				}
			}
			arsort( $entry['terms'] );
			arsort( $entry['locations'] );
			arsort( $entry['combos'] );
			$entry['indexable'] = 0;
			foreach ( array_merge( array_values( $entry['terms'] ), array_values( $entry['locations'] ), array_values( $entry['combos'] ) ) as $listings ) {
				if ( $listings >= $min ) {
					++$entry['indexable'];
				}
			}
			$directory[ $type ] = $entry;
		}
		self::build_hubs( $items, $listing_types );

		// What the screens need about each page.
		$info = array();
		foreach ( $items as $id => $item ) {
			$info[ $id ] = array(
				'title'   => $item['title'],
				'type'    => $item['type'],
				'url'     => $item['url'],
				'lang'    => $item['lang'],
				'words'   => $item['words'],
				'kw'      => $item['kw'],
				'inbound' => $inbound[ $id ],
				'score'   => $scores[ $id ],
				'noindex' => $item['noindex'],
				'front'   => $item['front'],
				'system'  => $item['system'],
			);
		}

		$cluster_total = 0;
		foreach ( $clean as $group ) {
			$cluster_total += count( $group['clusters'] );
		}

		return array(
			'generated' => time(),
			'version'   => QUERYSEO_VERSION,
			'totals'    => array(
				'items'    => count( $items ),
				'pillars'  => count( $clean ),
				'clusters' => $cluster_total,
				'loose'    => count( $loose ),
				'sales'    => count( $sales ),
				'orphans'  => count( $orphans ),
				'cannibal' => count( $cannibal ),
			),
			'groups'    => $clean,
			'loose'     => $loose,
			'sales'     => $sales,
			'thin'      => $thin,
			'excluded'  => $excluded,
			'moved'     => $moved,
			'orphans'   => $orphans,
			'cannibal'  => $cannibal,
			'directory' => $directory,
			'info'      => $info,
			'raw'       => $items,
		);
	}
}
