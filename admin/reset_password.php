<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$pendingAdminId = isset($_SESSION['reset_admin_id']) ? (int)$_SESSION['reset_admin_id'] : null;
$otpVerified = !empty($_SESSION['otp_verified']);

if ($pendingAdminId === null || !$otpVerified) {
    add_flash('error', 'Please verify a code first.');
    header('Location: forgot_password.php');
    exit;
}

$csrfToken = get_csrf_token();
$flashSuccess = get_flash('success');
$flashError = get_flash('error');
$error = null;

// Load admin to confirm exists
$stmt = $conn->prepare("SELECT id, username FROM admins WHERE id = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('i', $pendingAdminId);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();
} else {
    $admin = null;
}

if (!$admin) {
    unset($_SESSION['reset_admin_id'], $_SESSION['reset_email'], $_SESSION['otp_verified']);
    add_flash('error', 'Please request a new code.');
    header('Location: forgot_password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $password = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($password === '' || $confirm === '') {
            $error = 'Please fill in all fields.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 12) {
            $error = 'Password must be at least 12 characters long.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare("
                UPDATE admins
                SET password_hash = ?, must_change_password = 0, temp_password_created_at = NULL,
                    reset_otp_hash = NULL, reset_otp_expires_at = NULL, reset_otp_attempts = 0, reset_otp_last_sent_at = NULL
                WHERE id = ?
            ");
            if ($update) {
                $update->bind_param('si', $hash, $admin['id']);
                $update->execute();
                $update->close();

                unset($_SESSION['reset_admin_id'], $_SESSION['reset_email'], $_SESSION['otp_verified']);

                add_flash('success', 'Password reset successfully. Please sign in with your new password.');
                header('Location: login.php');
                exit;
            } else {
                $error = 'Unable to update password. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - PUP Biñan Admin</title>
    <link rel="stylesheet" href="../asset/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body class="auth-body">
    <div class="auth-branding">
        <div>
            <div class="auth-branding__logo">
                <img src="../images/PUPLogo.png" alt="PUP Logo">
            </div>
            <h2 class="auth-branding__title">PUP BIÑAN</h2>
            <p class="auth-branding__subtitle">Campus Administration Panel</p>
            <div class="auth-branding__secure">
                <span class="auth-branding__secure-dot"></span>
                <span>SECURE ACCESS ONLY</span>
            </div>
        </div>
        <div class="auth-branding__footer">
            © <?php echo date('Y'); ?> Polytechnic University of the Philippines – Biñan Campus
        </div>
    </div>

    <main class="auth-container">
        <section class="auth-card">
            <h1>Create New Password</h1>
            <p class="auth-card__subtitle">Choose a strong password for your admin account.</p>

            <?php if ($flashError): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($flashError); ?></div>
            <?php elseif ($flashSuccess): ?>
                <div class="alert alert--success"><?php echo htmlspecialchars($flashSuccess); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" class="form" action="reset_password.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">

                <label for="new_password">NEW PASSWORD</label>
                <input
                    type="password"
                    name="new_password"
                    id="new_password"
                    required
                    autocomplete="new-password"
                    minlength="12"
                    placeholder="At least 12 characters"
                >

                <label for="confirm_password">CONFIRM NEW PASSWORD</label>
                <input
                    type="password"
                    name="confirm_password"
                    id="confirm_password"
                    required
                    autocomplete="new-password"
                    minlength="12"
                    placeholder="Re-enter new password"
                >

                <small style="color: var(--muted); margin-top: -6px;">
                    Use a mix of letters, numbers, and symbols.
                </small>

                <button type="submit" class="btn btn--primary" style="width: 100%; padding: 14px; font-size: 16px; font-weight: 600; margin-top: 12px;">
                    <i class="fa-solid fa-lock" style="margin-right: 8px;"></i>
                    Save New Password
                </button>
            </form>

            <div style="margin-top: 24px; text-align: center; font-size: 14px;">
                <a href="login.php" class="auth-card__footer-link">
                    Back to login
                </a>
            </div>

            <div class="auth-card__footer">
                <p style="margin: 0;">For authorized personnel only.</p>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('new_password');
            const confirm = document.getElementById('confirm_password');
            function validateMatch() {
                if (password.value && confirm.value && password.value !== confirm.value) {
                    confirm.setCustomValidity('Passwords do not match');
                } else {
                    confirm.setCustomValidity('');
                }
            }
            if (password && confirm) {
                password.addEventListener('input', validateMatch);
                confirm.addEventListener('input', validateMatch);
            }
        });
    </script>
    <script>
        (function() {
            function checkMobile() {
                if (window.innerWidth < 768) {
                    alert('The admin panel is not available on mobile. Please use a laptop or desktop.');
                    window.location.href = '/';
                }
            }
            checkMobile();
            window.addEventListener('resize', checkMobile);
        })();
    </script>
</body>
</html>
