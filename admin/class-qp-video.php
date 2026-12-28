<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Videos: turns a record or a post into a short MP4 video, made in the browser.
 *
 * The video is drawn and encoded in the user's own browser (WebCodecs + mp4-muxer):
 * nothing is sent to any outside service and the server does no video work. The
 * finished video is uploaded to the Media Library of the site only when the user
 * clicks "Save to the Media Library", and it is attached to its record or post.
 */
class QueryPress_Video {

	const PAGE      = 'querypress-videos';
	const META      = '_querypress_video_of';
	const AJAX_SAVE = 'querypress_video_saved';
	const MAX_ITEMS = 200;

	/**
	 * Hook suffix of the page.
	 *
	 * @var string
	 */
	private static $hook = '';

	public static function init() {
		// Priority 15: after Search index and Quick start, before the QueryPress family page.
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 15 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'wp_ajax_' . self::AJAX_SAVE, array( __CLASS__, 'ajax_saved' ) );
	}

	/**
	 * Content types that can become a video.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = array( QueryPress_Plugin::CPT, 'post' );

		/**
		 * Filters the content types that can become a video.
		 *
		 * @param string[] $types Post type names.
		 */
		return array_values( array_filter( (array) apply_filters( 'querypress_video_post_types', $types ), 'post_type_exists' ) );
	}

	/**
	 * Music tracks for the videos. Add-ons can add more with the filter.
	 *
	 * @return array List of tracks: id, title, artist, url, source.
	 */
	public static function tracks() {
		$base   = QUERYPRESS_URL . 'admin/music/';
		$tracks = array(
			array(
				'id'     => 'tropical-welcome',
				'title'  => 'Tropical Welcome',
				'artist' => 'Ondrosik',
				'url'    => $base . 'tropical-welcome.mp3',
				'source' => 'https://freemusicarchive.org/music/Ondrosik/no-words/tropical-welcome-intro/',
			),
			array(
				'id'     => 'fresh-start',
				'title'  => 'Fresh Start',
				'artist' => 'Ondrosik',
				'url'    => $base . 'fresh-start.mp3',
				'source' => 'https://freemusicarchive.org/music/Ondrosik/burnout/fresh-start/',
			),
		);

		/**
		 * Filters the music tracks offered for the videos.
		 *
		 * Each track: id, title, artist, url (an audio file on this site) and source.
		 *
		 * @param array $tracks Tracks.
		 */
		$tracks = (array) apply_filters( 'querypress_video_tracks', $tracks );

		return array_values(
			array_filter(
				$tracks,
				function ( $t ) {
					return is_array( $t ) && ! empty( $t['id'] ) && ! empty( $t['url'] );
				}
			)
		);
	}

	public static function register_menu() {
		self::$hook = (string) add_submenu_page(
			QueryPress_Plugin::MENU_SLUG,
			__( 'Videos', 'paco-live-search' ),
			__( 'Videos', 'paco-live-search' ),
			'upload_files',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Meta box on the edit screen of each record and post
	 * ------------------------------------------------------------------ */

	public static function add_metabox( $post_type ) {
		if ( ! in_array( $post_type, self::post_types(), true ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		add_meta_box(
			'querypress_video',
			__( 'Video', 'paco-live-search' ),
			array( __CLASS__, 'render_metabox' ),
			$post_type,
			'side',
			'default'
		);
	}

	public static function render_metabox( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the draft first to create a video of it.', 'paco-live-search' ) . '</p>';
			return;
		}

		$videos = self::videos_of( $post->ID );

		if ( $videos ) {
			echo '<ul style="margin:0 0 10px">';
			foreach ( $videos as $video ) {
				printf(
					'<li><span class="dashicons dashicons-format-video" aria-hidden="true" style="color:#646970"></span> <a href="%1$s">%2$s</a> <span style="color:#646970">(%3$s)</span></li>',
					esc_url( (string) get_edit_post_link( $video->ID ) ),
					esc_html( get_the_title( $video ) ),
					esc_html( get_the_date( '', $video ) )
				);
			}
			echo '</ul>';
		} else {
			echo '<p style="margin-top:0">' . esc_html__( 'Turn this content into a short video, ready for your website, YouTube or social networks.', 'paco-live-search' ) . '</p>';
		}

		printf(
			'<a class="button button-primary" href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&item=' . $post->ID ) ),
			esc_html__( 'Create video', 'paco-live-search' )
		);
	}

	/**
	 * Videos created for a record or post, newest first.
	 *
	 * @param int $post_id Record or post ID.
	 * @return WP_Post[]
	 */
	public static function videos_of( $post_id ) {
		return get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'video',
				'posts_per_page' => 10,
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => (int) $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	public static function enqueue( $hook ) {
		if ( self::$hook !== $hook ) {
			return;
		}

		$url = QUERYPRESS_URL . 'admin/';
		wp_enqueue_style( 'querypress-video', $url . 'css/video.css', array(), QUERYPRESS_VERSION );
		wp_enqueue_script( 'querypress-mp4-muxer', $url . 'vendor/mp4-muxer.js', array(), '5.2.2', true );
		wp_enqueue_script( 'querypress-video-render', $url . 'js/video-render.js', array( 'querypress-mp4-muxer' ), QUERYPRESS_VERSION, true );
		wp_enqueue_script( 'querypress-video-admin', $url . 'js/video-admin.js', array( 'querypress-video-render' ), QUERYPRESS_VERSION, true );

		$selected = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		wp_localize_script(
			'querypress-video-admin',
			'QueryPressVideoData',
			array(
				'items'     => self::items( $selected ),
				'selected'  => $selected,
				'restUrl'   => esc_url_raw( rest_url( 'wp/v2/media' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'ajaxNonce' => wp_create_nonce( self::AJAX_SAVE ),
				'site'      => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
				'more'      => __( 'More info at', 'paco-live-search' ),
				'readMore'  => __( 'Read it all at', 'paco-live-search' ),
				'listTitle' => __( 'In this article', 'paco-live-search' ),
				'tracks'    => self::tracks(),
				'i18n'      => array(
					'unsupported' => __( 'This browser cannot create videos. Please use a recent version of Chrome, Edge, Safari or Firefox.', 'paco-live-search' ),
					'creating'    => __( 'Creating the video…', 'paco-live-search' ),
					/* translators: %s: time and size, e.g. "3.2 s · 2.1 MB" */
					'done'        => __( 'Video ready (%s). Check it below.', 'paco-live-search' ),
					'error'       => __( 'The video could not be created:', 'paco-live-search' ),
					'saving'      => __( 'Saving to the Media Library…', 'paco-live-search' ),
					'saved'       => __( 'Saved in the Media Library and linked to its content.', 'paco-live-search' ),
					'open'        => __( 'Open in Media', 'paco-live-search' ),
					'saveError'   => __( 'It could not be saved:', 'paco-live-search' ),
					'none'        => __( 'There is nothing to turn into a video yet. Create a record or a post first.', 'paco-live-search' ),
					'texts'       => __( 'Texts of the video', 'paco-live-search' ),
					'textsHelp'   => __( 'Changes only affect this video: your content is not modified.', 'paco-live-search' ),
					'title'       => __( 'Title', 'paco-live-search' ),
					'label'       => __( 'Label', 'paco-live-search' ),
					'data'        => __( 'Data', 'paco-live-search' ),
					'headings'    => __( 'Points of the article', 'paco-live-search' ),
					'summary'     => __( 'Summary', 'paco-live-search' ),
					'closing'     => __( 'Closing text', 'paco-live-search' ),
					'address'     => __( 'Web address', 'paco-live-search' ),
					'restore'     => __( 'Restore the original texts', 'paco-live-search' ),
					'scenes'      => array(
						__( 'Cover', 'paco-live-search' ),
						__( 'Details', 'paco-live-search' ),
						__( 'Closing', 'paco-live-search' ),
					),
					'noPhoto'     => __( 'No featured image: the video uses a design of its own. Add a featured image to show a photo.', 'paco-live-search' ),
					'music'       => __( 'Music', 'paco-live-search' ),
					'noMusic'     => __( 'No music', 'paco-live-search' ),
					'listen'      => __( 'Listen', 'paco-live-search' ),
					'stop'        => __( 'Stop', 'paco-live-search' ),
					'musicHelp'   => __( 'Royalty-free music (CC0): you can use it in any video, also on YouTube and in commercial videos.', 'paco-live-search' ),
					'noAudio'     => __( 'This browser cannot add music to the video, so it was made without music. Chrome or Edge can.', 'paco-live-search' ),
				),
			)
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		?>
		<div class="wrap qpv-wrap">
			<h1><?php esc_html_e( 'Videos', 'paco-live-search' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Choose a record or a post and create a short video with its photo and data. The video is made in your own browser: nothing is sent to any outside service.', 'paco-live-search' ); ?></p>

			<div class="qpv-panel">
				<label for="qpv-item"><strong><?php esc_html_e( 'Content', 'paco-live-search' ); ?></strong></label>
				<select id="qpv-item"></select>
				<button type="button" class="button button-primary" id="qpv-create"><?php esc_html_e( 'Create video', 'paco-live-search' ); ?></button>
				<a class="button" id="qpv-edit" href="#"><?php esc_html_e( 'Edit content', 'paco-live-search' ); ?></a>
			</div>

			<div class="qpv-layout">
				<div class="qpv-main">
					<div class="qpv-stage">
						<canvas id="qpv-preview" width="1280" height="720"></canvas>
						<video id="qpv-video" controls playsinline hidden></video>
					</div>
					<p class="qpv-scenes" id="qpv-scenes"></p>
					<div class="qpv-music" id="qpv-music"></div>
					<p class="qpv-note" id="qpv-note" hidden></p>

					<div class="qpv-progress" hidden><span></span></div>
					<p id="qpv-status" class="qpv-status" aria-live="polite"></p>

					<p class="qpv-actions" hidden>
						<a class="button" id="qpv-download" download><?php esc_html_e( 'Download MP4', 'paco-live-search' ); ?></a>
						<button type="button" class="button button-primary" id="qpv-save"><?php esc_html_e( 'Save to the Media Library', 'paco-live-search' ); ?></button>
					</p>
				</div>
				<div class="qpv-side" id="qpv-texts"></div>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Data of the items
	 * ------------------------------------------------------------------ */

	/**
	 * Records and posts that can become a video, with the data the video needs.
	 *
	 * @param int $selected ID asked for in the URL, always included if allowed.
	 * @return array
	 */
	private static function items( $selected ) {
		$items = array();
		$seen  = array();

		foreach ( self::post_types() as $type ) {
			$posts = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => self::MAX_ITEMS,
					'orderby'        => 'modified',
					'order'          => 'DESC',
				)
			);
			foreach ( $posts as $post ) {
				if ( current_user_can( 'edit_post', $post->ID ) ) {
					$items[]            = self::item( $post );
					$seen[ $post->ID ] = true;
				}
			}
		}

		if ( $selected && empty( $seen[ $selected ] ) ) {
			$post = get_post( $selected );
			if ( $post && in_array( $post->post_type, self::post_types(), true ) && current_user_can( 'edit_post', $post->ID ) ) {
				$items[] = self::item( $post );
			}
		}

		return $items;
	}

	/**
	 * The data of one record or post.
	 *
	 * @param WP_Post $post Record or post.
	 * @return array
	 */
	private static function item( $post ) {
		$is_record = QueryPress_Plugin::CPT === $post->post_type;
		$type_obj  = get_post_type_object( $post->post_type );

		$item = array(
			'id'          => $post->ID,
			'kind'        => $is_record ? 'record' : 'post',
			'typeLabel'   => $is_record ? (string) QueryPress_Plugin::get_setting( 'label_singular' ) : ( $type_obj ? $type_obj->labels->singular_name : $post->post_type ),
			'group'       => $is_record ? (string) QueryPress_Plugin::get_setting( 'label_plural' ) : ( $type_obj ? $type_obj->labels->name : $post->post_type ),
			'title'       => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'category'    => self::first_term( $post->ID, $is_record ? QueryPress_Plugin::TAXONOMY : 'category' ),
			'image'       => (string) get_the_post_thumbnail_url( $post, 'large' ),
			'fields'      => $is_record ? self::record_fields( $post->ID ) : array(),
			'description' => '',
			'headings'    => array(),
			'edit'        => (string) get_edit_post_link( $post->ID, 'raw' ),
		);

		$item['description'] = self::summary( $post, $is_record ? 30 : 40 );
		if ( ! $is_record ) {
			$item['headings'] = self::headings( $post->post_content );
		}

		return $item;
	}

	/**
	 * A short summary: the excerpt, or the beginning of the text without headings.
	 *
	 * @param WP_Post $post  Record or post.
	 * @param int     $words Maximum number of words.
	 * @return string
	 */
	private static function summary( $post, $words ) {
		if ( has_excerpt( $post ) ) {
			$text = $post->post_excerpt;
		} else {
			// Headings are shown as their own scene, so they are left out of the summary.
			$text = preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#is', ' ', strip_shortcodes( $post->post_content ) );
			$text = preg_replace( '#</(p|li|div)>#i', ' ', (string) $text );
		}
		return wp_trim_words( wp_strip_all_tags( (string) $text ), $words, '…' );
	}

	/**
	 * Up to 4 short field values of a record, in the order of the fields.
	 *
	 * @param int $post_id Record ID.
	 * @return array
	 */
	private static function record_fields( $post_id ) {
		$rows = array();
		foreach ( QueryPress_Plugin::get_fields() as $field ) {
			if ( empty( $field['key'] ) || count( $rows ) >= 4 ) {
				continue;
			}
			$raw = get_post_meta( $post_id, QueryPress_Plugin::get_meta_key( $field['key'] ), true );
			if ( ! is_scalar( $raw ) || '' === trim( (string) $raw ) ) {
				continue;
			}
			$value = QueryPress_Plugin::format_field_value( $field, (string) $raw );
			$type  = isset( $field['type'] ) ? $field['type'] : 'text';
			if ( 'url' === $type ) {
				$value = preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $value ) );
			}
			if ( '' === $value || mb_strlen( $value ) > 60 ) {
				continue; // Long texts do not fit in one line of the video.
			}
			$rows[] = array(
				'label' => isset( $field['label'] ) ? (string) $field['label'] : (string) $field['key'],
				'value' => $value,
			);
		}
		return $rows;
	}

	/**
	 * The H2 headings of a post, used later as the scenes of the post template.
	 *
	 * @param string $content Post content.
	 * @return string[]
	 */
	private static function headings( $content ) {
		if ( ! preg_match_all( '#<h2[^>]*>(.*?)</h2>#is', (string) $content, $m ) ) {
			return array();
		}
		$out = array();
		foreach ( $m[1] as $h ) {
			$h = trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $h && mb_strlen( $h ) <= 80 ) {
				$out[] = $h;
			}
			if ( count( $out ) >= 5 ) {
				break;
			}
		}
		return $out;
	}

	private static function first_term( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return '';
		}
		foreach ( $terms as $term ) {
			// "Uncategorized" says nothing in a video.
			if ( 'category' === $taxonomy && (int) get_option( 'default_category' ) === (int) $term->term_id ) {
				continue;
			}
			return html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
		}
		return '';
	}

	/* ---------------------------------------------------------------------
	 * After saving: link the video to its record or post
	 * ------------------------------------------------------------------ */

	public static function ajax_saved() {
		check_ajax_referer( self::AJAX_SAVE, 'nonce' );

		$attachment = isset( $_POST['attachment'] ) ? absint( $_POST['attachment'] ) : 0;
		$item       = isset( $_POST['item'] ) ? absint( $_POST['item'] ) : 0;

		if ( ! $attachment || ! $item || 'attachment' !== get_post_type( $attachment )
			|| ! current_user_can( 'edit_post', $attachment ) || ! current_user_can( 'edit_post', $item )
			|| ! in_array( get_post_type( $item ), self::post_types(), true ) ) {
			wp_send_json_error( null, 403 );
		}

		update_post_meta( $attachment, self::META, $item );
		wp_update_post(
			array(
				'ID'          => $attachment,
				'post_parent' => $item,
				/* translators: %s: title of the record or post */
				'post_title'  => sprintf( __( 'Video: %s', 'paco-live-search' ), get_the_title( $item ) ),
			)
		);

		wp_send_json_success();
	}
}
