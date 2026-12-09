<?php
// Turn off error display, but keep error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
require __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Validate required fields
        if (empty($_POST['program']) || empty($_POST['Item']) || !isset($_FILES['Picture'])) {
            throw new Exception("Missing required fields");
        }

        // Handle file upload
        $picture = $_FILES['Picture'];
        $picture_path = '';
        if ($picture['error'] == 0) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $picture_path = $target_dir . time() . '_' . basename($picture["name"]);
            if (!move_uploaded_file($picture["tmp_name"], $picture_path)) {
                throw new Exception("Failed to upload file");
            }
        }

        // Get user from session
        $user = isset($_SESSION['username']) ? $_SESSION['username'] : '';
        if (empty($user)) {
            throw new Exception("User session not found");
        }

        // Insert each item
        foreach ($_POST['Item'] as $key => $item) {
            $stmt = $conn->prepare("INSERT INTO acknowledgement (
                program, Item, Quantity, Indicator, Purpose, Fund_Source, Location,
                Name, Contact, Date, Designation, name_of_office_Organization,
                Address, Picture, user
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if (!$stmt) {
                throw new Exception("Database prepare failed: " . $conn->error);
            }

            $stmt->bind_param("ssissssssssssss", 
                $_POST['program'],
                $item,
                $_POST['Quantity'][$key],
                $_POST['Indicator'][$key],
                $_POST['Purpose'],
                $_POST['Fund_Source'],
                $_POST['Location'],
                $_POST['Name'],
                $_POST['Contact'],
                $_POST['Date'],
                $_POST['Designation'],
                $_POST['name_of_office_Organization'],
                $_POST['Address'],
                $picture_path,
                $user
            );

            if (!$stmt->execute()) {
                throw new Exception("Database error: " . $stmt->error);
            }
            $stmt->close();
        }

        echo json_encode(['success' => true, 'message' => 'Data saved successfully']);
        exit;
    }
} catch (Exception $e) {
    error_log("Error in ar_save.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

$conn->close();
?>