<?php
/**
 * Plugin Name:       آرابوک — هسته فروشگاه (AraBook Core)
 * Plugin URI:        https://github.com/amirhosseintowfighi/arabook
 * Description:       نوع‌داده‌ها، فیلدهای کتاب و کتاب صوتی، تنظیمات فروشگاه، ابزارک‌های المنتور و یکپارچگی ووکامرس برای فروشگاه آرابوک. داده‌ها با تغییر قالب حفظ می‌شوند.
 * Version:           1.2.1
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Virgule Studio
 * Author URI:        https://virgule.studio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       arabook-core
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   11.4
 *
 * @package AraBook\Core
 */

defined( 'ABSPATH' ) || exit;

define( 'ARABOOK_CORE_VERSION', '1.2.1' );
define( 'ARABOOK_CORE_FILE', __FILE__ );
define( 'ARABOOK_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARABOOK_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader ساده برای کلاس‌های فضای‌نام AraBook\Core.
 *
 * AraBook\Core\Product_Data         => includes/class-product-data.php
 * AraBook\Core\Admin\Settings       => includes/admin/class-settings.php
 * AraBook\Core\Elementor\Widgets\X  => includes/elementor/widgets/class-x.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'AraBook\\Core\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$dir      = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file     = ARABOOK_CORE_DIR . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

require_once ARABOOK_CORE_DIR . 'includes/functions.php';

// اعلام سازگاری با جداول سفارش HPOS ووکامرس.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ARABOOK_CORE_FILE, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'AraBook\\Core\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AraBook\\Core\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'AraBook\\Core\\Plugin', 'instance' ), 20 );
