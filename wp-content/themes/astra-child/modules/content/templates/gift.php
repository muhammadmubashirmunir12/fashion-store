<?php
/**
 * Gift collection page.
 *
 * Template Name: Gift collection
 *
 * Products and the price band are the values saved on this page.
 * A blank minimum or maximum does not become a band.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
<?php
while ( have_posts() ) {
	the_post();
	echo '<article class="gj-content-gift">';
	echo '<header class="entry-header"><h1 class="entry-title">' . esc_html( get_the_title() ) . '</h1></header>';
	echo '<div class="entry-content">';
	the_content();
	echo '</div>';
	if ( function_exists( 'gj_storefront_render_gift_page' ) ) {
		gj_storefront_render_gift_page( (int) get_the_ID() );
	}
	echo '</article>';
}
?>
</main>
<?php
get_footer();
