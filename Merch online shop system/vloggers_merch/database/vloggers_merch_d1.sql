-- Cloudflare D1 (SQLite) Schema and Seed Data for Merch-online-shop-system
-- Converted from vloggers_merch_db.sql

DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `client_id` INTEGER NOT NULL,
  `inventory_id` INTEGER NOT NULL,
  `price` REAL NOT NULL,
  `quantity` INTEGER NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `category` TEXT NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `categories` (`id`, `category`, `description`, `status`, `date_created`) VALUES
(1, 'Clothes', 'Clothes Category', 1, '2021-07-28 10:26:56'),
(2, 'Hoodies', '&lt;p&gt;Hoodies Categories&lt;/p&gt;', 1, '2021-07-28 10:27:16');

DROP TABLE IF EXISTS `clients`;
CREATE TABLE `clients` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `lastname` TEXT NOT NULL,
  `gender` TEXT NOT NULL,
  `contact` TEXT NOT NULL,
  `email` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `default_delivery_address` TEXT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `clients` (`id`, `firstname`, `lastname`, `gender`, `contact`, `email`, `password`, `default_delivery_address`, `date_created`) VALUES
(1, 'Claire', 'Blake', 'Female', '09123456789', 'cblake@sample.com', 'cd74fae0a3adf459f73bbf187607ccea', 'Sample Address Only', '2021-07-28 13:41:33');

DROP TABLE IF EXISTS `featured_merch`;
CREATE TABLE `featured_merch` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `product_id` INTEGER NOT NULL
);

INSERT INTO `featured_merch` (`id`, `product_id`) VALUES
(1, 4),
(2, 1),
(3, 3),
(4, 5);

DROP TABLE IF EXISTS `inventory`;
CREATE TABLE `inventory` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `product_id` INTEGER NOT NULL,
  `quantity` REAL NOT NULL,
  `price` REAL NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT INTO `inventory` (`id`, `product_id`, `quantity`, `price`, `date_created`, `date_updated`) VALUES
(1, 1, 50, 300, '2021-07-28 10:36:07', NULL),
(2, 2, 50, 300, '2021-07-28 10:36:17', NULL),
(3, 3, 50, 250, '2021-07-28 10:36:26', NULL),
(4, 4, 50, 500, '2021-07-28 10:36:38', NULL),
(5, 5, 30, 550, '2021-07-28 11:38:53', NULL);

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `client_id` INTEGER NOT NULL,
  `delivery_address` TEXT NOT NULL,
  `payment_method` TEXT NOT NULL,
  `order_type` INTEGER NOT NULL,
  `amount` REAL NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 0,
  `paid` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT INTO `orders` (`id`, `client_id`, `delivery_address`, `payment_method`, `order_type`, `amount`, `status`, `paid`, `date_created`, `date_updated`) VALUES
(1, 1, 'Sample Address Only', 'Online Payment', 2, 850, 5, 1, '2021-07-28 13:50:43', '2021-07-28 13:53:26'),
(2, 1, 'Sample Address Only', 'cod', 2, 600, 0, 0, '2021-07-28 14:08:19', NULL);

DROP TABLE IF EXISTS `order_list`;
CREATE TABLE `order_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `order_id` INTEGER NOT NULL,
  `product_id` INTEGER NOT NULL,
  `quantity` INTEGER NOT NULL,
  `price` REAL NOT NULL,
  `total` REAL NOT NULL
);

INSERT INTO `order_list` (`id`, `order_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 3, 1, 250, 250),
(2, 1, 1, 2, 300, 600),
(3, 2, 1, 2, 300, 600);

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `category_id` INTEGER NOT NULL,
  `sub_category_id` INTEGER NOT NULL,
  `title` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `products` (`id`, `category_id`, `sub_category_id`, `title`, `description`, `status`, `date_created`) VALUES
(1, 1, 1, 'Merch 101', '&lt;p&gt;&lt;span style=\&quot;text-align: justify;\&quot;&gt;Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nam semper et purus blandit fringilla. Pellentesque at libero finibus nisl ultricies iaculis. Cras porta, orci commodo ullamcorper mattis, elit ex pretium arcu, eu tempor justo nibh in magna. Cras placerat fringilla neque, vitae posuere ligula bibendum sit amet. Suspendisse ultrices molestie auctor. Suspendisse ac tempus libero. Pellentesque efficitur, eros sed rhoncus posuere, enim lacus sodales ante, id egestas urna leo vitae erat. Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia curae; Quisque non porttitor massa. Nunc eu neque bibendum, ornare ligula eu, condimentum purus. Mauris sit amet massa nec urna porta euismod. Maecenas fermentum ante ac ipsum luctus semper eu nec justo. Ut quis suscipit dolor, ac consequat justo. Nunc elementum ullamcorper lectus consequat porta. Lorem ipsum dolor sit amet, consectetur adipiscing elit.&lt;/span&gt;&lt;br&gt;&lt;/p&gt;', 1, '2021-07-28 10:30:43'),
(2, 1, 2, 'Merch 102', '&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Sed pretium odio euismod porttitor scelerisque. Vestibulum ipsum magna, consectetur a rutrum vitae, faucibus vel odio. Nullam pulvinar dapibus eros, eget vestibulum libero luctus in. Vestibulum facilisis convallis viverra. Cras posuere tortor facilisis dolor ultricies tempor. Etiam venenatis malesuada risus, a ullamcorper eros sagittis sed. Maecenas consectetur rhoncus lacus, quis finibus eros commodo finibus. Proin sed scelerisque orci. Duis id cursus odio.&lt;/p&gt;&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Ut volutpat ullamcorper turpis. Cras vitae ultricies ligula, vitae finibus neque. Pellentesque condimentum mi sem. Morbi elementum neque vitae tempus blandit. Nam interdum egestas pellentesque. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Curabitur ultrices dictum commodo. Cras bibendum nibh est, a eleifend dolor pharetra non. Phasellus ullamcorper vel tellus at rhoncus. Nulla facilisi. Proin suscipit tincidunt neque eu lacinia. Fusce euismod posuere augue, eget dignissim quam dignissim at. Praesent dapibus turpis ut dolor dignissim mollis. In porta mi eget arcu consequat efficitur. Duis ut viverra felis, nec ullamcorper urna.&lt;/p&gt;', 1, '2021-07-28 10:32:20'),
(3, 1, 1, 'Merch 103', '&lt;p&gt;&lt;span style=\&quot;text-align: justify;\&quot;&gt;Maecenas pellentesque, massa nec rhoncus ornare, tortor ligula bibendum enim, ut auctor risus sapien quis tellus. Vestibulum odio ex, pretium quis nibh vitae, suscipit consectetur mi. Nullam ac pellentesque ante, at vulputate sapien. Proin sit amet augue semper, vehicula sem id, tincidunt lectus. Suspendisse mollis molestie est, ut feugiat ipsum aliquet at. Sed bibendum leo et bibendum rutrum. Aliquam auctor turpis id molestie pharetra. Praesent luctus arcu et semper aliquet. Nam eu hendrerit nisl. In fermentum congue felis a iaculis. Curabitur imperdiet metus et nunc posuere sodales. Vestibulum gravida, risus dictum sagittis mattis, libero nisi lacinia nunc, nec imperdiet lectus sem non ipsum. Maecenas eget elit hendrerit, aliquet ligula vel, semper augue. Sed molestie nec ex sit amet ullamcorper.&lt;/span&gt;&lt;br&gt;&lt;/p&gt;', 1, '2021-07-28 10:33:03'),
(4, 2, 0, 'Merch Hoodie 101', '&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nam semper et purus blandit fringilla. Pellentesque at libero finibus nisl ultricies iaculis. Cras porta, orci commodo ullamcorper mattis, elit ex pretium arcu, eu tempor justo nibh in magna. Cras placerat fringilla neque, vitae posuere ligula bibendum sit amet. Suspendisse ultrices molestie auctor. Suspendisse ac tempus libero. Pellentesque efficitur, eros sed rhoncus posuere, enim lacus sodales ante, id egestas urna leo vitae erat. Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia curae; Quisque non porttitor massa. Nunc eu neque bibendum, ornare ligula eu, condimentum purus. Mauris sit amet massa nec urna porta euismod. Maecenas fermentum ante ac ipsum luctus semper eu nec justo. Ut quis suscipit dolor, ac consequat justo. Nunc elementum ullamcorper lectus consequat porta. Lorem ipsum dolor sit amet, consectetur adipiscing elit.&lt;/p&gt;&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Sed pretium odio euismod porttitor scelerisque. Vestibulum ipsum magna, consectetur a rutrum vitae, faucibus vel odio. Nullam pulvinar dapibus eros, eget vestibulum libero luctus in. Vestibulum facilisis convallis viverra. Cras posuere tortor facilisis dolor ultricies tempor. Etiam venenatis malesuada risus, a ullamcorper eros sagittis sed. Maecenas consectetur rhoncus lacus, quis finibus eros commodo finibus. Proin sed scelerisque orci. Duis id cursus odio.&lt;/p&gt;', 1, '2021-07-28 10:33:58'),
(5, 2, 0, 'Merch Hoodie 102', '&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nam semper et purus blandit fringilla. Pellentesque at libero finibus nisl ultricies iaculis. Cras porta, orci commodo ullamcorper mattis, elit ex pretium arcu, eu tempor justo nibh in magna. Cras placerat fringilla neque, vitae posuere ligula bibendum sit amet. Suspendisse ultrices molestie auctor. Suspendisse ac tempus libero. Pellentesque efficitur, eros sed rhoncus posuere, enim lacus sodales ante, id egestas urna leo vitae erat. Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia curae; Quisque non porttitor massa. Nunc eu neque bibendum, ornare ligula eu, condimentum purus. Mauris sit amet massa nec urna porta euismod. Maecenas fermentum ante ac ipsum luctus semper eu nec justo. Ut quis suscipit dolor, ac consequat justo. Nunc elementum ullamcorper lectus consequat porta. Lorem ipsum dolor sit amet, consectetur adipiscing elit.&lt;/p&gt;&lt;p style=\&quot;margin-right: 0px; margin-bottom: 15px; margin-left: 0px; padding: 0px;\&quot;&gt;Sed pretium odio euismod porttitor scelerisque. Vestibulum ipsum magna, consectetur a rutrum vitae, faucibus vel odio. Nullam pulvinar dapibus eros, eget vestibulum libero luctus in. Vestibulum facilisis convallis viverra. Cras posuere tortor facilisis dolor ultricies tempor. Etiam venenatis malesuada risus, a ullamcorper eros sagittis sed. Maecenas consectetur rhoncus lacus, quis finibus eros commodo finibus. Proin sed scelerisque orci. Duis id cursus odio.&lt;/p&gt;', 1, '2021-07-28 11:37:50');

DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `order_id` INTEGER NOT NULL,
  `total_amount` REAL NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `sales` (`id`, `order_id`, `total_amount`, `date_created`) VALUES
(1, 1, 850, '2021-07-28 13:50:43'),
(2, 2, 600, '2021-07-28 14:08:19');

DROP TABLE IF EXISTS `sub_categories`;
CREATE TABLE `sub_categories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `parent_id` INTEGER NOT NULL,
  `sub_category` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `sub_categories` (`id`, `parent_id`, `sub_category`, `description`, `status`, `date_created`) VALUES
(1, 1, 'Men', '&lt;p&gt;Men Clothes&lt;/p&gt;', 1, '2021-07-28 10:27:36'),
(2, 1, 'Women', 'Clothes for Women', 1, '2021-07-28 10:27:57');

DROP TABLE IF EXISTS `system_info`;
CREATE TABLE `system_info` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT NOT NULL
);

INSERT INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Vlogger&apos;s Merch Online Shop'),
(6, 'short_name', 'VlogMerch - PHP'),
(11, 'logo', 'uploads/1627435200_Vlogger_Merch_Logo.png'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/1627434660_Vloggers_MERCH.png'),
(15, 'yt_channel_id', 'UCEHRo563wbV8JrRSdNajTvQ'),
(16, 'yt_video_id', 'jKpCxdN619c');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `lastname` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `avatar` TEXT DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `type` INTEGER NOT NULL DEFAULT 0,
  `date_added` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT INTO `users` (`id`, `firstname`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `date_added`, `date_updated`) VALUES
(1, 'Adminstrator', 'Admin', 'admin', '0192023a7bbd73250516f069df18b500', 'uploads/1624240500_avatar.png', NULL, 1, '2021-01-20 14:02:37', '2021-06-21 09:55:07'),
(4, 'John', 'Smith', 'jsmith', '1254737c076cf867dc53d60a0364f38e', NULL, NULL, 0, '2021-06-19 08:36:09', '2021-06-19 10:53:12'),
(5, 'Claire', 'Blake', 'cblake', '4744ddea876b11dcb1d169fadf494418', NULL, NULL, 0, '2021-06-19 10:01:51', '2021-06-19 12:03:23');
