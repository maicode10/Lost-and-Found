<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if (isset($_GET['msg'])) $success = sanitize($_GET['msg']);
if (isset($_GET['error'])) $error = sanitize($_GET['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $result = loginUser($username, $password);
        if ($result['success']) {
            header('Location: dashboard.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Lost &amp; Found System</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #1a56db 0%, #0ea5e9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .auth-container { width: 100%; max-width: 420px; }
        .auth-logo { text-align: center; margin-bottom: 1.5rem; color: #fff; }
        .auth-logo div { font-size: 3rem; }
        .auth-logo h1 { font-size: 1.4rem; font-weight: 700; margin-top: .5rem; }
        .auth-logo p  { font-size: .85rem; opacity: .8; }
        .auth-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
        }
        .auth-card h2 { font-size: 1.3rem; font-weight: 700; margin-bottom: 1.5rem; color: #1e293b; }
        .form-group { margin-bottom: 1.1rem; }
        .form-group label { display: block; margin-bottom: .4rem; font-size: .85rem; font-weight: 600; color: #374151; }
        .form-control {
            width: 100%; padding: .65rem .9rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: .92rem;
            color: #1e293b;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-control:focus { outline: none; border-color: #1a56db; box-shadow: 0 0 0 3px rgba(26,86,219,.12); }
        .btn-submit {
            width: 100%;
            padding: .75rem;
            background: linear-gradient(135deg, #1a56db, #0ea5e9);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: .5rem;
            transition: opacity .15s, transform .15s;
        }
        .btn-submit:hover { opacity: .92; transform: translateY(-1px); }
        .auth-footer { text-align: center; margin-top: 1.25rem; font-size: .85rem; color: #64748b; }
        .auth-footer a { color: #1a56db; text-decoration: none; font-weight: 600; }
        .auth-footer a:hover { text-decoration: underline; }
        .alert { padding: .8rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: .88rem; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .back-link { display: block; text-align: center; margin-top: 1rem; }
        .back-link a { color: rgba(255,255,255,.8); font-size: .85rem; text-decoration: none; }
        .back-link a:hover { color: #fff; }
        .demo-creds { background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: .75rem; margin-bottom: 1rem; font-size: .8rem; color: #0369a1; }
        .demo-creds strong { display: block; margin-bottom: .3rem; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-logo">
            <div>🔍</div>
            <h1>Lost &amp; Found System</h1>
            <p>Sign in to your account</p>
        </div>

        <div class="auth-card">
            <h2>🔐 Login</h2>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="demo-creds">
                <strong>📝 Demo Credentials (after running setup_database.sql):</strong>
                Admin: <b>admin</b> / <b>password</b> &nbsp;|&nbsp; User: <b>jdoe</b> / <b>password</b>
            </div>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Enter username or email"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        required
                        autofocus
                    >
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        required
                    >
                </div>
                <button type="submit" class="btn-submit">Login →</button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>

        <div class="back-link">
            <a href="index.php">← Back to Welcome Page</a>
        </div>
    </div>
</body>
</html>