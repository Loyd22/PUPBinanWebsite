<?php
/**
 * Freedom Wall API - Save Post
 * Receives Freedom Wall form submissions and saves to database
 */

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Database connection
require_once '../DATAANALYTICS/db.php';

// Get form data
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$ipAddress = $_SERVER['REMOTE_ADDR'];

// Validate message
if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit;
}

if (strlen($message) > 250) {
    echo json_encode(['success' => false, 'message' => 'Message exceeds 250 character limit']);
    exit;
}

// Profanity filter (same as frontend)
$profanityWords = [
    // Profanity & Vulgar Language
    'damn', 'hell', 'crap', 'pissed', 'piss', 'ass', 'bastard', 'bitch', 'dammit',
    'freaking', 'friggin', 'cunt', 'dick', 'bullshit',
    'puke', 'bayag', 'putang', 'pucha', 'puta', 'tapos', 'sira ulo', 'putol',
    'kunting', 'leche', 'ampota', 'sarap',
    
    // Abuse & Harassment
    'stupid', 'dumb', 'idiot', 'retard', 'moron', 'loser', 'trash', 'scumbag',
    'pathetic', 'worthless', 'useless', 'asshole', 'jerk',
    'tanga', 'bobo', 'inutil', 'tarantado', 'gago', 'ulol', 'tatanga', 'bobong',
    'buang', 'kopong', 'tangang', 'tuwang', 'bumbaon', 'basura',
    
    // Hate Speech & Discrimination
    'racist', 'sexist', 'homophobic', 'transphobic', 'ableist', 'discriminatory',
    'prejudiced', 'bigot', 'hateful',
    'dilawan', 'dutertard', 'bayaran', 'mangmang', 'babayaran',
    
    // Sexual Content
    'porn', 'xxx', 'sex', 'cock', 'pussy', 'horny', 'boobs', 'naked',
    'kantutan', 'tite', 'pepe', 'burat', 'pakantot', 'gigil',
    'putakti', 'kantutan mo', 'titimonyo', 'pepeno',
    
    // Violence & Threats
    'kill', 'murder', 'rape', 'hurt', 'attack', 'beat', 'violent',
    'sampalin', 'bantayan', 'babagahin', 'sakyan', 'pukpukin', 'sirain',
    
    // Spam & Scams
    'bitcoin', 'crypto', 'forex', 'mlm', 'click here', 'buy now', 'limited time',
    'free money', 'guaranteed',
    
    // Drug References
    'cocaine', 'heroin', 'meth', 'weed', 'pot', 'crack', 'acid', 'molly',
    'shabu', 'alak', 'ligtas',
    
    // Policy Violations
    'external link', 'email spam', 'commercial', 'advertisement'
];

$messageLower = strtolower($message);
$isFlagged = false;
$flaggedReason = '';

// Check for profanity using word boundaries
foreach ($profanityWords as $word) {
    // Use word boundaries (\b) to match whole words only
    // This prevents 'hello' from matching 'hell'
    $pattern = '/\\b' . preg_quote(strtolower($word), '/') . '\\b/i';
    if (preg_match($pattern, $messageLower)) {
        $isFlagged = true;
        $flaggedReason = 'Contains inappropriate content: ' . htmlspecialchars($word);
        break;
    }
}

try {
    // Prepare and execute insert statement
    $stmt = $conn->prepare("
        INSERT INTO freedom_wall_posts 
        (message, ip_address, is_flagged, flagged_reason, is_approved) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $isFlaggedValue = $isFlagged ? 1 : 0;
    $isApproved = 0;
    
    // Bind parameters
    // s = string, i = integer
    $stmt->bind_param('ssisi', $message, $ipAddress, $isFlaggedValue, $flaggedReason, $isApproved);
    
    // Execute
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $postId = $stmt->insert_id;
    $stmt->close();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => $isFlagged ? 'Post submitted and flagged for review. Pending admin approval.' : 'Post submitted successfully. Pending admin approval.',
        'postId' => $postId,
        'flagged' => $isFlagged,
        'flaggedReason' => $flaggedReason
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error saving post: ' . $e->getMessage()
    ]);
}
?>
