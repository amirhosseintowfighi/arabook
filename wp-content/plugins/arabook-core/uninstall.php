<?php
/**
 * حذف افزونه.
 *
 * محصولات، سفارش‌ها، متای محصولات (_arabook_*) و اصطلاحات طبقه‌بندی هرگز حذف نمی‌شوند،
 * چون بخشی از داده‌های فروشگاه‌اند. تنظیمات آرابوک فقط در صورت فعال بودن گزینه
 * «حذف تنظیمات هنگام پاک‌کردن افزونه» پاک می‌شوند.
 *
 * @package AraBook\Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$arabook_settings = get_option( 'arabook_settings', array() );
if ( is_array( $arabook_settings ) && ! empty( $arabook_settings['delete_data_on_uninstall'] ) ) {
	delete_option( 'arabook_settings' );
	delete_option( 'arabook_setup_pages' );
	delete_option( 'arabook_core_version' );
}
