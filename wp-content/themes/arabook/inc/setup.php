<?php
/**
 * پشتیبانی‌های قالب، منوها، نواحی ابزارک و تنظیمات اولیه.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * راه‌اندازی قالب.
 */
function arabook_setup() {
	load_theme_textdomain( 'arabook', ARABOOK_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'               => 96,
			'width'                => 96,
			'flex-width'           => true,
			'flex-height'          => true,
			'unlink-homepage-logo' => false,
		)
	);

	// به افزونه آرابوک اعلام می‌کند که استایل کامل در قالب هست.
	add_theme_support( 'arabook-core-styles' );

	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary' => __( 'منوی اصلی', 'arabook' ),
			'footer'  => __( 'منوی پانوشت', 'arabook' ),
		)
	);

	add_image_size( 'arabook-card', 400, 600, true );
}
add_action( 'after_setup_theme', 'arabook_setup' );

/**
 * عرض محتوا برای جاسازی‌ها.
 */
function arabook_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'arabook_content_width', 760 );
}
add_action( 'after_setup_theme', 'arabook_content_width', 0 );

/**
 * نواحی ابزارک.
 */
function arabook_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'فیلترهای فروشگاه', 'arabook' ),
			'id'            => 'shop-filters',
			'description'   => __( 'در کنار فهرست محصولات (و در موبایل داخل کشوی «فیلترها») نمایش داده می‌شود. ابزارک‌های پیشنهادی: آرابوک: فیلتر نوع کتاب، دسته‌بندی محصولات، فیلتر محصولات بر اساس قیمت.', 'arabook' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
	register_sidebar(
		array(
			'name'          => __( 'پانوشت — ستون اضافه', 'arabook' ),
			'id'            => 'footer-extra',
			'description'   => __( 'ستون اختیاری پانوشت (مثلاً نشان‌های دیگر یا متن کوتاه).', 'arabook' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="ab-footer__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'arabook_widgets_init' );

/**
 * تنظیمات پیشنهادی ووکامرس هنگام فعال‌سازی قالب (فقط اگر مدیر هنوز تغییرشان نداده).
 *
 * - برش تصویر کارت به نسبت جلد کتاب (۲:۳)
 */
function arabook_after_switch_theme() {
	if ( '1:1' === get_option( 'woocommerce_thumbnail_cropping', '1:1' ) ) {
		update_option( 'woocommerce_thumbnail_cropping', 'custom' );
		update_option( 'woocommerce_thumbnail_cropping_custom_width', '2' );
		update_option( 'woocommerce_thumbnail_cropping_custom_height', '3' );
	}
}
add_action( 'after_switch_theme', 'arabook_after_switch_theme' );

/**
 * کلاس‌های body.
 *
 * @param string[] $classes کلاس‌ها.
 * @return string[]
 */
function arabook_body_classes( $classes ) {
	if ( get_theme_mod( 'arabook_header_glass', true ) ) {
		$classes[] = 'ab-has-glass-header';
	}
	if ( get_theme_mod( 'arabook_header_sticky', true ) ) {
		$classes[] = 'ab-has-sticky-header';
	}
	if ( arabook_is_elementor_page() ) {
		$classes[] = 'ab-elementor-page';
	}
	return $classes;
}
add_filter( 'body_class', 'arabook_body_classes' );

/**
 * آیکون پیش‌فرض سایت اگر «نماد سایت» تنظیم نشده باشد.
 */
function arabook_fallback_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	echo '<link rel="icon" href="' . esc_url( ARABOOK_THEME_URI . '/assets/images/arabook-logo.webp' ) . '" type="image/webp">' . "\n";
}
add_action( 'wp_head', 'arabook_fallback_favicon', 99 );

/**
 * لوگوی قالب به‌عنوان تصویر پیش‌فرض اشتراک‌گذاری (og:image) وقتی تصویر دیگری نیست.
 *
 * @param string $img نشانی تصویر.
 * @return string
 */
function arabook_default_og_image( $img ) {
	return $img ? $img : ARABOOK_THEME_URI . '/assets/images/arabook-logo.webp';
}
add_filter( 'arabook_og_image', 'arabook_default_og_image' );

/**
 * رنگ نوار مرورگر موبایل.
 */
function arabook_theme_color() {
	echo '<meta name="theme-color" content="#F3EDE2">' . "\n";
}
add_action( 'wp_head', 'arabook_theme_color', 1 );

/**
 * حذف اسکریپت‌های ایموجی (درخواست اضافه بی‌فایده برای فروشگاه).
 */
function arabook_disable_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'arabook_disable_emojis' );

/**
 * «ادامه مطلب» در خلاصه‌ها.
 *
 * @return string
 */
function arabook_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'arabook_excerpt_more' );
