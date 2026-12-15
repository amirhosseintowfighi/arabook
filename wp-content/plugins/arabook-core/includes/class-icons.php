<?php
/**
 * آیکون‌های SVG درون‌خطی (بدون فونت آیکون و درخواست اضافه).
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Icons.
 */
class Icons {

	/**
	 * مسیرهای SVG (24×24، خطی).
	 *
	 * @var array<string,string>
	 */
	private static $paths = array(
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
		'telegram'  => '<path d="M21 4 3 11l6 2 2 6 3-4 5 4 2-15Z"/><path d="m9 13 9-6-7 8"/>',
		'phone'     => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
		'mobile'    => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'pin'       => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'map'       => '<path d="m9 4-6 2v14l6-2 6 2 6-2V4l-6 2-6-2Z"/><path d="M9 4v14M15 6v14"/>',
		'headphones' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="5" height="7" rx="2"/><rect x="16" y="14" width="5" height="7" rx="2"/>',
		'book'      => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M4 19a2 2 0 0 1 2-2h13"/>',
		'arrow'     => '<path d="M15 6 9 12l6 6"/>',
	);

	/**
	 * دریافت SVG.
	 *
	 * @param string $name  نام.
	 * @param int    $size  اندازه.
	 * @return string
	 */
	public static function get( $name, $size = 20 ) {
		if ( ! isset( self::$paths[ $name ] ) ) {
			return '';
		}
		return sprintf(
			'<svg class="arabook-icon arabook-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $name ),
			absint( $size ),
			self::$paths[ $name ]
		);
	}
}
