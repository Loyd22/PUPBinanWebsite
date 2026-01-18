<?php
declare(strict_types=1);

$pageTitle = 'Freedom Wall Moderation';
$currentSection = 'freedom-wall';

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$canEditFreedomWall = is_super_admin() || is_content_admin();

// Load database connection
require_once __DIR__ . '/../DATAANALYTICS/db.php';

// Auto-remove posts older than current month
try {
    $cleanupStmt = $conn->prepare("DELETE FROM freedom_wall_posts WHERE posted_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    if ($cleanupStmt) {
        $cleanupStmt->execute();
        $cleanupStmt->close();
    }
} catch (Exception $e) {
    // Allow page to proceed even if cleanup fails
}

// Initialize variables
$filterBy = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$message = '';
$messageType = '';

// Valid filter and sort options
$validFilters = ['all', 'approved', 'pending', 'deleted'];
$validSorts = ['recent', 'oldest', 'flagged-first'];

// Validate inputs
if (!in_array($filterBy, $validFilters)) {
    $filterBy = 'all';
}
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'recent';
}

// Handle moderation actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $postId = intval($_POST['post_id']);
    $adminId = $_SESSION['admin_id'];

    if ($_POST['action'] === 'delete') {
        $reason = trim($_POST['reason']);
        
        try {
            $deleteStmt = $conn->prepare("
                UPDATE freedom_wall_posts 
                SET deleted_by_admin = ?, 
                    deleted_at = NOW(), 
                    admin_notes = ? 
                WHERE id = ?
            ");
            $deleteStmt->bind_param('isi', $adminId, $reason, $postId);
            $deleteStmt->execute();
            
            if ($deleteStmt->affected_rows > 0) {
                $message = "Post deleted successfully.";
                $messageType = 'success';
            } else {
                $message = "Post not found.";
                $messageType = 'error';
            }
            $deleteStmt->close();
        } catch (Exception $e) {
            $message = "Error deleting post: " . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($_POST['action'] === 'edit') {
        if (!$canEditFreedomWall) {
            $message = "You do not have permission to edit posts.";
            $messageType = 'error';
        } else {
            $newMessage = isset($_POST['message']) ? trim($_POST['message']) : '';

            if ($newMessage === '') {
                $message = "Message cannot be empty.";
                $messageType = 'error';
            } elseif (strlen($newMessage) > 250) {
                $message = "Message exceeds 250 character limit.";
                $messageType = 'error';
            } else {
                try {
                    $editStmt = $conn->prepare("
                        UPDATE freedom_wall_posts
                        SET message = ?, is_flagged = 0, flagged_reason = NULL, edited_by_admin = ?, edited_at = NOW()
                        WHERE id = ? AND deleted_by_admin IS NULL
                    ");
                    $editStmt->bind_param('sii', $newMessage, $adminId, $postId);
                    $editStmt->execute();

                    if ($editStmt->affected_rows > 0) {
                        $message = "Post updated successfully.";
                        $messageType = 'success';
                    } else {
                        $message = "Post not found or cannot be edited.";
                        $messageType = 'error';
                    }
                    $editStmt->close();
                } catch (Exception $e) {
                    $message = "Error updating post: " . $e->getMessage();
                    $messageType = 'error';
                }
            }
        }
    } elseif ($_POST['action'] === 'approve') {
        try {
            $setClauses = ["is_approved = 1"];
            $bindTypes = '';
            $bindValues = [];

            $approvedByColumn = $conn->query("SHOW COLUMNS FROM freedom_wall_posts LIKE 'approved_by_admin'");
            if ($approvedByColumn && $approvedByColumn->num_rows > 0) {
                $setClauses[] = "approved_by_admin = ?";
                $bindTypes .= 'i';
                $bindValues[] = $adminId;
            }
            if ($approvedByColumn instanceof mysqli_result) {
                $approvedByColumn->free();
            }

            $approvedAtColumn = $conn->query("SHOW COLUMNS FROM freedom_wall_posts LIKE 'approved_at'");
            if ($approvedAtColumn && $approvedAtColumn->num_rows > 0) {
                $setClauses[] = "approved_at = NOW()";
            }
            if ($approvedAtColumn instanceof mysqli_result) {
                $approvedAtColumn->free();
            }

            $sql = "
                UPDATE freedom_wall_posts
                SET " . implode(', ', $setClauses) . "
                WHERE id = ?
                AND deleted_by_admin IS NULL
                AND is_approved = 0
            ";

            $bindTypes .= 'i';
            $bindValues[] = $postId;

            $approveStmt = $conn->prepare($sql);
            if (!$approveStmt) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }
            $approveStmt->bind_param($bindTypes, ...$bindValues);
            $approveStmt->execute();

            if ($approveStmt->affected_rows > 0) {
                $message = "Post approved successfully.";
                $messageType = 'success';
            } else {
                $message = "Post not found or already processed.";
                $messageType = 'error';
            }
            $approveStmt->close();
        } catch (Exception $e) {
            $message = "Error approving post: " . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Build query based on filters
$query = "SELECT * FROM freedom_wall_posts WHERE posted_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";

switch ($filterBy) {
    case 'approved':
        $query .= " AND deleted_by_admin IS NULL AND is_flagged = FALSE AND is_approved = 1";
        break;
    case 'pending':
        $query .= " AND is_approved = 0 AND deleted_by_admin IS NULL";
        break;
    case 'deleted':
        $query .= " AND deleted_by_admin IS NOT NULL";
        break;
}

// Add sorting
switch ($sortBy) {
    case 'oldest':
        $query .= " ORDER BY posted_at ASC";
        break;
    case 'flagged-first':
        $query .= " ORDER BY is_flagged DESC, posted_at DESC";
        break;
    case 'recent':
    default:
        $query .= " ORDER BY posted_at DESC";
        break;
}

// Add pagination
$postsPerPage = 20;
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($currentPage - 1) * $postsPerPage;

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM freedom_wall_posts WHERE posted_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
if ($filterBy === 'approved') {
    $countQuery .= " AND deleted_by_admin IS NULL AND is_flagged = FALSE AND is_approved = 1";
} elseif ($filterBy === 'pending') {
    $countQuery .= " AND is_approved = 0 AND deleted_by_admin IS NULL";
} elseif ($filterBy === 'deleted') {
    $countQuery .= " AND deleted_by_admin IS NOT NULL";
}

$countResult = $conn->query($countQuery);
$totalPosts = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalPosts / $postsPerPage);

// Fetch posts
$query .= " LIMIT " . $postsPerPage . " OFFSET " . $offset;
$result = $conn->query($query);

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .fw-controls {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: center;
        background: white;
        padding: 15px 20px;
        border-radius: 6px;
        border: 1px solid #ddd;
        margin-bottom: 20px;
    }

    .fw-control-group {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .fw-control-group label {
        font-weight: 600;
        font-size: 13px;
        color: #555;
    }

    .fw-control-group select {
        padding: 6px 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 13px;
        cursor: pointer;
        background-color: white;
    }

    .fw-stats {
        display: flex;
        gap: 15px;
        margin-left: auto;
    }

    .fw-stat-item {
        text-align: center;
        padding: 8px 12px;
        background-color: #f5f5f5;
        border-radius: 4px;
        border-left: 3px solid #8B0000;
    }

    .fw-stat-item .number {
        font-size: 18px;
        font-weight: bold;
        color: #8B0000;
    }

    .fw-stat-item .label {
        font-size: 11px;
        color: #777;
        margin-top: 3px;
    }

    .fw-message {
        padding: 12px 16px;
        border-radius: 4px;
        display: none;
        border-left: 4px solid #28a745;
        margin-bottom: 20px;
    }

    .fw-message.success {
        background-color: #d4edda;
        color: #155724;
        border-left-color: #28a745;
        display: block;
    }

    .fw-message.error {
        background-color: #f8d7da;
        color: #721c24;
        border-left-color: #dc3545;
        display: block;
    }

    .fw-posts {
        display: grid;
        gap: 15px;
    }

    .fw-post-card {
        background: white;
        border-radius: 6px;
        padding: 16px;
        border: 1px solid #ddd;
        border-left: 4px solid #FFD700;
        transition: all 0.3s ease;
    }

    .fw-post-card:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    .fw-post-card.flagged {
        border-left-color: #ff9800;
        background-color: #fffbf0;
    }

    .fw-post-card.deleted {
        border-left-color: #d32f2f;
        background-color: #ffebee;
        opacity: 0.75;
    }

    .fw-post-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 12px;
        flex-wrap: wrap;
        gap: 10px;
    }

    .fw-post-time {
        font-size: 12px;
        color: #999;
    }

    .fw-status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 16px;
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .fw-status-badge.deleted {
        background-color: #ffcdd2;
        color: #b71c1c;
    }

    .fw-status-badge.flagged {
        background-color: #ffe0b2;
        color: #e65100;
    }

    .fw-status-badge.approved {
        background-color: #c8e6c9;
        color: #1b5e20;
    }

    .fw-status-badge.pending {
        background-color: #e0e7ff;
        color: #1e3a8a;
    }
    .fw-post-content {
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 12px;
        word-break: break-word;
        color: #333;
    }

    .fw-post-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        font-size: 11px;
        color: #666;
        padding: 10px 0;
        border-top: 1px solid #eee;
        border-bottom: 1px solid #eee;
        margin-bottom: 12px;
    }

    .fw-meta-item {
        display: flex;
        justify-content: space-between;
    }

    .fw-meta-label {
        font-weight: 600;
        color: #555;
    }

    .fw-deletion-info {
        background-color: #f5f5f5;
        padding: 10px;
        border-radius: 4px;
        margin-bottom: 12px;
        font-size: 12px;
        border-left: 3px solid #d32f2f;
    }

    .fw-deletion-info strong {
        color: #d32f2f;
    }

    .fw-delete-form {
        display: none;
        margin-top: 12px;
        padding: 12px;
        background-color: #f5f5f5;
        border-radius: 4px;
    }

    .fw-delete-form.show {
        display: block;
    }

    .fw-delete-form textarea {
        width: 100%;
        min-height: 50px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-family: Arial, sans-serif;
        font-size: 12px;
        margin-bottom: 8px;
        resize: vertical;
    }

    .fw-delete-form button {
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-right: 8px;
    }

    .fw-delete-form .btn-delete {
        background-color: #d32f2f;
        color: white;
    }

    .fw-delete-form .btn-delete:hover {
        background-color: #b71c1c;
    }

    .fw-delete-form .btn-cancel {
        background-color: #999;
        color: white;
    }

    .fw-delete-form .btn-cancel:hover {
        background-color: #777;
    }

    .fw-edit-form {
        display: none;
        margin-top: 12px;
        padding: 12px;
        background-color: #f5f5f5;
        border-radius: 4px;
    }

    .fw-edit-form.show {
        display: block;
    }

    .fw-edit-form textarea {
        width: 100%;
        min-height: 50px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-family: Arial, sans-serif;
        font-size: 12px;
        margin-bottom: 8px;
        resize: vertical;
    }

    .fw-edit-form .btn-save {
        background-color: #1976d2;
        color: white;
    }

    .fw-edit-form .btn-save:hover {
        background-color: #125a9c;
    }

    .fw-edit-form .btn-cancel {
        background-color: #999;
        color: white;
    }

    .fw-edit-form .btn-cancel:hover {
        background-color: #777;
    }

    .fw-post-actions {
        display: flex;
        gap: 8px;
    }

    .btn-approve {
        background-color: #2e7d32;
        color: white;
        border: none;
        padding: 6px 12px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-approve:hover {
        background-color: #1b5e20;
    }

    .btn-toggle-delete {
        background-color: #ff9800;
        color: white;
        border: none;
        padding: 6px 12px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-toggle-delete:hover {
        background-color: #e65100;
    }

    .fw-pagination {
        display: flex;
        justify-content: center;
        gap: 5px;
        margin-top: 20px;
    }

    .fw-pagination a,
    .fw-pagination span {
        padding: 6px 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        text-decoration: none;
        color: #8B0000;
        font-size: 13px;
        cursor: pointer;
    }

    .fw-pagination a:hover {
        background-color: #8B0000;
        color: white;
    }

    .fw-pagination .current {
        background-color: #8B0000;
        color: white;
        border-color: #8B0000;
    }

    .fw-empty-state {
        text-align: center;
        padding: 40px 20px;
        background: white;
        border-radius: 6px;
        border: 1px solid #ddd;
        color: #999;
    }
</style>

<h1>Freedom Wall Moderation</h1>

<?php if (!empty($message)): ?>
    <div class="fw-message <?php echo htmlspecialchars($messageType); ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="fw-controls">
    <div class="fw-control-group">
        <label for="filterSelect">Filter:</label>
        <select id="filterSelect" onchange="updateFilter(this.value)">
            <option value="all" <?php echo $filterBy === 'all' ? 'selected' : ''; ?>>All Posts</option>
            <option value="pending" <?php echo $filterBy === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
            <option value="approved" <?php echo $filterBy === 'approved' ? 'selected' : ''; ?>>Approved Posts</option>
            <option value="deleted" <?php echo $filterBy === 'deleted' ? 'selected' : ''; ?>>Deleted Posts</option>
        </select>
    </div>

    <div class="fw-control-group">
        <label for="sortSelect">Sort:</label>
        <select id="sortSelect" onchange="updateSort(this.value)">
            <option value="recent" <?php echo $sortBy === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
            <option value="oldest" <?php echo $sortBy === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
            <option value="flagged-first" <?php echo $sortBy === 'flagged-first' ? 'selected' : ''; ?>>Flagged First</option>
        </select>
    </div>

    <div class="fw-stats">
        <div class="fw-stat-item">
            <div class="number"><?php echo $totalPosts; ?></div>
            <div class="label">Posts</div>
        </div>
        <div class="fw-stat-item">
            <div class="number"><?php echo $currentPage; ?></div>
            <div class="label">Page <?php echo "/ $totalPages"; ?></div>
        </div>
    </div>
</div>

<?php if ($result && $result->num_rows > 0): ?>
    <div class="fw-posts">
        <?php while ($post = $result->fetch_assoc()): ?>
            <div class="fw-post-card <?php echo $post['is_flagged'] ? 'flagged' : ''; ?> <?php echo $post['deleted_by_admin'] ? 'deleted' : ''; ?>">
                <div class="fw-post-header">
                    <div class="fw-post-time">
                        <?php echo date('M d, Y - H:i', strtotime($post['posted_at'])); ?>
                    </div>
                    <div>
                        <?php if ($post['is_flagged']): ?>
                            <span class="fw-status-badge flagged">Flagged</span>
                        <?php endif; ?>
                        <?php if ($post['deleted_by_admin']): ?>
                            <span class="fw-status-badge deleted">Deleted</span>
                        <?php elseif (!$post['is_approved']): ?>
                            <span class="fw-status-badge pending">Pending</span>
                        <?php else: ?>
                            <span class="fw-status-badge approved">Approved</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="fw-post-content">
                    <?php echo htmlspecialchars($post['message']); ?>
                </div>

                <div class="fw-post-meta">
                    <div class="fw-meta-item">
                        <span class="fw-meta-label">IP Address:</span>
                        <span><?php echo htmlspecialchars($post['ip_address']); ?></span>
                    </div>
                    <?php if ($post['is_flagged']): ?>
                        <div class="fw-meta-item">
                            <span class="fw-meta-label">Flagged Reason:</span>
                            <span><?php echo htmlspecialchars(!empty($post['flagged_reason']) ? $post['flagged_reason'] : 'Auto-detected'); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="fw-meta-item">
                        <span class="fw-meta-label">Posted:</span>
                        <span><?php echo htmlspecialchars($post['posted_at']); ?></span>
                    </div>
                </div>

                <?php if ($post['deleted_by_admin']): ?>
                    <div class="fw-deletion-info">
                        <strong>Deleted by Admin ID:</strong> <?php echo htmlspecialchars($post['deleted_by_admin']); ?><br>
                        <strong>Deleted on:</strong> <?php echo htmlspecialchars($post['deleted_at']); ?><br>
                        <strong>Reason:</strong> <?php echo htmlspecialchars(isset($post['admin_notes']) ? $post['admin_notes'] : 'No reason provided'); ?>
                    </div>
                <?php else: ?>  
                    <div class="fw-post-actions">
                        <?php if ($canEditFreedomWall): ?>
                            <button class="btn-toggle-delete" onclick="toggleEditForm('edit-<?php echo $post['id']; ?>')">
                                Edit Post
                            </button>
                        <?php endif; ?>
                        <?php if (!$post['is_approved']): ?>
                            <form method="POST">
                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="btn-approve" name="action" value="approve">
                                    Approve
                                </button>
                            </form>
                        <?php endif; ?>
                        <button class="btn-toggle-delete" onclick="toggleDeleteForm('post-<?php echo $post['id']; ?>')">
                            Delete This Post
                        </button>
                    </div>

                    <form method="POST" class="fw-delete-form" id="post-<?php echo $post['id']; ?>">
                        <label for="reason-<?php echo $post['id']; ?>">Reason for deletion:</label>
                        <textarea 
                            id="reason-<?php echo $post['id']; ?>"
                            name="reason" 
                            placeholder="e.g., Contains profanity, Violates community guidelines"
                            required
                        ></textarea>
                        <button type="submit" class="btn-delete" name="action" value="delete">
                            Confirm Delete
                        </button>
                        <button type="button" class="btn-cancel" onclick="toggleDeleteForm('post-<?php echo $post['id']; ?>')">
                            Cancel
                        </button>
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                    </form>

                    <?php if ($canEditFreedomWall): ?>
                    <form method="POST" class="fw-edit-form" id="edit-<?php echo $post['id']; ?>">
                        <label for="edit-message-<?php echo $post['id']; ?>">Edit message:</label>
                        <textarea 
                            id="edit-message-<?php echo $post['id']; ?>"
                            name="message" 
                            maxlength="250"
                            required
                        ><?php echo htmlspecialchars($post['message']); ?></textarea>
                        <button type="submit" class="btn-save" name="action" value="edit">
                            Save Changes
                        </button>
                        <button type="button" class="btn-cancel" onclick="toggleEditForm('edit-<?php echo $post['id']; ?>')">
                            Cancel
                        </button>
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="fw-pagination">
            <?php if ($currentPage > 1): ?>
                <a href="?filter=<?php echo $filterBy; ?>&sort=<?php echo $sortBy; ?>&page=1">First</a>
                <a href="?filter=<?php echo $filterBy; ?>&sort=<?php echo $sortBy; ?>&page=<?php echo $currentPage - 1; ?>">Prev</a>
            <?php endif; ?>

            <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                <?php if ($i == $currentPage): ?>
                    <span class="current"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?filter=<?php echo $filterBy; ?>&sort=<?php echo $sortBy; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="?filter=<?php echo $filterBy; ?>&sort=<?php echo $sortBy; ?>&page=<?php echo $currentPage + 1; ?>">Next</a>
                <a href="?filter=<?php echo $filterBy; ?>&sort=<?php echo $sortBy; ?>&page=<?php echo $totalPages; ?>">Last</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="fw-empty-state">
        <h3>No posts found</h3>
        <p>There are no posts matching your filter and sort criteria.</p>
    </div>
<?php endif; ?>

<script>
    function updateFilter(value) {
        window.location.href = '?filter=' + encodeURIComponent(value) + '&sort=<?php echo $sortBy; ?>&page=1';
    }

    function updateSort(value) {
        window.location.href = '?filter=<?php echo $filterBy; ?>&sort=' + encodeURIComponent(value) + '&page=1';
    }

    function toggleDeleteForm(formId) {
        const form = document.getElementById(formId);
        form.classList.toggle('show');
        
        if (form.classList.contains('show')) {
            const textarea = form.querySelector('textarea');
            if (textarea) {
                textarea.focus();
            }
        }
    }

    function toggleEditForm(formId) {
        const form = document.getElementById(formId);
        form.classList.toggle('show');

        if (form.classList.contains('show')) {
            const textarea = form.querySelector('textarea');
            if (textarea) {
                textarea.focus();
                textarea.selectionStart = textarea.value.length;
                textarea.selectionEnd = textarea.value.length;
            }
        }
    }

    // Auto-hide message after 4 seconds
    const messageElement = document.querySelector('.fw-message');
    if (messageElement) {
        setTimeout(() => {
            messageElement.style.display = 'none';
        }, 4000);
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
