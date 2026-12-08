<?php
require_once __DIR__ . '/auth.php';
require_login();
$isAdmin = $_SESSION['user']['role'] === 'admin';

// Is the "status" column already in the materials table? (If not, the page works as before.)
try { $pdo->query("SELECT status FROM materials LIMIT 0"); $hasStatus = true; }
catch (PDOException $e) { $hasStatus = false; }

// Texts used only on this page (EN / FR / AR), so lang.php does not need to change
function mt($key, ...$args) {
    global $LANG;
    static $X = null;
    if ($X === null) {
        $X = [
            'en' => [
                'mat_status' => 'Condition',
                'st_ok' => 'Working',
                'st_broken' => 'Broken',
                'st_all' => 'All conditions',

                'mat_edit' => 'Edit',
                'mat_edit_h' => 'Edit a material',
                'mat_save' => 'Save',
                'mat_cancel' => 'Cancel',
                'mat_updated' => 'Material updated.',
                'mat_same' => 'Nothing changed.',

        'mat_q_ph' => 'Search by serial number, type, name or department',
        'mat_all_dep' => 'All departments',
        'mat_only_free' => 'Free only',
        'mat_reset' => 'Clear',
        'mat_count' => '%d material(s)',
        'mat_none' => 'No material found.',
        'mat_view_sub' => 'Search the materials and see which ones are free.',
    ],
            'fr' => [
                'mat_status' => 'État',
                'st_ok' => 'Fonctionnel',
                'st_broken' => 'En panne',
                'st_all' => 'Tous les états',

                'mat_edit' => 'Modifier',
                'mat_edit_h' => 'Modifier un matériel',
                'mat_save' => 'Enregistrer',
                'mat_cancel' => 'Annuler',
                'mat_updated' => 'Matériel modifié.',
                'mat_same' => 'Aucun changement.',

        'mat_q_ph' => 'Rechercher par n° de série, type, nom ou département',
        'mat_all_dep' => 'Tous les départements',
        'mat_only_free' => 'Libres seulement',
        'mat_reset' => 'Effacer',
        'mat_count' => '%d matériel(s)',
        'mat_none' => 'Aucun matériel trouvé.',
        'mat_view_sub' => 'Recherchez les matériels et voyez lesquels sont libres.',
    ],
            'ar' => [
                'mat_status' => 'حالة الجهاز',
                'st_ok' => 'يعمل',
                'st_broken' => 'معطّل',
                'st_all' => 'كل الحالات',

                'mat_edit' => 'تعديل',
                'mat_edit_h' => 'تعديل معدة',
                'mat_save' => 'حفظ',
                'mat_cancel' => 'إلغاء',
                'mat_updated' => 'تم تعديل المعدة.',
                'mat_same' => 'لم يتغير شيء.',

        'mat_q_ph' => 'ابحث برقم التسلسل أو النوع أو الاسم أو القسم',
        'mat_all_dep' => 'كل الأقسام',
        'mat_only_free' => 'الحرة فقط',
        'mat_reset' => 'مسح',
        'mat_count' => '%d معدة',
        'mat_none' => 'لا توجد معدات.',
        'mat_view_sub' => 'ابحث في المعدات واعرف أيّها حرة.',
    ],
        ];
    }
    $s = $X[$LANG][$key] ?? $X['en'][$key] ?? $key;
    return $args ? vsprintf($s, $args) : $s;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) { http_response_code(403); exit('Access denied.'); }
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $serial = trim($_POST['serial_number'] ?? '');
            $type   = trim($_POST['type'] ?? '');

            if ($serial === '' || $type === '') {
                flash(t('mat_fill'), false);
            } elseif (mb_strlen($serial) > 100 || mb_strlen($type) > 100) {
                flash(t('mat_long'), false);
            } else {
                $pdo->prepare("INSERT INTO materials (serial_number, type) VALUES (?, ?)")->execute([$serial, $type]);
                flash(t('mat_added'));
            }
        } elseif ($action === 'edit') {
            $old    = trim($_POST['old_serial'] ?? '');
            $serial = trim($_POST['serial_number'] ?? '');
            $type   = trim($_POST['type'] ?? '');
            if ($serial === '' || $type === '') {
                flash(t('mat_fill'), false);
                go('materials.php?edit=' . urlencode($old));
            } elseif (mb_strlen($serial) > 100 || mb_strlen($type) > 100) {
                flash(t('mat_long'), false);
                go('materials.php?edit=' . urlencode($old));
            }
            $pdo->beginTransaction();
            $status = (($_POST['status'] ?? 'ok') === 'broken') ? 'broken' : 'ok';
            if ($hasStatus) {
                $u = $pdo->prepare("UPDATE materials SET serial_number = ?, type = ?, status = ? WHERE serial_number = ?");
                $u->execute([$serial, $type, $status, $old]);
            } else {
                $u = $pdo->prepare("UPDATE materials SET serial_number = ?, type = ? WHERE serial_number = ?");
                $u->execute([$serial, $type, $old]);
            }
            if ($u->rowCount() === 0) {
                // MySQL reports 0 rows when the new values equal the old ones, or the material does not exist
                $pdo->rollBack();
                $e = $pdo->prepare("SELECT 1 FROM materials WHERE serial_number = ?");
                $e->execute([$old]);
                $found = (bool)$e->fetchColumn();
                flash($found ? mt('mat_same') : t('mat_notfound'), $found);
                go('materials.php');
            }
            if ($serial !== $old) {
                // keep the assignment history attached to the renamed serial number
                $pdo->prepare("UPDATE assignments SET material_serial = ? WHERE material_serial = ?")->execute([$serial, $old]);
            }
            $pdo->commit();
            flash(mt('mat_updated'));
        } elseif ($action === 'delete') {
            $serial = trim($_POST['serial_number'] ?? '');
            $stmt = $pdo->prepare("DELETE FROM materials WHERE serial_number = ?");
            $stmt->execute([$serial]);
            flash(t($stmt->rowCount() ? 'mat_deleted' : 'mat_notfound'), (bool)$stmt->rowCount());
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        // errorInfo[1] is the MySQL error number: 1062 = duplicate entry
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash(t('mat_exists'), false);
        } else {
            error_log($e->getMessage());
            flash(t('err_save'), false);
        }
    }
    go('materials.php');
}

// Filters (GET): q = text, dep = department id, free = only free materials
$q    = trim($_GET['q'] ?? '');
$dep  = (int)($_GET['dep'] ?? 0);
$free = !empty($_GET['free']);
$st   = $hasStatus && in_array($_GET['st'] ?? '', ['ok', 'broken'], true) ? $_GET['st'] : '';

$where = []; $args = [];
if ($q !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where[] = "(m.serial_number LIKE ? OR m.type LIKE ? OR p.full_name LIKE ? OR d.name LIKE ?)";
    array_push($args, $like, $like, $like, $like);
}
if ($dep > 0) { $where[] = "m.department_id = ?"; $args[] = $dep; }
if ($free)    { $where[] = "p.id IS NULL"; }
if ($st !== '') { $where[] = "m.status = ?"; $args[] = $st; }

$stmt = $pdo->prepare(
    "SELECT m.serial_number, m.type, " . ($hasStatus ? "m.status" : "'ok' AS status") . ", d.name AS department, p.full_name AS holder
     FROM materials m
     LEFT JOIN departments d ON d.id = m.department_id
     LEFT JOIN assignments a ON a.material_serial = m.serial_number AND a.returned_at IS NULL
     LEFT JOIN people p      ON p.id = a.person_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
    " ORDER BY m.type, m.serial_number"
);
$stmt->execute($args);
$materials = $stmt->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$editRow = false;
if ($isAdmin && isset($_GET['edit'])) {
    $es = $pdo->prepare("SELECT serial_number, type, " . ($hasStatus ? 'status' : "'ok' AS status") . " FROM materials WHERE serial_number = ?");
    $es->execute([trim($_GET['edit'])]);
    $editRow = $es->fetch();
}
$filtered = ($q !== '' || $dep > 0 || $free || $st !== '');

$pageTitle = t($isAdmin ? 'mat_title' : 'nav_mat');
$active    = 'materials';
require __DIR__ . '/header.php';
?>
<?php if ($isAdmin): ?><a class="back" href="manage.php"><?= h(t('back_manage')) ?></a><?php endif; ?>
<h1><?= h(t($isAdmin ? 'mat_title' : 'nav_mat')) ?></h1>
<p class="sub"><?= h(t($isAdmin ? 'mat_sub' : 'mat_view_sub')) ?></p>

<div class="split">
<?php if ($editRow): ?>
<div class="card">
  <h2><?= h(mt('mat_edit_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="old_serial" value="<?= h($editRow['serial_number']) ?>">
    <input name="serial_number" maxlength="100" value="<?= h($editRow['serial_number']) ?>" placeholder="<?= h(t('mat_serial_ph')) ?>" required autofocus>
    <input name="type" maxlength="100" value="<?= h($editRow['type']) ?>" placeholder="<?= h(t('mat_type_ph')) ?>" required>
    <?php if ($hasStatus): ?>
    <select name="status">
      <option value="ok"<?= $editRow['status'] === 'ok' ? ' selected' : '' ?>><?= h(mt('st_ok')) ?></option>
      <option value="broken"<?= $editRow['status'] === 'broken' ? ' selected' : '' ?>><?= h(mt('st_broken')) ?></option>
    </select>
    <?php endif; ?>
    <button class="btn" type="submit"><?= h(mt('mat_save')) ?></button>
    <a class="btn ghost" href="materials.php"><?= h(mt('mat_cancel')) ?></a>
  </form>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="card">
  <h2><?= h(t('mat_add_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <input name="serial_number" maxlength="100" placeholder="<?= h(t('mat_serial_ph')) ?>" required>
    <input name="type" maxlength="100" placeholder="<?= h(t('mat_type_ph')) ?>" required>
    <button class="btn" type="submit"><?= h(t('btn_add')) ?></button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2><?= h(t('mat_list_h')) ?></h2>
  <form method="get" class="form-row filter">
    <input type="search" name="q" value="<?= h($q) ?>" maxlength="100" placeholder="<?= h(mt('mat_q_ph')) ?>" autofocus>
    <select name="dep">
      <option value="0"><?= h(mt('mat_all_dep')) ?></option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= (int)$d['id'] ?>"<?= $dep === (int)$d['id'] ? ' selected' : '' ?>><?= h($d['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($hasStatus): ?>
    <select name="st">
      <option value=""><?= h(mt('st_all')) ?></option>
      <option value="ok"<?= $st === 'ok' ? ' selected' : '' ?>><?= h(mt('st_ok')) ?></option>
      <option value="broken"<?= $st === 'broken' ? ' selected' : '' ?>><?= h(mt('st_broken')) ?></option>
    </select>
    <?php endif; ?>
    <label class="check"><input type="checkbox" name="free" value="1"<?= $free ? ' checked' : '' ?>> <?= h(mt('mat_only_free')) ?></label>
    <button class="btn" type="submit"><?= h(t('btn_search')) ?></button>
    <?php if ($filtered): ?><a class="btn ghost" href="materials.php"><?= h(mt('mat_reset')) ?></a><?php endif; ?>
  </form>
  <p class="hint"><?= h(mt('mat_count', count($materials))) ?></p>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_serial')) ?></th><th><?= h(t('col_type')) ?></th><th><?= h(t('col_department')) ?></th><th><?= h(t('col_held_by')) ?></th><?php if ($hasStatus): ?><th><?= h(mt('mat_status')) ?></th><?php endif; ?><?php if ($isAdmin): ?><th><?= h(t('col_action')) ?></th><?php endif; ?></tr>
      <?php foreach ($materials as $m): ?>
      <tr>
        <td><span class="asset"><?= h($m['serial_number']) ?></span></td>
        <td><?= h($m['type']) ?></td>
        <td><?= $m['department'] !== null ? h($m['department']) : '-' ?></td>
        <td><?= $m['holder'] !== null ? h($m['holder']) : '<span class="tag no">' . h(t('mat_free')) . '</span>' ?></td>
        <?php if ($hasStatus): ?><td><?= $m['status'] === 'broken' ? '<span class="tag bad">' . h(mt('st_broken')) . '</span>' : '<span class="tag yes">' . h(mt('st_ok')) . '</span>' ?></td><?php endif; ?>
        <?php if ($isAdmin): ?><td><div style="display:flex;gap:8px;align-items:center">
          <a class="btn ghost small" href="materials.php?edit=<?= h(urlencode($m['serial_number'])) ?>"><?= h(mt('mat_edit')) ?></a>
          <form method="post" onsubmit="return confirm(<?= jsq(t('mat_confirm')) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="serial_number" value="<?= h($m['serial_number']) ?>">
            <button class="btn danger small" type="submit"><?= h(t('btn_delete')) ?></button>
          </form>
        </div></td><?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <?php if (!$materials): ?>
      <tr><td colspan="6"><?= h(mt('mat_none')) ?></td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
