<?php
/**
 * Module Hero Slider 4 Bộ PC (Đồng bộ giá WooCommerce) & Điểm nhấn Menu.
 *
 * Chuyển đổi nguyên vẹn từ WPCode Snippet #480 (PHP) và #481 (CSS):
 * - Tiêm khối thông số 6 linh kiện + giá bán/giá gốc/URL động từ WooCommerce
 *   cho 4 slide trên Hero Banner trang chủ (#ncu-hero-slider).
 * - Thay ảnh các slide dính màn hình (Slide 2 & Slide 4) bằng ảnh thùng PC thuần túy.
 * - Nạp CSS điểm nhấn dạng pill cho 2 mục menu "Build PC" và "Vệ sinh chuyên sâu" trên toàn trang.
 * - Bảo toàn 100% WebP srcset & LCP của Slide 1 (hook template_redirect priority 12).
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp xử lý hiển thị thông số 4 bộ PC trên Hero Banner và CSS điểm nhấn Menu.
 */
class LKP_Core_Hero_Specs {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Hero_Specs|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp Hero Specs.
	 *
	 * @return LKP_Core_Hero_Specs
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: nạp CSS toàn Frontend và bật output buffer cho Hero Banner Trang chủ.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 99 );
		add_action( 'template_redirect', array( $this, 'start_output_buffer' ), 12 );
	}

	/**
	 * Kiểm tra ngữ cảnh có phải trang HTML công khai ở Frontend không.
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
	 * Nạp tệp CSS hero-specs.css trên toàn bộ giao diện công khai
	 * (vì chứa cả điểm nhấn 2 mục menu "Build PC" và "Vệ sinh chuyên sâu" ở Header).
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		if ( ! $this->is_public_frontend() ) {
			return;
		}

		$css_path = LKP_CORE_DIR . 'assets/css/hero-specs.css';
		$version  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : LKP_CORE_VERSION;

		wp_enqueue_style(
			'lkp-core-hero-specs',
			LKP_CORE_URL . 'assets/css/hero-specs.css',
			array(),
			$version
		);
	}

	/**
	 * Danh sách cấu hình 4 bộ PC gắn lên 4 slide Hero Banner (chỉ số 0..3).
	 * Giá bán, giá gốc gạch ngang và URL tự động đồng bộ từ WooCommerce theo product_id.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_slide_configs() {
		return array(
			// Slide 1: Ảnh thùng máy đen Dual-Chamber AIO 360 RGB thuần túy — giữ nguyên để bảo toàn LCP.
			0 => array(
				'product_id'       => 395,
				'title'            => 'PC Gaming RTX 4070',
				'fallback_price'   => 28500000,
				'fallback_regular' => 30900000,
				'fallback_url'     => '/san-pham/pc-gaming-hi-end-rtx-4070-12gb-ddr5-ryzen-5-7600/',
				'override_img'     => '',
				'override_alt'     => '',
				'studio_right'     => false,
				'specs'            => array(
					'CPU'   => 'Ryzen 5 7600',
					'MAIN'  => 'B650M Wi-Fi',
					'RAM'   => '32GB DDR5',
					'VGA'   => 'RTX 4070 12GB',
					'SSD'   => 'NVMe 1TB',
					'NGUỒN' => '750W Gold',
				),
			),

			// Slide 2: Ảnh gốc thùng PC trắng Dual-Chamber #394 từ Media Library.
			1 => array(
				'product_id'       => 394,
				'title'            => 'PC Gaming RTX 4060',
				'fallback_price'   => 18990000,
				'fallback_regular' => 20500000,
				'fallback_url'     => '/san-pham/pc-gaming-2k-rtx-4060-8gb-rgb-i5-12400f/',
				'override_img'     => 'https://linhkienpc.id.vn/wp-content/uploads/2026/12/pc-gm-3-rtx4060.jpg.webp',
				'override_alt'     => 'PC Gaming 2K RTX 4060 8GB RGB — Thùng máy Case kính vô cực trắng AIO ARGB chính hãng',
				'studio_right'     => true,
				'specs'            => array(
					'CPU'   => 'i5-12400F',
					'MAIN'  => 'B760M',
					'RAM'   => '16GB DDR4',
					'VGA'   => 'RTX 4060 8GB',
					'SSD'   => 'NVMe 500GB',
					'NGUỒN' => '650W',
				),
			),

			// Slide 3: Ảnh thùng máy đen Mid-Tower Airflow + tản khí — #392.
			2 => array(
				'product_id'       => 392,
				'title'            => 'PC Gaming RX 6600',
				'fallback_price'   => 12900000,
				'fallback_regular' => 13990000,
				'fallback_url'     => '/san-pham/pc-gaming-esports-rx-6600-quoc-dan-i5-12400f/',
				'override_img'     => '',
				'override_alt'     => '',
				'studio_right'     => false,
				'specs'            => array(
					'CPU'   => 'i5-12400F',
					'MAIN'  => 'H610M / B760M',
					'RAM'   => '16GB DDR4',
					'VGA'   => 'RX 6600 8GB',
					'SSD'   => 'NVMe 500GB',
					'NGUỒN' => '550W',
				),
			),

			// Slide 4: Ảnh gốc thùng PC đen ARGB RTX 3060 #393 từ Media Library.
			3 => array(
				'product_id'       => 393,
				'title'            => 'PC Gaming RTX 3060',
				'fallback_price'   => 15490000,
				'fallback_regular' => 16800000,
				'fallback_url'     => '/san-pham/pc-gaming-full-hd-rtx-3060-12gb-i5-12400f/',
				'override_img'     => 'https://linhkienpc.id.vn/wp-content/uploads/2026/12/pc-gm-2-rtx3060.jpg.webp',
				'override_alt'     => 'PC Gaming Full HD RTX 3060 12GB — Thùng máy Case Mid-Tower Airflow ARGB chính hãng',
				'studio_right'     => true,
				'specs'            => array(
					'CPU'   => 'i5-12400F',
					'MAIN'  => 'B760M',
					'RAM'   => '16GB DDR4',
					'VGA'   => 'RTX 3060 12GB',
					'SSD'   => 'NVMe 500GB',
					'NGUỒN' => '650W',
				),
			),
		);
	}

	/**
	 * Định dạng số tiền VND chuẩn dấu chấm ngăn cách hàng nghìn.
	 *
	 * @param float|int $amount Số tiền cần định dạng.
	 * @return string
	 */
	private function format_vnd( $amount ) {
		return number_format( (float) $amount, 0, ',', '.' ) . '₫';
	}

	/**
	 * Lấy giá bán hiện tại, giá gốc và URL mới nhất từ WooCommerce theo product_id.
	 *
	 * @param array<string, mixed> $cfg Cấu hình của một slide.
	 * @return array{price:float,regular:float,url:string}
	 */
	private function resolve_product( $cfg ) {
		$price   = (float) $cfg['fallback_price'];
		$regular = (float) $cfg['fallback_regular'];
		$url     = home_url( (string) $cfg['fallback_url'] );

		if ( function_exists( 'wc_get_product' ) && ! empty( $cfg['product_id'] ) ) {
			$product = wc_get_product( absint( $cfg['product_id'] ) );
			if ( $product && 'publish' === $product->get_status() ) {
				$wc_price   = (float) $product->get_price();
				$wc_regular = (float) $product->get_regular_price();
				$wc_link    = get_permalink( $product->get_id() );

				if ( $wc_price > 0 ) {
					$price = $wc_price;
				}
				if ( $wc_regular > 0 ) {
					$regular = $wc_regular;
				} else {
					$regular = $price;
				}
				if ( is_string( $wc_link ) && '' !== $wc_link ) {
					$url = $wc_link;
				}
			}
		}

		return array(
			'price'   => $price,
			'regular' => $regular,
			'url'     => $url,
		);
	}

	/**
	 * Tạo mã HTML khối thông số 6 linh kiện + giá bán + nút CTA cho một slide.
	 *
	 * @param int                  $idx  Chỉ số slide (0..3).
	 * @param array<string, mixed> $cfg  Cấu hình slide.
	 * @param array<string, mixed> $live Dữ liệu giá & URL thực tế từ WooCommerce.
	 * @return string
	 */
	private function build_card_html( $idx, $cfg, $live ) {
		$slide_num = $idx + 1;

		$rows_html = '';
		foreach ( $cfg['specs'] as $label => $value ) {
			$rows_html .= '<span class="lkp-spec-row">'
				. '<span class="lkp-spec-k">' . esc_html( $label ) . ':</span>'
				. '<span class="lkp-spec-v">' . esc_html( $value ) . '</span>'
				. '</span>';
		}

		$old_price_html = '';
		if ( $live['regular'] > $live['price'] && $live['price'] > 0 ) {
			$old_price_html = '<del class="lkp-spec-price-old">' . esc_html( $this->format_vnd( $live['regular'] ) ) . '</del>';
		}

		$aria_label = 'Xem chi tiết ' . $cfg['title'] . ' — Giá ' . $this->format_vnd( $live['price'] );

		return '<a href="' . esc_url( $live['url'] ) . '" class="lkp-spec-card lkp-spec-card--slide-' . esc_attr( (string) $slide_num ) . '" data-product-id="' . esc_attr( (string) $cfg['product_id'] ) . '" aria-label="' . esc_attr( $aria_label ) . '">'
			. '<span class="lkp-spec-title">' . esc_html( (string) $cfg['title'] ) . '</span>'
			. '<span class="lkp-spec-list">' . $rows_html . '</span>'
			. '<span class="lkp-spec-foot">'
				. '<span class="lkp-spec-price-row">'
					. '<span class="lkp-spec-price-now">' . esc_html( $this->format_vnd( $live['price'] ) ) . '</span>'
					. $old_price_html
				. '</span>'
				. '<span class="lkp-spec-cta">'
					. '<span>Xem chi tiết</span>'
					. '<span class="lkp-spec-cta-arrow" aria-hidden="true">→</span>'
				. '</span>'
			. '</span>'
		. '</a>';
	}

	/**
	 * Bắt đầu bộ đệm đầu ra trên Trang chủ để tiêm khối thông số vào #ncu-hero-slider.
	 *
	 * @return void
	 */
	public function start_output_buffer() {
		if ( ! $this->is_public_frontend() || ! is_front_page() ) {
			return;
		}
		ob_start( array( $this, 'transform_html' ) );
	}

	/**
	 * Biến đổi HTML Trang chủ: tiêm khối thông số và thay ảnh thuần PC cho từng slide.
	 * Có cơ chế kiểm tra chống chèn lặp nếu snippet WPCode cũ vẫn đang tạm bật.
	 *
	 * @param string $html HTML đầu ra của Trang chủ.
	 * @return string
	 */
	public function transform_html( $html ) {
		if (
			! is_string( $html )
			|| false === strpos( $html, 'id="ncu-hero-slider"' )
			|| false !== strpos( $html, 'lkp-has-spec-cards' )
		) {
			return $html;
		}

		$configs = $this->get_slide_configs();
		if ( empty( $configs ) ) {
			return $html;
		}

		// Gắn class lkp-has-spec-cards lên #ncu-hero-slider.
		$html = (string) preg_replace(
			'/(<div\b[^>]*\bid=["\']ncu-hero-slider["\'][^>]*\bclass=["\'])([^"\']*)(["\'][^>]*>)/i',
			'$1$2 lkp-has-spec-cards$3',
			$html,
			1
		);

		$self = $this;

		// Xử lý từng slide 0..3 bên trong #ncu-hero-slider.
		$html = (string) preg_replace_callback(
			'#<figure\b[^>]*\bclass=["\'][^"\']*\bncu-slide\b[^"\']*["\'][^>]*\bdata-slide-index=["\'](\d+)["\'][^>]*>([\s\S]*?)</figure>#i',
			static function ( $m ) use ( $configs, $self ) {
				$idx = (int) $m[1];
				if ( ! isset( $configs[ $idx ] ) ) {
					return $m[0];
				}

				$cfg   = $configs[ $idx ];
				$live  = $self->resolve_product_public( $cfg );
				$inner = $m[2];

				// Đồng bộ link và aria-label của thẻ <a class="ncu-slide-link"> sang trang sản phẩm.
				$inner = (string) preg_replace_callback(
					'#<a\b([^>]*\bclass=["\'][^"\']*\bncu-slide-link\b[^"\']*["\'][^>]*)>#i',
					static function ( $a_match ) use ( $live, $cfg, $self ) {
						$attrs = $a_match[1];
						$attrs = (string) preg_replace( '/\bhref=["\'][^"\']*["\']/i', 'href="' . esc_url( $live['url'] ) . '"', $attrs, 1 );
						$label = 'Xem chi tiết ' . $cfg['title'] . ' — Giá ' . $self->format_vnd_public( $live['price'] );
						if ( preg_match( '/\baria-label=["\'][^"\']*["\']/i', $attrs ) ) {
							$attrs = (string) preg_replace( '/\baria-label=["\'][^"\']*["\']/i', 'aria-label="' . esc_attr( $label ) . '"', $attrs, 1 );
						} else {
							$attrs .= ' aria-label="' . esc_attr( $label ) . '"';
						}
						return '<a' . $attrs . '>';
					},
					$inner,
					1
				);

				// Thay thế ảnh thùng PC thuần túy nếu slide có cấu hình override_img.
				if ( ! empty( $cfg['override_img'] ) ) {
					$new_src = esc_url( (string) $cfg['override_img'] );
					$new_alt = ! empty( $cfg['override_alt'] ) ? esc_attr( (string) $cfg['override_alt'] ) : esc_attr( (string) $cfg['title'] );

					$inner = (string) preg_replace_callback(
						'#<img\b[^>]*\bclass=["\'][^"\']*\bncu-hero-img\b[^"\']*["\'][^>]*>#i',
						static function ( $img_m ) use ( $new_src, $new_alt ) {
							$tag = $img_m[0];
							$tag = (string) preg_replace( '/\s+(?:srcset|sizes|data-src|data-srcset|data-sizes)=["\'][^"\']*["\']/i', '', $tag );
							$tag = (string) preg_replace( '/\bsrc=["\'][^"\']*["\']/i', 'src="' . $new_src . '"', $tag, 1 );
							$tag = (string) preg_replace( '/\balt=["\'][^"\']*["\']/i', 'alt="' . $new_alt . '"', $tag, 1 );
							if ( preg_match( '/\bwidth=["\'][^"\']*["\']/i', $tag ) ) {
								$tag = (string) preg_replace( '/\bwidth=["\'][^"\']*["\']/i', 'width="1024"', $tag, 1 );
							} else {
								$tag = (string) preg_replace( '#\s*/?>$#', ' width="1024" />', $tag, 1 );
							}
							if ( preg_match( '/\bheight=["\'][^"\']*["\']/i', $tag ) ) {
								$tag = (string) preg_replace( '/\bheight=["\'][^"\']*["\']/i', 'height="1024"', $tag, 1 );
							} else {
								$tag = (string) preg_replace( '#\s*/?>$#', ' height="1024" />', $tag, 1 );
							}
							return $tag;
						},
						$inner,
						1
					);
				}

				$card_html = $self->build_card_html_public( $idx, $cfg, $live );

				$open_end = strpos( $m[0], '>' );
				if ( false === $open_end ) {
					return $m[0];
				}
				$open_tag = substr( $m[0], 0, $open_end + 1 );

				// Gắn class lkp-slide-studio-right cho slide ảnh studio nền trắng đặt thùng máy lệch phải.
				if ( ! empty( $cfg['studio_right'] ) ) {
					$open_tag = (string) preg_replace(
						'/(\bclass=["\'])([^"\']*)(["\'])/i',
						'$1$2 lkp-slide-studio-right$3',
						$open_tag,
						1
					);
				}

				return $open_tag . $inner . $card_html . '</figure>';
			},
			$html
		);

		return $html;
	}

	/**
	 * Cổng gọi công khai hỗ trợ closure PHP 7.4 cho resolve_product().
	 *
	 * @param array<string, mixed> $cfg Cấu hình slide.
	 * @return array{price:float,regular:float,url:string}
	 */
	public function resolve_product_public( $cfg ) {
		return $this->resolve_product( $cfg );
	}

	/**
	 * Cổng gọi công khai hỗ trợ closure PHP 7.4 cho format_vnd().
	 *
	 * @param float|int $amount Số tiền.
	 * @return string
	 */
	public function format_vnd_public( $amount ) {
		return $this->format_vnd( $amount );
	}

	/**
	 * Cổng gọi công khai hỗ trợ closure PHP 7.4 cho build_card_html().
	 *
	 * @param int                  $idx  Chỉ số slide.
	 * @param array<string, mixed> $cfg  Cấu hình slide.
	 * @param array<string, mixed> $live Dữ liệu WooCommerce.
	 * @return string
	 */
	public function build_card_html_public( $idx, $cfg, $live ) {
		return $this->build_card_html( $idx, $cfg, $live );
	}
}
