<?php
/**
 * پایه انتزاعی درگاه‌های پرداخت «هدایت به بانک» (مانند درگاه‌های شاپرکی).
 *
 * ⚠ این کلاس هیچ درگاهی را ثبت و هیچ پرداختی را شبیه‌سازی نمی‌کند. فقط بخش‌های مشترک و
 * امنیتی (کلید سفارش، قفل هم‌زمانی، بررسی مبلغ، جلوگیری از تکرار تراکنش، ثبت رویداد بدون داده حساس)
 * را فراهم می‌کند. ارتباط واقعی با بانک باید در یک زیرکلاس و فقط بر اساس مستندات رسمی
 * همان درگاه (مثلاً سامان) پیاده شود. راهنما: docs/05-payment-gateway.md
 *
 * نمونه ثبت زیرکلاس (پس از پیاده‌سازی کامل):
 *   add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
 *       $gateways[] = \AraBook\Core\Payments\Saman_Gateway::class;
 *       return $gateways;
 *   } );
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Redirect_Gateway.
 */
abstract class Redirect_Gateway extends \WC_Payment_Gateway {

	/**
	 * درخواست توکن/شناسه پرداخت از بانک (ارتباط سرور به سرور).
	 *
	 * باید یکی از این دو را برگرداند:
	 *   array( 'redirect' => 'https://…' )                                  — هدایت با GET
	 *   array( 'form' => array( 'action' => 'https://…', 'fields' => array() ) ) — هدایت با فرم POST
	 * یا WP_Error در صورت خطا. هر شناسه‌ای که برای تأیید لازم است را با $order->update_meta_data ذخیره کنید.
	 *
	 * @param \WC_Order $order        سفارش.
	 * @param int       $amount_rials مبلغ به ریال.
	 * @param string    $callback_url نشانی بازگشت امن.
	 * @return array|\WP_Error
	 */
	abstract protected function request_payment( $order, $amount_rials, $callback_url );

	/**
	 * تأیید پرداخت پس از بازگشت از بانک (حتماً با فراخوانی سرویس تأیید بانک، نه فقط پارامترهای بازگشتی).
	 *
	 * باید آرایه‌ای با این کلیدها برگرداند:
	 *   success        bool    موفق بودن قطعی تراکنش پس از Verify
	 *   transaction_id string  شماره مرجع/پیگیری یکتای بانک
	 *   amount_rials   int     مبلغی که بانک تأیید کرده
	 *   message        string  پیام قابل نمایش (بدون داده حساس)
	 *
	 * @param \WC_Order $order   سفارش.
	 * @param array     $request داده‌های بازگشتی (GET/POST) پاک‌سازی‌نشده؛ خودتان اعتبارسنجی کنید.
	 * @return array
	 */
	abstract protected function verify_payment( $order, $request );

	/**
	 * فیلدهای تنظیمات اختصاصی درگاه (شناسه پذیرنده و …).
	 * رمزها و کلیدها در تنظیمات ووکامرس (پایگاه داده) ذخیره می‌شوند، هرگز در کد یا مخزن.
	 *
	 * @return array
	 */
	abstract protected function gateway_fields();

	/**
	 * راه‌اندازی مشترک؛ زیرکلاس پیش از فراخوانی parent::__construct باید $this->id و
	 * $this->method_title را مقدار دهد.
	 */
	public function __construct() {
		$this->has_fields = false;
		$this->supports   = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_' . $this->id, array( $this, 'handle_callback' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
	}

	/**
	 * فیلدهای تنظیمات.
	 */
	public function init_form_fields() {
		$this->form_fields = array_merge(
			array(
				'enabled'     => array(
					'title'   => __( 'فعال‌سازی', 'arabook-core' ),
					'type'    => 'checkbox',
					'label'   => __( 'فعال کردن این درگاه', 'arabook-core' ),
					'default' => 'no',
				),
				'title'       => array(
					'title'   => __( 'عنوان', 'arabook-core' ),
					'type'    => 'text',
					'default' => $this->method_title,
				),
				'description' => array(
					'title'   => __( 'توضیحات', 'arabook-core' ),
					'type'    => 'textarea',
					'default' => __( 'پرداخت امن از طریق درگاه بانکی شتاب.', 'arabook-core' ),
				),
				'debug'       => array(
					'title'       => __( 'ثبت رویداد', 'arabook-core' ),
					'type'        => 'checkbox',
					'label'       => __( 'ثبت رویدادها در «ووکامرس ← وضعیت ← گزارش‌ها» (بدون اطلاعات کارت)', 'arabook-core' ),
					'default'     => 'no',
				),
			),
			$this->gateway_fields()
		);
	}

	/**
	 * درگاه فقط برای ارز ریال/تومان در دسترس است.
	 *
	 * @return bool
	 */
	public function is_available() {
		return parent::is_available() && in_array( get_woocommerce_currency(), array( 'IRR', 'IRT' ), true );
	}

	/**
	 * تبدیل مبلغ سفارش به ریال (عدد صحیح).
	 *
	 * @param \WC_Order $order سفارش.
	 * @return int
	 */
	protected function amount_in_rials( $order ) {
		$total = (float) $order->get_total();
		if ( 'IRT' === $order->get_currency() ) {
			$total *= 10;
		}
		return (int) round( $total );
	}

	/**
	 * نشانی بازگشت امن (شامل کلید سفارش برای جلوگیری از دست‌کاری شناسه).
	 *
	 * @param \WC_Order $order سفارش.
	 * @return string
	 */
	protected function callback_url( $order ) {
		return add_query_arg(
			array(
				'order_id' => $order->get_id(),
				'key'      => $order->get_order_key(),
			),
			WC()->api_request_url( $this->id )
		);
	}

	/**
	 * ثبت رویداد بدون داده حساس.
	 *
	 * @param string $message پیام.
	 * @param string $level   سطح.
	 */
	protected function log( $message, $level = 'info' ) {
		if ( 'yes' !== $this->get_option( 'debug' ) && 'error' !== $level ) {
			return;
		}
		wc_get_logger()->log( $level, $message, array( 'source' => $this->id ) );
	}

	/**
	 * شروع پرداخت.
	 *
	 * @param int $order_id شناسه سفارش.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wc_add_notice( __( 'سفارش پیدا نشد.', 'arabook-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$result = $this->request_payment( $order, $this->amount_in_rials( $order ), $this->callback_url( $order ) );
		if ( is_wp_error( $result ) ) {
			$this->log( sprintf( 'Order %d: payment request failed (%s).', $order->get_id(), $result->get_error_code() ), 'error' );
			wc_add_notice( __( 'اتصال به درگاه بانک برقرار نشد. لطفاً دوباره تلاش کنید یا روش پرداخت دیگری انتخاب کنید.', 'arabook-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$order->add_order_note( __( 'مشتری به درگاه بانک هدایت شد.', 'arabook-core' ) );
		if ( ! empty( $result['form'] ) && is_array( $result['form'] ) ) {
			$order->update_meta_data( '_arabook_gateway_form', $result['form'] );
			$order->save();
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}
		$order->save();

		if ( empty( $result['redirect'] ) || 'https' !== wp_parse_url( $result['redirect'], PHP_URL_SCHEME ) ) {
			wc_add_notice( __( 'پاسخ درگاه نامعتبر بود.', 'arabook-core' ), 'error' );
			return array( 'result' => 'failure' );
		}
		return array(
			'result'   => 'success',
			'redirect' => $result['redirect'],
		);
	}

	/**
	 * صفحه انتقال با فرم POST (برای درگاه‌هایی که توکن را با POST می‌گیرند).
	 *
	 * @param int $order_id شناسه سفارش.
	 */
	public function receipt_page( $order_id ) {
		$order = wc_get_order( $order_id );
		$form  = $order ? $order->get_meta( '_arabook_gateway_form' ) : array();
		if ( ! is_array( $form ) || empty( $form['action'] ) || 'https' !== wp_parse_url( $form['action'], PHP_URL_SCHEME ) ) {
			echo '<p>' . esc_html__( 'اطلاعات انتقال به بانک در دسترس نیست. لطفاً دوباره از صفحه سفارش اقدام کنید.', 'arabook-core' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'در حال انتقال به درگاه بانک… اگر منتقل نشدید، دکمه زیر را بزنید.', 'arabook-core' ) . '</p>';
		echo '<form id="arabook-gateway-form" method="post" action="' . esc_url( $form['action'] ) . '">';
		foreach ( (array) ( $form['fields'] ?? array() ) as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '<button type="submit" class="button alt">' . esc_html__( 'انتقال به بانک', 'arabook-core' ) . '</button></form>';
		wp_print_inline_script_tag( 'document.getElementById("arabook-gateway-form").submit();' );
	}

	/**
	 * بازگشت از بانک: بررسی سفارش، قفل، تأیید و ثبت نتیجه.
	 */
	public function handle_callback() {
		// phpcs:disable WordPress.Security.NonceVerification -- بازگشت از بانک nonce ندارد؛ کلید سفارش و Verify بانک جایگزین آن است.
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$request  = wp_unslash( array_merge( $_GET, $_POST ) );
		// phpcs:enable

		$order = $order_id ? wc_get_order( $order_id ) : false;
		if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) || $order->get_payment_method() !== $this->id ) {
			$this->log( sprintf( 'Callback rejected for order %d: invalid order/key/method.', $order_id ), 'error' );
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}

		// سفارشی که قبلاً پرداخت شده دوباره پردازش نمی‌شود.
		if ( $order->is_paid() ) {
			wp_safe_redirect( $this->get_return_url( $order ) );
			exit;
		}

		// قفل هم‌زمانی: add_option فقط یک بار موفق می‌شود (نام گزینه یکتاست).
		$lock = 'arabook_pay_lock_' . $order->get_id();
		if ( ! add_option( $lock, time(), '', false ) ) {
			$locked_at = (int) get_option( $lock );
			if ( $locked_at && time() - $locked_at < 60 ) {
				wp_safe_redirect( $order->get_view_order_url() );
				exit;
			}
			update_option( $lock, time(), false );
		}

		try {
			$result   = $this->verify_payment( $order, is_array( $request ) ? $request : array() );
			$success  = ! empty( $result['success'] );
			$trans_id = isset( $result['transaction_id'] ) ? sanitize_text_field( (string) $result['transaction_id'] ) : '';
			$amount   = isset( $result['amount_rials'] ) ? (int) $result['amount_rials'] : 0;
			$expected = $this->amount_in_rials( $order );

			if ( $success && $amount !== $expected ) {
				$success = false;
				$this->log( sprintf( 'Order %d: amount mismatch (expected %d, got %d).', $order->get_id(), $expected, $amount ), 'error' );
				$order->add_order_note( __( 'مبلغ تأییدشده بانک با مبلغ سفارش یکسان نبود؛ پرداخت پذیرفته نشد. بازبینی دستی و در صورت نیاز برگشت وجه از پنل بانک لازم است.', 'arabook-core' ) );
			}

			if ( $success && '' !== $trans_id ) {
				$dupes = wc_get_orders(
					array(
						'transaction_id' => $trans_id,
						'exclude'        => array( $order->get_id() ),
						'limit'          => 1,
						'return'         => 'ids',
					)
				);
				if ( $dupes ) {
					$success = false;
					$this->log( sprintf( 'Order %d: transaction id reused.', $order->get_id() ), 'error' );
				}
			}

			if ( $success && '' !== $trans_id ) {
				/* translators: %s: شماره مرجع بانک */
				$order->add_order_note( sprintf( __( 'پرداخت تأیید شد. شماره مرجع: %s', 'arabook-core' ), $trans_id ) );
				$order->payment_complete( $trans_id );
				WC()->cart && WC()->cart->empty_cart();
				$this->log( sprintf( 'Order %d: payment completed.', $order->get_id() ) );
				$redirect = $this->get_return_url( $order );
			} else {
				$message = ! empty( $result['message'] ) ? sanitize_text_field( $result['message'] ) : __( 'پرداخت ناموفق بود یا لغو شد.', 'arabook-core' );
				if ( ! $order->has_status( 'failed' ) ) {
					$order->update_status( 'failed', $message );
				}
				wc_add_notice( $message . ' ' . __( 'اگر مبلغی از حساب شما کسر شده، معمولاً طبق رویه بانک به‌طور خودکار به حسابتان بازمی‌گردد؛ در غیر این صورت با پشتیبانی تماس بگیرید.', 'arabook-core' ), 'error' );
				$redirect = $order->get_checkout_payment_url();
			}
		} finally {
			delete_option( $lock );
		}

		wp_safe_redirect( $redirect );
		exit;
	}
}
