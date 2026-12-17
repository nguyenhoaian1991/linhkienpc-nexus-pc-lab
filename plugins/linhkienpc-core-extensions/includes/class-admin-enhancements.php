<?php
/**
 * Module Tiện ích Quản trị (Bật phân công Tác giả cho Sản phẩm WooCommerce).
 *
 * - Bổ sung hỗ trợ 'author' cho post type 'product' để quản trị viên phân bổ
 *   tác giả sản phẩm qua Bulk Edit / Quick Edit / REST API mà không ảnh hưởng slug, SEO hay giá.
 * - Hiển thị cột 'Tác giả' rõ ràng trong WP Admin -> Sản phẩm -> Tất cả sản phẩm.
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp mở rộng hỗ trợ Tác giả cho Sản phẩm WooCommerce trong WP Admin.
 */
class LKP_Core_Admin_Enhancements {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Admin_Enhancements|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp.
	 *
	 * @return LKP_Core_Admin_Enhancements
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Đăng ký hook bật author support cho product và hiển thị cột Tác giả trong bảng Sản phẩm.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'enable_product_author_support' ), 20 );
		add_filter( 'manage_edit-product_columns', array( $this, 'add_product_author_column' ), 25 );
	}

	/**
	 * Bật hỗ trợ tác giả (author) cho post type product của WooCommerce.
	 *
	 * @return void
	 */
	public function enable_product_author_support() {
		if ( post_type_exists( 'product' ) ) {
			add_post_type_support( 'product', 'author' );
		}
	}

	/**
	 * Chèn cột 'Tác giả' ngay trước cột 'Ngày' trên màn hình Danh sách Sản phẩm WP Admin.
	 *
	 * @param array<string, string> $columns Danh sách cột hiện tại của WooCommerce.
	 * @return array<string, string>
	 */
	public function add_product_author_column( $columns ) {
		if ( ! is_array( $columns ) || isset( $columns['author'] ) ) {
			return $columns;
		}

		$updated = array();
		$added   = false;

		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$updated['author'] = 'Tác giả';
				$added             = true;
			}
			$updated[ $key ] = $label;
		}

		if ( ! $added ) {
			$updated['author'] = 'Tác giả';
		}

		return $updated;
	}
}
