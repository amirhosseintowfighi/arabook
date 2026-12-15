<?php
/**
 * نمایش اطلاعات فروشگاه، شبکه‌های اجتماعی و نشان اینماد.
 *
 * این متدها در پانوشت قالب، شورت‌کدها و ابزارک‌های المنتور مشترک‌اند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

use AraBook\Core\Admin\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Store_Info.
 */
class Store_Info {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_shortcode( 'arabook_store_info', array( __CLASS__, 'shortcode_store_info' ) );
		add_shortcode( 'arabook_social', array( __CLASS__, 'shortcode_social' ) );
		add_shortcode( 'arabook_enamad', array( __CLASS__, 'shortcode_enamad' ) );
	}

	/**
	 * پیوند tel: امن.
	 *
	 * @param string $phone شماره.
	 * @return string
	 */
	private static function tel_href( $phone ) {
		return 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
	}

	/**
	 * فهرست اطلاعات تماس.
	 *
	 * @param array $args fields: آرایه‌ای از phone,mobile,email,address,hours,map ؛ show_icons.
	 * @return string HTML.
	 */
	public static function render_contact( $args = array() ) {
		$args   = wp_parse_args(
			$args,
			array(
				'fields'     => array( 'phone', 'mobile', 'email', 'address', 'hours' ),
				'show_icons' => true,
				'class'      => '',
			)
		);
		$items  = array();
		$fields = (array) $args['fields'];
		$icon   = static function ( $name ) use ( $args ) {
			return $args['show_icons'] ? Icons::get( $name, 18 ) : '';
		};

		$phone = arabook_get_option( 'store_phone' );
		if ( $phone && in_array( 'phone', $fields, true ) ) {
			$items[] = $icon( 'phone' ) . '<span class="arabook-contact__label">' . esc_html__( 'تلفن:', 'arabook-core' ) . '</span> <a href="' . esc_attr( self::tel_href( $phone ) ) . '" dir="ltr">' . esc_html( arabook_display_number( $phone ) ) . '</a>';
		}
		$mobile = arabook_get_option( 'store_mobile' );
		if ( $mobile && in_array( 'mobile', $fields, true ) ) {
			$items[] = $icon( 'mobile' ) . '<span class="arabook-contact__label">' . esc_html__( 'پشتیبانی:', 'arabook-core' ) . '</span> <a href="' . esc_attr( self::tel_href( $mobile ) ) . '" dir="ltr">' . esc_html( arabook_display_number( $mobile ) ) . '</a>';
		}
		$email = arabook_get_option( 'store_email' );
		if ( $email && in_array( 'email', $fields, true ) ) {
			$items[] = $icon( 'mail' ) . '<span class="arabook-contact__label">' . esc_html__( 'ایمیل:', 'arabook-core' ) . '</span> <a href="' . esc_url( 'mailto:' . antispambot( $email ) ) . '" dir="ltr">' . esc_html( antispambot( $email ) ) . '</a>';
		}
		$address = arabook_get_option( 'store_address' );
		if ( $address && in_array( 'address', $fields, true ) ) {
			$text     = esc_html( $address );
			$postcode = arabook_get_option( 'store_postcode' );
			if ( $postcode ) {
				/* translators: %s: کد پستی */
				$text .= ' — ' . esc_html( sprintf( __( 'کد پستی: %s', 'arabook-core' ), arabook_display_number( $postcode ) ) );
			}
			$map = arabook_get_option( 'store_map_url' );
			if ( $map ) {
				$text .= ' <a href="' . esc_url( $map ) . '" target="_blank" rel="noopener">' . esc_html__( '(نقشه)', 'arabook-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '— در زبانه تازه باز می‌شود', 'arabook-core' ) . '</span></a>';
			}
			$items[] = $icon( 'pin' ) . '<span class="arabook-contact__label">' . esc_html__( 'نشانی:', 'arabook-core' ) . '</span> <address>' . $text . '</address>';
		}
		$hours = arabook_get_option( 'store_hours' );
		if ( $hours && in_array( 'hours', $fields, true ) ) {
			$items[] = $icon( 'clock' ) . '<span class="arabook-contact__label">' . esc_html__( 'ساعات پاسخ‌گویی:', 'arabook-core' ) . '</span> ' . esc_html( $hours );
		}

		if ( ! $items ) {
			return current_user_can( 'manage_woocommerce' )
				? '<p class="arabook-admin-hint">' . esc_html__( 'اطلاعات تماس هنوز وارد نشده است (پیشخوان ← آرابوک ← تنظیمات). این پیام فقط برای مدیر دیده می‌شود.', 'arabook-core' ) . '</p>'
				: '';
		}
		return '<ul class="arabook-contact ' . esc_attr( $args['class'] ) . '"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}

	/**
	 * پیوندهای شبکه‌های اجتماعی.
	 *
	 * @param array $args show_labels.
	 * @return string HTML.
	 */
	public static function render_social( $args = array() ) {
		$args     = wp_parse_args( $args, array( 'show_labels' => false, 'class' => '' ) );
		$networks = array(
			'instagram' => array( arabook_get_option( 'instagram_url' ), __( 'اینستاگرام آرابوک', 'arabook-core' ), __( 'اینستاگرام', 'arabook-core' ) ),
			'telegram'  => array( arabook_get_option( 'telegram_url' ), __( 'کانال تلگرام آرابوک', 'arabook-core' ), __( 'تلگرام', 'arabook-core' ) ),
		);
		$items    = array();
		foreach ( $networks as $key => $network ) {
			list( $url, $label, $short ) = $network;
			if ( ! $url ) {
				continue;
			}
			$items[] = sprintf(
				'<li><a class="arabook-social__link arabook-social__link--%1$s" href="%2$s" target="_blank" rel="noopener me" aria-label="%3$s">%4$s%5$s</a></li>',
				esc_attr( $key ),
				esc_url( $url ),
				esc_attr( $label . ' ' . __( '(زبانه تازه)', 'arabook-core' ) ),
				Icons::get( $key, 20 ),
				$args['show_labels'] ? '<span>' . esc_html( $short ) . '</span>' : ''
			);
		}
		if ( ! $items ) {
			return '';
		}
		return '<ul class="arabook-social ' . esc_attr( $args['class'] ) . '">' . implode( '', $items ) . '</ul>';
	}

	/**
	 * نشان اینماد (فقط کد پاک‌سازی‌شده از دامنه enamad.ir).
	 *
	 * @return string HTML.
	 */
	public static function render_enamad() {
		$html = arabook_get_option( 'enamad_html' );
		if ( ! $html ) {
			return '';
		}
		// پاک‌سازی دوباره هنگام خروجی (دفاع در عمق).
		$html = Settings::sanitize_enamad( $html );
		if ( ! $html ) {
			return '';
		}
		return '<div class="arabook-trust-badge">' . $html . '</div>';
	}

	/**
	 * شورت‌کد [arabook_store_info fields="phone,email,address" icons="yes"].
	 *
	 * @param array $atts ویژگی‌ها.
	 * @return string
	 */
	public static function shortcode_store_info( $atts ) {
		$atts = shortcode_atts(
			array(
				'fields' => 'phone,mobile,email,address,hours',
				'icons'  => 'yes',
			),
			$atts,
			'arabook_store_info'
		);
		return self::render_contact(
			array(
				'fields'     => array_map( 'sanitize_key', explode( ',', $atts['fields'] ) ),
				'show_icons' => 'yes' === $atts['icons'],
			)
		);
	}

	/**
	 * شورت‌کد [arabook_social labels="no"].
	 *
	 * @param array $atts ویژگی‌ها.
	 * @return string
	 */
	public static function shortcode_social( $atts ) {
		$atts = shortcode_atts( array( 'labels' => 'no' ), $atts, 'arabook_social' );
		return self::render_social( array( 'show_labels' => 'yes' === $atts['labels'] ) );
	}

	/**
	 * شورت‌کد [arabook_enamad].
	 *
	 * @return string
	 */
	public static function shortcode_enamad() {
		return self::render_enamad();
	}
}
