<?php
// =====================================================================
//  データベース接続設定
//  エックスサーバーの「MySQL設定」で確認した値に書き換えてください。
//  （サーバーパネル → MySQL設定 → MySQL一覧 / ユーザー）
// =====================================================================

// MySQLホスト名（エックスサーバーは通常「mysqlXX.xserver.jp」の形式）
define('DB_HOST', 'localhost');

// データベース名（例: xs123456_crm）
define('DB_NAME', 'your_database_name');

// データベースユーザー名（例: xs123456_crm）
define('DB_USER', 'your_database_user');

// データベースパスワード
define('DB_PASS', 'your_database_password');

// 文字コード（通常変更不要）
define('DB_CHARSET', 'utf8mb4');

// タイムゾーン
date_default_timezone_set('Asia/Tokyo');
