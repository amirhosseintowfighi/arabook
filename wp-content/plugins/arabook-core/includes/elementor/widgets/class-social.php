<?php
/**
 * ابزارک المنتور: پیوند اینستاگرام و تلگرام (از تنظیمات آرابوک).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Store_Info as Store;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Social.
 */
class Social extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-social';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: شبکه‌های اجتماعی', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-social-icons';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_social', array( 'label' => __( 'شبکه‌های اجتماعی', 'arabook-core' ) ) );
		$this->add_control(
			'notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'پیوندها از «پیشخوان ← آرابوک ← تنظیمات ← شبکه‌های اجتماعی» خوانده می‌شوند.', 'arabook-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'نمایش نام شبکه کنار آیکون', 'arabook-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * خروجی.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = Store::render_social( array( 'show_labels' => 'yes' === ( $s['show_labels'] ?? 'yes' ) ) );
		if ( ! $html && current_user_can( 'manage_woocommerce' ) ) {
			$html = '<p class="arabook-admin-hint">' . esc_html__( 'پیوند شبکه‌های اجتماعی هنوز وارد نشده است. این پیام فقط برای مدیر دیده می‌شود.', 'arabook-core' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape شده.
	}
}
