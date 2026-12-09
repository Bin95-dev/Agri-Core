<?php
session_start();
require __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    $province = $_POST['Province'] ?? '';
    $municipality = $_POST['MUNICIPALITY_city'] ?? '';
    $barangay = $_POST['BARANGAY'] ?? '';

    if (empty($province) || empty($municipality) || empty($barangay)) {
        throw new Exception('All fields are required');
    }

    if ($id) {
        // Update existing record
        $stmt = $pdo->prepare("UPDATE psgc SET Province=?, MUNICIPALITY_city=?, BARANGAY=? WHERE id=?");
        $stmt->execute([$province, $municipality, $barangay, $id]);
        echo json_encode(['success'=>true, 'message'=>'Record updated successfully']);
    } else {
        // Insert new record
        $stmt = $pdo->prepare("INSERT INTO psgc (Province, MUNICIPALITY_city, BARANGAY) VALUES (?, ?, ?)");
        $stmt->execute([$province, $municipality, $barangay]);
        echo json_encode(['success'=>true, 'message'=>'Record added successfully']);
    }

} catch (Exception $e) {
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
