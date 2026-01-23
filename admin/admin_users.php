<?php
declare(strict_types=1);

$pageTitle = 'Admin Users';
$currentSection = 'admin_users';

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

require_super_admin();

$currentAdminId = get_current_admin_id($conn);
$csrfToken = get_csrf_token();

function admin_login_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $host ? "{$scheme}://{$host}/admin/login.php" : '/admin/login.php';
}

$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
        add_flash('error', 'Invalid request token. Please try again.');
        header('Location: admin_users.php');
        exit;
    }

    $action = $_POST['action'] ?? 'save_admin';

    try {
        if ($action === 'save_admin') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
            $username = trim($_POST['username'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = trim($_POST['role'] ?? 'content_admin');

            if ($username === '' || $fullName === '' || $email === '') {
                add_flash('error', 'Username, full name, and email are required.');
                header('Location: admin_users.php' . ($id ? '?id=' . $id : ''));
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                add_flash('error', 'Please provide a valid email address.');
                header('Location: admin_users.php' . ($id ? '?id=' . $id : ''));
                exit;
            }

            $existingAdmin = null;
            if ($id) {
                $stmt = $conn->prepare("SELECT id, role FROM admins WHERE id = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $existingAdmin = $result->fetch_assoc();
                    $stmt->close();
                }

                if (!$existingAdmin) {
                    add_flash('error', 'Admin user not found.');
                    header('Location: admin_users.php');
                    exit;
                }
            }

            $isEditingSuperAdmin = $existingAdmin && $existingAdmin['role'] === 'super_admin';
            if ($isEditingSuperAdmin) {
                $role = 'super_admin';
            } elseif (!in_array($role, ['super_admin', 'content_admin'], true)) {
                $role = 'content_admin';
            }

            // Prevent creating a second super admin
            if (!$isEditingSuperAdmin && $role === 'super_admin') {
                $sql = "SELECT COUNT(*) as count FROM admins WHERE role = 'super_admin'";
                if ($id) {
                    $sql .= " AND id != ?";
                }

                $checkSuperAdminStmt = $conn->prepare($sql);
                if ($checkSuperAdminStmt) {
                    if ($id) {
                        $checkSuperAdminStmt->bind_param('i', $id);
                    }
                    $checkSuperAdminStmt->execute();
                    $result = $checkSuperAdminStmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        if ((int)$row['count'] > 0) {
                            $checkSuperAdminStmt->close();
                            add_flash('error', 'Cannot create another Super Admin. There can only be one.');
                            header('Location: admin_users.php' . ($id ? '?id=' . $id : ''));
                            exit;
                        }
                    }
                    $checkSuperAdminStmt->close();
                }
            }

            // Username uniqueness
            $checkUsernameSql = "SELECT id FROM admins WHERE username = ?";
            $checkUsernameSql .= $id ? " AND id != ?" : "";
            $checkUsernameStmt = $conn->prepare($checkUsernameSql);
            if ($checkUsernameStmt) {
                if ($id) {
                    $checkUsernameStmt->bind_param('si', $username, $id);
                } else {
                    $checkUsernameStmt->bind_param('s', $username);
                }
                $checkUsernameStmt->execute();
                $checkResult = $checkUsernameStmt->get_result();
                if ($checkResult->num_rows > 0) {
                    $checkUsernameStmt->close();
                    add_flash('error', 'Username already exists.');
                    header('Location: admin_users.php' . ($id ? '?id=' . $id : ''));
                    exit;
                }
                $checkUsernameStmt->close();
            }

            // Email uniqueness
            $checkEmailSql = "SELECT id FROM admins WHERE email = ?";
            $checkEmailSql .= $id ? " AND id != ?" : "";
            $checkEmailStmt = $conn->prepare($checkEmailSql);
            if ($checkEmailStmt) {
                if ($id) {
                    $checkEmailStmt->bind_param('si', $email, $id);
                } else {
                    $checkEmailStmt->bind_param('s', $email);
                }
                $checkEmailStmt->execute();
                $checkResult = $checkEmailStmt->get_result();
                if ($checkResult->num_rows > 0) {
                    $checkEmailStmt->close();
                    add_flash('error', 'An account with this email already exists.');
                    header('Location: admin_users.php' . ($id ? '?id=' . $id : ''));
                    exit;
                }
                $checkEmailStmt->close();
            }

            if ($id) {
            $stmt = $conn->prepare("UPDATE admins SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('ssssi', $username, $fullName, $email, $role, $id);
                $stmt->execute();
                $stmt->close();
                add_flash('success', 'Admin user updated.');
            } else {
                throw new mysqli_sql_exception('Failed to update admin user.');
            }
            header('Location: admin_users.php');
            exit;
        }

        // Create new admin with generated password
        $tempPassword = generate_temp_password();
        $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO admins (username, password_hash, full_name, email, role, must_change_password, temp_password_created_at, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())");
        if ($stmt) {
            $stmt->bind_param('sssss', $username, $passwordHash, $fullName, $email, $role);
            if ($stmt->execute()) {
                $loginUrl = admin_login_url();
                $emailSent = send_temp_password_email(
                    $email,
                    $username,
                    $tempPassword,
                    $loginUrl,
                    $fullName ?: $username,
                    'Your PUPBC Admin account'
                );

                if ($emailSent) {
                    add_flash('success', 'Admin created and a temporary password was emailed.');
                } else {
                    add_flash('error', 'Admin created, but email delivery failed. Please verify SMTP settings, then use "Reset password" to send a new temporary password.');
                }
            } else {
                throw new mysqli_sql_exception('Failed to create admin user.');
            }
            $stmt->close();
        } else {
            throw new mysqli_sql_exception('Failed to create admin user.');
        }

            header('Location: admin_users.php');
            exit;
        } elseif ($action === 'reset_password') {
            $targetId = (int)($_POST['admin_id'] ?? 0);
            if ($targetId <= 0) {
                add_flash('error', 'Invalid admin selected.');
                header('Location: admin_users.php');
                exit;
            }

            $targetAdmin = null;
            $stmt = $conn->prepare("SELECT id, username, full_name, email FROM admins WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $targetId);
                $stmt->execute();
                $result = $stmt->get_result();
                $targetAdmin = $result->fetch_assoc();
                $stmt->close();
            } else {
                throw new mysqli_sql_exception('Failed to load admin user.');
            }

            if (!$targetAdmin) {
                add_flash('error', 'Admin user not found.');
                header('Location: admin_users.php');
                exit;
            }

            if (empty($targetAdmin['email'])) {
                add_flash('error', 'Cannot reset password because the user has no email on file.');
                header('Location: admin_users.php');
                exit;
            }

            $tempPassword = generate_temp_password();
            $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

            $updateStmt = $conn->prepare("UPDATE admins SET password_hash = ?, must_change_password = 1, temp_password_created_at = NOW() WHERE id = ?");
            if ($updateStmt) {
                $updateStmt->bind_param('si', $passwordHash, $targetId);
                $updateStmt->execute();
                $updateStmt->close();

                $emailSent = send_temp_password_email(
                    $targetAdmin['email'],
                    $targetAdmin['username'],
                    $tempPassword,
                    admin_login_url(),
                    $targetAdmin['full_name'] ?: $targetAdmin['username'],
                    'PUPBC Admin password reset'
                );

                if ($emailSent) {
                    add_flash('success', 'Temporary password sent to ' . $targetAdmin['email'] . '.');
                } else {
                    add_flash('error', 'Password reset but email delivery failed. Please check SMTP settings and try again.');
                }
            } else {
                throw new mysqli_sql_exception('Failed to reset password.');
            }

            header('Location: admin_users.php');
            exit;
        } elseif ($action === 'delete_admin') {
            $deleteId = (int)($_POST['admin_id'] ?? 0);

            if ($deleteId <= 0) {
                add_flash('error', 'Invalid admin selected.');
                header('Location: admin_users.php');
                exit;
            }

            if ($deleteId === $currentAdminId) {
                add_flash('error', 'You cannot delete your own account.');
                header('Location: admin_users.php');
                exit;
            }

            $checkRoleStmt = $conn->prepare("SELECT role FROM admins WHERE id = ? LIMIT 1");
            if ($checkRoleStmt) {
                $checkRoleStmt->bind_param('i', $deleteId);
                $checkRoleStmt->execute();
                $roleResult = $checkRoleStmt->get_result();
                $roleRow = $roleResult->fetch_assoc();
                $checkRoleStmt->close();

                if (!$roleRow) {
                    add_flash('error', 'Admin user not found.');
                    header('Location: admin_users.php');
                    exit;
                }

                if ($roleRow['role'] === 'super_admin') {
                    add_flash('error', 'Super Admin cannot be deleted.');
                    header('Location: admin_users.php');
                    exit;
                }
            }

            $deleteStmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            if ($deleteStmt) {
                $deleteStmt->bind_param('i', $deleteId);
                $deleteStmt->execute();
                $deleteStmt->close();
                add_flash('success', 'Admin user deleted.');
            } else {
                throw new mysqli_sql_exception('Failed to delete admin user.');
            }

            header('Location: admin_users.php');
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        add_flash('error', 'Unable to save changes. Please try again.');
        header('Location: admin_users.php');
        exit;
    }
}

// Load admin for edit
if (isset($_GET['id'])) {
    $adminId = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, username, full_name, email, role FROM admins WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $result = $stmt->get_result();
        $editing = $result->fetch_assoc();
        $stmt->close();

        if (!$editing) {
            add_flash('error', 'Admin user not found.');
            header('Location: admin_users.php');
            exit;
        }
    }
}

// List all admins
$admins = $conn->query("
    SELECT id, username, full_name, email, role, last_login, created_at, must_change_password
    FROM admins
    ORDER BY created_at DESC
");

// Check if super admin exists (for UI purposes)
$superAdminExists = false;
$superAdminCheck = $conn->query("SELECT COUNT(*) as count FROM admins WHERE role = 'super_admin'");
if ($superAdminCheck) {
    $superAdminRow = $superAdminCheck->fetch_assoc();
    $superAdminExists = (int)$superAdminRow['count'] > 0;
    $superAdminCheck->free();
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h2><?php echo $editing ? 'Edit Admin User' : 'Create Admin User'; ?></h2>
    <p style="margin-top: -4px; color: var(--muted);">
        Temporary passwords are generated automatically and emailed to the admin. They must change it on first login.
    </p>
    <form method="post" action="admin_users.php" class="form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">
        <input type="hidden" name="action" value="save_admin">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?php echo (int)$editing['id']; ?>">
        <?php endif; ?>

        <label for="username">Username <span style="color: red;">*</span></label>
        <input type="text" id="username" name="username"
               value="<?php echo htmlspecialchars($editing['username'] ?? '', ENT_QUOTES); ?>" required>

        <label for="full_name">Full Name <span style="color: red;">*</span></label>
        <input type="text" id="full_name" name="full_name"
               value="<?php echo htmlspecialchars($editing['full_name'] ?? '', ENT_QUOTES); ?>" required>

        <label for="email">Email <span style="color: red;">*</span></label>
        <input type="email" id="email" name="email" required
               value="<?php echo htmlspecialchars($editing['email'] ?? '', ENT_QUOTES); ?>">

        <?php
        $isSuperAdmin = isset($editing['role']) && $editing['role'] === 'super_admin';
        if ($isSuperAdmin):
        ?>
            <label>Role</label>
            <input type="text" value="Super Admin" readonly
                   style="background-color: #f5f5f5; cursor: not-allowed; color: var(--maroon); font-weight: 600;">
            <input type="hidden" name="role" value="super_admin">
            <small style="color: var(--muted);">Super Admin role cannot be changed.</small>
        <?php else: ?>
            <label for="role">Role <span style="color: red;">*</span></label>
            <select id="role" name="role" required>
                <option value="content_admin" <?php echo ($editing['role'] ?? 'content_admin') === 'content_admin' ? 'selected' : ''; ?>>Admin</option>
                <?php if (!$superAdminExists || (isset($editing['role']) && $editing['role'] === 'super_admin')): ?>
                    <option value="super_admin" <?php echo ($editing['role'] ?? '') === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                <?php else: ?>
                    <option value="super_admin" disabled>Super Admin (Already exists - only one allowed)</option>
                <?php endif; ?>
            </select>
            <?php if ($superAdminExists && !isset($editing['role'])): ?>
                <small style="color: var(--muted);">Super Admin already exists. Only one Super Admin is allowed.</small>
            <?php endif; ?>
        <?php endif; ?>

        <p style="margin: 8px 0 0; color: var(--muted); font-size: 0.9rem;">
            A strong temporary password will be generated and emailed on creation. Super Admins can also trigger a reset below.
        </p>

        <button type="submit" class="btn btn--primary">
            <?php echo $editing ? 'Update Admin User' : 'Create Admin User'; ?>
        </button>
        <?php if ($editing): ?>
            <a class="btn btn--secondary" href="admin_users.php">Cancel</a>
        <?php endif; ?>
    </form>
</section>

<section class="card">
    <h2>Existing Admin Users</h2>
    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Password Status</th>
                <th>Last Login</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($admins && $admins->num_rows > 0): ?>
                <?php while ($row = $admins->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?></td>
                        <td><?php echo htmlspecialchars($row['full_name'], ENT_QUOTES); ?></td>
                        <td><?php echo htmlspecialchars($row['email'] ?: '—', ENT_QUOTES); ?></td>
                        <td>
                            <span style="display: inline-block; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.85rem; background: <?php echo $row['role'] === 'super_admin' ? '#7a0019' : '#f3b233'; ?>; color: white;">
                                <?php echo htmlspecialchars($row['role'] === 'super_admin' ? 'Super Admin' : 'Admin', ENT_QUOTES); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int)$row['must_change_password'] === 1): ?>
                                <span style="color: #b30000; font-weight: 600;">Change required</span>
                            <?php else: ?>
                                <span style="color: #2f8f46; font-weight: 600;">OK</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $row['last_login']
                                ? htmlspecialchars(date('M j, Y g:i A', strtotime($row['last_login'])), ENT_QUOTES)
                                : 'Never'; ?></td>
                        <td><?php echo htmlspecialchars(date('M j, Y', strtotime($row['created_at'])), ENT_QUOTES); ?></td>
                        <td class="table-actions">
                            <a class="btn btn--small" href="admin_users.php?id=<?php echo (int)$row['id']; ?>">Edit</a>

                            <form method="post" action="admin_users.php" style="display: inline-block;" onsubmit="return confirm('Reset password for this admin? A new temporary password will be emailed.');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="admin_id" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" class="btn btn--small">Reset PW</button>
                            </form>

                            <?php if ($row['id'] != $currentAdminId && $row['role'] !== 'super_admin'): ?>
                                <form method="post" action="admin_users.php" style="display: inline-block;" onsubmit="return confirm('Delete this admin user? This action cannot be undone.');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>">
                                    <input type="hidden" name="action" value="delete_admin">
                                    <input type="hidden" name="admin_id" value="<?php echo (int)$row['id']; ?>">
                                    <button type="submit" class="btn btn--small btn--danger">Delete</button>
                                </form>
                            <?php elseif ($row['id'] == $currentAdminId): ?>
                                <span style="color: var(--muted); font-size: 0.85rem;">Current user</span>
                            <?php elseif ($row['role'] === 'super_admin'): ?>
                                <span style="color: var(--muted); font-size: 0.85rem;">Cannot delete Super Admin</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8">No admin users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
