<?php
/**
 * تنظیمات ظاهری قالب در «سفارشی‌سازی».
 *
 * فقط گزینه‌های نمایشی سربرگ و پانوشت اینجا هستند. لوگو و نماد سایت از بخش استاندارد
 * «هویت سایت»، رنگ و فونت صفحه‌های المنتوری از «تنظیمات سایت» المنتور، و اطلاعات تماس
 * از «پیشخوان ← آرابوک ← تنظیمات» مدیریت می‌شوند تا تنظیم تکراری نداشته باشیم.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * پاک‌سازی بولی.
 *
 * @param mixed $value مقدار.
 * @return bool
 */
function arabook_sanitize_bool( $value ) {
	return (bool) $value;
}

/**
 * ثبت تنظیمات.
 *
 * @param WP_Customize_Manager $wp_customize مدیر.
 */
function arabook_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'arabook_layout',
		array(
			'title'       => __( 'آرابوک: سربرگ و پانوشت', 'arabook' ),
			'description' => __( 'اطلاعات تماس، شبکه‌های اجتماعی و نشان اینماد از «پیشخوان ← آرابوک ← تنظیمات» خوانده می‌شوند.', 'arabook' ),
			'priority'    => 30,
		)
	);

	$bools = array(
		'arabook_header_sticky'       => array( __( 'سربرگ چسبان (ثابت هنگام پیمایش)', 'arabook' ), true ),
		'arabook_header_glass'        => array( __( 'سربرگ شیشه‌ای نیمه‌شفاف', 'arabook' ), true ),
		'arabook_header_search'       => array( __( 'نمایش جست‌وجو در سربرگ', 'arabook' ), true ),
		'arabook_footer_illustration' => array( __( 'نمایش تصویرسازی صورت فلکی در پانوشت', 'arabook' ), true ),
	);
	foreach ( $bools as $id => $conf ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $conf[1],
				'sanitize_callback' => 'arabook_sanitize_bool',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $conf[0],
				'section' => 'arabook_layout',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'arabook_footer_copyright',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'arabook_footer_copyright',
		array(
			'label'       => __( 'متن حق نشر', 'arabook' ),
			'description' => __( 'عبارت {year} با سال جاری جایگزین می‌شود. خالی بماند، متن پیش‌فرض نمایش داده می‌شود.', 'arabook' ),
			'section'     => 'arabook_layout',
			'type'        => 'text',
		)
	);
	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'arabook_footer_copyright',
			array(
				'selector'        => '.ab-footer__copyright',
				'render_callback' => static function () {
					return esc_html( arabook_copyright_text() );
				},
			)
		);
	}
}
add_action( 'customize_register', 'arabook_customize_register' );
