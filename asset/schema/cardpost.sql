-- Cardpost schema (MySQL 8 / MariaDB 10.6+). Timestamps are stored in UTC.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS `card`;
CREATE TABLE `card` (
  `card_uid` bigint(20) NOT NULL AUTO_INCREMENT,
  `bbs_uid` varchar(10) NOT NULL,
  `title` varchar(255) NOT NULL,
  `password` varchar(64) NOT NULL,
  `open_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `refresh_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dead` tinyint(4) NOT NULL DEFAULT '0',
  `owner_only` tinyint(4) NOT NULL DEFAULT '0',
  `status` int(3) unsigned zerofill DEFAULT '001',
  PRIMARY KEY (`card_uid`),
  KEY `IDX_CARD_BBS` (`bbs_uid`,`refresh_date`),
  KEY `IDX_OPEN_DATE` (`open_date`),
  KEY `IDX_REFRESH_DATE` (`refresh_date`),
  KEY `IDX_TITLE` (`title`(50),`bbs_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `config`;
CREATE TABLE `config` (
  `config_uid` int(11) NOT NULL AUTO_INCREMENT,
  `k` varchar(255) DEFAULT NULL,
  `v` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`config_uid`),
  UNIQUE KEY `IDX_CONFIG_KEY` (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `config` (`k`, `v`) VALUES
  ('upload.image.limit.size', '3145728'),
  ('upload.image.limit.type', 'image/jpeg;image/png;image/gif;image/webp'),
  ('bbs.default.username', '이름 없음'),
  ('format.date', 'Y-m-d H:i:s'),
  ('image.domain', '');

DROP TABLE IF EXISTS `deny`;
CREATE TABLE `deny` (
  `deny_uid` bigint(20) NOT NULL AUTO_INCREMENT,
  `card_uid` bigint(20) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `create_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int(3) DEFAULT '1',
  PRIMARY KEY (`deny_uid`),
  KEY `IDX_CARD_USER` (`card_uid`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `post`;
CREATE TABLE `post` (
  `post_uid` bigint(20) NOT NULL AUTO_INCREMENT,
  `card_uid` bigint(20) NOT NULL,
  `bbs_uid` varchar(10) NOT NULL,
  `post_order` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `user_id` varchar(20) NOT NULL,
  `create_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `content` mediumtext NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `status` int(3) unsigned zerofill DEFAULT '001',
  PRIMARY KEY (`post_uid`),
  KEY `IDX_CARD_ORDER` (`card_uid`,`post_order`),
  KEY `IDX_USER` (`user_id`),
  KEY `IDX_CREATE_DATE` (`create_date`),
  KEY `IDX_IP` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TRIGGER IF EXISTS `update_card_refresh`;
DELIMITER ;;
CREATE TRIGGER `update_card_refresh` AFTER INSERT ON `post` FOR EACH ROW
BEGIN
    UPDATE card SET refresh_date = NEW.create_date WHERE card_uid = NEW.card_uid;
END;;
DELIMITER ;
