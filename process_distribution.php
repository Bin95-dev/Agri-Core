<?php
session_start();
require __DIR__ . '/config/database.php';

// Response array
$response = ['success'=>false];

try {
    // Only POST allowed
    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        throw new Exception("Invalid request method.");
    }

    // CSRF token check (optional for offline sync, skip if missing)
    $csrf = $_POST['csrf_token'] ?? '';
    if(!isset($_POST['offline_sync']) && (!$csrf || $csrf !== ($_SESSION['csrf_token'] ?? ''))){
        throw new Exception("Invalid CSRF token.");
    }

    // Required fields
    $farmer_id = filter_input(INPUT_POST, 'farmer_id', FILTER_VALIDATE_INT);
    $rsbsa_no = htmlspecialchars(trim($_POST['rsbsa_no'] ?? ''));
    $seed_type = htmlspecialchars(trim($_POST['seed_type'] ?? ''));
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $distribution_date = $_POST['distribution_date'] ?? date('Y-m-d');
    $commodity = htmlspecialchars($_POST['commodity'] ?? 'Rice');
    $remarks = htmlspecialchars($_POST['remarks'] ?? '');

    if(!$farmer_id || !$rsbsa_no || !$seed_type || !$quantity){
        throw new Exception("Missing required fields.");
    }

    // Check stock
    $stmt = $pdo->prepare("SELECT stock_quantity FROM seed_stocks WHERE seed_type=?");
    $stmt->execute([$seed_type]);
    $stock = $stmt->fetchColumn();

    if($stock === false) throw new Exception("Seed type not found.");
    if($quantity > $stock) throw new Exception("Not enough stock. Available: $stock");

    // Insert distribution record
    $stmt = $pdo->prepare("INSERT INTO distributions (farmer_id, rsbsa_no, seed_type, quantity, distribution_date, commodity, remarks, created_at) 
                           VALUES (?,?,?,?,?,?,?,NOW())");
    $stmt->execute([$farmer_id,$rsbsa_no,$seed_type,$quantity,$distribution_date,$commodity,$remarks]);

    // Update stock
    $stmt = $pdo->prepare("UPDATE seed_stocks SET stock_quantity = stock_quantity - ? WHERE seed_type=?");
    $stmt->execute([$quantity, $seed_type]);

    $response['success'] = true;
    $response['message'] = "Distribution saved successfully.";

} catch(Exception $e){
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
