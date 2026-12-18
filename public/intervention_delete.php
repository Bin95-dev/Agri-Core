<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/im_lib.php';
im_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
if (!im_is_admin()) {
    http_response_code(403);
    exit('Only administrators can delete data.');
}
if (!im_csrf_valid((string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    exit('Invalid or expired form. Go back and try again.');
}

try {
    if (($_POST['confirm'] ?? '') !== 'DELETE') {
        throw new RuntimeException('Nothing deleted. Type DELETE in the box to confirm.');
    }
    $pdo    = im_db();
    $action = (string) ($_POST['action'] ?? '');

    $pdo->beginTransaction();
    try {
        switch ($action) {
            case 'source':
                $file = (string) ($_POST['source_file'] ?? '');
                if ($file === '') {
                    throw new RuntimeException('Choose a beneficiary file first.');
                }
                $stmt = $pdo->prepare('DELETE FROM im_interventions WHERE source_file = ?');
                $stmt->execute([$file]);
                $message = $stmt->rowCount() . ' beneficiary record(s) from "' . $file . '" deleted.';
                break;
            case 'interventions':
                $n = $pdo->exec('DELETE FROM im_interventions');
                $pdo->exec('DELETE FROM im_remarks');
                $message = "All beneficiary records ($n) and their remarks were deleted.";
                break;
            case 'registered':
                $n = $pdo->exec('DELETE FROM im_registered');
                $message = "All registered farmers ($n) were deleted.";
                break;
            default:
                throw new RuntimeException('Unknown delete action.');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    error_log('[intervention_delete] user ' . (int) $_SESSION['user_id'] . ': ' . $message);
    im_flash('ok', $message);
} catch (RuntimeException $e) {
    im_flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('[intervention_delete] ' . $e->getMessage());
    im_flash('error', 'Could not delete the data. Nothing was changed.');
}

header('Location: intervention.php');
exit;
