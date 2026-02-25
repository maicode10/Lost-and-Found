<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'username'  => trim($_POST['username']  ?? ''),
        'email'     => trim($_POST['email']     ?? ''),
        'password'  => $_POST['password']        ?? '',
        'confirm'   => $_POST['confirm_password'] ?? '',
    ];

    // Validation
    if (empty($data['full_name']) || empty($data['username']) || empty($data['email']) || empty($data['password'])) {
        $error = 'All fields are required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($data['username']) < 3 || strlen($data['username']) > 50) {
        $error = 'Username must be between 3 and 50 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
        $error = 'Username may only contain letters, numbers, and underscores.';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($data['password'] !== $data['confirm']) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser($data);
        if ($result['success']) {
            header('Location: login.php?msg=Registration successful! You can now login.');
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
    <title>Register — Lost &amp; Found System</title>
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
        .auth-container { width: 100%; max-width: 460px; }
        .auth-logo { text-align: center; margin-bottom: 1.5rem; color: #fff; }
        .auth-logo div { font-size: 2.5rem; }
        .auth-logo h1 { font-size: 1.3rem; font-weight: 700; margin-top: .4rem; }
        .auth-logo p  { font-size: .82rem; opacity: .8; }
        .auth-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
        }
        .auth-card h2 { font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem; color: #1e293b; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: .35rem; font-size: .85rem; font-weight: 600; color: #374151; }
        .form-control {
            width: 100%; padding: .6rem .85rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: .9rem;
            color: #1e293b;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-control:focus { outline: none; border-color: #1a56db; box-shadow: 0 0 0 3px rgba(26,86,219,.12); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .btn-submit {
            width: 100%;
            padding: .72rem;
            background: linear-gradient(135deg, #1a56db, #0ea5e9);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: .97rem;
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
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .back-link { display: block; text-align: center; margin-top: 1rem; }
        .back-link a { color: rgba(255,255,255,.8); font-size: .85rem; text-decoration: none; }
        .back-link a:hover { color: #fff; }
        .hint { font-size: .75rem; color: #94a3b8; margin-top: .25rem; }
        @media(max-width:440px){ .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-logo">
            <div>✏️</div>
            <h1>Lost &amp; Found System</h1>
            <p>Create your account</p>
        </div>

        <div class="auth-card">
            <h2>📝 Register</h2>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        placeholder="Juan dela Cruz"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                        required autofocus
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="juandc"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            pattern="[a-zA-Z0-9_]+"
                            minlength="3" maxlength="50"
                            required
                        >
                        <div class="hint">Letters, numbers, underscores only</div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="juan@email.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Min. 6 characters"
                            minlength="6"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            placeholder="Repeat password"
                            minlength="6"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn-submit">Create Account →</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>

        <div class="back-link">
            <a href="index.php">← Back to Welcome Page</a>
        </div>
    </div>
</body>
</html>