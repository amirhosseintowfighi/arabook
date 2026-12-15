<?php
/**
 * قالب آرابوک — راه‌انداز.
 *
 * منطق فروشگاه (نوع‌داده‌ها، فیلدها، تنظیمات) در افزونه «آرابوک — هسته فروشگاه» است تا با تغییر قالب از دست نرود.
 * این قالب فقط نمایش و تجربه کاربری را فراهم می‌کند و بدون افزونه هم بدون خطا کار می‌کند.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'ARABOOK_THEME_VERSION', '1.1.0' );
define( 'ARABOOK_THEME_DIR', get_template_directory() );
define( 'ARABOOK_THEME_URI', get_template_directory_uri() );

require ARABOOK_THEME_DIR . '/inc/setup.php';
require ARABOOK_THEME_DIR . '/inc/assets.php';
require ARABOOK_THEME_DIR . '/inc/icons.php';
require ARABOOK_THEME_DIR . '/inc/template-tags.php';
require ARABOOK_THEME_DIR . '/inc/customizer.php';
require ARABOOK_THEME_DIR . '/inc/elementor.php';

if ( class_exists( 'WooCommerce' ) ) {
	require ARABOOK_THEME_DIR . '/inc/woocommerce.php';
}
