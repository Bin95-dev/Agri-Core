<?php
session_start();
require __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        
        if ($user = $stmt->fetch()) {
            if (password_verify($password, $user['password_hash'])) {
                if ($user['is_active']) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['role'] = $user['role'];

                    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                        ->execute([$user['id']]);
                    
                    header('Location: dashboard');
                    exit;
                } else {
                    $error = "Account is inactive. Please contact your system administrator";
                    
                }
                
            } else {
                $error = "Invalid credentials";
            }
        } else {
            $error = "Invalid credentials";
        }
    } catch (PDOException $e) {
        $error = "Database error";
        error_log("Login error: " . $e->getMessage());
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agriculture Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* 🌾 Agricultural gradient background */
        body {
            background: linear-gradient(135deg, #4E944F 0%, #83BD75 40%, #F2C94C 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            font-family: 'Poppins', sans-serif;
            overflow: hidden;
            position: relative;
        }

        /* 🌾 Animated sunlight overlay */
        body::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.15) 1px, transparent 1px);
            background-size: 60px 60px;
            animation: moveBg 12s linear infinite;
        }
        @keyframes moveBg {
            from { background-position: 0 0; }
            to { background-position: 60px 60px; }
        }

        /* 🌱 Logo styling */
        .sidebar-header {
            text-align: center;
            margin-bottom: 25px;
            z-index: 2;
        }
        .sidebar-logo {
            max-width: 200px;
            filter: drop-shadow(0 3px 6px rgba(0,0,0,0.2));
        }

        /* 🪴 Glass-style card */
        .card {
            border: none;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        .card-title {
            font-weight: 600;
            color: #3B5F3C;
        }

        /* 🍂 Inputs */
        .form-control:focus {
            border-color: #6BBF59;
            box-shadow: 0 0 0 0.2rem rgba(107, 191, 89, 0.25);
        }

        /* 🌻 Button design */
        .btn-success {
            background-color: #6BBF59;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-success:hover {
            background-color: #4E944F;
            transform: translateY(-1px);
        }

        /* 👁️ Password toggle styles */
        .password-input-group {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 5px;
            z-index: 3;
        }
        .password-toggle:hover {
            color: #4E944F;
        }
        .form-control.password-field {
            padding-right: 45px;
        }

        /* 📱 Responsive layout */
        @media (max-width: 576px) {
            .sidebar-logo {
                max-width: 90px;
            }
        }
    </style>
</head>
<body>
    <!-- 🌿 Logo -->
    <div class="sidebar-header">
        <img src="/fca/assets/images/login-logo.png" alt="logo" class="sidebar-logo">
    </div>

    <!-- 🌻 Login Card -->
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card p-4">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Login</h2>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username or Email</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-input-group">
                                    <input type="password" class="form-control password-field" id="password" name="password" required>
                                    <button type="button" class="password-toggle" id="passwordToggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">Login</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password visibility toggle
        document.addEventListener('DOMContentLoaded', function() {
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordField = document.getElementById('password');
            const passwordIcon = passwordToggle.querySelector('i');
            
            passwordToggle.addEventListener('click', function() {
                // Toggle password field type
                const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordField.setAttribute('type', type);
                
                // Toggle eye icon
                if (type === 'text') {
                    passwordIcon.classList.remove('fa-eye');
                    passwordIcon.classList.add('fa-eye-slash');
                } else {
                    passwordIcon.classList.remove('fa-eye-slash');
                    passwordIcon.classList.add('fa-eye');
                }
            });
        });
    </script>
</body>
</html>