<?php
require_once __DIR__ . '/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') {
                flash(t('dep_enter'), false);
            } elseif (mb_strlen($name) > 100) {
                flash(t('dep_long'), false);
            } else {
                $pdo->prepare("INSERT INTO departments (name) VALUES (?)")->execute([$name]);
                flash(t('dep_added'));
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$id]);
            flash(t($stmt->rowCount() ? 'dep_deleted' : 'dep_notfound'), (bool)$stmt->rowCount());
        }
    } catch (PDOException $e) {
        $code = (int)($e->errorInfo[1] ?? 0);
        if ($code === 1062) {
            flash(t('dep_exists'), false);
        } elseif ($code === 1451) {
            flash(t('dep_has_mat'), false);
        } else {
            error_log($e->getMessage());
            flash(t('err_save'), false);
        }
    }
    go('departments.php');
}

$departments = $pdo->query(
    "SELECT d.id, d.name, COUNT(m.serial_number) AS n_materials
     FROM departments d
     LEFT JOIN materials m ON m.department_id = d.id
     GROUP BY d.id, d.name
     ORDER BY d.name"
)->fetchAll();

$pageTitle = t('dep_title');
$active    = 'manage';
require __DIR__ . '/header.php';
?>
<a class="back" href="manage.php"><?= h(t('back_manage')) ?></a>
<h1><?= h(t('dep_title')) ?></h1>
<p class="sub"><?= h(t('dep_sub')) ?></p>

<div class="card">
  <h2><?= h(t('dep_add_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input name="name" maxlength="100" placeholder="<?= h(t('dep_ph')) ?>" required>
    <button class="btn" type="submit"><?= h(t('btn_add')) ?></button>
  </form>
</div>

<div class="card">
  <h2><?= h(t('dep_list_h')) ?></h2>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_id')) ?></th><th><?= h(t('col_name')) ?></th><th><?= h(t('col_materials')) ?></th><th><?= h(t('col_action')) ?></th></tr>
      <?php foreach ($departments as $d): ?>
      <tr>
        <td><?= h($d['id']) ?></td>
        <td><?= h($d['name']) ?></td>
        <td><?= h($d['n_materials']) ?></td>
        <td>
          <form method="post" onsubmit="return confirm(<?= jsq(t('dep_confirm')) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h($d['id']) ?>">
            <button class="btn danger small" type="submit"><?= h(t('btn_delete')) ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
