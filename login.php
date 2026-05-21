<?php
// ============================================================
// login.php — San Sebastian College Recoletos Manila
// SSCR Colors: Crimson Red + Golden Yellow
// Features: Login, Forgot Password, Self-Registration (school email only)
// ============================================================

session_start();
require_once 'db.php';

// Redirect already-logged-in users
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'student' ? 'search.php' : 'dashboard.php'));
    exit();
}

$error        = '';
$success      = '';
$active_modal = ''; // which modal to reopen on page reload

// ============================================================
// HANDLE LOGIN
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both your username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, full_name, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
                $_SESSION['role']      = $user['role'];
                header('Location: ' . ($user['role'] === 'student' ? 'search.php' : 'dashboard.php'));
                exit();
            } else {
                $error = 'Incorrect password. Please try again.';
            }
        } else {
            $error = 'No account found with that username.';
        }
        $stmt->close();
    }
}

// ============================================================
// HANDLE FORGOT PASSWORD
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot') {
    $fp_username = trim($_POST['fp_username'] ?? '');
    if (empty($fp_username)) {
        $error = 'Please enter your username to submit a reset request.';
        $active_modal = 'forgotModal';
    } else {
        $success = 'Your password reset request has been noted for <strong>'
                 . htmlspecialchars($fp_username)
                 . '</strong>. Please visit the library counter or contact a librarian for assistance.';
        $active_modal = 'forgotModal';
    }
}

// ============================================================
// HANDLE SELF-REGISTRATION (school email only)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {

    $reg_email    = strtolower(trim($_POST['reg_email']    ?? ''));
    $reg_password = $_POST['reg_password'] ?? '';
    $reg_confirm  = $_POST['reg_confirm']  ?? '';
    $active_modal = 'registerModal';

    // Validate school email domain
    if (!preg_match('/@sscrmnl\.edu\.ph$/i', $reg_email)) {
        $error = 'Only SSCR Manila school emails are allowed. ';

    } elseif (strlen($reg_password) < 6) {
        $error = 'Password must be at least 6 characters.';

    } elseif ($reg_password !== $reg_confirm) {
        $error = 'Passwords do not match.';

    } else {
        // Use the part before @ as the username
        $reg_username = explode('@', $reg_email)[0];

        // Check if email or username already registered
        $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $chk->bind_param("s", $reg_username);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = 'An account for <strong>' . htmlspecialchars($reg_email) . '</strong> already exists. Please log in.';
        } else {
            $hashed = password_hash($reg_password, PASSWORD_BCRYPT);
            $ins = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'student')");
            $ins->bind_param("ss", $reg_username, $hashed);
            if ($ins->execute()) {
                $success      = 'Account created! You can now log in with username <strong>' . htmlspecialchars($reg_username) . '</strong>.';
                $active_modal = ''; // close modal, show success on main card
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $ins->close();
        }
        $chk->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSCR Manila — Library Portal Login</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Register modal extras */
        .register-note {
            background: var(--yellow-bg);
            border: 1px solid var(--yellow-border);
            border-radius: var(--radius);
            padding: 0.75rem 1rem;
            font-size: 0.84rem;
            color: #5a4000;
            margin-bottom: 1.2rem;
            text-align: left;
        }
        .register-note code {
            background: var(--white);
            border: 1px solid var(--yellow-border);
            padding: 0.1rem 0.35rem;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.82rem;
        }
        .divider-or {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin: 1.2rem 0;
            color: var(--muted);
            font-size: 0.85rem;
            font-weight: 500;
        }
        .divider-or::before,
        .divider-or::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        .btn-register-open {
            width: 100%;
            background: transparent;
            border: 2px solid var(--red);
            color: var(--red);
            font-weight: 700;
            padding: 0.75rem;
            border-radius: var(--radius);
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .btn-register-open:hover {
            background: var(--red);
            color: var(--white);
            transform: translateY(-1px);
        }
        .contact-info {
            background: var(--red-bg);
            border: 1px solid var(--red-border);
            border-radius: var(--radius);
            padding: 0.9rem 1rem;
            font-size: 0.83rem;
            color: var(--text);
            margin: 1rem 0;
            text-align: left;
            line-height: 1.7;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">

        <!-- School Logo -->
        <div class="login-logo">
            <img src="sscr.jpg"
                 alt="San Sebastian College Recoletos Manila Official Logo"
                 onerror="this.style.display='none'; document.getElementById('logoFallback').style.display='flex';">
            <div class="logo-fallback" id="logoFallback" style="display:none;"></div>
        </div>

        <!-- School name -->
        <div class="school-name">San Sebastian College Recoletos Manila</div>
        <div class="school-location">St. Thomas of Villanova College Library &nbsp;·&nbsp; Est. 1941</div>

        <div class="sscr-divider"><span></span><span></span></div>

        <h1>Library Portal</h1>
        <p class="welcome-text">
            Welcome, Sebastinians! <br>

        </p>

        <!-- Feedback messages (outside modals) -->
        <?php if ($success && $active_modal === ''): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error && ($_POST['action'] ?? '') === 'login'): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- LOGIN FORM -->
        <form action="" method="POST" autocomplete="on">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       placeholder="Enter your Username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>
            <span class="forgot-link" onclick="openModal('forgotModal')">Forgot your password?</span>
            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>

        <div class="divider-or">or</div>

        <button type="button" class="btn-register-open" onclick="openModal('registerModal')">
            Create an Account
        </button>

        <!-- Demo credentials (REMOVE BEFORE GOING LIVE) -->
        <div class="demo-box" style="margin-top:1.2rem;">
            <strong>Demo Accounts:</strong><br>
            Admin: <code>admin</code> / <code>admin123</code> &nbsp;|&nbsp;<br>
            Librarian: <code>librarian</code> / <code>admin123</code><br>
            Student: <code>student</code> / <code>student123</code>
        </div>

    </div><!-- /login-card -->

    <div class="login-footer-note">
        &copy; <?= date('Y') ?> San Sebastian College Recoletos Manila &nbsp;&middot;&nbsp; Library Management System
    </div>
</div>


<!-- ============================================================
     FORGOT PASSWORD MODAL
     ============================================================ -->
<div class="forgot-modal-overlay" id="forgotModal">
    <div class="forgot-modal">
        <div class="modal-icon"></div>
        <h3>Forgot Password?</h3>
        <p>Enter your username below. A librarian will verify your identity and reset your password.</p>

        <?php if ($error && ($_POST['action'] ?? '') === 'forgot'): ?>
            <div class="alert alert-error" style="text-align:left;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success && $active_modal === 'forgotModal'): ?>
            <div class="alert alert-success" style="text-align:left;"><?= $success ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="action" value="forgot">
            <div class="form-group" style="text-align:left;">
                <label for="fp_username">Your Username</label>
                <input type="text" id="fp_username" name="fp_username"
                       placeholder="Enter your Username" required>
            </div>
            <button type="submit" class="btn btn-yellow" style="width:100%;margin-bottom:0.8rem;">
                Submit Reset Request
            </button>
        </form>

        <div class="contact-info">
            <strong>Visit the library directly:</strong><br>
            Library Counter, San Sebastian College Recoletos Manila, St. Thomas of Villanova College Library <br>
            Claro M. Recto Avenue, Sampaloc, Manila 1008<br>
            <strong></strong> (02) 8736-0062
            &nbsp;·&nbsp;
        </div>

        <button type="button" class="btn btn-cancel" style="width:100%;" onclick="closeModal('forgotModal')">
            Close
        </button>
    </div>
</div>


<!-- ============================================================
     REGISTER MODAL
     ============================================================ -->
<div class="forgot-modal-overlay" id="registerModal">
    <div class="forgot-modal">
        <div class="modal-icon"></div>
        <h3>Create an Account</h3>

        <div class="register-note">
            Only <strong>SSCR Manila school emails</strong> are allowed.<br>
            Your <strong>username</strong> will be the part before the @
            (e.g. <code>ekj.pausanos</code>).
        </div>

        <?php if ($error && ($_POST['action'] ?? '') === 'register'): ?>
            <div class="alert alert-error" style="text-align:left;"><?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="action" value="register">

            <div class="form-group" style="text-align:left;">
                <label for="reg_email">School Email *</label>
                <input type="email" id="reg_email" name="reg_email"
                       placeholder="student@sscrmnl.edu.ph"
                       value="<?= htmlspecialchars($_POST['reg_email'] ?? '') ?>"
                       required>
            </div>

            <div class="form-group" style="text-align:left;">
                <label for="reg_password">Password * <span class="text-muted">(min. 6 characters)</span></label>
                <input type="password" id="reg_password" name="reg_password"
                       placeholder="Choose a password" required minlength="6">
            </div>

            <div class="form-group" style="text-align:left;">
                <label for="reg_confirm">Confirm Password *</label>
                <input type="password" id="reg_confirm" name="reg_confirm"
                       placeholder="Re-enter your password" required minlength="6">
            </div>

            <button type="submit" class="btn btn-add" style="width:100%;margin-bottom:0.8rem;">
                Create Account
            </button>
        </form>

        <button type="button" class="btn btn-cancel" style="width:100%;" onclick="closeModal('registerModal')">
            Cancel
        </button>
    </div>
</div>


<!-- ============================================================
     JAVASCRIPT
     ============================================================ -->
<script>
    function openModal(id)  { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }

    // Close on overlay click
    document.querySelectorAll('.forgot-modal-overlay').forEach(function(overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
    });

    // Reopen correct modal if page reloaded after form submit
    var reopenModal = <?= json_encode($active_modal) ?>;
    if (reopenModal) {
        window.addEventListener('DOMContentLoaded', function() {
            openModal(reopenModal);
        });
    }
</script>

</body>
</html>