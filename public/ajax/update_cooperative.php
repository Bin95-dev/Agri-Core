<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../../config/database.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

// Get and sanitize inputs
$id = $_POST['id'] ?? null;
$name = trim($_POST['cooperative_name'] ?? '');
$regNumber = trim($_POST['registration_number'] ?? '');
$status = $_POST['status'] ?? '';

$validStatuses = ['active', 'inactive', 'suspended'];

// Validate required fields
if (!$id || !$name || !in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Please provide all required fields.']);
    exit;
}

try {
    // Update the cooperative
    $stmt = $pdo->prepare("UPDATE cooperatives SET 
        cooperative_name = :name,
        registration_number = :regNumber,
        status = :status
        WHERE id = :id
    ");

    $stmt->execute([
        ':name' => $name,
        ':regNumber' => $regNumber ?: null,
        ':status' => $status,
        ':id' => $id
    ]);

    // Return success and updated data
    echo json_encode([
        'success' => true,
        'id' => $id,
        'cooperative_name' => $name,
        'registration_number' => $regNumber,
        'status' => $status
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
