<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

// Get posts with user info and reaction counts
$posts_query = "SELECT posts.*, users.username, users.full_name, users.profile_picture,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'like') as like_count,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'heart') as heart_count,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'angry') as angry_count,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'laugh') as laugh_count,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'wow') as wow_count,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id AND reaction_type = 'sad') as sad_count,
                (SELECT COUNT(*) FROM post_comments WHERE post_id = posts.id) as comment_count
                FROM posts 
                JOIN users ON posts.user_id = users.id 
                ORDER BY posts.created_at DESC";

$posts_result = $conn->query($posts_query);
$posts = [];
while($post = $posts_result->fetch_assoc()) {
    $posts[] = $post;
}

// Get current user's reactions
$user_reactions = [];
if (!empty($posts)) {
    $post_ids = array_column($posts, 'id');
    $placeholders = implode(',', array_fill(0, count($post_ids), '?'));
    $types = str_repeat('i', count($post_ids)) . 'i';
    $stmt = $conn->prepare("SELECT post_id, reaction_type FROM post_likes WHERE post_id IN ($placeholders) AND user_id = ?");
    $params = $post_ids; $params[] = $_SESSION['user_id'];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while($r = $res->fetch_assoc()) { $user_reactions[$r['post_id']] = $r['reaction_type']; }
}

echo json_encode([
    'success' => true,
    'posts' => $posts,
    'user_reactions' => $user_reactions,
]);
?>



