<?php
/**
 * Keeps the sample records of Quick start out of Google.
 *
 * The sample records ("Penthouse with sea views", "Sunrise Bakery"…) are only there
 * to see the directory working. If they are forgotten, they must not end up in
 * search results: they get "noindex" and are left out of the sitemaps of WordPress,
 * Rank Math and Yoast SEO. The records of the site owner are never touched.
 *
 * @package PacoLiveSearch
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QueryPress_SEO_Samples {

	/**
	 * Same meta key as QueryPress_Setup::SAMPLE_META (that class is only loaded in the admin).
	 */
	const SAMPLE_META = '_qp_sample';

	public static function init() {
		// Noindex on the page of a sample record.
		add_filter( 'wp_robots', array( __CLASS__, 'wp_robots' ), 20 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'rank_math_robots' ), 20 );
		add_filter( 'wpseo_robots', array( __CLASS__, 'yoast_robots' ), 20 );

		// Out of the sitemaps.
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'core_sitemap_args' ), 10, 2 );
		add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'rank_math_sitemap_entry' ), 10, 3 );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'yoast_sitemap_ids' ) );
	}

	/**
	 * Is this record a sample record of Quick start?
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_sample( $post_id ) {
		$post_id = (int) $post_id;
		return $post_id
			&& QueryPress_Plugin::CPT === get_post_type( $post_id )
			&& '' !== (string) get_post_meta( $post_id, self::SAMPLE_META, true );
	}

	/**
	 * IDs of all the sample records (only looked up once per request).
	 *
	 * @return int[]
	 */
	public static function sample_ids() {
		static $ids = null;

		if ( null === $ids ) {
			$ids = array_map(
				'intval',
				get_posts(
					array(
						'post_type'              => QueryPress_Plugin::CPT,
						'post_status'            => 'any',
						'posts_per_page'         => 200,
						'fields'                 => 'ids',
						'no_found_rows'          => true,
						'update_post_term_cache' => false,
						'meta_key'               => self::SAMPLE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only while building a sitemap.
					)
				)
			);
		}

		return $ids;
	}

	/**
	 * Is the current page the page of a sample record?
	 *
	 * @return bool
	 */
	private static function on_sample_page() {
		return ! is_admin() && is_singular( QueryPress_Plugin::CPT ) && self::is_sample( get_queried_object_id() );
	}

	/**
	 * WordPress (without an SEO plugin, or alongside one that uses it).
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function wp_robots( $robots ) {
		if ( self::on_sample_page() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'], $robots['max-image-preview'] );
		}
		return $robots;
	}

	/**
	 * Rank Math.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function rank_math_robots( $robots ) {
		if ( self::on_sample_page() && is_array( $robots ) ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}

	/**
	 * Yoast SEO.
	 *
	 * @param string $robots Robots value, for example "index, follow".
	 * @return string
	 */
	public static function yoast_robots( $robots ) {
		if ( self::on_sample_page() ) {
			return 'noindex, follow';
		}
		return $robots;
	}

	/**
	 * Sitemap of WordPress.
	 *
	 * @param array  $args      Query arguments.
	 * @param string $post_type Post type of this sitemap.
	 * @return array
	 */
	public static function core_sitemap_args( $args, $post_type ) {
		if ( QueryPress_Plugin::CPT !== $post_type ) {
			return $args;
		}
		$ids = self::sample_ids();
		if ( ! empty( $ids ) ) {
			// Only the few sample records of Quick start are left out of the sitemap.
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $ids ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}
		return $args;
	}

	/**
	 * Sitemap of Rank Math: returning false leaves the entry out.
	 *
	 * @param array|false $url    Sitemap entry.
	 * @param string      $type   Type of entry ('post', 'term'…).
	 * @param object      $object The post or term.
	 * @return array|false
	 */
	public static function rank_math_sitemap_entry( $url, $type = '', $object = null ) {
		if ( 'post' === $type && is_object( $object ) && isset( $object->ID ) && in_array( (int) $object->ID, self::sample_ids(), true ) ) {
			return false;
		}
		return $url;
	}

	/**
	 * Sitemap of Yoast SEO.
	 *
	 * @param int[] $ids Excluded post IDs.
	 * @return int[]
	 */
	public static function yoast_sitemap_ids( $ids ) {
		return array_merge( (array) $ids, self::sample_ids() );
	}
}
