<?php
session_start();
require __DIR__ . '/../config/database.php';

// 🧱 Only logged-in users can access
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Unauthorized access');
}

// Define user role
$userRole = $_SESSION['role'] ?? 'user';
$action = $_GET['action'] ?? '';

// 🛡 Restrict sensitive actions to admin only
if (in_array($action, ['add', 'update', 'delete', 'get']) && $userRole !== 'admin') {
    http_response_code(403);
    exit('Admins only. Your role: ' . $userRole);
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    switch ($action) {

        // 📋 LIST USERS
        case 'list':
            $stmt = $pdo->query("SELECT id, first_name, last_name, username, email, role, is_active, registered_at FROM users ORDER BY id DESC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($users as $user) {
                $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
                $statusBadge = $user['is_active']
                    ? "<span class='badge bg-success'>Active</span>"
                    : "<span class='badge bg-secondary'>Inactive</span>";

                // Prevent self-deletion
                $deleteDisabled = ($user['id'] == $_SESSION['user_id']) ? 'disabled' : '';
                $deleteTitle = ($user['id'] == $_SESSION['user_id']) ? 'title="Cannot delete your own account"' : '';

                echo "
                <tr>
                    <td>{$user['id']}</td>
                    <td>{$fullName}</td>
                    <td>{$user['username']}</td>
                    <td>{$user['email']}</td>
                    <td><span class='badge bg-info text-dark text-uppercase'>{$user['role']}</span></td>
                    <td>{$statusBadge}</td>
                    <td>{$user['registered_at']}</td>
                    <td>
                        <button class='btn btn-sm btn-outline-primary' onclick='editUser({$user['id']})'>Edit</button>
                        <button class='btn btn-sm btn-outline-danger' {$deleteDisabled} {$deleteTitle} onclick='deleteUser({$user['id']})'>Delete</button>
                    </td>
                </tr>";
            }
            break;

        // ➕ ADD USER
        case 'add':
            $data = $_POST;

            // Input validation
            $required = ['username', 'email', 'password', 'first_name', 'last_name', 'role'];
            foreach ($required as $field) {
                if (empty(trim($data[$field] ?? ''))) {
                    http_response_code(400);
                    exit("Field '$field' is required.");
                }
            }

            // Email validation
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                exit('Invalid email format.');
            }

            // Password strength
            if (strlen($data['password']) < 6) {
                http_response_code(400);
                exit('Password must be at least 6 characters long.');
            }

            // Validate unique username/email
            $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $check->execute([$data['username'], $data['email']]);
            if ($check->fetchColumn() > 0) {
                http_response_code(400);
                exit('Username or email already exists.');
            }

            $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, role, is_active, registered_at)
                                   VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->execute([
                $data['username'],
                $data['email'],
                $passwordHash,
                $data['first_name'],
                $data['last_name'],
                $data['role']
            ]);
            echo "success";
            break;

        // ✏️ GET USER (for edit modal)
        case 'get':
            if (!isset($_GET['id']) || empty($_GET['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'User ID is required']);
                exit;
            }

            $id = intval($_GET['id']);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid user ID']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT id, username, email, first_name, last_name, role, is_active FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                exit;
            }
            
            echo json_encode($user);
            break;

        // 🔄 UPDATE USER
        case 'update':
            $data = $_POST;
            $id = intval($data['id']);

            // Input validation
            $required = ['username', 'email', 'first_name', 'last_name', 'role'];
            foreach ($required as $field) {
                if (empty(trim($data[$field] ?? ''))) {
                    http_response_code(400);
                    exit("Field '$field' is required.");
                }
            }

            // Email validation
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                exit('Invalid email format.');
            }

            // Check for duplicate username/email (excluding current user)
            $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $check->execute([$data['username'], $data['email'], $id]);
            if ($check->fetchColumn() > 0) {
                http_response_code(400);
                exit('Username or email already exists.');
            }

            $stmt = $pdo->prepare("UPDATE users 
                                   SET username = ?, email = ?, first_name = ?, last_name = ?, role = ?, is_active = ? 
                                   WHERE id = ?");
            $stmt->execute([
                $data['username'],
                $data['email'],
                $data['first_name'],
                $data['last_name'],
                $data['role'],
                $data['is_active'] ?? 1,
                $id
            ]);
            echo "success";
            break;

        // ❌ DELETE USER
        case 'delete':
            $id = intval($_POST['id']);
            
            // Prevent self-deletion
            if ($id == $_SESSION['user_id']) {
                http_response_code(400);
                exit('You cannot delete your own account.');
            }

            // Check if user exists
            $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ?");
            $check->execute([$id]);
            if ($check->fetchColumn() == 0) {
                http_response_code(404);
                exit('User not found.');
            }

            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            echo "success";
            break;

        default:
            http_response_code(400);
            echo "Invalid action";
            break;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo 'Database error occurred.';
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    http_response_code(500);
    echo 'An error occurred.';
}