<?php
session_start();
include '../config.php';

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token";
    header("Location: distribution.php");
    exit();
}

// Validate required fields
$required = ['farmer_id', 'rsbsa_no', 'seed_type', 'quantity', 'distribution_date'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        $_SESSION['error'] = "Please fill all required fields";
        header("Location: distribution.php?farmer_id=" . $_POST['farmer_id']);
        exit();
    }
}

try {
    // Validate and sanitize input
    $farmer_id = (int)$_POST['farmer_id'];
    $rsbsa_no = $conn->real_escape_string($_POST['rsbsa_no']);
    $seed_type = $conn->real_escape_string($_POST['seed_type']);
    $quantity = (float)$_POST['quantity'];
    $commodity = $conn->real_escape_string($_POST['commodity']);
    $distribution_date = $conn->real_escape_string($_POST['distribution_date']);
    $remarks = $conn->real_escape_string($_POST['remarks'] ?? '');

    // Check stock availability
    $stmt = $conn->prepare("SELECT stock_quantity FROM seed_stocks WHERE seed_type = ? FOR UPDATE");
    $stmt->bind_param("s", $seed_type);
    $stmt->execute();
    $stock = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$stock || $stock['stock_quantity'] < $quantity) {
        $_SESSION['error'] = "Insufficient stock available";
        header("Location: distribution.php?farmer_id=" . $farmer_id);
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    // Record distribution
    $stmt = $conn->prepare("INSERT INTO seed_distribution 
                           (farmer_id, rsbsa_no, quantity, seed_type, Commodity, distribution_date, remarks) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $farmer_id, $rsbsa_no, $quantity, $seed_type, $commodity, $distribution_date, $remarks);
    $stmt->execute();
    $stmt->close();

    // Update stock
    $new_stock = $stock['stock_quantity'] - $quantity;
    $stmt = $conn->prepare("UPDATE seed_stocks SET stock_quantity = ? WHERE seed_type = ?");
    $stmt->bind_param("is", $new_stock, $seed_type);
    $stmt->execute();
    $stmt->close();

    // Commit transaction
    $conn->commit();

    // Set success message
    $_SESSION['distribution_success'] = "Successfully distributed $quantity bags of $seed_type to RSBSA #$rsbsa_no";
    header("Location: distribution.php");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Error processing distribution: " . $e->getMessage();
    header("Location: distribution.php?farmer_id=" . $_POST['farmer_id']);
    exit();
}
?>