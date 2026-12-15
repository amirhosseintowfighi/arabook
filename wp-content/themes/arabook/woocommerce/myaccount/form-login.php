<?php
/**
 * فرم ورود و عضویت آرابوک: یک کارت شیشه‌ای با دو زبانه «ورود» و «عضویت».
 *
 * بازنویسی قالب woocommerce/templates/myaccount/form-login.php؛ همه هوک‌ها، نام فیلدها،
 * nonceها و کلاس‌های ووکامرس حفظ شده‌اند تا افزونه‌ها (کپچا، ورود با موبایل و …) کار کنند.
 * بدون جاوااسکریپت هر دو فرم زیر هم نمایش داده می‌شوند.
 *
 * @package AraBook\Theme
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;

$arabook_can_register = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- فقط انتخاب زبانه فعال پس از ارسال ناموفق فرم عضویت.
$arabook_active = ( $arabook_can_register && isset( $_POST['register'] ) ) ? 'register' : 'login';
// phpcs:ignore WordPress.Security.NonceVerification.Missing
$arabook_posted = isset( $_POST['login'] ) || isset( $_POST['register'] );
// ورود با پیامک و گوگل از افزونه آرابوک (اگر فعال و پیکربندی شده باشند).
$arabook_otp    = class_exists( '\AraBook\Core\Otp_Login' ) && \AraBook\Core\Otp_Login::enabled();
$arabook_google = class_exists( '\AraBook\Core\Google_Login' ) && \AraBook\Core\Google_Login::enabled();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$arabook_redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';

do_action( 'woocommerce_before_customer_login_form' ); ?>

<div class="ab-auth__card" id="customer_login" data-ab-tabs="<?php echo esc_attr( $arabook_active ); ?>">
	<div class="ab-auth__intro">
		<span class="ab-auth__mark" aria-hidden="true"><?php echo arabook_icon( 'sparkle', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<h2 class="ab-auth__title"><?php echo $arabook_otp ? esc_html__( 'ورود یا ثبت‌نام', 'arabook' ) : esc_html__( 'به آرابوک خوش آمدید', 'arabook' ); ?></h2>
		<p class="ab-auth__lead">
			<?php
			if ( $arabook_otp ) {
				esc_html_e( 'شماره همراهتان را وارد کنید؛ کد تأیید برایتان پیامک می‌شود.', 'arabook' );
			} else {
				echo $arabook_can_register
					? esc_html__( 'وارد حساب خود شوید یا در چند ثانیه عضو شوید.', 'arabook' )
					: esc_html__( 'برای پیگیری سفارش‌ها و دسترسی به خریدهایتان وارد شوید.', 'arabook' );
			}
			?>
		</p>
	</div>

	<?php
	if ( $arabook_otp ) {
		\AraBook\Core\Otp_Login::render_form( $arabook_redirect );
		if ( $arabook_google ) {
			echo '<p class="ab-auth__or"><span>' . esc_html__( 'یا', 'arabook' ) . '</span></p>';
			\AraBook\Core\Google_Login::render_button( $arabook_redirect );
		}
		echo '<details class="ab-auth__more"' . ( $arabook_posted ? ' open' : '' ) . '><summary>' . esc_html__( 'ورود با ایمیل و گذرواژه', 'arabook' ) . '</summary>';
	}
	?>

	<?php if ( $arabook_can_register ) : ?>
		<div class="ab-auth__tabs" role="tablist" aria-label="<?php esc_attr_e( 'ورود یا عضویت', 'arabook' ); ?>" hidden>
			<button type="button" class="ab-auth__tab" role="tab" id="ab-auth-tab-login" aria-controls="ab-auth-login" data-ab-tab="login"><?php esc_html_e( 'Login', 'woocommerce' ); ?></button>
			<button type="button" class="ab-auth__tab" role="tab" id="ab-auth-tab-register" aria-controls="ab-auth-register" data-ab-tab="register"><?php esc_html_e( 'Register', 'woocommerce' ); ?></button>
		</div>
	<?php endif; ?>

	<section class="ab-auth__panel" id="ab-auth-login" data-ab-panel="login" <?php echo $arabook_can_register ? 'role="tabpanel" aria-labelledby="ab-auth-tab-login"' : 'aria-label="' . esc_attr__( 'Login', 'woocommerce' ) . '"'; ?>>
		<h3 class="ab-auth__panel-title"><?php esc_html_e( 'Login', 'woocommerce' ); ?></h3>

		<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>

			<?php do_action( 'woocommerce_login_form_start' ); ?>

			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="username"><?php esc_html_e( 'Username or email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized ?>
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
				<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
			</p>

			<?php do_action( 'woocommerce_login_form' ); ?>

			<div class="ab-auth__row">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
				</label>
				<p class="woocommerce-LostPassword lost_password">
					<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'woocommerce' ); ?></a>
				</p>
			</div>

			<p class="form-row ab-auth__submit">
				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
				<button type="submit" class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Log in', 'woocommerce' ); ?></button>
			</p>

			<?php do_action( 'woocommerce_login_form_end' ); ?>

		</form>

		<?php if ( $arabook_can_register ) : ?>
			<p class="ab-auth__switch"><?php esc_html_e( 'حساب ندارید؟', 'arabook' ); ?> <button type="button" class="ab-auth__link" data-ab-tab="register"><?php esc_html_e( 'عضو شوید', 'arabook' ); ?></button></p>
		<?php endif; ?>
	</section>

	<?php if ( $arabook_can_register ) : ?>
		<section class="ab-auth__panel" id="ab-auth-register" data-ab-panel="register" role="tabpanel" aria-labelledby="ab-auth-tab-register">
			<h3 class="ab-auth__panel-title"><?php esc_html_e( 'Register', 'woocommerce' ); ?></h3>

			<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >

				<?php do_action( 'woocommerce_register_form_start' ); ?>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_username"><?php esc_html_e( 'Username', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized ?>
					</p>
				<?php endif; ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="reg_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" required aria-required="true" /><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized ?>
				</p>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" />
					</p>
				<?php else : ?>
					<p class="ab-auth__note"><?php esc_html_e( 'A link to set a new password will be sent to your email address.', 'woocommerce' ); ?></p>
				<?php endif; ?>

				<?php do_action( 'woocommerce_register_form' ); ?>

				<p class="woocommerce-form-row form-row ab-auth__submit">
					<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
					<button type="submit" class="woocommerce-Button woocommerce-button button<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?> woocommerce-form-register__submit" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>"><?php esc_html_e( 'Register', 'woocommerce' ); ?></button>
				</p>

				<?php do_action( 'woocommerce_register_form_end' ); ?>

			</form>

			<p class="ab-auth__switch"><?php esc_html_e( 'قبلاً عضو شده‌اید؟', 'arabook' ); ?> <button type="button" class="ab-auth__link" data-ab-tab="login"><?php esc_html_e( 'وارد شوید', 'arabook' ); ?></button></p>
		</section>
	<?php endif; ?>

	<?php
	if ( $arabook_otp ) {
		echo '</details>';
	} elseif ( $arabook_google ) {
		echo '<p class="ab-auth__or"><span>' . esc_html__( 'یا', 'arabook' ) . '</span></p>';
		\AraBook\Core\Google_Login::render_button( $arabook_redirect );
	}
	?>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
