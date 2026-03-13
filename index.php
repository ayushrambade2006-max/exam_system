<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? SITE_URL . '/admin/dashboard.php' : SITE_URL . '/student/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $conn->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                if (!$user['is_active']) {
                    $error = 'Your account has been deactivated. Contact admin.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    // Update last login
                    $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $user['id']);

                    redirect($user['role'] === 'admin' ? SITE_URL . '/admin/dashboard.php' : SITE_URL . '/student/dashboard.php');
                }
            } else {
                $error = 'Invalid email or password.';
            }
            $stmt->close();
        }
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — ExamPortal Pro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #050a14;
            --surface: #0d1626;
            --card: #111d35;
            --border: rgba(99,180,255,0.12);
            --accent: #3b82f6;
            --accent2: #06b6d4;
            --gold: #f59e0b;
            --text: #e2eaf8;
            --muted: #7a90b8;
            --error: #ef4444;
            --success: #10b981;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Animated background */
        .bg-orbs {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            animation: float 8s ease-in-out infinite;
        }
        .orb1 { width: 600px; height: 600px; background: rgba(59,130,246,0.12); top: -200px; left: -200px; animation-delay: 0s; }
        .orb2 { width: 400px; height: 400px; background: rgba(6,182,212,0.1); bottom: -100px; right: -100px; animation-delay: 3s; }
        .orb3 { width: 300px; height: 300px; background: rgba(245,158,11,0.07); top: 50%; left: 50%; transform: translate(-50%,-50%); animation-delay: 1.5s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -30px) scale(1.05); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }

        /* Grid lines */
        .grid-lines {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(99,180,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(99,180,255,0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            z-index: 0;
        }

        /* Particles */
        .particles {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
        }
        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: var(--accent);
            border-radius: 50%;
            animation: rise linear infinite;
            opacity: 0;
        }
        @keyframes rise {
            0% { transform: translateY(100vh) scale(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-10vh) scale(1); opacity: 0; }
        }

        /* Main layout */
        .main-wrapper {
            position: relative;
            z-index: 10;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            width: 100%;
            max-width: 1200px;
            padding: 40px;
            gap: 60px;
            align-items: center;
        }

        /* Left branding panel */
        .brand-panel {
            animation: slideInLeft 0.8s cubic-bezier(0.16,1,0.3,1) forwards;
            opacity: 0;
        }
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-40px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .logo-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 48px;
        }
        .logo-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 0 30px rgba(59,130,246,0.4);
        }
        .logo-text {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .headline {
            font-family: 'Syne', sans-serif;
            font-size: 52px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 20px;
        }
        .headline span {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .subline {
            font-size: 16px;
            color: var(--muted);
            line-height: 1.7;
            max-width: 420px;
            margin-bottom: 48px;
        }

        .features-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
        }
        .feature-item:nth-child(1) { animation-delay: 0.4s; }
        .feature-item:nth-child(2) { animation-delay: 0.55s; }
        .feature-item:nth-child(3) { animation-delay: 0.7s; }
        .feature-item:nth-child(4) { animation-delay: 0.85s; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .fi-blue { background: rgba(59,130,246,0.15); }
        .fi-cyan { background: rgba(6,182,212,0.15); }
        .fi-gold { background: rgba(245,158,11,0.15); }
        .fi-green { background: rgba(16,185,129,0.15); }

        .feature-text strong { display: block; font-size: 14px; font-weight: 600; color: var(--text); }
        .feature-text span { font-size: 12px; color: var(--muted); }

        /* Login card */
        .login-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 44px;
            position: relative;
            overflow: hidden;
            animation: slideInRight 0.8s cubic-bezier(0.16,1,0.3,1) forwards;
            opacity: 0;
            box-shadow: 0 40px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(99,180,255,0.05);
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(40px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .card-glow {
            position: absolute;
            top: -50%;
            right: -50%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(59,130,246,0.08), transparent 70%);
            pointer-events: none;
        }

        .tab-switcher {
            display: flex;
            background: var(--surface);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 32px;
        }
        .tab-btn {
            flex: 1;
            padding: 10px;
            border: none;
            background: transparent;
            color: var(--muted);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab-btn.active {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 15px rgba(59,130,246,0.35);
        }

        .form-title {
            font-family: 'Syne', sans-serif;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .form-subtitle { font-size: 14px; color: var(--muted); margin-bottom: 28px; }

        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .input-wrap {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            color: var(--muted);
            pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }
        .form-input:focus {
            border-color: var(--accent);
            background: rgba(59,130,246,0.05);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        .form-input::placeholder { color: #3d5280; }
        .form-input.error { border-color: var(--error); }

        .toggle-pass {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: 16px;
        }

        .field-error {
            font-size: 12px;
            color: var(--error);
            margin-top: 6px;
            display: none;
        }

        .row-2 { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .remember-label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); cursor: pointer; }
        .remember-label input[type="checkbox"] { accent-color: var(--accent); }
        .forgot-link { font-size: 13px; color: var(--accent); text-decoration: none; }
        .forgot-link:hover { text-decoration: underline; }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--accent), #2563eb);
            border: none;
            border-radius: 12px;
            color: white;
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .btn-login::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, transparent, rgba(255,255,255,0.1));
            opacity: 0;
            transition: opacity 0.3s;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(59,130,246,0.4); }
        .btn-login:hover::before { opacity: 1; }
        .btn-login:active { transform: translateY(0); }
        .btn-login.loading { pointer-events: none; opacity: 0.8; }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            vertical-align: middle;
            margin-right: 8px;
            display: none;
        }
        .btn-login.loading .spinner { display: inline-block; }
        .btn-login.loading .btn-text { display: none; }

        @keyframes spin { to { transform: rotate(360deg); } }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: shake 0.4s ease;
        }
        .alert-error { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.25); color: #fca5a5; }
        .alert-success { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.25); color: #6ee7b7; }

        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-4px); }
            80% { transform: translateX(4px); }
        }

        .divider { text-align: center; margin: 20px 0; position: relative; }
        .divider::before { content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: var(--border); }
        .divider span { position: relative; background: var(--card); padding: 0 12px; font-size: 12px; color: var(--muted); }

        .demo-creds {
            background: rgba(245,158,11,0.08);
            border: 1px solid rgba(245,158,11,0.2);
            border-radius: 10px;
            padding: 12px 14px;
            margin-top: 16px;
        }
        .demo-creds p { font-size: 12px; color: #fcd34d; margin-bottom: 4px; font-weight: 600; }
        .demo-creds span { font-size: 12px; color: var(--muted); display: block; }

        /* Signup form hidden by default */
        #signup-form { display: none; }

        @media (max-width: 900px) {
            .main-wrapper { grid-template-columns: 1fr; padding: 20px; gap: 30px; }
            .brand-panel { display: none; }
            .login-card { padding: 28px; }
            .headline { font-size: 36px; }
        }
    </style>
</head>
<body>

<div class="bg-orbs">
    <div class="orb orb1"></div>
    <div class="orb orb2"></div>
    <div class="orb orb3"></div>
</div>
<div class="grid-lines"></div>
<div class="particles" id="particles"></div>

<div class="main-wrapper">
    <!-- Left Panel -->
    <div class="brand-panel">
        <div class="logo-wrap">
            <div class="logo-icon">🎓</div>
            <div class="logo-text">ExamPortal Pro</div>
        </div>
        <h1 class="headline">Conduct Exams<br>with <span>Confidence</span></h1>
        <p class="subline">A powerful, secure platform for creating and conducting online examinations with real-time auto-grading and detailed analytics.</p>
        <div class="features-list">
            <div class="feature-item">
                <div class="feature-icon fi-blue">⏱️</div>
                <div class="feature-text">
                    <strong>Smart Timer System</strong>
                    <span>Auto-submit with countdown & warnings</span>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon fi-cyan">⚡</div>
                <div class="feature-text">
                    <strong>Instant Auto-Grading</strong>
                    <span>Immediate results for objective tests</span>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon fi-gold">📊</div>
                <div class="feature-text">
                    <strong>Detailed Analytics</strong>
                    <span>Performance insights and rank reports</span>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon fi-green">🔒</div>
                <div class="feature-text">
                    <strong>Bank-Grade Security</strong>
                    <span>CSRF protection, session management</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Login Card -->
    <div class="login-card">
        <div class="card-glow"></div>

        <div class="tab-switcher">
            <button class="tab-btn active" onclick="switchTab('login')">Sign In</button>
            <button class="tab-btn" onclick="switchTab('signup')">Register</button>
        </div>

        <!-- LOGIN FORM -->
        <div id="login-form">
            <h2 class="form-title">Welcome back!</h2>
            <p class="form-subtitle">Enter your credentials to access the portal</p>

            <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-error">⚠️ Session expired. Please login again.</div>
            <?php endif; ?>

            <form method="POST" id="loginFormEl" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-wrap">
                        <span class="input-icon">✉️</span>
                        <input type="email" name="email" class="form-input" id="loginEmail"
                               placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email">
                    </div>
                    <div class="field-error" id="emailErr">Please enter a valid email.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input type="password" name="password" class="form-input" id="loginPass" placeholder="••••••••" autocomplete="current-password">
                        <button type="button" class="toggle-pass" onclick="togglePass('loginPass', this)">👁️</button>
                    </div>
                    <div class="field-error" id="passErr">Password is required.</div>
                </div>

                <div class="row-2">
                    <label class="remember-label">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Sign In →</span>
                </button>

                <div class="demo-creds">
                    <p>🔑 Demo Credentials</p>
                    <span>Admin: admin@exam.com / password</span>
                    <span>Student: student@exam.com / password</span>
                </div>
            </form>
        </div>

        <!-- SIGNUP FORM -->
        <div id="signup-form">
            <h2 class="form-title">Create Account</h2>
            <p class="form-subtitle">Register as a student to take exams</p>

            <form method="POST" action="register.php" id="signupFormEl" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input type="text" name="name" class="form-input" id="regName" placeholder="Ayush Rambade">
                    </div>
                    <div class="field-error" id="nameErr">Name must be at least 3 characters.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Roll Number</label>
                    <div class="input-wrap">
                        <span class="input-icon">🎫</span>
                        <input type="text" name="roll_number" class="form-input" id="regRoll" placeholder="000">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-wrap">
                        <span class="input-icon">✉️</span>
                        <input type="email" name="email" class="form-input" id="regEmail" placeholder="you@example.com">
                    </div>
                    <div class="field-error" id="regEmailErr">Please enter a valid email.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input type="password" name="password" class="form-input" id="regPass" placeholder="Min 8 characters">
                        <button type="button" class="toggle-pass" onclick="togglePass('regPass', this)">👁️</button>
                    </div>
                    <div class="field-error" id="regPassErr">Password must be at least 8 characters.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="confirm_password" class="form-input" id="regPassConf" placeholder="Repeat password">
                    </div>
                    <div class="field-error" id="regPassConfErr">Passwords do not match.</div>
                </div>

                <button type="submit" class="btn-login" id="signupBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Create Account →</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Generate particles
const pContainer = document.getElementById('particles');
for (let i = 0; i < 25; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.left = Math.random() * 100 + '%';
    p.style.animationDuration = (6 + Math.random() * 10) + 's';
    p.style.animationDelay = (Math.random() * 10) + 's';
    p.style.width = p.style.height = (1 + Math.random() * 3) + 'px';
    p.style.opacity = (0.2 + Math.random() * 0.6).toString();
    pContainer.appendChild(p);
}

function switchTab(tab) {
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');
    const btns = document.querySelectorAll('.tab-btn');
    if (tab === 'login') {
        loginForm.style.display = 'block';
        signupForm.style.display = 'none';
        btns[0].classList.add('active');
        btns[1].classList.remove('active');
    } else {
        loginForm.style.display = 'none';
        signupForm.style.display = 'block';
        btns[1].classList.add('active');
        btns[0].classList.remove('active');
    }
}

function togglePass(id, btn) {
    const inp = document.getElementById(id);
    if (inp.type === 'password') { inp.type = 'text'; btn.textContent = '🙈'; }
    else { inp.type = 'password'; btn.textContent = '👁️'; }
}

function showError(id, show) {
    const el = document.getElementById(id);
    if (el) el.style.display = show ? 'block' : 'none';
}

document.getElementById('loginFormEl').addEventListener('submit', function(e) {
    let valid = true;
    const email = document.getElementById('loginEmail').value.trim();
    const pass = document.getElementById('loginPass').value;

    if (!email || !/\S+@\S+\.\S+/.test(email)) {
        showError('emailErr', true);
        document.getElementById('loginEmail').classList.add('error');
        valid = false;
    } else {
        showError('emailErr', false);
        document.getElementById('loginEmail').classList.remove('error');
    }

    if (!pass) {
        showError('passErr', true);
        document.getElementById('loginPass').classList.add('error');
        valid = false;
    } else {
        showError('passErr', false);
        document.getElementById('loginPass').classList.remove('error');
    }

    if (!valid) { e.preventDefault(); return; }

    const btn = document.getElementById('loginBtn');
    btn.classList.add('loading');
});

document.getElementById('signupFormEl').addEventListener('submit', function(e) {
    let valid = true;
    const name = document.getElementById('regName').value.trim();
    const email = document.getElementById('regEmail').value.trim();
    const pass = document.getElementById('regPass').value;
    const conf = document.getElementById('regPassConf').value;

    if (name.length < 3) { showError('nameErr', true); valid = false; }
    else showError('nameErr', false);
    if (!email || !/\S+@\S+\.\S+/.test(email)) { showError('regEmailErr', true); valid = false; }
    else showError('regEmailErr', false);
    if (pass.length < 8) { showError('regPassErr', true); valid = false; }
    else showError('regPassErr', false);
    if (pass !== conf) { showError('regPassConfErr', true); valid = false; }
    else showError('regPassConfErr', false);

    if (!valid) { e.preventDefault(); return; }
    document.getElementById('signupBtn').classList.add('loading');
});
</script>
</body>
</html>
