<?php
require '../../config/database.php';

$province = $_POST['province'] ?? '';

if (empty($province)) {
    echo '<option value="">Select Municipality</option>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT DISTINCT MUNICIPALITY_city
    FROM psgc
    WHERE Province = ?
    ORDER BY MUNICIPALITY_city
");
$stmt->execute([$province]);

echo '<option value="">Select Municipality</option>';
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<option value="' . htmlspecialchars($row['MUNICIPALITY_city']) . '">'
        . htmlspecialchars($row['MUNICIPALITY_city']) .
        '</option>';
}
