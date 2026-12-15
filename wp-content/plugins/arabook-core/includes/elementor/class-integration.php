<?php
/**
 * یکپارچگی با المنتور: دسته «آرابوک»، ابزارک‌ها و فونت محلی.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Elementor;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Integration.
 */
class Integration {

	/**
	 * ابزارک‌ها.
	 *
	 * @var string[]
	 */
	private $widgets = array(
		Widgets\Banners::class,
		Widgets\Products::class,
		Widgets\Categories::class,
		Widgets\Store_Info::class,
		Widgets\Social::class,
		Widgets\Enamad::class,
	);

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( $this, 'fonts' ) );
	}

	/**
	 * دسته ابزارک‌ها.
	 *
	 * @param \Elementor\Elements_Manager $manager مدیر.
	 */
	public function register_category( $manager ) {
		$manager->add_category(
			'arabook',
			array(
				'title' => __( 'آرابوک', 'arabook-core' ),
				'icon'  => 'eicon-book',
			)
		);
	}

	/**
	 * ثبت ابزارک‌ها.
	 *
	 * @param \Elementor\Widgets_Manager $manager مدیر.
	 */
	public function register_widgets( $manager ) {
		require_once __DIR__ . '/widgets/class-base.php';
		foreach ( $this->widgets as $class ) {
			$manager->register( new $class() );
		}
	}

	/**
	 * معرفی Vazirmatn به‌عنوان فونت سیستمی تا المنتور آن را از Google Fonts بارگذاری نکند
	 * (فونت به‌صورت محلی توسط قالب آرابوک بارگذاری می‌شود).
	 *
	 * @param array $fonts فونت‌ها.
	 * @return array
	 */
	public function fonts( $fonts ) {
		$fonts['Vazirmatn'] = 'system';
		return $fonts;
	}
}
