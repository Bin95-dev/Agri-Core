<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/im_lib.php';
im_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
if (!im_can_upload()) {
    http_response_code(403);
    exit('You are not allowed to upload files.');
}
if (!im_csrf_valid((string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    exit('Invalid or expired form. Go back and try again.');
}

if (!function_exists('set_time_limit') || !set_time_limit(0)) {
    error_log('[intervention_upload] Could not disable PHP max_execution_time.');
    im_flash('error', 'The server could not disable the upload time limit. Ask the administrator to increase max_execution_time.');
    header('Location: intervention.php');
    exit;
}

$type = $_POST['type'] ?? '';
try {
    if (!in_array($type, ['registered', 'beneficiary'], true)) {
        throw new RuntimeException('Unknown upload type.');
    }
    im_flash('ok', im_import($type, $_FILES['file'] ?? null));
} catch (RuntimeException $e) {
    im_flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('[intervention_upload] ' . $e->getMessage());
    im_flash('error', 'Something went wrong while saving the file. Nothing was changed.');
}

header('Location: intervention.php');
exit;

/** Validates the upload, then saves its rows inside one transaction. Returns a summary message. */
function im_import(string $type, ?array $file): string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed. Choose a file and try again.');
    }
    if ($file['size'] <= 0 || $file['size'] > IM_MAX_BYTES) {
        throw new RuntimeException('The file is empty or larger than ' . (IM_MAX_BYTES / 1048576) . ' MB.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
        throw new RuntimeException('Only .csv, .xlsx and .xls files are accepted.');
    }
    $isRegistered = $type === 'registered';
    [$headers, $col, $rows] = im_open_table(
        $file['tmp_name'],
        $ext,
        $isRegistered ? IM_REGISTERED_HEADERS : IM_BENEFICIARY_HEADERS,
        $isRegistered ? 'rsbsa_no' : 'RSBSA Control No'
    );

    $source = mb_substr((string) preg_replace('/[^\w .()\-]/u', '_', basename($file['name'])), 0, 255);
    $userId = (int) $_SESSION['user_id'];
    $pdo = im_db();

    $stmt = $pdo->prepare($isRegistered
        ? 'INSERT INTO im_registered (rsbsa_key, rsbsa_no, search_text, row_json, uploaded_by)
           VALUES (?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE rsbsa_no = VALUES(rsbsa_no), search_text = VALUES(search_text),
                                   row_json = VALUES(row_json), uploaded_by = VALUES(uploaded_by)'
        : 'INSERT IGNORE INTO im_interventions
           (rsbsa_key, rsbsa_no, search_text, row_json, row_hash, source_file, uploaded_by)
           VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $new = $changed = $skipped = $seen = 0;
    $pdo->beginTransaction();
    try {
        while ($rows->valid()) {
            $row = $rows->current();
            $rows->next();

            $key = im_key($row[$col] ?? '');
            if ($key === '') {
                $skipped++;
                continue;
            }
            if (++$seen > IM_MAX_ROWS) {
                throw new RuntimeException('Too many rows (limit ' . number_format(IM_MAX_ROWS) . ').');
            }

            $assoc  = im_assoc($headers, $row);
            $json   = json_encode($assoc, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $search = mb_strtolower(implode(' ', $assoc));
            $no     = mb_substr((string) $row[$col], 0, 80);

            $params = $isRegistered
                ? [$key, $no, $search, $json, $userId]
                : [$key, $no, $search, $json, sha1($key . $json), $source, $userId];
            $stmt->execute($params);

            $count = $stmt->rowCount();       // 1 = inserted, 2 = updated (registered), 0 = duplicate
            if ($count === 1) {
                $new++;
            } elseif ($count === 2) {
                $changed++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $skippedNote = $skipped ? " {$skipped} row(s) without an RSBSA number were skipped." : '';
    return $isRegistered
        ? "Registered farmers saved: {$new} new, {$changed} updated." . $skippedNote
        : "Beneficiaries saved: {$new} new, " . ($seen - $new) . ' already existed.' . $skippedNote;
}
