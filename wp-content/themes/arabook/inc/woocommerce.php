<?php
/**
 * یکپارچگی ظاهری قالب با ووکامرس — فقط با هوک (بدون بازنویسی قالب‌های ووکامرس).
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * پشتیبانی ووکامرس.
 */
function arabook_woocommerce_setup() {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 400,
			'single_image_width'    => 640,
			'product_grid'          => array(
				'default_rows'    => 4,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 5,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'arabook_woocommerce_setup' );

/*
 * ظرف‌ها: ظرف پیش‌فرض ووکامرس با ظرف قالب جایگزین می‌شود.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * باز کردن ظرف.
 */
function arabook_wc_wrapper_start() {
	$has_filters = ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
	echo '<main id="primary" class="site-main ab-container ab-shop' . ( $has_filters ? ' ab-shop--archive' : '' ) . '">';
	if ( $has_filters ) {
		echo '<div class="ab-shop__layout">';
		get_sidebar( 'shop' );
		echo '<div class="ab-shop__content">';
	}
}
add_action( 'woocommerce_before_main_content', 'arabook_wc_wrapper_start', 10 );

/**
 * بستن ظرف.
 */
function arabook_wc_wrapper_end() {
	$has_filters = ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
	if ( $has_filters ) {
		echo '</div></div>';
	}
	echo '</main>';
}
add_action( 'woocommerce_after_main_content', 'arabook_wc_wrapper_end', 10 );

/**
 * آرگومان‌های خرده‌نان: فهرست معنایی <ol> درون <nav>.
 *
 * @return array
 */
function arabook_wc_breadcrumb_defaults() {
	return array(
		'delimiter'   => '',
		'wrap_before' => '<nav class="ab-breadcrumb" aria-label="' . esc_attr__( 'مسیر صفحه', 'arabook' ) . '"><ol class="ab-breadcrumb__list">',
		'wrap_after'  => '</ol></nav>',
		'before'      => '<li class="ab-breadcrumb__item">',
		'after'       => '</li>',
		'home'        => _x( 'خانه', 'breadcrumb', 'arabook' ),
	);
}
add_filter( 'woocommerce_breadcrumb_defaults', 'arabook_wc_breadcrumb_defaults' );

/**
 * تعداد ستون و محصول در هر صفحه.
 */
add_filter(
	'loop_shop_columns',
	static function () {
		return 4;
	}
);

/**
 * محصولات مرتبط.
 *
 * @param array $args آرگومان‌ها.
 * @return array
 */
function arabook_related_products_args( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'arabook_related_products_args' );
add_filter(
	'woocommerce_upsell_display_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);

/*
 * نوار ابزار فروشگاه: دکمه فیلترها (موبایل) + تعداد نتایج + مرتب‌سازی.
 */
add_action(
	'woocommerce_before_shop_loop',
	static function () {
		echo '<div class="ab-shop-toolbar">';
		if ( is_active_sidebar( 'shop-filters' ) ) {
			printf(
				'<button type="button" class="ab-filter-toggle button ab-button--ghost" aria-controls="ab-shop-filters" aria-expanded="false" data-ab-drawer-open="ab-shop-filters">%1$s<span>%2$s</span></button>',
				arabook_icon( 'filter', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG ثابت.
				esc_html__( 'فیلترها', 'arabook' )
			);
		}
	},
	15
);
add_action(
	'woocommerce_before_shop_loop',
	static function () {
		echo '</div>';
	},
	35
);

/**
 * حالت «محصولی پیدا نشد» (جست‌وجوی بی‌نتیجه یا دسته خالی).
 */
function arabook_no_products_found() {
	$query = get_search_query();
	$shop  = wc_get_page_permalink( 'shop' );
	if ( $query ) {
		arabook_empty_state(
			array(
				/* translators: %s: عبارت جست‌وجو */
				'title'   => sprintf( __( 'برای «%s» کتابی پیدا نشد', 'arabook' ), $query ),
				'text'    => __( 'املای عبارت را بررسی کنید، از واژه‌های کوتاه‌تر استفاده کنید یا نام نویسنده را جست‌وجو کنید.', 'arabook' ),
				'search'  => true,
				'actions' => array( array( __( 'مشاهده همه کتاب‌ها', 'arabook' ), $shop, true ) ),
			)
		);
		return;
	}
	$filtered = ! empty( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فقط بررسی وجود فیلتر.
	arabook_empty_state(
		array(
			'title'   => $filtered ? __( 'با این فیلترها کتابی پیدا نشد', 'arabook' ) : __( 'فعلاً کتابی در این بخش نیست', 'arabook' ),
			'text'    => $filtered ? __( 'برخی فیلترها را بردارید یا همه کتاب‌ها را ببینید.', 'arabook' ) : __( 'به‌زودی کتاب‌های تازه اضافه می‌شوند. تا آن زمان سایر بخش‌ها را ببینید.', 'arabook' ),
			'actions' => array( array( __( 'مشاهده همه کتاب‌ها', 'arabook' ), $shop, true ) ),
		)
	);
}
remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
add_action( 'woocommerce_no_products_found', 'arabook_no_products_found', 10 );

/**
 * تصویرسازی سبد خالی (پیام و دکمه بازگشت را خود ووکامرس نمایش می‌دهد).
 */
function arabook_empty_cart_art() {
	echo '<div class="ab-empty ab-empty--cart">' . arabook_illustration( 'ab-empty__art' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG ثابت.
}
add_action( 'woocommerce_cart_is_empty', 'arabook_empty_cart_art', 5 );

/**
 * پیام و پیشنهاد برای محصول ناموجود در صفحه محصول.
 */
function arabook_out_of_stock_notice() {
	global $product;
	if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
		return;
	}
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	$link  = ( $terms && ! is_wp_error( $terms ) ) ? get_term_link( $terms[0] ) : wc_get_page_permalink( 'shop' );
	$link  = is_wp_error( $link ) ? wc_get_page_permalink( 'shop' ) : $link;
	echo '<div class="ab-oos" role="status"><p class="ab-oos__title">' . esc_html__( 'این کتاب فعلاً موجود نیست.', 'arabook' ) . '</p>';
	echo '<p><a href="' . esc_url( $link ) . '">' . esc_html__( 'کتاب‌های مشابه در همین دسته را ببینید', 'arabook' ) . '</a></p></div>';
}
add_action( 'woocommerce_single_product_summary', 'arabook_out_of_stock_notice', 31 );

/**
 * سبد خرید سربرگ (پیوند ساده، بدون پنجره بازشو؛ با صفحه‌کلید و صفحه‌خوان کاملاً قابل استفاده).
 */
function arabook_header_cart() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		$count = 0;
	} else {
		$count = WC()->cart->get_cart_contents_count();
	}
	echo arabook_header_cart_link( $count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape در تابع.
}

/**
 * HTML پیوند سبد.
 *
 * @param int $count تعداد اقلام.
 * @return string
 */
function arabook_header_cart_link( $count ) {
	$display = function_exists( 'arabook_display_number' ) ? arabook_display_number( $count ) : (string) $count;
	/* translators: %s: تعداد اقلام سبد */
	$label = sprintf( _n( 'سبد خرید، %s کالا', 'سبد خرید، %s کالا', $count, 'arabook' ), $display );
	return sprintf(
		'<a class="ab-header-cart ab-icon-button" href="%1$s" aria-label="%2$s">%3$s<span class="ab-cart-count%4$s" aria-hidden="true">%5$s</span></a>',
		esc_url( wc_get_cart_url() ),
		esc_attr( $label ),
		arabook_icon( 'cart' ),
		$count ? '' : ' is-empty',
		esc_html( $display )
	);
}

/**
 * به‌روزرسانی سبد سربرگ پس از «افزودن به سبد» ایجکسی (بدون اسکریپت cart-fragments در همه صفحه‌ها).
 *
 * @param array $fragments قطعه‌ها.
 * @return array
 */
function arabook_cart_fragment( $fragments ) {
	$fragments['a.ab-header-cart'] = arabook_header_cart_link( WC()->cart->get_cart_contents_count() );
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'arabook_cart_fragment' );

/**
 * فونت و جهت ایمیل‌های ووکامرس.
 *
 * @param string $css استایل.
 * @return string
 */
function arabook_email_styles( $css ) {
	$css .= '
		body, table, td, p, h1, h2, h3, a, span, th { font-family: Tahoma, "Vazirmatn", Arial, sans-serif !important; }
		#wrapper, #template_container, #body_content_inner { direction: rtl; }
		h1 { line-height: 1.6; }
	';
	return $css;
}
add_filter( 'woocommerce_email_styles', 'arabook_email_styles' );

/**
 * حذف استایل بلوک‌های ووکامرس در صفحه‌هایی که از آن‌ها استفاده نمی‌کنند (کاهش درخواست).
 */
function arabook_dequeue_wc_block_styles() {
	if ( is_admin() ) {
		return;
	}
	$post = get_post();
	if ( $post && has_blocks( $post->post_content ) && false !== strpos( $post->post_content, 'wp:woocommerce/' ) ) {
		return;
	}
	wp_dequeue_style( 'wc-blocks-style' );
}
add_action( 'wp_enqueue_scripts', 'arabook_dequeue_wc_block_styles', 100 );

/**
 * دکمه‌های +/- ندارد؛ ورودی تعداد با صفحه‌کلید موبایل عددی باز شود.
 *
 * @param array $args آرگومان‌ها.
 * @return array
 */
function arabook_quantity_args( $args ) {
	$args['inputmode'] = 'numeric';
	return $args;
}
add_filter( 'woocommerce_quantity_input_args', 'arabook_quantity_args' );

/**
 * توضیح پنهان دکمه «افزودن به سبد» وقتی خالی است حذف می‌شود.
 *
 * ووکامرس برای هر دکمه یک span با شناسه ثابت woocommerce_loop_add_to_cart_link_describedby_{ID} می‌سازد،
 * حتی وقتی متنش خالی است؛ اگر یک کتاب در دو بخش صفحه نخست بیاید، شناسه تکراری می‌شود (خطای HTML و دسترس‌پذیری).
 *
 * @param array       $args    آرگومان‌ها.
 * @param \WC_Product $product محصول.
 * @return array
 */
function arabook_loop_add_to_cart_args( $args, $product ) {
	unset( $product );
	if ( isset( $args['aria-describedby_text'] ) && '' === trim( (string) $args['aria-describedby_text'] ) ) {
		unset( $args['aria-describedby_text'] );
	}
	return $args;
}
add_filter( 'woocommerce_loop_add_to_cart_args', 'arabook_loop_add_to_cart_args', 20, 2 );

/**
 * نوار مراحل خرید: سبد ← اطلاعات و ارسال ← پرداخت ← پایان.
 *
 * @param int $current شماره مرحله جاری (۱ تا ۴).
 */
function arabook_checkout_steps( $current ) {
	$steps = array(
		1 => __( 'سبد خرید', 'arabook' ),
		2 => __( 'اطلاعات و ارسال', 'arabook' ),
		3 => __( 'پرداخت', 'arabook' ),
		4 => __( 'پایان خرید', 'arabook' ),
	);
	echo '<nav class="ab-steps-wrap" aria-label="' . esc_attr__( 'مراحل خرید', 'arabook' ) . '"><ol class="ab-steps" data-ab-steps data-current="' . esc_attr( $current ) . '">';
	foreach ( $steps as $n => $label ) {
		$state = $n < $current ? 'is-done' : ( $n === $current ? 'is-current' : '' );
		printf(
			'<li class="ab-steps__item %1$s" data-step="%2$d"%3$s><span class="ab-steps__dot" aria-hidden="true">%4$s</span><span class="ab-steps__label">%5$s</span></li>',
			esc_attr( $state ),
			(int) $n,
			$n === $current ? ' aria-current="step"' : '',
			esc_html( number_format_i18n( $n ) ),
			esc_html( $label )
		);
	}
	echo '</ol></nav>';
}
add_action( 'woocommerce_before_cart', static function () { arabook_checkout_steps( 1 ); }, 5 );
add_action( 'woocommerce_before_checkout_form', static function () { arabook_checkout_steps( 2 ); }, 1 );
add_action( 'woocommerce_before_thankyou', static function () { arabook_checkout_steps( 4 ); }, 1 );

/**
 * متن‌های مرحله‌بندی تسویه‌حساب برای جاوااسکریپت قالب.
 */
function arabook_checkout_step_data() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || is_checkout_pay_page() ) {
		return;
	}
	wp_localize_script(
		'arabook-theme',
		'arabookCheckout',
		array(
			'next'      => __( 'ادامه و انتخاب روش پرداخت', 'arabook' ),
			'edit'      => __( 'ویرایش', 'arabook' ),
			'shipTo'    => __( 'ارسال به', 'arabook' ),
			'contact'   => __( 'تماس', 'arabook' ),
			'missing'   => __( 'لطفاً فیلدهای ستاره‌دار را کامل کنید.', 'arabook' ),
			'stepTitle' => __( 'پرداخت و ثبت سفارش', 'arabook' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'arabook_checkout_step_data', 20 );

/**
 * دسته پیش‌فرض ووکامرس («دسته‌بندی نشده») در ابزارک فیلتر دسته‌ها نمایش داده نشود؛
 * برای خریدار معنایی ندارد.
 *
 * @param array $args آرگومان‌های فهرست دسته‌ها.
 * @return array
 */
function arabook_hide_default_product_cat( $args ) {
	$default = absint( get_option( 'default_product_cat', 0 ) );
	if ( $default ) {
		$exclude         = isset( $args['exclude'] ) ? wp_parse_id_list( $args['exclude'] ) : array();
		$exclude[]       = $default;
		$args['exclude'] = array_unique( $exclude );
	}
	return $args;
}
add_filter( 'woocommerce_product_categories_widget_args', 'arabook_hide_default_product_cat' );
add_filter( 'woocommerce_product_categories_widget_dropdown_args', 'arabook_hide_default_product_cat' );

/**
 * برچسب تخفیف بدون علامت تعجب.
 *
 * @param string $html HTML برچسب.
 * @return string
 */
function arabook_sale_flash( $html ) {
	return '<span class="onsale">' . esc_html__( 'تخفیف', 'arabook' ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'arabook_sale_flash' );

// عنوان زبانه همان نام زبانه است؛ تکرار آن داخل کادر حذف می‌شود.
add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );
