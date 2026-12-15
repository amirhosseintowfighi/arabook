<?php
/**
 * ارسال کد تأیید با کاوه‌نگار (Verify Lookup).
 *
 * مبنا: کیت توسعه رسمی کاوه‌نگار (github.com/KaveNegar/kavenegar-php):
 * POST https://api.kavenegar.com/v1/{API-KEY}/verify/lookup.json با بدنه فرم
 * receptor ، token ، template ؛ موفقیت یعنی return.status برابر ۲۰۰.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Sms;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Kavenegar.
 */
class Kavenegar extends Provider {

	/**
	 * کلید API.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * نام الگو.
	 *
	 * @var string
	 */
	private $template;

	/**
	 * سازنده.
	 *
	 * @param string $api_key  کلید API.
	 * @param string $template نام الگو.
	 */
	public function __construct( $api_key, $template ) {
		$this->api_key  = $api_key;
		$this->template = $template;
	}

	/**
	 * ارسال کد.
	 *
	 * @param string $mobile شماره.
	 * @param string $code   کد (بدون فاصله).
	 * @return true|\WP_Error
	 */
	public function send_code( $mobile, $code ) {
		$url    = 'https://api.kavenegar.com/v1/' . rawurlencode( $this->api_key ) . '/verify/lookup.json/';
		$result = $this->post(
			$url,
			array(
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
				),
				'body'    => array(
					'receptor' => $mobile,
					'token'    => (string) $code,
					'template' => $this->template,
				),
			)
		);
		if ( is_wp_error( $result ) ) {
			// پیام خطای HTTP ممکن است نشانی (شامل کلید) را داشته باشد؛ ثبت نمی‌شود.
			$this->log_error( 'kavenegar', 'HTTP error while contacting Kavenegar.' );
			return new \WP_Error( 'arabook_sms_http', 'kavenegar' );
		}

		$status = $result['body']['return']['status'] ?? null;
		if ( 200 === (int) $status ) {
			return true;
		}

		$this->log_error(
			'kavenegar',
			sprintf( 'Send failed: HTTP %d, status %s, message: %s', $result['code'], is_scalar( $status ) ? (string) $status : '-', sanitize_text_field( (string) ( $result['body']['return']['message'] ?? '' ) ) )
		);
		return new \WP_Error( 'arabook_sms_failed', 'kavenegar' );
	}
}
