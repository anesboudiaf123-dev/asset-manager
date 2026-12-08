<?php
// Page opened when someone scans a QR label: shows the item, its department and who holds it.
// Admin and user can both open it, mark the item as checked, or report a problem.
// Only an admin can mark a problem as solved.
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/qrlang.php';

// Table for checks and problem reports (created once, automatically)
$isMy = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
$tableOk = true; $dbErr = '';
$tableExists = true;
try { $pdo->query('SELECT 1 FROM item_checks LIMIT 0'); } catch (Throwable $e) { $tableExists = false; }
// Only try to create the table when it is missing (a limited database user may not have the CREATE right)
if (!$tableExists) { try { $pdo->exec('CREATE TABLE item_checks (
    id ' . ($isMy ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT') . ',
    serial_number VARCHAR(100) NOT NULL,
    kind VARCHAR(10) NOT NULL,
    problem VARCHAR(20) NULL,
    note VARCHAR(200) NULL,
    username VARCHAR(100) NULL,
    created_at VARCHAR(19) NOT NULL,
    solved_at VARCHAR(19) NULL
)' . ($isMy ? ' DEFAULT CHARSET=utf8mb4' : '')); }
catch (Throwable $e) { $tableOk = false; $dbErr = $e->getMessage(); } }
$me = $_SESSION['user']['username'] ?? ($_SESSION['user']['name'] ?? '');
$isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ps = trim($_POST['s'] ?? '');
    $act = $_POST['act'] ?? '';
    $now = date('Y-m-d H:i:s');
    $ex = $pdo->prepare('SELECT 1 FROM materials WHERE serial_number = ?'); $ex->execute([$ps]);
    if ($tableOk && $ps !== '' && $ex->fetchColumn()) {
        try {
            if ($act === 'check') {
                $pdo->prepare("INSERT INTO item_checks (serial_number, kind, username, created_at) VALUES (?, 'checked', ?, ?)")->execute([$ps, $me, $now]);
                flash(qt('chk_done'));
            } elseif ($act === 'problem') {
                $type = in_array($_POST['problem'] ?? '', ['broken', 'lost', 'part', 'other'], true) ? $_POST['problem'] : 'other';
                $note = mb_substr(trim($_POST['note'] ?? ''), 0, 200);
                $pdo->prepare("INSERT INTO item_checks (serial_number, kind, problem, note, username, created_at) VALUES (?, 'problem', ?, ?, ?, ?)")->execute([$ps, $type, $note, $me, $now]);
                flash(qt('prb_done'));
            } elseif ($act === 'solve' && $isAdmin) {
                $pdo->prepare("UPDATE item_checks SET solved_at = ? WHERE id = ? AND serial_number = ? AND kind = 'problem' AND solved_at IS NULL")->execute([$now, (int)($_POST['id'] ?? 0), $ps]);
                flash(qt('prb_solved'));
            }
        } catch (Throwable $e) { flash(qt('chk_err'), false); }
    }
    go('item.php?s=' . rawurlencode($ps));
}

try { $pdo->query("SELECT status FROM materials LIMIT 0"); $hasCond = true; }
catch (PDOException $e) { $hasCond = false; }

$s = trim($_GET['s'] ?? '');
$it = null;
if ($s !== '') {
    $st = $pdo->prepare("SELECT m.serial_number, m.type, d.name AS department, p.full_name, p.job, a.given_at"
        . ($hasCond ? ', m.status AS cond' : '') . "
        FROM materials m
        LEFT JOIN departments d ON d.id = m.department_id
        LEFT JOIN assignments a ON a.material_serial = m.serial_number AND a.returned_at IS NULL
        LEFT JOIN people p      ON p.id = a.person_id
        WHERE m.serial_number = ?");
    $st->execute([$s]);
    $it = $st->fetch() ?: null;
}
$last = null; $open = [];
if ($it && $tableOk) { try {
    $q = $pdo->prepare("SELECT username, created_at FROM item_checks WHERE serial_number = ? AND kind = 'checked' ORDER BY id DESC LIMIT 1");
    $q->execute([$s]); $last = $q->fetch() ?: null;
    $q = $pdo->prepare("SELECT id, problem, note, username, created_at FROM item_checks WHERE serial_number = ? AND kind = 'problem' AND solved_at IS NULL ORDER BY id DESC");
    $q->execute([$s]); $open = $q->fetchAll();
} catch (Throwable $e) { $tableOk = false; $dbErr = $e->getMessage(); } }
$pkeys = ['broken' => 'prb_broken', 'lost' => 'prb_lost', 'part' => 'prb_part', 'other' => 'prb_other'];

$pageTitle = $it ? $it['type'] . ' ' . $it['serial_number'] : qt('itm_title');
$active    = 'search';
require __DIR__ . '/header.php';
?>
<link rel="stylesheet" href="labels.css">
<?php if (!$it): ?>
<div class="banner">
<h1><?= h(qt('itm_title')) ?></h1>
<p class="sub"><?= h(qt('itm_missing')) ?></p>
</div>
<div class="card"><a class="btn" href="search.php"><?= h(qt('itm_back')) ?></a></div>
<?php else:
    $used   = $it['full_name'] !== null;
    $broken = $hasCond && ($it['cond'] ?? 'ok') === 'broken';
?>
<div class="banner">
<h1><?= h($it['type']) ?></h1>
<p class="sub" dir="ltr"><?= h($it['serial_number']) ?></p>
</div>

<div class="card itm">
  <div class="itm-tags">
    <span class="tag <?= $used ? 'yes' : 'no' ?>"><?= h($used ? qt('itm_used') : qt('itm_free')) ?></span>
    <?php if ($hasCond): ?><span class="tag <?= $broken ? 'bad' : 'yes' ?>"><?= h($broken ? qt('itm_broken') : qt('itm_ok')) ?></span><?php endif; ?>
  </div>
  <dl class="itm-list">
    <dt><?= h(t('col_serial')) ?></dt><dd dir="ltr"><?= h($it['serial_number']) ?></dd>
    <dt><?= h(t('col_type')) ?></dt><dd><?= h($it['type']) ?></dd>
    <dt><?= h(t('col_department')) ?></dt><dd><?= h($it['department'] ?? qt('itm_none')) ?></dd>
    <dt><?= h(t('col_held_by')) ?></dt>
    <dd><?php if ($used): ?><?= h($it['full_name']) ?><?= $it['job'] ? ' <span class="itm-sub">· ' . h($it['job']) . '</span>' : '' ?><?php else: ?><span class="itm-sub"><?= h(qt('itm_nobody')) ?></span><?php endif; ?></dd>
    <?php if ($used && $it['given_at']): ?><dt><?= h(t('col_since')) ?></dt><dd><?= h($it['given_at']) ?></dd><?php endif; ?>
  </dl>
  <div class="itm-actions">
    <a class="btn" href="search.php"><?= h(qt('itm_back')) ?></a>
    <a class="btn ghost" href="labels.php?serial=<?= h(rawurlencode($it['serial_number'])) ?>"><?= h(qt('itm_label')) ?></a>
  </div>
</div>

<?php if (!$tableOk): ?>
<div class="card itm"><p class="itm-sub">Check / problem feature: database error.</p><pre dir="ltr" style="white-space:pre-wrap;font-size:12px"><?= h($dbErr) ?></pre></div>
<?php else: ?>
<div class="card itm">
  <h2 class="itm-h"><?= h(qt('chk_title')) ?></h2>
  <p class="itm-last">
    <?php if ($last): ?><?= h(qt('chk_last')) ?>: <b dir="ltr"><?= h($last['created_at']) ?></b><?= $last['username'] !== '' ? ' ' . h(qt('chk_by', $last['username'])) : '' ?>
    <?php else: ?><span class="itm-sub"><?= h(qt('chk_never')) ?></span><?php endif; ?>
  </p>
  <form method="post" class="itm-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="s" value="<?= h($it['serial_number']) ?>">
    <input type="hidden" name="act" value="check">
    <button class="btn" type="submit">✓ <?= h(qt('chk_btn')) ?></button>
  </form>
</div>

<div class="card itm">
  <h2 class="itm-h"><?= h(qt('prb_title')) ?></h2>
  <form method="post" class="itm-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="s" value="<?= h($it['serial_number']) ?>">
    <input type="hidden" name="act" value="problem">
    <label class="itm-field"><span><?= h(qt('prb_type')) ?></span>
      <select name="problem">
        <?php foreach ($pkeys as $v => $k): ?><option value="<?= h($v) ?>"><?= h(qt($k)) ?></option><?php endforeach; ?>
      </select></label>
    <label class="itm-field"><span><?= h(qt('prb_note')) ?></span>
      <input type="text" name="note" maxlength="200"></label>
    <button class="btn ghost" type="submit"><?= h(qt('prb_send')) ?></button>
  </form>

  <h3 class="itm-h2"><?= h(qt('prb_open')) ?></h3>
  <?php if (!$open): ?><p class="itm-sub"><?= h(qt('prb_none')) ?></p><?php endif; ?>
  <?php foreach ($open as $o): ?>
    <div class="itm-prob">
      <div><span class="tag bad"><?= h(qt($pkeys[$o['problem']] ?? 'prb_other')) ?></span>
        <?php if ($o['note'] !== null && $o['note'] !== ''): ?> <?= h($o['note']) ?><?php endif; ?>
        <div class="itm-sub" dir="ltr"><?= h($o['created_at']) ?><?= $o['username'] !== '' ? ' · ' . h($o['username']) : '' ?></div></div>
      <?php if ($isAdmin): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="s" value="<?= h($it['serial_number']) ?>">
        <input type="hidden" name="act" value="solve">
        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
        <button class="btn ghost" type="submit"><?= h(qt('prb_resolve')) ?></button>
      </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; endif; ?>
<?php require __DIR__ . '/footer.php'; ?>