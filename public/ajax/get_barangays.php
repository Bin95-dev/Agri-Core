<?php
require '../../config/database.php';

$province = $_POST['province'] ?? '';
$municipality = $_POST['municipality'] ?? '';

if (empty($province) || empty($municipality)) {
    echo '<option value="">Select Barangay</option>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT BARANGAY
    FROM psgc
    WHERE Province = ?
      AND MUNICIPALITY_city = ?
    ORDER BY BARANGAY
");
$stmt->execute([$province, $municipality]);

echo '<option value="">Select Barangay</option>';
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<option value="' . htmlspecialchars($row['BARANGAY']) . '">'
        . htmlspecialchars($row['BARANGAY']) .
        '</option>';
}
