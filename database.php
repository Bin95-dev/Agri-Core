<?php
// Database configuration
$db_host = 'localhost';
$db_name = 'fca';
$db_user = 'root';
$db_pass = '';

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Enable if using HTTPS
ini_set('session.use_strict_mode', 1);