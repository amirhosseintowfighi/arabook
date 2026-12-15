<?php
/**
 * درگاه پرداخت زرین‌پال (API نسخه ۴).
 *
 * مبنا: کیت توسعه رسمی زرین‌پال (github.com/ZarinPal/zarinpal-php-sdk):
 *   درخواست: POST {base}/pg/v4/payment/request.json  ← data.code = 100 و data.authority
 *   هدایت:   {base}/pg/StartPay/{authority}
 *   بازگشت:  callback_url?Authority=…&Status=OK|NOK
 *   تأیید:   POST {base}/pg/v4/payment/verify.json   ← data.code = 100 (موفق) یا 101 (قبلاً تأیید شده)، data.ref_id
 *   base:    https://payment.zarinpal.com  |  آزمایشی: https://sandbox.zarinpal.com
 *
 * مبلغ همیشه به ریال و با currency=IRR فرستاده می‌شود تا ابهام تومان/ریال پیش نیاید.
 * هیچ اطلاعات کارت (card_pan / card_hash) ذخیره نمی‌شود؛ فقط شماره مرجع (ref_id).
 * بخش‌های امنیتی مشترک (کلید سفارش، قفل، بررسی مبلغ، تراکنش تکراری) در Redirect_Gateway است.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Zarinpal_Gateway.
 */
class Zarinpal_Gateway extends Redirect_Gateway {

	const LIVE_URL    = 'https://payment.zarinpal.com';
	const SANDBOX_URL = 'https://sandbox.zarinpal.com';
	const MIN_RIALS   = 1000;

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->id                 = 'arabook_zarinpal';
		$this->method_title       = __( 'زرین‌پال', 'arabook-core' );
		$this->method_description = __( 'پرداخت آنلاین با همه کارت‌های عضو شتاب از طریق زرین‌پال. مبلغ به ریال به درگاه فرستاده می‌شود. پیش از فعال‌سازی، یک پرداخت آزمایشی در حالت Sandbox انجام دهید.', 'arabook-core' );
		$this->icon               = '';
		parent::__construct();
	}

	/**
	 * فیلدهای اختصاصی.
	 *
	 * @return array
	 */
	protected function gateway_fields() {
		return array(
			'merchant_id' => array(
				'title'       => __( 'مرچنت کد', 'arabook-core' ),
				'type'        => 'text',
				'description' => __( 'شناسه ۳۶ نویسه‌ای درگاه از پنل زرین‌پال (مثل xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx). اگر ثابت ARABOOK_ZARINPAL_MERCHANT_ID در wp-config.php تعریف شود، این فیلد نادیده گرفته می‌شود.', 'arabook-core' ),
				'default'     => '',
				'custom_attributes' => array( 'dir' => 'ltr', 'autocomplete' => 'off' ),
			),
			'sandbox'     => array(
				'title'       => __( 'حالت آزمایشی (Sandbox)', 'arabook-core' ),
				'type'        => 'checkbox',
				'label'       => __( 'پرداخت‌ها به محیط آزمایشی زرین‌پال فرستاده شوند (پول واقعی جابه‌جا نمی‌شود)', 'arabook-core' ),
				'default'     => 'no',
			),
		);
	}

	/**
	 * مرچنت کد معتبر یا رشته خالی.
	 *
	 * @return string
	 */
	private function merchant_id() {
		$id = defined( 'ARABOOK_ZARINPAL_MERCHANT_ID' ) ? (string) ARABOOK_ZARINPAL_MERCHANT_ID : (string) $this->get_option( 'merchant_id' );
		$id = strtolower( trim( $id ) );
		return preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $id ) ? $id : '';
	}

	/**
	 * نشانی پایه.
	 *
	 * @return string
	 */
	private function base_url() {
		return 'yes' === $this->get_option( 'sandbox' ) ? self::SANDBOX_URL : self::LIVE_URL;
	}

	/**
	 * بدون مرچنت کد معتبر، درگاه در تسویه‌حساب نمایش داده نمی‌شود.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() || '' === $this->merchant_id() ) {
			return false;
		}
		// در حالت آزمایشی فقط مدیر فروشگاه درگاه را می‌بیند تا مشتری واقعی با پرداخت آزمایشی سفارش «پرداخت‌شده» نسازد.
		return 'yes' !== $this->get_option( 'sandbox' ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * هشدار مرچنت کد نامعتبر هنگام ذخیره.
	 *
	 * @return bool
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();
		if ( 'yes' === $this->get_option( 'enabled' ) && '' === $this->merchant_id() ) {
			\WC_Admin_Settings::add_error( __( 'مرچنت کد زرین‌پال خالی یا نامعتبر است؛ تا اصلاح آن، این روش پرداخت به مشتری نمایش داده نمی‌شود.', 'arabook-core' ) );
		}
		return $saved;
	}

	/**
	 * فراخوانی API.
	 *
	 * @param string $path مسیر.
	 * @param array  $body بدنه.
	 * @return array|\WP_Error داده data یا خطا.
	 */
	private function call( $path, $body ) {
		$response = wp_remote_post(
			$this->base_url() . $path,
			array(
				'timeout'     => 20,
				'redirection' => 0,
				'headers'     => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'        => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'zarinpal_http', $response->get_error_code() );
		}
		$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $json ) ) {
			return new \WP_Error( 'zarinpal_json', 'HTTP ' . wp_remote_retrieve_response_code( $response ) );
		}
		if ( ! empty( $json['errors'] ) || empty( $json['data'] ) || ! is_array( $json['data'] ) ) {
			$code = is_array( $json['errors'] ?? null ) && isset( $json['errors']['code'] ) ? (int) $json['errors']['code'] : 0;
			return new \WP_Error( 'zarinpal_error', (string) $code );
		}
		return $json['data'];
	}

	/**
	 * درخواست پرداخت.
	 *
	 * @param \WC_Order $order        سفارش.
	 * @param int       $amount_rials مبلغ به ریال.
	 * @param string    $callback_url نشانی بازگشت.
	 * @return array|\WP_Error
	 */
	protected function request_payment( $order, $amount_rials, $callback_url ) {
		if ( $amount_rials < self::MIN_RIALS ) {
			return new \WP_Error( 'zarinpal_amount', 'too small' );
		}
		$body = array(
			'merchant_id'  => $this->merchant_id(),
			'amount'       => (int) $amount_rials,
			'currency'     => 'IRR',
			'callback_url' => $callback_url,
			/* translators: %s: شماره سفارش */
			'description'  => sprintf( __( 'سفارش %s — آرابوک', 'arabook-core' ), $order->get_order_number() ),
			'metadata'     => array( 'order_id' => (string) $order->get_id() ),
		);
		$mobile = arabook_normalize_mobile( $order->get_billing_phone() );
		if ( $mobile ) {
			$body['metadata']['mobile'] = $mobile;
		}
		if ( is_email( $order->get_billing_email() ) ) {
			$body['metadata']['email'] = $order->get_billing_email();
		}

		$data = $this->call( '/pg/v4/payment/request.json', $body );
		if ( is_wp_error( $data ) ) {
			$this->log( sprintf( 'Order %d: request error %s.', $order->get_id(), $data->get_error_message() ), 'error' );
			return $data;
		}
		$authority = (string) ( $data['authority'] ?? '' );
		if ( 100 !== (int) ( $data['code'] ?? 0 ) || ! preg_match( '/^[AS][0-9a-zA-Z]{35}$/', $authority ) ) {
			$this->log( sprintf( 'Order %d: unexpected request response (code %d).', $order->get_id(), (int) ( $data['code'] ?? 0 ) ), 'error' );
			return new \WP_Error( 'zarinpal_request', 'bad response' );
		}

		$order->update_meta_data( '_arabook_zp_authority', $authority );
		$order->update_meta_data( '_arabook_zp_amount', (int) $amount_rials );
		$order->update_meta_data( '_arabook_zp_sandbox', 'yes' === $this->get_option( 'sandbox' ) ? 'yes' : 'no' );
		$this->log( sprintf( 'Order %d: authority received.', $order->get_id() ) );

		return array( 'redirect' => $this->base_url() . '/pg/StartPay/' . rawurlencode( $authority ) );
	}

	/**
	 * تأیید پرداخت.
	 *
	 * @param \WC_Order $order   سفارش.
	 * @param array     $request داده‌های بازگشتی.
	 * @return array
	 */
	protected function verify_payment( $order, $request ) {
		$failed    = array(
			'success' => false,
			'message' => __( 'پرداخت انجام نشد یا لغو شد.', 'arabook-core' ),
		);
		$authority = isset( $request['Authority'] ) ? (string) $request['Authority'] : '';
		$status    = isset( $request['Status'] ) ? (string) $request['Status'] : '';
		$saved     = (string) $order->get_meta( '_arabook_zp_authority' );
		$amount    = (int) $order->get_meta( '_arabook_zp_amount' );

		if ( '' === $saved || ! hash_equals( $saved, $authority ) || $amount <= 0 ) {
			$this->log( sprintf( 'Order %d: authority mismatch on callback.', $order->get_id() ), 'error' );
			return $failed;
		}
		if ( 'OK' !== $status ) {
			$order->add_order_note( __( 'مشتری از درگاه زرین‌پال بدون پرداخت بازگشت.', 'arabook-core' ) );
			return $failed;
		}

		$data = $this->call(
			'/pg/v4/payment/verify.json',
			array(
				'merchant_id' => $this->merchant_id(),
				'amount'      => $amount,
				'authority'   => $authority,
			)
		);
		if ( is_wp_error( $data ) ) {
			$this->log( sprintf( 'Order %d: verify error %s.', $order->get_id(), $data->get_error_message() ), 'error' );
			$order->add_order_note( __( 'تأیید پرداخت زرین‌پال ناموفق بود. اگر مشتری می‌گوید مبلغ کسر شده، وضعیت تراکنش را در پنل زرین‌پال بررسی کنید.', 'arabook-core' ) );
			return $failed;
		}

		$code = (int) ( $data['code'] ?? 0 );
		$ref  = isset( $data['ref_id'] ) ? preg_replace( '/\D/', '', (string) $data['ref_id'] ) : '';
		if ( ( 100 === $code || 101 === $code ) && '' !== $ref ) {
			if ( 'yes' === $order->get_meta( '_arabook_zp_sandbox' ) ) {
				$order->add_order_note( __( 'توجه: این پرداخت در محیط آزمایشی (Sandbox) زرین‌پال انجام شده و پول واقعی دریافت نشده است.', 'arabook-core' ) );
			}
			return array(
				'success'        => true,
				'transaction_id' => $ref,
				'amount_rials'   => $amount,
			);
		}

		$this->log( sprintf( 'Order %d: verify returned code %d.', $order->get_id(), $code ), 'error' );
		return $failed;
	}
}
