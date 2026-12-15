<?php
/**
 * صفحه خطای ۴۰۴.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

$arabook_actions = array( array( __( 'بازگشت به صفحه اصلی', 'arabook' ), home_url( '/' ), true ) );
if ( class_exists( 'WooCommerce' ) ) {
	$arabook_actions[] = array( __( 'مشاهده فروشگاه', 'arabook' ), wc_get_page_permalink( 'shop' ), false );
}
?>
<main id="primary" class="site-main ab-container ab-container--narrow">
	<?php
	arabook_empty_state(
		array(
			'heading' => 'h1',
			'title'   => __( 'این صفحه پیدا نشد', 'arabook' ),
			'text'    => __( 'ممکن است نشانی اشتباه وارد شده باشد یا صفحه جابه‌جا یا حذف شده باشد. کتاب موردنظرتان را جست‌وجو کنید.', 'arabook' ),
			'search'  => true,
			'actions' => $arabook_actions,
		)
	);
	?>
</main>
<?php
get_footer();
