<?php
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'volunteer/dashboard.php');
    exit();
}

$error   = '';
$success = '';
$old     = $_POST ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name']  ?? '');
    $email    = trim($_POST['email']      ?? '');
    $phone    = trim($_POST['phone']      ?? '');
    $password = $_POST['password']        ?? '';
    $confirm  = $_POST['confirm_password']?? '';

    // Validation
    if (empty($first) || empty($last) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $conn = getConnection();

        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with that email already exists.';
        } else {
            // Insert into volunteers table first
            $stmt1 = $conn->prepare("INSERT INTO volunteers (first_name, last_name, email, phone, date_registered) VALUES (?,?,?,?,?)");
            if (!$stmt1) {
                $error = 'Database error: ' . $conn->error;
            } else {
                $date  = date('Y-m-d');
                $stmt1->bind_param('sssss', $first, $last, $email, $phone, $date);
                if (!$stmt1->execute()) {
                    $error = 'Database error: ' . $stmt1->error;
                } else {
                    $volunteer_id = $conn->insert_id;
                    $stmt1->close();

                    // Insert into users table
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $name   = $first . ' ' . $last;
                    $stmt2  = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,'volunteer')");
                    if (!$stmt2) {
                        $error = 'Database error: ' . $conn->error;
                    } else {
                        $stmt2->bind_param('sss', $name, $email, $hashed);
                        if (!$stmt2->execute()) {
                            $error = 'Database error: ' . $stmt2->error;
                        } else {
                            $success = true;
                            $stmt2->close();
                        }
                    }
                }
            }
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — <?= APP_NAME ?></title>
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
            padding: 32px 16px;
            position: relative;
            overflow: hidden;
        }
        body::before {
            content: '';
            position: fixed;
            top: -140px; right: -140px;
            width: 440px; height: 440px;
            background: var(--red); border-radius: 50%; opacity: 0.06;
        }
        body::after {
            content: '';
            position: fixed;
            bottom: -100px; left: -100px;
            width: 340px; height: 340px;
            background: var(--red); border-radius: 50%; opacity: 0.05;
        }

        .wrapper {
            display: flex;
            width: 920px;
            max-width: 96vw;
            background: var(--white);
            border-radius: 24px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            position: relative; z-index: 1;
            animation: fadeUp 0.45s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* LEFT PANEL */
        .panel-left {
            background: var(--red);
            width: 38%;
            display: flex; flex-direction: column; justify-content: center;
            padding: 52px 40px;
            position: relative; overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute; bottom: -70px; right: -70px;
            width: 260px; height: 260px;
            border: 44px solid rgba(255,255,255,0.08); border-radius: 50%;
        }
        .panel-left::after {
            content: '';
            position: absolute; top: -50px; left: -50px;
            width: 180px; height: 180px;
            border: 32px solid rgba(255,255,255,0.06); border-radius: 50%;
        }
        .brand-icon {
            width: 54px; height: 54px;
            background: rgba(255,255,255,0.15); border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white; margin-bottom: 28px;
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
            font-size: 1.75rem; color: white; line-height: 1.25;
            margin-bottom: 14px; position: relative; z-index: 1;
        }
        .panel-left p { font-size: 0.86rem; color: rgba(255,255,255,0.72); line-height: 1.75; position: relative; z-index: 1; }

        .steps { margin-top: 32px; display: flex; flex-direction: column; gap: 14px; position: relative; z-index: 1; }
        .step { display: flex; align-items: center; gap: 12px; }
        .step-num {
            width: 26px; height: 26px; border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 600; color: white; flex-shrink: 0;
        }
        .step p { font-size: 0.82rem; color: rgba(255,255,255,0.8); margin: 0; }

        /* RIGHT PANEL */
        .panel-right { flex: 1; padding: 44px 48px; overflow-y: auto; }
        .panel-right h2 { font-family: 'Playfair Display', serif; font-size: 1.55rem; color: var(--gray-800); margin-bottom: 4px; }
        .subtitle { font-size: 0.86rem; color: var(--gray-500); margin-bottom: 28px; }

        .alert-error {
            background: var(--red-light); border-left: 4px solid var(--red);
            color: var(--red-dark); padding: 11px 15px; border-radius: 8px;
            font-size: 0.85rem; margin-bottom: 18px;
            display: flex; align-items: center; gap: 9px;
        }
        .alert-success {
            background: #D1FAE5; border-left: 4px solid #10B981;
            color: #065F46; padding: 16px; border-radius: 10px;
            font-size: 0.9rem; text-align: center;
        }
        .alert-success i { font-size: 28px; display: block; margin-bottom: 8px; }
        .alert-success a { color: var(--red); font-weight: 500; text-decoration: none; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 0.75rem; font-weight: 500; color: var(--gray-800); margin-bottom: 7px; text-transform: uppercase; letter-spacing: 0.05em; }
        .input-wrap { position: relative; }
        .input-wrap i.icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--gray-400); font-size: 13px; pointer-events: none; transition: color 0.2s; }
        .input-wrap:focus-within i.icon { color: var(--red); }
        .input-wrap input {
            width: 100%; padding: 11px 13px 11px 38px;
            border: 1.5px solid var(--gray-200); border-radius: 9px;
            font-family: 'DM Sans', sans-serif; font-size: 0.9rem;
            color: var(--gray-800); outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .input-wrap input:focus { border-color: var(--red); box-shadow: 0 0 0 3px rgba(200,16,46,0.09); }

        .toggle-pw {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--gray-400); font-size: 13px; transition: color 0.2s;
        }
        .toggle-pw:hover { color: var(--red); }

        .divider { border: none; border-top: 1px solid var(--gray-200); margin: 20px 0; }

        .btn-register {
            width: 100%; padding: 13px;
            background: var(--red); color: white; border: none;
            border-radius: 9px; font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem; font-weight: 500; cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
            box-shadow: 0 4px 14px rgba(200,16,46,0.28);
        }
        .btn-register:hover  { background: var(--red-dark); box-shadow: 0 6px 18px rgba(200,16,46,0.36); }
        .btn-register:active { transform: scale(0.98); }

        .login-link { margin-top: 18px; text-align: center; font-size: 0.85rem; color: var(--gray-500); }
        .login-link a { color: var(--red); font-weight: 500; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }
        .register-logo {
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

        @media (max-width: 640px) {
            .panel-left { display: none; }
            .panel-right { padding: 36px 24px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrapper">

    <!-- Left panel -->
    <div class="panel-left">
        <img src="https://cdn.scholaro.com/logos/381148-167523-181582956.png" alt="WMSU Logo" class="brand-logo-img">
        <h1>Join as a Volunteer</h1>
        <p>Create your account to start applying for events and shifts.</p>
        <div class="steps">
            <div class="step">
                <div class="step-num">1</div>
                <p>Fill in your personal details</p>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <p>Create a secure password</p>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <p>Browse events and apply to shifts</p>
            </div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="panel-right">
        <h2>Create Account</h2>
        <p class="subtitle">Fill in the form below to register as a volunteer</p>

        <?php if (!empty($error)): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert-success">
            <i class="fas fa-circle-check"></i>
            <strong>Registration successful!</strong><br>
            Your account has been created. You can now log in.
            <br><br>
            <a href="<?= BASE_URL ?>login.php">← Go to Login</a>
        </div>
        <?php else: ?>

        <form method="POST" action="">

            <!-- Personal Info -->
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <div class="input-wrap">
                        <i class="fas fa-user icon"></i>
                        <input type="text" name="first_name" placeholder="Maria"
                               value="<?= htmlspecialchars($old['first_name'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <div class="input-wrap">
                        <i class="fas fa-user icon"></i>
                        <input type="text" name="last_name" placeholder="Santos"
                               value="<?= htmlspecialchars($old['last_name'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address *</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope icon"></i>
                    <input type="email" name="email" placeholder="maria@email.com"
                           value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <div class="input-wrap">
                    <i class="fas fa-phone icon"></i>
                    <input type="text" name="phone" placeholder="09XXXXXXXXX"
                           value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
                </div>
            </div>

            <hr class="divider">

            <!-- Password -->
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon"></i>
                        <input type="password" name="password" id="pw1" placeholder="Min. 6 characters" required minlength="6">
                        <button type="button" class="toggle-pw" onclick="togglePw('pw1','ic1')">
                            <i class="fas fa-eye" id="ic1"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon"></i>
                        <input type="password" name="confirm_password" id="pw2" placeholder="Repeat password" required minlength="6">
                        <button type="button" class="toggle-pw" onclick="togglePw('pw2','ic2')">
                            <i class="fas fa-eye" id="ic2"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> &nbsp;Create Account
            </button>
        </form>

        <p class="login-link">
            Already have an account? <a href="<?= BASE_URL ?>login.php">Sign in here</a>
        </p>

        <?php endif; ?>
    </div>

</div>
<script>
function togglePw(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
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