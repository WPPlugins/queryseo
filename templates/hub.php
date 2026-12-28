<?php
/**
 * Template of the directory pages (category, city, category in a city).
 *
 * @package QuerySEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div id="primary" class="content-area qseo-hub">
	<main id="main" class="site-main">
		<article class="page type-page qseo-hub-article">
			<div class="inside-article entry-content">
				<?php echo QuerySEO_Hubs::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while it is built. ?>
			</div>
		</article>
	</main>
</div>
<?php
get_footer();
