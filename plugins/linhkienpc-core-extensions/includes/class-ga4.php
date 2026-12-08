<?php
/**
 * Module Google Analytics 4 (GA4).
 *
 * Tự động xuất mã theo dõi Google Analytics 4 (gtag.js) vào phần <head>
 * khi quản trị viên đã nhập GA4 Measurement ID hợp lệ (định dạng G-XXXXXXXXXX).
 * Không bao giờ chạy trong trang quản trị WP Admin hay các yêu cầu AJAX/REST/Cron.
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp chèn thẻ Google Analytics 4 (gtag.js) chuẩn trên giao diện công khai.
 */
class LKP_Core_GA4 {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_GA4|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp GA4.
	 *
	 * @return LKP_Core_GA4
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: gắn vào wp_head với độ ưu tiên cao (1) để đo sớm nhất.
	 */
	private function __construct() {
		add_action( 'wp_head', array( $this, 'output_gtag_script' ), 1 );
	}

	/**
	 * Kiểm tra ngữ cảnh hiện tại có phải trang HTML công khai hợp lệ hay không.
	 *
	 * @return bool
	 */
	private function is_public_frontend() {
		if (
			is_admin()
			|| wp_doing_ajax()
			|| wp_doing_cron()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| is_feed()
			|| is_embed()
			|| is_robots()
			|| is_trackback()
			|| is_customize_preview()
		) {
			return false;
		}
		return true;
	}

	/**
	 * Xuất đoạn mã Google Analytics 4 (gtag.js) nếu Measurement ID hợp lệ.
	 *
	 * @return void
	 */
	public function output_gtag_script() {
		if ( ! $this->is_public_frontend() ) {
			return;
		}

		$measurement_id = trim( (string) LKP_Core_Settings::get( 'ga4_measurement_id', '' ) );

		// Chỉ xuất script khi khớp chuẩn định dạng GA4: G-XXXXXXXXXX.
		if ( '' === $measurement_id || ! preg_match( '/^G-[A-Z0-9]+$/i', $measurement_id ) ) {
			return;
		}

		$script_src = 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $measurement_id );
		?>
		<!-- Google Analytics 4 (LINHKIENPC Core & AI Extensions) -->
		<script async src="<?php echo esc_url( $script_src ); ?>"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', <?php echo wp_json_encode( $measurement_id ); ?>);
		</script>
		<!-- /Google Analytics 4 -->
		<?php
	}
}
