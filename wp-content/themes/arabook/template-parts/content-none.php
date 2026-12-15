<?php
/**
 * حالت بدون نتیجه.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( is_search() ) {
	arabook_empty_state(
		array(
			'title'  => __( 'نتیجه‌ای پیدا نشد', 'arabook' ),
			'text'   => __( 'عبارت دیگری را امتحان کنید یا نام نویسنده را جست‌وجو کنید.', 'arabook' ),
			'search' => true,
		)
	);
} else {
	arabook_empty_state(
		array(
			'title'   => __( 'هنوز مطلبی منتشر نشده است', 'arabook' ),
			'actions' => array( array( __( 'بازگشت به صفحه اصلی', 'arabook' ), home_url( '/' ), true ) ),
		)
	);
}
