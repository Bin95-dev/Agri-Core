<?php
session_start();
require __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $commodity = trim($_POST['commodity']);
    $seed_type = trim($_POST['seed_type']);
    $stock_quantity = intval($_POST['stock_quantity']);

    try {
        if (empty($id)) {
            // Insert new record
            $stmt = $pdo->prepare("INSERT INTO seed_stocks (commodity, seed_type, stock_quantity) VALUES (?, ?, ?)");
            $stmt->execute([$commodity, $seed_type, $stock_quantity]);
            $_SESSION['message'] = "Seed added successfully!";
        } else {
            // Update existing record
            $stmt = $pdo->prepare("UPDATE seed_stocks SET commodity = ?, seed_type = ?, stock_quantity = ? WHERE id = ?");
            $stmt->execute([$commodity, $seed_type, $stock_quantity, $id]);
            $_SESSION['message'] = "Seed updated successfully!";
        }
        
        $_SESSION['message_type'] = 'success';
    } catch(PDOException $e) {
        $_SESSION['message'] = "Error saving seed: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
}

header('Location: stock_list.php');
exit;
?>