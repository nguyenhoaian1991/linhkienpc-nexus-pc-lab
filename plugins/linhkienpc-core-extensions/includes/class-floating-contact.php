<?php
/**
 * Module Cụm nút Liên hệ Nổi Zalo & Facebook (Góc dưới bên trái + Đồng bộ Footer Cột 4).
 *
 * Chuyển đổi nguyên vẹn từ WPCode Snippet #476:
 * - Đọc động đường dẫn Zalo và Fanpage Facebook từ trang Cài đặt của plugin (wp_options).
 * - Hiển thị cụm nút tròn nổi góc dưới bên trái (không chồng lấn Chatbot AI / Back-to-Top).
 * - Đồng bộ thêm khối nút kết nối nhanh vào cuối Cột 4 của Footer (không sửa theme cha).
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp hiển thị cụm nút liên hệ nổi Zalo & Facebook và đồng bộ Footer.
 */
class LKP_Core_Floating_Contact {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Floating_Contact|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp Floating Contact.
	 *
	 * @return LKP_Core_Floating_Contact
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: nạp CSS, xuất nút nổi ở wp_footer và đồng bộ liên kết trong Footer.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 98 );
		add_action( 'wp_footer', array( $this, 'render_floating_buttons' ), 92 );
		add_action( 'get_footer', array( $this, 'start_footer_sync_buffer' ), 5 );
	}

	/**
	 * Chỉ chạy trên các trang HTML công khai ở Frontend.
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
	 * Tự động trích xuất số điện thoại từ URL Zalo (ví dụ https://zalo.me/0979212849 -> 0979212849).
	 *
	 * @param string $zalo_url Đường dẫn Zalo đang cấu hình.
	 * @return string
	 */
	private function extract_zalo_phone( $zalo_url ) {
		if ( preg_match( '#/([0-9]{8,15})(?:[/?#]|$)#', (string) $zalo_url, $matches ) ) {
			return $matches[1];
		}
		return '';
	}

	/**
	 * Trả về biểu tượng SVG vector Zalo sắc nét.
	 *
	 * @param int $size Kích thước px.
	 * @return string
	 */
	private function svg_zalo( $size = 28 ) {
		$s = absint( $size );
		return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">'
			. '<path d="M24 6C13.507 6 5 13.52 5 22.78c0 5.26 2.75 9.95 7.05 13.03-.28 2.13-1.26 4.41-2.58 6.13-.26.34-.02.83.41.81 3.31-.15 6.84-1.37 9.21-2.76 1.56.37 3.2.57 4.91.57 10.493 0 19-7.52 19-16.78S34.493 6 24 6Z" fill="#FFFFFF"/>'
			. '<text x="24" y="27.2" text-anchor="middle" fill="#0068FF" font-size="13.2" font-weight="800" font-family="Inter,system-ui,-apple-system,Segoe UI,Arial,sans-serif" letter-spacing="-0.4">Zalo</text>'
			. '</svg>';
	}

	/**
	 * Trả về biểu tượng SVG vector Facebook chuẩn.
	 *
	 * @param int $size Kích thước px.
	 * @return string
	 */
	private function svg_facebook( $size = 24 ) {
		$s = absint( $size );
		return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">'
			. '<path d="M15.12 5.32H17V2.14A26.11 26.11 0 0 0 14.26 2c-2.72 0-4.58 1.66-4.58 4.7v2.62H6.61v3.56h3.07V22h3.68v-9.12h3.06l.46-3.56h-3.52V7.05c0-1.05.29-1.73 1.76-1.73Z" fill="#FFFFFF"/>'
			. '</svg>';
	}

	/**
	 * Nạp tệp CSS floating-contact.css cho cụm nút nổi và khối nút ở Footer.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		if ( ! $this->is_public_frontend() ) {
			return;
		}

		$css_path = LKP_CORE_DIR . 'assets/css/floating-contact.css';
		$version  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : LKP_CORE_VERSION;

		wp_enqueue_style(
			'lkp-core-floating-contact',
			LKP_CORE_URL . 'assets/css/floating-contact.css',
			array(),
			$version
		);
	}

	/**
	 * Xuất cụm nút nổi Zalo & Facebook ở góc dưới bên trái tại wp_footer.
	 * Tự bỏ qua nếu WPCode #476 cũ vẫn đang tạm hoạt động để không bị nhân đôi nút.
	 *
	 * @return void
	 */
	public function render_floating_buttons() {
		if ( ! $this->is_public_frontend() ) {
			return;
		}

		// Bảo vệ chống hiển thị trùng lặp trong thời điểm chuyển giao từ WPCode #476.
		if ( function_exists( 'linhkienpc_render_floating_social_buttons' ) ) {
			return;
		}

		$zalo_url = trim( (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' ) );
		$fb_url   = trim( (string) LKP_Core_Settings::get( 'facebook_url', 'https://www.facebook.com/' ) );

		if ( '' === $zalo_url && '' === $fb_url ) {
			return;
		}

		$phone      = $this->extract_zalo_phone( $zalo_url );
		$zalo_label = '' !== $phone ? 'Chat Zalo: ' . $phone : 'Chat Zalo LINHKIENPC';
		$zalo_aria  = '' !== $phone ? 'Chat Zalo LINHKIENPC ' . $phone : 'Chat Zalo LINHKIENPC';
		?>
		<nav id="lkp-social-float" class="lkp-social-float" aria-label="Liên kết Zalo và Facebook LINHKIENPC">
			<?php if ( '' !== $zalo_url ) : ?>
				<a
					href="<?php echo esc_url( $zalo_url ); ?>"
					target="_blank"
					rel="noopener noreferrer nofollow"
					class="lkp-social-btn lkp-social-btn--zalo"
					aria-label="<?php echo esc_attr( $zalo_aria ); ?>"
					title="<?php echo esc_attr( $zalo_label ); ?>"
				>
					<span class="lkp-social-pulse" aria-hidden="true"></span>
					<?php echo $this->svg_zalo( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="lkp-social-tooltip" aria-hidden="true"><?php echo esc_html( $zalo_label ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( '' !== $fb_url ) : ?>
				<a
					href="<?php echo esc_url( $fb_url ); ?>"
					target="_blank"
					rel="noopener noreferrer nofollow"
					class="lkp-social-btn lkp-social-btn--fb"
					aria-label="Fanpage Facebook LINHKIENPC"
					title="Fanpage Facebook LINHKIENPC"
				>
					<?php echo $this->svg_facebook( 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="lkp-social-tooltip" aria-hidden="true">Fanpage Facebook</span>
				</a>
			<?php endif; ?>
		</nav>
		<script id="lkp-core-social-float-js">
			(function(){
				var el = document.getElementById('lkp-social-float');
				if (el && document.getElementById('nexus-mobile-build-bar')) {
					el.classList.add('lkp-has-bottom-bar');
				}
			})();
		</script>
		<?php
	}

	/**
	 * Bắt đầu bộ đệm ở hook get_footer để đồng bộ khối nút Zalo/Facebook vào Footer Cột 4.
	 *
	 * @return void
	 */
	public function start_footer_sync_buffer() {
		if ( ! $this->is_public_frontend() || function_exists( 'linhkienpc_sync_footer_social_buffer' ) ) {
			return;
		}
		ob_start( array( $this, 'inject_footer_social_links' ) );
	}

	/**
	 * Chèn khối nút kết nối nhanh Zalo & Facebook vào cuối Cột 4 của Footer (0 CLS, không sửa theme cha).
	 *
	 * @param string $html HTML đầu ra của vùng Footer.
	 * @return string
	 */
	public function inject_footer_social_links( $html ) {
		if (
			! is_string( $html )
			|| '' === $html
			|| false === stripos( $html, '<footer' )
			|| false !== strpos( $html, 'lkp-footer-social' )
		) {
			return $html;
		}

		$zalo_url = trim( (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' ) );
		$fb_url   = trim( (string) LKP_Core_Settings::get( 'facebook_url', 'https://www.facebook.com/' ) );
		$phone    = $this->extract_zalo_phone( $zalo_url );
		$zalo_txt = '' !== $phone ? 'Zalo ' . $phone : 'Zalo';

		$links_html = '';
		if ( '' !== $zalo_url ) {
			$links_html .= '<a href="' . esc_url( $zalo_url ) . '" target="_blank" rel="noopener noreferrer nofollow" class="lkp-footer-social-btn lkp-footer-social-btn--zalo" aria-label="' . esc_attr( 'Chat Zalo LINHKIENPC ' . $phone ) . '">'
				. $this->svg_zalo( 18 )
				. '<span>' . esc_html( $zalo_txt ) . '</span>'
				. '</a>';
		}
		if ( '' !== $fb_url ) {
			$links_html .= '<a href="' . esc_url( $fb_url ) . '" target="_blank" rel="noopener noreferrer nofollow" class="lkp-footer-social-btn lkp-footer-social-btn--fb" aria-label="Fanpage Facebook LINHKIENPC">'
				. $this->svg_facebook( 15 )
				. '<span>Facebook</span>'
				. '</a>';
		}

		if ( '' === $links_html ) {
			return $html;
		}

		$social_block = '<div class="lkp-footer-social" aria-label="Kết nối mạng xã hội LINHKIENPC">'
			. '<span class="lkp-footer-social-label">Kết nối nhanh:</span>'
			. '<div class="lkp-footer-social-links">' . $links_html . '</div>'
			. '</div>';

		$pattern = '#(<footer\b[^>]*>.*?<div\s+class="flex flex-wrap gap-space-xs">.*?(?:Chuyển khoản 24/7|CHUYỂN KHOẢN 24/7)</span>\s*</div>)#isu';
		$updated = preg_replace( $pattern, '$1' . $social_block, $html, 1 );

		return is_string( $updated ) ? $updated : $html;
	}
}
