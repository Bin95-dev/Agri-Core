<?php
session_start();
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Debug: Log incoming data
error_log("Review submission: " . print_r($_POST, true));

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Check admin role
if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

// Validate document_id
if (empty($_POST['document_id'])) {
    error_log("Missing document_id in: " . print_r($_POST, true));
    echo json_encode(['success' => false, 'message' => 'Missing document ID']);
    exit;
}

// Validate status
$allowedStatuses = ['approved', 'rejected'];
if (empty($_POST['status']) || !in_array($_POST['status'], $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE documents 
                          SET status = ?, 
                              reviewed_at = NOW(), 
                              reviewed_by = ?, 
                              	review_notes = ? 
                          WHERE id = ?");
    
    $success = $stmt->execute([
        $_POST['status'],
        $_SESSION['user_id'],
        $_POST['review_notes'] ?? '',
        (int)$_POST['document_id']
    ]);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Document updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}