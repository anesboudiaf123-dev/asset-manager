<?php
require_once __DIR__ . '/auth.php';
require_admin();

// Texts used only for the edit box on this page (EN / FR / AR)
function mt($key) {
    global $LANG;
    static $X = null;
    if ($X === null) {
        $X = [
            'en' => [
                'p_edit' => 'Edit',
                'p_edit_h' => 'Edit a person',
                'p_save' => 'Save',
                'p_cancel' => 'Cancel',
                'p_updated' => 'Person updated.',
                'p_same' => 'Nothing changed.',
            ],
            'fr' => [
                'p_edit' => 'Modifier',
                'p_edit_h' => 'Modifier une personne',
                'p_save' => 'Enregistrer',
                'p_cancel' => 'Annuler',
                'p_updated' => 'Personne modifiée.',
                'p_same' => 'Aucun changement.',
            ],
            'ar' => [
                'p_edit' => 'تعديل',
                'p_edit_h' => 'تعديل شخص',
                'p_save' => 'حفظ',
                'p_cancel' => 'إلغاء',
                'p_updated' => 'تم تعديل الشخص.',
                'p_same' => 'لم يتغير شيء.',
            ],
        ];
    }
    return $X[$LANG][$key] ?? $X['en'][$key] ?? $key;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $id   = trim($_POST['id'] ?? '');
            $name = trim($_POST['full_name'] ?? '');
            $job  = trim($_POST['job'] ?? '');

            if ($id === '' || $name === '' || $job === '') {
                flash(t('ppl_fill'), false);
            } elseif (mb_strlen($id) > 20) {
                flash(t('ppl_idlong'), false);
            } elseif (mb_strlen($name) > 100 || mb_strlen($job) > 100) {
                flash(t('ppl_namelong'), false);
            } else {
                $pdo->prepare("INSERT INTO people (id, full_name, job) VALUES (?, ?, ?)")->execute([$id, $name, $job]);
                flash(t('ppl_added'));
            }
        } elseif ($action === 'edit') {
            $old  = trim($_POST['old_id'] ?? '');
            $id   = trim($_POST['id'] ?? '');
            $name = trim($_POST['full_name'] ?? '');
            $job  = trim($_POST['job'] ?? '');
            $back = 'people.php?edit=' . urlencode($old);

            if ($id === '' || $name === '' || $job === '') {
                flash(t('ppl_fill'), false); go($back);
            } elseif (mb_strlen($id) > 20) {
                flash(t('ppl_idlong'), false); go($back);
            } elseif (mb_strlen($name) > 100 || mb_strlen($job) > 100) {
                flash(t('ppl_namelong'), false); go($back);
            }
            $pdo->beginTransaction();
            $u = $pdo->prepare("UPDATE people SET id = ?, full_name = ?, job = ? WHERE id = ?");
            $u->execute([$id, $name, $job, $old]);
            if ($u->rowCount() === 0) {
                // MySQL reports 0 rows when nothing changed, or the person does not exist
                $pdo->rollBack();
                $e = $pdo->prepare("SELECT 1 FROM people WHERE id = ?");
                $e->execute([$old]);
                $found = (bool)$e->fetchColumn();
                flash($found ? mt('p_same') : t('ppl_notfound'), $found);
                go('people.php');
            }
            if ($id !== $old) {
                // keep the assignment history attached to the new ID
                $pdo->prepare("UPDATE assignments SET person_id = ? WHERE person_id = ?")->execute([$id, $old]);
            }
            $pdo->commit();
            flash(mt('p_updated'));
        } elseif ($action === 'delete') {
            $id = trim($_POST['id'] ?? '');
            $stmt = $pdo->prepare("DELETE FROM people WHERE id = ?");
            $stmt->execute([$id]);
            flash(t($stmt->rowCount() ? 'ppl_deleted' : 'ppl_notfound'), (bool)$stmt->rowCount());
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash(t('ppl_exists'), false);
        } else {
            error_log($e->getMessage());
            flash(t('err_save'), false);
        }
    }
    go('people.php');
}

$people = $pdo->query(
    "SELECT p.id, p.full_name, p.job, COUNT(a.id) AS n_in_use
     FROM people p
     LEFT JOIN assignments a ON a.person_id = p.id AND a.returned_at IS NULL
     GROUP BY p.id, p.full_name, p.job
     ORDER BY p.full_name"
)->fetchAll();

$editRow = false;
if (isset($_GET['edit'])) {
    $es = $pdo->prepare("SELECT id, full_name, job FROM people WHERE id = ?");
    $es->execute([trim($_GET['edit'])]);
    $editRow = $es->fetch();
}

$pageTitle = t('ppl_title');
$active    = 'people';
require __DIR__ . '/header.php';
?>
<a class="back" href="manage.php"><?= h(t('back_manage')) ?></a>
<h1><?= h(t('ppl_title')) ?></h1>
<p class="sub"><?= h(t('ppl_sub')) ?></p>

<div class="split">
<?php if ($editRow): ?>
<div class="card">
  <h2><?= h(mt('p_edit_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="old_id" value="<?= h($editRow['id']) ?>">
    <input name="id" maxlength="20" value="<?= h($editRow['id']) ?>" placeholder="<?= h(t('ph_id')) ?>" required>
    <input name="full_name" maxlength="100" value="<?= h($editRow['full_name']) ?>" placeholder="<?= h(t('ph_fullname')) ?>" required autofocus>
    <input name="job" maxlength="100" value="<?= h($editRow['job']) ?>" placeholder="<?= h(t('ph_job')) ?>" required>
    <button class="btn" type="submit"><?= h(mt('p_save')) ?></button>
    <a class="btn ghost" href="people.php"><?= h(mt('p_cancel')) ?></a>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2><?= h(t('ppl_add_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input name="id" maxlength="20" placeholder="<?= h(t('ph_id')) ?>" required>
    <input name="full_name" maxlength="100" placeholder="<?= h(t('ph_fullname')) ?>" required>
    <input name="job" maxlength="100" placeholder="<?= h(t('ph_job')) ?>" required>
    <button class="btn" type="submit"><?= h(t('btn_add')) ?></button>
  </form>
</div>

<div class="card">
  <h2><?= h(t('ppl_list_h')) ?></h2>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_id')) ?></th><th><?= h(t('col_name')) ?></th><th><?= h(t('col_job')) ?></th><th><?= h(t('col_materials_in_use')) ?></th><th><?= h(t('col_action')) ?></th></tr>
      <?php foreach ($people as $p): ?>
      <tr>
        <td><?= h($p['id']) ?></td>
        <td><?= h($p['full_name']) ?></td>
        <td><?= h($p['job']) ?></td>
        <td><?= h($p['n_in_use']) ?></td>
        <td><div style="display:flex;gap:8px;align-items:center">
          <a class="btn ghost small" href="people.php?edit=<?= h(urlencode($p['id'])) ?>"><?= h(mt('p_edit')) ?></a>
          <form method="post" onsubmit="return confirm(<?= jsq(t('ppl_confirm')) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h($p['id']) ?>">
            <button class="btn danger small" type="submit"><?= h(t('btn_delete')) ?></button>
          </form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
</div>
<?php require __DIR__ . '/footer.php'; ?>