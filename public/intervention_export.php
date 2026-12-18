<?php
declare(strict_types=1);

// Downloads the current filter (status + search) as a CSV file.
require_once __DIR__ . '/../includes/im_lib.php';
im_require_login();

$status = in_array($_GET['status'] ?? '', ['received', 'pending', 'orphan'], true) ? $_GET['status'] : 'all';
$q      = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$orphan = $status === 'orphan';
$pdo    = im_db();
$parts  = im_list_parts($status, $q);

set_time_limit(120);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="intervention-' . $status . '-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads UTF-8 correctly

$headers = null;
$write = function (array $rows) use ($out, $pdo, $orphan, &$headers): void {
    $keys = array_column($rows, 'rsbsa_key');
    $diag = $orphan ? im_diagnose($pdo, $keys) : [];
    $rem  = $orphan ? im_remarks_for($pdo, $keys) : [];
    foreach ($rows as $row) {
        $data = json_decode($row['row_json'], true) ?: [];
        if ($headers === null) {
            $headers = array_keys($data);
            $head = array_merge(['RSBSA No.'], $headers, ['Status', 'Records']);
            if ($orphan) {
                array_push($head, 'What happened', 'Reason', 'Remark');
            }
            fputcsv($out, im_csv_safe($head), ',', '"', '');
        }
        $cnt  = (int) $row['cnt'];
        $line = [$row['rsbsa_no']];
        foreach ($headers as $h) {
            $line[] = $data[$h] ?? '';
        }
        $line[] = $orphan ? 'Not in registry' : ($cnt > 0 ? 'Received' : 'No intervention yet');
        $line[] = $cnt;
        if ($orphan) {
            $r      = $rem[$row['rsbsa_key']] ?? null;
            $line[] = $diag[$row['rsbsa_key']] ?? '';
            $line[] = $r ? (IM_REMARK_REASONS[$r['reason']] ?? '') : '';
            $line[] = $r['note'] ?? '';
        }
        fputcsv($out, im_csv_safe($line), ',', '"', '');
    }
};

$chunk = 1000;
for ($offset = 0;; $offset += $chunk) {
    $stmt = $pdo->prepare("{$parts['select']} {$parts['from']}{$parts['where']}{$parts['group']} ORDER BY 1 LIMIT $chunk OFFSET $offset");
    $stmt->execute($parts['params']);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        break;
    }
    $write($rows);
    if (count($rows) < $chunk) {
        break;
    }
}
if ($headers === null) {
    fputcsv($out, ['RSBSA No.', 'Status', 'Records'], ',', '"', '');
}
fclose($out);
