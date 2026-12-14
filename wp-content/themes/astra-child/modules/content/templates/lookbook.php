<?php
/**
 * Lookbook page.
 *
 * Template Name: Lookbook
 *
 * The owner writes the page and chooses the product ids. An empty page
 * stays empty. Photographs come from the media library.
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
	echo '<article class="gj-content-lookbook">';
	echo '<header class="entry-header"><h1 class="entry-title">' . esc_html( get_the_title() ) . '</h1></header>';
	echo '<div class="entry-content">';
	the_content();
	echo '</div>';
	if ( function_exists( 'gj_storefront_render_lookbook_page' ) ) {
		gj_storefront_render_lookbook_page( (int) get_the_ID() );
	}
	echo '</article>';
}
?>
</main>
<?php
get_footer();
