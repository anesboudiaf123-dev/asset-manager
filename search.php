<?php
// Search a person by ID or name, then see his materials per department.
// Admin and user can both use it, and both can update a link here.
require_once __DIR__ . '/auth.php';
require_login();
$isAdmin = $_SESSION['user']['role'] === 'admin';

function find_person(PDO $pdo, string $id) {
    $s = $pdo->prepare("SELECT id, full_name, job FROM people WHERE id = ?");
    $s->execute([$id]);
    return $s->fetch();
}

// --- Update a link: give to another person, or set free (empty box) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    date_default_timezone_set('Africa/Algiers');
    $today   = date('Y-m-d');
    $backPid = trim($_POST['back_pid'] ?? '');
    $backDep = trim($_POST['back_dep'] ?? '');
    if ($backDep !== 'none' && !ctype_digit($backDep)) { $backDep = ''; }
    $assId   = (int)($_POST['assignment_id'] ?? 0);
    $newPid  = trim($_POST['person_id'] ?? '');   // empty = set free

    try {
        $s = $pdo->prepare("SELECT id, material_serial FROM assignments WHERE id = ? AND returned_at IS NULL");
        $s->execute([$assId]);
        $ass = $s->fetch();

        if (!$ass) {
            flash(t('s_no_longer'), false);
        } elseif ($newPid === '') {
            $pdo->prepare("UPDATE assignments SET returned_at = ? WHERE id = ?")->execute([$today, $ass['id']]);
            flash(t('s_now_free', $ass['material_serial']));
        } else {
            $np = find_person($pdo, $newPid);
            if (!$np) {
                flash(t('link_person_nf'), false);
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE assignments SET returned_at = ? WHERE id = ?")->execute([$today, $ass['id']]);
                $pdo->prepare("INSERT INTO assignments (material_serial, person_id, given_at) VALUES (?, ?, ?)")
                    ->execute([$ass['material_serial'], $np['id'], $today]);
                $pdo->commit();
                flash(t('link_now_held', $ass['material_serial'], $np['full_name']));
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log($e->getMessage());
        flash(t('err_save'), false);
    }
    go('search.php?pid=' . urlencode($backPid) . '&dep=' . urlencode($backDep));
}

$q      = trim($_GET['q'] ?? '');      // what was typed
$pid    = trim($_GET['pid'] ?? '');    // the chosen person
$depRaw = trim($_GET['dep'] ?? '');    // the chosen department: a number, or "none"
$isNone = ($depRaw === 'none');
$depId  = $isNone ? 0 : (int)$depRaw;

$person  = false;
$matches = [];
$message = '';

if ($pid !== '') {
    $person = find_person($pdo, $pid);
    if (!$person) { $message = t('s_not_found'); }
} elseif ($q !== '') {
    // Exact ID, or the name contains what was typed (% and _ are escaped)
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $s = $pdo->prepare("SELECT id, full_name, job FROM people WHERE id = ? OR full_name LIKE ? ORDER BY full_name LIMIT 20");
    $s->execute([$q, $like]);
    $matches = $s->fetchAll();

    if (count($matches) === 1) { $person = $matches[0]; }
    elseif (count($matches) === 0) { $message = t('s_none'); }
}

$departments = [];
$noDeptCount = 0;
$currentDep  = false;
$items       = [];

if ($person) {
    // Every department, with how many of this person's materials it holds
    $s = $pdo->prepare(
        "SELECT d.id, d.name, COUNT(a.id) AS n
         FROM departments d
         LEFT JOIN materials m   ON m.department_id = d.id
         LEFT JOIN assignments a ON a.material_serial = m.serial_number AND a.person_id = ?
         GROUP BY d.id, d.name
         ORDER BY d.name"
    );
    $s->execute([$person['id']]);
    $departments = $s->fetchAll();

    // Materials that have no department yet
    $s = $pdo->prepare(
        "SELECT COUNT(a.id)
         FROM assignments a JOIN materials m ON m.serial_number = a.material_serial
         WHERE a.person_id = ? AND m.department_id IS NULL"
    );
    $s->execute([$person['id']]);
    $noDeptCount = (int)$s->fetchColumn();

    if ($isNone) {
        $currentDep = ['id' => 'none', 'name' => t('s_no_dept')];
        $where = "m.department_id IS NULL";
        $args  = [$person['id']];
    } elseif ($depId > 0) {
        foreach ($departments as $d) {
            if ((int)$d['id'] === $depId) { $currentDep = $d; break; }
        }
        $where = "m.department_id = ?";
        $args  = [$person['id'], $depId];
    }

    if ($currentDep) {
        $s = $pdo->prepare(
            "SELECT a.id AS assignment_id, m.serial_number, m.type, a.given_at, a.returned_at
             FROM assignments a
             JOIN materials m ON m.serial_number = a.material_serial
             WHERE a.person_id = ? AND $where
             ORDER BY (a.returned_at IS NULL) DESC, a.given_at DESC"
        );
        $s->execute($args);
        $items = $s->fetchAll();
    }
}

$pageTitle = t('nav_search');
$active    = 'search';
require __DIR__ . '/header.php';
?>
<h1><?= h(t('nav_search')) ?></h1>
<p class="sub"><?= h(t('search_sub')) ?></p>

<div class="card">
  <form method="get" class="form-row">
    <input name="q" value="<?= h($q) ?>" placeholder="<?= h(t('ph_search')) ?>" required autofocus>
    <button class="btn" type="submit"><?= h(t('btn_search')) ?></button>
  </form>
  <?php if ($message): ?><p class="hint" style="margin:14px 0 0"><?= h($message) ?></p><?php endif; ?>
</div>

<?php if (count($matches) > 1): ?>
<div class="card">
  <h2><?= h(t('s_several')) ?></h2>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_id')) ?></th><th><?= h(t('col_name')) ?></th><th><?= h(t('col_job')) ?></th></tr>
      <?php foreach ($matches as $m): ?>
      <tr>
        <td><?= h($m['id']) ?></td>
        <td><a href="search.php?pid=<?= h(urlencode($m['id'])) ?>"><b><?= h($m['full_name']) ?></b></a></td>
        <td><?= h($m['job']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($person): ?>
<div class="card">
  <div class="person">
    <div class="avatar"><?= h(mb_strtoupper(mb_substr($person['full_name'], 0, 1))) ?></div>
    <div>
      <div class="name"><?= h($person['full_name']) ?></div>
      <div class="meta">ID <?= h($person['id']) ?> &middot; <?= h($person['job']) ?></div>
    </div>
  </div>
</div>

<div class="card">
  <h2><?= h(t('s_depts')) ?></h2>
  <div class="chips" style="margin-top:14px">
    <?php foreach ($departments as $d): ?>
      <?php $url = 'search.php?pid=' . urlencode($person['id']) . '&dep=' . (int)$d['id']; ?>
      <a class="chip <?= (!$isNone && (int)$d['id'] === $depId) ? 'active' : '' ?>" href="<?= h($url) ?>"><?= h($d['name']) ?><span class="n"><?= (int)$d['n'] ?></span></a>
    <?php endforeach; ?>
    <?php if ($noDeptCount > 0): ?>
      <a class="chip <?= $isNone ? 'active' : '' ?>" href="<?= h('search.php?pid=' . urlencode($person['id']) . '&dep=none') ?>"><?= h(t('s_no_dept')) ?><span class="n"><?= $noDeptCount ?></span></a>
    <?php endif; ?>
  </div>
</div>

<?php if ($currentDep): ?>
<div class="card">
  <h2><?= h(t('s_mat_from', $currentDep['name'])) ?></h2>
  <?php if (!$items): ?>
    <div class="empty"><?= h(t('s_empty')) ?></div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <tr><th><?= h(t('col_serial')) ?></th><th><?= h(t('col_type')) ?></th><th><?= h(t('col_given')) ?></th><th><?= h(t('col_still')) ?></th><th><?= h(t('col_update')) ?></th></tr>
      <?php foreach ($items as $it): ?>
      <tr>
        <td><?= h($it['serial_number']) ?></td>
        <td><?= h($it['type']) ?></td>
        <td><?= h($it['given_at']) ?></td>
        <td>
          <?php if ($it['returned_at'] === null): ?>
            <span class="tag yes"><?= h(t('s_yes')) ?></span>
          <?php else: ?>
            <span class="tag no"><?= h(t('s_no')) ?></span> <span class="hint"><?= h(t('s_returned', "\u{2066}" . $it['returned_at'] . "\u{2069}")) ?></span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($it['returned_at'] === null): ?>
          <form method="post" class="form-row" onsubmit="return confirm(<?= jsq(t('link_confirm')) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="assignment_id" value="<?= (int)$it['assignment_id'] ?>">
            <input type="hidden" name="back_pid" value="<?= h($person['id']) ?>">
            <input type="hidden" name="back_dep" value="<?= h($currentDep['id']) ?>">
            <input name="person_id" maxlength="20" placeholder="<?= h(t('ph_new_person')) ?>">
            <button class="btn small" type="submit"><?= h(t('btn_update')) ?></button>
          </form>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
