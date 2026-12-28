<?php
/**
 * Front end: the links QuerySEO adds to each page. In preview mode only administrators see them.
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front end.
 */
class QuerySEO_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'add_block' ), 30 );
	}

	/**
	 * Whether the links are shown to the current visitor.
	 *
	 * @return bool
	 */
	public static function visible() {
		$settings = QuerySEO_Settings::get();
		if ( 'live' === $settings['links_mode'] ) {
			return true;
		}
		if ( 'preview' === $settings['links_mode'] ) {
			return current_user_can( 'manage_options' );
		}
		return false;
	}

	/**
	 * Whether the links are still in preview (notes for administrators are shown).
	 *
	 * @return bool
	 */
	public static function in_preview() {
		$settings = QuerySEO_Settings::get();
		return 'preview' === $settings['links_mode'];
	}

	/**
	 * Adds the topic block at the end of a page that belongs to a topic.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function add_block( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || ! self::visible() ) {
			return $content;
		}
		$id    = get_the_ID();
		$links = get_option( QuerySEO_Analyzer::LINKS_OPTION, array() );
		if ( ! $id || ! is_array( $links ) || empty( $links[ $id ] ) ) {
			return $content;
		}
		$entry = $links[ $id ];

		// Never link twice to the same page: skip what the text already links to.
		$already = array();
		if ( preg_match_all( '/<a\s[^>]*href\s*=\s*(["\'])(.*?)\1/is', (string) $content, $found ) ) {
			foreach ( $found[2] as $href ) {
				$key = QuerySEO_Text::url_key( $href );
				if ( '' !== $key ) {
					$already[ $key ] = true;
				}
			}
		}

		$rows = array();
		if ( 'cluster' === $entry['role'] && ! empty( $entry['pillar'] ) ) {
			$rows[] = array( (int) $entry['pillar'], true );
		}
		foreach ( (array) $entry['items'] as $target ) {
			$rows[] = array( (int) $target, false );
		}

		$items = '';
		$count = 0;
		foreach ( $rows as $row ) {
			list( $target, $is_pillar ) = $row;
			if ( 'publish' !== get_post_status( $target ) ) {
				continue;
			}
			$url = get_permalink( $target );
			if ( ! $url || isset( $already[ QuerySEO_Text::url_key( $url ) ] ) ) {
				continue;
			}
			$label  = $is_pillar ? '<span class="qseo-guide">' . esc_html__( 'Complete guide', 'queryseo' ) . '</span> ' : '';
			$items .= '<li>' . $label . '<a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $target ) ) . '</a></li>';
			++$count;
			if ( $count >= 6 ) {
				break;
			}
		}
		if ( '' === $items ) {
			if ( ! self::in_preview() ) {
				return $content;
			}
			self::style();
			return $content . '<p class="qseo-preview-note">' . esc_html__( 'QuerySEO preview: this page already links to its whole topic. Nothing to add.', 'queryseo' ) . '</p>';
		}

		$title = 'pillar' === $entry['role'] ? __( 'In this topic', 'queryseo' ) : __( 'Keep reading about this topic', 'queryseo' );

		$html  = '<aside class="qseo-related" aria-label="' . esc_attr( $title ) . '">';
		if ( self::in_preview() ) {
			$html .= '<p class="qseo-preview-note">' . esc_html__( 'QuerySEO preview: only administrators see this block.', 'queryseo' ) . '</p>';
		}
		$html .= '<p class="qseo-related-title">' . esc_html( $title ) . '</p>';
		$html .= '<ul>' . $items . '</ul>';
		$html .= '</aside>';

		self::style();
		return $content . $html;
	}

	/**
	 * Small default style for the block (themes can override it).
	 */
	public static function style() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		wp_register_style( 'queryseo-front', false, array(), QUERYSEO_VERSION );
		wp_enqueue_style( 'queryseo-front' );
		wp_add_inline_style(
			'queryseo-front',
			'.qseo-related{margin:2.5em 0 1em;padding:1.25em 1.5em;border:1px solid rgba(0,0,0,.12);border-radius:10px;background:rgba(0,0,0,.02)}'
			. '.qseo-related-title{margin:0 0 .6em;font-weight:700;font-size:1.1em}'
			. '.qseo-related ul{margin:0;padding-left:1.2em}.qseo-related li{margin:.35em 0}'
			. '.qseo-guide{display:inline-block;font-size:.75em;font-weight:600;padding:.1em .55em;border-radius:99px;background:#fff6dc;border:1px solid #f2a900;margin-right:.35em;vertical-align:middle}'
			. '.qseo-preview-note{margin:0 0 .8em;font-size:.8em;padding:.35em .7em;border-radius:6px;background:#f0f6fc;border-left:3px solid #2271b1}'
			. '.qseo-warn{background:#fcf9e8;border-left-color:#dba617}'
			. '.qseo-crumbs{font-size:.85em;margin:0 0 .6em;opacity:.8}'
			. '.qseo-hub-title{margin:.2em 0 .4em}'
			. '.qseo-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;margin:1.5em 0}'
			. '.qseo-card{display:flex;flex-direction:column;border:1px solid rgba(0,0,0,.12);border-radius:10px;padding:14px;background:#fff}'
			. '.qseo-card-img{display:block;aspect-ratio:16/10;overflow:hidden;border-radius:6px;background:rgba(0,0,0,.05)}.qseo-card-img img{width:100%;height:100%;object-fit:cover}'
			. '.qseo-card-btn{margin-top:auto;align-self:flex-start;display:inline-block;padding:.45em 1em;border-radius:6px;border:1px solid currentColor;text-decoration:none;font-size:.9em}'
			. '.qseo-card-fields{margin-bottom:12px!important}'
			. '.qseo-card h2{font-size:1.05em;margin:.4em 0}'
			. '.qseo-card-fields{list-style:none;margin:0;padding:0;font-size:.9em}.qseo-card-fields span{opacity:.7}'
			. '.qseo-n{opacity:.6;font-size:.9em}'
			. '.qseo-card{position:relative}.qseo-card.qseo-featured{border-color:var(--qseo-featured,#f2a900);box-shadow:0 0 0 1px var(--qseo-featured,#f2a900),0 8px 22px rgba(0,0,0,.08)}'
			. '.qseo-featured-badge{align-self:flex-start;display:inline-flex;align-items:center;gap:4px;margin:0 0 8px;padding:4px 10px;font-size:12px;font-weight:700;line-height:1.2;color:var(--qseo-featured-text,#1f2933);background:var(--qseo-featured,#f2a900);border-radius:999px}'
			. '.qseo-has-img .qseo-featured-badge{position:absolute;top:22px;left:22px;z-index:2;margin:0;box-shadow:0 2px 6px rgba(0,0,0,.18)}'
		);
	}
}
