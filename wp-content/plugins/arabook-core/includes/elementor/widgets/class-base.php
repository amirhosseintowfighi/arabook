<?php
/**
 * پایه مشترک ابزارک‌های المنتور آرابوک.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Base.
 */
abstract class Base extends Widget_Base {

	/**
	 * دسته.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'arabook' );
	}

	/**
	 * کلیدواژه‌ها.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'arabook', 'آرابوک', 'book', 'کتاب' );
	}

	/**
	 * خروجی وابسته به داده زنده است؛ المنتور آن را کش نکند.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * DOM سبک‌تر.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * کنترل‌های مشترک عنوان بخش.
	 *
	 * @param string $default_title عنوان پیش‌فرض.
	 * @param bool   $with_more     همراه پیوند «مشاهده همه».
	 */
	protected function add_heading_controls( $default_title, $with_more = true ) {
		$this->add_control(
			'title',
			array(
				'label'   => __( 'عنوان بخش', 'arabook-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => $default_title,
			)
		);
		$this->add_control(
			'heading_tag',
			array(
				'label'       => __( 'سطح عنوان', 'arabook-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'h2',
				'options'     => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
				),
				'description' => __( 'برای ساختار صحیح سئو و دسترس‌پذیری، بخش‌های اصلی صفحه H2 باشند.', 'arabook-core' ),
			)
		);
		if ( $with_more ) {
			$this->add_control(
				'more_text',
				array(
					'label'   => __( 'متن پیوند «مشاهده همه»', 'arabook-core' ),
					'type'    => Controls_Manager::TEXT,
					'default' => __( 'مشاهده همه', 'arabook-core' ),
				)
			);
			$this->add_control(
				'more_url',
				array(
					'label'       => __( 'نشانی پیوند «مشاهده همه»', 'arabook-core' ),
					'type'        => Controls_Manager::URL,
					'options'     => false,
					'dynamic'     => array( 'active' => true ),
					'description' => __( 'خالی بماند، پیوند نمایش داده نمی‌شود.', 'arabook-core' ),
				)
			);
		}
	}

	/**
	 * نشانی از کنترل URL.
	 *
	 * @param mixed $value مقدار کنترل.
	 * @return string
	 */
	protected function url_value( $value ) {
		return is_array( $value ) && ! empty( $value['url'] ) ? (string) $value['url'] : '';
	}
}
