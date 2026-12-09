<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['id'], $_POST['source_fund'])){
    $stmt = $pdo->prepare("UPDATE source_fund SET Source_of_fund = :source WHERE id = :id");
    $stmt->execute([
        'source' => $_POST['source_fund'],
        'id' => $_POST['id']
    ]);
}
header('Location: index.php');
exit;
