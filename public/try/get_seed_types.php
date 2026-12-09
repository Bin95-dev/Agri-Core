<?php
include '../config.php';

header('Content-Type: application/json');

if(isset($_GET['commodity'])) {
    $commodity = $conn->real_escape_string($_GET['commodity']);
    $sql = "SELECT seed_type, stock_quantity FROM seed_stocks WHERE commodity = '$commodity'";
    $result = $conn->query($sql);
    
    $seedTypes = [];
    while($row = $result->fetch_assoc()) {
        $seedTypes[] = $row;
    }
    
    echo json_encode($seedTypes);
}
?>