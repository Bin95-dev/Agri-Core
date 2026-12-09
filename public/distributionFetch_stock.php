<?php
session_start();
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');

try {
    $stmt = $pdo->query("SELECT seed_type, stock_quantity, commodity FROM seed_stocks");
    $stockData = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stockData[] = [
            'seed_type' => $row['seed_type'],
            'stock_quantity' => (int)$row['stock_quantity'],
            'commodity' => $row['commodity']
        ];
    }
    echo json_encode($stockData);
} catch (Exception $e) {
    echo json_encode([]);
}
