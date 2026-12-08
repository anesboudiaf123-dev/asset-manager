<?php
require_once __DIR__ . '/auth.php';

// If you save a photo as login-bg.jpg in this folder, it is shown instead of the drawing.
// Free photos need a credit: change this text (or make it empty '') for another photo.
$hasPhoto    = is_file(__DIR__ . '/login-bg.jpg');
$photoCredit = '© IRIS LOGISTICS SETIF';

// Already logged in: go to the right page
if (!empty($_SESSION['user'])) {
    go($_SESSION['user']['role'] === 'admin' ? 'manage.php' : 'search.php');
}

// First time ever: no account yet, so create the admin
$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($count === 0) { go('setup.php'); }

$flash = take_flash();
$error = '';

// Lockout: 5 wrong passwords for the same username from the same computer = 10 minutes wait
const MAX_FAILS   = 5;
const LOCK_WINDOW = 600;   // seconds
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = mb_substr(trim($_POST['username'] ?? ''), 0, 50);
    $now      = time();
    $since    = date('Y-m-d H:i:s', $now - LOCK_WINDOW);
    $lockedFor = 0;

    try {
        $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")
            ->execute([date('Y-m-d H:i:s', $now - 86400)]);
        $s = $pdo->prepare("SELECT attempted_at FROM login_attempts WHERE username = ? AND ip = ? AND attempted_at >= ? ORDER BY attempted_at");
        $s->execute([$username, $ip, $since]);
        $times = $s->fetchAll(PDO::FETCH_COLUMN);
        if (count($times) >= MAX_FAILS) {
            $lockedFor = max(1, (int)ceil((strtotime($times[0]) + LOCK_WINDOW - $now) / 60));
        }
    } catch (PDOException $e) {
        error_log('login_attempts table problem: ' . $e->getMessage());   // no table yet: login still works
    }

    if ($lockedFor > 0) {
        $error = t('login_locked', $lockedFor);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $u = $stmt->fetch();

        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            try {
                $pdo->prepare("DELETE FROM login_attempts WHERE username = ? AND ip = ?")->execute([$username, $ip]);
            } catch (PDOException $e) { error_log($e->getMessage()); }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $u['id'], 'username' => $u['username'], 'role' => $u['role']];
            $_SESSION['last'] = time();
            go($u['role'] === 'admin' ? 'manage.php' : 'search.php');
        }
        try {
            $pdo->prepare("INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, ?)")
                ->execute([$username, $ip, date('Y-m-d H:i:s', $now)]);
        } catch (PDOException $e) { error_log($e->getMessage()); }
        usleep(400000); // small delay after a failure
        $error = t('login_wrong');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h($LANG) ?>" dir="<?= h($DIR) ?>">
<head>
  <script src="theme.js"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('login_title')) ?> - <?= h(t('app_name')) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body class="auth">
  <section class="hero<?= $hasPhoto ? ' photo' : '' ?>">
    <div class="hero-in">
      <div class="brand"><?= brand_logo() ?> <?= h(t('app_name')) ?></div>
      <div class="hero-text">
        <h2><?= h(t('login_tag')) ?></h2>
        <p><?= h(t('login_tag_sub')) ?></p>
      </div>
    </div>
    <?php if ($hasPhoto && $photoCredit): ?><div class="credit"><?= h($photoCredit) ?></div><?php endif; ?>
  </section>
  <main class="panel">
    <div class="langs">
      <?php foreach ($LANGS as $code => $label): ?>
        <a href="<?= h(lang_url($code)) ?>" class="<?= $LANG === $code ? 'on' : '' ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="box">
    <h1><?= h(t('login_title')) ?></h1>
    <p class="sub"><?= h(t('login_sub')) ?></p>
    <?php if ($flash): ?><div class="msg <?= $flash['ok'] ? 'ok' : 'err' ?>"><?= h($flash['msg']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="msg err"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <label for="username"><?= h(t('login_username')) ?></label>
      <input id="username" name="username" required autofocus>
      <label for="password"><?= h(t('login_password')) ?></label>
      <input id="password" name="password" type="password" required>
      <button class="btn" type="submit"><?= h(t('login_btn')) ?></button>
    </form>
    <p class="demo-hint"><b>Demo accounts</b><br>Admin: <code>admin</code> / <code>Demo-Admin-2026</code><br>User: <code>user</code> / <code>Demo-User-2026</code></p>
    </div>
  </main>
</body>
</html>