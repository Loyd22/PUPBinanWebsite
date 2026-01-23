<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/mailer.php';

// Redirect logged-in admins
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$csrfToken = get_csrf_token();
$flashSuccess = get_flash('success');
$flashError = get_flash('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
        add_flash('error', 'Invalid request. Please try again.');
        header('Location: forgot_password.php');
        exit;
    }

    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        add_flash('error', 'Please enter a valid email address.');
        header('Location: forgot_password.php');
        exit;
    }

    // Find admin by email
    $stmt = $conn->prepare("SELECT id, username, full_name, reset_otp_last_sent_at FROM admins WHERE email = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();
    } else {
        add_flash('error', 'Unable to process request right now. Please try again.');
        header('Location: forgot_password.php');
        exit;
    }

    // Generic success message to avoid email enumeration
    $genericSuccess = 'If that email is associated with an admin account, a one-time code has been sent.';

    if (!$admin) {
        add_flash('success', $genericSuccess);
        header('Location: forgot_password.php');
        exit;
    }

    // Rate-limit resend (60 seconds)
    if (!empty($admin['reset_otp_last_sent_at'])) {
        $lastSent = strtotime($admin['reset_otp_last_sent_at']);
        if ($lastSent !== false && (time() - $lastSent) < 60) {
            add_flash('success', 'If that email is associated with an admin account, a code was recently sent. Please check your inbox or try again in a minute.');
            header('Location: forgot_password.php');
            exit;
        }
    }

    $otp = (string)random_int(100000, 999999);
    $verifyUrl = (function (): string {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return "{$scheme}://{$host}/admin/verify_otp.php";
    })();

    $toName = $admin['full_name'] ?: $admin['username'];
    $emailSent = send_reset_otp_email($email, $admin['username'], $otp, $verifyUrl, $toName);

    if (!$emailSent) {
        add_flash('error', 'We could not send the verification code right now. Please try again later.');
        header('Location: forgot_password.php');
        exit;
    }

    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutes

    $update = $conn->prepare("
        UPDATE admins
        SET reset_otp_hash = ?, reset_otp_expires_at = ?, reset_otp_attempts = 0, reset_otp_last_sent_at = NOW()
        WHERE id = ?
    ");
    if ($update) {
        $update->bind_param('ssi', $otpHash, $expiresAt, $admin['id']);
        $update->execute();
        $update->close();
    } else {
        add_flash('error', 'Unable to save the verification code. Please try again.');
        header('Location: forgot_password.php');
        exit;
    }

    $_SESSION['reset_admin_id'] = (int)$admin['id'];
    $_SESSION['reset_email'] = $email;
    unset($_SESSION['otp_verified']);

    add_flash('success', 'OTP sent. Please check your email.');
    header('Location: verify_otp.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - PUP Biñan Admin</title>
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
            <h1>Forgot Password</h1>
            <p class="auth-card__subtitle">Enter your admin email to receive a one-time code.</p>

            <?php if ($flashError): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($flashError); ?></div>
            <?php elseif ($flashSuccess): ?>
                <div class="alert alert--success"><?php echo htmlspecialchars($flashSuccess); ?></div>
            <?php endif; ?>

            <form method="post" class="form" action="forgot_password.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">

                <label for="email">EMAIL ADDRESS</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    required
                    autocomplete="email"
                    placeholder="admin@example.com"
                >

                <p style="color: var(--muted); font-size: 15px; line-height: 1.6; margin-bottom: 16px;">
                    We'll email a 6-digit code that expires in 10 minutes. For your security, you'll see a generic confirmation even if the email is not registered.
                </p>

                <button type="submit" class="btn btn--primary" style="width: 100%; padding: 14px; font-size: 16px; font-weight: 600;">
                    <i class="fa-solid fa-envelope" style="margin-right: 8px;"></i>
                    Send Verification Code
                </button>
            </form>

            <div style="margin-top: 24px; text-align: center;">
                <a href="login.php" class="auth-card__footer-link">
                    <i class="fa-solid fa-arrow-left" style="margin-right: 6px;"></i>
                    Back to login
                </a>
            </div>

            <div class="auth-card__footer">
                <p style="margin: 0;">For authorized personnel only.</p>
            </div>
        </section>
    </main>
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
