<?php
require_once __DIR__ . '/auth.php';
require_login();   // admin AND user can use this page
$isAdmin = $_SESSION['user']['role'] === 'admin';
date_default_timezone_set('Africa/Algiers');

// Status column (added in phpMyAdmin). Until it exists, nothing is blocked.
$hasStatus = (bool)$pdo->query("SHOW COLUMNS FROM materials LIKE 'status'")->fetch();
function is_broken(PDO $pdo, bool $hasStatus, string $serial): bool {
    if (!$hasStatus) { return false; }
    $s = $pdo->prepare("SELECT status FROM materials WHERE serial_number = ?");
    $s->execute([$serial]);
    return $s->fetchColumn() === 'broken';
}
function broken_msg() {
    global $LANG;
    return ['en' => 'This material is marked broken. It cannot be given to a person.',
            'fr' => 'Ce matériel est marqué en panne. Il ne peut pas être affecté.',
            'ar' => 'هذه المعدة معطّلة ولا يمكن تسليمها لشخص.'][$LANG] ?? 'This material is marked broken.';
}

// --- Small lookups used by the actions below ---
function find_material(PDO $pdo, string $serial) {
    $s = $pdo->prepare("SELECT serial_number, type FROM materials WHERE serial_number = ?");
    $s->execute([$serial]);
    return $s->fetch();
}
function find_person(PDO $pdo, string $id) {
    $s = $pdo->prepare("SELECT id, full_name FROM people WHERE id = ?");
    $s->execute([$id]);
    return $s->fetch();
}
// The person who still has the material (returned_at is empty), or false
function active_holder(PDO $pdo, string $serial) {
    $s = $pdo->prepare(
        "SELECT a.id AS assignment_id, p.id AS person_id, p.full_name
         FROM assignments a JOIN people p ON p.id = a.person_id
         WHERE a.material_serial = ? AND a.returned_at IS NULL
         LIMIT 1"
    );
    $s->execute([$serial]);
    return $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $today  = date('Y-m-d');

    try {
        // 1) Give a material to a person
        if ($action === 'give') {
            $serial = trim($_POST['serial_number'] ?? '');
            $pid    = trim($_POST['person_id'] ?? '');
            $m      = $serial !== '' ? find_material($pdo, $serial) : false;
            $p      = $pid !== '' ? find_person($pdo, $pid) : false;

            if ($serial === '' || $pid === '') {
                flash(t('link_fill_both'), false);
            } elseif (!$m) {
                flash(t('link_mat_nf'), false);
            } elseif (!$p) {
                flash(t('link_person_nf'), false);
            } elseif (is_broken($pdo, $hasStatus, $m['serial_number'])) {
                flash(broken_msg(), false);
            } elseif ($holder = active_holder($pdo, $m['serial_number'])) {
                flash(t('link_already_held', $holder['full_name']), false);
            } else {
                $pdo->prepare("INSERT INTO assignments (material_serial, person_id, given_at) VALUES (?, ?, ?)")
                    ->execute([$m['serial_number'], $p['id'], $today]);
                flash(t('link_given', $m['serial_number'], $p['full_name']));
            }

        // 2) Set the department of a material
        } elseif ($action === 'set_department' && $isAdmin) {   // admin only
            $serial = trim($_POST['serial_number'] ?? '');
            $depId  = (int)($_POST['department_id'] ?? 0);
            $m      = $serial !== '' ? find_material($pdo, $serial) : false;
            $d      = false;
            if ($depId > 0) {
                $s = $pdo->prepare("SELECT id, name FROM departments WHERE id = ?");
                $s->execute([$depId]);
                $d = $s->fetch();
            }

            if ($serial === '') {
                flash(t('link_fill_serial'), false);
            } elseif (!$m) {
                flash(t('link_mat_nf'), false);
            } elseif (!$d) {
                flash(t('link_choose_dep_err'), false);
            } else {
                $pdo->prepare("UPDATE materials SET department_id = ? WHERE serial_number = ?")
                    ->execute([$d['id'], $m['serial_number']]);
                flash(t('link_now_dep', $m['serial_number'], $d['name']));
            }

        // 3) Update a link: give to another person, or set free
        } elseif ($action === 'update') {
            $serial = trim($_POST['serial_number'] ?? '');
            $pid    = trim($_POST['person_id'] ?? '');
            $m      = $serial !== '' ? find_material($pdo, $serial) : false;

            if ($serial === '') {
                flash(t('link_fill_serial'), false);
            } elseif (!$m) {
                flash(t('link_mat_nf'), false);
            } else {
                $holder = active_holder($pdo, $m['serial_number']);

                if ($pid === '') {
                    // Empty person = set free
                    if (!$holder) {
                        flash(t('link_not_held'), false);
                    } else {
                        $pdo->prepare("UPDATE assignments SET returned_at = ? WHERE id = ?")
                            ->execute([$today, $holder['assignment_id']]);
                        flash(t('link_now_free_by', $m['serial_number'], $holder['full_name']));
                    }
                } else {
                    $p = find_person($pdo, $pid);
                    if (!$p) {
                        flash(t('link_person_nf'), false);
                    } elseif (is_broken($pdo, $hasStatus, $m['serial_number'])) {
                        flash(broken_msg(), false);
                    } elseif ($holder && strcasecmp($holder['person_id'], $p['id']) === 0) {
                        flash(t('link_already_by', $p['full_name']), false);
                    } else {
                        $pdo->beginTransaction();
                        if ($holder) {
                            $pdo->prepare("UPDATE assignments SET returned_at = ? WHERE id = ?")
                                ->execute([$today, $holder['assignment_id']]);
                        }
                        $pdo->prepare("INSERT INTO assignments (material_serial, person_id, given_at) VALUES (?, ?, ?)")
                            ->execute([$m['serial_number'], $p['id'], $today]);
                        $pdo->commit();
                        flash(t('link_now_held', $m['serial_number'], $p['full_name']));
                    }
                }
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log($e->getMessage());
        flash(t('err_save'), false);
    }
    go('link.php');
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$inUse = $pdo->query(
    "SELECT m.serial_number, m.type, d.name AS department, p.id AS person_id, p.full_name, a.given_at
     FROM assignments a
     JOIN materials m ON m.serial_number = a.material_serial
     JOIN people p    ON p.id = a.person_id
     LEFT JOIN departments d ON d.id = m.department_id
     WHERE a.returned_at IS NULL
     ORDER BY p.full_name, m.type"
)->fetchAll();

// Label of the handover-sheet link (this page only)
$hoLabel = ['en' => 'Handover sheet', 'fr' => "Bon d'affectation", 'ar' => 'وصل التسليم'][$LANG] ?? 'Handover sheet';

$pageTitle = t('link_title');
$active    = $isAdmin ? 'manage' : 'link';
require __DIR__ . '/header.php';
?>
<?php if ($isAdmin): ?><a class="back" href="manage.php"><?= h(t('back_manage')) ?></a><?php endif; ?>
<div class="banner">
<h1><?= h(t('link_title')) ?></h1>
<p class="sub"><?= h(t('link_sub')) ?></p>
</div>

<div class="card">
  <h2><?= h(t('link_give_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="give">
    <input name="serial_number" maxlength="100" placeholder="<?= h(t('ph_mat_serial')) ?>" required>
    <input name="person_id" maxlength="20" placeholder="<?= h(t('ph_person_id')) ?>" required>
    <button class="btn" type="submit">OK</button>
  </form>
</div>

<?php if ($isAdmin): ?>
<div class="card">
  <h2><?= h(t('link_dep_h')) ?></h2>
  <form method="post" class="form-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="set_department">
    <input name="serial_number" maxlength="100" placeholder="<?= h(t('ph_mat_serial')) ?>" required>
    <select name="department_id" required>
      <option value=""><?= h(t('link_choose_dep')) ?></option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= h($d['id']) ?>"><?= h($d['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">OK</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2><?= h(t('link_upd_h')) ?></h2>
  <p class="hint"><?= h(t('link_hint')) ?></p>
  <form method="post" class="form-row" onsubmit="return confirm(<?= jsq(t('link_confirm')) ?>);">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="update">
    <input name="serial_number" maxlength="100" placeholder="<?= h(t('ph_mat_serial')) ?>" required>
    <input name="person_id" maxlength="20" placeholder="<?= h(t('ph_new_person')) ?>">
    <button class="btn" type="submit"><?= h(t('btn_update')) ?></button>
  </form>
</div>

<div class="card">
  <h2><?= h(t('link_inuse_h')) ?></h2>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_serial')) ?></th><th><?= h(t('col_type')) ?></th><th><?= h(t('col_department')) ?></th><th><?= h(t('col_held_by')) ?></th><th><?= h(t('col_person_id')) ?></th><th><?= h(t('col_since')) ?></th><th><?= h($hoLabel) ?></th></tr>
      <?php foreach ($inUse as $r): ?>
      <tr>
        <td><?= h($r['serial_number']) ?></td>
        <td><?= h($r['type']) ?></td>
        <td><?= $r['department'] !== null ? h($r['department']) : '-' ?></td>
        <td><?= h($r['full_name']) ?></td>
        <td><?= h($r['person_id']) ?></td>
        <td><?= h($r['given_at']) ?></td>
        <td><a class="btn ghost small" href="handover.php?pid=<?= h(urlencode($r['person_id'])) ?>"><?= h($hoLabel) ?></a></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>