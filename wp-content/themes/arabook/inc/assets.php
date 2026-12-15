<?php
/**
 * بارگذاری استایل و اسکریپت با کمترین درخواست.
 *
 * - یک فایل CSS اصلی و یک فایل JS کوچک (defer)
 * - فونت Vazirmatn متغیر و محلی (بدون Google Fonts) با preload
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * نسخه فایل بر اساس زمان تغییر (برای شکستن کش پس از به‌روزرسانی).
 *
 * @param string $relative مسیر نسبی.
 * @return string
 */
function arabook_asset_version( $relative ) {
	$file = ARABOOK_THEME_DIR . '/' . $relative;
	return file_exists( $file ) ? ARABOOK_THEME_VERSION . '.' . filemtime( $file ) : ARABOOK_THEME_VERSION;
}

/**
 * بارگذاری در فرانت.
 */
function arabook_enqueue_assets() {
	$deps = array();
	if ( class_exists( 'WooCommerce' ) ) {
		// پس از استایل‌های ووکامرس بارگذاری شود تا بازنویسی‌ها اثر کنند.
		$deps = array( 'woocommerce-general' );
		if ( ! wp_style_is( 'woocommerce-general', 'registered' ) ) {
			$deps = array();
		}
	}
	wp_enqueue_style( 'arabook-main', ARABOOK_THEME_URI . '/assets/css/main.css', $deps, arabook_asset_version( 'assets/css/main.css' ) );

	wp_enqueue_script(
		'arabook-theme',
		ARABOOK_THEME_URI . '/assets/js/theme.js',
		array(),
		arabook_asset_version( 'assets/js/theme.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'arabook-theme',
		'arabookTheme',
		array(
			/* translators: %s: عنوان مورد منو */
			'submenu' => __( 'نمایش زیرمنوی %s', 'arabook' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'arabook_enqueue_assets', 20 );

/**
 * فونت: @font-face و preload.
 */
function arabook_font_face() {
	$url = ARABOOK_THEME_URI . '/assets/fonts/vazirmatn-variable.woff2';
	echo '<link rel="preload" href="' . esc_url( $url ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<style id="arabook-font">@font-face{font-family:"Vazirmatn";src:url("' . esc_url( $url ) . '") format("woff2");font-weight:100 900;font-style:normal;font-display:swap}</style>' . "\n";
}
add_action( 'wp_head', 'arabook_font_face', 2 );

/**
 * استایل ویرایشگر بلوک (همان فونت و رنگ).
 */
function arabook_block_editor_assets() {
	wp_add_inline_style(
		'wp-block-library',
		'@font-face{font-family:"Vazirmatn";src:url("' . esc_url( ARABOOK_THEME_URI . '/assets/fonts/vazirmatn-variable.woff2' ) . '") format("woff2");font-weight:100 900;font-display:swap}'
	);
}
add_action( 'enqueue_block_editor_assets', 'arabook_block_editor_assets' );

/**
 * در صفحه‌هایی که المنتور ندارند، استایل‌های بلوک‌های استفاده‌نشده بارگذاری نشوند.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
