<?php
/**
 * ابزارک المنتور: کارت‌های دسته‌بندی محصولات.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Shortcodes;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Categories.
 */
class Categories extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-categories';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: دسته‌بندی‌ها', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$options = array();
		$terms   = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->term_id ] = $term->name;
			}
		}

		$this->start_controls_section( 'section_cats', array( 'label' => __( 'دسته‌بندی‌ها', 'arabook-core' ) ) );
		$this->add_heading_controls( __( 'دسته‌بندی‌های اصلی', 'arabook-core' ) );
		$this->add_control(
			'ids',
			array(
				'label'       => __( 'دسته‌های منتخب', 'arabook-core' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $options,
				'separator'   => 'before',
				'description' => __( 'خالی بماند، دسته‌های سطح اول به ترتیب تعریف‌شده در ووکامرس نمایش داده می‌شوند. تصویر هر دسته از «محصولات ← دسته‌بندی‌ها» تنظیم می‌شود.', 'arabook-core' ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'حداکثر تعداد', 'arabook-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
				'min'     => 1,
				'max'     => 24,
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'پنهان کردن دسته‌های خالی', 'arabook-core' ),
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
		$s = $this->get_settings_for_display();
		echo Shortcodes::render_categories( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- خروجی escape شده.
			array(
				'ids'         => (array) ( $s['ids'] ?? array() ),
				'limit'       => $s['limit'] ?? 6,
				'title'       => $s['title'] ?? '',
				'heading_tag' => $s['heading_tag'] ?? 'h2',
				'hide_empty'  => 'yes' === ( $s['hide_empty'] ?? 'yes' ),
				'more_text'   => $s['more_text'] ?? '',
				'more_url'    => $this->url_value( $s['more_url'] ?? array() ),
			)
		);
	}
}
