<?php
/**
 * ابزارک المنتور: فهرست محصولات (تازه‌ها، تخفیف‌دار، ویژه، پرفروش، بر اساس نوع یا دسته).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor\Widgets;

use AraBook\Core\Shortcodes;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Products.
 */
class Products extends Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'arabook-products';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'آرابوک: فهرست کتاب‌ها', 'arabook-core' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * دسته‌های محصول برای انتخاب.
	 *
	 * @return array<string,string>
	 */
	private function category_options() {
		$options = array( '' => __( 'همه دسته‌ها', 'arabook-core' ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_query', array( 'label' => __( 'محصولات', 'arabook-core' ) ) );
		$this->add_heading_controls( __( 'تازه‌ترین کتاب‌ها', 'arabook-core' ) );
		$this->add_control(
			'source',
			array(
				'label'     => __( 'منبع', 'arabook-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'new',
				'separator' => 'before',
				'options'   => array(
					'new'         => __( 'تازه‌ترین‌ها', 'arabook-core' ),
					'sale'        => __( 'تخفیف‌دار', 'arabook-core' ),
					'featured'    => __( 'ویژه (ستاره‌دار در فهرست محصولات)', 'arabook-core' ),
					'bestselling' => __( 'پرفروش‌ترین‌ها', 'arabook-core' ),
					'rating'      => __( 'بیشترین امتیاز', 'arabook-core' ),
				),
			)
		);
		$this->add_control(
			'format',
			array(
				'label'   => __( 'نوع کتاب', 'arabook-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''        => __( 'همه', 'arabook-core' ),
					'printed' => __( 'فقط کتاب چاپی', 'arabook-core' ),
					'audio'   => __( 'فقط کتاب صوتی', 'arabook-core' ),
				),
			)
		);
		$this->add_control(
			'category',
			array(
				'label'   => __( 'دسته‌بندی', 'arabook-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => $this->category_options(),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'تعداد', 'arabook-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'       => __( 'ستون‌ها در دسکتاپ', 'arabook-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 4,
				'min'         => 2,
				'max'         => 6,
				'description' => __( 'در تبلت و موبایل به‌طور خودکار ۳ و ۲ ستون می‌شود.', 'arabook-core' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * خروجی.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		echo Shortcodes::render_products( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- خروجی ووکامرس و escape شده.
			array(
				'source'      => $s['source'] ?? 'new',
				'format'      => $s['format'] ?? '',
				'category'    => $s['category'] ?? '',
				'limit'       => $s['limit'] ?? 8,
				'columns'     => $s['columns'] ?? 4,
				'title'       => $s['title'] ?? '',
				'heading_tag' => $s['heading_tag'] ?? 'h2',
				'more_text'   => $s['more_text'] ?? '',
				'more_url'    => $this->url_value( $s['more_url'] ?? array() ),
			)
		);
	}
}
