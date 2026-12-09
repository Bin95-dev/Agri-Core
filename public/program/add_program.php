<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['program'])){
    $stmt = $pdo->prepare("INSERT INTO program (program) VALUES (:program)");
    $stmt->execute(['program' => $_POST['program']]);
}
header('Location: index.php');
exit;
