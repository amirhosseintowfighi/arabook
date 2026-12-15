<?php
/**
 * پایه ارسال پیامک تأیید (کد یک‌بارمصرف) از طریق الگوی پنل پیامکی.
 *
 * فقط پیامک «الگو/وریفای» پشتیبانی می‌شود: متن پیام در پنل پیامکی تأیید شده و افزونه فقط کد را می‌فرستد.
 * کلیدهای API هرگز در کد یا مخزن قرار نمی‌گیرند (تنظیمات یا ثابت‌های wp-config).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Sms;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Provider.
 */
abstract class Provider {

	/**
	 * ارسال کد تأیید.
	 *
	 * @param string $mobile شماره همراه به قالب 09xxxxxxxxx.
	 * @param string $code   کد عددی.
	 * @return true|\WP_Error
	 */
	abstract public function send_code( $mobile, $code );

	/**
	 * ساخت سرویس‌دهنده انتخاب‌شده؛ اگر اطلاعات ناقص باشد null.
	 *
	 * @param array|null $settings تنظیمات (پیش‌فرض: تنظیمات ذخیره‌شده).
	 * @return Provider|null
	 */
	public static function from_settings( $settings = null ) {
		$get = static function ( $key ) use ( $settings ) {
			return is_array( $settings ) ? ( $settings[ $key ] ?? '' ) : arabook_get_option( $key, '' );
		};

		$provider = null;
		switch ( $get( 'sms_provider' ) ) {
			case 'kavenegar':
				$key      = arabook_secret( 'kavenegar_api_key', $settings );
				$template = (string) $get( 'kavenegar_template' );
				if ( '' !== $key && '' !== $template ) {
					$provider = new Kavenegar( $key, $template );
				}
				break;
			case 'smsir':
				$key      = arabook_secret( 'smsir_api_key', $settings );
				$template = (int) $get( 'smsir_template_id' );
				$param    = (string) $get( 'smsir_param_name' );
				if ( '' !== $key && $template > 0 && '' !== $param ) {
					$provider = new Smsir( $key, $template, $param );
				}
				break;
		}

		/**
		 * امکان جایگزینی سرویس‌دهنده پیامک (مثلاً پنل دیگری که خودتان پیاده می‌کنید).
		 *
		 * @param Provider|null $provider سرویس‌دهنده.
		 */
		$provider = apply_filters( 'arabook_sms_provider', $provider );
		return $provider instanceof self ? $provider : null;
	}

	/**
	 * درخواست HTTP مشترک با زمان انتظار محدود؛ پاسخ JSON را برمی‌گرداند.
	 *
	 * @param string $url  نشانی.
	 * @param array  $args آرگومان‌های wp_remote_post.
	 * @return array|\WP_Error آرایه‌ای با code و body (JSON رمزگشایی‌شده).
	 */
	protected function post( $url, $args ) {
		$response = wp_remote_post(
			$url,
			array_merge(
				array(
					'timeout'     => 15,
					'redirection' => 0,
				),
				$args
			)
		);
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'arabook_sms_http', $response->get_error_message() );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => is_array( $body ) ? $body : array(),
		);
	}

	/**
	 * ثبت خطا در گزارش ووکامرس بدون شماره کامل و بدون کد.
	 *
	 * @param string $source  منبع.
	 * @param string $message پیام.
	 */
	protected function log_error( $source, $message ) {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->error( $message, array( 'source' => 'arabook-sms-' . $source ) );
		}
	}
}
