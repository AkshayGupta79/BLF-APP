-- BLF Platform Database Schema (Empty Structure Only - Zero User Data)
-- Import into MySQL/MariaDB database `blf-admin` on local XAMPP.

CREATE DATABASE IF NOT EXISTS `blf-admin` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `blf-admin`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `role_login` varchar(900) NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `password` text NOT NULL,
  `profile_image` text NOT NULL,
  `token` text NOT NULL,
  `upi_scanner` varchar(300) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admin_event_create`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_event_create` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(900) NOT NULL,
  `name` text NOT NULL,
  `event_tag` varchar(100) NOT NULL DEFAULT 'Monthly Meeting',
  `location` text NOT NULL,
  `start_date_time` text NOT NULL,
  `end_date_time` text NOT NULL,
  `about_event` longtext NOT NULL,
  `date` varchar(300) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `email_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_queue` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `mail_type` varchar(30) NOT NULL,
  `to_email` varchar(255) NOT NULL,
  `to_name` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `status` enum('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `available_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_error` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `event_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#0B4F37',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_event_tag_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `feedback_testimonial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback_testimonial` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `message` longtext NOT NULL,
  `date` varchar(500) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `file` varchar(700) NOT NULL,
  `date` varchar(700) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `group_type` text NOT NULL,
  `access_type` text NOT NULL,
  `language` text NOT NULL,
  `invite_connection` text NOT NULL,
  `profile_image` varchar(600) NOT NULL,
  `group_description` longtext NOT NULL,
  `since_year` varchar(200) NOT NULL,
  `date` varchar(300) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `group_join`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group_join` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `group_id` int(200) NOT NULL,
  `user_id` int(200) NOT NULL,
  `role` varchar(700) NOT NULL DEFAULT 'User',
  `date` varchar(500) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `group_post`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group_post` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `group_id` int(200) NOT NULL,
  `user_id` int(200) NOT NULL,
  `title` text NOT NULL,
  `detail` longtext NOT NULL,
  `show_date` text NOT NULL,
  `date` varchar(600) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `group_post_comment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group_post_comment` (
  `sno` int(11) NOT NULL AUTO_INCREMENT,
  `group_post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` longtext NOT NULL,
  `show_date` varchar(500) NOT NULL,
  `date` varchar(200) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `join`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `join` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `join_referral_id1` text NOT NULL,
  `join_referral_id2` text NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `mobile` varchar(30) NOT NULL,
  `profile_image` varchar(700) NOT NULL,
  `business_name` text NOT NULL,
  `business_category` text NOT NULL,
  `business_registration_no` text NOT NULL,
  `business_address` text NOT NULL,
  `business_website` text NOT NULL,
  `social_media_link` text NOT NULL,
  `business_year` text NOT NULL,
  `koi_group_ke_member_ho` text NOT NULL,
  `terms_condition_agree` text NOT NULL,
  `meeting_fee_deposit_yearly_advance_agree` text NOT NULL,
  `date` text NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mail_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mail_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `to_email` varchar(255) NOT NULL,
  `to_name` varchar(255) NOT NULL DEFAULT '',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `channel` varchar(50) NOT NULL DEFAULT 'data',
  `status` varchar(30) NOT NULL DEFAULT 'unknown',
  `sent_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_channel` (`channel`),
  KEY `idx_status` (`status`),
  KEY `idx_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `meeting_one_to_one`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `meeting_one_to_one` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(200) NOT NULL,
  `with_user_id` int(200) NOT NULL,
  `initiated_by` text NOT NULL,
  `location` text NOT NULL,
  `meeting_date` varchar(300) NOT NULL,
  `agenda` text NOT NULL,
  `meeting_summary` text NOT NULL,
  `image` varchar(500) NOT NULL,
  `date` varchar(200) NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification` (
  `sno` int(11) NOT NULL AUTO_INCREMENT,
  `upload_by` varchar(500) NOT NULL DEFAULT 'user',
  `user_id` int(11) NOT NULL,
  `event_id` int(11) DEFAULT NULL,
  `notification_type` varchar(900) NOT NULL DEFAULT 'yearly',
  `notification_title` text NOT NULL,
  `notification_detail` text NOT NULL,
  `notification_push_date` varchar(200) NOT NULL,
  `date` text NOT NULL,
  `admin_seen` int(11) NOT NULL DEFAULT 0,
  `user_seen` int(11) NOT NULL DEFAULT 0,
  `attend_status` varchar(900) NOT NULL,
  `attend_remark` text NOT NULL,
  PRIMARY KEY (`sno`),
  KEY `idx_notif_event_user` (`event_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `referral`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `referral` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(200) NOT NULL,
  `referral_user_id` int(200) NOT NULL,
  `referral_type` text NOT NULL,
  `referral_status` text NOT NULL,
  `email` text NOT NULL,
  `mobile` varchar(30) NOT NULL,
  `address` text NOT NULL,
  `comment` text NOT NULL,
  `referral_hot_rating` varchar(700) NOT NULL,
  `date` text NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subscription_reminder_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscription_reminder_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `expiry_date` date NOT NULL,
  `days_before` int(11) NOT NULL,
  `notification_id` int(11) DEFAULT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_reminder` (`user_id`,`expiry_date`,`days_before`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(200) NOT NULL,
  `type` text NOT NULL,
  `message` longtext NOT NULL,
  `punch_table` varchar(60) DEFAULT NULL,
  `punch_id` int(11) DEFAULT NULL,
  `punch_field` varchar(255) DEFAULT NULL,
  `punch_summary` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Open',
  `admin_note` text DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `date` text NOT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `thankyou_given`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thankyou_given` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `user_id` int(200) NOT NULL,
  `given_user_id` int(200) NOT NULL,
  `amount` float(20,2) NOT NULL,
  `business_category` text NOT NULL,
  `referral_type` text NOT NULL,
  `description` mediumtext NOT NULL,
  `date` varchar(300) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `api_token` text NOT NULL,
  `api_token_expiry` text NOT NULL,
  `reset_token` text NOT NULL,
  `reset_token_expiry` text NOT NULL,
  `referral_code` text NOT NULL,
  `join_referral_id1` text NOT NULL,
  `join_referral_id2` text NOT NULL,
  `name` text NOT NULL,
  `dob` varchar(20) NOT NULL,
  `anniversary` varchar(600) NOT NULL,
  `email` text NOT NULL,
  `password` text NOT NULL,
  `mobile` varchar(30) NOT NULL,
  `address1` text NOT NULL,
  `address2` text NOT NULL,
  `city` text NOT NULL,
  `state` text NOT NULL,
  `pincode` text NOT NULL,
  `profile_image` varchar(700) NOT NULL,
  `business_name` text NOT NULL,
  `business_category` text NOT NULL,
  `business_registration_no` text NOT NULL,
  `business_address` text NOT NULL,
  `business_website` text NOT NULL,
  `social_media_link` text NOT NULL,
  `business_year` text NOT NULL,
  `previous_job` text NOT NULL,
  `spouse_children` text NOT NULL,
  `pets` text NOT NULL,
  `hobbies` text NOT NULL,
  `city_residence` text NOT NULL,
  `city_year` text NOT NULL,
  `business_desire` text NOT NULL,
  `something_aboutme` text NOT NULL,
  `keyto_success` text NOT NULL,
  `date` text NOT NULL,
  `group_create_limit` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `auto_block_on_expiry` tinyint(1) DEFAULT 1,
  `grace_until` date DEFAULT NULL,
  `subscription_expired` varchar(900) NOT NULL,
  `fcm_token` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `joining_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `remarks` text DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT 'admin',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `expiry_date` (`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `visitor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visitor` (
  `sno` int(200) NOT NULL AUTO_INCREMENT,
  `join_referral_id` text NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `mobile` varchar(30) NOT NULL,
  `business_name` text NOT NULL,
  `business_category` text NOT NULL,
  `business_website` text NOT NULL,
  `business_year` text NOT NULL,
  `business_address` text NOT NULL,
  `koi_group_ke_member_ho` text NOT NULL,
  `payment_screenshot` varchar(700) NOT NULL,
  `date` text NOT NULL,
  `status` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`sno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

