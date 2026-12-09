<?php
require __DIR__ . '/../../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    echo '<div class="alert alert-danger">Invalid cooperative ID.</div>';
    exit;
}

// Fetch cooperative
$stmt = $pdo->prepare("SELECT * FROM cooperatives WHERE id = ?");
$stmt->execute([$id]);
$coop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$coop) {
    echo '<div class="alert alert-danger">Cooperative not found.</div>';
    exit;
}
?>

<form id="editCoopForm">
    <input type="hidden" name="id" value="<?= $coop['id'] ?>">
    
    <div class="mb-3">
        <label class="form-label">Cooperative Name</label>
        <input type="text" name="cooperative_name" class="form-control" value="<?= htmlspecialchars($coop['cooperative_name']) ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Registration Number</label>
        <input type="text" name="registration_number" class="form-control" value="<?= htmlspecialchars($coop['registration_number']) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select" required>
            <option value="active" <?= $coop['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $coop['status']==='inactive'?'selected':'' ?>>Inactive</option>
            <option value="suspended" <?= $coop['status']==='suspended'?'selected':'' ?>>Suspended</option>
        </select>
    </div>
</form>
