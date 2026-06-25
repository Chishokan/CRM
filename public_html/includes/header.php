<?php
// 共通ヘッダー。$page_title と $active を呼び出し側で設定可能。
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$page_title = $page_title ?? '問い合わせ管理';
$active     = $active ?? '';
?><!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title) ?> | 問い合わせ管理CRM</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><a href="index.php">📋 問い合わせ管理CRM</a></div>
  <nav class="mainnav">
    <a href="index.php"   class="<?= $active === 'list'    ? 'on' : '' ?>">一覧</a>
    <a href="lead_edit.php" class="<?= $active === 'new'   ? 'on' : '' ?>">新規登録</a>
    <a href="stats.php"   class="<?= $active === 'stats'   ? 'on' : '' ?>">集計</a>
    <a href="campuses.php" class="<?= $active === 'campus' ? 'on' : '' ?>">校舎管理</a>
    <a href="import.php"  class="<?= $active === 'csv'     ? 'on' : '' ?>">CSV取込</a>
  </nav>
</header>
<main class="container">
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="flash"><?= h($_SESSION['flash']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
