<?php
/**
 * ورود و عضویت با کد یک‌بارمصرف پیامکی.
 *
 * امنیت:
 * - کد ۶ رقمی با random_int، فقط به‌صورت HMAC در transient و حداکثر ۲ دقیقه معتبر؛ ۵ بار تلاش اشتباه = ابطال.
 * - محدودیت ارسال: هر شماره ۶۰ ثانیه فاصله و حداکثر ۵ بار در ساعت؛ هر IP حداکثر ۱۰ بار در ساعت.
 * - پاسخ‌ها برای شماره‌های عضو و غیرعضو یکسان است (جلوگیری از شناسایی کاربران).
 * - حساب‌های مدیر/نویسنده (edit_posts) هرگز با پیامک وارد نمی‌شوند.
 * - فقط شماره‌ای که با همین روش تأیید شده (متای arabook_mobile) به حساب وصل می‌شود؛ تلفن صورتحساب تأییدنشده ملاک نیست.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Otp_Login.
 */
class Otp_Login {

	const META        = 'arabook_mobile';
	const CODE_TTL    = 120;
	const RESEND_WAIT = 60;
	const MAX_TRIES   = 5;

	/**
	 * فعال و قابل استفاده بودن ورود پیامکی.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) arabook_get_option( 'otp_enabled', 0 ) && null !== Sms\Provider::from_settings();
	}

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		foreach ( array( 'arabook_otp_send', 'arabook_otp_verify' ) as $action ) {
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, str_replace( 'arabook_otp_', 'ajax_', $action ) ) );
			add_action( 'wp_ajax_' . $action, array( $this, str_replace( 'arabook_otp_', 'ajax_', $action ) ) );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'show_user_profile', array( $this, 'profile_field' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_field' ) );
	}

	/**
	 * اسکریپت فرم (فقط در صفحه حساب کاربری مهمان‌ها).
	 */
	public function enqueue() {
		if ( is_user_logged_in() || ! self::enabled() || ! function_exists( 'is_account_page' ) || ! ( is_account_page() || is_checkout() ) ) {
			return;
		}
		wp_enqueue_script( 'arabook-otp', ARABOOK_CORE_URL . 'assets/js/otp-login.js', array(), ARABOOK_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'arabook-otp',
			'arabookOtp',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'arabook_otp' ),
				'wait'    => self::RESEND_WAIT,
				'i18n'    => array(
					'sending'  => __( 'در حال ارسال…', 'arabook-core' ),
					'checking' => __( 'در حال بررسی…', 'arabook-core' ),
					/* translators: %s: شماره ثانیه */
					'resendIn' => __( 'ارسال دوباره تا %s ثانیه دیگر', 'arabook-core' ),
					'resend'   => __( 'ارسال دوباره کد', 'arabook-core' ),
					'network'  => __( 'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره تلاش کنید.', 'arabook-core' ),
				),
			)
		);
	}

	/**
	 * فرم ورود پیامکی (فراخوانی از قالب).
	 *
	 * @param string $redirect نشانی بازگشت پس از ورود.
	 */
	public static function render_form( $redirect = '' ) {
		if ( ! self::enabled() || is_user_logged_in() ) {
			return;
		}
		$redirect = $redirect ? $redirect : wc_get_page_permalink( 'myaccount' );
		?>
		<div class="ab-otp" data-ab-otp hidden>
			<form class="ab-otp__step ab-otp__step--phone" data-ab-otp-phone novalidate>
				<p class="form-row">
					<label for="ab-otp-mobile"><?php esc_html_e( 'شماره همراه', 'arabook-core' ); ?></label>
					<input type="tel" id="ab-otp-mobile" name="mobile" class="input-text" inputmode="numeric" autocomplete="tel" dir="ltr" placeholder="09xxxxxxxxx" maxlength="14" required>
				</p>
				<p class="ab-otp__hint"><?php esc_html_e( 'کد تأیید برای این شماره پیامک می‌شود. اگر حساب ندارید، با همین کد ساخته می‌شود.', 'arabook-core' ); ?></p>
				<button type="submit" class="button ab-otp__submit"><?php esc_html_e( 'دریافت کد تأیید', 'arabook-core' ); ?></button>
			</form>
			<form class="ab-otp__step ab-otp__step--code" data-ab-otp-code novalidate hidden>
				<p class="ab-otp__sent"><span data-ab-otp-sent-text></span> <button type="button" class="ab-auth__link" data-ab-otp-edit><?php esc_html_e( 'ویرایش شماره', 'arabook-core' ); ?></button></p>
				<p class="form-row">
					<label for="ab-otp-code"><?php esc_html_e( 'کد تأیید', 'arabook-core' ); ?></label>
					<input type="text" id="ab-otp-code" name="code" class="input-text ab-otp__code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="6" pattern="[0-9۰-۹]{6}" required>
				</p>
				<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect ); ?>">
				<button type="submit" class="button ab-otp__submit"><?php esc_html_e( 'ورود', 'arabook-core' ); ?></button>
				<p class="ab-otp__resend"><button type="button" class="ab-auth__link" data-ab-otp-resend disabled></button></p>
			</form>
			<p class="ab-otp__msg" role="status" aria-live="polite" data-ab-otp-msg></p>
		</div>
		<?php
	}

	/**
	 * پاسخ خطا.
	 *
	 * @param string $message پیام.
	 * @param int    $status  کد HTTP.
	 */
	private function fail( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}

	/**
	 * شناسه ثابت و غیرقابل‌بازگشت برای کلیدهای transient.
	 *
	 * @param string $value مقدار.
	 * @return string
	 */
	private static function key( $value ) {
		return substr( hash_hmac( 'sha256', (string) $value, wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * IP مشتری (فقط REMOTE_ADDR؛ سرآیندهای پراکسی قابل جعل‌اند).
	 *
	 * @return string
	 */
	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/**
	 * افزایش شمارنده محدودیت در بازه یک‌ساعته.
	 *
	 * @param string $name  نام شمارنده.
	 * @param int    $limit سقف.
	 * @return bool true اگر هنوز زیر سقف است.
	 */
	private static function hit( $name, $limit ) {
		$key   = 'arabook_rl_' . self::key( $name );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * ارسال کد.
	 */
	public function ajax_send() {
		check_ajax_referer( 'arabook_otp', 'nonce' );
		if ( ! self::enabled() ) {
			$this->fail( __( 'ورود با پیامک در حال حاضر فعال نیست.', 'arabook-core' ), 403 );
		}
		if ( is_user_logged_in() ) {
			$this->fail( __( 'شما وارد حساب خود شده‌اید.', 'arabook-core' ) );
		}

		$mobile = arabook_normalize_mobile( isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '' );
		if ( '' === $mobile ) {
			$this->fail( __( 'شماره همراه را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کنید.', 'arabook-core' ) );
		}

		$state_key = 'arabook_otp_' . self::key( $mobile );
		$state     = get_transient( $state_key );
		if ( is_array( $state ) && time() - (int) $state['sent'] < self::RESEND_WAIT ) {
			$wait = self::RESEND_WAIT - ( time() - (int) $state['sent'] );
			/* translators: %d: ثانیه */
			wp_send_json_error( array( 'message' => sprintf( __( 'کد قبلی هنوز معتبر است؛ %d ثانیه دیگر می‌توانید دوباره درخواست کنید.', 'arabook-core' ), $wait ), 'wait' => $wait ), 429 );
		}
		if ( ! self::hit( 'ip|' . self::ip(), 10 ) || ! self::hit( 'm|' . $mobile, 5 ) ) {
			$this->fail( __( 'تعداد درخواست‌ها زیاد بود. لطفاً یک ساعت دیگر دوباره تلاش کنید.', 'arabook-core' ), 429 );
		}

		$code = (string) random_int( 100000, 999999 );
		$sent = Sms\Provider::from_settings()->send_code( $mobile, $code );
		if ( is_wp_error( $sent ) ) {
			$this->fail( __( 'ارسال پیامک انجام نشد. چند دقیقه دیگر دوباره تلاش کنید یا با ایمیل و گذرواژه وارد شوید.', 'arabook-core' ), 502 );
		}

		set_transient(
			$state_key,
			array(
				'hash'  => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) . $mobile ),
				'sent'  => time(),
				'until' => time() + self::CODE_TTL,
				'tries' => 0,
			),
			self::CODE_TTL
		);

		wp_send_json_success(
			array(
				/* translators: %s: شماره همراه */
				'message' => sprintf( __( 'کد ۶ رقمی به %s پیامک شد.', 'arabook-core' ), arabook_to_persian_digits( $mobile ) ),
				'wait'    => self::RESEND_WAIT,
			)
		);
	}

	/**
	 * بررسی کد و ورود.
	 */
	public function ajax_verify() {
		check_ajax_referer( 'arabook_otp', 'nonce' );
		if ( ! self::enabled() ) {
			$this->fail( __( 'ورود با پیامک در حال حاضر فعال نیست.', 'arabook-core' ), 403 );
		}

		$mobile = arabook_normalize_mobile( isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '' );
		$code   = preg_replace( '/\D/', '', arabook_to_latin_digits( isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '' ) );
		if ( '' === $mobile || 6 !== strlen( $code ) ) {
			$this->fail( __( 'کد ۶ رقمی را کامل وارد کنید.', 'arabook-core' ) );
		}
		if ( ! self::hit( 'v|' . self::ip(), 30 ) ) {
			$this->fail( __( 'تعداد تلاش‌ها زیاد بود. لطفاً بعداً دوباره تلاش کنید.', 'arabook-core' ), 429 );
		}

		$state_key = 'arabook_otp_' . self::key( $mobile );
		$state     = get_transient( $state_key );
		if ( ! is_array( $state ) || time() > (int) $state['until'] ) {
			delete_transient( $state_key );
			$this->fail( __( 'کد منقضی شده است. دوباره کد بگیرید.', 'arabook-core' ) );
		}

		if ( ! hash_equals( (string) $state['hash'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) . $mobile ) ) ) {
			$state['tries'] = (int) $state['tries'] + 1;
			if ( $state['tries'] >= self::MAX_TRIES ) {
				delete_transient( $state_key );
				$this->fail( __( 'کد چند بار اشتباه وارد شد. دوباره کد بگیرید.', 'arabook-core' ) );
			}
			set_transient( $state_key, $state, max( 1, (int) $state['until'] - time() ) );
			$this->fail( __( 'کد واردشده درست نیست.', 'arabook-core' ) );
		}
		delete_transient( $state_key );

		$user = self::find_or_create_user( $mobile );
		if ( is_wp_error( $user ) ) {
			$this->fail( $user->get_error_message(), 403 );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );

		$redirect = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';
		wp_send_json_success(
			array(
				'redirect' => wp_validate_redirect( $redirect, wc_get_page_permalink( 'myaccount' ) ),
			)
		);
	}

	/**
	 * یافتن کاربر با شماره تأییدشده یا ساخت مشتری جدید.
	 *
	 * @param string $mobile شماره تأییدشده.
	 * @return \WP_User|\WP_Error
	 */
	private static function find_or_create_user( $mobile ) {
		$users = get_users(
			array(
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $mobile, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 2,
			)
		);
		if ( 1 === count( $users ) ) {
			$user = $users[0];
			if ( user_can( $user, 'edit_posts' ) ) {
				return new \WP_Error( 'arabook_staff', __( 'این حساب فقط با نام کاربری و گذرواژه وارد می‌شود.', 'arabook-core' ) );
			}
			return $user;
		}
		if ( count( $users ) > 1 ) {
			return new \WP_Error( 'arabook_dupe', __( 'این شماره به بیش از یک حساب متصل است. لطفاً با پشتیبانی تماس بگیرید.', 'arabook-core' ) );
		}

		if ( ! arabook_get_option( 'otp_allow_register', 1 ) ) {
			return new \WP_Error( 'arabook_no_register', __( 'حسابی با این شماره پیدا نشد. با ایمیل و گذرواژه وارد شوید.', 'arabook-core' ) );
		}

		$login = 'u' . strtolower( wp_generate_password( 10, false ) );
		while ( username_exists( $login ) ) {
			$login = 'u' . strtolower( wp_generate_password( 10, false ) );
		}
		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 32, true, true ),
				'user_email'   => '',
				'display_name' => __( 'کاربر آرابوک', 'arabook-core' ),
				'role'         => get_role( 'customer' ) ? 'customer' : get_option( 'default_role', 'subscriber' ),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new \WP_Error( 'arabook_create', __( 'ساخت حساب انجام نشد. لطفاً دوباره تلاش کنید.', 'arabook-core' ) );
		}
		update_user_meta( $user_id, self::META, $mobile );
		update_user_meta( $user_id, 'billing_phone', $mobile );

		/**
		 * پس از ساخت مشتری با شماره همراه.
		 *
		 * @param int    $user_id شناسه کاربر.
		 * @param string $mobile  شماره تأییدشده.
		 */
		do_action( 'arabook_customer_created_by_mobile', $user_id, $mobile );
		return get_userdata( $user_id );
	}

	/**
	 * نمایش شماره تأییدشده در پروفایل کاربر (فقط‌خواندنی).
	 *
	 * @param \WP_User $user کاربر.
	 */
	public function profile_field( $user ) {
		$mobile = get_user_meta( $user->ID, self::META, true );
		if ( ! $mobile || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		echo '<h2>' . esc_html__( 'آرابوک', 'arabook-core' ) . '</h2><table class="form-table" role="presentation"><tr><th>' . esc_html__( 'شماره همراه تأییدشده', 'arabook-core' ) . '</th><td><code dir="ltr">' . esc_html( $mobile ) . '</code></td></tr></table>';
	}
}
