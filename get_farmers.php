<?php
session_start();
header('Content-Type: application/json');

require __DIR__ . '/config/database.php';

try {
    // Fetch all farmers under agency MAFAR
    $stmt = $pdo->query("SELECT id, rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun 
                         FROM rsbsa_list WHERE agency='MAFAR' ORDER BY last_name, first_name");
    $farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true, 'farmers'=>$farmers]);

} catch (Exception $e) {
    echo json_encode(['success'=>false, 'error'=>'Database error: '.$e->getMessage()]);
}
