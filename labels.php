<?php
// QR labels: choose the items, print one label for each (QR code + type + serial number).
// Admin and user can both use it. It only reads data, it never changes anything.
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/qrlang.php';

// Is the "status" (working / broken) column in the materials table?
try { $pdo->query("SELECT status FROM materials LIMIT 0"); $hasCond = true; }
catch (PDOException $e) { $hasCond = false; }

// ---------- Filters (same as the Export page) ----------
$type   = trim($_GET['type'] ?? '');
$dep    = trim($_GET['dep'] ?? '');
$status = $_GET['status'] ?? 'all';
$serial = trim($_GET['serial'] ?? '');                 // one single item (from its page)
if (!in_array($status, ['all', 'used', 'free'], true)) { $status = 'all'; }
if ($dep !== 'none' && !ctype_digit($dep)) { $dep = ''; }

$where = []; $args = [];
if ($serial !== '')  { $where[] = 'm.serial_number = ?'; $args[] = $serial; }
if ($type !== '')    { $where[] = 'm.type = ?'; $args[] = $type; }
if ($dep === 'none') { $where[] = 'm.department_id IS NULL'; }
elseif ($dep !== '') { $where[] = 'm.department_id = ?'; $args[] = (int)$dep; }
if ($status === 'used') { $where[] = 'a.id IS NOT NULL'; }
if ($status === 'free') { $where[] = 'a.id IS NULL'; }

$sql = "SELECT m.serial_number, m.type, d.name AS department
        FROM materials m
        LEFT JOIN departments d ON d.id = m.department_id
        LEFT JOIN assignments a ON a.material_serial = m.serial_number AND a.returned_at IS NULL"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' GROUP BY m.serial_number, m.type, d.name ORDER BY m.type, m.serial_number';   // one label per item
$st = $pdo->prepare($sql);
$st->execute($args);
$rows  = $st->fetchAll();
$total = count($rows);

$types = $pdo->query("SELECT DISTINCT type FROM materials ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$deps  = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

// Address that the QR codes will open (this site). The person can change it on the page.
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$autoBase = ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
$logo = is_file(__DIR__ . '/iris-logo.png') ? 'iris-logo.png' : '';

$pageTitle = qt('lbl_title');
$active    = 'export';
require __DIR__ . '/header.php';
?>
<link rel="stylesheet" href="labels.css">
<div class="banner">
<h1><?= h(qt('lbl_title')) ?></h1>
<p class="sub"><?= h(qt('lbl_sub')) ?></p>
</div>

<div class="card lbl-tools">
  <form method="get" class="form-row">
    <select name="type" onchange="this.form.submit()" aria-label="<?= h(t('exp_f_type')) ?>">
      <option value=""><?= h(t('exp_all_types')) ?></option>
      <?php foreach ($types as $tp): ?>
        <option value="<?= h($tp) ?>" <?= $tp === $type ? 'selected' : '' ?>><?= h($tp) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="dep" onchange="this.form.submit()" aria-label="<?= h(t('exp_f_dep')) ?>">
      <option value=""><?= h(t('exp_all_deps')) ?></option>
      <?php foreach ($deps as $d): ?>
        <option value="<?= (int)$d['id'] ?>" <?= (string)$d['id'] === $dep ? 'selected' : '' ?>><?= h($d['name']) ?></option>
      <?php endforeach; ?>
      <option value="none" <?= $dep === 'none' ? 'selected' : '' ?>><?= h(t('s_no_dept')) ?></option>
    </select>
    <select name="status" onchange="this.form.submit()" aria-label="<?= h(t('exp_f_status')) ?>">
      <option value="all"  <?= $status === 'all'  ? 'selected' : '' ?>><?= h(t('exp_st_all')) ?></option>
      <option value="used" <?= $status === 'used' ? 'selected' : '' ?>><?= h(t('exp_st_used')) ?></option>
      <option value="free" <?= $status === 'free' ? 'selected' : '' ?>><?= h(t('exp_st_free')) ?></option>
    </select>
    <?php if ($serial !== ''): ?><input type="hidden" name="serial" value="<?= h($serial) ?>"><?php endif; ?>
    <button class="btn ghost" type="submit"><?= h(t('btn_show')) ?></button>
  </form>

  <div class="lbl-opts">
    <label class="lbl-field lbl-addr">
      <span><?= h(qt('lbl_addr')) ?></span>
      <input type="text" id="qrBase" dir="ltr" value="<?= h($autoBase) ?>" spellcheck="false" autocomplete="off">
      <small><?= h(qt('lbl_addr_hint')) ?></small>
    </label>
    <label class="lbl-field">
      <span><?= h(qt('lbl_size')) ?></span>
      <select id="qrSize">
        <option value="s"><?= h(qt('lbl_s1')) ?></option>
        <option value="l"><?= h(qt('lbl_s2')) ?></option>
      </select>
    </label>
  </div>
  <p class="lbl-warn" id="qrLocal" hidden><?= h(qt('lbl_local')) ?></p>
</div>

<div class="card">
  <div class="export-bar">
    <div class="export-count"><?= h(qt('lbl_count', $total)) ?></div>
    <?php if ($total > 0): ?>
    <div class="export-actions">
      <label class="lbl-check"><input type="checkbox" id="qrAll" checked> <span><?= h(qt('lbl_all')) ?></span></label>
      <button type="button" class="btn" id="qrPrint"><?= h(qt('lbl_print')) ?></button>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($total === 0): ?>
    <div class="empty"><?= h(qt('lbl_empty')) ?></div>
  <?php else: ?>
  <div class="lbl-grid sz-s" id="qrGrid">
    <?php foreach ($rows as $r): ?>
    <label class="lbl">
      <input type="checkbox" class="lbl-pick" checked aria-label="<?= h($r['serial_number']) ?>">
      <span class="lbl-qr" data-s="<?= h($r['serial_number']) ?>"></span>
      <span class="lbl-txt">
        <?php if ($logo): ?><img class="lbl-logo" src="<?= h($logo) ?>" alt=""><?php endif; ?>
        <b class="lbl-type"><?= h($r['type']) ?></b>
        <span class="lbl-serial" dir="ltr"><?= h($r['serial_number']) ?></span>
        <?php if (!empty($r['department'])): ?><span class="lbl-dep"><?= h($r['department']) ?></span><?php endif; ?>
      </span>
    </label>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script src="qr.js"></script>
<script>
(function () {
  var base = document.getElementById('qrBase'), grid = document.getElementById('qrGrid'), size = document.getElementById('qrSize');
  if (!base) { return; }
  var KEY = 'iris-qr-base', SKEY = 'iris-qr-size';
  try { var sv = localStorage.getItem(KEY); if (sv) { base.value = sv; } var ss = localStorage.getItem(SKEY); if (ss) { size.value = ss; } } catch (e) {}
  function warn() { document.getElementById('qrLocal').hidden = !/\/\/(localhost|127\.0\.0\.1|\[::1\])/i.test(base.value); }
  function draw() {
    if (!grid) { return; }
    var b = base.value.trim(); if (b && b.charAt(b.length - 1) !== '/') { b += '/'; }
    grid.className = 'lbl-grid sz-' + size.value;
    var els = grid.querySelectorAll('.lbl-qr');
    for (var i = 0; i < els.length; i++) { els[i].innerHTML = IrisQR.svg(b + 'item.php?s=' + encodeURIComponent(els[i].getAttribute('data-s')), { quiet: 1 }); }
    warn();
  }
  base.addEventListener('input', function () { try { localStorage.setItem(KEY, base.value); } catch (e) {} draw(); });
  size.addEventListener('change', function () { try { localStorage.setItem(SKEY, size.value); } catch (e) {} draw(); });
  var all = document.getElementById('qrAll');
  function mark() { var p = grid.querySelectorAll('.lbl-pick'); for (var i = 0; i < p.length; i++) { p[i].parentNode.classList.toggle('off', !p[i].checked); } }
  if (all && grid) {
    all.addEventListener('change', function () { var p = grid.querySelectorAll('.lbl-pick'); for (var i = 0; i < p.length; i++) { p[i].checked = all.checked; } mark(); });
    grid.addEventListener('change', function (e) { if (e.target.classList.contains('lbl-pick')) { mark(); } });
    document.getElementById('qrPrint').addEventListener('click', function () { window.print(); });
  }
  draw();
})();
</script>
<?php require __DIR__ . '/footer.php'; ?>