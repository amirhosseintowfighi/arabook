<?php
/**
 * ابزارک المنتور: نشان اعتماد الکترونیکی (اینماد).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Store_Info as Store;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Enamad.
 */
class Enamad extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-enamad';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: نشان اینماد', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lock-user';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_enamad', array( 'label' => __( 'نشان اینماد', 'arabook-core' ) ) );
		$this->add_control(
			'notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'کد رسمی نشان را پس از دریافت مجوز در «پیشخوان ← آرابوک ← تنظیمات ← اینماد» وارد کنید. تا آن زمان این ابزارک برای بازدیدکنندگان چیزی نمایش نمی‌دهد.', 'arabook-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * خروجی.
	 */
	protected function render() {
		$html = Store::render_enamad();
		if ( ! $html && current_user_can( 'manage_woocommerce' ) ) {
			$html = '<p class="arabook-admin-hint">' . esc_html__( 'جایگاه نشان اینماد — پس از دریافت مجوز تکمیل می‌شود. این پیام فقط برای مدیر دیده می‌شود.', 'arabook-core' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- پاک‌سازی‌شده.
	}
}
