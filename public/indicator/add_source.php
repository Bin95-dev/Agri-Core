<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['indicator'])){
    $stmt = $pdo->prepare("INSERT INTO indicator (indicator) VALUES (:source)");
    $stmt->execute(['source' => $_POST['indicator']]);
}
header('Location: index.php');
exit;
