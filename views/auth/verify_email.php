<?php
session_start();
require 'database.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Find user with this verification token
        $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE verification_token = ?");
        $stmt->execute([$token]);
        
        if ($stmt->rowCount() === 1) {
            $user = $stmt->fetch();
            
            // Mark email as verified
            $stmt = $pdo->prepare("UPDATE users SET verification_token = NULL, is_active = TRUE WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $_SESSION['register_success'] = "Your email has been verified successfully. You can now login.";
        } else {
            $_SESSION['error'] = "Invalid or expired verification token.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

header('Location: login.php');
exit;
?>