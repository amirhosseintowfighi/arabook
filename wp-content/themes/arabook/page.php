<?php
/**
 * برگه.
 *
 * برگه‌های ساخته‌شده با المنتور بدون عنوان و ظرف قالب نمایش داده می‌شوند تا چیدمان المنتور کامل در اختیار باشد.
 * برگه‌های ووکامرس (سبد، تسویه‌حساب، حساب کاربری) در ظرف پهن‌تر نمایش داده می‌شوند.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( arabook_is_elementor_page() ) :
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
else :
	$arabook_is_wc_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	?>
	<main id="primary" class="site-main ab-container <?php echo $arabook_is_wc_page ? 'ab-wc-page' : 'ab-container--narrow'; ?>">
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/content', 'page' );
			if ( ! $arabook_is_wc_page && ( comments_open() || get_comments_number() ) ) {
				comments_template();
			}
		endwhile;
		?>
	</main>
	<?php
endif;

get_footer();
