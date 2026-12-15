<?php
/**
 * ابزارک المنتور: اطلاعات تماس و نشانی فروشگاه (از تنظیمات آرابوک).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Shortcodes;
use AraBook\Core\Store_Info as Store;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Store_Info.
 */
class Store_Info extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-store-info';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: اطلاعات تماس', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-map-pin';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_info', array( 'label' => __( 'اطلاعات تماس', 'arabook-core' ) ) );
		$this->add_control(
			'notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'مقادیر از «پیشخوان ← آرابوک ← تنظیمات» خوانده می‌شوند تا در همه صفحه‌ها یکسان باشند.', 'arabook-core' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_heading_controls( __( 'تماس با آرابوک', 'arabook-core' ), false );
		$this->add_control(
			'fields',
			array(
				'label'    => __( 'موارد نمایش', 'arabook-core' ),
				'type'     => Controls_Manager::SELECT2,
				'multiple' => true,
				'default'  => array( 'phone', 'mobile', 'email', 'address', 'hours' ),
				'options'  => array(
					'phone'   => __( 'تلفن ثابت', 'arabook-core' ),
					'mobile'  => __( 'تلفن همراه', 'arabook-core' ),
					'email'   => __( 'ایمیل', 'arabook-core' ),
					'address' => __( 'نشانی', 'arabook-core' ),
					'hours'   => __( 'ساعات پاسخ‌گویی', 'arabook-core' ),
				),
			)
		);
		$this->add_control(
			'show_icons',
			array(
				'label'        => __( 'نمایش آیکون', 'arabook-core' ),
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
		$s     = $this->get_settings_for_display();
		$title = $s['title'] ?? '';
		echo '<div class="arabook-widget-store-info">';
		echo Shortcodes::section_header( $title, '', '', $s['heading_tag'] ?? 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Store::render_contact( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'fields'     => (array) ( $s['fields'] ?? array() ),
				'show_icons' => 'yes' === ( $s['show_icons'] ?? 'yes' ),
			)
		);
		echo '</div>';
	}
}
