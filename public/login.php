<?php
session_start();
require __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$username = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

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
    <title>Sign in · Agriculture</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #16a34a;
            --primary-hover: #15803d;
            --primary-ring: rgba(22, 163, 74, .18);
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --danger-text: #b91c1c;
            --panel-from: #052e16;
            --panel-to: #14532d;
            --radius: 12px;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #020617;
                --surface: #0f172a;
                --border: #1e293b;
                --text: #f1f5f9;
                --muted: #94a3b8;
                --primary: #22c55e;
                --primary-hover: #4ade80;
                --primary-ring: rgba(34, 197, 94, .25);
                --danger-bg: rgba(127, 29, 29, .25);
                --danger-border: rgba(248, 113, 113, .35);
                --danger-text: #fca5a5;
                --panel-from: #020617;
                --panel-to: #052e16;
            }
        }

        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }

        .auth-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
        }

        /* ---------- Brand panel ---------- */
        .brand-panel {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 48px;
            color: #fff;
            background: linear-gradient(160deg, var(--panel-from), var(--panel-to));
        }
        .brand-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
            background-size: 40px 40px;
            mask-image: radial-gradient(ellipse at 30% 20%, #000 20%, transparent 75%);
            -webkit-mask-image: radial-gradient(ellipse at 30% 20%, #000 20%, transparent 75%);
        }
        .brand-panel::after {
            content: "";
            position: absolute;
            width: 420px; height: 420px;
            right: -140px; bottom: -140px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(34,197,94,.35), transparent 70%);
        }
        .brand-panel > * { position: relative; z-index: 1; }

        /* Bigger logo (was max-width: 180px; max-height: 70px) */
        .brand-logo {
            max-width: 280px;
            max-height: 120px;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .brand-copy h1 {
            font-size: 2.25rem;
            line-height: 1.15;
            font-weight: 700;
            letter-spacing: -.02em;
            margin: 0 0 14px;
        }
        .brand-copy p {
            max-width: 420px;
            margin: 0;
            color: rgba(255,255,255,.72);
            font-size: 1rem;
            line-height: 1.6;
        }
        .brand-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 28px; }
        .chip {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 12px;
            border: 1px solid rgba(255,255,255,.18);
            background: rgba(255,255,255,.06);
            border-radius: 999px;
            font-size: .78rem;
            color: rgba(255,255,255,.85);
        }
        .chip i { color: #4ade80; font-size: .72rem; }
        .brand-foot {
            font-family: 'JetBrains Mono', monospace;
            font-size: .75rem;
            color: rgba(255,255,255,.5);
        }

        /* ---------- Form panel ---------- */
        .form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
        }
        .auth-card { width: 100%; max-width: 400px; }
        .mobile-logo { display: none; margin-bottom: 28px; }
        /* Bigger mobile logo (was max-height: 56px) */
        .mobile-logo img { max-height: 88px; width: auto; max-width: 100%; }

        .auth-card h2 {
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -.02em;
            margin: 0 0 6px;
        }
        .auth-sub { color: var(--muted); font-size: .92rem; margin: 0 0 28px; }

        .alert-box {
            display: flex; gap: 10px; align-items: flex-start;
            padding: 12px 14px;
            margin-bottom: 20px;
            font-size: .86rem;
            border-radius: 10px;
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
        }
        .alert-box i { margin-top: 2px; }

        .field { margin-bottom: 18px; }
        .field label {
            display: block;
            font-size: .82rem;
            font-weight: 500;
            margin-bottom: 6px;
        }
        .input-wrap { position: relative; }
        .input-wrap > i.lead {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: .85rem;
            pointer-events: none;
        }
        .input-wrap .form-control {
            height: 46px;
            padding: 0 44px 0 40px;
            font-size: .92rem;
            color: var(--text);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            transition: border-color .15s, box-shadow .15s;
        }
        .input-wrap .form-control::placeholder { color: var(--muted); opacity: .7; }
        .input-wrap .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-ring);
            background: var(--surface);
            color: var(--text);
        }

        .password-toggle {
            position: absolute; right: 6px; top: 50%;
            transform: translateY(-50%);
            width: 34px; height: 34px;
            display: grid; place-items: center;
            border: 0; background: transparent;
            color: var(--muted);
            border-radius: 8px;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .password-toggle:hover { background: var(--border); color: var(--text); }
        .password-toggle:focus-visible { outline: 2px solid var(--primary); }

        .btn-submit {
            width: 100%;
            height: 46px;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: .92rem;
            cursor: pointer;
            transition: background .15s, transform .05s, box-shadow .15s;
            box-shadow: 0 1px 2px rgba(0,0,0,.08);
        }
        .btn-submit:hover { background: var(--primary-hover); }
        .btn-submit:active { transform: translateY(1px); }
        .btn-submit:focus-visible { outline: 0; box-shadow: 0 0 0 4px var(--primary-ring); }
        .btn-submit[disabled] { opacity: .75; cursor: wait; }
        .spinner {
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
            display: none;
        }
        .btn-submit.loading .spinner { display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .auth-foot {
            margin-top: 28px;
            text-align: center;
            font-size: .78rem;
            color: var(--muted);
        }

        /* ---------- Responsive ---------- */
        @media (max-width: 900px) {
            .auth-shell { grid-template-columns: 1fr; }
            .brand-panel { display: none; }
            .mobile-logo { display: block; }
        }
    </style>
</head>
<body>
    <div class="auth-shell">

        <!-- Brand panel -->
        <aside class="brand-panel">
            <img src="/fca/assets/images/login-logo.png" alt="Logo" class="brand-logo">

            <div class="brand-copy">
                <h1>Agriculture Database<br>Management System</h1>
                <p>Manage cooperatives, documents, seed inventory and distribution records in one secure workspace.</p>
                <div class="brand-chips">
                    <span class="chip"><i class="fas fa-circle"></i> Cooperatives</span>
                    <span class="chip"><i class="fas fa-circle"></i> Documents</span>
                    <span class="chip"><i class="fas fa-circle"></i> Inventory</span>
                    <span class="chip"><i class="fas fa-circle"></i> Distribution</span>
                </div>
            </div>

            <div class="brand-foot">&copy; <?= date('Y') ?> · Authorized personnel only</div>
        </aside>

        <!-- Form panel -->
        <main class="form-panel">
            <div class="auth-card">
                <div class="mobile-logo">
                    <img src="/fca/assets/images/login-logo.png" alt="Logo">
                </div>

                <h2>Welcome back</h2>
                <p class="auth-sub">Sign in to your account to continue.</p>

                <?php if (isset($error)): ?>
                    <div class="alert-box" role="alert">
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm" autocomplete="on">
                    <div class="field">
                        <label for="username">Username or email</label>
                        <div class="input-wrap">
                            <i class="far fa-user lead"></i>
                            <input type="text" class="form-control" id="username" name="username"
                                   placeholder="Enter your username or email"
                                   value="<?= htmlspecialchars($username) ?>"
                                   autocomplete="username" required autofocus>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock lead"></i>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" required>
                            <button type="button" class="password-toggle" id="passwordToggle"
                                    aria-label="Show password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn">
                        <span class="spinner"></span>
                        <span class="label">Sign in</span>
                    </button>
                </form>

                <div class="auth-foot">Having trouble signing in? Contact your system administrator.</div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('passwordToggle');
            const field = document.getElementById('password');
            const icon = toggle.querySelector('i');

            // Password visibility toggle
            toggle.addEventListener('click', function () {
                const show = field.type === 'password';
                field.type = show ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });

            // Loading state on submit
            const form = document.getElementById('loginForm');
            const btn = document.getElementById('submitBtn');
            form.addEventListener('submit', function () {
                btn.classList.add('loading');
                btn.disabled = true;
                btn.querySelector('.label').textContent = 'Signing in…';
            });
        });
    </script>
</body>
</html>