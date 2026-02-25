<?php
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome — Lost &amp; Found System</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #1a56db 0%, #0ea5e9 60%, #06b6d4 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            color: #fff;
        }
        .welcome-card {
            background: rgba(255,255,255,.12);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 20px;
            padding: 3rem 2.5rem;
            max-width: 520px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,.3);
            animation: slideUp .5s ease;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .logo { font-size: 4rem; margin-bottom: 1rem; }
        h1 { font-size: 2rem; font-weight: 800; margin-bottom: .5rem; }
        .tagline { font-size: 1rem; opacity: .85; margin-bottom: 2rem; line-height: 1.5; }
        .btn-group { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-bottom: 2rem; }
        .btn {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .75rem 2rem;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all .2s;
        }
        .btn-white { background: #fff; color: #1a56db; }
        .btn-white:hover { background: #e0eaff; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,.2); }
        .btn-outline { background: transparent; color: #fff; border-color: rgba(255,255,255,.6); }
        .btn-outline:hover { background: rgba(255,255,255,.15); transform: translateY(-2px); }
        .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .feature { background: rgba(255,255,255,.1); border-radius: 12px; padding: 1rem; }
        .feature-icon { font-size: 1.6rem; margin-bottom: .5rem; }
        .feature-title { font-size: .85rem; font-weight: 700; margin-bottom: .25rem; }
        .feature-desc { font-size: .75rem; opacity: .8; }
        .tech-stack { margin-top: 2rem; font-size: .75rem; opacity: .6; }
        @media(max-width: 480px) {
            .welcome-card { padding: 2rem 1.5rem; }
            h1 { font-size: 1.5rem; }
            .features { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="welcome-card">
        <div class="logo">🔍</div>
        <h1>Lost &amp; Found System</h1>
        <p class="tagline">
            Reconnecting people with their belongings.<br>
            Report lost items or submit found items easily.
        </p>

        <div class="btn-group">
            <a href="login.php" class="btn btn-white">🔐 Login</a>
            <a href="register.php" class="btn btn-outline">✏️ Register</a>
        </div>

        <div class="features">
            <div class="feature">
                <div class="feature-icon">📋</div>
                <div class="feature-title">Report Items</div>
                <div class="feature-desc">Log lost or found items with details</div>
            </div>
            <div class="feature">
                <div class="feature-icon">🔎</div>
                <div class="feature-title">Search & Filter</div>
                <div class="feature-desc">Find items by name, category or status</div>
            </div>
            <div class="feature">
                <div class="feature-icon">✅</div>
                <div class="feature-title">Claim Items</div>
                <div class="feature-desc">Mark items as claimed when returned</div>
            </div>
        </div>

        <div class="tech-stack">
            Built with native PHP · MySQL · HTML/CSS &nbsp;|&nbsp; Activity 6 – BSIT
        </div>
    </div>
</body>
</html>