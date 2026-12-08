# Bảng Kiểm kê Giấy phép Mã nguồn mở & Ghi nguồn — LINHKIENPC (`NEXUS PC & LAB`)

- **Website đồ án:** https://linhkienpc.id.vn
- **Tên dự án:** LINHKIENPC (`NEXUS PC & LAB`) — Hệ thống Thương mại Điện tử Linh kiện PC Hi-End, Build PC Custom & Dịch vụ Phòng Lab
- **Nhóm thực hiện:** Nhóm 5 thành viên (xem bảng phân công tại `README.md`)
- **Ngày kiểm kê thực tế:** `08/12/2026` (đối chiếu trực tiếp qua WordPress REST API / MCP `wordpress-linhkienpc` trên môi trường vận hành chính thức)
- **Cam kết tuân thủ bản quyền (Tiêu chí 7):** **100% Theme và Plugin** đang cài đặt trên website đều có nguồn gốc rõ ràng (tải trực tiếp từ kho chính thức WordPress.org, GitHub chính chủ Automattic hoặc do Nhóm đồ án tự phát triển), **tuyệt đối KHÔNG sử dụng bản bẻ khóa (nulled / crack)** hay mã nguồn không rõ xuất xứ.

---

## 1. Kiểm kê Toàn bộ Theme (Giao diện) — Tổng số: `3` Theme

| STT | Tên chính thức | Slug | Phiên bản | Trạng thái | Tác giả / Nhà phát triển | Nguồn gốc chính thống | Giấy phép Mã nguồn mở |
| :-: | --- | --- | :---: | :---: | --- | --- | --- |
| 1 | **NEXUS PC & LAB** | `nexus-pc-lab` | `1.1.4` | **Đang kích hoạt** | NEXUS PC & LAB Team | Tự phát triển bởi nhóm đồ án (`https://linhkienpc.id.vn`) | `GPLv2 or later` *(đồng bộ chuẩn WordPress Theme)* |
| 2 | **PC Gaming** | `pc-gaming` | `4.9.1` | Không kích hoạt *(dự phòng)* | Abu Turab (`thealphablocks.com`) | WordPress.org Official Theme Directory (bản miễn phí chính thống) | `GPLv2 or later` |
| 3 | **Twenty Twenty-Five** | `twentytwentyfive` | `1.5` | Không kích hoạt *(mặc định lõi WP)* | Nhóm WordPress | Đi kèm bộ cài WordPress.org chính thức | `GPLv2 or later` |

> **Xác nhận Theme:** `3/3` Theme hợp lệ, `0` bản nulled. Giao diện đang chạy chính thức là `NEXUS PC & LAB v1.1.4` do nhóm xây dựng; hai theme còn lại là theme miễn phí chuẩn GPLv2+ từ WordPress.org.

---

## 2. Kiểm kê Toàn bộ Plugin (Tiện ích mở rộng) — Tổng số: `13` Plugin (`12` Kích hoạt · `1` Tạm dừng)

### 2.1. Nhóm Plugin Mã nguồn mở Cộng đồng Chính thống (`8` Plugin)

| STT | Tên chính thức | Slug | Phiên bản | Trạng thái | Tác giả / Nhà phát triển | Nguồn tải chính thống | Giấy phép |
| :-: | --- | --- | :---: | :---: | --- | --- | --- |
| 1 | **WooCommerce** | `woocommerce` | `11.3.1` | Kích hoạt | Automattic | [WordPress.org/plugins/woocommerce](https://wordpress.org/plugins/woocommerce/) | `GPLv3 or later` |
| 2 | **Rank Math SEO** | `seo-by-rank-math` | `1.0.283` | Kích hoạt | Rank Math SEO | [WordPress.org/plugins/seo-by-rank-math](https://wordpress.org/plugins/seo-by-rank-math/) | `GPLv3 or later` |
| 3 | **LiteSpeed Cache** | `litespeed-cache` | `7.9.4` | Kích hoạt | LiteSpeed Technologies | [WordPress.org/plugins/litespeed-cache](https://wordpress.org/plugins/litespeed-cache/) | `GPLv3 or later` |
| 4 | **FluentSMTP** | `fluent-smtp` | `2.5.0` | Kích hoạt | FluentSMTP & WPManageNinja | [WordPress.org/plugins/fluent-smtp](https://wordpress.org/plugins/fluent-smtp/) | `GPLv2 or later` |
| 5 | **Limit Login Attempts Reloaded** | `limit-login-attempts-reloaded` | `3.4.11` | Kích hoạt | Limit Login Attempts Reloaded | [WordPress.org/plugins/limit-login-attempts-reloaded](https://wordpress.org/plugins/limit-login-attempts-reloaded/) | `GPLv2 or later` |
| 6 | **UpdraftPlus - Sao lưu/Khôi phục** | `updraftplus` | `1.26.16` | Kích hoạt | TeamUpdraft, DavidAnderson | [WordPress.org/plugins/updraftplus](https://wordpress.org/plugins/updraftplus/) | `GPLv3 or later` |
| 7 | **WPCode Lite** | `insert-headers-and-footers` | `2.4.3` | Kích hoạt | WPCode | [WordPress.org/plugins/insert-headers-and-footers](https://wordpress.org/plugins/insert-headers-and-footers/) | `GPLv2 or later` |
| 8 | **WordPress MCP** | `wordpress-mcp` | `0.2.5` | Kích hoạt | Automattic AI, Ovidiu Galatan | [GitHub Automattic/wordpress-mcp](https://github.com/Automattic/wordpress-mcp) | `GPLv2 or later` |

### 2.2. Nhóm Plugin Tự phát triển bởi Nhóm Đồ án (`5` Plugin)

| STT | Tên chính thức | Slug | Phiên bản | Trạng thái | Tác giả / Vai trò | Nguồn gốc & Phạm vi | Giấy phép |
| :-: | --- | --- | :---: | :---: | --- | --- | --- |
| 9 | **LINHKIENPC Core & AI Extensions** | `linhkienpc-core-extensions` | `1.1.1` | Kích hoạt | Nhóm NEXUS PC & LAB — Nguyễn Hoài Ân | Tự phát triển theo kiến trúc OOP (5 module: Settings, GA4, Hero Spec Cards, Nút nổi Zalo/FB, Chatbot AI Gemini); công khai mã nguồn sạch trong kho Git này | `GPL-2.0-or-later` |
| 10 | **NEXUS Clean UI** | `nexus-clean-ui` | `1.7.3` | Kích hoạt | LINHKIENPC UI Refinement (Nhóm đồ án) | Tự phát triển — tinh chỉnh giao diện nền sáng, danh mục dọc 9 nhóm & Mega Menu, Hero Slider 4 bộ PC | `GPL-2.0-or-later` |
| 11 | **NEXUS E-Commerce Hardening & UX Polish** | `nexus-ecommerce-polish` | `1.0.1` | Kích hoạt | LINHKIENPC Technical Audit (Nhóm đồ án) | Tự phát triển — tăng cường bảo mật XML-RPC/REST, thẻ H1 trang chủ, `noindex` trang giỏ hàng/thanh toán, chuẩn hóa bản in hóa đơn A4 | `GPL-2.0-or-later` |
| 12 | **NEXUS Mini-Cart Dropdown** | `nexus-mini-cart` | `1.0.4` | Kích hoạt | NEXUS PC & LAB (Nhóm đồ án) | Tự phát triển — giỏ hàng xổ xuống AJAX Fragments tức thì cho WooCommerce | `GPL-2.0-or-later` |
| 13 | **NEXUS AI Chatbox** | `nexus-ai-chatbox` | `1.0.3` | Tạm dừng *(đã hợp nhất)* | NEXUS PC & LAB (Nhóm đồ án) | Tự phát triển (phiên bản đầu); đã tắt và hợp nhất gọn sang `LINHKIENPC Core & AI Extensions` | `GPL-2.0-or-later` |

> **Xác nhận Plugin:** `13/13` Plugin hợp lệ (`8` bản miễn phí/mã nguồn mở chính thống + `5` plugin tự phát triển), `0` bản bẻ khóa nulled, `0` bản cập nhật bảo mật tồn đọng tại thời điểm nghiệm thu `08/12/2026`.

---

## 3. Thống kê Nhóm Nguồn Hình ảnh & Ghi nguồn Bản quyền

Toàn bộ `80/80` sản phẩm xuất bản trên WooCommerce và tài nguyên đồ họa trên website đều được lưu cục bộ trên máy chủ `linhkienpc.id.vn` (`0` liên kết hotlink ngoài domain, `0` ảnh vỡ HTTP `404`), phân loại minh bạch thành `4` nhóm nguồn sau:

| STT | Nhóm hình ảnh | Phạm vi / Số lượng thực tế | Nguồn gốc & Đơn vị sở hữu bản quyền | Giấy phép / Quy cách ghi nguồn |
| :-: | --- | --- | --- | --- |
| 1 | **Ảnh linh kiện & thùng máy chính hãng** | **53 sản phẩm phần cứng chuẩn hãng** (CPU, Mainboard, VGA, RAM, SSD, PSU, Tản nhiệt, Vỏ Case) | Website chính thức & bộ Press Kit của các hãng sản xuất: **ASUS / ROG**, **MSI**, **Gigabyte**, **Lian Li**, **Corsair**, **Samsung**, **Kingston**, **DeepCool**, **NZXT**, **Noctua**, **Montech**, **Sapphire**, **Seasonic**, **G.Skill**, **Intel**, **AMD**, **Western Digital (WD)** | Bản quyền hình ảnh thuộc từng nhà sản xuất tương ứng; sử dụng minh họa thông tin sản phẩm cho mục đích học thuật / đồ án TMĐT phi thương mại, giữ nguyên nhận diện sản phẩm gốc. |
| 2 | **Ảnh dịch vụ Phòng Lab & Bộ nhận diện thương hiệu** | **9 banner dịch vụ** `1000×1000px` (`ID 103–105, 121, 247–251`: vệ sinh PC MX-4/MX-6, Laptop PTM7950, lắp ráp PC, uốn ống Hard Tube, dây nguồn Paracord, in 3D giá đỡ VGA, thay Thermal Pad VGA, bảo dưỡng Custom Water) + **Logo, Favicon 512px, OG Banner 1200×630** | **Nhóm NEXUS PC & LAB tự thiết kế đồ họa vector** (tách hoàn toàn khỏi ảnh linh kiện phần cứng) | Bản quyền thiết kế thuộc Nhóm đồ án LINHKIENPC (`NEXUS PC & LAB`), phát hành phục vụ đồ án theo giấy phép `CC BY-NC 4.0` / nội bộ dự án. |
| 3 | **Biểu tượng Vector (SVG nội tuyến) trong Plugin** | Toàn bộ icon giao diện của `linhkienpc-core-extensions`: nút nổi **Zalo**, **Facebook**, biểu tượng **Chatbot AI**, nút gửi/thu gọn khung chat, badge thông số linh kiện | **Nhóm tự vẽ bằng mã SVG nội tuyến** trực tiếp trong PHP/CSS/JS của plugin (không kéo CDN bên thứ ba, không phụ thuộc bộ icon trả phí) | Mã nguồn mở `GPL-2.0-or-later` (đồng bộ với giấy phép của plugin `LINHKIENPC Core & AI Extensions`). |
| 4 | **Ảnh minh họa PC bộ & Gaming Gear (Nhóm kiểm định bổ sung)** | **18 mục sản phẩm** đã được kiểm định trực quan 100% (`12` ảnh minh họa dựng bằng công cụ AI cho bộ PC lắp sẵn/Gear, `5` ảnh hãng cần chuẩn hóa đúng mã phiên bản, `1` ảnh đánh giá cần thay bằng ảnh gốc Samsung không watermark) | Ghi nhận công khai trong hồ sơ kiểm định nội bộ của nhóm; đang trong danh sách thay thế dần bằng ảnh chụp thực tế tại phòng Lab / ảnh Press Kit chính hãng | Ghi nguồn minh bạch trung thực trong hồ sơ kiểm định chất lượng đồ án; không gắn nhãn sai sự thật, phục vụ minh họa học thuật phi thương mại. |

---

## 4. Quy chuẩn Bảo mật Tài nguyên & Giấy phép Hệ sinh thái

- **Nhân WordPress (`WordPress Core`):** Phát hành bởi WordPress Foundation theo giấy phép `GPLv2 or later`.
- **Cơ sở dữ liệu & Máy chủ Web:** Vận hành trên nền tảng chuẩn LAMP/LiteSpeed; toàn bộ khóa kết nối (`GA4 Measurement ID`, `Google Gemini API Key`, tài khoản SMTP) được lưu động trong bảng `wp_options` qua trang quản trị WP Admin, **tuyệt đối không lưu trong mã nguồn Git**.
- **Kho mã nguồn công khai (`linhkienpc-github-repo`):** Phát hành tệp `LICENSE` chuẩn **GNU General Public License v2.0 (`GPL-2.0-or-later`)** ở thư mục gốc, hoàn toàn tương thích với giấy phép của WordPress và WooCommerce.
