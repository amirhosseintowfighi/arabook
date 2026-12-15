<?php
/**
 * ورود با حساب گوگل (OpenID Connect، جریان Authorization Code سمت سرور).
 *
 * امنیت:
 * - state تصادفی یک‌بارمصرف، هم در transient و هم در کوکی HttpOnly همان مرورگر؛ هر دو باید یکسان باشند.
 * - nonce در درخواست و بررسی آن در id_token؛ id_token مستقیم از سرور گوگل و روی HTTPS دریافت می‌شود
 *   و فیلدهای iss ، aud ، exp ، nonce و email_verified بررسی می‌شوند.
 * - اتصال به حساب موجود فقط با ایمیل تأییدشده گوگل؛ حساب‌های مدیر/نویسنده هرگز با گوگل وارد نمی‌شوند.
 * - Client secret فقط در تنظیمات یا ثابت ARABOOK_GOOGLE_CLIENT_SECRET، نه در کد.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Google_Login.
 */
class Google_Login {

	const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	const TOKEN_URL = 'https://oauth2.googleapis.com/token';
	const META      = 'arabook_google_sub';
	const COOKIE    = 'arabook_g_state';

	/**
	 * نشانی بازگشت که باید در Google Cloud Console ثبت شود.
	 *
	 * @return string
	 */
	public static function redirect_uri() {
		return add_query_arg( 'arabook_google', 'callback', home_url( '/' ) );
	}

	/**
	 * فعال و پیکربندی‌شده بودن.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) arabook_get_option( 'google_enabled', 0 )
			&& '' !== (string) arabook_get_option( 'google_client_id', '' )
			&& '' !== arabook_secret( 'google_client_secret' );
	}

	/**
	 * نشانی شروع ورود با گوگل.
	 *
	 * @param string $redirect مقصد پس از ورود.
	 * @return string
	 */
	public static function start_url( $redirect = '' ) {
		$args = array( 'arabook_google' => 'start' );
		if ( $redirect ) {
			$args['redirect_to'] = rawurlencode( $redirect );
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * دکمه ورود با گوگل (فراخوانی از قالب).
	 *
	 * @param string $redirect مقصد پس از ورود.
	 */
	public static function render_button( $redirect = '' ) {
		if ( ! self::enabled() || is_user_logged_in() ) {
			return;
		}
		?>
		<a class="ab-google-button" href="<?php echo esc_url( self::start_url( $redirect ) ); ?>" rel="nofollow">
			<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
			<span><?php esc_html_e( 'ورود با حساب گوگل', 'arabook-core' ); ?></span>
		</a>
		<?php
	}

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'template_redirect', array( $this, 'route' ), 1 );
		add_action( 'woocommerce_before_customer_login_form', array( $this, 'print_error' ), 5 );
	}

	/**
	 * مسیر شروع و بازگشت.
	 */
	public function route() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- state در callback بررسی می‌شود.
		$step = isset( $_GET['arabook_google'] ) ? sanitize_key( wp_unslash( $_GET['arabook_google'] ) ) : '';
		if ( '' === $step ) {
			return;
		}
		nocache_headers();
		if ( ! self::enabled() ) {
			$this->back( 'disabled' );
		}
		if ( is_user_logged_in() ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		if ( 'start' === $step ) {
			$this->start();
		} elseif ( 'callback' === $step ) {
			$this->callback();
		}
		$this->back( 'failed' );
	}

	/**
	 * هدایت به گوگل.
	 */
	private function start() {
		$state = wp_generate_password( 40, false );
		$nonce = wp_generate_password( 40, false );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';

		set_transient(
			'arabook_g_' . hash( 'sha256', $state ),
			array(
				'nonce'    => $nonce,
				'redirect' => wp_validate_redirect( $redirect, wc_get_page_permalink( 'myaccount' ) ),
			),
			10 * MINUTE_IN_SECONDS
		);
		setcookie(
			self::COOKIE,
			$state,
			array(
				'expires'  => time() + 10 * MINUTE_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		$url = add_query_arg(
			array(
				'client_id'     => rawurlencode( (string) arabook_get_option( 'google_client_id' ) ),
				'redirect_uri'  => rawurlencode( self::redirect_uri() ),
				'response_type' => 'code',
				'scope'         => rawurlencode( 'openid email profile' ),
				'state'         => $state,
				'nonce'         => $nonce,
				'prompt'        => 'select_account',
			),
			self::AUTH_URL
		);
		// نشانی گوگل خارج از دامنه سایت است؛ wp_redirect با نشانی ثابت و امن.
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * بازگشت از گوگل.
	 */
	private function callback() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- state جایگزین nonce وردپرس است.
		$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code   = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$error  = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		// phpcs:enable

		setcookie( self::COOKIE, '', array( 'expires' => time() - HOUR_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );

		if ( '' === $state || '' === $cookie || ! hash_equals( $cookie, $state ) ) {
			$this->back( 'state' );
		}
		$key   = 'arabook_g_' . hash( 'sha256', $state );
		$saved = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $saved ) ) {
			$this->back( 'state' );
		}
		if ( '' !== $error || '' === $code ) {
			$this->back( 'access_denied' === $error ? 'cancelled' : 'failed' );
		}

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'body'        => array(
					'code'          => $code,
					'client_id'     => (string) arabook_get_option( 'google_client_id' ),
					'client_secret' => arabook_secret( 'google_client_secret' ),
					'redirect_uri'  => self::redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);
		$body = is_wp_error( $response ) ? array() : json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['id_token'] ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wc_get_logger()->error( 'Google token exchange failed: ' . ( is_wp_error( $response ) ? $response->get_error_code() : 'HTTP ' . wp_remote_retrieve_response_code( $response ) . ' ' . sanitize_key( $body['error'] ?? '' ) ), array( 'source' => 'arabook-google' ) );
			$this->back( 'failed' );
		}

		$claims = self::decode_id_token( (string) $body['id_token'] );
		if ( ! $claims
			|| ! in_array( $claims['iss'] ?? '', array( 'accounts.google.com', 'https://accounts.google.com' ), true )
			|| (string) arabook_get_option( 'google_client_id' ) !== ( $claims['aud'] ?? '' )
			|| (int) ( $claims['exp'] ?? 0 ) < time()
			|| ! hash_equals( (string) $saved['nonce'], (string) ( $claims['nonce'] ?? '' ) )
			|| empty( $claims['sub'] )
		) {
			$this->back( 'failed' );
		}
		if ( true !== ( $claims['email_verified'] ?? false ) && 'true' !== ( $claims['email_verified'] ?? '' ) ) {
			$this->back( 'unverified' );
		}

		$user = $this->find_or_create_user( $claims );
		if ( is_wp_error( $user ) ) {
			$this->back( $user->get_error_code() );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );
		wp_safe_redirect( $saved['redirect'] );
		exit;
	}

	/**
	 * خواندن بخش داده id_token (امضای آن لازم نیست چون مستقیم از سرور گوگل روی HTTPS گرفته شده).
	 *
	 * @param string $jwt توکن.
	 * @return array|null
	 */
	private static function decode_id_token( $jwt ) {
		$parts = explode( '.', $jwt );
		if ( 3 !== count( $parts ) ) {
			return null;
		}
		$b64  = strtr( $parts[1], '-_', '+/' );
		$json = base64_decode( $b64 . str_repeat( '=', ( 4 - strlen( $b64 ) % 4 ) % 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$data = $json ? json_decode( $json, true ) : null;
		return is_array( $data ) ? $data : null;
	}

	/**
	 * یافتن یا ساخت کاربر.
	 *
	 * @param array $claims اطلاعات تأییدشده گوگل.
	 * @return \WP_User|\WP_Error
	 */
	private function find_or_create_user( $claims ) {
		$sub   = (string) $claims['sub'];
		$email = sanitize_email( (string) ( $claims['email'] ?? '' ) );

		$users = get_users(
			array(
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $sub, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 1,
			)
		);
		$user = $users ? $users[0] : ( $email ? get_user_by( 'email', $email ) : false );

		if ( $user ) {
			if ( user_can( $user, 'edit_posts' ) ) {
				return new \WP_Error( 'staff' );
			}
			if ( ! get_user_meta( $user->ID, self::META, true ) ) {
				update_user_meta( $user->ID, self::META, $sub );
			}
			return $user;
		}

		if ( ! $email || ! arabook_get_option( 'otp_allow_register', 1 ) ) {
			return new \WP_Error( 'no_account' );
		}

		$user_id = wc_create_new_customer(
			$email,
			'',
			wp_generate_password( 32, true, true ),
			array(
				'first_name' => sanitize_text_field( (string) ( $claims['given_name'] ?? '' ) ),
				'last_name'  => sanitize_text_field( (string) ( $claims['family_name'] ?? '' ) ),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new \WP_Error( 'failed' );
		}
		update_user_meta( $user_id, self::META, $sub );
		return get_userdata( $user_id );
	}

	/**
	 * بازگشت به صفحه ورود با کد خطا.
	 *
	 * @param string $code کد خطا.
	 */
	private function back( $code ) {
		wp_safe_redirect( add_query_arg( 'ab_login_error', sanitize_key( $code ), wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	/**
	 * نمایش پیام خطای ورود با گوگل.
	 */
	public function print_error() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فقط انتخاب متن پیام از فهرست ثابت.
		$code     = isset( $_GET['ab_login_error'] ) ? sanitize_key( wp_unslash( $_GET['ab_login_error'] ) ) : '';
		$messages = array(
			'cancelled'  => __( 'ورود با گوگل لغو شد.', 'arabook-core' ),
			'unverified' => __( 'ایمیل حساب گوگل شما تأیید نشده است.', 'arabook-core' ),
			'staff'      => __( 'حساب‌های مدیریتی فقط با نام کاربری و گذرواژه وارد می‌شوند.', 'arabook-core' ),
			'no_account' => __( 'حسابی با این ایمیل پیدا نشد و ساخت حساب جدید غیرفعال است.', 'arabook-core' ),
			'disabled'   => __( 'ورود با گوگل در حال حاضر فعال نیست.', 'arabook-core' ),
			'state'      => __( 'زمان ورود با گوگل تمام شد یا درخواست نامعتبر بود. دوباره تلاش کنید.', 'arabook-core' ),
			'failed'     => __( 'ورود با گوگل انجام نشد. دوباره تلاش کنید یا روش دیگری را انتخاب کنید.', 'arabook-core' ),
		);
		if ( isset( $messages[ $code ] ) ) {
			wc_print_notice( $messages[ $code ], 'error' );
		}
	}
}
