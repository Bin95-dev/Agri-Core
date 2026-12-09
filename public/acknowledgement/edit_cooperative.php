
<?php
session_start();
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/admin_auth.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Missing ID');
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM cooperatives WHERE id = ?");
$stmt->execute([$id]);
$coop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$coop) {
    exit('Cooperative not found.');
}
?>

<input type="hidden" name="id" value="<?= $coop['id'] ?>">
<div class="mb-3">
    <label class="form-label">Cooperative Name</label>
    <input type="text" name="cooperative_name" class="form-control" value="<?= htmlspecialchars($coop['cooperative_name']) ?>">
</div>
<div class="mb-3">
    <label class="form-label">Registration Number</label>
    <input type="text" name="municipality" class="form-control" value="<?= htmlspecialchars($coop['registration_number']) ?>">
</div>
<div class="mb-3">
    <label class="form-label">Status</label>
    <select name="status" class="form-control">
        <option <?= $coop['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
        <option <?= $coop['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
</div>
