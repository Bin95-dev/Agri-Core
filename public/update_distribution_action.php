<?php
session_start();
require __DIR__ . '/../config/database.php';

header("Content-Type: application/json");

$id = $_POST['id'] ?? null;
$quantity = $_POST['quantity'] ?? null;
$seed_type = $_POST['seed_type'] ?? null;
$remarks = $_POST['remarks'] ?? null;
$distribution_date = $_POST['distribution_date'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Missing ID']);
    exit;
}

$stmt = $pdo->prepare("UPDATE distributions SET quantity=?, seed_type=?, remarks=?, distribution_date=? WHERE id=?");
$success = $stmt->execute([$quantity, $seed_type, $remarks, $distribution_date, $id]);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Distribution updated successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update record.']);
}
