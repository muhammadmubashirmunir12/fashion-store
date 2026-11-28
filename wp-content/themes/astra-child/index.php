<?php
/**
 * Fallback template.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main gj-fallback">
<?php
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		the_content();
	}
}
?>
</main>
<?php
get_footer();
