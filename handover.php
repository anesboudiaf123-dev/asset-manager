<?php
// Printable handover sheet (demo version, fictional company) for one person.
// Open it with: handover.php?pid=1042   (any logged-in user or admin)
require_once __DIR__ . '/auth.php';
require_login();

$pid = trim($_GET['pid'] ?? '');
$stmt = $pdo->prepare("SELECT id, full_name, job FROM people WHERE id = ?");
$stmt->execute([$pid]);
$person = $stmt->fetch();
if (!$person) { http_response_code(404); exit('Person not found.'); }

$stmt = $pdo->prepare(
    "SELECT m.type, m.serial_number
     FROM assignments a
     JOIN materials m ON m.serial_number = a.material_serial
     WHERE a.person_id = ? AND a.returned_at IS NULL
     ORDER BY m.type, m.serial_number"
);
$stmt->execute([$pid]);
$items = $stmt->fetchAll();

$today = date('Y-m-d');
$ref   = 'HS-' . date('Y') . '-' . $person['id'] . '-' . date('md');
$rows  = max(6, count($items));      // empty lines stay available for handwriting
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Handover_sheet_<?= h(preg_replace('/[^\p{L}\p{N}]+/u', '_', $person['id'] . '_' . $person['full_name'])) ?></title>
<style>
  @page { size: A4; margin: 12mm 14mm; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #e9ecf1; font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; }
  .bar { max-width: 210mm; margin: 14px auto 0; display: flex; gap: 10px; justify-content: space-between; font-family: 'Segoe UI', Arial, sans-serif; font-size: 14px; }
  .acts { display: flex; gap: 10px; }
  .bar a, .bar button { padding: 9px 16px; border-radius: 8px; border: 1px solid #14202e; background: #14202e; color: #fff; font: inherit; cursor: pointer; text-decoration: none; }
  .bar a { background: #fff; color: #14202e; }
  .sheet { width: 210mm; min-height: 297mm; margin: 14px auto; background: #fff; padding: 12mm 14mm; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
  .head { display: flex; align-items: center; justify-content: space-between; gap: 6mm; }
  .logo { width: 26mm; height: 22mm; border: 2px solid #14202e; color: #14202e; font: 700 14pt/1.2 Arial, sans-serif; display: flex; align-items: center; justify-content: center; text-align: center; border-radius: 3mm; }
  .logo.alt { border-style: dashed; font-size: 10pt; color: #777; border-color: #999; }
  .head img { height: 26mm; width: auto; max-width: 40mm; object-fit: contain; display: block; }
  .head .title { flex: 1; display: flex; flex-direction: column; align-items: center; font-family: Arial, Helvetica, sans-serif; font-size: 17pt; line-height: 1.5; text-align: center; }
  .org { margin: 8mm 0 0; font-size: 10pt; font-weight: 700; line-height: 1.7; }
  .meta { margin: 4mm 0 0 108mm; font-weight: 700; font-size: 10pt; line-height: 1.9; }
  .meta span { font-weight: 400; }
  .text { margin-top: 4mm; font-size: 10pt; line-height: 2; }
  table { border-collapse: collapse; width: 100%; }
  .items { margin-top: 6mm; font-size: 10pt; }
  .items th { background: #d9d9d9; border: 1px solid #444; padding: 2mm; font-size: 9.5pt; }
  .items td { border: 1px solid #444; padding: 0 2mm; height: 8.5mm; }
  .items td.c { text-align: center; }
  .sign { margin-top: 12mm; font-size: 12pt; }
  .sign td, .sign th { border: 1px solid #000; padding: 1mm 2mm; vertical-align: top; }
  .sign th { background: #f2f2f2; font-weight: 700; font-size: 13pt; padding: 3mm 2mm; }
  .sign .lab { width: 26%; }
  .sign .box { height: 30mm; }
  @media print {
    body { background: #fff; }
    .bar { display: none; }
    .sheet { margin: 0; padding: 0; box-shadow: none; width: auto; min-height: 0; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
</head>
<body>
<div class="bar">
  <a href="link.php" onclick="if (history.length > 1) { history.back(); return false; } window.close(); return true;">&larr; Back</a>
  <span class="acts">
    <button type="button" onclick="window.print()">Print</button>
  </span>
</div>

<div class="sheet">
  <div class="head">
    <div class="logo">DEMO<br>CO</div>
    <div class="title"><span>Handover sheet</span><span>IT equipment</span></div>
    <div class="logo alt">SAMPLE</div>
  </div>

  <p class="org">DEMO COMPANY (example only)<br>IT Department</p>

  <div class="meta">
    No: <span><?= h($ref) ?></span><br>
    DATE: <span><?= h($today) ?></span>
  </div>

  <p class="text">
    Mr / Ms &nbsp; <b><?= h($person['full_name']) ?></b> &nbsp;&nbsp; assigned to <b><?= h($person['job']) ?></b><br>
    I confirm that I received from the <b>IT department</b><br>
    the following equipment:
  </p>

  <table class="items">
    <tr><th style="width:9%">No</th><th>DESCRIPTION</th><th style="width:30%">Serial no.</th><th style="width:14%">Qty</th></tr>
    <?php for ($i = 0; $i < $rows; $i++): $it = $items[$i] ?? null; ?>
    <tr>
      <td class="c"><?= $it ? $i + 1 : '' ?></td>
      <td><?= $it ? h($it['type']) : '' ?></td>
      <td class="c"><?= $it ? h($it['serial_number']) : '' ?></td>
      <td class="c"><?= $it ? '1' : '' ?></td>
    </tr>
    <?php endfor; ?>
  </table>

  <table class="sign">
    <tr><th></th><th>Issued by</th><th>Received by<br>(employee)</th></tr>
    <tr><td class="lab">Full name</td><td></td><td><?= h($person['full_name']) ?></td></tr>
    <tr><td class="lab">Date</td><td><?= h($today) ?></td><td><?= h($today) ?></td></tr>
    <tr><td class="lab box">Signature</td><td></td><td></td></tr>
  </table>
</div>
</body>
</html>