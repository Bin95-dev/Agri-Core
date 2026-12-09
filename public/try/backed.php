<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "agriculture_db"; // Change this

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$recipient = $_POST['recipient'];
$purpose = $_POST['purpose'];
$distributed_by = $_POST['distributed_by'];
$date = $_POST['date'];
$items = $_POST['item'];
$quantities = $_POST['quantity'];

$conn->begin_transaction();

try {
    // Insert distribution
    $stmt = $conn->prepare("INSERT INTO distributions (recipient, purpose, distributed_by, date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $recipient, $purpose, $distributed_by, $date);
    $stmt->execute();
    $distribution_id = $stmt->insert_id;

    // Insert items
    $stmtItem = $conn->prepare("INSERT INTO distribution_items (distribution_id, item, quantity) VALUES (?, ?, ?)");
    for ($i = 0; $i < count($items); $i++) {
        $item = $items[$i];
        $quantity = $quantities[$i];
        $stmtItem->bind_param("isi", $distribution_id, $item, $quantity);
        $stmtItem->execute();
    }

    $conn->commit();
    echo "Distribution submitted successfully!";
} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . $e->getMessage();
}

$conn->close();
?>
