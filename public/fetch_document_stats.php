<?php
require __DIR__ . '/../config/database.php';

$month = $_GET['month'] ?? '';

$where = '';
$params = [];

if (!empty($month)) {
    $where = "WHERE DATE_FORMAT(created_at, '%Y-%m') = ?";
    $params[] = $month;
}

$sql = "
SELECT 
    SUM(status='pending') AS pending,
    SUM(status='in_review') AS in_review,
    SUM(status='approved') AS approved,
    SUM(status='rejected') AS rejected
FROM documents
$where
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode($data);
