<?php
/**
 * کنترل فروش و تحویل کتاب صوتی.
 *
 * قواعد:
 * 1. شیوه تحویل «غیرفعال» ← هیچ کتاب صوتی‌ای قابل خرید نیست.
 * 2. بدون تأیید «حق انتشار» در خود محصول ← محصول قابل خرید نیست و دانلودی فعال نمی‌شود.
 * 3. «فایل دانلودی امن ووکامرس» ← محصول باید دانلودی باشد و دست‌کم یک فایل داشته باشد.
 *    تحویل، مجوز دانلود، محدودیت تعداد/زمان و پوشه محافظت‌شده کاملاً با سازوکار استاندارد ووکامرس انجام می‌شود.
 * 4. «تحویل دستی» ← محصول قابل خرید است و متن راهنما در صفحه محصول، صفحه سفارش و ایمیل نمایش داده می‌شود.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Audio_Delivery.
 */
class Audio_Delivery {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_is_purchasable', array( $this, 'is_purchasable' ), 10, 2 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'enforce_on_save' ), 30 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'product_notice' ), 31 );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email_note' ), 15, 4 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'order_note' ) );
	}

	/**
	 * آیا کتاب صوتی قابل فروش است؟
	 *
	 * @param \WC_Product $product محصول.
	 * @return bool
	 */
	public static function audio_can_be_sold( $product ) {
		$mode = arabook_get_option( 'audio_delivery' );
		if ( 'disabled' === $mode ) {
			return false;
		}
		if ( 'yes' !== $product->get_meta( '_arabook_rights_confirmed' ) ) {
			return false;
		}
		if ( 'wc_downloads' === $mode ) {
			return $product->is_downloadable() && count( $product->get_downloads() ) > 0;
		}
		return 'manual' === $mode;
	}

	/**
	 * فیلتر قابل خرید بودن.
	 *
	 * @param bool        $purchasable وضعیت.
	 * @param \WC_Product $product     محصول.
	 * @return bool
	 */
	public function is_purchasable( $purchasable, $product ) {
		if ( ! $purchasable || ! arabook_is_audiobook( $product ) ) {
			return $purchasable;
		}
		return self::audio_can_be_sold( $product );
	}

	/**
	 * اعمال قواعد تحویل هنگام ذخیره محصول.
	 *
	 * @param \WC_Product $product محصول.
	 */
	public function enforce_on_save( $product ) {
		if ( ! arabook_is_audiobook( $product->get_id() ) ) {
			return;
		}
		$mode   = arabook_get_option( 'audio_delivery' );
		$rights = 'yes' === $product->get_meta( '_arabook_rights_confirmed' );

		if ( $product->is_downloadable() && ( 'wc_downloads' !== $mode || ! $rights ) ) {
			$product->set_downloadable( false );
			\WC_Admin_Meta_Boxes::add_error(
				$rights
					? __( 'گزینه «دانلودی» غیرفعال شد، چون شیوه تحویل کتاب صوتی در تنظیمات آرابوک «فایل دانلودی امن ووکامرس» نیست. فایل‌ها حذف نشده‌اند.', 'arabook-core' )
					: __( 'گزینه «دانلودی» غیرفعال شد، چون حق انتشار این کتاب صوتی تأیید نشده است. فایل‌ها حذف نشده‌اند.', 'arabook-core' )
			);
		}

		if ( 'disabled' === $mode ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'یادآوری: شیوه تحویل کتاب صوتی «غیرفعال» است؛ این محصول نمایش داده می‌شود اما قابل خرید نیست.', 'arabook-core' ) );
		} elseif ( ! $rights ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'این کتاب صوتی تا تأیید «حق انتشار» در تب «اطلاعات کتاب» قابل خرید نیست.', 'arabook-core' ) );
		} elseif ( 'wc_downloads' === $mode && ( ! $product->is_downloadable() || ! $product->get_downloads() ) ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'برای فروش این کتاب صوتی، گزینه «دانلودی» را فعال و دست‌کم یک فایل دانلودی اضافه کنید.', 'arabook-core' ) );
		}
	}

	/**
	 * پیام در صفحه محصول (به‌جای دکمه خرید یا کنار آن).
	 */
	public function product_notice() {
		global $product;
		if ( ! $product instanceof \WC_Product || ! arabook_is_audiobook( $product ) ) {
			return;
		}
		if ( ! self::audio_can_be_sold( $product ) ) {
			$note = arabook_get_option( 'audio_unavailable_note' );
			if ( $note ) {
				echo '<p class="arabook-notice arabook-notice--info" role="status">' . esc_html( $note ) . '</p>';
			}
			return;
		}
		if ( 'manual' === arabook_get_option( 'audio_delivery' ) ) {
			$note = arabook_get_option( 'audio_manual_note' );
			if ( $note ) {
				echo '<p class="arabook-notice arabook-notice--info"><strong>' . esc_html__( 'شیوه تحویل:', 'arabook-core' ) . '</strong> ' . esc_html( $note ) . '</p>';
			}
		}
	}

	/**
	 * آیا سفارش شامل کتاب صوتی است؟
	 *
	 * @param \WC_Order $order سفارش.
	 * @return bool
	 */
	private function order_has_audio( $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof \WC_Order_Item_Product && arabook_is_audiobook( $item->get_product_id() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * متن تحویل دستی در ایمیل سفارش.
	 *
	 * @param \WC_Order $order         سفارش.
	 * @param bool      $sent_to_admin برای مدیر؟
	 * @param bool      $plain_text    متن ساده؟
	 * @param \WC_Email $email         ایمیل.
	 */
	public function email_note( $order, $sent_to_admin, $plain_text, $email = null ) {
		if ( $sent_to_admin || ! $order instanceof \WC_Order || 'manual' !== arabook_get_option( 'audio_delivery' ) ) {
			return;
		}
		$note = arabook_get_option( 'audio_manual_note' );
		if ( ! $note || ! $this->order_has_audio( $order ) ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html__( 'تحویل کتاب صوتی:', 'arabook-core' ) . ' ' . esc_html( $note ) . "\n";
			return;
		}
		echo '<p style="margin:0 0 16px"><strong>' . esc_html__( 'تحویل کتاب صوتی:', 'arabook-core' ) . '</strong> ' . esc_html( $note ) . '</p>';
	}

	/**
	 * متن تحویل دستی در صفحه جزئیات سفارش.
	 *
	 * @param \WC_Order $order سفارش.
	 */
	public function order_note( $order ) {
		if ( ! $order instanceof \WC_Order || 'manual' !== arabook_get_option( 'audio_delivery' ) ) {
			return;
		}
		$note = arabook_get_option( 'audio_manual_note' );
		if ( $note && $this->order_has_audio( $order ) ) {
			echo '<p class="arabook-notice arabook-notice--info"><strong>' . esc_html__( 'تحویل کتاب صوتی:', 'arabook-core' ) . '</strong> ' . esc_html( $note ) . '</p>';
		}
	}

	/**
	 * پیوندهای دانلود کاربر جاری برای یک محصول (download_id => url).
	 *
	 * پیوندها را خود ووکامرس می‌سازد و هنگام دانلود، مالکیت، انقضا و تعداد مجاز را بررسی می‌کند.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array<string,string>
	 */
	public static function customer_download_links( $product_id ) {
		if ( ! is_user_logged_in() || 'wc_downloads' !== arabook_get_option( 'audio_delivery' ) ) {
			return array();
		}
		$links = array();
		foreach ( wc_get_customer_available_downloads( get_current_user_id() ) as $download ) {
			if ( (int) $download['product_id'] === (int) $product_id && ! empty( $download['download_id'] ) ) {
				$links[ $download['download_id'] ] = $download['download_url'];
			}
		}
		return $links;
	}
}
