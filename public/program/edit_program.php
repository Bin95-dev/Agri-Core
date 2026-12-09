<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['id'], $_POST['program'])){
    $stmt = $pdo->prepare("UPDATE program SET program = :source WHERE id = :id");
    $stmt->execute([
        'program' => $_POST['program'],
        'id' => $_POST['id']
    ]);
}
header('Location: index.php');
exit;
