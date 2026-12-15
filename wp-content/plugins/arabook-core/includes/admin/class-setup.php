<?php
/**
 * ابزار راه‌اندازی اولیه: ساخت صفحه‌ها، منوها، صفحه اصلی المنتوری و رنگ‌های سراسری.
 *
 * همه عملیات تکرارپذیر (idempotent) است: صفحه‌ای که قبلاً ساخته شده دوباره ساخته نمی‌شود
 * و محتوای موجود هرگز بازنویسی نمی‌شود، مگر گزینه مربوط صریحاً انتخاب شود.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Setup.
 */
class Setup {

	const ACTION = 'arabook_run_setup';
	const OPTION = 'arabook_setup_pages';

	/**
	 * پالت رنگ برند.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function palette() {
		return array(
			'primary'   => array( __( 'سبز سدری (اصلی)', 'arabook-core' ), '#526653' ),
			'secondary' => array( __( 'آبی نفتی', 'arabook-core' ), '#315C65' ),
			'text'      => array( __( 'زغالی (متن)', 'arabook-core' ), '#403F38' ),
			'accent'    => array( __( 'تراکوتا (تأکید)', 'arabook-core' ), '#A66F53' ),
		);
	}

	/**
	 * رنگ‌های سفارشی برند.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function custom_colors() {
		return array(
			'ab_cream' => array( __( 'کرم گرم', 'arabook-core' ), '#E9E0D0' ),
			'ab_beige' => array( __( 'بژ ملایم', 'arabook-core' ), '#C5B99F' ),
			'ab_olive' => array( __( 'سبز زیتونی', 'arabook-core' ), '#85845F' ),
			'ab_gold'  => array( __( 'طلایی ملایم', 'arabook-core' ), '#D6B88C' ),
			'ab_paper' => array( __( 'کاغذی (پس‌زمینه کارت)', 'arabook-core' ), '#FBF8F2' ),
		);
	}

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * زیرمنوی راه‌اندازی.
	 */
	public function menu() {
		add_submenu_page(
			Settings::PAGE,
			__( 'راه‌اندازی آرابوک', 'arabook-core' ),
			__( 'راه‌اندازی', 'arabook-core' ),
			'manage_options',
			'arabook-setup',
			array( $this, 'render' )
		);
	}

	/**
	 * صفحه راه‌اندازی.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسی به این صفحه را ندارید.', 'arabook-core' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فقط نمایش پیام.
		$done = isset( $_GET['arabook_done'] ) ? sanitize_key( wp_unslash( $_GET['arabook_done'] ) ) : '';
		$log  = get_transient( 'arabook_setup_log_' . get_current_user_id() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'راه‌اندازی آرابوک', 'arabook-core' ); ?></h1>
			<?php if ( '1' === $done && is_array( $log ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'راه‌اندازی انجام شد:', 'arabook-core' ); ?></p><ul style="list-style:disc;padding-inline-start:2em">
					<?php foreach ( $log as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul></div>
				<?php delete_transient( 'arabook_setup_log_' . get_current_user_id() ); ?>
			<?php endif; ?>

			<p><?php esc_html_e( 'این ابزار صفحه‌های لازم را با متن نمونه مشخص‌شده می‌سازد. متن‌های داخل [کروشه] نمونه‌اند و پیش از انتشار عمومی سایت باید با متن واقعی و تأییدشده جایگزین شوند. صفحه‌ها و منوهای موجود حذف یا بازنویسی نمی‌شوند.', 'arabook-core' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'کارهای راه‌اندازی', 'arabook-core' ); ?></legend>
					<p><label><input type="checkbox" name="tasks[]" value="pages" checked> <?php esc_html_e( 'ساخت صفحه‌های خانه، درباره ما، تماس با ما، پرسش‌های متداول، قوانین، حریم خصوصی و صفحه‌های ووکامرس', 'arabook-core' ); ?></label></p>
					<p><label><input type="checkbox" name="tasks[]" value="front" checked> <?php esc_html_e( 'تنظیم صفحه «خانه» به‌عنوان صفحه اصلی سایت', 'arabook-core' ); ?></label></p>
					<p><label><input type="checkbox" name="tasks[]" value="menus" checked> <?php esc_html_e( 'ساخت منوی اصلی و منوی پانوشت (اگر هنوز منویی به آن جایگاه‌ها اختصاص نیافته)', 'arabook-core' ); ?></label></p>
					<p><label><input type="checkbox" name="tasks[]" value="elementor" <?php checked( defined( 'ELEMENTOR_VERSION' ) ); ?> <?php disabled( ! defined( 'ELEMENTOR_VERSION' ) ); ?>> <?php esc_html_e( 'ساخت چیدمان المنتوری صفحه خانه و تنظیم رنگ‌ها و فونت سراسری المنتور مطابق برند', 'arabook-core' ); ?></label>
						<?php if ( ! defined( 'ELEMENTOR_VERSION' ) ) : ?>
							<span class="description"><?php esc_html_e( '(المنتور فعال نیست)', 'arabook-core' ); ?></span>
						<?php endif; ?>
					</p>
					<p><label><input type="checkbox" name="tasks[]" value="classic_checkout"> <?php esc_html_e( 'تبدیل صفحه‌های سبد خرید و تسویه‌حساب به نسخه کلاسیک (شورت‌کد) — سازگاری بیشتر با درگاه‌ها و افزونه‌های ایرانی', 'arabook-core' ); ?></label></p>
				</fieldset>
				<?php submit_button( __( 'اجرای راه‌اندازی', 'arabook-core' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * پردازش فرم.
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'شما اجازه انجام این کار را ندارید.', 'arabook-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );

		$tasks = isset( $_POST['tasks'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['tasks'] ) ) : array();
		$log   = $this->run( $tasks );

		set_transient( 'arabook_setup_log_' . get_current_user_id(), $log, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=arabook-setup&arabook_done=1' ) );
		exit;
	}

	/**
	 * اجرای کارها (از WP-CLI هم قابل فراخوانی است).
	 *
	 * @param string[] $tasks کارها.
	 * @return string[] گزارش.
	 */
	public function run( $tasks ) {
		$log = array();
		if ( in_array( 'pages', $tasks, true ) ) {
			$log = array_merge( $log, $this->create_pages() );
		}
		if ( in_array( 'classic_checkout', $tasks, true ) ) {
			$log = array_merge( $log, $this->classic_checkout() );
		}
		if ( in_array( 'front', $tasks, true ) ) {
			$log = array_merge( $log, $this->set_front_page() );
		}
		if ( in_array( 'menus', $tasks, true ) ) {
			$log = array_merge( $log, $this->create_menus() );
		}
		if ( in_array( 'elementor', $tasks, true ) && defined( 'ELEMENTOR_VERSION' ) ) {
			$log = array_merge( $log, $this->elementor_home(), $this->elementor_kit() );
		}
		if ( ! $log ) {
			$log[] = __( 'کاری انتخاب نشده بود.', 'arabook-core' );
		}
		return $log;
	}

	/**
	 * تعریف صفحه‌ها.
	 *
	 * @return array<string,array{title:string,slug:string,content:string}>
	 */
	private function page_definitions() {
		$ph = static function ( $text ) {
			return '<!-- wp:paragraph --><p>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
		};
		$h2 = static function ( $text ) {
			return '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $text ) . '</h2><!-- /wp:heading -->';
		};
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		$faq  = static function ( $question, $answer ) {
			return '<!-- wp:details --><details class="wp-block-details"><summary>' . esc_html( $question ) . '</summary><!-- wp:paragraph --><p>' . esc_html( $answer ) . '</p><!-- /wp:paragraph --></details><!-- /wp:details -->';
		};

		return array(
			'home'    => array(
				'title'   => __( 'خانه', 'arabook-core' ),
				'slug'    => 'home',
				'content' => '<!-- wp:shortcode -->[arabook_banner title="' . esc_attr__( '«عنوان بنر — جایگزین کنید»', 'arabook-core' ) . '" text="' . esc_attr__( '«متن کوتاه بنر — جایگزین کنید»', 'arabook-core' ) . '" button="' . esc_attr__( 'مشاهده فروشگاه', 'arabook-core' ) . '" url="' . esc_url( $shop ) . '"]<!-- /wp:shortcode -->'
					. '<!-- wp:shortcode -->[arabook_categories title="' . esc_attr__( 'دسته‌بندی‌های اصلی', 'arabook-core' ) . '"]<!-- /wp:shortcode -->'
					. '<!-- wp:shortcode -->[arabook_products source="new" title="' . esc_attr__( 'تازه‌ترین کتاب‌ها', 'arabook-core' ) . '" limit="8"]<!-- /wp:shortcode -->'
					. '<!-- wp:shortcode -->[arabook_products source="new" format="audio" title="' . esc_attr__( 'کتاب‌های صوتی', 'arabook-core' ) . '" limit="4"]<!-- /wp:shortcode -->'
					. $h2( __( 'درباره آرابوک', 'arabook-core' ) )
					. $ph( __( '[متن معرفی فروشگاه — جایگزین کنید. در دو یا سه جمله بگویید آرابوک چه کتاب‌هایی عرضه می‌کند و چه چیزی آن را متمایز می‌کند.]', 'arabook-core' ) ),
			),
			'about'   => array(
				'title'   => __( 'درباره ما', 'arabook-core' ),
				'slug'    => 'about',
				'content' => $ph( __( '[متن نمونه — جایگزین کنید] داستان آرابوک، هدف فروشگاه و معرفی تیم را اینجا بنویسید.', 'arabook-core' ) )
					. $h2( __( 'چرا آرابوک؟', 'arabook-core' ) )
					. $ph( __( '[متن نمونه — جایگزین کنید] ویژگی‌های واقعی خدمات خود را بنویسید؛ از ادعاهایی که قابل اثبات نیستند پرهیز کنید.', 'arabook-core' ) ),
			),
			'contact' => array(
				'title'   => __( 'تماس با ما', 'arabook-core' ),
				'slug'    => 'contact',
				'content' => $ph( __( 'برای پیگیری سفارش، پرسش درباره کتاب‌ها یا همکاری از راه‌های زیر با ما در ارتباط باشید.', 'arabook-core' ) )
					. '<!-- wp:shortcode -->[arabook_store_info]<!-- /wp:shortcode -->'
					. '<!-- wp:shortcode -->[arabook_social labels="yes"]<!-- /wp:shortcode -->',
			),
			'faq'     => array(
				'title'   => __( 'پرسش‌های متداول', 'arabook-core' ),
				'slug'    => 'faq',
				'content' => $ph( __( '[پاسخ‌ها نمونه‌اند — پس از قطعی‌شدن روش ارسال، مرجوعی و تحویل کتاب صوتی جایگزین کنید.]', 'arabook-core' ) )
					. $faq( __( 'سفارش من چه زمانی ارسال می‌شود؟', 'arabook-core' ), __( '[پاسخ نمونه — زمان آماده‌سازی و ارسال را بنویسید.]', 'arabook-core' ) )
					. $faq( __( 'هزینه ارسال چقدر است؟', 'arabook-core' ), __( '[پاسخ نمونه — روش‌ها و هزینه‌های ارسال را بنویسید.]', 'arabook-core' ) )
					. $faq( __( 'کتاب صوتی را چگونه دریافت می‌کنم؟', 'arabook-core' ), __( '[پاسخ نمونه — شیوه تحویل کتاب صوتی را پس از قطعی‌شدن بنویسید.]', 'arabook-core' ) )
					. $faq( __( 'آیا امکان مرجوع‌کردن کتاب وجود دارد؟', 'arabook-core' ), __( '[پاسخ نمونه — مطابق صفحه قوانین و مقررات بنویسید.]', 'arabook-core' ) )
					. $faq( __( 'چگونه سفارشم را پیگیری کنم؟', 'arabook-core' ), __( 'پس از ورود به حساب کاربری، در بخش «سفارش‌ها» وضعیت همه سفارش‌های خود را می‌بینید.', 'arabook-core' ) ),
			),
			'terms'   => array(
				'title'   => __( 'قوانین و مقررات', 'arabook-core' ),
				'slug'    => 'terms',
				'content' => $ph( __( '[این صفحه پیش‌نویس است و باید پیش از انتشار با متن حقوقی بازبینی‌شده جایگزین شود.]', 'arabook-core' ) )
					. $h2( __( 'شرایط خرید', 'arabook-core' ) ) . $ph( __( '[متن نمونه — جایگزین کنید]', 'arabook-core' ) )
					. $h2( __( 'ارسال و تحویل', 'arabook-core' ) ) . $ph( __( '[متن نمونه — جایگزین کنید]', 'arabook-core' ) )
					. $h2( __( 'مرجوعی و بازپرداخت', 'arabook-core' ) ) . $ph( __( '[متن نمونه — سیاست مرجوعی کالای فیزیکی و محصول دیجیتال را جداگانه بنویسید.]', 'arabook-core' ) )
					. $h2( __( 'کتاب صوتی و حقوق انتشار', 'arabook-core' ) ) . $ph( __( '[متن نمونه — محدودیت‌های استفاده از فایل صوتی و حقوق ناشر را بنویسید.]', 'arabook-core' ) ),
			),
			'privacy' => array(
				'title'   => __( 'حریم خصوصی', 'arabook-core' ),
				'slug'    => 'privacy',
				'content' => $ph( __( '[این صفحه پیش‌نویس است و باید پیش از انتشار بازبینی شود.]', 'arabook-core' ) )
					. $h2( __( 'چه اطلاعاتی جمع‌آوری می‌شود', 'arabook-core' ) ) . $ph( __( 'نام، شماره تماس، ایمیل و نشانی پستی برای پردازش و ارسال سفارش. اطلاعات کارت بانکی در این سایت ذخیره نمی‌شود و پرداخت در صفحه درگاه بانک انجام می‌شود.', 'arabook-core' ) )
					. $h2( __( 'کوکی‌ها', 'arabook-core' ) ) . $ph( __( '[متن نمونه — کوکی‌های سبد خرید، ورود و هر ابزار آماری که استفاده می‌کنید را فهرست کنید.]', 'arabook-core' ) )
					. $h2( __( 'تماس درباره حریم خصوصی', 'arabook-core' ) ) . $ph( __( '[متن نمونه — راه ارتباطی را بنویسید.]', 'arabook-core' ) ),
			),
		);
	}

	/**
	 * ساخت صفحه‌ها.
	 *
	 * @return string[]
	 */
	private function create_pages() {
		$log   = array();
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		// صفحه‌های ووکامرس با ابزار خود ووکامرس.
		if ( class_exists( 'WC_Install' ) ) {
			\WC_Install::create_pages();
			$log[] = __( 'صفحه‌های فروشگاه، سبد خرید، تسویه‌حساب و حساب کاربری ووکامرس بررسی/ساخته شد.', 'arabook-core' );
		}

		foreach ( $this->page_definitions() as $key => $page ) {
			$existing = isset( $saved[ $key ] ) ? get_post( (int) $saved[ $key ] ) : null;
			if ( 'privacy' === $key && ! $existing ) {
				$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
				$existing   = $privacy_id ? get_post( $privacy_id ) : null;
			}
			if ( ! $existing ) {
				$existing = get_page_by_path( $page['slug'] );
			}
			if ( $existing && 'trash' !== $existing->post_status ) {
				$saved[ $key ] = $existing->ID;
				/* translators: %s: عنوان صفحه */
				$log[] = sprintf( __( 'صفحه «%s» از قبل وجود داشت و تغییری نکرد.', 'arabook-core' ), get_the_title( $existing ) );
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => $page['content'],
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				/* translators: 1: عنوان 2: خطا */
				$log[] = sprintf( __( 'ساخت صفحه «%1$s» ناموفق بود: %2$s', 'arabook-core' ), $page['title'], $id->get_error_message() );
				continue;
			}
			$saved[ $key ] = $id;
			if ( 'privacy' === $key ) {
				update_option( 'wp_page_for_privacy_policy', $id );
			}
			if ( 'terms' === $key && ! get_option( 'woocommerce_terms_page_id' ) ) {
				update_option( 'woocommerce_terms_page_id', $id );
			}
			/* translators: %s: عنوان صفحه */
			$log[] = sprintf( __( 'صفحه «%s» ساخته شد.', 'arabook-core' ), $page['title'] );
		}
		update_option( self::OPTION, $saved, false );
		return $log;
	}

	/**
	 * تبدیل سبد و تسویه‌حساب به شورت‌کد کلاسیک (فقط با انتخاب صریح مدیر).
	 *
	 * @return string[]
	 */
	private function classic_checkout() {
		$log = array();
		$map = array(
			'woocommerce_cart_page_id'     => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
			'woocommerce_checkout_page_id' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
		);
		foreach ( $map as $option => $content ) {
			$page_id = (int) get_option( $option );
			if ( ! $page_id || ! get_post( $page_id ) ) {
				continue;
			}
			$current = (string) get_post_field( 'post_content', $page_id );
			if ( false !== strpos( $current, '[woocommerce_' ) ) {
				continue;
			}
			// نسخه قبلی در «نسخه‌های ذخیره‌شده» وردپرس می‌ماند و قابل بازگردانی است.
			wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => $content,
				)
			);
			/* translators: %s: عنوان صفحه */
			$log[] = sprintf( __( 'صفحه «%s» به نسخه کلاسیک (شورت‌کد) تبدیل شد.', 'arabook-core' ), get_the_title( $page_id ) );
		}
		if ( ! $log ) {
			$log[] = __( 'صفحه‌های سبد و تسویه‌حساب از قبل کلاسیک بودند.', 'arabook-core' );
		}
		return $log;
	}

	/**
	 * تنظیم صفحه اصلی.
	 *
	 * @return string[]
	 */
	private function set_front_page() {
		$saved = get_option( self::OPTION, array() );
		$home  = isset( $saved['home'] ) ? (int) $saved['home'] : 0;
		if ( ! $home || ! get_post( $home ) ) {
			return array( __( 'صفحه «خانه» پیدا نشد؛ ابتدا گزینه ساخت صفحه‌ها را اجرا کنید.', 'arabook-core' ) );
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		return array( __( 'صفحه «خانه» به‌عنوان صفحه اصلی تنظیم شد.', 'arabook-core' ) );
	}

	/**
	 * ساخت منوها.
	 *
	 * @return string[]
	 */
	private function create_menus() {
		$log       = array();
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations = is_array( $locations ) ? $locations : array();
		$saved     = get_option( self::OPTION, array() );
		$page_item = static function ( $menu_id, $key, $position ) use ( $saved ) {
			if ( empty( $saved[ $key ] ) || ! get_post( (int) $saved[ $key ] ) ) {
				return;
			}
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-object-id' => (int) $saved[ $key ],
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $position,
				)
			);
		};
		$term_item = static function ( $menu_id, $slug, $taxonomy, $position ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				return;
			}
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-object-id' => $term->term_id,
					'menu-item-object'    => $taxonomy,
					'menu-item-type'      => 'taxonomy',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $position,
				)
			);
		};

		if ( empty( $locations['primary'] ) ) {
			$menu_id = wp_create_nav_menu( __( 'منوی اصلی آرابوک', 'arabook-core' ) );
			if ( ! is_wp_error( $menu_id ) ) {
				$shop_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
				if ( $shop_id > 0 ) {
					wp_update_nav_menu_item(
						$menu_id,
						0,
						array(
							'menu-item-object-id' => $shop_id,
							'menu-item-object'    => 'page',
							'menu-item-type'      => 'post_type',
							'menu-item-status'    => 'publish',
							'menu-item-title'     => __( 'فروشگاه', 'arabook-core' ),
							'menu-item-position'  => 1,
						)
					);
				}
				$term_item( $menu_id, 'printed', 'book_format', 2 );
				$term_item( $menu_id, 'audio', 'book_format', 3 );
				$page_item( $menu_id, 'about', 4 );
				$page_item( $menu_id, 'contact', 5 );
				$locations['primary'] = $menu_id;
				$log[]                = __( 'منوی اصلی ساخته و به جایگاه «منوی اصلی» اختصاص یافت.', 'arabook-core' );
			}
		} else {
			$log[] = __( 'جایگاه منوی اصلی از قبل منو داشت و تغییری نکرد.', 'arabook-core' );
		}

		if ( empty( $locations['footer'] ) ) {
			$menu_id = wp_create_nav_menu( __( 'منوی پانوشت آرابوک', 'arabook-core' ) );
			if ( ! is_wp_error( $menu_id ) ) {
				$page_item( $menu_id, 'faq', 1 );
				$page_item( $menu_id, 'terms', 2 );
				$page_item( $menu_id, 'privacy', 3 );
				$page_item( $menu_id, 'contact', 4 );
				$locations['footer'] = $menu_id;
				$log[]               = __( 'منوی پانوشت ساخته شد.', 'arabook-core' );
			}
		} else {
			$log[] = __( 'جایگاه منوی پانوشت از قبل منو داشت و تغییری نکرد.', 'arabook-core' );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		return $log;
	}

	/**
	 * شناسه یکتای عنصر المنتور.
	 *
	 * @return string
	 */
	private function eid() {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}

	/**
	 * یک بخش تک‌ستونه المنتور (section/column؛ سازگار با همه نسخه‌ها).
	 *
	 * @param array $widgets ابزارک‌ها.
	 * @param array $settings تنظیمات بخش.
	 * @return array
	 */
	private function section( $widgets, $settings = array() ) {
		return array(
			'id'       => $this->eid(),
			'elType'   => 'section',
			'settings' => array_merge( array( 'gap' => 'no' ), $settings ),
			'elements' => array(
				array(
					'id'       => $this->eid(),
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => $widgets,
				),
			),
		);
	}

	/**
	 * یک ابزارک.
	 *
	 * @param string $type     نوع.
	 * @param array  $settings تنظیمات.
	 * @return array
	 */
	private function widget( $type, $settings ) {
		return array(
			'id'         => $this->eid(),
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => $settings,
			'elements'   => array(),
		);
	}

	/**
	 * ساخت چیدمان المنتوری صفحه خانه (فقط اگر صفحه هنوز با المنتور ویرایش نشده باشد).
	 *
	 * @return string[]
	 */
	private function elementor_home() {
		$saved = get_option( self::OPTION, array() );
		$home  = isset( $saved['home'] ) ? (int) $saved['home'] : 0;
		if ( ! $home || ! get_post( $home ) ) {
			return array( __( 'صفحه «خانه» پیدا نشد؛ چیدمان المنتور ساخته نشد.', 'arabook-core' ) );
		}
		if ( get_post_meta( $home, '_elementor_data', true ) ) {
			return array( __( 'صفحه «خانه» از قبل با المنتور ویرایش شده بود و تغییری نکرد.', 'arabook-core' ) );
		}

		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		$audio    = get_term_by( 'slug', 'audio', 'book_format' );
		$audio_url = $audio ? get_term_link( $audio ) : $shop_url;
		$audio_url = is_wp_error( $audio_url ) ? $shop_url : $audio_url;
		$about_id  = isset( $saved['about'] ) ? (int) $saved['about'] : 0;

		$data = array(
			$this->section(
				array(
					$this->widget(
						'arabook-banners',
						array(
							'banners'      => array(
								array(
									'_id'     => $this->eid(),
									'eyebrow' => __( '[برچسب نمونه]', 'arabook-core' ),
									'title'   => __( '[عنوان بنر اول — جایگزین کنید]', 'arabook-core' ),
									'text'    => __( '[متن کوتاه بنر — جایگزین کنید]', 'arabook-core' ),
									'button'  => __( 'مشاهده فروشگاه', 'arabook-core' ),
									'url'     => array( 'url' => $shop_url ),
									'align'   => 'start',
								),
								array(
									'_id'     => $this->eid(),
									'eyebrow' => __( 'کتاب صوتی', 'arabook-core' ),
									'title'   => __( '[عنوان بنر دوم — جایگزین کنید]', 'arabook-core' ),
									'text'    => __( '[متن کوتاه بنر — جایگزین کنید]', 'arabook-core' ),
									'button'  => __( 'کتاب‌های صوتی', 'arabook-core' ),
									'url'     => array( 'url' => $audio_url ),
									'align'   => 'start',
								),
							),
							'style'        => 'glass',
							'height'       => 'md',
							'heading_tag'  => 'h2',
							'first_is_lcp' => 'yes',
						)
					),
				)
			),
			$this->section(
				array(
					$this->widget(
						'arabook-categories',
						array(
							'title'       => __( 'دسته‌بندی‌های اصلی', 'arabook-core' ),
							'heading_tag' => 'h2',
							'limit'       => 6,
							'hide_empty'  => 'yes',
							'more_text'   => __( 'همه کتاب‌ها', 'arabook-core' ),
							'more_url'    => array( 'url' => $shop_url ),
						)
					),
				)
			),
			$this->section(
				array(
					$this->widget(
						'arabook-products',
						array(
							'title'       => __( 'تازه‌ترین کتاب‌ها', 'arabook-core' ),
							'heading_tag' => 'h2',
							'source'      => 'new',
							'format'      => '',
							'limit'       => 8,
							'columns'     => 4,
							'more_text'   => __( 'مشاهده همه', 'arabook-core' ),
							'more_url'    => array( 'url' => $shop_url ),
						)
					),
				)
			),
			$this->section(
				array(
					$this->widget(
						'arabook-products',
						array(
							'title'       => __( 'کتاب‌های صوتی', 'arabook-core' ),
							'heading_tag' => 'h2',
							'source'      => 'new',
							'format'      => 'audio',
							'limit'       => 4,
							'columns'     => 4,
							'more_text'   => __( 'همه کتاب‌های صوتی', 'arabook-core' ),
							'more_url'    => array( 'url' => $audio_url ),
						)
					),
				)
			),
			$this->section(
				array(
					$this->widget(
						'heading',
						array(
							'title'       => __( 'درباره آرابوک', 'arabook-core' ),
							'header_size' => 'h2',
						)
					),
					$this->widget(
						'text-editor',
						array(
							'editor' => '<p>' . esc_html__( '[متن معرفی فروشگاه — جایگزین کنید. در دو یا سه جمله بگویید آرابوک چه کتاب‌هایی عرضه می‌کند و چه چیزی آن را متمایز می‌کند.]', 'arabook-core' ) . '</p>',
						)
					),
					$this->widget(
						'button',
						array(
							'text' => __( 'بیشتر درباره ما', 'arabook-core' ),
							'link' => array( 'url' => $about_id ? get_permalink( $about_id ) : home_url( '/' ) ),
						)
					),
				),
				array( 'css_classes' => 'arabook-intro-section' )
			),
			$this->section(
				array(
					$this->widget(
						'arabook-store-info',
						array(
							'title'       => __( 'در ارتباط باشید', 'arabook-core' ),
							'heading_tag' => 'h2',
							'fields'      => array( 'phone', 'mobile', 'email', 'address', 'hours' ),
							'show_icons'  => 'yes',
						)
					),
					$this->widget( 'arabook-social', array( 'show_labels' => 'yes' ) ),
					$this->widget( 'arabook-enamad', array() ),
				),
				array( 'css_classes' => 'arabook-contact-section' )
			),
		);

		update_post_meta( $home, '_elementor_edit_mode', 'builder' );
		update_post_meta( $home, '_elementor_template_type', 'wp-page' );
		update_post_meta( $home, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $home, '_wp_page_template', 'elementor_header_footer' );
		// wp_slash لازم است چون update_post_meta داده را unslash می‌کند.
		update_post_meta( $home, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		return array( __( 'چیدمان المنتوری صفحه «خانه» ساخته شد (بنرها، دسته‌ها، تازه‌ها، کتاب‌های صوتی، معرفی، تماس و اینماد).', 'arabook-core' ) );
	}

	/**
	 * تنظیم رنگ و تایپوگرافی سراسری کیت المنتور (ادغام، بدون حذف رنگ‌های دیگر).
	 *
	 * @return string[]
	 */
	private function elementor_kit() {
		$kit_id = (int) get_option( 'elementor_active_kit' );
		if ( ! $kit_id || ! get_post( $kit_id ) ) {
			return array( __( 'کیت فعال المنتور پیدا نشد؛ رنگ‌های سراسری را دستی از «تنظیمات سایت» المنتور وارد کنید.', 'arabook-core' ) );
		}
		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		$settings = is_array( $settings ) ? $settings : array();

		$system = array();
		foreach ( self::palette() as $id => $color ) {
			$system[] = array(
				'_id'   => $id,
				'title' => $color[0],
				'color' => $color[1],
			);
		}
		$settings['system_colors'] = $system;

		$custom = isset( $settings['custom_colors'] ) && is_array( $settings['custom_colors'] ) ? $settings['custom_colors'] : array();
		$ids    = wp_list_pluck( $custom, '_id' );
		foreach ( self::custom_colors() as $id => $color ) {
			if ( ! in_array( $id, $ids, true ) ) {
				$custom[] = array(
					'_id'   => $id,
					'title' => $color[0],
					'color' => $color[1],
				);
			}
		}
		$settings['custom_colors'] = $custom;

		$typo = array(
			array( 'primary', __( 'عنوان‌ها', 'arabook-core' ), '700' ),
			array( 'secondary', __( 'زیرعنوان', 'arabook-core' ), '600' ),
			array( 'text', __( 'متن', 'arabook-core' ), '400' ),
			array( 'accent', __( 'دکمه و تأکید', 'arabook-core' ), '600' ),
		);
		$settings['system_typography'] = array();
		foreach ( $typo as $t ) {
			$settings['system_typography'][] = array(
				'_id'                    => $t[0],
				'title'                  => $t[1],
				'typography_typography'  => 'custom',
				'typography_font_family' => 'Vazirmatn',
				'typography_font_weight' => $t[2],
			);
		}
		$settings['body_background_background'] = 'classic';
		$settings['body_background_color']      = '#F3EDE2';
		$settings['container_width']            = array(
			'unit' => 'px',
			'size' => 1240,
		);

		update_post_meta( $kit_id, '_elementor_page_settings', $settings );
		// رنگ‌ها و فونت‌های پیش‌فرض المنتور جای استایل قالب را نگیرند.
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		update_option( 'elementor_font_display', 'swap' );

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		return array( __( 'رنگ‌ها و فونت سراسری المنتور با پالت آرابوک هماهنگ شد.', 'arabook-core' ) );
	}
}
