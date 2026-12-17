<?php
/**
 * نمایش ارقام فارسی در قیمت‌ها (فقط لایه نمایش؛ داده‌ها و محاسبات دست‌نخورده می‌مانند).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Formatting.
 */
class Formatting {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'wc_price', array( $this, 'price' ), 20 );
		add_filter( 'woocommerce_cart_contents_count', array( $this, 'keep_int' ) );
	}

	/**
	 * تبدیل ارقام قیمت به فارسی.
	 *
	 * @param string $html HTML قیمت.
	 * @return string
	 */
	public function price( $html ) {
		if ( ! arabook_get_option( 'persian_digits' ) || ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $html;
		}
		$html = arabook_persian_digits_in_html( $html );
		// جداکننده‌های تنظیم‌شده در ووکامرس، میان ارقام فارسی، به «٬» (هزارگان) و «٫» (اعشار) تبدیل می‌شوند.
		$map = array();
		if ( function_exists( 'wc_get_price_thousand_separator' ) ) {
			$map[ wc_get_price_thousand_separator() ] = '٬';
			$map[ wc_get_price_decimal_separator() ]  = '٫';
		}
		foreach ( $map as $from => $to ) {
			if ( '' === $from || ! in_array( $from, array( ',', '.', '٬', '٫', '،' ), true ) ) {
				continue;
			}
			$html = preg_replace( '/(?<=[۰-۹])' . preg_quote( $from, '/' ) . '(?=[۰-۹])/u', $to, $html );
		}
		return $html;
	}

	/**
	 * تعداد سبد همیشه عدد صحیح بماند (برای محاسبات).
	 *
	 * @param int $count تعداد.
	 * @return int
	 */
	public function keep_int( $count ) {
		return (int) $count;
	}
}
