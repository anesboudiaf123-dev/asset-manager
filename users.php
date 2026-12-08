
<?php
// Admin: who can log in (admin or user), and password changes.
require_once __DIR__ . '/auth.php';
require_admin();
$me = (int)$_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role     = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';

            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                flash(t('user_rule'), false);
            } elseif (strlen($password) < 8) {
                flash(t('pass_rule'), false);
            } else {
                $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)")
                    ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
                flash(t('usr_created'));
            }

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $s = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $s->execute([$id]);
            $u = $s->fetch();
            $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

            if ($id === $me) {
                flash(t('usr_cant_del_self'), false);
            } elseif (!$u) {
                flash(t('usr_nf'), false);
            } elseif ($u['role'] === 'admin' && $admins <= 1) {
                flash(t('usr_last_admin_del'), false);
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                flash(t('usr_deleted'));
            }

        } elseif ($action === 'edit') {
            $id       = (int)($_POST['id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $role     = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
            $s = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $s->execute([$id]);
            $u = $s->fetch();
            $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

            if (!$u) {
                flash(t('usr_nf'), false);
            } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                flash(t('user_rule'), false);
            } elseif ($u['role'] === 'admin' && $role === 'user' && $admins <= 1) {
                flash(t('usr_last_admin_role'), false);
            } else {
                $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?")->execute([$username, $role, $id]);
                if ($id === $me) {
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['role']     = $role;
                }
                flash(t('usr_updated'));
            }

        } elseif ($action === 'password') {
            $id       = (int)($_POST['id'] ?? 0);
            $password = $_POST['password'] ?? '';
            if (strlen($password) < 8) {
                flash(t('pass_rule'), false);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                flash(t($stmt->rowCount() ? 'usr_pw_changed' : 'usr_nf'), (bool)$stmt->rowCount());
            }
        }
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash(t('usr_exists'), false);
        } else {
            error_log($e->getMessage());
            flash(t('err_save'), false);
        }
    }
    go('users.php');
}

$users = $pdo->query("SELECT id, username, role FROM users ORDER BY username")->fetchAll();

$pageTitle = t('users_title');
$active    = 'manage';
require __DIR__ . '/header.php';
?>
<a class="back" href="manage.php"><?= h(t('back_manage')) ?></a>
<h1><?= h(t('users_title')) ?></h1>
<p class="sub"><?= t('usr_sub') ?></p>

<div class="card">
  <h2><?= h(t('usr_add_h')) ?></h2>
  <form method="post" class="form-row" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input name="username" maxlength="50" placeholder="<?= h(t('ph_username')) ?>" required>
    <input name="password" type="password" minlength="8" placeholder="<?= h(t('ph_password')) ?>" required autocomplete="new-password">
    <select name="role">
      <option value="user"><?= h(t('role_user_opt')) ?></option>
      <option value="admin"><?= h(t('role_admin')) ?></option>
    </select>
    <button class="btn" type="submit"><?= h(t('btn_add')) ?></button>
  </form>
</div>

<div class="card">
  <h2><?= h(t('usr_list_h')) ?></h2>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_name_role')) ?></th><th><?= h(t('col_new_password')) ?></th><th><?= h(t('col_delete')) ?></th></tr>
      <?php foreach ($users as $u): ?>
      <tr>
        <td>
          <form method="post" class="form-row" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= h($u['id']) ?>">
            <input name="username" maxlength="50" value="<?= h($u['username']) ?>" required>
            <select name="role">
              <option value="user"  <?= $u['role'] === 'user'  ? 'selected' : '' ?>><?= h(t('role_user')) ?></option>
              <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>><?= h(t('role_admin')) ?></option>
            </select>
            <button class="btn small" type="submit"><?= h(t('btn_save')) ?></button>
            <?= (int)$u['id'] === $me ? '<span class="tag">' . h(t('you')) . '</span>' : '' ?>
          </form>
        </td>
        <td>
          <form method="post" class="form-row" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="password">
            <input type="hidden" name="id" value="<?= h($u['id']) ?>">
            <input name="password" type="password" minlength="8" placeholder="<?= h(t('ph_new_password')) ?>" required autocomplete="new-password">
            <button class="btn small" type="submit"><?= h(t('btn_change')) ?></button>
          </form>
        </td>
        <td>
          <?php if ((int)$u['id'] !== $me): ?>
          <form method="post" onsubmit="return confirm(<?= jsq(t('usr_confirm')) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h($u['id']) ?>">
            <button class="btn danger small" type="submit"><?= h(t('btn_delete')) ?></button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
