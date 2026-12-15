<?php
/**
 * توابع نمایشی قالب.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * آیا نوشته جاری با المنتور ساخته شده است؟
 *
 * @param int $post_id شناسه (پیش‌فرض: نوشته جاری).
 * @return bool
 */
function arabook_is_elementor_page( $post_id = 0 ) {
	if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	$post_id = $post_id ? $post_id : get_queried_object_id();
	if ( ! $post_id || ! is_singular() ) {
		return false;
	}
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/**
 * لوگو و نام سایت.
 */
function arabook_site_branding() {
	$is_home = is_front_page();
	echo '<div class="ab-brand">';
	if ( has_custom_logo() ) {
		the_custom_logo();
		if ( $is_home ) {
			echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
		}
	} else {
		$tag = $is_home ? 'h1' : 'p';
		printf(
			'<a class="ab-brand__link" href="%1$s" rel="home"><img class="ab-brand__mark" src="%2$s" width="52" height="52" alt="" decoding="async"><%3$s class="ab-brand__name">%4$s</%3$s></a>',
			esc_url( home_url( '/' ) ),
			esc_url( ARABOOK_THEME_URI . '/assets/images/arabook-logo.webp' ),
			esc_attr( $tag ),
			esc_html( get_bloginfo( 'name' ) )
		);
	}
	echo '</div>';
}

/**
 * خرده‌نان: افزونه سئو (اگر خرده‌نانش فعال باشد) یا ووکامرس.
 *
 * داده ساختاریافته BreadcrumbList فقط یک بار تولید می‌شود:
 * با Yoast/Rank Math از گراف خودشان، و بدون آن‌ها از ووکامرس.
 */
function arabook_breadcrumb() {
	if ( is_front_page() ) {
		return;
	}
	if ( function_exists( 'yoast_breadcrumb' ) && class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'breadcrumbs-enable' ) ) {
		yoast_breadcrumb( '<nav class="ab-breadcrumb ab-breadcrumb--seo" aria-label="' . esc_attr__( 'مسیر صفحه', 'arabook' ) . '">', '</nav>' );
		return;
	}
	if ( function_exists( 'rank_math_the_breadcrumbs' ) && class_exists( '\RankMath\Helper' ) && \RankMath\Helper::is_breadcrumbs_enabled() ) {
		echo '<nav class="ab-breadcrumb ab-breadcrumb--seo" aria-label="' . esc_attr__( 'مسیر صفحه', 'arabook' ) . '">';
		rank_math_the_breadcrumbs();
		echo '</nav>';
		return;
	}
	if ( function_exists( 'woocommerce_breadcrumb' ) ) {
		woocommerce_breadcrumb();
	}
}

/**
 * تاریخ انتشار نوشته.
 */
function arabook_posted_on() {
	printf(
		'<p class="ab-entry-meta"><time datetime="%1$s">%2$s</time></p>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
}

/**
 * صفحه‌بندی.
 */
function arabook_pagination() {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'قبلی', 'arabook' ),
			'next_text'          => __( 'بعدی', 'arabook' ),
			'screen_reader_text' => __( 'صفحه‌بندی', 'arabook' ),
			'aria_label'         => __( 'صفحه‌ها', 'arabook' ),
		)
	);
}

/**
 * حالت خالی/خطا با تصویرسازی برند.
 *
 * @param array $args title, text, actions (آرایه‌ای از [label, url, primary]), search (bool), heading (تگ).
 */
function arabook_empty_state( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'   => '',
			'text'    => '',
			'actions' => array(),
			'search'  => false,
			'heading' => 'h2',
		)
	);
	$tag  = in_array( $args['heading'], array( 'h1', 'h2', 'h3' ), true ) ? $args['heading'] : 'h2';
	?>
	<div class="ab-empty">
		<?php echo arabook_illustration( 'ab-empty__art' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG ثابت. ?>
		<?php if ( $args['title'] ) : ?>
			<<?php echo esc_attr( $tag ); ?> class="ab-empty__title"><?php echo esc_html( $args['title'] ); ?></<?php echo esc_attr( $tag ); ?>>
		<?php endif; ?>
		<?php if ( $args['text'] ) : ?>
			<p class="ab-empty__text"><?php echo esc_html( $args['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( $args['search'] ) : ?>
			<div class="ab-empty__search"><?php arabook_search_form( 'ab-empty-search' ); ?></div>
		<?php endif; ?>
		<?php if ( $args['actions'] ) : ?>
			<p class="ab-empty__actions">
				<?php foreach ( $args['actions'] as $action ) : ?>
					<a class="button<?php echo ! empty( $action[2] ) ? ' ab-button--primary' : ' ab-button--ghost'; ?>" href="<?php echo esc_url( $action[1] ); ?>"><?php echo esc_html( $action[0] ); ?></a>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * فرم جست‌وجو (در صورت وجود ووکامرس فقط محصولات).
 *
 * @param string $id شناسه یکتای فیلد.
 */
function arabook_search_form( $id = 'ab-search' ) {
	$is_products = class_exists( 'WooCommerce' );
	$label       = $is_products ? __( 'جست‌وجوی کتاب، نویسنده یا ناشر', 'arabook' ) : __( 'جست‌وجو در سایت', 'arabook' );
	?>
	<form role="search" method="get" class="ab-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input type="search" id="<?php echo esc_attr( $id ); ?>" class="ab-search__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( $label ); ?>" autocomplete="off" enterkeyhint="search">
		<?php if ( $is_products ) : ?>
			<input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<button type="submit" class="ab-search__submit">
			<?php echo arabook_icon( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG ثابت. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'جست‌وجو', 'arabook' ); ?></span>
		</button>
	</form>
	<?php
}

/**
 * متن حق نشر پانوشت.
 *
 * @return string
 */
function arabook_copyright_text() {
	/* translators: 1: سال 2: نام سایت */
	$default = sprintf( __( '© %1$s %2$s. همه حقوق محفوظ است.', 'arabook' ), '{year}', get_bloginfo( 'name' ) );
	$text    = get_theme_mod( 'arabook_footer_copyright', '' );
	$text    = '' !== trim( (string) $text ) ? $text : $default;
	$year    = wp_date( 'Y' );
	if ( function_exists( 'arabook_display_number' ) ) {
		$year = arabook_display_number( $year );
	}
	return str_replace( '{year}', $year, $text );
}

/**
 * سطر اعتبار طراحی و توسعه در پایین پانوشت.
 *
 * خروجی را می‌توان با فیلتر arabook_footer_credit تغییر داد یا با برگرداندن رشته خالی حذف کرد.
 *
 * @return string HTML امن.
 */
function arabook_footer_credit() {
	$credit = sprintf(
		/* translators: 1: نماد قلب، 2: پیوند ویرگول. */
		esc_html__( 'طراحی و توسعه، سطر به سطر با %1$s به قلم %2$s', 'arabook' ),
		'<span class="ab-footer__heart" role="img" aria-label="' . esc_attr__( 'عشق', 'arabook' ) . '">❤️</span>',
		'<a href="' . esc_url( 'https://virgule.studio' ) . '" lang="fa">' . esc_html__( 'ویرگول', 'arabook' ) . '</a>'
	);
	/**
	 * فیلتر سطر اعتبار پانوشت.
	 *
	 * @param string $credit HTML.
	 */
	return (string) apply_filters( 'arabook_footer_credit', $credit );
}
