<?php
session_start();
require __DIR__ . '/../config/database.php'; // $pdo
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    // CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        throw new Exception('Invalid CSRF token.');
    }

    $farmer_id = intval($_POST['farmer_id'] ?? 0);
    $rsbsa_no = trim($_POST['rsbsa_no'] ?? '');
    $seed_type = trim($_POST['seed_type'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $distribution_date = trim($_POST['distribution_date'] ?? '');
    $commodity = trim($_POST['commodity'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if (!$farmer_id || !$seed_type || !$quantity || !$distribution_date) {
        throw new Exception('Please fill all required fields.');
    }

    // Check stock
    $stmt = $pdo->prepare("SELECT stock_quantity FROM seed_stocks WHERE seed_type = ?");
    $stmt->execute([$seed_type]);
    $stock = $stmt->fetchColumn();

    if ($stock === false) {
        throw new Exception('Seed type not found.');
    }
    if ($quantity > $stock) {
        throw new Exception("Insufficient stock. Available: $stock");
    }

    // Insert distribution
    $stmt = $pdo->prepare("
        INSERT INTO distributions 
        (farmer_id, rsbsa_no, seed_type, quantity, distribution_date, commodity, remarks, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$farmer_id, $rsbsa_no, $seed_type, $quantity, $distribution_date, $commodity, $remarks]);

    // Update stock
    $stmt = $pdo->prepare("UPDATE seed_stocks SET stock_quantity = stock_quantity - ? WHERE seed_type = ?");
    $stmt->execute([$quantity, $seed_type]);

    // Return updated stock
    $stmt = $pdo->query("SELECT seed_type, stock_quantity FROM seed_stocks");
    $updatedStock = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $updatedStock[$row['seed_type']] = $row['stock_quantity'];
    }

    echo json_encode([
        'success' => true,
        'message' => "Distribution for RSBSA No. $rsbsa_no recorded successfully.",
        'stock' => $updatedStock
    ]);
    exit;

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
