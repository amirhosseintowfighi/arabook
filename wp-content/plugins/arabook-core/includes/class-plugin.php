<?php
/**
 * راه‌انداز اصلی افزونه.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Plugin.
 */
final class Plugin {

	/**
	 * نمونه یکتا.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * دریافت نمونه یکتا و راه‌اندازی.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * راه‌اندازی ماژول‌ها.
	 */
	private function boot() {
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );

		// طبقه‌بندی‌ها حتی بدون ووکامرس ثبت می‌شوند تا داده‌ها در دسترس بمانند.
		( new Taxonomies() )->register_hooks();
		( new Admin\Settings() )->register_hooks();
		( new Security() )->register_hooks();
		( new Store_Info() )->register_hooks();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		( new Admin\Product_Data() )->register_hooks();
		( new Product_Display() )->register_hooks();
		( new Audio_Delivery() )->register_hooks();
		( new Structured_Data() )->register_hooks();
		( new Seo() )->register_hooks();
		( new Checkout() )->register_hooks();
		( new Shortcodes() )->register_hooks();
		( new Formatting() )->register_hooks();
		( new Importer() )->register_hooks();
		( new Search() )->register_hooks();
		( new Admin\Setup() )->register_hooks();
		( new Elementor\Integration() )->register_hooks();
		( new Otp_Login() )->register_hooks();
		( new Google_Login() )->register_hooks();

		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateways' ) );

		add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front' ) );

		/**
		 * پس از بارگذاری کامل افزونه آرابوک.
		 */
		do_action( 'arabook_core_loaded' );
	}

	/**
	 * ثبت درگاه‌های پرداخت.
	 *
	 * @param array $gateways درگاه‌ها.
	 * @return array
	 */
	public function register_gateways( $gateways ) {
		$gateways[] = Payments\Zarinpal_Gateway::class;
		return $gateways;
	}

	/**
	 * بارگذاری فایل ترجمه.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'arabook-core', false, dirname( plugin_basename( ARABOOK_CORE_FILE ) ) . '/languages' );
	}

	/**
	 * ثبت ابزارک‌های کلاسیک.
	 */
	public function register_widgets() {
		register_widget( Filter_Widget::class );
	}

	/**
	 * استایل حداقلی افزونه (برای وقتی که قالب آرابوک فعال نیست).
	 */
	public function enqueue_front() {
		if ( current_theme_supports( 'arabook-core-styles' ) ) {
			return; // قالب آرابوک خودش استایل کامل را فراهم می‌کند.
		}
		wp_enqueue_style( 'arabook-core', ARABOOK_CORE_URL . 'assets/css/front.css', array(), ARABOOK_CORE_VERSION );
	}

	/**
	 * پیام نبود ووکامرس.
	 */
	public function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'افزونه «آرابوک — هسته فروشگاه» برای کار به ووکامرس نیاز دارد. لطفاً ووکامرس را نصب و فعال کنید.', 'arabook-core' ) . '</p></div>';
	}

	/**
	 * فعال‌سازی: ثبت طبقه‌بندی‌ها، ساخت اصطلاحات پایه و به‌روزرسانی پیوندهای یکتا.
	 */
	public static function activate() {
		require_once ARABOOK_CORE_DIR . 'includes/functions.php';
		$taxonomies = new Taxonomies();
		$taxonomies->register();
		$taxonomies->ensure_format_terms();

		if ( false === get_option( 'arabook_settings', false ) ) {
			add_option( 'arabook_settings', arabook_default_settings() );
		}
		update_option( 'arabook_core_version', ARABOOK_CORE_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * غیرفعال‌سازی: فقط پیوندهای یکتا بازسازی می‌شوند؛ هیچ داده‌ای حذف نمی‌شود.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
