<?php
// Export: choose a type, a department and a status, preview the list, download it for Excel.
// Admin and user can both use it. It only reads data, it never changes anything.
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/qrlang.php';
date_default_timezone_set('Africa/Algiers');

// Is the "condition" (working / broken) column in the materials table? If not, the page works as before.
try { $pdo->query("SELECT status FROM materials LIMIT 0"); $hasCond = true; }
catch (PDOException $e) { $hasCond = false; }

// Texts for the condition (this page only)
function ct($key) {
    global $LANG;
    $X = [
        'en' => ['label' => 'Condition', 'ok' => 'Working', 'broken' => 'Broken', 'all' => 'All conditions'],
        'fr' => ['label' => 'État', 'ok' => 'Fonctionnel', 'broken' => 'En panne', 'all' => 'Tous les états'],
        'ar' => ['label' => 'حالة الجهاز', 'ok' => 'يعمل', 'broken' => 'معطّل', 'all' => 'كل الحالات'],
    ];
    return $X[$LANG][$key] ?? $X['en'][$key];
}

// ---------- Filters (from the address bar) ----------
$type   = trim($_GET['type'] ?? '');
$dep    = trim($_GET['dep'] ?? '');
$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'used', 'free'], true)) { $status = 'all'; }
if ($dep !== 'none' && !ctype_digit($dep)) { $dep = ''; }
$cond = $hasCond ? ($_GET['cond'] ?? 'all') : 'all';
if (!in_array($cond, ['all', 'ok', 'broken'], true)) { $cond = 'all'; }

$where = [];
$args  = [];
if ($type !== '') { $where[] = 'm.type = ?'; $args[] = $type; }
if ($dep === 'none') { $where[] = 'm.department_id IS NULL'; }
elseif ($dep !== '') { $where[] = 'm.department_id = ?'; $args[] = (int)$dep; }
if ($status === 'used') { $where[] = 'a.id IS NOT NULL'; }
if ($status === 'free') { $where[] = 'a.id IS NULL'; }
if ($cond !== 'all')    { $where[] = 'm.status = ?'; $args[] = $cond; }

// One line per material: its department and who holds it now (returned_at empty)
$sql = "SELECT m.serial_number, m.type, d.name AS department,
               p.full_name, p.id AS person_id, p.job, a.given_at" . ($hasCond ? ', m.status AS cond' : '') . "
        FROM materials m
        LEFT JOIN departments d ON d.id = m.department_id
        LEFT JOIN assignments a ON a.material_serial = m.serial_number AND a.returned_at IS NULL
        LEFT JOIN people p      ON p.id = a.person_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY m.type, m.serial_number';
$s = $pdo->prepare($sql);
$s->execute($args);
$rows = $s->fetchAll();

// Table lines, in the language of the page
$head = [t('col_serial'), t('col_type'), t('col_department'), t('exp_f_status')];
if ($hasCond) { $head[] = ct('label'); }
$head = array_merge($head, [t('col_held_by'), t('col_person_id'), t('col_job'), t('col_since')]);
$lines = [];
foreach ($rows as $r) {
    $line = [
        (string)$r['serial_number'],
        (string)$r['type'],
        (string)($r['department'] ?? ''),
        $r['person_id'] !== null ? t('exp_st_used') : t('exp_st_free'),
    ];
    if ($hasCond) { $line[] = ct(($r['cond'] ?? 'ok') === 'broken' ? 'broken' : 'ok'); }
    $lines[] = array_merge($line, [
        (string)($r['full_name'] ?? ''),
        (string)($r['person_id'] ?? ''),
        (string)($r['job'] ?? ''),
        (string)($r['given_at'] ?? ''),
    ]);
}

// ---------- Excel file (.xlsx) built by hand: no library needed ----------
function xml_text($v) {
    $v = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string)$v);
    return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}
function col_letter($i) { return chr(ord('A') + $i); }   // up to 9 columns: A to I

function xlsx_file(array $head, array $lines, $sheetName, $rtl) {
    $widths = count($head) === 9 ? [22, 16, 22, 13, 15, 26, 14, 24, 13] : [22, 16, 22, 13, 26, 14, 24, 13];
    $cols = '';
    foreach ($widths as $i => $w) { $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>'; }

    $rowsXml = '<row r="1">';
    foreach ($head as $i => $h) {
        $rowsXml .= '<c r="' . col_letter($i) . '1" s="1" t="inlineStr"><is><t xml:space="preserve">' . xml_text($h) . '</t></is></c>';
    }
    $rowsXml .= '</row>';
    foreach ($lines as $n => $line) {
        $r = $n + 2;
        $rowsXml .= '<row r="' . $r . '">';
        foreach ($line as $i => $v) {
            if ($v === '') { continue; }
            $rowsXml .= '<c r="' . col_letter($i) . $r . '" t="inlineStr"><is><t xml:space="preserve">' . xml_text($v) . '</t></is></c>';
        }
        $rowsXml .= '</row>';
    }
    $last = count($lines) + 1;

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"' . ($rtl ? ' rightToLeft="1"' : '') . '>'
        . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<cols>' . $cols . '</cols><sheetData>' . $rowsXml . '</sheetData>'
        . '<autoFilter ref="A1:' . col_letter(count($head) - 1) . $last . '"/></worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF14202E"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $sheetName = mb_substr(preg_replace('/[\[\]\:\*\?\/\\\\]/u', ' ', $sheetName), 0, 31);
    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . xml_text($sheetName) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->close();
    $data = file_get_contents($tmp);
    unlink($tmp);
    return $data;
}

// ---------- Download ----------
$download = $_GET['download'] ?? '';
if ($download === 'xlsx' || $download === 'csv') {
    $name = 'materials';
    if ($type !== '') { $name .= '-' . trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $type), '_'); }
    $name = rtrim($name, '-') . '-' . date('Y-m-d');

    header('Cache-Control: no-store');
    if ($download === 'xlsx' && class_exists('ZipArchive')) {
        $data = xlsx_file($head, $lines, t('col_materials'), $LANG === 'ar');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '.xlsx"');
        header('Content-Length: ' . strlen($data));
        echo $data;
    } else {
        // CSV: BOM for Arabic/French letters, plus a "sep=;" first line so Excel always splits the columns.
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF" . "sep=;\r\n");  // "sep=;" tells Excel to split columns on ; whatever its regional settings
        $safe = function ($v) { return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; };
        fputcsv($out, $head, ';');
        foreach ($lines as $line) { fputcsv($out, array_map($safe, $line), ';'); }
        fclose($out);
    }
    exit;
}

// ---------- Page ----------
$types = $pdo->query("SELECT DISTINCT type FROM materials ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$deps  = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

$query = function ($extra = []) use ($type, $dep, $status, $cond) {
    return 'export.php?' . http_build_query(array_merge(['type' => $type, 'dep' => $dep, 'status' => $status, 'cond' => $cond], $extra));
};
$total   = count($lines);
$maxShow = 300;

$pageTitle = t('exp_title');
$active    = 'export';
require __DIR__ . '/header.php';
?>
<div class="banner">
<h1><?= h(t('exp_title')) ?></h1>
<p class="sub"><?= h(t('exp_sub')) ?></p>
</div>

<div class="card">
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
    <?php if ($hasCond): ?>
    <select name="cond" onchange="this.form.submit()" aria-label="<?= h(ct('label')) ?>">
      <option value="all"    <?= $cond === 'all'    ? 'selected' : '' ?>><?= h(ct('all')) ?></option>
      <option value="ok"     <?= $cond === 'ok'     ? 'selected' : '' ?>><?= h(ct('ok')) ?></option>
      <option value="broken" <?= $cond === 'broken' ? 'selected' : '' ?>><?= h(ct('broken')) ?></option>
    </select>
    <?php endif; ?>
    <button class="btn ghost" type="submit"><?= h(t('btn_show')) ?></button>
  </form>
</div>

<div class="card">
  <div class="export-bar">
    <div class="export-count"><?= h(t('exp_count', $total)) ?></div>
    <?php if ($total > 0): ?>
    <div class="export-actions">
      <?php if (class_exists('ZipArchive')): ?>
        <a class="btn" href="<?= h($query(['download' => 'xlsx'])) ?>"><?= h(t('exp_dl_xlsx')) ?></a>
      <?php endif; ?>
      <a class="btn ghost" href="<?= h($query(['download' => 'csv'])) ?>"><?= h(t('exp_dl_csv')) ?></a>
      <a class="btn ghost" href="<?= h('labels.php?' . http_build_query(['type' => $type, 'dep' => $dep, 'status' => $status])) ?>"><?= h(qt('lbl_btn')) ?></a>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($total === 0): ?>
    <div class="empty"><?= h(t('exp_empty')) ?></div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <tr><?php foreach ($head as $hd): ?><th><?= h($hd) ?></th><?php endforeach; ?></tr>
      <?php foreach (array_slice($lines, 0, $maxShow) as $line): ?>
      <tr>
        <?php foreach ($line as $i => $v): ?>
          <td><?php if ($i === 3): ?><span class="tag <?= $v === t('exp_st_used') ? 'yes' : 'no' ?>"><?= h($v) ?></span><?php elseif ($hasCond && $i === 4): ?><span class="tag <?= $v === ct('broken') ? 'bad' : 'yes' ?>"><?= h($v) ?></span><?php elseif ($i === 0 && $v !== ''): ?><span class="asset"><?= h($v) ?></span><?php else: ?><?= h($v) ?><?php endif; ?></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php if ($total > $maxShow): ?><p class="hint" style="margin:12px 0 0"><?= h(t('exp_more', $maxShow, $total)) ?></p><?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>