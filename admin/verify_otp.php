<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$pendingAdminId = isset($_SESSION['reset_admin_id']) ? (int)$_SESSION['reset_admin_id'] : null;
$csrfToken = get_csrf_token();
$flashSuccess = get_flash('success');
$flashError = get_flash('error');
$error = null;

if ($pendingAdminId === null) {
    add_flash('error', 'Please request a new code.');
    header('Location: forgot_password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $otp = trim($_POST['otp'] ?? '');

        if (!preg_match('/^\d{6}$/', $otp)) {
            $error = 'Enter the 6-digit code.';
        } else {
            $stmt = $conn->prepare("SELECT id, username, full_name, reset_otp_hash, reset_otp_expires_at, reset_otp_attempts FROM admins WHERE id = ? LIMIT 1");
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

            $attempts = (int)($admin['reset_otp_attempts'] ?? 0);
            if ($attempts >= 5) {
                $clear = $conn->prepare("UPDATE admins SET reset_otp_hash = NULL, reset_otp_expires_at = NULL, reset_otp_attempts = 0, reset_otp_last_sent_at = NULL WHERE id = ?");
                if ($clear) {
                    $clear->bind_param('i', $admin['id']);
                    $clear->execute();
                    $clear->close();
                }
                $error = 'Too many attempts. Please request a new code.';
            } elseif (empty($admin['reset_otp_hash']) || empty($admin['reset_otp_expires_at'])) {
                $error = 'Code expired or not found. Please request a new one.';
            } else {
                $expiresAt = strtotime($admin['reset_otp_expires_at']);
                if ($expiresAt !== false && $expiresAt < time()) {
                    $clear = $conn->prepare("UPDATE admins SET reset_otp_hash = NULL, reset_otp_expires_at = NULL, reset_otp_attempts = 0, reset_otp_last_sent_at = NULL WHERE id = ?");
                    if ($clear) {
                        $clear->bind_param('i', $admin['id']);
                        $clear->execute();
                        $clear->close();
                    }
                    $error = 'The code has expired. Please request a new one.';
                } elseif (!password_verify($otp, (string)$admin['reset_otp_hash'])) {
                    $newAttempts = min($attempts + 1, 5);
                    $updateAttempts = $conn->prepare("UPDATE admins SET reset_otp_attempts = ? WHERE id = ?");
                    if ($updateAttempts) {
                        $updateAttempts->bind_param('ii', $newAttempts, $admin['id']);
                        $updateAttempts->execute();
                        $updateAttempts->close();
                    }

                    if ($newAttempts >= 5) {
                        $clear = $conn->prepare("UPDATE admins SET reset_otp_hash = NULL, reset_otp_expires_at = NULL, reset_otp_last_sent_at = NULL WHERE id = ?");
                        if ($clear) {
                            $clear->bind_param('i', $admin['id']);
                            $clear->execute();
                            $clear->close();
                        }
                        $error = 'Too many attempts. Please request a new code.';
                    } else {
                        $error = 'Invalid code. Please try again.';
                    }
                } else {
                    $resetAttempts = $conn->prepare("UPDATE admins SET reset_otp_attempts = 0 WHERE id = ?");
                    if ($resetAttempts) {
                        $resetAttempts->bind_param('i', $admin['id']);
                        $resetAttempts->execute();
                        $resetAttempts->close();
                    }

                    $_SESSION['otp_verified'] = true;
                    $_SESSION['reset_admin_id'] = (int)$admin['id'];
                    add_flash('success', 'Code verified. Please set a new password.');
                    header('Location: reset_password.php');
                    exit;
                }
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
    <title>Verify Code - PUP Biñan Admin</title>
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
            <h1>Enter Verification Code</h1>
            <p class="auth-card__subtitle">We sent a 6-digit code to your email. Enter it below.</p>

            <?php if ($flashError): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($flashError); ?></div>
            <?php elseif ($flashSuccess): ?>
                <div class="alert alert--success"><?php echo htmlspecialchars($flashSuccess); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" class="form" action="verify_otp.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">

                <label for="otp">VERIFICATION CODE</label>
                <input
                    type="text"
                    name="otp"
                    id="otp"
                    required
                    autocomplete="one-time-code"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    placeholder="000000"
                    style="text-align: center; font-size: 1.75rem; letter-spacing: 0.5em; font-weight: 600; padding: 16px;"
                >
                <small style="color: var(--muted); font-size: 0.875rem; margin-top: -8px; display: block; margin-bottom: 8px;">
                    The code expires 10 minutes after it was sent.
                </small>

                <button type="submit" class="btn btn--primary" style="width: 100%; padding: 14px; font-size: 16px; font-weight: 600; margin-top: 8px;">
                    <i class="fa-solid fa-key" style="margin-right: 8px;"></i>
                    Verify Code
                </button>
            </form>

            <div style="margin-top: 24px; text-align: center; font-size: 14px;">
                <a href="forgot_password.php" class="auth-card__footer-link">
                    Request a new code
                </a>
                <span style="color: var(--muted); margin: 0 8px;">•</span>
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
            const codeInput = document.getElementById('otp');
            if (codeInput) {
                codeInput.focus();
                codeInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
                });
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
