<?php
// ==============================
// 🔧 CONFIGURATION
// ==============================
require_once __DIR__ . '/config/database.php';

// Your API key (make sure same in database.php if defined there)
if (!defined('API_KEY')) {
    define('API_KEY', 'fca_secure_key_2026');
}

// ==============================
// 🌐 HEADERS
// ==============================
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, X-API-KEY");

// ==============================
// ⚠️ ERROR HANDLING
// ==============================
error_reporting(E_ALL);
ini_set('display_errors', 0); // change to 1 for debugging

// ==============================
// 📤 RESPONSE FUNCTION
// ==============================
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// ==============================
// 🔐 API KEY VALIDATION (ROBUST)
// ==============================

// Normalize headers
$headers = function_exists('getallheaders') 
    ? array_change_key_case(getallheaders(), CASE_LOWER) 
    : [];

// Get API key from multiple sources
$apiKey = $headers['x-api-key'] 
    ?? $_SERVER['HTTP_X_API_KEY'] 
    ?? $_GET['key'] 
    ?? $_GET['api_key'] 
    ?? null;

// Validate API key
if (!$apiKey) {
    sendResponse(["error" => "API key missing"], 401);
}

if ($apiKey !== API_KEY) {
    sendResponse(["error" => "Unauthorized"], 401);
}

// ==============================
// 🗄️ DATABASE CHECK
// ==============================
if (!isset($pdo) || !$pdo) {
    sendResponse(["error" => "Database connection failed"], 500);
}

// ==============================
// 📊 MAIN API LOGIC
// ==============================
try {

    // ==============================
    // 🌾 Farmers grouped by province
    // ==============================
    $stmt = $pdo->prepare("
        SELECT farmer_address_prv, COUNT(*) as total_farmers 
        FROM rsbsa_list 
        GROUP BY farmer_address_prv
    ");
    $stmt->execute();
    $farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==============================
    // 👥 Users grouped by role
    // ==============================
    $userStmt = $pdo->prepare("
        SELECT role, COUNT(*) as total_users 
        FROM users 
        GROUP BY role
    ");
    $userStmt->execute();
    $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);

    // ==============================
    // 📊 Program Distribution (TOTAL QUANTITY)
    // ==============================
    $progStmt = $pdo->prepare("
        SELECT 
            IFNULL(Program,'Unknown') AS Program,
            SUM(Quantity) as total_quantity
        FROM acknowledgement
        GROUP BY Program
    ");
    $progStmt->execute();
    $programs = $progStmt->fetchAll(PDO::FETCH_ASSOC);

    // ==============================
    // 💰 Program per Fund Source (COUNT)
    // ==============================
    $pfStmt = $pdo->prepare("
        SELECT 
            IFNULL(Fund_Source,'Unknown') AS Fund_Source,
            IFNULL(Program,'Unknown') AS Program,
            COUNT(*) AS total_transactions
        FROM acknowledgement
        GROUP BY Fund_Source, Program
    ");
    $pfStmt->execute();
    $programFunds = $pfStmt->fetchAll(PDO::FETCH_ASSOC);

    // ==============================
    // 💰 Fund Source Distribution (SUM of Quantity) ✅ NEW
    // ==============================
    $fsStmt = $pdo->prepare("
        SELECT 
            IFNULL(Fund_Source,'(blank)') AS Fund_Source,
            SUM(Quantity) AS total_quantity
        FROM acknowledgement
        GROUP BY Fund_Source
        ORDER BY total_quantity DESC
    ");
    $fsStmt->execute();
    $fundSources = $fsStmt->fetchAll(PDO::FETCH_ASSOC);

    // ==============================
    // 🔄 Transform to Power BI format
    // ==============================
    $output = [];

    // 🌾 Farmers
    foreach ($farmers as $f) {
        $output[] = [
            "type" => "farmer",
            "category" => $f['farmer_address_prv'] ?? 'Unknown',
            "value" => (int)$f['total_farmers']
        ];
    }

    // 👥 Users
    foreach ($users as $u) {
        $output[] = [
            "type" => "user",
            "category" => $u['role'] ?? 'Unknown',
            "value" => (int)$u['total_users']
        ];
    }

    // 📊 Programs
    foreach ($programs as $p) {
        $output[] = [
            "type" => "program",
            "category" => $p['Program'] ?? 'Unknown',
            "value" => (int)$p['total_quantity']
        ];
    }

    // 💰 Program per Fund Source (COUNT)
    foreach ($programFunds as $pf) {
        $output[] = [
            "type" => "program_fund_count",
            "fund_source" => $pf['Fund_Source'],
            "category" => $pf['Program'],
            "value" => (int)$pf['total_transactions']
        ];
    }

    // 💰 Fund Source Distribution (SUM) ✅ NEW
    foreach ($fundSources as $fs) {
        $output[] = [
            "type" => "fund_source",
            "category" => $fs['Fund_Source'],
            "value" => (int)$fs['total_quantity']
        ];
    }

    // ==============================
    // 📤 FINAL RESPONSE
    // ==============================
    sendResponse($output);

} catch (PDOException $e) {
    sendResponse([
        "error" => "Query failed",
        "message" => $e->getMessage()
    ], 500);
}