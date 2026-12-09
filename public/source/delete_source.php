<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_GET['id'])){
    $stmt = $pdo->prepare("DELETE FROM source_fund WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
}
header('Location: index.php');
exit;
