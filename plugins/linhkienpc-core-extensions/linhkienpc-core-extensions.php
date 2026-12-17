<?php
/**
 * Plugin Name:       LINHKIENPC Core & AI Extensions
 * Plugin URI:        https://linhkienpc.id.vn
 * Description:       Đóng gói toàn bộ mã tùy biến giao diện LINHKIENPC (Hero Slider 4 bộ PC đồng bộ giá WooCommerce, điểm nhấn menu Build PC & Vệ sinh, nút nổi Zalo/Facebook, bài viết liên quan, form liên hệ 2 chiều, phân quyền tác giả sản phẩm), tích hợp Google Analytics 4 (GA4) và Chatbot AI tư vấn cấu hình PC sử dụng Google Gemini API.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nhóm NEXUS PC & LAB - Nguyễn Hoài Ân
 * Author URI:        https://linhkienpc.id.vn
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       linhkienpc-core-extensions
 *
 * Tệp khởi tạo chính của plugin LINHKIENPC Core & AI Extensions.
 * Nhiệm vụ: Khai báo thông tin plugin, chặn truy cập trực tiếp, định nghĩa hằng số đường dẫn
 * và nạp 5 module chức năng hướng đối tượng (OOP) trong thư mục includes/.
 *
 * @package LINHKIENPC_Core_Extensions
 */

// Chặn truy cập trực tiếp vào tệp PHP từ bên ngoài WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Khai báo các hằng số dùng chung trong toàn bộ plugin.
define( 'LKP_CORE_VERSION', '1.2.0' );
define( 'LKP_CORE_FILE', __FILE__ );
define( 'LKP_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LKP_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'LKP_CORE_BASENAME', plugin_basename( __FILE__ ) );

// Nạp các module thành phần của plugin.
require_once LKP_CORE_DIR . 'includes/class-settings.php';
require_once LKP_CORE_DIR . 'includes/class-ga4.php';
require_once LKP_CORE_DIR . 'includes/class-hero-specs.php';
require_once LKP_CORE_DIR . 'includes/class-floating-contact.php';
require_once LKP_CORE_DIR . 'includes/class-ai-chatbot.php';
require_once LKP_CORE_DIR . 'includes/class-related-posts.php';
require_once LKP_CORE_DIR . 'includes/class-contact-form.php';
require_once LKP_CORE_DIR . 'includes/class-admin-enhancements.php';

/**
 * Lớp điều phối trung tâm (Singleton) khởi chạy toàn bộ 5 module của plugin.
 */
final class LKP_Core_Extensions {

	/**
	 * Thể hiện duy nhất của lớp plugin.
	 *
	 * @var LKP_Core_Extensions|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của plugin (Singleton pattern).
	 *
	 * @return LKP_Core_Extensions
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: kích hoạt 5 module và đăng ký các hook tích hợp WordPress/WooCommerce.
	 */
	private function __construct() {
		LKP_Core_Settings::instance();
		LKP_Core_GA4::instance();
		LKP_Core_Hero_Specs::instance();
		LKP_Core_Floating_Contact::instance();
		LKP_Core_AI_Chatbot::instance();
		LKP_Core_Related_Posts::instance();
		LKP_Core_Contact_Form::instance();
		LKP_Core_Admin_Enhancements::instance();

		add_filter( 'plugin_action_links_' . LKP_CORE_BASENAME, array( $this, 'add_settings_action_link' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_hpos_compatibility' ) );
	}

	/**
	 * Khai báo tương thích với WooCommerce High-Performance Order Storage (HPOS).
	 *
	 * @return void
	 */
	public function declare_wc_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				LKP_CORE_FILE,
				true
			);
		}
	}

	/**
	 * Thêm liên kết nhanh "Cài đặt" ngay dưới tên plugin trên màn hình Danh sách Plugin.
	 *
	 * @param array<int, string> $links Danh sách liên kết mặc định.
	 * @return array<int, string>
	 */
	public function add_settings_action_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( LKP_Core_Settings::get_settings_url() ),
			esc_html__( 'Cài đặt', 'linhkienpc-core-extensions' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
}

/**
 * Hàm chạy khi kích hoạt plugin: khởi tạo cấu hình mặc định trong wp_options nếu chưa có.
 *
 * @return void
 */
function lkp_core_extensions_activate() {
	LKP_Core_Settings::seed_defaults();
	LKP_Core_AI_Chatbot::clear_catalog_cache();
}
register_activation_hook( __FILE__, 'lkp_core_extensions_activate' );

/**
 * Hàm chạy khi ngừng kích hoạt plugin: dọn cache tạm của danh mục sản phẩm AI.
 *
 * @return void
 */
function lkp_core_extensions_deactivate() {
	LKP_Core_AI_Chatbot::clear_catalog_cache();
}
register_deactivation_hook( __FILE__, 'lkp_core_extensions_deactivate' );

/**
 * Khởi chạy plugin sau khi WordPress và các plugin phụ thuộc (như WooCommerce) đã nạp xong.
 *
 * @return void
 */
function lkp_core_extensions_boot() {
	LKP_Core_Extensions::instance();
}
add_action( 'plugins_loaded', 'lkp_core_extensions_boot', 15 );
