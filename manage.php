<?php
// Admin home: the boxes from the drawing (+ user accounts).
require_once __DIR__ . '/auth.php';
require_admin();

$nDepartments = (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$nMaterials   = (int)$pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
$nPeople      = (int)$pdo->query("SELECT COUNT(*) FROM people")->fetchColumn();
$nActive      = (int)$pdo->query("SELECT COUNT(*) FROM assignments WHERE returned_at IS NULL")->fetchColumn();
$nUsers       = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$pageTitle = t('nav_manage');
$active    = 'manage';
require __DIR__ . '/header.php';
?>
<div class="banner<?= is_file(__DIR__ . '/login-bg.jpg') ? ' photo' : '' ?>">
  <h1><?= h(t('nav_manage')) ?></h1>
  <p class="sub"><?= h(t('manage_sub')) ?></p>
</div>

<div class="grid">
  <a class="card" href="departments.php">
    <div class="icon">&#127970;</div>
    <h2><?= h(t('dep_title')) ?></h2>
    <p><?= h(t('dep_desc')) ?></p>
    <div class="count"><?= $nDepartments ?></div>
  </a>

  <a class="card" href="materials.php">
    <div class="icon">&#128187;</div>
    <h2><?= h(t('mat_title')) ?></h2>
    <p><?= h(t('mat_desc')) ?></p>
    <div class="count"><?= $nMaterials ?></div>
  </a>

  <a class="card" href="people.php">
    <div class="icon">&#128100;</div>
    <h2><?= h(t('ppl_title')) ?></h2>
    <p><?= h(t('ppl_desc')) ?></p>
    <div class="count"><?= $nPeople ?></div>
  </a>

  <a class="card" href="link.php">
    <div class="icon">&#128279;</div>
    <h2><?= h(t('link_title')) ?></h2>
    <p><?= h(t('link_desc')) ?></p>
    <div class="count"><?= $nActive ?> <small><?= h(t('in_use')) ?></small></div>
  </a>

  <a class="card" href="users.php">
    <div class="icon">&#128273;</div>
    <h2><?= h(t('users_title')) ?></h2>
    <p><?= h(t('users_desc')) ?></p>
    <div class="count"><?= $nUsers ?></div>
  </a>
</div>
<?php require __DIR__ . '/footer.php'; ?>
