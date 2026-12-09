<?php
session_start();
require __DIR__ . '/../../config/database.php';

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

<table class="table table-striped">
    <tr><th>ID</th><td><?= $coop['id'] ?></td></tr>
    <tr><th>Name</th><td><?= htmlspecialchars($coop['cooperative_name']) ?></td></tr>
    <tr><th>Registration Number</th><td><?= htmlspecialchars($coop['registration_number']) ?></td></tr>
    <tr><th>Status</th><td><?= htmlspecialchars($coop['status']) ?></td></tr>
</table>
