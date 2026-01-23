<?php
declare(strict_types=1);

$pageTitle = 'Change Password';
$currentSection = 'change_password';

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$adminId = get_current_admin_id($conn);
if ($adminId === null) {
    header('Location: login.php');
    exit;
}

$csrfToken = get_csrf_token();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
        add_flash('error', 'Invalid request token. Please try again.');
        header('Location: change_password.php');
        exit;
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($newPassword === '' || $confirmPassword === '' || $currentPassword === '') {
        $error = 'All fields are required.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } elseif (strlen($newPassword) < 12) {
        $error = 'Password must be at least 12 characters long.';
    }

    if ($error === null) {
        $stmt = $conn->prepare("SELECT password_hash FROM admins WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $adminId);
            $stmt->execute();
            $stmt->bind_result($passwordHash);
            $found = $stmt->fetch();
            $stmt->close();

            if (!$found) {
                $error = 'Unable to load your account.';
            } elseif (!password_verify($currentPassword, $passwordHash)) {
                $error = 'Current password is incorrect.';
            } elseif (password_verify($newPassword, $passwordHash)) {
                $error = 'New password must be different from the current password.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE admins SET password_hash = ?, must_change_password = 0, temp_password_created_at = NULL WHERE id = ?");
                if ($update) {
                    $update->bind_param('si', $newHash, $adminId);
                    $update->execute();
                    $update->close();

                    $_SESSION['must_change_password'] = 0;
                    add_flash('success', 'Password updated successfully.');
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Unable to update password. Please try again.';
                }
            }
        } else {
            $error = 'Unable to update password. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h2>Change Password</h2>
    <p style="color: var(--muted); margin-top: -4px;">Enter your current password, then choose a new one.</p>

    <?php if ($error): ?>
        <div class="alert alert--error"><?php echo htmlspecialchars($error, ENT_QUOTES); ?></div>
    <?php endif; ?>

    <form method="post" class="form" action="change_password.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">

        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">

        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required autocomplete="new-password" minlength="12">

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">

        <small style="color: var(--muted); margin-top: -6px;">
            Use at least 12 characters with a mix of letters, numbers, and symbols.
        </small>

        <button type="submit" class="btn btn--primary" style="margin-top: 12px;">Update Password</button>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
