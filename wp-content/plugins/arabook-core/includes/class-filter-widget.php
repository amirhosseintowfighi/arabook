<?php
/**
 * ابزارک «فیلتر نوع کتاب» برای ستون فیلترهای فروشگاه.
 *
 * از پیوند ساده (GET) استفاده می‌کند؛ بدون جاوااسکریپت کار می‌کند و با صفحه‌کلید قابل استفاده است.
 * سایر پارامترهای فیلتر ووکامرس (قیمت، مرتب‌سازی، دسته) حفظ می‌شوند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Filter_Widget.
 */
class Filter_Widget extends \WP_Widget {

	/**
	 * سازنده.
	 */
	public function __construct() {
		parent::__construct(
			'arabook_format_filter',
			__( 'آرابوک: فیلتر نوع کتاب', 'arabook-core' ),
			array(
				'description'                 => __( 'فیلتر محصولات بر اساس کتاب چاپی یا صوتی (فقط در صفحات فروشگاه).', 'arabook-core' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * نمایش.
	 *
	 * @param array $args     آرگومان‌های ناحیه.
	 * @param array $instance تنظیمات.
	 */
	public function widget( $args, $instance ) {
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فیلتر فقط‌خواندنی.
		$current = isset( $_GET['book_format'] ) ? sanitize_key( wp_unslash( $_GET['book_format'] ) ) : '';
		if ( is_tax( 'book_format' ) ) {
			return; // در بایگانی خود نوع کتاب، این فیلتر بی‌معناست.
		}
		$base    = remove_query_arg( array( 'book_format', 'paged', 'product-page' ) );
		$base    = preg_replace( '#/page/\d+/?#', '/', $base );
		$options = array(
			''        => __( 'همه کتاب‌ها', 'arabook-core' ),
			'printed' => __( 'کتاب چاپی', 'arabook-core' ),
			'audio'   => __( 'کتاب صوتی', 'arabook-core' ),
		);
		$title = ! empty( $instance['title'] ) ? $instance['title'] : __( 'نوع کتاب', 'arabook-core' );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- از ثبت ناحیه.
		echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $title, $instance, $this->id_base ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<ul class="arabook-format-filter">';
		foreach ( $options as $value => $label ) {
			$url       = $value ? add_query_arg( 'book_format', $value, $base ) : $base;
			$is_active = $current === $value;
			printf(
				'<li class="%1$s"><a href="%2$s" rel="nofollow"%3$s>%4$s</a></li>',
				$is_active ? 'is-active' : '',
				esc_url( $url ),
				$is_active ? ' aria-current="true"' : '',
				esc_html( $label )
			);
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * فرم تنظیمات ابزارک.
	 *
	 * @param array $instance تنظیمات.
	 * @return string
	 */
	public function form( $instance ) {
		$title = $instance['title'] ?? '';
		printf(
			'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s"></p>',
			esc_attr( $this->get_field_id( 'title' ) ),
			esc_html__( 'عنوان:', 'arabook-core' ),
			esc_attr( $this->get_field_name( 'title' ) ),
			esc_attr( $title )
		);
		return '';
	}

	/**
	 * ذخیره تنظیمات.
	 *
	 * @param array $new_instance جدید.
	 * @param array $old_instance قبلی.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}
}
