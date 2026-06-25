-- =====================================================================
--  問い合わせ管理CRM  データベーススキーマ
--  対象: MySQL 5.7+ / MariaDB 10.2+ (エックスサーバー)
--  文字コード: utf8mb4
--
--  使い方:
--   1. エックスサーバーのMySQL管理でデータベースを1つ作成する
--   2. phpMyAdmin の「インポート」からこのファイルを読み込む
--      （または SQL タブに貼り付けて実行）
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+09:00';

-- ---------------------------------------------------------------------
-- 校舎マスタ
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campuses` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL COMMENT '校舎名',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT '表示順',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 問い合わせ（リード）
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `leads` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `campus_id`       INT NOT NULL COMMENT '校舎ID',
  `inquiry_date`    DATE NULL COMMENT '問い合わせ日付',
  `student_name`    VARCHAR(100) NOT NULL COMMENT '生徒氏名',
  `student_kana`    VARCHAR(100) NULL COMMENT 'フリガナ',
  `school_name`     VARCHAR(100) NULL COMMENT '学校名',
  `phone`           VARCHAR(100) NULL COMMENT '電話番号',
  `grade`           VARCHAR(10)  NULL COMMENT '学年',
  `media`           VARCHAR(50)  NULL COMMENT '媒体（流入経路）',
  `term`            VARCHAR(50)  NULL COMMENT '受講期',
  `contact_status`  VARCHAR(20)  NULL COMMENT '連絡（済/不通など）',
  `trial_date`      DATE NULL COMMENT '体験日',
  `trial_done`      VARCHAR(10)  NULL COMMENT '体験実施（〇）',
  `proposal_date`   DATE NULL COMMENT '入塾/講習会提案面談日',
  `self_ok`         VARCHAR(10)  NULL COMMENT '本人OK（〇）',
  `close_date`      DATE NULL COMMENT 'クローズ予定日',
  `result`          VARCHAR(20)  NULL COMMENT '結果（入塾/見送り など）',
  `notes`           TEXT NULL COMMENT '備考',
  `guardian_name`   VARCHAR(100) NULL COMMENT '保護者名',
  `postal_code`     VARCHAR(20)  NULL COMMENT '郵便番号',
  `address`         VARCHAR(255) NULL COMMENT '住所',
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_campus`  (`campus_id`),
  KEY `idx_grade`   (`grade`),
  KEY `idx_result`  (`result`),
  KEY `idx_media`   (`media`),
  KEY `idx_date`    (`inquiry_date`),
  CONSTRAINT `fk_leads_campus` FOREIGN KEY (`campus_id`)
    REFERENCES `campuses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 初期校舎データ（運用に合わせて校舎管理画面で名称変更してください）
-- ---------------------------------------------------------------------
INSERT INTO `campuses` (`name`, `sort_order`) VALUES
  ('本校',  1),
  ('校舎2', 2),
  ('校舎3', 3);
