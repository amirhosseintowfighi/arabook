<?php
/**
 * توابع کمکی عمومی افزونه آرابوک.
 *
 * این توابع در قالب نیز (با بررسی function_exists) استفاده می‌شوند.
 *
 * @package AraBook\Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * مقدارهای پیش‌فرض تنظیمات فروشگاه.
 *
 * @return array<string,mixed>
 */
function arabook_default_settings() {
	return array(
		// اطلاعات فروشگاه.
		'store_phone'              => '',
		'store_mobile'             => '',
		'store_email'              => '',
		'store_address'            => '',
		'store_postcode'           => '',
		'store_hours'              => '',
		'store_map_url'            => '',
		'footer_about'             => '',
		// شبکه‌های اجتماعی.
		'instagram_url'            => '',
		'telegram_url'             => '',
		// نشان اعتماد.
		'enamad_html'              => '',
		// کتاب صوتی.
		'audio_delivery'           => 'disabled',
		'audio_manual_note'        => '',
		'audio_unavailable_note'   => 'این کتاب صوتی به‌زودی برای فروش عرضه می‌شود.',
		// عمومی.
		'persian_digits'           => 1,
		// ورود با موبایل و گوگل.
		'otp_enabled'              => 0,
		'otp_allow_register'       => 1,
		'sms_provider'             => 'smsir',
		'smsir_api_key'            => '',
		'smsir_template_id'        => '',
		'smsir_param_name'         => 'CODE',
		'kavenegar_api_key'        => '',
		'kavenegar_template'       => '',
		'google_enabled'           => 0,
		'google_client_id'         => '',
		'google_client_secret'     => '',
		'classic_cart_checkout'    => 1,
		'restrict_rest_users'      => 1,
		'delete_data_on_uninstall' => 0,
	);
}

/**
 * خواندن یک تنظیم آرابوک.
 *
 * @param string $key     کلید تنظیم.
 * @param mixed  $default مقدار جایگزین.
 * @return mixed
 */
function arabook_get_option( $key, $default = null ) {
	// get_option خودش در حافظه شیء کش می‌شود؛ بنابراین فراخوانی مکرر ارزان است.
	$saved    = get_option( 'arabook_settings', array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), arabook_default_settings() );
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

/**
 * نوع کتاب یک محصول: printed | audio | '' .
 *
 * منبع داده: طبقه‌بندی book_format با نامک‌های printed و audio.
 *
 * @param int|WC_Product|null $product محصول یا شناسه آن.
 * @return string
 */
function arabook_get_book_type( $product = null ) {
	$product_id = 0;
	if ( $product instanceof WC_Product ) {
		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	} elseif ( is_numeric( $product ) ) {
		$product_id = (int) $product;
	} else {
		$product_id = get_the_ID();
	}
	if ( ! $product_id ) {
		return '';
	}
	$terms = get_the_terms( $product_id, 'book_format' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}
	foreach ( $terms as $term ) {
		if ( in_array( $term->slug, array( 'printed', 'audio' ), true ) ) {
			return $term->slug;
		}
	}
	return '';
}

/**
 * آیا محصول کتاب صوتی است؟
 *
 * @param int|WC_Product|null $product محصول.
 * @return bool
 */
function arabook_is_audiobook( $product = null ) {
	return 'audio' === arabook_get_book_type( $product );
}

/**
 * تبدیل ارقام فارسی و عربی به لاتین (برای اعتبارسنجی ورودی).
 *
 * @param string $value رشته ورودی.
 * @return string
 */
function arabook_to_latin_digits( $value ) {
	$value = (string) $value;
	$fa    = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$ar    = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$en    = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	return str_replace( $ar, $en, str_replace( $fa, $en, $value ) );
}

/**
 * تبدیل ارقام لاتین به فارسی (فقط برای نمایش).
 *
 * @param string $value رشته.
 * @return string
 */
function arabook_to_persian_digits( $value ) {
	return str_replace(
		array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
		array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
		(string) $value
	);
}

/**
 * تبدیل ارقام فقط در متن‌های بیرون از تگ‌های HTML (ویژگی‌ها دست‌نخورده می‌مانند).
 *
 * @param string $html HTML.
 * @return string
 */
function arabook_persian_digits_in_html( $html ) {
	// تگ‌ها و موجودیت‌های HTML (مثل &#x062A;) دست‌نخورده می‌مانند.
	$parts = preg_split( '/(<[^>]*>|&#?[a-zA-Z0-9]+;)/u', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return $html;
	}
	foreach ( $parts as $i => $part ) {
		if ( '' !== $part && '<' !== $part[0] && '&' !== $part[0] ) {
			$parts[ $i ] = arabook_to_persian_digits( $part );
		}
	}
	return implode( '', $parts );
}

/**
 * نمایش عدد با ارقام فارسی در صورت فعال بودن تنظیم.
 *
 * @param string|int $value مقدار.
 * @return string
 */
function arabook_display_number( $value ) {
	return arabook_get_option( 'persian_digits' ) ? arabook_to_persian_digits( (string) $value ) : (string) $value;
}

/**
 * قالب‌بندی مدت زمان (دقیقه) به متن فارسی.
 *
 * @param int $minutes دقیقه.
 * @return string
 */
function arabook_format_duration( $minutes ) {
	$minutes = absint( $minutes );
	if ( ! $minutes ) {
		return '';
	}
	$hours = intdiv( $minutes, 60 );
	$mins  = $minutes % 60;
	$out   = array();
	if ( $hours ) {
		/* translators: %s: تعداد ساعت */
		$out[] = sprintf( __( '%s ساعت', 'arabook-core' ), arabook_display_number( $hours ) );
	}
	if ( $mins ) {
		/* translators: %s: تعداد دقیقه */
		$out[] = sprintf( __( '%s دقیقه', 'arabook-core' ), arabook_display_number( $mins ) );
	}
	return implode( __( ' و ', 'arabook-core' ), $out );
}

/**
 * مدت زمان به قالب ISO 8601 برای داده ساختاریافته.
 *
 * @param int $minutes دقیقه.
 * @return string
 */
function arabook_duration_iso8601( $minutes ) {
	$minutes = absint( $minutes );
	if ( ! $minutes ) {
		return '';
	}
	$hours = intdiv( $minutes, 60 );
	$mins  = $minutes % 60;
	return 'PT' . ( $hours ? $hours . 'H' : '' ) . ( $mins ? $mins . 'M' : '' );
}

/**
 * آیا یک افزونه سئوی شناخته‌شده فعال است؟
 *
 * @return bool
 */
function arabook_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' )
		|| class_exists( 'RankMath' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
		|| defined( 'SLIM_SEO_VER' );
	/**
	 * فیلتر تشخیص افزونه سئو.
	 *
	 * @param bool $active وضعیت.
	 */
	return (bool) apply_filters( 'arabook_seo_plugin_active', $active );
}

/**
 * نام نویسندگان یک محصول.
 *
 * @param int  $product_id شناسه محصول.
 * @param bool $links      همراه پیوند بایگانی نویسنده.
 * @param string $taxonomy book_author یا book_narrator.
 * @return string HTML امن.
 */
function arabook_get_people_list( $product_id, $links = true, $taxonomy = 'book_author' ) {
	$terms = get_the_terms( $product_id, $taxonomy );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}
	$items = array();
	foreach ( $terms as $term ) {
		if ( $links ) {
			$url     = get_term_link( $term );
			$items[] = is_wp_error( $url )
				? esc_html( $term->name )
				: '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
		} else {
			$items[] = esc_html( $term->name );
		}
	}
	return implode( __( '، ', 'arabook-core' ), $items );
}

/**
 * اعتبارسنجی شابک ۱۰ یا ۱۳ رقمی (با رقم کنترل).
 *
 * @param string $isbn شابک.
 * @return bool
 */
function arabook_is_valid_isbn( $isbn ) {
	$isbn = strtoupper( preg_replace( '/[^0-9Xx]/', '', arabook_to_latin_digits( $isbn ) ) );
	if ( 10 === strlen( $isbn ) && preg_match( '/^\d{9}[\dX]$/', $isbn ) ) {
		$sum = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$digit = ( 'X' === $isbn[ $i ] ) ? 10 : (int) $isbn[ $i ];
			$sum  += $digit * ( 10 - $i );
		}
		return 0 === $sum % 11;
	}
	if ( 13 === strlen( $isbn ) && ctype_digit( $isbn ) ) {
		$sum = 0;
		for ( $i = 0; $i < 12; $i++ ) {
			$sum += (int) $isbn[ $i ] * ( 0 === $i % 2 ? 1 : 3 );
		}
		$check = ( 10 - ( $sum % 10 ) ) % 10;
		return (int) $isbn[12] === $check;
	}
	return false;
}

/**
 * مسیر قالب افزونه با امکان بازنویسی در قالب (پوشه arabook-core/ در قالب).
 *
 * @param string $name نام فایل.
 * @return string
 */
function arabook_locate_template( $name ) {
	$theme_file = locate_template( array( 'arabook-core/' . $name ) );
	return $theme_file ? $theme_file : ARABOOK_CORE_DIR . 'templates/' . $name;
}

/**
 * نام ثابت wp-config متناظر با یک کلید محرمانه.
 *
 * @param string $key کلید تنظیم.
 * @return string
 */
function arabook_secret_constant( $key ) {
	$map = array(
		'smsir_api_key'        => 'ARABOOK_SMSIR_API_KEY',
		'kavenegar_api_key'    => 'ARABOOK_KAVENEGAR_API_KEY',
		'google_client_secret' => 'ARABOOK_GOOGLE_CLIENT_SECRET',
	);
	return $map[ $key ] ?? '';
}

/**
 * خواندن یک مقدار محرمانه: اول ثابت wp-config، سپس تنظیمات ذخیره‌شده.
 *
 * @param string     $key      کلید تنظیم.
 * @param array|null $settings تنظیمات (برای اعتبارسنجی پیش از ذخیره)؛ پیش‌فرض: تنظیمات ذخیره‌شده.
 * @return string
 */
function arabook_secret( $key, $settings = null ) {
	$const = arabook_secret_constant( $key );
	if ( $const && defined( $const ) ) {
		return trim( (string) constant( $const ) );
	}
	if ( is_array( $settings ) ) {
		return trim( (string) ( $settings[ $key ] ?? '' ) );
	}
	return trim( (string) arabook_get_option( $key, '' ) );
}

/**
 * یکسان‌سازی شماره همراه ایران به قالب 09xxxxxxxxx؛ در صورت نامعتبر بودن رشته خالی.
 *
 * ورودی‌های پذیرفته: ۰۹۱۲…، 912…، +98912…، 0098912… (با ارقام فارسی/عربی و فاصله یا خط تیره).
 *
 * @param string $mobile شماره.
 * @return string
 */
function arabook_normalize_mobile( $mobile ) {
	$mobile = preg_replace( '/\D/', '', arabook_to_latin_digits( (string) $mobile ) );
	if ( 0 === strpos( $mobile, '0098' ) ) {
		$mobile = substr( $mobile, 4 );
	} elseif ( 0 === strpos( $mobile, '98' ) && 12 === strlen( $mobile ) ) {
		$mobile = substr( $mobile, 2 );
	}
	if ( 10 === strlen( $mobile ) && '9' === $mobile[0] ) {
		$mobile = '0' . $mobile;
	}
	return preg_match( '/^09\d{9}$/', $mobile ) ? $mobile : '';
}
