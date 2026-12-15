<?php
/**
 * صفحه اصلی.
 *
 * محتوای صفحه اصلی از برگه‌ای که در «تنظیمات ← خواندن» به‌عنوان صفحه اصلی انتخاب شده می‌آید
 * و با المنتور (ابزارک‌های دسته «آرابوک») ویرایش می‌شود. بدون المنتور، شورت‌کدهای آرابوک همان بخش‌ها را می‌سازند.
 * اگر صفحه اصلی روی «آخرین نوشته‌ها» باشد، قالب index.php استفاده می‌شود.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( 'page' !== get_option( 'show_on_front' ) ) {
	get_template_part( 'index' );
	return;
}

get_header();
?>
<main id="primary" class="site-main <?php echo arabook_is_elementor_page() ? 'ab-elementor-main' : 'ab-container ab-home'; ?>">
	<?php
	while ( have_posts() ) :
		the_post();
		if ( ! arabook_is_elementor_page() ) {
			echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
		}
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
