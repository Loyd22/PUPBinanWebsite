<?php
/**
 * Freedom Wall API - Get Posts
 * Fetches approved Freedom Wall posts from database
 */

header('Content-Type: application/json');

// Database connection
require_once '../DATAANALYTICS/db.php';

try {
    // Purge posts from prior months
    $cleanup = "DELETE FROM freedom_wall_posts WHERE posted_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')";
    if (!$conn->query($cleanup)) {
        throw new Exception('Cleanup failed: ' . $conn->error);
    }

    // Fetch only approved, non-deleted posts posted within the current month
    $query = "SELECT id, message, posted_at 
              FROM freedom_wall_posts 
              WHERE is_approved = 1
              AND deleted_by_admin IS NULL 
              AND is_flagged = 0
              AND posted_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
              ORDER BY posted_at DESC 
              LIMIT 50";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $posts = [];
    while ($row = $result->fetch_assoc()) {
        $posts[] = [
            'id' => (int)$row['id'],
            'message' => $row['message'],
            'posted_at' => $row['posted_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'posts' => $posts
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching posts: ' . $e->getMessage()
    ]);
}
?>
