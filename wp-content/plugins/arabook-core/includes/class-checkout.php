<?php
/**
 * بهبودهای تسویه‌حساب برای مشتریان ایرانی (تسویه‌حساب کلاسیک ووکامرس).
 *
 * - تبدیل ارقام فارسی/عربی به لاتین در تلفن و کد پستی
 * - اعتبارسنجی شماره همراه و کد پستی ۱۰ رقمی برای ایران
 * - حذف فیلدهای نشانی برای سبدی که فقط کتاب صوتی (مجازی) دارد
 *
 * توجه: این هوک‌ها روی شورت‌کد [woocommerce_checkout] اجرا می‌شوند. ابزار «ساخت صفحات» آرابوک
 * صفحه تسویه‌حساب را با همین شورت‌کد می‌سازد. اگر بلوک تسویه‌حساب استفاده شود، اعتبارسنجی‌های
 * اختصاصی این کلاس اجرا نمی‌شوند (بخش «محدودیت‌ها» در مستندات).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Checkout.
 */
class Checkout {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		foreach ( array( 'billing_phone', 'billing_postcode', 'shipping_postcode', 'shipping_phone' ) as $field ) {
			add_filter( 'woocommerce_process_checkout_field_' . $field, array( $this, 'normalize_digits' ) );
		}
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'fields' ), 20 );
		add_filter( 'woocommerce_default_address_fields', array( $this, 'require_phone' ), 20 );
		add_filter( 'woocommerce_process_myaccount_field_billing_phone', array( $this, 'normalize_digits' ) );
		add_filter( 'woocommerce_process_myaccount_field_billing_postcode', array( $this, 'normalize_digits' ) );
		add_filter( 'woocommerce_process_myaccount_field_shipping_postcode', array( $this, 'normalize_digits' ) );
		add_filter( 'pre_render_block', array( $this, 'classic_cart_checkout' ), 10, 2 );
	}

	/**
	 * بلوک‌های سبد و تسویه ووکامرس را با نسخه کلاسیک (شورت‌کد) نمایش می‌دهد.
	 *
	 * ووکامرس در نصب‌های تازه صفحه سبد و تسویه را با بلوک می‌سازد. اعتبارسنجی تلفن و کدپستی ایران
	 * (هوک‌های woocommerce_checkout_*) و طراحی قالب فقط روی نسخه کلاسیک اجرا می‌شوند؛ بنابراین
	 * تا وقتی تنظیم «سبد و تسویه کلاسیک» روشن است، محتوای صفحه دست نمی‌خورد و فقط خروجی عوض می‌شود.
	 *
	 * @param string|null $pre   خروجی پیش‌فرض (null یعنی رندر عادی).
	 * @param array       $block بلوک.
	 * @return string|null
	 */
	public function classic_cart_checkout( $pre, $block ) {
		if ( null !== $pre || is_admin() || wp_is_json_request() || ! arabook_get_option( 'classic_cart_checkout', 1 ) ) {
			return $pre;
		}
		$map = array(
			'woocommerce/cart'     => 'woocommerce_cart',
			'woocommerce/checkout' => 'woocommerce_checkout',
		);
		$name = isset( $block['blockName'] ) ? $block['blockName'] : '';
		if ( ! isset( $map[ $name ] ) ) {
			return $pre;
		}
		return do_shortcode( '[' . $map[ $name ] . ']' );
	}

	/**
	 * تبدیل ارقام و حذف فاصله‌های اضافه.
	 *
	 * @param string $value مقدار.
	 * @return string
	 */
	public function normalize_digits( $value ) {
		$value = arabook_to_latin_digits( (string) $value );
		return trim( preg_replace( '/[\s\-]+/', '', $value ) );
	}

	/**
	 * اعتبارسنجی ویژه ایران.
	 *
	 * @param array     $data   داده‌های فرم.
	 * @param \WP_Error $errors خطاها.
	 */
	public function validate( $data, $errors ) {
		if ( 'IR' === ( $data['billing_country'] ?? '' ) && ! empty( $data['billing_phone'] ) ) {
			if ( ! self::is_valid_ir_phone( $data['billing_phone'] ) ) {
				$errors->add( 'billing_phone_validation', __( 'شماره تلفن معتبر نیست. شماره همراه را به شکل ۰۹۱۲۳۴۵۶۷۸۹ یا تلفن ثابت را همراه کد شهر وارد کنید.', 'arabook-core' ), array( 'id' => 'billing_phone' ) );
			}
		}
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			$country  = $data[ $group . '_country' ] ?? '';
			$postcode = $data[ $group . '_postcode' ] ?? '';
			if ( 'shipping' === $group && empty( $data['ship_to_different_address'] ) ) {
				continue;
			}
			if ( 'IR' === $country && '' !== $postcode && ! preg_match( '/^\d{10}$/', $postcode ) ) {
				$errors->add(
					$group . '_postcode_validation',
					'billing' === $group
						? __( 'کد پستی صورت‌حساب باید ۱۰ رقم و بدون خط تیره باشد.', 'arabook-core' )
						: __( 'کد پستی نشانی ارسال باید ۱۰ رقم و بدون خط تیره باشد.', 'arabook-core' ),
					array( 'id' => $group . '_postcode' )
				);
			}
		}
	}

	/**
	 * اعتبارسنجی شماره تلفن ایران (همراه یا ثابت با پیش‌شماره).
	 *
	 * @param string $phone شماره.
	 * @return bool
	 */
	public static function is_valid_ir_phone( $phone ) {
		$phone = preg_replace( '/[\s\-()]/', '', arabook_to_latin_digits( (string) $phone ) );
		$phone = preg_replace( '/^(\+98|0098)/', '0', $phone );
		return (bool) preg_match( '/^0(9\d{9}|[1-8]\d{9})$/', $phone );
	}

	/**
	 * الزامی کردن تلفن در فیلدهای پیش‌فرض نشانی (مبنای اسکریپت سمت مرورگر ووکامرس).
	 *
	 * @param array $fields فیلدهای پیش‌فرض.
	 * @return array
	 */
	public function require_phone( $fields ) {
		// اسکریپت address-i18n ووکامرس «الزامی بودن» فیلدها را از همین فیلدهای پیش‌فرض می‌خواند؛
		// بدون این، تلفن در صفحه «(اختیاری)» نمایش داده می‌شد. اگر مدیر تلفن را «پنهان» کرده باشد، فیلدی وجود ندارد.
		if ( isset( $fields['phone'] ) ) {
			$fields['phone']['required'] = true;
		}
		return $fields;
	}

	/**
	 * تنظیم فیلدهای تسویه‌حساب.
	 *
	 * @param array $fields فیلدها.
	 * @return array
	 */
	public function fields( $fields ) {
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required']          = true;
			$fields['billing']['billing_phone']['placeholder']       = '09xxxxxxxxx';
			$fields['billing']['billing_phone']['custom_attributes'] = array(
				'dir'       => 'ltr',
				'inputmode' => 'tel',
			);
		}
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			if ( isset( $fields[ $group ][ $group . '_postcode' ] ) ) {
				$fields[ $group ][ $group . '_postcode' ]['custom_attributes'] = array(
					'dir'       => 'ltr',
					'inputmode' => 'numeric',
					'maxlength' => '10',
				);
			}
		}

		// سبد فقط کتاب صوتی/مجازی: نشانی پستی لازم نیست.
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() && ! WC()->cart->needs_shipping() ) {
			$remove = (bool) apply_filters( 'arabook_hide_address_for_virtual_cart', true );
			if ( $remove ) {
				foreach ( array( 'billing_company', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode' ) as $key ) {
					unset( $fields['billing'][ $key ] );
				}
			}
		}
		return $fields;
	}
}
