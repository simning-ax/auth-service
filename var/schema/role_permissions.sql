CREATE TABLE `role_permissions`
(
    `role_id`    varchar(36) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `permission` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    PRIMARY KEY (`role_id`, `permission`)
) ENGINE = MEMORY
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
