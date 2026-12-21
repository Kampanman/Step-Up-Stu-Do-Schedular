-- phpMyAdmin SQL Dump
-- Step-Up-Stu-Do-Schedular
--
-- テーブルの構造 `wsds_notes`
--
DROP TABLE IF EXISTS `wsds_notes`;
CREATE TABLE `wsds_notes` (
  `id` varchar(32) NOT NULL COMMENT '登録されたノートのID。U{ユーザーID8桁}_{yyyyMMddHHmmss}_{連番/ランダム}の形式。',
  `contents` text CHARACTER SET utf8mb4 NOT NULL COMMENT '学習した事項。',
  `comment` text CHARACTER SET utf8mb4 NOT NULL COMMENT '具体的な内容（初回〜5回目分の自由記述）。',
  `first_studied_date` date NOT NULL COMMENT '初回学習日（yyyy-MM-dd）。',
  `first_studied_done` tinyint(1) NOT NULL DEFAULT '0' COMMENT '初回学習実施済フラグ（0:未実施, 1:実施済）。',
  `second_studied_date` date NOT NULL COMMENT '2回目学習予定日（yyyy-MM-dd）。',
  `second_studied_done` tinyint(1) NOT NULL DEFAULT '0' COMMENT '2回目学習実施済フラグ（0:未実施, 1:実施済）。',
  `third_studied_date` date NOT NULL COMMENT '3回目学習予定日（yyyy-MM-dd）。',
  `third_studied_done` tinyint(1) NOT NULL DEFAULT '0' COMMENT '3回目学習実施済フラグ（0:未実施, 1:実施済）。',
  `fourth_studied_date` date NOT NULL COMMENT '4回目学習予定日（yyyy-MM-dd）。',
  `fourth_studied_done` tinyint(1) NOT NULL DEFAULT '0' COMMENT '4回目学習実施済フラグ（0:未実施, 1:実施済）。',
  `fifth_studied_date` date NOT NULL COMMENT '5回目（最終）学習予定日（yyyy-MM-dd）。',
  `fifth_studied_done` tinyint(1) NOT NULL DEFAULT '0' COMMENT '5回目学習実施済フラグ（0:未実施, 1:実施済）。',
  `interval_second` int(4) NOT NULL DEFAULT '1' COMMENT '初回からの2回目間隔（日数）。',
  `interval_third` int(4) NOT NULL DEFAULT '3' COMMENT '初回からの3回目間隔（日数）。',
  `interval_fourth` int(4) NOT NULL DEFAULT '7' COMMENT '初回からの4回目間隔（日数）。',
  `interval_fifth` int(4) NOT NULL DEFAULT '14' COMMENT '初回からの5回目間隔（日数）。',
  `created_at` datetime NOT NULL COMMENT 'レコードが作成された日時。',
  `created_user_id` int(8) NOT NULL COMMENT 'レコードを作成したユーザーのID。',
  `updated_at` datetime DEFAULT NULL COMMENT 'レコードが更新された日時。',
  `updated_user_id` int(8) DEFAULT NULL COMMENT 'レコードを更新したユーザーのID。',
  PRIMARY KEY (`id`),
  KEY `idx_created_user_id` (`created_user_id`),
  KEY `idx_first_studied_date` (`first_studied_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
