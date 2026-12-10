SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Admin', 'admin@helia.com', '$2y$10$TuTknvkkipxK.Nc8inQdleBH1FxZYB//XG3.KFBJ/g8scqQANJmze', '2026-11-18 09:16:32');

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'Electronics & Gadgets', '2026-05-01 03:00:00'),
(2, 'Sports & Fitness', '2026-05-01 03:05:00'),
(3, 'Fashion & Lifestyle', '2026-05-01 03:10:00'),
(4, 'Home & Kitchen', '2026-05-01 03:15:00'),
(5, 'Books & Stationery', '2026-05-01 03:20:00'),
(6, 'Health & Personal Care', '2026-05-01 03:25:00');

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT '',
  `order_code` varchar(20) DEFAULT NULL,
  `category` enum('Delivery Delay','Product Issue','Payment Query','Return & Refund','General Feedback') NOT NULL DEFAULT 'General Feedback',
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `complaints` (`id`, `user_id`, `name`, `email`, `phone`, `order_code`, `category`, `subject`, `message`, `status`, `admin_reply`, `created_at`, `updated_at`) VALUES
(1, 6, 'Farhana Akter', 'farhana.akter@gmail.com', '01734917268', '9', 'Product Issue', 'Loose stitching on one panjabi cuff', 'I ordered two Premium Cotton Panjabis for my husband and my brother. One of them has loose stitching on the left cuff after the first wash, while the other one is perfect. Can you replace it before our next family dawat?', 'Resolved', 'Hi Farhana, we are very sorry about the loose stitching. A free replacement panjabi in the same size and colour has been handed to our Chattogram courier, and the rider will collect the faulty one from your door in Nasirabad. No extra charge applies.', '2026-09-12 05:20:00', '2026-09-13 09:45:00'),
(2, 12, 'Tasnim Ferdous', 'tasnim.ferdous@gmail.com', '01638472915', '12', 'Return & Refund', 'Saree blouse piece is shorter than expected', 'The Jamdani-inspired saree is beautiful, but the unstitched blouse piece is only about 80cm, which is too short for my tailor. Is it possible to get a longer blouse piece or a partial refund?', 'Resolved', 'Hi Tasnim, thank you for the photos. Our weaving partner in Rupganj has sent a matching 1 metre blouse piece, and it was delivered to your Banani address on 21 October. We have also shared your feedback so future pieces are cut longer.', '2026-10-14 10:05:00', '2026-10-21 08:30:00'),
(3, 3, 'Nafis Sadik', 'nafis.sadik@gmail.com', '01915672384', '17', 'Delivery Delay', 'Smartwatch parcel still not delivered', 'My order #17 shows Shipped since 16 November, but I have not received any call from the delivery person yet. I need the smartwatch before a family wedding next week. Can you check where it is?', 'In Progress', 'Hi Nafis, our courier partner confirmed that your parcel reached the Mirpur 10 hub this morning. A rider will call you before 6 PM tomorrow, and we will update this ticket as soon as it is delivered.', '2026-11-19 09:10:00', '2026-11-19 13:25:00'),
(4, 4, 'Sadia Islam', 'sadia.islam@yahoo.com', '01611895430', '19', 'Payment Query', 'Exact cash amount for my COD order', 'I used the NATIONWIDE15 coupon on order #19. How much cash should I keep ready for the rider? The confirmation page shows BDT 7,607.50, but I want to be sure the discount is already included.', 'Resolved', 'Hi Sadia, yes, the 15% NATIONWIDE15 discount is already included. Please keep BDT 7,607.50 ready for the rider when your parcel arrives in Banani.', '2026-11-18 06:40:00', '2026-11-18 07:15:00'),
(5, 10, 'Ayesha Siddiqua', 'ayesha.siddiqua@gmail.com', '01817760352', '22', 'Payment Query', 'Can I pay for my order through bKash instead?', 'I placed order #22 with Cash on Delivery, but I will not be home during the day. Can I pay through bKash in advance so that the guard of our building in Uttara can receive the parcel?', 'Open', NULL, '2026-11-19 06:05:00', NULL),
(6, 9, 'Rakibul Islam', 'rakibul.islam@gmail.com', '01722581397', '20', 'Delivery Delay', 'Please deliver after 5 PM', 'Order #20 is confirmed. I work in Motijheel until 5 PM, so please ask the rider to come to my Dhanmondi address after 5 PM or on Friday morning.', 'Open', NULL, '2026-11-19 11:30:00', NULL),
(7, NULL, 'Mehedi Hasan', 'mehedi.hasan@outlook.com', '01556283419', NULL, 'General Feedback', 'When will the 20000mAh power bank be back?', 'I wanted to buy the 22.5W power bank for load-shedding at my shop in Chawkbazar, Chattogram, but it shows Out of Stock. Do you know when it will be available again?', 'Resolved', 'Hi Mehedi, thank you for asking. A new batch of the 20000mAh power bank is expected in the first week of December. Please add it to your wishlist and check back then, or call our helpline and we will keep one aside for you.', '2026-11-12 08:50:00', '2026-11-12 12:05:00'),
(8, NULL, 'Arif Chowdhury', 'arif.chowdhury@gmail.com', '01811357924', NULL, 'General Feedback', 'Delivery time and COD for Sylhet', 'I live in Zindabazar, Sylhet and would love to order the Bangla Classic Literature Box Set as a gift for my sister. How many days does nationwide courier delivery take to Sylhet, and can I still pay with Cash on Delivery outside Dhaka?', 'Open', NULL, '2026-11-20 14:15:00', NULL),
(9, 13, 'Arif Mahmud', 'showcase@helia.com', '01711223344', '23', 'Product Issue', 'USB charging cable missing from the trimmer box', 'My Rechargeable Beard & Hair Trimmer arrived today with both guide combs and the cleaning brush, but the USB charging cable is missing from the box. The sneakers and the frying pan in the same order are fine. Could you please send the cable?', 'Resolved', 'Hi Arif, we are sorry about the missing cable. A new USB charging cable has been handed to our Dhanmondi rider and will reach you by 6 PM today, free of charge. If anything else comes up, please call our helpline on +880 1334331155.', '2026-11-26 14:05:00', '2026-11-27 05:30:00'),
(10, 13, 'Arif Mahmud', 'showcase@helia.com', '01711223344', '24', 'Delivery Delay', 'Can my shipped order arrive before I travel?', 'My smartwatch and the Bangla classics box set were shipped on 7 December, but nobody has called me about delivery yet. I am travelling to Sylhet next week, so could the rider bring the parcel to House 14, Road 7, Dhanmondi before then? I will keep the cash ready.', 'In Progress', NULL, '2026-12-09 04:30:00', '2026-12-09 06:10:00');

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_percent` int(11) NOT NULL,
  `expiry_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `coupons` (`id`, `code`, `discount_percent`, `expiry_date`, `is_active`) VALUES
(1, 'HELIA10', 10, '2027-06-30', 1),
(2, 'NATIONWIDE15', 15, '2027-01-31', 1),
(3, 'SPORTS20', 20, '2027-03-31', 1),
(4, 'BANGLADESH12', 12, '2026-12-31', 1);

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `status` enum('Pending','Confirmed','Shipped','Delivered','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(30) DEFAULT '',
  `shipping_address` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT 'Cash on Delivery',
  `delivery_zone` enum('Inside Dhaka','Outside Dhaka') NOT NULL DEFAULT 'Inside Dhaka',
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tracking_code` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `total_amount`, `coupon_code`, `status`, `created_at`, `phone`, `shipping_address`, `payment_method`, `delivery_zone`, `shipping_fee`, `tracking_code`) VALUES
(1, 1, 'Tanvir Ahmed', 10950.00, NULL, 'Delivered', '2026-06-04 04:24:00', '01712458963', 'House 27, Road 9/A, Dhanmondi, Dhaka 1209', 'Cash on Delivery', 'Inside Dhaka', 0.00, 'HL-TRK-48213'),
(2, 5, 'Mahfuzur Rahman', 3240.00, NULL, 'Delivered', '2026-06-21 13:05:00', '01818204576', 'House 6, Road 2, CDA Residential Area, Agrabad, Chattogram 4100', 'bKash', 'Outside Dhaka', 0.00, 'HL-TRK-73590'),
(3, 2, 'Nusrat Jahan', 6120.00, 'HELIA10', 'Delivered', '2026-07-03 15:40:00', '01819336247', 'Flat 5B, House 14, Road 7, Sector 4, Uttara, Dhaka 1230', 'Nagad', 'Inside Dhaka', 0.00, 'HL-TRK-31846'),
(4, 7, 'Tahmid Hasan', 5800.00, NULL, 'Delivered', '2026-07-15 08:12:00', '01916448021', 'Flat 3A, Lane 4, O.R. Nizam Road, near GEC Circle, Chattogram 4000', 'Cash on Delivery', 'Outside Dhaka', 0.00, 'HL-TRK-65102'),
(5, 3, 'Nafis Sadik', 3210.00, NULL, 'Delivered', '2026-07-28 05:30:00', '01915672384', 'House 112, Road 3, Block C, Mirpur 10, Dhaka 1216', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-27459'),
(6, 4, 'Sadia Islam', 4390.00, NULL, 'Delivered', '2026-08-06 14:18:00', '01611895430', 'House 45, Road 11, Banani, Dhaka 1213', 'Nagad', 'Inside Dhaka', 0.00, 'HL-TRK-84376'),
(7, 8, 'Sabrina Chowdhury', 8055.00, 'HELIA10', 'Delivered', '2026-08-14 10:45:00', '01675209814', 'House 19, Lane 7, Block K, Halishahar Housing Estate, Chattogram 4216', 'Cash on Delivery', 'Outside Dhaka', 0.00, 'HL-TRK-19634'),
(8, 9, 'Rakibul Islam', 5980.00, NULL, 'Delivered', '2026-08-29 03:50:00', '01722581397', 'House 63, Road 27 (Old), Dhanmondi, Dhaka 1209', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-56918'),
(9, 6, 'Farhana Akter', 5412.00, 'BANGLADESH12', 'Delivered', '2026-09-08 12:22:00', '01734917268', 'House 8, Road 2, Nasirabad Housing Society, Chattogram 4209', 'Nagad', 'Outside Dhaka', 0.00, 'HL-TRK-42087'),
(10, 10, 'Ayesha Siddiqua', 6190.00, NULL, 'Delivered', '2026-09-19 07:05:00', '01817760352', 'House 9, Road 13, Sector 6, Uttara, Dhaka 1230', 'Cash on Delivery', 'Inside Dhaka', 0.00, 'HL-TRK-68741'),
(11, 11, 'Imran Hossain', 13200.00, 'SPORTS20', 'Delivered', '2026-09-27 16:10:00', '01993145768', 'House 21, Road 4, Section 2, Mirpur, Dhaka 1216', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-35270'),
(12, 12, 'Tasnim Ferdous', 7352.50, 'NATIONWIDE15', 'Delivered', '2026-10-05 06:40:00', '01638472915', 'House 31, Road 2, Block E, Banani, Dhaka 1213', 'Nagad', 'Inside Dhaka', 0.00, 'HL-TRK-79315'),
(13, 1, 'Tanvir Ahmed', 3450.00, NULL, 'Delivered', '2026-10-13 11:25:00', '01712458963', 'House 27, Road 9/A, Dhanmondi, Dhaka 1209', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-23968'),
(14, 5, 'Mahfuzur Rahman', 4300.00, NULL, 'Delivered', '2026-10-22 04:15:00', '01818204576', 'House 6, Road 2, CDA Residential Area, Agrabad, Chattogram 4100', 'Cash on Delivery', 'Outside Dhaka', 0.00, 'HL-TRK-61407'),
(15, 2, 'Nusrat Jahan', 2170.00, NULL, 'Delivered', '2026-10-30 14:55:00', '01819336247', 'Flat 5B, House 14, Road 7, Sector 4, Uttara, Dhaka 1230', 'Nagad', 'Inside Dhaka', 0.00, 'HL-TRK-47852'),
(16, 7, 'Tahmid Hasan', 8280.00, 'SPORTS20', 'Delivered', '2026-10-26 09:35:00', '01916448021', 'Flat 3A, Lane 4, O.R. Nizam Road, near GEC Circle, Chattogram 4000', 'Cash on Delivery', 'Outside Dhaka', 0.00, 'HL-TRK-15693'),
(17, 3, 'Nafis Sadik', 4990.00, NULL, 'Shipped', '2026-11-16 05:20:00', '01915672384', 'House 112, Road 3, Block C, Mirpur 10, Dhaka 1216', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-58024'),
(18, 8, 'Sabrina Chowdhury', 5340.00, NULL, 'Shipped', '2026-11-17 13:48:00', '01675209814', 'House 19, Lane 7, Block K, Halishahar Housing Estate, Chattogram 4216', 'Nagad', 'Outside Dhaka', 0.00, 'HL-TRK-86139'),
(19, 4, 'Sadia Islam', 7607.50, 'NATIONWIDE15', 'Confirmed', '2026-11-18 04:12:00', '01611895430', 'House 45, Road 11, Banani, Dhaka 1213', 'Cash on Delivery', 'Inside Dhaka', 0.00, NULL),
(20, 9, 'Rakibul Islam', 3480.00, NULL, 'Confirmed', '2026-11-18 15:30:00', '01722581397', 'House 63, Road 27 (Old), Dhanmondi, Dhaka 1209', 'bKash', 'Inside Dhaka', 0.00, NULL),
(21, 6, 'Farhana Akter', 2940.00, NULL, 'Pending', '2026-11-19 03:05:00', '01734917268', 'House 8, Road 2, Nasirabad Housing Society, Chattogram 4209', 'bKash', 'Outside Dhaka', 0.00, NULL),
(22, 10, 'Ayesha Siddiqua', 5100.00, NULL, 'Pending', '2026-11-19 05:40:00', '01817760352', 'House 9, Road 13, Sector 6, Uttara, Dhaka 1230', 'Cash on Delivery', 'Inside Dhaka', 0.00, NULL),
(23, 13, 'Arif Mahmud', 5877.00, 'HELIA10', 'Delivered', '2026-11-24 05:35:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'bKash', 'Inside Dhaka', 0.00, 'HL-TRK-39507'),
(24, 13, 'Arif Mahmud', 6840.00, NULL, 'Shipped', '2026-12-06 08:20:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'Cash on Delivery', 'Inside Dhaka', 0.00, 'HL-TRK-20261'),
(25, 13, 'Arif Mahmud', 1310.00, NULL, 'Confirmed', '2026-12-09 13:45:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'Nagad', 'Inside Dhaka', 60.00, NULL);

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `color` varchar(20) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `color`) VALUES
(1, 1, 24, 1, 8500.00, '#1D4ED8'),
(2, 1, 18, 1, 2450.00, '#FFFFFF'),
(3, 2, 15, 1, 1790.00, '#CED4DA'),
(4, 2, 9, 1, 1450.00, '#343A40'),
(5, 3, 23, 1, 6800.00, '#9F1239'),
(6, 4, 22, 1, 3450.00, '#1F2937'),
(7, 4, 10, 1, 2350.00, '#1F2937'),
(8, 5, 13, 1, 1350.00, '#212529'),
(9, 5, 7, 2, 450.00, '#1E3A8A'),
(10, 5, 1, 3, 320.00, ''),
(11, 6, 2, 3, 380.00, ''),
(12, 6, 20, 1, 3250.00, '#F8F9FA'),
(13, 7, 21, 1, 8950.00, '#212529'),
(14, 8, 16, 1, 4990.00, '#212529'),
(15, 8, 3, 1, 990.00, '#F8F9FA'),
(16, 9, 17, 2, 2450.00, '#FAF7EF'),
(17, 9, 5, 1, 1250.00, '#6F4330'),
(18, 10, 6, 1, 1650.00, '#7048E8'),
(19, 10, 8, 1, 1290.00, '#F8F9FA'),
(20, 10, 20, 1, 3250.00, '#F8F9FA'),
(21, 11, 24, 1, 8500.00, '#15803D'),
(22, 11, 12, 3, 1850.00, '#006A4E'),
(23, 11, 18, 1, 2450.00, '#FFFFFF'),
(24, 12, 23, 1, 6800.00, '#0F766E'),
(25, 12, 19, 1, 1850.00, ''),
(26, 13, 22, 1, 3450.00, '#F8FAFC'),
(27, 14, 4, 2, 2150.00, '#1F2937'),
(28, 15, 15, 1, 1790.00, '#212529'),
(29, 15, 2, 1, 380.00, ''),
(30, 16, 24, 1, 8500.00, '#DC2626'),
(31, 16, 12, 1, 1850.00, '#006A4E'),
(32, 17, 16, 1, 4990.00, '#ADB5BD'),
(33, 18, 17, 1, 2450.00, '#1E3A8A'),
(34, 18, 11, 1, 2890.00, '#1E3A8A'),
(35, 19, 21, 1, 8950.00, '#F8F9FA'),
(36, 20, 14, 1, 2190.00, '#1F2937'),
(37, 20, 8, 1, 1290.00, '#F8F9FA'),
(38, 21, 19, 1, 1850.00, ''),
(39, 21, 7, 1, 450.00, '#14532D'),
(40, 21, 1, 2, 320.00, ''),
(41, 22, 22, 1, 3450.00, '#3B5BDB'),
(42, 22, 6, 1, 1650.00, '#0EA5E9'),
(43, 23, 14, 1, 2190.00, '#1F2937'),
(44, 23, 11, 1, 2890.00, '#F8F9FA'),
(45, 23, 9, 1, 1450.00, '#7C2D12'),
(46, 24, 16, 1, 4990.00, '#212529'),
(47, 24, 19, 1, 1850.00, ''),
(48, 25, 5, 1, 1250.00, '#1F1F1F');

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `serial_number` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `color_variants` varchar(255) DEFAULT '',
  `image` varchar(255) DEFAULT '',
  `is_trending` tinyint(1) DEFAULT 0,
  `is_exclusive` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `products` (`id`, `category_id`, `serial_number`, `name`, `description`, `price`, `stock`, `color_variants`, `image`, `is_trending`, `is_exclusive`, `created_at`) VALUES
(1, 5, 'HL-BOOK-1001', 'Premium Gel Pen Set', 'Pack: 12 gel pens in assorted bright colours\nTip: 0.5mm fine point for neat, precise writing\nInk: quick-drying, smudge-resistant and fade-resistant\nGrip: soft rubber grip for long SSC and HSC revision sessions\nBarrel: transparent body shows the ink level at a glance\nBest for: class notes, bullet journals and colour-coded study plans', 320.00, 85, '', 'uploads/product_1795078238_2703.jpg', 0, 0, '2026-05-03 04:07:00'),
(2, 6, 'HL-HLTH-1002', 'Herbal Neem & Turmeric Face Wash (150ml)', 'Volume: 150ml squeeze tube\nKey ingredients: neem leaf extract and turmeric\nFormula: soap-free gel that rinses clean without tightness\nSkin type: normal to oily skin\nRemoves: sweat, dust and excess oil from humid Dhaka days\nUsage: gentle enough for morning and night use', 380.00, 70, '', 'uploads/product_1795078275_5928.jpg', 0, 0, '2026-05-04 05:14:00'),
(3, 4, 'HL-HOME-1003', 'Rechargeable LED Emergency Light', 'LEDs: 24 bright SMD LEDs with two brightness modes\nBackup: up to 6 hours on low mode after a full charge\nCharging: built-in rechargeable battery with a 220V AC charger\nBuild: sturdy carry handle and wall-hanging hook\nBest for: load-shedding at home, reading tables and shop counters', 990.00, 55, '#F8F9FA', 'uploads/product_1795078308_4202.jpg', 0, 0, '2026-05-05 06:21:00'),
(4, 1, 'HL-ELEC-1004', 'Mini UPS for WiFi Router (12V)', 'Output: 12V and 9V DC ports to power a router and an ONU together\nBackup time: around 4 to 5 hours for most home connections\nSwitchover: instant changeover the moment the power goes\nBattery: built-in rechargeable lithium-ion cells\nIn the box: mini UPS, 2 DC cables and a user guide\nKeeps running: online classes, video calls and mobile banking', 2150.00, 18, '#1F2937', 'uploads/product_1795078347_3534.jpg', 0, 0, '2026-05-06 07:28:00'),
(5, 3, 'HL-FASH-1005', 'Genuine Leather Men\'s Wallet', 'Material: full-grain cowhide leather, tanned and finished in Bangladesh\nStyle: slim bi-fold design\nCard slots: 6\nNote sections: 2 full-length pockets that hold taka notes without folding\nExtra pocket: hidden slot for receipts\nFinish: neat stitching with hand-burnished edges', 1250.00, 40, '#6F4330,#1F1F1F', 'uploads/product_1795078391_6785.jpg', 0, 1, '2026-05-07 08:35:00'),
(6, 2, 'HL-SPRT-1006', 'Anti-Slip TPE Yoga Mat (6mm)', 'Thickness: 6mm cushioning for knees and elbows on tiled floors\nMaterial: eco-friendly TPE, free from PVC and latex\nSurface: textured anti-slip grip on both sides\nSize: 183cm x 61cm\nIncludes: adjustable carry strap\nCare: wipe clean with a damp cloth after each session', 1650.00, 30, '#7048E8,#0EA5E9,#212529', 'uploads/product_1795078427_5139.jpg', 0, 0, '2026-05-08 09:42:00'),
(7, 5, 'HL-BOOK-1007', 'A5 Hardcover Dotted Journal (192 Pages)', 'Size: A5 (148mm x 210mm) hardcover\nPages: 192 pages of thick 100gsm dotted paper\nInk-friendly: no bleed-through with gel and fountain pens\nExtras: elastic closure band and ribbon bookmark\nStorage: expandable back pocket for loose papers\nBest for: bullet journaling, lecture notes and weekly planning', 450.00, 60, '#1E3A8A,#14532D,#7F1D1D', 'uploads/product_1795078483_6967.jpg', 0, 0, '2026-05-09 10:49:00'),
(8, 6, 'HL-HLTH-1008', 'Non-Contact Infrared Thermometer', 'Reading time: about 1 second, with no skin contact\nFever alert: backlit display turns red above 37.5°C\nMemory: stores the last 32 readings\nModes: body and surface temperature\nPower: 2 x AAA batteries with auto power-off\nIdeal for: homes with small children and elderly parents', 1290.00, 9, '#F8F9FA', 'uploads/product_1795078194_7491.jpg', 0, 0, '2026-05-10 11:56:00'),
(9, 4, 'HL-HOME-1009', 'Non-Stick Granite Frying Pan (26cm)', 'Diameter: 26cm with a 5cm deep wall\nCoating: PFOA-free granite-style non-stick surface\nBase: thick base that heats evenly\nWorks on: gas stoves and induction cooktops\nHandle: heat-resistant wood-finish grip\nBest for: eggs, parathas and shallow-fried fish with very little oil', 1450.00, 22, '#343A40,#7C2D12', 'uploads/product_1795078146_6288.jpg', 0, 0, '2026-05-11 03:03:00'),
(10, 1, 'HL-ELEC-1010', '20000mAh Fast-Charging Power Bank (22.5W)', 'Capacity: 20000mAh lithium-polymer cells\nFast charging: 22.5W output with PD and QC 3.0 support\nPorts: 2 x USB-A and 1 x USB-C (input and output)\nCharges: most smartphones around 4 times per full charge\nDisplay: LED indicator shows the remaining power\nBest for: long bus journeys and load-shedding', 2350.00, 0, '#1F2937,#F8F9FA', 'uploads/product_1795078112_8617.jpg', 0, 0, '2026-05-12 04:10:00'),
(11, 3, 'HL-FASH-1011', 'Canvas Low-Top Sneakers', 'Upper: breathable cotton canvas\nSole: vulcanised rubber that grips on wet monsoon streets\nInsole: cushioned for all-day comfort\nSizes: EU 39 to 44\nClosure: classic lace-up\nSizing tip: please check the size chart before ordering', 2890.00, 83, '#1E3A8A,#F8F9FA,#212529', 'uploads/product_1795078038_4371.jpg', 1, 0, '2026-05-13 05:17:00'),
(12, 2, 'HL-SPRT-1012', 'Official Bangladesh Home Jersey (Dry-Fit Edition)', 'Kit: official home jersey in bottle green and red\nFabric: lightweight dry-fit polyester that pulls sweat away\nCrest and number: heat-pressed, stays sharp wash after wash\nFit: regular athletic fit\nSizes: S to XXL\nBest for: matches, futsal sessions and cheering from the stands', 1850.00, 2, '#006A4E,#F42A41,#FFFFFF', 'uploads/product_1795077993_3336.jpg', 1, 0, '2026-05-14 06:24:00'),
(13, 5, 'HL-BOOK-1013', 'Scientific Calculator (417 Functions)', 'Functions: 417, including fractions, statistics, trigonometry and equations\nDisplay: natural textbook display\nPower: dual solar and battery\nMemory: 9 variable memories\nCase: hard slide-on protective cover\nSuitable for: SSC, HSC and university admission tests', 1350.00, 0, '#212529', 'uploads/product_1795077886_9600.jpg', 0, 0, '2026-05-15 07:31:00'),
(14, 6, 'HL-HLTH-1014', 'Rechargeable Beard & Hair Trimmer', 'Blades: self-sharpening stainless steel\nLength settings: 20, from 0.5mm to 10mm\nBattery: up to 90 minutes of use after 1 hour of charging\nCharging: USB cable, and it also runs while plugged in\nIn the box: 2 guide combs, a cleaning brush and a USB cable\nBest for: clean beard lines and quick trims at home', 2190.00, 19, '#1F2937,#1C7ED6', 'uploads/product_1795077833_8515.jpg', 0, 0, '2026-05-16 08:38:00'),
(15, 4, 'HL-HOME-1015', 'Stainless Steel Electric Kettle (1.8L)', 'Capacity: 1.8 litres\nBoiling time: about 4 minutes for a full jug of cha\nInterior: food-grade stainless steel\nSafety: auto shut-off and boil-dry protection\nBase: 360-degree cordless swivel base\nWater window: clear level indicator on the side', 1790.00, 34, '#CED4DA,#212529', 'uploads/product_1795077771_8983.jpg', 0, 0, '2026-05-17 09:45:00'),
(16, 1, 'HL-ELEC-1016', 'AMOLED Smartwatch with Bluetooth Calling', 'Display: 1.43-inch always-on AMOLED\nCalling: Bluetooth calls straight from your wrist\nHealth tracking: heart rate, sleep and daily steps\nSports modes: more than 100\nWater resistance: IP68\nBattery life: up to 7 days of typical use', 4990.00, 3, '#212529,#ADB5BD,#B76E79', 'uploads/product_1795077725_1800.jpg', 1, 0, '2026-05-18 10:52:00'),
(17, 3, 'HL-FASH-1017', 'Premium Cotton Panjabi (Eid Collection)', 'Fabric: soft, breathable cotton, pre-washed to limit shrinkage\nCollar: mandarin collar\nDetail: delicate thread embroidery along the placket\nFit: regular fit\nSizes: 38 to 46\nOccasions: Eid, weddings and Jummah prayers', 2450.00, 16, '#FAF7EF,#1E3A8A,#7F1D1D', 'uploads/product_1795077656_8858.jpg', 1, 1, '2026-05-19 11:59:00'),
(18, 2, 'HL-SPRT-1018', 'FIFA-Quality Match Football (Size 5)', 'Size: 5, the official match size\nStandard: FIFA Quality for consistent flight and bounce\nConstruction: thermo-bonded panels\nOuter: textured PU for grip in dry and rainy conditions\nBladder: butyl, holds air for weeks\nBest for: club matches, school tournaments and weekend games', 2450.00, 25, '#FFFFFF,#F08C00', 'uploads/product_1795077497_1723.jpg', 1, 0, '2026-05-20 03:06:00'),
(19, 5, 'HL-BOOK-1019', 'Bangla Classic Literature Box Set', 'Contents: 5 much-loved Bangla classic novels and story collections\nBinding: sewn hardcover editions\nPaper: quality paper with clear, easy-to-read print\nPackaging: sturdy slipcase that protects the set on your shelf\nLanguage: Bangla\nPerfect gift: for students and readers of every age', 1850.00, 12, '', 'uploads/product_1795077480_2821.jpg', 0, 1, '2026-05-21 04:13:00'),
(20, 6, 'HL-HLTH-1020', 'Digital Blood Pressure Monitor (Upper Arm)', 'Measures: systolic, diastolic and pulse rate\nOperation: fully automatic with a single button\nMemory: 2 users x 90 readings\nDisplay: large backlit screen that elderly users can read easily\nCuff: wide-range upper-arm cuff\nPower: 4 x AA batteries or USB power, with a carry pouch', 3250.00, 14, '#F8F9FA', 'uploads/product_1795077332_9973.png', 0, 0, '2026-05-22 05:20:00'),
(21, 4, 'HL-HOME-1021', 'Digital Air Fryer (5.5L)', 'Capacity: 5.5 litres, enough for a family of 4 to 5\nOil use: up to 85% less oil than deep frying\nPresets: 8 one-touch cooking programmes\nTemperature: adjustable from 80°C to 200°C\nBasket: non-stick and dishwasher safe\nBest for: crispy beguni, chicken fry and french fries', 8950.00, 6, '#212529,#F8F9FA', 'uploads/product_1795077241_5177.jpg', 0, 1, '2026-05-23 06:27:00'),
(22, 1, 'HL-ELEC-1022', 'ANC Wireless Earbuds Pro (Bluetooth 5.3)', 'Noise cancellation: active ANC with a transparency mode\nBluetooth: version 5.3 for a stable connection\nMicrophones: 4, with noise reduction for clear calls\nPlayback: 8 hours per charge, 32 hours with the case\nCharging case: USB-C\nSplash resistance: IPX4 against sweat and light rain', 3450.00, 42, '#1F2937,#F8FAFC,#3B5BDB', 'uploads/product_1795077181_9140.jpg', 1, 0, '2026-05-24 07:34:00'),
(23, 3, 'HL-FASH-1023', 'Jamdani-Inspired Half-Silk Saree', 'Fabric: lightweight half-silk\nWeave: Jamdani-inspired motifs with a rich zari border\nOrigin: woven by artisans in Rupganj, Narayanganj\nLength: 5.5 metres plus an unstitched blouse piece\nOccasions: holud nights, wedding receptions and Pohela Boishakh\nCare: dry clean only to keep the shine', 6800.00, 3, '#9F1239,#0F766E,#B45309', 'uploads/product_1795077058_8237.jpg', 1, 1, '2026-05-25 08:41:00'),
(24, 2, 'HL-SPRT-1024', 'Grade-A English Willow Cricket Bat', 'Willow: Grade-A English willow with 8 to 10 straight grains\nProfile: thick edges with a mid-to-low sweet spot\nSize: full size (SH)\nHandle: shock-absorbing cane handle with your choice of grip colour\nPreparation: pre-knocked and oiled\nBefore use: knock in for a few more hours before facing a hard leather ball', 8500.00, 7, '#1D4ED8,#DC2626,#15803D', 'uploads/product_1795076986_7611.jpg', 0, 1, '2026-05-26 09:48:00');

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `reviews` (`id`, `product_id`, `user_id`, `user_name`, `rating`, `comment`, `created_at`) VALUES
(1, 24, 1, 'Tanvir Ahmed', 5, 'Knocked it in for two evenings before taking it to the nets near Dhanmondi Lake, and the ping off the middle is superb. The grains are straight and the grip stays firm even when my hands get sweaty. Worth every taka.', '2026-06-12 14:14:00'),
(2, 18, 1, 'Tanvir Ahmed', 4, 'Holds its shape well after weeks on the rough field in our para. The bounce is true and the stitching has not loosened at all. It took a day to get the pressure right, so keep a pump handy.', '2026-06-15 12:42:00'),
(3, 15, 5, 'Mahfuzur Rahman', 5, 'Boils a full jug for the whole family\'s morning cha in about four minutes. The auto shut-off works every time and there is no plastic smell. Delivery to Agrabad took just two days.', '2026-06-28 02:05:00'),
(4, 9, 5, 'Mahfuzur Rahman', 4, 'Eggs and parathas slide right off with very little oil, and it heats evenly on our gas stove. The handle gets slightly warm during long fries, but nothing serious.', '2026-07-02 07:30:00'),
(5, 23, 2, 'Nusrat Jahan', 5, 'Wore it to my cousin\'s holud and got so many compliments. The motifs are fine and the half-silk drapes beautifully without feeling heavy. The colour matched the photos exactly.', '2026-07-12 16:18:00'),
(6, 22, 7, 'Tahmid Hasan', 5, 'The noise cancellation makes the bus ride from GEC to Patenga actually peaceful. Battery easily lasts my whole work day and the case charges quickly over USB-C.', '2026-07-22 13:47:00'),
(7, 10, 7, 'Tahmid Hasan', 4, 'Saved me during a long load-shedding last week and charged my phone almost four times. A bit heavy for the pocket, but the fast charging is real.', '2026-07-25 15:10:00'),
(8, 13, 3, 'Nafis Sadik', 5, 'Got it for my HSC exams. Every function our teachers asked for is there and the display is very clear. The solar backup is a nice bonus.', '2026-08-04 10:25:00'),
(9, 7, 3, 'Nafis Sadik', 4, 'Thick paper and my fountain pen ink does not bleed through. The dotted grid is light enough to ignore when I just want to write.', '2026-08-05 17:02:00'),
(10, 20, 4, 'Sadia Islam', 5, 'Bought it for my father. The readings match what his doctor gets at the chamber, and the large display is easy for him to read without glasses.', '2026-08-16 04:40:00'),
(11, 2, 4, 'Sadia Islam', 3, 'Gentle and does not dry out my skin, but the scent is a little strong for my taste. Works fine for daily use in this humid weather.', '2026-08-20 03:15:00'),
(12, 21, 8, 'Sabrina Chowdhury', 5, 'Makes crispy beguni and chicken fry with barely a spoon of oil. The basket is easy to wash and the presets are simple enough for my mother to use.', '2026-08-24 14:33:00'),
(13, 16, 9, 'Rakibul Islam', 4, 'The AMOLED screen is bright even under the afternoon sun and calls connect clearly through the watch. Step count is accurate. I wish the strap had a couple more holes.', '2026-09-06 06:50:00'),
(14, 3, 9, 'Rakibul Islam', 5, 'Runs around six hours on a full charge, which covers even our longest power cuts. Bright enough to light up the whole drawing room.', '2026-09-07 15:45:00'),
(15, 17, 6, 'Farhana Akter', 5, 'Ordered two for my husband and my brother before a wedding. Soft cotton, neat stitching on the placket and the sizes were spot on.', '2026-09-16 11:20:00'),
(16, 5, 6, 'Farhana Akter', 5, 'The leather feels genuinely premium and the stitching is very neat. My husband likes that taka notes fit without folding.', '2026-09-17 05:05:00'),
(17, 8, 10, 'Ayesha Siddiqua', 4, 'Quick, consistent readings that match our old digital thermometer. Very handy for checking the kids at night without waking them up.', '2026-09-26 16:55:00'),
(18, 6, 10, 'Ayesha Siddiqua', 4, 'Good grip even when I sweat, and the 6mm cushion is comfortable on our tiled floor. It had a light rubber smell for the first two days.', '2026-09-28 01:40:00'),
(19, 12, 11, 'Imran Hossain', 5, 'The fabric is breathable and dries fast after futsal. The crest and number feel premium and have not faded after several washes.', '2026-10-04 12:12:00'),
(20, 18, 11, 'Imran Hossain', 5, 'A proper match feel, much better than the cheap balls from the local market. Our weekend team in Mirpur loves it.', '2026-10-06 13:30:00'),
(21, 23, 12, 'Tasnim Ferdous', 3, 'The weave and colour are lovely, but the blouse piece was shorter than I expected. Delivery to Banani was quick and the packaging was neat.', '2026-10-14 09:48:00'),
(22, 19, 12, 'Tasnim Ferdous', 5, 'Beautiful hardcover editions with clear printing, and the box keeps them safe on my shelf. A perfect gift for any boi lover.', '2026-10-15 15:22:00'),
(23, 22, 1, 'Tanvir Ahmed', 4, 'Bought these after trying a friend\'s pair. The bass is punchy and calls stay clear even on busy Mirpur Road. The touch controls take a day to get used to.', '2026-10-20 07:58:00'),
(24, 4, 5, 'Mahfuzur Rahman', 5, 'Keeps our WiFi router and ONU running for almost five hours when the power goes. Setup took two minutes. Already ordered another one for the office.', '2026-10-29 04:36:00'),
(25, 14, 13, 'Arif Mahmud', 5, 'Sharp blades and the 20 length settings make neat beard lines really easy. The charging cable was missing from my box at first, but Helia support sent one the next day. One charge lasts me more than a week of quick trims.', '2026-11-28 15:10:00'),
(26, 11, 13, 'Arif Mahmud', 4, 'Comfortable straight out of the box, and the rubber sole grips well on wet Dhanmondi roads. The canvas breathes nicely in the heat. They run slightly small, so check the size chart before you order.', '2026-12-01 12:40:00');

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(30) DEFAULT '',
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`, `phone`, `address`) VALUES
(1, 'Tanvir Ahmed', 'tanvir.ahmed@gmail.com', '$2y$10$nlqpK/q5k3Ska.2sx.cJPOCXa8mfeVmai.8KDenEuODLDlUbwShJO', '2026-01-14 04:22:05', '01712458963', 'House 27, Road 9/A, Dhanmondi, Dhaka 1209'),
(2, 'Nusrat Jahan', 'nusrat.jahan@gmail.com', '$2y$10$xXS4E6r4uJWC9znotaHRlONeu3.iHXY2yFIp8f6h/I1lF0V1wDCxu', '2026-01-27 12:40:12', '01819336247', 'Flat 5B, House 14, Road 7, Sector 4, Uttara, Dhaka 1230'),
(3, 'Nafis Sadik', 'nafis.sadik@gmail.com', '$2y$10$LJfGT1OCtYtnguNmi8llh.Cmewo32ku.NQLdyYnX/Er1Tw6iNq05e', '2026-02-09 15:15:47', '01915672384', 'House 112, Road 3, Block C, Mirpur 10, Dhaka 1216'),
(4, 'Sadia Islam', 'sadia.islam@yahoo.com', '$2y$10$NrVcAa8QOtxMDG9vnBm2vehRdGf8bGUQ0Wa1o8oalyE0XDxEVKAUe', '2026-02-18 07:05:33', '01611895430', 'House 45, Road 11, Banani, Dhaka 1213'),
(5, 'Mahfuzur Rahman', 'mahfuzur.rahman@gmail.com', '$2y$10$nC8sWDRSqVJyZ.R4hKe10uSDNNNwkkabrIJSGyjfHvlbh2CFs2SoG', '2026-02-26 03:48:20', '01818204576', 'House 6, Road 2, CDA Residential Area, Agrabad, Chattogram 4100'),
(6, 'Farhana Akter', 'farhana.akter@gmail.com', '$2y$10$VhxevAv5H9joM0nwo0aiCOifd1Xz0TJe5bIlwGSyVubBdaYHbukHK', '2026-03-08 10:30:02', '01734917268', 'House 8, Road 2, Nasirabad Housing Society, Chattogram 4209'),
(7, 'Tahmid Hasan', 'tahmid.hasan@outlook.com', '$2y$10$uextirtNyMxJ39GZSiZIluxXliAnyc.dh6paCIPQNwpNTheWRIbty', '2026-03-17 14:12:58', '01916448021', 'Flat 3A, Lane 4, O.R. Nizam Road, near GEC Circle, Chattogram 4000'),
(8, 'Sabrina Chowdhury', 'sabrina.chowdhury@gmail.com', '$2y$10$HMlg76hrEjyPsZpJG1w9VOwbyrD6d4SPSQ0A892MuYEJqfTcWtO3K', '2026-03-29 05:27:41', '01675209814', 'House 19, Lane 7, Block K, Halishahar Housing Estate, Chattogram 4216'),
(9, 'Rakibul Islam', 'rakibul.islam@gmail.com', '$2y$10$J8Zm5ozjOMAJLQdJDzfYDuUCAcME8nZjJtikAV.lWf7J4BY.yfwXy', '2026-04-06 16:03:16', '01722581397', 'House 63, Road 27 (Old), Dhanmondi, Dhaka 1209'),
(10, 'Ayesha Siddiqua', 'ayesha.siddiqua@gmail.com', '$2y$10$EZjmu69wF/m0.kCs60ORs.0OJPUZmXSqObM8Ft9uM18bdl7gVOFSG', '2026-04-15 02:55:29', '01817760352', 'House 9, Road 13, Sector 6, Uttara, Dhaka 1230'),
(11, 'Imran Hossain', 'imran.hossain@yahoo.com', '$2y$10$rFwa7MC2ku3ZV7KyVI6vduueQ55AqzF2dBo7NfmRtTpUxBe380XLG', '2026-04-24 13:36:44', '01993145768', 'House 21, Road 4, Section 2, Mirpur, Dhaka 1216'),
(12, 'Tasnim Ferdous', 'tasnim.ferdous@gmail.com', '$2y$10$yLIPuN7wxb99SWZgIAPWvOf8reQV2v9ip/m6nwiyiZGC3HT5LjhlO', '2026-05-03 08:18:07', '01638472915', 'House 31, Road 2, Block E, Banani, Dhaka 1213'),
(13, 'Arif Mahmud', 'showcase@helia.com', '$2y$10$3fSSAE1ABkZmHEUnW04SRuRaA1TZvhNLLecJXdmpLXz8TgV3lyqQe', '2026-11-02 10:20:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka');

ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_code` (`tracking_code`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `serial_number` (`serial_number`),
  ADD KEY `category_id` (`category_id`);

ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_user` (`product_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
