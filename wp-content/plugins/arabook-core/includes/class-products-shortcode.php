<?php
/**
 * زیرکلاس شورت‌کد محصولات ووکامرس برای دسترسی به نتیجه پرس‌وجو (تشخیص حالت خالی).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Products_Shortcode.
 */
class Products_Shortcode extends \WC_Shortcode_Products {

	/**
	 * نتیجه پرس‌وجو (همراه کش ووکامرس).
	 *
	 * @return object
	 */
	public function results() {
		return $this->get_query_results();
	}
}
