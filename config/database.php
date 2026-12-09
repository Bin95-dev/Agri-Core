<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = '127.0.0.1';  // or 'localhost'
$port = 8889;         // default MAMP MySQL port
$dbname = 'fca_db'; // your database name
$username = 'root';
$password = 'root';

// API Key
define('API_KEY', 'fca_secure_key_2026'); // Change this to a secure key

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "✅ Connected successfully!";
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}