<?php
// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1); // Disable in production

// Load configurations in correct order
require __DIR__ . '/session.php';
require __DIR__ . '/database.php';

// Initialize database connection
$db = new Database();
$pdo = $db->getConnection();