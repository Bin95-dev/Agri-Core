<?php
session_start();
require __DIR__ . '/../../config/database.php';

if(isset($_POST['id'], $_POST['indicator'])){
    $stmt = $pdo->prepare("UPDATE indicator SET indicator = :source WHERE id = :id");
    $stmt->execute([
        'source' => $_POST['indicator'],
        'id' => $_POST['id']
    ]);
}
header('Location: index.php');
exit;
