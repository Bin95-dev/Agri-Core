<?php
declare(strict_types=1);

// Returns an HTML fragment with every intervention record of one RSBSA number.
require_once __DIR__ . '/../includes/im_lib.php';
im_require_login();
header('Content-Type: text/html; charset=utf-8');

$key = strtoupper((string) ($_GET['key'] ?? ''));
if (!preg_match('/^[A-Z0-9]{4,60}$/', $key)) {
    http_response_code(400);
    exit('Invalid RSBSA number.');
}

$stmt = im_db()->prepare(
    'SELECT rsbsa_no, row_json, source_file, created_at FROM im_interventions WHERE rsbsa_key = ? ORDER BY id LIMIT 200'
);
$stmt->execute([$key]);
$records = $stmt->fetchAll();

if (!$records) {
    exit('No intervention records found.');
}

$decoded = array_map(fn($r) => json_decode($r['row_json'], true) ?: [], $records);
$headers = [];
foreach ($decoded as $row) {
    foreach (array_keys($row) as $h) {
        $headers[$h] = true;
    }
}
$headers = array_keys($headers);
?>
<p class="im-meta">RSBSA No. <?= im_e($records[0]['rsbsa_no']) ?> &middot; <?= count($records) ?> record(s)</p>
<div class="im-wrap">
  <table class="im-table">
    <thead>
      <tr>
        <?php foreach ($headers as $h): ?><th><?= im_e($h) ?></th><?php endforeach; ?>
        <th>Source file</th><th>Uploaded</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($records as $i => $rec): ?>
        <tr>
          <?php foreach ($headers as $h): ?><td><?= im_e($decoded[$i][$h] ?? '') ?></td><?php endforeach; ?>
          <td><?= im_e($rec['source_file']) ?></td>
          <td><?= im_e($rec['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
