<?php
/**
 * آیکون‌های SVG درون‌خطی قالب.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * دریافت آیکون SVG.
 *
 * @param string $name نام آیکون.
 * @param int    $size اندازه.
 * @return string
 */
function arabook_icon( $name, $size = 22 ) {
	$paths = array(
		'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4.2-4.2"/>',
		'cart'       => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20.5" r="1.2"/><circle cx="17" cy="20.5" r="1.2"/>',
		'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'menu'       => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'      => '<path d="M6 6l12 12M18 6 6 18"/>',
		'chevron'    => '<path d="m6 9 6 6 6-6"/>',
		'arrow'      => '<path d="M15 6 9 12l6 6"/>',
		'filter'     => '<path d="M4 6h16M7 12h10M10 18h4"/>',
		'headphones' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="5" height="7" rx="2"/><rect x="16" y="14" width="5" height="7" rx="2"/>',
		'book'       => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M4 19a2 2 0 0 1 2-2h13"/>',
		'sparkle'    => '<path d="M12 3c.6 4.2 2.8 6.4 7 7-4.2.6-6.4 2.8-7 7-.6-4.2-2.8-6.4-7-7 4.2-.6 6.4-2.8 7-7Z"/>',
		'home'       => '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="ab-icon ab-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		absint( $size ),
		$paths[ $name ]
	);
}

/**
 * تصویرسازی وکتور برند: کتاب باز و صورت فلکی (برای حالت‌های خالی و خطا).
 *
 * @param string $class کلاس.
 * @return string
 */
function arabook_illustration( $class = '' ) {
	return '<svg class="ab-illustration ' . esc_attr( $class ) . '" viewBox="0 0 240 180" width="240" height="180" aria-hidden="true" focusable="false">'
		. '<g fill="none" stroke="#D6B88C" stroke-width="1.6" stroke-linecap="round">'
		. '<path d="M120 22 96 62l26 18 20-26 30 22"/><path d="M122 80l14 24"/>'
		. '</g>'
		. '<g fill="#C9A46A">'
		. '<path d="M120 14l2.4 6 6 2.4-6 2.4-2.4 6-2.4-6-6-2.4 6-2.4z"/>'
		. '<circle cx="96" cy="62" r="3"/><circle cx="122" cy="80" r="3"/><circle cx="142" cy="54" r="2.6"/><circle cx="172" cy="76" r="3.4"/><circle cx="136" cy="104" r="2.6"/>'
		. '<circle cx="70" cy="40" r="1.6"/><circle cx="190" cy="36" r="1.6"/><circle cx="60" cy="88" r="1.4"/><circle cx="196" cy="100" r="1.4"/>'
		. '</g>'
		. '<path d="M30 140c30-14 60-14 90 2 30-16 60-16 90-2v12c-30-12-60-12-90 4-30-16-60-16-90-4z" fill="#526653"/>'
		. '<path d="M38 134c27-12 54-11 82 3V150c-28-14-55-15-82-3z" fill="#E9E0D0"/>'
		. '<path d="M202 134c-27-12-54-11-82 3V150c28-14 55-15 82-3z" fill="#F3EDE2"/>'
		. '<path d="M46 128c25-10 50-9 74 3M194 128c-25-10-50-9-74 3" stroke="#D9A07F" stroke-width="3" fill="none" stroke-linecap="round"/>'
		. '</svg>';
}
