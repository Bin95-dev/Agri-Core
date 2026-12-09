<?php
session_start();
require __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            background: linear-gradient(135deg, #f6f6f6ff);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        
        h1 {
            color: #333;
            margin-bottom: 1rem;
            font-size: 2.5rem;
        }
        
        .welcome-message {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 2rem;
        }
        
        .user-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 0.8rem 1.5rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .btn:hover {
            background: #5a6fd8;
        }
        
        .features {
            display: flex;
            justify-content: space-around;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .feature {
            flex: 1;
            min-width: 120px;
            margin: 0.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
        // Welcome message logic
        $currentHour = date('H');
        $greeting = '';
        
        if ($currentHour < 12) {
            $greeting = 'Good Morning';
        } elseif ($currentHour < 18) {
            $greeting = 'Good Afternoon';
        } else {
            $greeting = 'Good Evening';
        }
        
        // Check if user is logged in (simulated)
        $isLoggedIn = isset($_GET['login']) && $_GET['login'] === 'true';
        $username = $isLoggedIn ? (isset($_GET['user']) ? htmlspecialchars($_GET['user']) : 'User') : null;
        
        // Get current date and time
        $currentDateTime = date('l, F j, Y \a\t g:i A');
        ?>
        
        <h1><?php echo $greeting; ?>!</h1>
        
        <div class="welcome-message">
            <?php if ($username): ?>
                <p>Welcome back, <strong><?php echo $username; ?></strong>!</p>
                <div class="user-info">
                    <p>We're glad to see you again.</p>
                    <p>Current time: <?php echo $currentDateTime; ?></p>
                </div>
                <a href="?login=false" class="btn">Logout</a>
            <?php else: ?>
                <p>Welcome to Our Awesome Website!</p>
                <p>Discover amazing features and connect with others.</p>
                <div style="margin-top: 1.5rem;">
                    <a href="?login=true&user=JohnDoe" class="btn">Login as Demo User</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="features">
            <div class="feature">
                <h3>🚀 Fast</h3>
                <p>Lightning fast performance</p>
            </div>
            <div class="feature">
                <h3>🔒 Secure</h3>
                <p>Your data is safe with us</p>
            </div>
            <div class="feature">
                <h3>💡 Simple</h3>
                <p>Easy to use interface</p>
            </div>
        </div>
        
        <?php if (!$username): ?>
            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee;">
                <p>New here? <a href="#" style="color: #667eea;">Create an account</a></p>
            </div>
        <?php endif; ?>
    </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>