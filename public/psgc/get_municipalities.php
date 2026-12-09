<?php
require '../../config/database.php';

$province = $_GET['prov'] ?? '';

$stmt = $pdo->prepare("
    SELECT DISTINCT MUNICIPALITY_city 
    FROM psgc
    WHERE Province = ?
    ORDER BY MUNICIPALITY_city
");
$stmt->execute([$province]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
