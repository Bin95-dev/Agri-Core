<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/im_lib.php';
im_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
if (!im_can_remark()) {
    http_response_code(403);
    exit('You are not allowed to write remarks.');
}
if (!im_csrf_valid((string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    exit('Invalid or expired form. Go back and try again.');
}

try {
    $key    = strtoupper((string) ($_POST['key'] ?? ''));
    $reason = (string) ($_POST['reason'] ?? '');
    $note   = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($_POST['note'] ?? ''))), 0, 500);

    if (!preg_match('/^[A-Z0-9]{4,60}$/', $key)) {
        throw new RuntimeException('Invalid RSBSA number.');
    }
    if ($reason !== '' && !array_key_exists($reason, IM_REMARK_REASONS)) {
        throw new RuntimeException('Unknown reason.');
    }

    $pdo   = im_db();
    $exist = $pdo->prepare('SELECT 1 FROM im_interventions WHERE rsbsa_key = ? LIMIT 1');
    $exist->execute([$key]);
    if (!$exist->fetchColumn()) {
        throw new RuntimeException('That RSBSA number is not in the beneficiary list.');
    }

    if ($reason === '' && $note === '') {
        $pdo->prepare('DELETE FROM im_remarks WHERE rsbsa_key = ?')->execute([$key]);
        im_flash('ok', 'Remark cleared.');
    } else {
        $pdo->prepare(
            'INSERT INTO im_remarks (rsbsa_key, reason, note, updated_by) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE reason = VALUES(reason), note = VALUES(note), updated_by = VALUES(updated_by)'
        )->execute([$key, $reason, $note, (int) $_SESSION['user_id']]);
        im_flash('ok', 'Remark saved.');
    }
} catch (RuntimeException $e) {
    im_flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('[intervention_remark] ' . $e->getMessage());
    im_flash('error', 'Could not save the remark.');
}

// Rebuild the return address from known fields only (no open redirect).
$back = http_build_query([
    'status' => 'orphan',
    'q'      => mb_substr(trim((string) ($_POST['q'] ?? '')), 0, 100),
    'page'   => max(1, (int) ($_POST['page'] ?? 1)),
]);
header('Location: intervention.php?' . $back);
exit;
