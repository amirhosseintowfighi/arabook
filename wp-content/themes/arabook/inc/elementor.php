<?php
/**
 * سازگاری با المنتور.
 *
 * - المنتور رایگان: صفحه‌های ساخته‌شده با المنتور بدون عنوان و ظرف محدودکننده قالب نمایش داده می‌شوند.
 * - المنتور Pro: جایگاه‌های سربرگ، پانوشت، تک‌نوشته و بایگانی در «سازنده قالب» ثبت می‌شوند؛
 *   اگر سربرگ/پانوشتی در المنتور Pro تعریف شود، جای سربرگ/پانوشت قالب را می‌گیرد.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * ثبت جایگاه‌های سازنده قالب المنتور Pro.
 *
 * @param \ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $manager مدیر جایگاه‌ها.
 */
function arabook_elementor_locations( $manager ) {
	$manager->register_all_core_location();
}
add_action( 'elementor/theme/register_locations', 'arabook_elementor_locations' );

/**
 * آیا جایگاه المنتور Pro رندر شد؟
 *
 * @param string $location header|footer|single|archive.
 * @return bool
 */
function arabook_elementor_location( $location ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}
