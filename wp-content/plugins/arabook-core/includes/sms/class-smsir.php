<?php
/**
 * ارسال کد تأیید با sms.ir (API نسخه ۱، متد send/verify).
 *
 * مبنا: کیت توسعه رسمی sms.ir (github.com/IPeCompany/smsir-php):
 * POST https://api.sms.ir/v1/send/verify ، سرآیند X-API-KEY ، بدنه JSON
 * { "mobile": "...", "templateId": 123, "parameters": [ { "name": "CODE", "value": "12345" } ] }
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Sms;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Smsir.
 */
class Smsir extends Provider {

	const ENDPOINT = 'https://api.sms.ir/v1/send/verify';

	/**
	 * کلید API.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * شناسه الگو.
	 *
	 * @var int
	 */
	private $template_id;

	/**
	 * نام متغیر کد در الگو.
	 *
	 * @var string
	 */
	private $param;

	/**
	 * سازنده.
	 *
	 * @param string $api_key     کلید API.
	 * @param int    $template_id شناسه الگو.
	 * @param string $param       نام متغیر.
	 */
	public function __construct( $api_key, $template_id, $param ) {
		$this->api_key     = $api_key;
		$this->template_id = (int) $template_id;
		$this->param       = $param;
	}

	/**
	 * ارسال کد.
	 *
	 * @param string $mobile شماره.
	 * @param string $code   کد.
	 * @return true|\WP_Error
	 */
	public function send_code( $mobile, $code ) {
		$result = $this->post(
			self::ENDPOINT,
			array(
				'headers' => array(
					'X-API-KEY'    => $this->api_key,
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'mobile'     => $mobile,
						'templateId' => $this->template_id,
						'parameters' => array(
							array(
								'name'  => $this->param,
								'value' => (string) $code,
							),
						),
					)
				),
			)
		);
		if ( is_wp_error( $result ) ) {
			$this->log_error( 'smsir', 'HTTP error: ' . $result->get_error_message() );
			return $result;
		}

		// پاسخ موفق: HTTP 200 و status برابر ۱ (طبق پاسخ‌های API نسخه ۱؛ در صورت تغییر مستندات بازبینی شود).
		$status = $result['body']['status'] ?? null;
		if ( 200 === $result['code'] && 1 === (int) $status ) {
			return true;
		}

		$this->log_error(
			'smsir',
			sprintf( 'Send failed: HTTP %d, status %s, message: %s', $result['code'], is_scalar( $status ) ? (string) $status : '-', sanitize_text_field( (string) ( $result['body']['message'] ?? '' ) ) )
		);
		return new \WP_Error( 'arabook_sms_failed', 'sms.ir' );
	}
}
