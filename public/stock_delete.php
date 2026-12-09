<?php
session_start();
require __DIR__ . '/../config/database.php';



if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM seeds WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] = "Seed deleted successfully!";
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = "Seed not found or already deleted.";
            $_SESSION['message_type'] = 'error';
        }
    } catch(PDOException $e) {
        $_SESSION['message'] = "Error deleting seed: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
} else {
    $_SESSION['message'] = "No seed ID provided.";
    $_SESSION['message_type'] = 'error';
}

header('Location: stock_list.php');
exit;
?>