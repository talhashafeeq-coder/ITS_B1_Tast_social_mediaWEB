<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $post_id = intval($_POST['post_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    switch ($action) {
        case 'like':
        case 'heart':
        case 'angry':
        case 'laugh':
        case 'wow':
        case 'sad':
            $reaction_type = $action;
            
            // Check if user already reacted with this type
            $check_stmt = $conn->prepare("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ? AND reaction_type = ?");
            $check_stmt->bind_param("iis", $post_id, $user_id, $reaction_type);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Remove reaction
                $delete_stmt = $conn->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ? AND reaction_type = ?");
                $delete_stmt->bind_param("iis", $post_id, $user_id, $reaction_type);
                $delete_stmt->execute();
                $action_taken = 'removed';
            } else {
                // Remove any existing reaction from this user on this post
                $delete_old_stmt = $conn->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
                $delete_old_stmt->bind_param("ii", $post_id, $user_id);
                $delete_old_stmt->execute();
                
                // Add new reaction
                $insert_stmt = $conn->prepare("INSERT INTO post_likes (post_id, user_id, reaction_type) VALUES (?, ?, ?)");
                $insert_stmt->bind_param("iis", $post_id, $user_id, $reaction_type);
                $insert_stmt->execute();
                $action_taken = 'added';
            }
            
            // Get updated reaction counts
            $count_stmt = $conn->prepare("SELECT reaction_type, COUNT(*) as count FROM post_likes WHERE post_id = ? GROUP BY reaction_type");
            $count_stmt->bind_param("i", $post_id);
            $count_stmt->execute();
            $counts = $count_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode([
                'success' => true,
                'action' => $action_taken,
                'reaction_type' => $reaction_type,
                'counts' => $counts
            ]);
            break;
            
        case 'comment':
            $comment = trim($_POST['comment'] ?? '');
            
            if (empty($comment)) {
                echo json_encode(['error' => 'Comment cannot be empty']);
                break;
            }
            
            $insert_stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, comment) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iis", $post_id, $user_id, $comment);
            
            if ($insert_stmt->execute()) {
                $comment_id = $insert_stmt->insert_id;
                
                // Get the new comment with user info
                $comment_stmt = $conn->prepare("
                    SELECT c.*, u.full_name, u.username, u.profile_picture 
                    FROM post_comments c 
                    JOIN users u ON c.user_id = u.id 
                    WHERE c.id = ?
                ");
                $comment_stmt->bind_param("i", $comment_id);
                $comment_stmt->execute();
                $new_comment = $comment_stmt->get_result()->fetch_assoc();
                
                echo json_encode([
                    'success' => true,
                    'comment' => $new_comment
                ]);
            } else {
                echo json_encode(['error' => 'Failed to add comment']);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} else {
    echo json_encode(['error' => 'Invalid request method']);
}
?>


