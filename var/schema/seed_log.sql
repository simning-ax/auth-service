CREATE TABLE `seed_log` (
    `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
    `seeder` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `executed_at` datetime NOT NULL,
    `inserted_rows` int(11) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE = MEMORY
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
