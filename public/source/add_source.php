<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['source_fund'])){
    $stmt = $pdo->prepare("INSERT INTO source_fund (Source_of_fund) VALUES (:source)");
    $stmt->execute(['source' => $_POST['source_fund']]);
}
header('Location: index.php');
exit;
