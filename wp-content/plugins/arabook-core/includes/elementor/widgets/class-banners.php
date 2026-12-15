<?php
/**
 * ابزارک المنتور: بنرهای صفحه اصلی (یک یا دو بنر).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Shortcodes;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Banners.
 */
class Banners extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-banners';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: بنرها', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-slider-push';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_banners', array( 'label' => __( 'بنرها', 'arabook-core' ) ) );

		$repeater = new Repeater();
		$repeater->add_control(
			'image',
			array(
				'label'       => __( 'تصویر', 'arabook-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'image' ),
				'description' => __( 'پیشنهاد: WebP، عرض ۱۶۰۰ پیکسل برای یک بنر و ۹۰۰ پیکسل برای دو بنر کنار هم؛ حجم کمتر از ۲۰۰ کیلوبایت.', 'arabook-core' ),
			)
		);
		$repeater->add_control(
			'image_alt',
			array(
				'label'       => __( 'متن جایگزین تصویر', 'arabook-core' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'اگر تصویر فقط تزئینی است خالی بگذارید.', 'arabook-core' ),
			)
		);
		$repeater->add_control( 'eyebrow', array( 'label' => __( 'برچسب کوچک بالای عنوان', 'arabook-core' ), 'type' => Controls_Manager::TEXT ) );
		$repeater->add_control( 'title', array( 'label' => __( 'عنوان', 'arabook-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$repeater->add_control( 'text', array( 'label' => __( 'متن', 'arabook-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$repeater->add_control( 'button', array( 'label' => __( 'متن دکمه', 'arabook-core' ), 'type' => Controls_Manager::TEXT ) );
		$repeater->add_control(
			'url',
			array(
				'label'   => __( 'پیوند دکمه', 'arabook-core' ),
				'type'    => Controls_Manager::URL,
				'options' => false,
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'align',
			array(
				'label'   => __( 'جای متن', 'arabook-core' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'start',
				'options' => array(
					'start'  => array( 'title' => __( 'راست', 'arabook-core' ), 'icon' => 'eicon-h-align-right' ),
					'center' => array( 'title' => __( 'وسط', 'arabook-core' ), 'icon' => 'eicon-h-align-center' ),
					'end'    => array( 'title' => __( 'چپ', 'arabook-core' ), 'icon' => 'eicon-h-align-left' ),
				),
			)
		);

		$this->add_control(
			'banners',
			array(
				'label'       => __( 'بنرها (حداکثر ۲ مورد)', 'arabook-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'max_items'   => 2,
				'default'     => array(
					array(
						'eyebrow' => __( '[برچسب نمونه]', 'arabook-core' ),
						'title'   => __( '[عنوان بنر — جایگزین کنید]', 'arabook-core' ),
						'text'    => __( '[متن کوتاه بنر — جایگزین کنید]', 'arabook-core' ),
						'button'  => __( 'مشاهده فروشگاه', 'arabook-core' ),
					),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'چیدمان', 'arabook-core' ) ) );
		$this->add_control(
			'style',
			array(
				'label'   => __( 'سبک کادر متن', 'arabook-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'glass',
				'options' => array(
					'glass' => __( 'شیشه‌ای (Glassmorphism)', 'arabook-core' ),
					'solid' => __( 'ساده و مات', 'arabook-core' ),
				),
			)
		);
		$this->add_control(
			'height',
			array(
				'label'   => __( 'ارتفاع', 'arabook-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'md',
				'options' => array(
					'md' => __( 'متوسط', 'arabook-core' ),
					'lg' => __( 'بلند', 'arabook-core' ),
				),
			)
		);
		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'سطح عنوان بنر', 'arabook-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
				),
				'description' => __( 'اگر صفحه اصلی عنوان H1 دیگری ندارد، عنوان بنر اول را H1 کنید.', 'arabook-core' ),
			)
		);
		$this->add_control(
			'first_is_lcp',
			array(
				'label'        => __( 'بارگذاری فوری تصویر اول', 'arabook-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'برای بنر بالای صفحه روشن بماند (سرعت بهتر). برای بنرهای پایین‌تر خاموش کنید تا تنبل بارگذاری شوند.', 'arabook-core' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * خروجی.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$banners  = array();
		foreach ( array_slice( (array) ( $settings['banners'] ?? array() ), 0, 2 ) as $item ) {
			$banners[] = array(
				'image_id'  => absint( $item['image']['id'] ?? 0 ),
				'image_alt' => $item['image_alt'] ?? '',
				'eyebrow'   => $item['eyebrow'] ?? '',
				'title'     => $item['title'] ?? '',
				'text'      => $item['text'] ?? '',
				'button'    => $item['button'] ?? '',
				'url'       => $this->url_value( $item['url'] ?? array() ),
				'align'     => $item['align'] ?? 'start',
			);
		}
		echo Shortcodes::render_banners( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- خروجی escape شده.
			$banners,
			array(
				'style'        => $settings['style'] ?? 'glass',
				'height'       => $settings['height'] ?? 'md',
				'heading_tag'  => $settings['heading_tag'] ?? 'h2',
				'first_is_lcp' => 'yes' === ( $settings['first_is_lcp'] ?? 'yes' ),
			)
		);
	}
}
