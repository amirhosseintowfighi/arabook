<?php
/**
 * صفحه تنظیمات فارسی آرابوک (Settings API).
 *
 * فقط تنظیماتی اینجا هستند که در ووکامرس یا المنتور معادل ندارند:
 * اطلاعات تماس و نشانی، شبکه‌های اجتماعی، نشان اینماد، شیوه تحویل کتاب صوتی و چند گزینه عمومی.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Settings.
 */
class Settings {

	const OPTION = 'arabook_settings';
	const PAGE   = 'arabook-settings';

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'option_page_capability_arabook_settings_group', array( $this, 'capability' ) );
	}

	/**
	 * توانایی لازم برای ذخیره تنظیمات.
	 *
	 * @return string
	 */
	public function capability() {
		return 'manage_woocommerce';
	}

	/**
	 * افزودن منو.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'تنظیمات آرابوک', 'arabook-core' ),
			__( 'آرابوک', 'arabook-core' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render_page' ),
			'dashicons-book-alt',
			56
		);
		add_submenu_page(
			self::PAGE,
			__( 'تنظیمات آرابوک', 'arabook-core' ),
			__( 'تنظیمات', 'arabook-core' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * تعریف بخش‌ها و فیلدها.
	 *
	 * @return array<string,array>
	 */
	public function sections() {
		return array(
			'store'  => array(
				'title'       => __( 'اطلاعات فروشگاه', 'arabook-core' ),
				'description' => __( 'این اطلاعات در پانوشت، صفحه تماس و ابزارک «اطلاعات فروشگاه» المنتور نمایش داده می‌شود. هر فیلد خالی بماند، نمایش داده نمی‌شود.', 'arabook-core' ),
				'fields'      => array(
					'store_phone'    => array( 'label' => __( 'تلفن ثابت', 'arabook-core' ), 'type' => 'tel', 'placeholder' => '021xxxxxxxx' ),
					'store_mobile'   => array( 'label' => __( 'تلفن همراه / پشتیبانی', 'arabook-core' ), 'type' => 'tel', 'placeholder' => '09xxxxxxxxx' ),
					'store_email'    => array( 'label' => __( 'ایمیل پشتیبانی', 'arabook-core' ), 'type' => 'email' ),
					'store_address'  => array( 'label' => __( 'نشانی پستی', 'arabook-core' ), 'type' => 'textarea' ),
					'store_postcode' => array( 'label' => __( 'کد پستی', 'arabook-core' ), 'type' => 'text', 'help' => __( '۱۰ رقم، بدون خط تیره.', 'arabook-core' ) ),
					'store_hours'    => array( 'label' => __( 'ساعات پاسخ‌گویی', 'arabook-core' ), 'type' => 'text', 'placeholder' => __( 'شنبه تا چهارشنبه، ۹ تا ۱۷', 'arabook-core' ) ),
					'store_map_url'  => array( 'label' => __( 'پیوند نقشه (اختیاری)', 'arabook-core' ), 'type' => 'url', 'help' => __( 'پیوند صفحه فروشگاه در نشان، بلد یا گوگل‌مپ.', 'arabook-core' ) ),
					'footer_about'   => array( 'label' => __( 'معرفی کوتاه در پانوشت', 'arabook-core' ), 'type' => 'textarea', 'help' => __( 'حداکثر ۴۰۰ نویسه.', 'arabook-core' ) ),
				),
			),
			'social' => array(
				'title'       => __( 'شبکه‌های اجتماعی', 'arabook-core' ),
				'description' => __( 'نشانی کامل صفحه را وارد کنید (با https://).', 'arabook-core' ),
				'fields'      => array(
					'instagram_url' => array( 'label' => __( 'اینستاگرام', 'arabook-core' ), 'type' => 'url', 'placeholder' => 'https://instagram.com/…' ),
					'telegram_url'  => array( 'label' => __( 'تلگرام', 'arabook-core' ), 'type' => 'url', 'placeholder' => 'https://t.me/…' ),
				),
			),
			'trust'  => array(
				'title'       => __( 'نشان اعتماد الکترونیکی (اینماد)', 'arabook-core' ),
				'description' => __( 'پس از دریافت نماد از enamad.ir، کد HTML ارائه‌شده در پنل اینماد را اینجا بچسبانید. فقط پیوند و تصویر از دامنه‌های enamad.ir پذیرفته می‌شود؛ هر کد دیگری حذف می‌شود. تا پیش از دریافت مجوز، این فیلد را خالی بگذارید.', 'arabook-core' ),
				'fields'      => array(
					'enamad_html' => array( 'label' => __( 'کد نشان اینماد', 'arabook-core' ), 'type' => 'code' ),
				),
			),
			'audio'  => array(
				'title'       => __( 'کتاب صوتی', 'arabook-core' ),
				'description' => __( 'تا زمانی که حق انتشار و شیوه تحویل کتاب‌های صوتی قطعی نشده، گزینه «غیرفعال» را نگه دارید. در این حالت کتاب‌های صوتی نمایش داده می‌شوند اما قابل خرید نیستند.', 'arabook-core' ),
				'fields'      => array(
					'audio_delivery'         => array(
						'label'   => __( 'شیوه تحویل', 'arabook-core' ),
						'type'    => 'radio',
						'options' => array(
							'disabled'     => __( 'غیرفعال — کتاب صوتی قابل خرید نیست', 'arabook-core' ),
							'manual'       => __( 'تحویل دستی / خارج از سایت — پس از سفارش، طبق متن زیر تحویل می‌شود', 'arabook-core' ),
							'wc_downloads' => __( 'فایل دانلودی امن ووکامرس — فایل‌ها در پوشه محافظت‌شده ووکامرس و فقط برای خریدار', 'arabook-core' ),
						),
					),
					'audio_manual_note'      => array( 'label' => __( 'راهنمای تحویل دستی', 'arabook-core' ), 'type' => 'textarea', 'help' => __( 'در صفحه محصول و ایمیل سفارش نمایش داده می‌شود؛ مثلاً «لینک دسترسی ظرف ۲۴ ساعت به شماره همراه شما پیامک می‌شود».', 'arabook-core' ) ),
					'audio_unavailable_note' => array( 'label' => __( 'پیام وقتی خرید غیرفعال است', 'arabook-core' ), 'type' => 'text' ),
				),
			),
			'login'   => array(
				'title'       => __( 'ورود با موبایل و گوگل', 'arabook-core' ),
				'description' => __( 'کلیدها و رمزها فقط در پایگاه داده ذخیره می‌شوند و پس از ذخیره دوباره نمایش داده نمی‌شوند. امن‌تر است آن‌ها را در wp-config.php با ثابت‌های ARABOOK_SMSIR_API_KEY، ARABOOK_KAVENEGAR_API_KEY و ARABOOK_GOOGLE_CLIENT_SECRET تعریف کنید؛ در آن صورت مقدار این صفحه نادیده گرفته می‌شود. راهنما: docs/09-login.md', 'arabook-core' ),
				'fields'      => array(
					'otp_enabled'          => array( 'label' => __( 'ورود و عضویت با کد پیامکی', 'arabook-core' ), 'type' => 'checkbox', 'help' => __( 'فقط پس از تکمیل اطلاعات پنل پیامکی زیر روشن کنید.', 'arabook-core' ) ),
					'otp_allow_register'   => array( 'label' => __( 'ساخت حساب جدید با موبایل یا گوگل', 'arabook-core' ), 'type' => 'checkbox', 'help' => __( 'اگر خاموش باشد، فقط کاربرانی که قبلاً شماره یا حساب گوگل خود را تأیید کرده‌اند وارد می‌شوند.', 'arabook-core' ) ),
					'sms_provider'         => array(
						'label'   => __( 'پنل پیامکی', 'arabook-core' ),
						'type'    => 'radio',
						'options' => array(
							'smsir'     => __( 'اس‌ام‌اس دات آی‌آر (sms.ir) — ارسال وریفای با الگو', 'arabook-core' ),
							'kavenegar' => __( 'کاوه‌نگار — Verify Lookup با الگو', 'arabook-core' ),
						),
					),
					'smsir_api_key'        => array( 'label' => __( 'sms.ir — کلید API', 'arabook-core' ), 'type' => 'secret' ),
					'smsir_template_id'    => array( 'label' => __( 'sms.ir — شناسه الگو (Template ID)', 'arabook-core' ), 'type' => 'text', 'help' => __( 'عدد شناسه الگوی تأییدشده در پنل sms.ir.', 'arabook-core' ) ),
					'smsir_param_name'     => array( 'label' => __( 'sms.ir — نام متغیر کد در الگو', 'arabook-core' ), 'type' => 'text', 'help' => __( 'دقیقاً همان نامی که در متن الگو نوشته‌اید؛ مثلاً اگر متن الگو «کد ورود شما: #CODE#» است، بنویسید CODE.', 'arabook-core' ) ),
					'kavenegar_api_key'    => array( 'label' => __( 'کاوه‌نگار — کلید API', 'arabook-core' ), 'type' => 'secret' ),
					'kavenegar_template'   => array( 'label' => __( 'کاوه‌نگار — نام الگو', 'arabook-core' ), 'type' => 'text', 'help' => __( 'نام الگوی تأییدشده در پنل کاوه‌نگار؛ کد در متغیر %token% آن قرار می‌گیرد.', 'arabook-core' ) ),
					'google_enabled'       => array( 'label' => __( 'ورود با گوگل', 'arabook-core' ), 'type' => 'checkbox' ),
					'google_client_id'     => array(
						'label' => __( 'گوگل — Client ID', 'arabook-core' ),
						'type'  => 'text',
						/* translators: %s: نشانی بازگشت */
						'help'  => sprintf( __( 'در Google Cloud Console یک «OAuth client ID» از نوع Web application بسازید و این نشانی را دقیقاً در Authorized redirect URIs وارد کنید: %s', 'arabook-core' ), \AraBook\Core\Google_Login::redirect_uri() ),
					),
					'google_client_secret' => array( 'label' => __( 'گوگل — Client secret', 'arabook-core' ), 'type' => 'secret' ),
				),
			),
			'general' => array(
				'title'  => __( 'عمومی', 'arabook-core' ),
				'fields' => array(
					'persian_digits'           => array( 'label' => __( 'نمایش قیمت‌ها و اعداد با ارقام فارسی', 'arabook-core' ), 'type' => 'checkbox' ),
					'classic_cart_checkout'    => array( 'label' => __( 'نمایش سبد خرید و تسویه‌حساب به شکل کلاسیک (پیشنهادی؛ اعتبارسنجی تلفن و کدپستی ایران و طراحی قالب فقط در این حالت کامل کار می‌کند)', 'arabook-core' ), 'type' => 'checkbox' ),
					'restrict_rest_users'      => array( 'label' => __( 'پنهان کردن فهرست کاربران در REST API و نقشه سایت', 'arabook-core' ), 'type' => 'checkbox' ),
					'delete_data_on_uninstall' => array( 'label' => __( 'حذف تنظیمات آرابوک هنگام پاک‌کردن افزونه (محصولات و سفارش‌ها هرگز حذف نمی‌شوند)', 'arabook-core' ), 'type' => 'checkbox' ),
				),
			),
		);
	}

	/**
	 * ثبت تنظیمات با Settings API.
	 */
	public function register_settings() {
		register_setting(
			'arabook_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => arabook_default_settings(),
				'show_in_rest'      => false,
			)
		);

		foreach ( $this->sections() as $section_id => $section ) {
			add_settings_section(
				'arabook_' . $section_id,
				$section['title'],
				static function () use ( $section ) {
					if ( ! empty( $section['description'] ) ) {
						echo '<p class="description">' . esc_html( $section['description'] ) . '</p>';
					}
				},
				self::PAGE
			);
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					$key,
					$field['label'],
					array( $this, 'render_field' ),
					self::PAGE,
					'arabook_' . $section_id,
					array_merge( $field, array( 'key' => $key, 'label_for' => 'arabook-' . $key ) )
				);
			}
		}
	}

	/**
	 * پاک‌سازی و اعتبارسنجی ورودی‌ها.
	 *
	 * @param mixed $input ورودی خام.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? wp_unslash( $input ) : array();
		$defaults = arabook_default_settings();
		$out      = array();

		foreach ( $this->sections() as $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				$raw = $input[ $key ] ?? '';
				if ( is_array( $raw ) ) {
					$raw = '';
				}
				switch ( $field['type'] ) {
					case 'checkbox':
						$out[ $key ] = empty( $raw ) ? 0 : 1;
						break;
					case 'email':
						$email       = sanitize_email( $raw );
						$out[ $key ] = is_email( $email ) ? $email : '';
						if ( '' !== $raw && '' === $out[ $key ] ) {
							add_settings_error( self::OPTION, $key, __( 'ایمیل واردشده معتبر نیست و ذخیره نشد.', 'arabook-core' ) );
						}
						break;
					case 'url':
						$url         = esc_url_raw( trim( (string) $raw ), array( 'https', 'http' ) );
						$out[ $key ] = $url;
						if ( '' !== trim( (string) $raw ) && '' === $url ) {
							/* translators: %s: نام فیلد */
							add_settings_error( self::OPTION, $key, sprintf( __( 'نشانی «%s» معتبر نیست.', 'arabook-core' ), $field['label'] ) );
						}
						break;
					case 'tel':
						$out[ $key ] = preg_replace( '/[^0-9+\-\s]/', '', arabook_to_latin_digits( (string) $raw ) );
						break;
					case 'textarea':
						$out[ $key ] = sanitize_textarea_field( (string) $raw );
						break;
					case 'secret':
						// فیلد رمز خالی یعنی «تغییر نده»؛ پاک کردن فقط با تیک «حذف».
						if ( ! empty( $input[ $key . '__clear' ] ) ) {
							$out[ $key ] = '';
						} elseif ( '' === trim( (string) $raw ) ) {
							$out[ $key ] = (string) arabook_get_option( $key, '' );
						} else {
							$out[ $key ] = preg_replace( '/[^A-Za-z0-9_\-\.=+\/]/', '', trim( (string) $raw ) );
						}
						break;
					case 'radio':
						$out[ $key ] = array_key_exists( $raw, $field['options'] ) ? $raw : $defaults[ $key ];
						break;
					case 'code':
						$out[ $key ] = self::sanitize_enamad( (string) $raw );
						if ( '' !== trim( (string) $raw ) && '' === $out[ $key ] ) {
							add_settings_error( self::OPTION, $key, __( 'کد اینماد قابل‌قبول نبود. فقط کد رسمی دریافتی از پنل enamad.ir را بچسبانید.', 'arabook-core' ) );
						}
						break;
					default:
						$out[ $key ] = sanitize_text_field( (string) $raw );
				}
			}
		}

		if ( '' !== $out['store_postcode'] ) {
			$postcode = preg_replace( '/\D/', '', arabook_to_latin_digits( $out['store_postcode'] ) );
			if ( 10 !== strlen( $postcode ) ) {
				add_settings_error( self::OPTION, 'store_postcode', __( 'کد پستی باید ۱۰ رقم باشد.', 'arabook-core' ) );
				$postcode = '';
			}
			$out['store_postcode'] = $postcode;
		}

		$out['footer_about'] = mb_substr( $out['footer_about'], 0, 400 );

		$out['smsir_template_id'] = preg_replace( '/\D/', '', arabook_to_latin_digits( $out['smsir_template_id'] ) );
		$out['smsir_param_name']  = preg_replace( '/[^A-Za-z0-9_]/', '', $out['smsir_param_name'] );
		$out['kavenegar_template'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', $out['kavenegar_template'] );
		$out['google_client_id']  = preg_replace( '/[^A-Za-z0-9_\-\.]/', '', $out['google_client_id'] );
		if ( $out['otp_enabled'] && ! \AraBook\Core\Sms\Provider::from_settings( $out ) ) {
			add_settings_error( self::OPTION, 'otp_enabled', __( 'ورود پیامکی روشن شد اما اطلاعات پنل پیامکی کامل نیست؛ تا تکمیل آن، فرم ورود با موبایل نمایش داده نمی‌شود.', 'arabook-core' ), 'warning' );
		}
		if ( $out['google_enabled'] && ( '' === $out['google_client_id'] || '' === arabook_secret( 'google_client_secret', $out ) ) ) {
			add_settings_error( self::OPTION, 'google_enabled', __( 'ورود با گوگل روشن شد اما Client ID یا Client secret خالی است؛ تا تکمیل آن، دکمه گوگل نمایش داده نمی‌شود.', 'arabook-core' ), 'warning' );
		}

		return $out;
	}

	/**
	 * پاک‌سازی کد نشان اینماد: فقط <a> و <img> با میزبان enamad.ir.
	 *
	 * @param string $html کد خام.
	 * @return string
	 */
	public static function sanitize_enamad( $html ) {
		$html = trim( $html );
		if ( '' === $html ) {
			return '';
		}
		$allowed = array(
			'a'   => array(
				'href'           => true,
				'target'         => true,
				'rel'            => true,
				'referrerpolicy' => true,
			),
			'img' => array(
				'src'            => true,
				'alt'            => true,
				'referrerpolicy' => true,
				'code'           => true,
				'id'             => true,
				'width'          => true,
				'height'         => true,
				'style'          => true,
			),
		);
		$clean = wp_kses( $html, $allowed, array( 'https' ) );

		// همه URLها باید روی enamad.ir یا زیردامنه آن باشند.
		if ( preg_match_all( '/\b(?:href|src)\s*=\s*(["\'])(.*?)\1/i', $clean, $matches ) ) {
			foreach ( $matches[2] as $url ) {
				$host = wp_parse_url( html_entity_decode( $url ), PHP_URL_HOST );
				if ( ! $host || ! preg_match( '/(^|\.)enamad\.ir$/i', $host ) ) {
					return '';
				}
			}
		} else {
			return '';
		}
		return $clean;
	}

	/**
	 * نمایش یک فیلد.
	 *
	 * @param array $args آرگومان‌ها.
	 */
	public function render_field( $args ) {
		$key   = $args['key'];
		$value = arabook_get_option( $key );
		$name  = self::OPTION . '[' . $key . ']';
		$id    = 'arabook-' . $key;

		switch ( $args['type'] ) {
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html__( 'فعال', 'arabook-core' )
				);
				break;
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'secret':
				$const = arabook_secret_constant( $key );
				if ( $const && defined( $const ) ) {
					/* translators: %s: نام ثابت */
					echo '<p><code dir="ltr">' . esc_html( $const ) . '</code> ' . esc_html__( 'در wp-config.php تعریف شده و همان استفاده می‌شود.', 'arabook-core' ) . '</p>';
					break;
				}
				printf(
					'<input type="password" id="%1$s" name="%2$s" value="" class="regular-text" dir="ltr" autocomplete="new-password" placeholder="%3$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( '' !== (string) $value ? __( '•••••••• ذخیره شده — برای تغییر، مقدار جدید را وارد کنید', 'arabook-core' ) : '' )
				);
				if ( '' !== (string) $value ) {
					printf(
						'<label style="display:block;margin-top:.4em"><input type="checkbox" name="%1$s" value="1"> %2$s</label>',
						esc_attr( self::OPTION . '[' . $key . '__clear]' ),
						esc_html__( 'حذف مقدار ذخیره‌شده', 'arabook-core' )
					);
				}
				break;
			case 'code':
				printf( '<textarea id="%1$s" name="%2$s" rows="5" class="large-text code" dir="ltr">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'radio':
				echo '<fieldset><legend class="screen-reader-text">' . esc_html( $args['label'] ) . '</legend>';
				foreach ( $args['options'] as $opt_value => $opt_label ) {
					printf(
						'<label style="display:block;margin-bottom:.4em"><input type="radio" name="%1$s" value="%2$s" %3$s> %4$s</label>',
						esc_attr( $name ),
						esc_attr( $opt_value ),
						checked( $value, $opt_value, false ),
						esc_html( $opt_label )
					);
				}
				echo '</fieldset>';
				break;
			default:
				$ltr = in_array( $args['type'], array( 'url', 'email', 'tel' ), true );
				printf(
					'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" %5$s placeholder="%6$s">',
					esc_attr( $args['type'] ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					$ltr ? 'dir="ltr"' : '',
					esc_attr( $args['placeholder'] ?? '' )
				);
		}

		if ( ! empty( $args['help'] ) ) {
			echo '<p class="description">' . esc_html( $args['help'] ) . '</p>';
		}
	}

	/**
	 * نمایش صفحه تنظیمات.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسی به این صفحه را ندارید.', 'arabook-core' ) );
		}
		?>
		<div class="wrap arabook-settings">
			<h1><?php esc_html_e( 'تنظیمات آرابوک', 'arabook-core' ); ?></h1>
			<p><?php esc_html_e( 'تنظیمات فروش، پرداخت، ارسال و مالیات در «ووکامرس ← پیکربندی» و ظاهر صفحه‌ها در المنتور مدیریت می‌شوند. این صفحه فقط اطلاعات اختصاصی آرابوک را نگه می‌دارد.', 'arabook-core' ); ?></p>
			<?php settings_errors(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'arabook_settings_group' );
				do_settings_sections( self::PAGE );
				submit_button( __( 'ذخیره تنظیمات', 'arabook-core' ) );
				?>
			</form>
		</div>
		<?php
	}
}
