<?php
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . 'volunteer/dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conn->close();

        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_URL . 'admin/dashboard.php');
            } else {
                header('Location: ' . BASE_URL . 'volunteer/dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --red:       #C8102E;
            --red-dark:  #9B0B22;
            --red-light: #FDEAED;
            --white:     #FFFFFF;
            --off-white: #F8F7F7;
            --gray-200:  #E5E5E5;
            --gray-400:  #ABABAB;
            --gray-500:  #888888;
            --gray-800:  #1E1E1E;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--off-white);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -140px; right: -140px;
            width: 440px; height: 440px;
            background: var(--red);
            border-radius: 50%;
            opacity: 0.06;
        }
        body::after {
            content: '';
            position: fixed;
            bottom: -100px; left: -100px;
            width: 340px; height: 340px;
            background: var(--red);
            border-radius: 50%;
            opacity: 0.05;
        }

        .wrapper {
            display: flex;
            width: 880px;
            max-width: 96vw;
            min-height: 520px;
            background: var(--white);
            border-radius: 24px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            position: relative;
            z-index: 1;
            animation: fadeUp 0.45s ease both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* LEFT PANEL */
        .panel-left {
            background: var(--red);
            width: 42%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 52px 44px;
            position: relative;
            overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute;
            bottom: -70px; right: -70px;
            width: 260px; height: 260px;
            border: 44px solid rgba(255,255,255,0.08);
            border-radius: 50%;
        }
        .panel-left::after {
            content: '';
            position: absolute;
            top: -50px; left: -50px;
            width: 180px; height: 180px;
            border: 32px solid rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .brand-icon {
            width: 54px; height: 54px;
            background: rgba(255,255,255,0.15);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white;
            margin-bottom: 28px;
            position: relative; z-index: 1;
        }
        .brand-logo-img {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            object-fit: cover;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }
        .panel-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            color: white;
            line-height: 1.25;
            margin-bottom: 14px;
            position: relative; z-index: 1;
        }
        .panel-left p {
            font-size: 0.88rem;
            color: rgba(255,255,255,0.72);
            line-height: 1.75;
            position: relative; z-index: 1;
        }
        .panel-dots {
            display: flex; gap: 8px;
            margin-top: 40px;
            position: relative; z-index: 1;
        }
        .panel-dots span {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
        }
        .panel-dots span:first-child {
            background: white;
            width: 24px;
            border-radius: 4px;
        }

        /* RIGHT PANEL */
        .panel-right {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 52px 48px;
        }
        .panel-right h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: var(--gray-800);
            margin-bottom: 6px;
        }
        .subtitle {
            font-size: 0.87rem;
            color: var(--gray-500);
            margin-bottom: 32px;
        }

        .error-box {
            background: var(--red-light);
            border-left: 4px solid var(--red);
            color: var(--red-dark);
            padding: 11px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 9px;
        }

        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--gray-800);
            margin-bottom: 7px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .input-wrap { position: relative; }
        .input-wrap i {
            position: absolute; left: 13px; top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400); font-size: 13px;
            transition: color 0.2s;
            pointer-events: none;
        }
        .input-wrap input {
            width: 100%;
            padding: 12px 13px 12px 38px;
            border: 1.5px solid var(--gray-200);
            border-radius: 9px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            color: var(--gray-800);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .input-wrap input:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(200,16,46,0.09);
        }
        .input-wrap:focus-within i { color: var(--red); }

        .toggle-pw {
            position: absolute; right: 12px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            cursor: pointer; color: var(--gray-400);
            font-size: 13px; transition: color 0.2s;
        }
        .toggle-pw:hover { color: var(--red); }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: var(--red);
            color: white;
            border: none;
            border-radius: 9px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            font-weight: 500;
            cursor: pointer;
            margin-top: 6px;
            transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
            box-shadow: 0 4px 14px rgba(200,16,46,0.28);
        }
        .btn-login:hover  { background: var(--red-dark); box-shadow: 0 6px 18px rgba(200,16,46,0.36); }
        .btn-login:active { transform: scale(0.98); }

        .register-link {
            margin-top: 22px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--gray-500);
        }
        .register-link a {
            color: var(--red);
            font-weight: 500;
            text-decoration: none;
        }
        .register-link a:hover { text-decoration: underline; }

        .footer-note {
            margin-top: 28px;
            text-align: center;
            font-size: 0.75rem;
            color: var(--gray-400);
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }
        .login-logo {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
        }
        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 0.95rem;
            color: var(--gray-800);
            line-height: 1.3;
        }

        @media (max-width: 620px) {
            .panel-left { display: none; }
            .panel-right { padding: 40px 28px; }
        }
    </style>
</head>
<body>
<div class="wrapper">

    <!-- Left branding panel -->
    <div class="panel-left">
        <img src="https://cdn.scholaro.com/logos/381148-167523-181582956.png" alt="WMSU Logo" class="brand-logo-img">
        <h1>Volunteer Scheduling Tracker</h1>
        <p>Manage events, shifts, and volunteer assignments all in one place.</p>
        <div class="panel-dots">
            <span></span><span></span><span></span>
        </div>
    </div>

    <!-- Right login form -->
    <div class="panel-right">
        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to your account to continue</p>

        <?php if (!empty($error)): ?>
        <div class="error-box">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="you@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                    <button type="button" class="toggle-pw" onclick="togglePw()">
                        <i class="fas fa-eye" id="pw-icon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> &nbsp;Sign In
            </button>
        </form>

        <p class="register-link">
            Don't have an account? <a href="<?= BASE_URL ?>register.php">Register as Volunteer</a>
        </p>

        <p class="footer-note">IT 225 – Advance Database Systems &nbsp;|&nbsp; <?= APP_NAME ?></p>
    </div>

</div>

<script>
function togglePw() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('pw-icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>