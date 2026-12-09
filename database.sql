-- LaptopStore Database Schema & Seed Data (Auto-Synced)
-- Sync-Hash: 70089da05ac896c903400160bbc1f82f5efb042724aa84d4af9b2191ca01aac2
-- Synced-At: 2026-12-04 15:11:21
-- Encoding: utf8mb4_unicode_ci

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `database` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `database`;

-- --------------------------------------------------------
-- Drop existing objects before re-importing
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_user`;
DROP TABLE IF EXISTS `tbl_slides`;
DROP TABLE IF EXISTS `tbl_order_detail`;
DROP TABLE IF EXISTS `tbl_product`;
DROP TABLE IF EXISTS `tbl_order`;
DROP TABLE IF EXISTS `tbl_news`;
DROP TABLE IF EXISTS `tbl_group_user`;
DROP TABLE IF EXISTS `tbl_group_product`;
DROP TABLE IF EXISTS `tbl_group_news`;
DROP TABLE IF EXISTS `tbl_customer`;
DROP TABLE IF EXISTS `tbl_contact`;
DROP TABLE IF EXISTS `tbl_about`;

-- --------------------------------------------------------
-- Table structure for table `tbl_about`
-- --------------------------------------------------------
CREATE TABLE `tbl_about` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT 'Giới thiệu LaptopStore',
  `content` mediumtext NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_about` (`id`, `title`, `content`, `updated_at`) VALUES
(1, 'Giới thiệu hệ thống bán lẻ Laptop chính hãng - LaptopStore', '<h3>Chào mừng đến với LaptopStore</h3>\n<p><strong>LaptopStore</strong> là hệ thống chuyên cung cấp các dòng máy tính xách tay chính hãng hàng đầu từ các thương hiệu uy tín như <strong>Apple MacBook, Dell, ASUS, HP, Lenovo, Acer, MSI</strong>.</p>\n<h4>Cam kết chất lượng &amp; Dịch vụ</h4>\n<ul>\n  <li><strong>100% hàng chính hãng:</strong> Nguyên seal, đầy đủ hóa đơn VAT và tem bảo hành từ nhà sản xuất.</li>\n  <li><strong>Bảo hành tận tâm:</strong> Bảo hành chính hãng từ 12 - 24 tháng, hỗ trợ 1 đổi 1 trong 15 ngày đầu nếu có lỗi phần cứng.</li>\n  <li><strong>Cài đặt miễn phí trọn đời:</strong> Hỗ trợ cài đặt phần mềm, vệ sinh máy, tra keo tản nhiệt định kỳ miễn phí.</li>\n  <li><strong>Giao hàng toàn quốc:</strong> Miễn phí giao hàng nội thành trong 2 giờ, kiểm tra máy trước khi thanh toán (COD).</li>\n</ul>\n<h4>Thông tin liên hệ</h4>\n<p>Địa chỉ showroom: Số 298 Cầu Diễn, Bắc Từ Liêm, Hà Nội<br>\nHotline tư vấn: <strong>1900 6868</strong> - <strong>0912 184 155</strong><br>\nEmail hỗ trợ: <strong>support@laptopstore.vn</strong><br>\nGiờ mở cửa: 08:00 - 21:30 tất cả các ngày trong tuần.</p>', '2026-12-04 14:34:54');

-- --------------------------------------------------------
-- Table structure for table `tbl_contact`
-- --------------------------------------------------------
CREATE TABLE `tbl_contact` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(150) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL DEFAULT '',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `content` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: Chưa xử lý, 1: Đã phản hồi',
  `post_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`),
  KEY `idx_contact_post_date` (`post_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_contact` (`id`, `fullname`, `mobile`, `email`, `address`, `subject`, `content`, `status`, `post_date`) VALUES
(1, 'Nguyễn Minh Tuấn', '0912345678', 'minhtuan@gmail.com', 'Cầu Giấy, Hà Nội', 'Tư vấn chọn laptop đồ họa', 'Mình đang cần mua laptop chạy AutoCAD, Premiere tầm giá 25-30 triệu, cửa hàng tư vấn giúp mình mẫu phù hợp.', 0, '2026-11-28 14:20:00'),
(2, 'Trần Thu Hà', '0987654321', 'thuha.tran@gmail.com', 'Đống Đa, Hà Nội', 'Hỏi về chính sách trả góp', 'Cho mình hỏi cửa hàng có hỗ trợ trả góp 0% cho MacBook Air M2 không ạ?', 1, '2026-11-29 10:15:00');

-- --------------------------------------------------------
-- Table structure for table `tbl_customer`
-- --------------------------------------------------------
CREATE TABLE `tbl_customer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) DEFAULT NULL,
  `fullname` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `tel` varchar(20) NOT NULL DEFAULT '',
  `add` varchar(255) NOT NULL DEFAULT '',
  `register_date` datetime NOT NULL DEFAULT current_timestamp(),
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_email` (`email`),
  UNIQUE KEY `uq_customer_username` (`username`),
  KEY `idx_customer_active` (`active`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_customer` (`id`, `username`, `fullname`, `email`, `password`, `tel`, `add`, `register_date`, `active`) VALUES
(1, 'khachhang1', 'Nguyễn Văn An', 'khachhang1@gmail.com', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', '0912184155', '18 Lý Thường Kiệt, Hoàn Kiếm, Hà Nội', '2026-10-15 13:00:59', 1),
(2, 'khachhang2', 'Lê Thị Bình', 'khachhang2@gmail.com', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', '0988112233', '112 Nguyễn Văn Cừ, Long Biên, Hà Nội', '2026-11-02 17:06:44', 1),
(3, 'admin', 'Quản Trị Viên Chính', 'huyleanh2409@gmail.com', '$2y$12$TEX4cLhuhUOrPam9LBL97.9C9YDURjsfY31f5mP9Sgr.lnQG3a6..', '', '', '2026-12-04 14:38:25', 1),
(4, 'anhhuy', 'Lê Anh Huy', 'huyleanhlac2ts4.2023@gmail.com', '$2y$12$oz577.fV/reGszQBQkp9XOnK/BZChnwBDlx3zfORSE9VYrJSw2lXe', '1234567890', 'Thanh Hoa', '2026-12-04 14:38:57', 1);

-- --------------------------------------------------------
-- Table structure for table `tbl_group_news`
-- --------------------------------------------------------
CREATE TABLE `tbl_group_news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_news_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_group_news` (`id`, `name`) VALUES
(2, 'Đánh Giá Laptop'),
(4, 'Khuyến Mãi & Sự Kiện'),
(1, 'Tin Công Nghệ'),
(3, 'Tư Vấn Chọn Mua');

-- --------------------------------------------------------
-- Table structure for table `tbl_group_product`
-- --------------------------------------------------------
CREATE TABLE `tbl_group_product` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `level` int(11) NOT NULL DEFAULT 0 COMMENT '0: Danh mục cha, >0: id danh mục cha',
  `serial` varchar(50) NOT NULL DEFAULT '',
  `description` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gp_level` (`level`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_group_product` (`id`, `name`, `level`, `serial`, `description`) VALUES
(1, 'Laptop theo Hãng', 0, 'HANG', 'Phân loại laptop theo thương hiệu sản xuất'),
(2, 'Laptop theo Nhu cầu', 0, 'NHUCAU', 'Phân loại laptop theo mục đích sử dụng'),
(3, 'Apple MacBook', 1, 'MAC', 'Các dòng MacBook Air, MacBook Pro chip Apple Silicon'),
(4, 'Dell', 1, 'DELL', 'Laptop Dell XPS, Inspiron, Latitude, Vostro'),
(5, 'ASUS', 1, 'ASUS', 'Laptop ASUS Vivobook, Zenbook, ROG, TUF Gaming'),
(6, 'HP', 1, 'HP', 'Laptop HP Pavilion, Envy, Victus, ProBook'),
(7, 'Lenovo', 1, 'LENOVO', 'Laptop Lenovo ThinkPad, IdeaPad, Legion, Yoga'),
(8, 'Acer', 1, 'ACER', 'Laptop Acer Aspire, Swift, Nitro, Predator'),
(9, 'MSI', 1, 'MSI', 'Laptop MSI Gaming Katana, Cyborg, Modern, Prestige'),
(10, 'Laptop Gaming', 2, 'GAMING', 'Laptop hiệu năng cao, card đồ họa rời chuyên chơi game'),
(11, 'Laptop Văn phòng - Học tập', 2, 'VANPHONG', 'Laptop bền bỉ, pin lâu cho sinh viên và nhân viên văn phòng'),
(12, 'Laptop Đồ họa - Kỹ thuật', 2, 'DOHOA', 'Laptop màn hình chuẩn màu, cấu hình mạnh cho thiết kế, render'),
(13, 'Laptop Mỏng nhẹ - Cao cấp', 2, 'MONGNHE', 'Ultrabook sang trọng, trọng lượng nhẹ dưới 1.4kg');

-- --------------------------------------------------------
-- Table structure for table `tbl_group_user`
-- --------------------------------------------------------
CREATE TABLE `tbl_group_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `permissions` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_user_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_group_user` (`id`, `name`, `permissions`) VALUES
(1, 'Super Administrator', '*'),
(2, 'Admin Product', 'product,category'),
(3, 'Admin News', 'news'),
(4, 'Admin Contact', 'contact'),
(5, 'Admin About', 'about,slides'),
(6, 'Admin Cart', 'cart,customer');

-- --------------------------------------------------------
-- Table structure for table `tbl_news`
-- --------------------------------------------------------
CREATE TABLE `tbl_news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `id_group` int(11) NOT NULL,
  `photo` varchar(255) NOT NULL DEFAULT 'images/tintuc/news-gaming-2026.svg',
  `sumary` text DEFAULT NULL,
  `detail` mediumtext DEFAULT NULL,
  `post_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_news_title` (`title`),
  KEY `idx_news_group` (`id_group`),
  KEY `idx_news_post_date` (`post_date`),
  CONSTRAINT `fk_news_group` FOREIGN KEY (`id_group`) REFERENCES `tbl_group_news` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_news` (`id`, `title`, `id_group`, `photo`, `sumary`, `detail`, `post_date`) VALUES
(1, 'Top Laptop Gaming đáng mua nhất trong phân khúc 20 - 30 triệu đồng', 3, 'images/tintuc/news-gaming-2026.svg', 'Tổng hợp những mẫu laptop gaming sở hữu card RTX 4050/4060, màn hình 144Hz-165Hz mượt mà và tản nhiệt tối ưu cho game thủ và sinh viên kỹ thuật.', '<p>Trong tầm giá từ 20 đến 30 triệu đồng, người dùng hiện nay có rất nhiều lựa chọn laptop gaming cấu hình cao, đáp ứng tốt cả nhu cầu chiến game AAA lẫn làm đồ họa 3D, dựng video.</p><h4>1. ASUS ROG Strix G16 &amp; Lenovo Legion 5 Pro</h4><p>Bộ đôi này nổi bật nhờ hệ thống tản nhiệt buồng hơi/đa ống đồng giúp duy trì xung nhịp CPU/GPU ổn định trong thời gian dài, cùng màn hình độ phủ màu 100% sRGB.</p><h4>2. Acer Nitro V 15 &amp; HP Victus 16</h4><p>Nếu ưu tiên mức giá dễ tiếp cận hơn nhưng vẫn cần RTX 4050, Acer Nitro V 15 và HP Victus 16 là lựa chọn hợp lý cho sinh viên IT, cơ khí và thiết kế.</p>', '2026-11-25 09:30:00'),
(2, 'Đánh giá Apple MacBook Air M2 & MacBook Pro M3: Nên chọn máy nào?', 2, 'images/tintuc/news-macbook-m3.svg', 'So sánh hiệu năng thực tế, thời lượng pin, chất lượng màn hình Liquid Retina và khả năng nâng cấp giữa MacBook Air M2 và MacBook Pro 14 M3.', '<p>Dòng chip Apple Silicon tiếp tục khẳng định vị thế về hiệu năng trên mỗi watt điện tiêu thụ. Tuy nhiên, việc lựa chọn giữa MacBook Air M2 và MacBook Pro 14 M3 phụ thuộc lớn vào khối lượng công việc của bạn.</p><p><strong>MacBook Air M2</strong> cực kỳ mỏng nhẹ (1.24kg), không quạt tản nhiệt nên hoàn toàn yên tĩnh, pin lên đến 15-18 giờ, rất phù hợp cho văn phòng, lập trình web, di chuyển nhiều.</p><p><strong>MacBook Pro 14 M3</strong> sở hữu màn hình Mini-LED 120Hz ProMotion, hệ thống quạt tản nhiệt chủ động và nhiều cổng kết nối (HDMI, SDXC), lý tưởng cho dựng phim 4K và xử lý tác vụ nặng liên tục.</p>', '2026-11-27 14:15:00'),
(3, 'Hướng dẫn sinh viên chọn Laptop theo từng chuyên ngành học', 3, 'images/tintuc/news-chon-laptop-sv.svg', 'Bí quyết chọn cấu hình CPU, RAM, SSD và kích thước màn hình chuẩn xác cho sinh viên Kinh tế, CNTT, Thiết kế đồ họa và Kỹ thuật.', '<p>Mỗi ngành học có yêu cầu phần mềm khác nhau, vì vậy chọn đúng laptop ngay từ năm nhất sẽ giúp bạn tiết kiệm chi phí và sử dụng ổn định suốt 4-5 năm đại học.</p><ul><li><strong>Khối ngành Kinh tế - Văn phòng:</strong> Ưu tiên máy mỏng nhẹ dưới 1.5kg, CPU Core i5/Ryzen 5, RAM 16GB, SSD 512GB, pin lâu.</li><li><strong>Khối ngành CNTT - Lập trình:</strong> Cần CPU đa nhân tốt, RAM tối thiểu 16GB (nên chọn máy nâng cấp được RAM), bàn phím gõ êm.</li><li><strong>Khối ngành Thiết kế - Kiến trúc:</strong> Bắt buộc có card đồ họa rời RTX và màn hình chuẩn màu 100% sRGB trở lên.</li></ul>', '2026-11-29 11:00:00'),
(4, '5 thói quen giúp tăng tuổi thọ pin và bảo vệ Laptop bền bỉ như mới', 1, 'images/tintuc/news-bao-duong-laptop.svg', 'Những lưu ý quan trọng về cách sạc pin, vệ sinh tản nhiệt định kỳ và sử dụng laptop đúng cách để tránh chai pin và quá nhiệt.', '<p>Laptop là thiết bị đồng hành hàng ngày trong công việc và học tập. Việc chăm sóc đúng cách giúp máy duy trì hiệu năng ổn định và kéo dài tuổi thọ linh kiện:</p><ol><li>Không đặt laptop trực tiếp lên chăn, gối khi chạy tác vụ nặng vì sẽ bít khe hút gió.</li><li>Vệ sinh bụi bẩn quạt tản nhiệt và thay keo tản nhiệt mỗi 6 - 12 tháng.</li><li>Kích hoạt chế độ giới hạn sạc 80% nếu thường xuyên cắm sạc cố định tại bàn làm việc.</li><li>Sử dụng túi chống sốc vừa vặn khi mang theo di chuyển.</li></ol>', '2026-12-01 08:45:00');

-- --------------------------------------------------------
-- Table structure for table `tbl_order`
-- --------------------------------------------------------
CREATE TABLE `tbl_order` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_code` varchar(30) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `id_customer` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL DEFAULT '',
  `customer_email` varchar(150) NOT NULL DEFAULT '',
  `customer_phone` varchar(20) NOT NULL DEFAULT '',
  `shipping_address` varchar(300) NOT NULL DEFAULT '',
  `note` text DEFAULT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'COD',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: Chờ xác nhận, 1: Đang xử lý, 2: Đang giao, 3: Hoàn thành, 4: Đã hủy',
  `total_all` decimal(15,0) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_code` (`order_code`),
  KEY `idx_order_customer` (`id_customer`),
  KEY `idx_order_status_date` (`status`,`order_date`),
  KEY `idx_order_date` (`order_date`),
  CONSTRAINT `fk_order_customer` FOREIGN KEY (`id_customer`) REFERENCES `tbl_customer` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_order` (`id`, `order_code`, `order_date`, `id_customer`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `note`, `payment_method`, `status`, `total_all`) VALUES
(1, 'DH2026112501', '2026-11-25 15:30:00', 1, 'Nguyễn Văn An', 'khachhang1@gmail.com', '0912184155', '18 Lý Thường Kiệt, Hoàn Kiếm, Hà Nội', 'Giao giờ hành chính giúp mình', 'COD', 3, 23490000),
(2, 'DH2026113002', '2026-11-30 10:15:00', 2, 'Lê Thị Bình', 'khachhang2@gmail.com', '0988112233', '112 Nguyễn Văn Cừ, Long Biên, Hà Nội', 'Cài giúp bộ Office văn phòng', 'Chuyển khoản', 1, 35480000);

-- --------------------------------------------------------
-- Table structure for table `tbl_product`
-- --------------------------------------------------------
CREATE TABLE `tbl_product` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) NOT NULL,
  `price` decimal(15,0) unsigned NOT NULL DEFAULT 0,
  `old_price` decimal(15,0) unsigned NOT NULL DEFAULT 0,
  `id_group` int(11) NOT NULL,
  `usage_group` int(11) NOT NULL DEFAULT 11 COMMENT 'ID nhóm nhu cầu (10,11,12,13)',
  `brand` varchar(100) NOT NULL DEFAULT '',
  `cpu` varchar(150) NOT NULL DEFAULT '',
  `ram` varchar(100) NOT NULL DEFAULT '',
  `storage` varchar(100) NOT NULL DEFAULT '',
  `gpu` varchar(150) NOT NULL DEFAULT '',
  `screen` varchar(150) NOT NULL DEFAULT '',
  `os` varchar(100) NOT NULL DEFAULT 'Windows 11 Home',
  `weight` varchar(50) NOT NULL DEFAULT '',
  `battery` varchar(100) NOT NULL DEFAULT '',
  `warranty` varchar(100) NOT NULL DEFAULT '12 tháng chính hãng',
  `stock` int(11) unsigned NOT NULL DEFAULT 10,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `photo` varchar(255) DEFAULT NULL,
  `sumary` text DEFAULT NULL,
  `detail` mediumtext DEFAULT NULL,
  `post_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_name` (`name`),
  KEY `idx_prod_group` (`id_group`),
  KEY `idx_prod_usage` (`usage_group`),
  KEY `idx_prod_featured` (`featured`,`id`),
  KEY `idx_prod_price` (`price`),
  KEY `idx_prod_stock` (`stock`),
  CONSTRAINT `fk_product_group` FOREIGN KEY (`id_group`) REFERENCES `tbl_group_product` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_product_usage` FOREIGN KEY (`usage_group`) REFERENCES `tbl_group_product` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_product` (`id`, `name`, `price`, `old_price`, `id_group`, `usage_group`, `brand`, `cpu`, `ram`, `storage`, `gpu`, `screen`, `os`, `weight`, `battery`, `warranty`, `stock`, `featured`, `photo`, `sumary`, `detail`, `post_date`) VALUES
(1, 'Apple MacBook Air 13 inch M2 (8GB/256GB SSD)', 23490000, 26990000, 3, 13, 'Apple', 'Apple M2 (8 nhân CPU)', '8GB Unified', '256GB SSD', '8 nhân GPU tích hợp', '13.6\" Liquid Retina (2560x1664)', 'macOS', '1.24 kg', '52.6 Wh (lên đến 18 giờ)', '12 tháng Apple Việt Nam', 15, 1, 'images/sanpham/macbook-air-m2.svg', 'Thiết kế nhôm nguyên khối siêu mỏng 11.3mm, chip Apple M2 mạnh mẽ, màn hình Liquid Retina sắc nét và pin dùng cả ngày.', '<p><strong>Apple MacBook Air M2 13.6 inch</strong> sở hữu ngôn ngữ thiết kế hiện đại, vuông vức và cực kỳ cơ động với trọng lượng chỉ 1.24 kg.</p><ul><li>Chip Apple M2 xử lý mượt mà công việc văn phòng, lập trình, chỉnh sửa ảnh Lightroom/Photoshop.</li><li>Màn hình Liquid Retina độ sáng 500 nits, hỗ trợ 1 tỷ màu sắc rực rỡ.</li><li>Cổng sạc MagSafe 3 tiện lợi cùng 2 cổng Thunderbolt / USB 4.</li><li>Bàn phím Magic Keyboard êm ái tích hợp bảo mật vân tay Touch ID.</li></ul>', '2026-11-20 10:00:00'),
(2, 'Apple MacBook Pro 14 inch M3 (16GB/512GB SSD)', 39990000, 42990000, 3, 12, 'Apple', 'Apple M3 (8 nhân CPU)', '16GB Unified', '512GB SSD', '10 nhân GPU tích hợp', '14.2\" Liquid Retina XDR 120Hz', 'macOS', '1.55 kg', '70 Wh (lên đến 22 giờ)', '12 tháng Apple Việt Nam', 8, 1, 'images/sanpham/macbook-pro-14-m3.svg', 'Hiệu năng chuyên nghiệp cho dựng phim, thiết kế đồ họa và lập trình với màn hình Liquid Retina XDR 120Hz ProMotion.', '<p><strong>MacBook Pro 14 M3</strong> là cỗ máy làm việc di động đỉnh cao dành cho nhà sáng tạo nội dung và kỹ sư phần mềm.</p><ul><li>Màn hình Mini-LED Liquid Retina XDR độ sáng HDR 1600 nits, tần số quét 120Hz mượt mà.</li><li>RAM 16GB đa nhiệm thoải mái nhiều trình duyệt, Docker, Xcode hoặc Final Cut Pro.</li><li>Đầy đủ cổng kết nối: HDMI, khe thẻ nhớ SDXC, MagSafe 3, 2x Thunderbolt.</li></ul>', '2026-11-21 09:00:00'),
(3, 'Dell XPS 13 9340 (Core Ultra 7/16GB/512GB)', 36900000, 39500000, 4, 13, 'Dell', 'Intel Core Ultra 7 155H', '16GB LPDDR5x', '512GB SSD NVMe', 'Intel Arc Graphics', '13.4\" FHD+ 120Hz InfinityEdge', 'Windows 11 Home', '1.19 kg', '3-cell 55Wh', '12 tháng Dell ProSupport', 7, 1, 'images/sanpham/dell-xps-13-9340.svg', 'Ultrabook doanh nhân cao cấp bậc nhất từ Dell với vỏ nhôm CNC, viền màn hình siêu mỏng InfinityEdge và chip Intel Core Ultra AI.', '<p><strong>Dell XPS 13 9340</strong> kết hợp hoàn hảo giữa nghệ thuật chế tác và sức mạnh AI thế hệ mới.</p><ul><li>Chip Intel Core Ultra 7 tích hợp NPU tăng tốc các tác vụ trí tuệ nhân tạo.</li><li>Bàn phím tràn viền hiện đại cùng dãy phím chức năng cảm ứng tinh tế.</li><li>Trọng lượng siêu nhẹ 1.19 kg dễ dàng mang theo trong mọi chuyến công tác.</li></ul>', '2026-11-22 11:00:00'),
(4, 'Dell Inspiron 15 3530 (Core i5-1335U/16GB/512GB)', 15490000, 17290000, 4, 11, 'Dell', 'Intel Core i5-1335U', '16GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe Graphics', '15.6\" FHD 120Hz Anti-Glare', 'Windows 11 Home + Office', '1.66 kg', '3-cell 41Wh', '12 tháng chính hãng Dell', 20, 1, 'images/sanpham/dell-inspiron-15-3530.svg', 'Laptop học tập - văn phòng quốc dân với màn hình lớn 15.6 inch 120Hz, bàn phím số tiện lợi và RAM 16GB sẵn sàng.', '<p><strong>Dell Inspiron 15 3530</strong> mang lại trải nghiệm làm việc ổn định, bền bỉ chuẩn Dell trong tầm giá cực kỳ hợp lý.</p><ul><li>CPU Intel Gen 13 tiết kiệm điện, xử lý nhanh chóng Excel dữ liệu lớn, kế toán, học tập online.</li><li>Màn hình 15.6 inch tần số quét 120Hz chống chói bảo vệ mắt.</li><li>Tặng kèm bản quyền Windows 11 và Office Home &amp; Student.</li></ul>', '2026-11-23 08:30:00'),
(5, 'ASUS ROG Strix G16 (i7-13650HX/16GB/512GB/RTX 4060)', 33990000, 37990000, 5, 10, 'ASUS', 'Intel Core i7-13650HX', '16GB DDR5', '512GB SSD PCIe 4.0', 'NVIDIA GeForce RTX 4060 8GB', '16.0\" FHD+ 165Hz 100% sRGB', 'Windows 11 Home', '2.50 kg', '4-cell 90Wh', '24 tháng chính hãng ASUS', 9, 1, 'images/sanpham/asus-rog-strix-g16.svg', 'Chiến thần Gaming với chip dòng HX 14 nhân, card đồ họa RTX 4060 8GB, màn hình 165Hz chuẩn màu và tản nhiệt 3 quạt ROG.', '<p><strong>ASUS ROG Strix G16</strong> được thiết kế dành cho game thủ hardcore và người dùng làm đồ họa 3D chuyên sâu.</p><ul><li>RTX 4060 8GB TGP 140W hỗ trợ DLSS 3 chiến mượt mọi tựa game AAA ở thiết lập High/Ultra.</li><li>Hệ thống tản nhiệt Tri-Fan kết hợp keo kim loại lỏng Conductonaut Extreme giữ máy luôn mát mẻ.</li><li>LED RGB Per-Key đậm chất gaming cùng MUX Switch tối ưu hiệu năng.</li></ul>', '2026-11-24 14:00:00'),
(6, 'ASUS Vivobook 15 OLED (i5-13500H/16GB/512GB)', 16990000, 18990000, 5, 11, 'ASUS', 'Intel Core i5-13500H', '16GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe Graphics', '15.6\" FHD OLED 100% DCI-P3', 'Windows 11 Home', '1.70 kg', '3-cell 50Wh', '24 tháng chính hãng ASUS', 14, 1, 'images/sanpham/asus-vivobook-15-oled.svg', 'Màn hình OLED rực rỡ chuẩn điện ảnh 100% DCI-P3 kết hợp CPU hiệu năng cao dòng H cho trải nghiệm làm việc và giải trí tuyệt vời.', '<p><strong>ASUS Vivobook 15 OLED</strong> nổi bật trong phân khúc tầm trung nhờ tấm nền OLED cao cấp bảo vệ mắt và hiển thị màu sắc chính xác.</p><ul><li>Đạt chuẩn PANTONE Validated, phù hợp cả làm việc văn phòng lẫn chỉnh sửa ảnh bán chuyên.</li><li>Bản lề mở 180 độ linh hoạt, nắp che webcam vật lý an toàn.</li></ul>', '2026-11-25 10:15:00'),
(7, 'HP Victus 16 (Ryzen 7 7840HS/16GB/512GB/RTX 4050)', 23490000, 26490000, 6, 10, 'HP', 'AMD Ryzen 7 7840HS', '16GB DDR5', '512GB SSD NVMe', 'NVIDIA GeForce RTX 4050 6GB', '16.1\" FHD 144Hz IPS', 'Windows 11 Home', '2.33 kg', '4-cell 70Wh', '12 tháng chính hãng HP', 11, 1, 'images/sanpham/hp-victus-16.svg', 'Laptop gaming thiết kế tối giản sang trọng, phù hợp mang đi học lẫn đi làm với chip Ryzen 7 7840HS mạnh mẽ và RTX 4050.', '<p><strong>HP Victus 16</strong> mang ngoại hình thanh lịch ít hầm hố, dễ dàng hòa nhập trong môi trường văn phòng nhưng ẩn chứa sức mạnh gaming vượt trội.</p><ul><li>Vi xử lý AMD Ryzen 7 7840HS mát mẻ, tối ưu đa nhân.</li><li>Màn hình lớn 16.1 inch tần số quét 144Hz cho chuyển động mượt mà.</li><li>Âm thanh tinh chỉnh bởi B&amp;O sống động.</li></ul>', '2026-11-26 09:40:00'),
(8, 'HP Envy x360 14 (Core Ultra 5/16GB/512GB/Cảm ứng)', 24990000, 27990000, 6, 13, 'HP', 'Intel Core Ultra 5 125U', '16GB LPDDR5', '512GB SSD NVMe', 'Intel Graphics', '14.0\" 2.8K OLED Touch 360°', 'Windows 11 Home', '1.39 kg', '3-cell 59Wh', '12 tháng chính hãng HP', 10, 0, 'images/sanpham/hp-envy-x360-14.svg', 'Laptop xoay gập 360 độ cảm ứng đa điểm kèm bút stylus, màn hình 2.8K OLED sắc nét cho sáng tạo và thuyết trình.', '<p><strong>HP Envy x360 14</strong> linh hoạt biến hóa giữa chế độ laptop và máy tính bảng chỉ với một thao tác gập mở.</p><ul><li>Màn hình cảm ứng 2.8K OLED hỗ trợ bút cảm ứng chính xác, lý tưởng cho ghi chú và phác thảo.</li><li>Camera 5MP hỗ trợ nhận diện khuôn mặt Windows Hello.</li></ul>', '2026-11-27 16:00:00'),
(9, 'Lenovo Legion 5 Pro (i7-14650HX/16GB/1TB/RTX 4060)', 38490000, 41990000, 7, 12, 'Lenovo', 'Intel Core i7-14650HX', '16GB DDR5 5600MHz', '1TB SSD NVMe', 'NVIDIA GeForce RTX 4060 8GB', '16.0\" WQXGA 240Hz 500 nits', 'Windows 11 Home', '2.50 kg', '4-cell 80Wh', '24 tháng Lenovo Premium Care', 6, 1, 'images/sanpham/lenovo-legion-5-pro.svg', 'Đỉnh cao laptop Gaming & Đồ họa 2K+ 240Hz với độ sáng 500 nits, ổ cứng 1TB SSD rộng rãi và tản nhiệt Legion ColdFront.', '<p><strong>Lenovo Legion 5 Pro</strong> luôn nằm trong top laptop được cộng đồng game thủ và kỹ sư đồ họa yêu thích nhất.</p><ul><li>Màn hình tỷ lệ 16:10 độ phân giải WQXGA (2560x1600) 240Hz 100% sRGB, DisplayHDR 400.</li><li>Bàn phím TrueStrike hành trình sâu cho cảm giác gõ và thao tác game chính xác.</li></ul>', '2026-11-28 13:20:00'),
(10, 'Lenovo ThinkPad X1 Carbon Gen 11 (i7-1355U/16GB/512GB)', 35900000, 39900000, 7, 13, 'Lenovo', 'Intel Core i7-1355U', '16GB LPDDR5', '512GB SSD NVMe', 'Intel Iris Xe Graphics', '14.0\" WUXGA 100% sRGB', 'Windows 11 Pro', '1.12 kg', '57Wh sạc nhanh', '36 tháng Premier Support', 5, 0, 'images/sanpham/lenovo-thinkpad-x1-carbon.svg', 'Biểu tượng laptop doanh nhân siêu bền chuẩn quân đội MIL-STD-810H, vỏ sợi carbon siêu nhẹ chỉ 1.12 kg và bàn phím trứ danh.', '<p><strong>ThinkPad X1 Carbon Gen 11</strong> là chuẩn mực cho giới quản lý, lập trình viên và doanh nhân thường xuyên di chuyển.</p><ul><li>Khung sợi carbon + hợp kim magie siêu nhẹ 1.12 kg nhưng cực kỳ chắc chắn.</li><li>Bàn phím ThinkPad chống tràn với TrackPoint huyền thoại.</li><li>Bảo mật doanh nghiệp toàn diện với cảm biến vân tay, IR Camera và chip TPM 2.0.</li></ul>', '2026-11-29 15:10:00'),
(11, 'Acer Nitro V 15 (i5-13420H/16GB/512GB/RTX 4050)', 19990000, 22490000, 8, 10, 'Acer', 'Intel Core i5-13420H', '16GB DDR5', '512GB SSD NVMe', 'NVIDIA GeForce RTX 4050 6GB', '15.6\" FHD 144Hz IPS', 'Windows 11 Home', '2.10 kg', '4-cell 57Wh', '12 tháng bảo hành 3S1 Acer', 18, 1, 'images/sanpham/acer-nitro-v-15.svg', 'Laptop gaming quốc dân dưới 20 triệu sở hữu RTX 4050 6GB, RAM DDR5 16GB và dịch vụ bảo hành nhanh 3S1 của Acer.', '<p><strong>Acer Nitro V 15</strong> mang hiệu năng thế hệ mới RTX 40 Series đến gần hơn với học sinh, sinh viên và game thủ tầm trung.</p><ul><li>Hệ thống 2 quạt tản nhiệt đối lưu hiệu quả, giữ nhiệt độ ổn định khi chơi Valorant, CS2, GTA V.</li><li>Hỗ trợ cổng Thunderbolt 4 tốc độ cao và Wi-Fi 6.</li></ul>', '2026-11-30 11:30:00'),
(12, 'MSI Katana 15 B13V (i7-13620H/16GB/1TB/RTX 4060)', 27990000, 31490000, 9, 12, 'MSI', 'Intel Core i7-13620H', '16GB DDR5', '1TB SSD NVMe', 'NVIDIA GeForce RTX 4060 8GB', '15.6\" FHD 144Hz IPS', 'Windows 11 Home', '2.25 kg', '3-cell 53.5Wh', '24 tháng chính hãng MSI', 12, 0, 'images/sanpham/msi-katana-15.svg', 'Thanh kiếm chiến game và đồ họa MSI Katana 15 trang bị RTX 4060 8GB, SSD 1TB thoải mái lưu trữ dự án và game nặng.', '<p><strong>MSI Katana 15</strong> trang bị hệ thống tản nhiệt Cooler Boost 5 với 2 quạt và 6 ống đồng dẫn nhiệt chung cho CPU và GPU.</p><ul><li>Bàn phím Gaming RGB 4 vùng nổi bật cụm phím WASD.</li><li>Ổ cứng SSD 1TB tốc độ cao lưu trữ hàng chục tựa game và file đồ họa nặng.</li></ul>', '2026-12-01 10:00:00');

-- --------------------------------------------------------
-- Table structure for table `tbl_order_detail`
-- --------------------------------------------------------
CREATE TABLE `tbl_order_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_order` int(11) NOT NULL,
  `id_product` int(11) DEFAULT NULL,
  `product_name` varchar(250) NOT NULL DEFAULT '',
  `quantity` int(11) unsigned NOT NULL DEFAULT 1,
  `price` decimal(15,0) NOT NULL DEFAULT 0,
  `total` decimal(15,0) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_od_order` (`id_order`),
  KEY `idx_od_product` (`id_product`),
  CONSTRAINT `fk_od_order` FOREIGN KEY (`id_order`) REFERENCES `tbl_order` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_od_product` FOREIGN KEY (`id_product`) REFERENCES `tbl_product` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_order_detail` (`id`, `id_order`, `id_product`, `product_name`, `quantity`, `price`, `total`) VALUES
(1, 1, 1, 'Apple MacBook Air 13 inch M2 (8GB/256GB SSD)', 1, 23490000, 23490000),
(2, 2, 4, 'Dell Inspiron 15 3530 (Core i5-1335U/16GB/512GB)', 1, 15490000, 15490000),
(3, 2, 11, 'Acer Nitro V 15 (i5-13420H/16GB/512GB/RTX 4050)', 1, 19990000, 19990000);

-- --------------------------------------------------------
-- Table structure for table `tbl_slides`
-- --------------------------------------------------------
CREATE TABLE `tbl_slides` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL,
  `photo` varchar(255) NOT NULL,
  `sumary` varchar(300) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `post_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slides_title` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_slides` (`id`, `title`, `photo`, `sumary`, `link`, `post_date`) VALUES
(1, 'Siêu Sale Laptop Gaming RTX 40 Series - Giảm đến 4 Triệu', 'images/slides/slide_20261204_145828_f8aadc.webp', 'Tặng kèm Balo Gaming + Chuột không dây + Vệ sinh máy trọn đời.', 'index.php?mod=product&group=10', '2026-11-28 08:00:00'),
(2, 'Apple MacBook Chính Hãng - Trả Góp 0% Lãi Suất', 'images/slides/slide_20261204_150155_66783d.webp', 'MacBook Air M2 chỉ từ 23.490.000đ - Bảo hành Apple Việt Nam.', 'index.php?mod=product&group=3', '2026-11-29 08:00:00'),
(3, 'Laptop Văn Phòng & Sinh Viên - Ưu Đãi Tựu Trường', 'images/slides/slide_20261204_151121_9cd691.jpg', 'Mỏng nhẹ, pin trâu, cài đặt phần mềm miễn phí khi mua tại LaptopStore.', 'index.php?mod=product&group=11', '2026-12-01 08:00:00');

-- --------------------------------------------------------
-- Table structure for table `tbl_user`
-- --------------------------------------------------------
CREATE TABLE `tbl_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `fullname` varchar(150) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL,
  `id_group_user` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_group` (`id_group_user`),
  KEY `idx_user_status` (`status`),
  CONSTRAINT `fk_user_group` FOREIGN KEY (`id_group_user`) REFERENCES `tbl_group_user` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_user` (`id`, `username`, `fullname`, `password`, `id_group_user`, `email`, `status`) VALUES
(1, 'admin', 'Quản Trị Viên Chính', '999999999', 1, 'huyleanh2409@gmail.com', 1),
(3, 'admin_product', 'Nhân viên Sản phẩm', '123456789', 2, 'product@laptopstore.vn', 1),
(4, 'admin_news', 'Biên tập viên Tin tức', '123456789', 3, 'news@laptopstore.vn', 1),
(5, 'admin_cart', 'Nhân viên Đơn hàng', '123456789', 6, 'orders@laptopstore.vn', 1);

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;