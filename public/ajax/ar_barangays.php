<?php
require '../../config/database.php';

$province = $_POST['province'] ?? '';
$municipality = $_POST['municipality'] ?? '';

if (!$province || !$municipality) {
    echo '<option value="">Select Barangay</option>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT DISTINCT BARANGAY 
    FROM psgc
    WHERE Province = ? AND MUNICIPALITY_city = ?
    ORDER BY BARANGAY
");
$stmt->execute([$province, $municipality]);
$barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<option value="">Select Barangay</option>';
foreach ($barangays as $b) {
    echo '<option value="' . htmlspecialchars($b['BARANGAY']) . '">' . htmlspecialchars($b['BARANGAY']) . '</option>';
}
