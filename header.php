<?php
// Top of every page after login.
// Before including it, a page can set: $pageTitle (browser title) and $active (menu item).
require_once __DIR__ . '/auth.php';
require_login();

$isAdmin   = $_SESSION['user']['role'] === 'admin';
$pageTitle = $pageTitle ?? t('app_name');
$active    = $active ?? '';
$flash     = take_flash();
?>
<!DOCTYPE html>
<html lang="<?= h($LANG) ?>" dir="<?= h($DIR) ?>">
<head>
  <script src="theme.js"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> - <?= h(t('app_name')) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="wrap bar">
    <div class="brand"><?= brand_logo() ?> <?= h(t('app_name')) ?></div>
    <nav class="nav">
      <?php if ($isAdmin): ?>
        <a href="manage.php" class="<?= $active === 'manage' ? 'active' : '' ?>"><?= h(t('nav_manage')) ?></a>
      <?php endif; ?>
      <a href="search.php" class="<?= $active === 'search' ? 'active' : '' ?>"><?= h(t('nav_search')) ?></a>
      <?php if (!$isAdmin): ?>
        <a href="link.php" class="<?= $active === 'link' ? 'active' : '' ?>"><?= h(t('nav_link')) ?></a>
      <?php endif; ?>
      <a href="export.php" class="<?= $active === 'export' ? 'active' : '' ?>"><?= h(t('nav_export')) ?></a>
      <a href="logout.php"><?= h(t('nav_logout')) ?></a>
      <span class="langs">
        <?php foreach ($LANGS as $code => $label): ?>
          <a href="<?= h(lang_url($code)) ?>" class="<?= $LANG === $code ? 'on' : '' ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
      </span>
      <span class="who"><?= h($_SESSION['user']['username']) ?></span>
    </nav>
  </div>
</header>
<main>
  <div class="wrap">
    <?php if ($flash): ?>
      <div class="msg <?= $flash['ok'] ? 'ok' : 'err' ?>"><?= h($flash['msg']) ?></div>
    <?php endif; ?>