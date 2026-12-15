<?php
/**
 * سخت‌سازی‌های کوچک و کم‌خطر.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Security.
 */
class Security {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'rest_endpoints', array( $this, 'restrict_user_endpoints' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'remove_users_sitemap' ), 10, 2 );
	}

	/**
	 * جلوگیری از فهرست‌شدن کاربران از طریق REST برای کاربران غیرمجاز.
	 *
	 * @param array $endpoints مسیرها.
	 * @return array
	 */
	public function restrict_user_endpoints( $endpoints ) {
		if ( ! arabook_get_option( 'restrict_rest_users' ) || current_user_can( 'list_users' ) ) {
			return $endpoints;
		}
		foreach ( array( '/wp/v2/users', '/wp/v2/users/(?P<id>[\d]+)' ) as $route ) {
			unset( $endpoints[ $route ] );
		}
		return $endpoints;
	}

	/**
	 * حذف نقشه سایت کاربران (نام کاربری مدیران افشا نشود).
	 *
	 * @param \WP_Sitemaps_Provider $provider ارائه‌دهنده.
	 * @param string                $name     نام.
	 * @return \WP_Sitemaps_Provider|false
	 */
	public function remove_users_sitemap( $provider, $name ) {
		return ( 'users' === $name && arabook_get_option( 'restrict_rest_users' ) ) ? false : $provider;
	}
}
