<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
require __DIR__ . '/../config/database.php'; // $pdo

header('Content-Type: application/json');

try {

    /* =======================
       REQUEST METHOD CHECK
    ======================== */
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    /* =======================
       REQUIRED FIELDS
    ======================== */
    $requiredSingle = [
        'Program',
        'Purpose',
        'Fund_Source',
        'Location',
        'province',
        'municipality',
        'barangay',
        'Name',
        'Contact',
        'Date',
        'Designation',
        'name_of_office_Organization',
        'user'
    ];

    foreach ($requiredSingle as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("$field is required");
        }
    }

    $requiredArrays = ['Item', 'Quantity', 'Indicator'];
    foreach ($requiredArrays as $arr) {
        if (empty($_POST[$arr]) || !is_array($_POST[$arr])) {
            throw new Exception("$arr is required and must be an array");
        }
    }

    if (
        count($_POST['Item']) !== count($_POST['Quantity']) ||
        count($_POST['Item']) !== count($_POST['Indicator'])
    ) {
        throw new Exception("Item, Quantity, and Indicator counts must match");
    }

    /* =======================
       ASSIGN VARIABLES
    ======================== */
    $program      = $_POST['Program'];
    $purpose      = $_POST['Purpose'];
    $fund_source  = $_POST['Fund_Source'];
    $location     = $_POST['Location'];
    $province     = $_POST['province'];
    $municipality = $_POST['municipality'];
    $barangay     = $_POST['barangay'];
    $name         = $_POST['Name'];
    $contact      = $_POST['Contact'];
    $date         = $_POST['Date'];
    $designation  = $_POST['Designation'];
    $office       = $_POST['name_of_office_Organization'];
    $remarks      = $_POST['Remarks'] ?? null;
    $user         = $_POST['user'];

    /* =======================
       FILE UPLOAD
    ======================== */
    $picture_path = 'uploads/default.png';

    if (!empty($_FILES['Picture']['name'])) {
        $target_dir = __DIR__ . "/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $filename = time() . '_' . basename($_FILES['Picture']['name']);
        $target_file = $target_dir . $filename;

        if (!move_uploaded_file($_FILES['Picture']['tmp_name'], $target_file)) {
            throw new Exception("Failed to upload picture");
        }

        $picture_path = "uploads/" . $filename;
    }

    /* =======================
       DATABASE INSERT
    ======================== */
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO acknowledgement (
            Program, Item, Quantity, Indicator,
            Purpose, Fund_Source, Location,
            province, municipality, barangay,
            Name, Contact, Date, Designation,
            name_of_office_Organization,
            Remarks, Picture, user
        ) VALUES (
            :program, :item, :quantity, :indicator,
            :purpose, :fund_source, :location,
            :province, :municipality, :barangay,
            :name, :contact, :date, :designation,
            :office, :remarks, :picture, :user
        )
    ");

    foreach ($_POST['Item'] as $key => $item) {
        $stmt->execute([
            ':program'      => $program,
            ':item'         => $item,
            ':quantity'     => $_POST['Quantity'][$key],
            ':indicator'    => $_POST['Indicator'][$key],
            ':purpose'      => $purpose,
            ':fund_source'  => $fund_source,
            ':location'     => $location,
            ':province'     => $province,
            ':municipality' => $municipality,
            ':barangay'     => $barangay,
            ':name'         => $name,
            ':contact'      => $contact,
            ':date'         => $date,
            ':designation'  => $designation,
            ':office'       => $office,
            ':remarks'      => $remarks,
            ':picture'      => $picture_path,
            ':user'         => $user
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Acknowledgement saved successfully'
    ]);
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("AR SAVE ERROR: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}
