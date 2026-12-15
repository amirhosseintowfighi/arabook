<?php
/**
 * Template Name: عرض کامل (بدون عنوان)
 * Template Post Type: page
 *
 * برای برگه‌هایی که چیدمان کامل با المنتور یا بلوک‌ها دارند.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main ab-elementor-main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
