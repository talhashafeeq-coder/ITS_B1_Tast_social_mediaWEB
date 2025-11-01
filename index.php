<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// Get all posts with user information and reaction counts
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

// Get user's reactions for each post
$user_reactions = [];
if ($posts_result->num_rows > 0) {
    $post_ids = [];
    while($post = $posts_result->fetch_assoc()) {
        $post_ids[] = $post['id'];
    }
    
    if (!empty($post_ids)) {
        $placeholders = str_repeat('?,', count($post_ids) - 1) . '?';
        $reaction_stmt = $conn->prepare("SELECT post_id, reaction_type FROM post_likes WHERE post_id IN ($placeholders) AND user_id = ?");
        
        // Create parameter array
        $params = array_merge($post_ids, [$_SESSION['user_id']]);
        $types = str_repeat('i', count($post_ids)) . 'i';
        
        $reaction_stmt->bind_param($types, ...$params);
        $reaction_stmt->execute();
        $reactions = $reaction_stmt->get_result();
        
        while($reaction = $reactions->fetch_assoc()) {
            $user_reactions[$reaction['post_id']] = $reaction['reaction_type'];
        }
    }
    
    // Reset result pointer
    $posts_result->data_seek(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Social Media</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(180deg, #f6f7fb 0%, #eef1f7 100%);
        }
        .page-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
            align-items: start;
        }
        @media (min-width: 992px) {
            .page-grid { grid-template-columns: minmax(0, 2.2fr) minmax(260px, 1fr); }
        }
        .post-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(18, 38, 63, 0.06);
            margin-bottom: 16px;
            padding: 16px;
            transition: box-shadow .2s ease, transform .1s ease;
            border: 1px solid #e8ecf3;
        }
        .post-card:hover {
            box-shadow: 0 12px 30px rgba(18, 38, 63, 0.10);
        }
        .post-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .post-user-info {
            display: flex;
            align-items: center;
        }
        .post-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
            margin-right: 12px;
            overflow: hidden;
        }
        .post-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .post-meta {
            flex-grow: 1;
        }
        .post-author {
            font-weight: 600;
            font-size: 14px;
            color: #1a1a1a;
            margin-bottom: 2px;
        }
        .post-time {
            font-size: 12px;
            color: #8e8e8e;
        }
        .post-content { font-size: 15px; line-height: 1.6; color: #111827; margin-bottom: 12px; }
        .post-menu {
            position: relative;
        }
        .post-menu-btn {
            background: none;
            border: none;
            color: #8e8e8e;
            font-size: 18px;
            padding: 4px 8px;
            border-radius: 50%;
            transition: background-color 0.2s;
        }
        .post-menu-btn:hover {
            background-color: #f0f0f0;
            color: #1a1a1a;
        }
        .post-menu-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            padding: 8px 0;
            min-width: 120px;
            z-index: 1000;
            display: none;
        }
        .post-menu-dropdown.show {
            display: block;
        }
        .post-menu-item {
            display: block;
            width: 100%;
            padding: 8px 16px;
            text-decoration: none;
            color: #1a1a1a;
            font-size: 14px;
            border: none;
            background: none;
            text-align: left;
            transition: background-color 0.2s;
        }
        .post-menu-item:hover {
            background-color: #f8f9fa;
        }
        .post-menu-item.danger {
            color: #dc3545;
        }
        .post-menu-item.danger:hover {
            background-color: #f8d7da;
        }
        .create-post {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(18, 38, 63, 0.06);
            padding: 12px;
            margin-bottom: 12px;
            border: 1px solid #e8ecf3;
        }
        .create-post-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .create-post-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 10px;
            overflow: hidden;
            font-size: 12px;
        }
        .create-post-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .create-post-input { flex:1; background:#f6f7fb; border:1px solid #e3e7ef; border-radius:999px; padding:8px 14px; font-size:14px; transition: background .2s, border-color .2s, box-shadow .2s; }
        .create-post-input:focus { outline:none; background:#fff; border-color:#b8c3d6; box-shadow:0 0 0 3px rgba(102,126,234,.15); }
        .create-post-toolbar { display:flex; justify-content:space-between; align-items:center; margin-top:8px; }
        .cp-actions { display:flex; gap:8px; }
        .cp-action { border:none; background:transparent; color:#6b7280; padding:6px 10px; border-radius:8px; font-size:14px; }
        .cp-action:hover { background:#f3f4f6; color:#374151; }
        .create-post .btn-primary { padding: 6px 12px; border-radius: 10px; }
        .sidebar-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 16px;
        }
        .friend-item { display: flex; align-items: center; margin-bottom: 12px; }
        .friend-avatar { width: 36px; height: 36px; border-radius: 50%; overflow: hidden; display:flex; align-items:center; justify-content:center; background: linear-gradient(135deg,#667eea,#764ba2); color:#fff; font-weight:600; font-size:12px; margin-right:10px; }
        .friend-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }
        .post-interactions {
            border-top: 1px solid #f0f0f0;
            padding-top: 12px;
            margin-top: 12px;
        }
        .reaction-buttons { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
        .reaction-btn {
            background: none;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 6px 12px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .reaction-btn:hover {
            background: #f8f9fa;
            border-color: #d0d0d0;
        }
        /* Reaction active color scheme similar to Facebook */
        .reaction-btn.like.active {
            background: #fff8e1;
            border-color: #ffeb3b;
            color: #fbc02d;
        }
        .reaction-btn.heart.active {
            background: #ffebee;
            border-color: #e57373;
            color: #e53935;
        }
        .reaction-btn.angry.active {
            background: #ffebee;
            border-color: #ef5350;
            color: #d32f2f;
        }
        .reaction-btn.laugh.active, .reaction-btn.happy.active {
            background: #fffde7;
            border-color: #ffeb3b;
            color: #f9a825;
        }
        .reaction-btn.wow.active {
            background: #f3e5f5;
            border-color: #ba68c8;
            color: #8e24aa;
        }
        .reaction-btn.sad.active {
            background: #e3f2fd;
            border-color: #64b5f6;
            color: #1976d2;
        }
        /* Subtle hover */
        .reaction-btn:hover { transform: translateY(-1px); }
        .post-card { transition: box-shadow .2s, transform .1s; }
        .post-card:hover { transform: translateY(-1px); }
        .comment-section {
            margin-top: 12px;
        }
        .comment-form {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }
        .comment-input { flex:1; border:1px solid #e3e7ef; border-radius:16px; padding:8px 12px; font-size:14px; resize:none; background:#f6f7fb; }
        .comment-input:focus {
            outline: none;
            border-color: #b8c3d6;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.12);
            background:#fff;
        }
        .comment-btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:#fff; border:none; border-radius:16px; padding:8px 14px; font-size:12px; cursor:pointer; }
        .comment-btn:hover { opacity:.95; }
        .comments-list {
            max-height: 200px;
            overflow-y: auto;
        }
        .comment-item {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .comment-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 10px;
            font-weight: bold;
            flex-shrink: 0;
        }
        .comment-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        .comment-content {
            flex: 1;
        }
        .comment-author {
            font-weight: 600;
            font-size: 12px;
            color: #1a1a1a;
        }
        .comment-text {
            font-size: 12px;
            color: #333;
            margin-top: 2px;
        }
        .comment-time {
            font-size: 10px;
            color: #8e8e8e;
            margin-top: 2px;
        }
        .show-comments-btn {
            background: none;
            border: none;
            color: #666;
            font-size: 12px;
            cursor: pointer;
            padding: 4px 0;
        }
        .show-comments-btn:hover {
            color: #333;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="page-grid">
            <div>
                <!-- Create Post Form -->
                <div class="create-post">
                    <form id="composerForm" action="actions/create_post.php" method="POST" enctype="multipart/form-data">
                    <div class="create-post-header">
                        <div class="create-post-avatar">
                            <?php if (!empty($_SESSION['full_name'])): ?>
                                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                            <?php else: ?>
                                <i class="bi bi-person"></i>
                            <?php endif; ?>
                        </div>
                            <div class="d-flex w-100 align-items-center gap-2" id="mainInputRow">
                                <input type="hidden" name="composer_type" id="composer_type" value="text">
                                <input class="create-post-input" id="composer_placeholder" name="content" placeholder="What’s on your mind">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i></button>
                            </div>
                        </div>
                        <div class="create-post-toolbar">
                            <div class="cp-actions">
                                <button type="button" class="cp-action" onclick="switchComposer('media')"><i class="bi bi-image"></i> Photo/Video</button>
                                <button type="button" class="cp-action" onclick="switchComposer('feeling')"><i class="bi bi-emoji-smile"></i> Feeling</button>
                                <button type="button" class="cp-action" onclick="switchComposer('topic')"><i class="bi bi-hash"></i> Topic</button>
                    </div>
                            <div class="text-muted" style="font-size:12px;">Share something positive today ✨</div>
                        </div>
                        <div id="composer_sections" class="mt-2" style="display:none;">
                            <div id="composer_media" style="display:none;">
                                <input type="file" id="post_media" name="media[]" class="d-none" accept="image/*,video/*" multiple>
                                <div class="d-flex gap-2 align-items-center">
                                    <button type="button" id="mediaSelectBtn" class="btn btn-outline-secondary btn-sm"><i class="bi bi-upload"></i> Select Files</button>
                                    <small class="text-muted">Photos: multiple allowed. Videos: up to 1 minute.</small>
                                </div>
                                <div id="media_preview" class="d-flex flex-wrap gap-2 mt-2"></div>
                                <div class="d-flex justify-content-end mt-2"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Post</button></div>
                            </div>
                            <div id="composer_feeling" style="display:none;">
                                <input type="hidden" name="mood" id="feeling_mood" value="Happy">
                                <input type="hidden" name="feeling_theme" id="feeling_theme" value="theme1">
                                <input type="hidden" name="feeling_text" id="feeling_text_hidden" value="">
                                <div class="d-flex gap-2 flex-wrap">
                                    <div class="theme-tile" data-theme="theme1" data-mood="Happy" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#FFE082,#FFCC80);cursor:pointer;border:2px solid #ffd54f;"></div>
                                    <div class="theme-tile" data-theme="theme2" data-mood="Sad" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#90CAF9,#64B5F6);cursor:pointer;"></div>
                                    <div class="theme-tile" data-theme="theme3" data-mood="Love" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#F48FB1,#F06292);cursor:pointer;"></div>
                                    <div class="theme-tile" data-theme="theme4" data-mood="Angry" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#FFAB91,#FF7043);cursor:pointer;"></div>
                                    <div class="theme-tile" data-theme="theme5" data-mood="Wow" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#CE93D8,#BA68C8);cursor:pointer;"></div>
                                    <div class="theme-tile" data-theme="theme6" data-mood="Laugh" style="width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#A5D6A7,#81C784);cursor:pointer;"></div>
                                </div>
                                <div id="feeling_canvas" contenteditable="true" class="form-control mt-2" style="min-height:120px;border-radius:12px;color:#111;display:flex;align-items:center;justify-content:center;text-align:center;font-weight:600;background:linear-gradient(135deg,#FFE082,#FFCC80)">Write your thoughts...</div>
                                <div class="d-flex justify-content-end mt-2"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Post</button></div>
                            </div>
                            <div id="composer_topic" style="display:none;">
                                <textarea id="topic_text" name="topic_text" class="form-control" rows="5" placeholder="Write your story (max 800 words)"></textarea>
                                <div class="d-flex justify-content-between small text-muted mt-1"><div></div><div><span id="topic_counter">0</span>/800 words</div></div>
                                <div class="d-flex justify-content-end mt-2"><button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Post</button></div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Posts Feed -->
                <h5 class="mb-3">News Feed</h5>
                <?php if ($posts_result->num_rows > 0): ?>
                    <?php while($post = $posts_result->fetch_assoc()): ?>
                        <div class="post-card" data-post-id="<?php echo $post['id']; ?>">
                            <div class="post-header">
                                <div class="post-user-info">
                                    <div class="post-avatar">
                                        <?php if ($post['profile_picture'] && $post['profile_picture'] != 'default.png' && file_exists($post['profile_picture'])): ?>
                                            <img src="<?php echo htmlspecialchars($post['profile_picture']); ?>" alt="Profile Picture">
                                        <?php else: ?>
                                            <?php echo strtoupper(substr($post['full_name'], 0, 1)); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="post-meta">
                                        <div class="post-author"><?php echo htmlspecialchars($post['full_name']); ?></div>
                                        <div class="post-time">@<?php echo htmlspecialchars($post['username']); ?> • <?php echo date('M d, Y', strtotime($post['created_at'])); ?></div>
                                    </div>
                                </div>
                                <?php if ($post['user_id'] == $_SESSION['user_id']): ?>
                                    <div class="post-menu">
                                        <button class="post-menu-btn" onclick="toggleMenu(<?php echo $post['id']; ?>)">
                                            <i class="bi bi-three-dots"></i>
                                        </button>
                                        <div class="post-menu-dropdown" id="menu-<?php echo $post['id']; ?>">
                                            <a href="actions/edit_post.php?id=<?php echo $post['id']; ?>" class="post-menu-item">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <a href="actions/delete_post.php?id=<?php echo $post['id']; ?>" class="post-menu-item danger" onclick="return confirm('Are you sure you want to delete this post?')">
                                                <i class="bi bi-trash"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="post-content">
                                <?php
                                $raw = $post['content'];
                                $decoded = json_decode($raw, true);
                                if (is_array($decoded) && isset($decoded['kind'])) {
                                    $kind = $decoded['kind'];
                                    $esc = fn($t) => htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
                                    if ($kind === 'media') {
                                        echo '<div class="mb-2">' . nl2br($esc($decoded['text'] ?? '')) . '</div>';
                                        if (!empty($decoded['media']) && is_array($decoded['media'])) {
                                            echo '<div class="d-grid gap-2" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">';
                                            foreach ($decoded['media'] as $m) {
                                                if (($m['type'] ?? '') === 'image') {
                                                    echo '<div><img src="' . $esc($m['url']) . '" alt="" style="width:100%;height:160px;object-fit:cover;border-radius:10px;"></div>';
                                                } elseif (($m['type'] ?? '') === 'video') {
                                                    echo '<div><video src="' . $esc($m['url']) . '" controls style="width:100%;border-radius:10px;"></video></div>';
                                                }
                                            }
                                            echo '</div>';
                                        }
                                    } elseif ($kind === 'feeling') {
                                        $mood = $esc($decoded['mood'] ?? '');
                                        $theme = $decoded['theme'] ?? 'theme1';
                                        $bg = 'linear-gradient(135deg,#FFE082,#FFCC80)';
                                        if ($theme === 'theme2') $bg = 'linear-gradient(135deg,#90CAF9,#64B5F6)';
                                        if ($theme === 'theme3') $bg = 'linear-gradient(135deg,#F48FB1,#F06292)';
                                        if ($theme === 'theme4') $bg = 'linear-gradient(135deg,#FFAB91,#FF7043)';
                                        if ($theme === 'theme5') $bg = 'linear-gradient(135deg,#CE93D8,#BA68C8)';
                                        if ($theme === 'theme6') $bg = 'linear-gradient(135deg,#A5D6A7,#81C784)';
                                        echo '<div class="mb-2" style="font-size:13px;color:#6b7280;">Feeling ' . $mood . '</div>';
                                        echo '<div style="min-height:160px;border-radius:12px;display:flex;align-items:center;justify-content:center;text-align:center;font-weight:600;color:#111;background:' . $esc($bg) . '">'
                                            . nl2br($esc($decoded['text'] ?? '')) . '</div>';
                                    } elseif ($kind === 'topic') {
                                        echo '<div style="border-left:4px solid #667eea; padding-left:10px;">' . nl2br($esc($decoded['text'] ?? '')) . '</div>';
                                    } else { // text
                                        echo nl2br($esc($decoded['text'] ?? ''));
                                    }
                                } else {
                                    echo nl2br(htmlspecialchars($raw));
                                }
                                ?>
                            </div>
                            
                            <!-- Post Interactions -->
                            <div class="post-interactions">
                                <!-- Reaction Buttons -->
                                <div class="reaction-buttons">
                                    <button class="reaction-btn like <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'like') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'like')">
                                        <i class="bi bi-hand-thumbs-up"></i>
                                        <span class="like-count"><?php echo $post['like_count']; ?></span>
                                    </button>
                                    <button class="reaction-btn heart <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'heart') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'heart')">
                                        <i class="bi bi-heart"></i>
                                        <span class="heart-count"><?php echo $post['heart_count']; ?></span>
                                    </button>
                                    <button class="reaction-btn angry <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'angry') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'angry')">
                                        <i class="bi bi-emoji-angry"></i>
                                        <span class="angry-count"><?php echo $post['angry_count']; ?></span>
                                    </button>
                                    <button class="reaction-btn laugh <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'laugh') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'laugh')">
                                        <i class="bi bi-emoji-laughing"></i>
                                        <span class="laugh-count"><?php echo $post['laugh_count']; ?></span>
                                    </button>
                                    <button class="reaction-btn wow <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'wow') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'wow')">
                                        <i class="bi bi-emoji-dizzy"></i>
                                        <span class="wow-count"><?php echo $post['wow_count']; ?></span>
                                    </button>
                                    <button class="reaction-btn sad <?php echo (isset($user_reactions[$post['id']]) && $user_reactions[$post['id']] === 'sad') ? 'active' : ''; ?>" 
                                            onclick="toggleReaction(<?php echo $post['id']; ?>, 'sad')">
                                        <i class="bi bi-emoji-frown"></i>
                                        <span class="sad-count"><?php echo $post['sad_count']; ?></span>
                                    </button>
                                </div>
                                
                                <!-- Comments Section -->
                                <div class="comment-section">
                                    <button class="show-comments-btn" onclick="toggleComments(<?php echo $post['id']; ?>)">
                                        <i class="bi bi-chat"></i> <?php echo $post['comment_count']; ?> comments
                                    </button>
                                    
                                    <div id="comments-<?php echo $post['id']; ?>" class="comments-list" style="display: none;">
                                        <!-- Comments will be loaded here -->
                                    </div>
                                    
                                    <div class="comment-form">
                                        <textarea class="comment-input" placeholder="Write a comment..." rows="1"></textarea>
                                        <button class="comment-btn" onclick="addComment(<?php echo $post['id']; ?>, this)">Comment</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="post-card text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 50px; color: #ccc;"></i>
                        <p class="text-muted mt-3">No posts yet. Be the first to share something!</p>
                    </div>
                <?php endif; ?>
            </div>
            <aside>
                <?php
                // Friends sidebar: first five users (excluding current)
                $friends_list_stmt = $conn->prepare("SELECT id, full_name, username, profile_picture FROM users WHERE id != ? ORDER BY full_name LIMIT 5");
                $friends_list_stmt->bind_param("i", $_SESSION['user_id']);
                $friends_list_stmt->execute();
                $friends_list = $friends_list_stmt->get_result();
                ?>
                <div class="sidebar-card">
                    <h6 class="mb-3">Friends</h6>
                    <?php if ($friends_list->num_rows > 0): ?>
                        <?php while($u = $friends_list->fetch_assoc()): ?>
                            <div class="friend-item">
                                <div class="friend-avatar">
                                    <?php if ($u['profile_picture'] && $u['profile_picture'] != 'default.png' && file_exists($u['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($u['profile_picture']); ?>" alt="">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div style="font-weight:600; font-size:14px;">
                                        <a href="profile.php?id=<?php echo $u['id']; ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($u['full_name']); ?>
                                        </a>
                                    </div>
                                    <div class="text-muted" style="font-size:12px;">@<?php echo htmlspecialchars($u['username']); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-muted" style="font-size:14px;">No users found.</div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Composer switching and validations
        (function(){
            const form = document.getElementById('composerForm');
            const typeInput = document.getElementById('composer_type');
            const placeholder = document.getElementById('composer_placeholder');
            const sections = document.getElementById('composer_sections');
            const mediaSec = document.getElementById('composer_media');
            const feelingSec = document.getElementById('composer_feeling');
            const topicSec = document.getElementById('composer_topic');
            const mediaInput = document.getElementById('post_media');
            const mediaPreview = document.getElementById('media_preview');
            const topicText = document.getElementById('topic_text');
            const topicCounter = document.getElementById('topic_counter');

            window.switchComposer = function(kind){
                typeInput.value = kind === 'media' ? 'media' : kind === 'feeling' ? 'feeling' : kind === 'topic' ? 'topic' : 'text';
                sections.style.display = 'block';
                mediaSec.style.display = kind === 'media' ? 'block' : 'none';
                feelingSec.style.display = kind === 'feeling' ? 'block' : 'none';
                topicSec.style.display = kind === 'topic' ? 'block' : 'none';
                placeholder.placeholder = kind === 'media' ? 'Add a caption (optional)'
                    : kind === 'feeling' ? 'Write something about your feeling'
                    : kind === 'topic' ? 'Optional intro (topic content below)'
                    : "What's on your mind?";
                if (kind === 'media') {
                    placeholder.style.display = 'block';
                } else {
                    placeholder.style.display = 'none';
                }
            }

            // Media preview and video duration check
            const mediaSelectBtn = document.getElementById('mediaSelectBtn');
            mediaSelectBtn?.addEventListener('click', function(){ mediaInput?.click(); });

            mediaInput?.addEventListener('change', function(e){
                mediaPreview.innerHTML = '';
                const files = Array.from(e.target.files || []);
                files.forEach(file => {
                    const url = URL.createObjectURL(file);
                    if (file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.src = url; img.style.maxWidth = '100px'; img.style.maxHeight = '100px'; img.style.borderRadius = '8px';
                        mediaPreview.appendChild(img);
                    } else if (file.type.startsWith('video/')) {
                        const video = document.createElement('video');
                        video.src = url; video.muted = true; video.preload = 'metadata'; video.style.maxWidth = '140px'; video.style.borderRadius = '8px';
                        video.addEventListener('loadedmetadata', function(){
                            if (video.duration > 60) {
                                alert('Video must be 60 seconds or less.');
                                // Remove this file from input
                                const dt = new DataTransfer();
                                Array.from(mediaInput.files).forEach(f => { if (f !== file) dt.items.add(f); });
                                mediaInput.files = dt.files;
                                mediaPreview.removeChild(video);
                            }
                        });
                        mediaPreview.appendChild(video);
                    }
                });
            });

            // Feeling themes
            const themeTiles = document.querySelectorAll('#composer_feeling .theme-tile');
            const feelingMood = document.getElementById('feeling_mood');
            const feelingTheme = document.getElementById('feeling_theme');
            const feelingCanvas = document.getElementById('feeling_canvas');
            themeTiles.forEach(tile => {
                tile.addEventListener('click', function(){
                    themeTiles.forEach(t => t.style.border = 'none');
                    this.style.border = '2px solid #111';
                    feelingMood.value = this.getAttribute('data-mood');
                    feelingTheme.value = this.getAttribute('data-theme');
                    const bg = this.style.backgroundImage || this.style.background || 'linear-gradient(135deg,#FFE082,#FFCC80)';
                    feelingCanvas.style.background = this.style.background;
                });
            });
            form?.addEventListener('submit', function(){
                // Move contenteditable text into hidden input
                const hidden = document.getElementById('feeling_text_hidden');
                if (hidden && feelingCanvas) hidden.value = feelingCanvas.innerText.trim();
            });

            // Topic 800-word limit
            function countWords(text){
                return (text.trim().match(/\S+/g) || []).length;
            }
            topicText?.addEventListener('input', function(){
                const words = countWords(topicText.value);
                topicCounter.textContent = words;
                if (words > 800) {
                    // Trim to 800 words
                    const arr = topicText.value.trim().match(/\S+/g) || [];
                    topicText.value = arr.slice(0,800).join(' ');
                    topicCounter.textContent = '800';
                }
            });
        })();
        
        function toggleMenu(postId) {
            // Close all other menus
            document.querySelectorAll('.post-menu-dropdown').forEach(menu => {
                if (menu.id !== 'menu-' + postId) {
                    menu.classList.remove('show');
                }
            });
            
            // Toggle current menu
            const menu = document.getElementById('menu-' + postId);
            menu.classList.toggle('show');
        }
        
        // Close menus when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.post-menu')) {
                document.querySelectorAll('.post-menu-dropdown').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });
        
        // Post interactions
        function toggleReaction(postId, reactionType) {
            const formData = new FormData();
            formData.append('action', reactionType);
            formData.append('post_id', postId);
            
            fetch('actions/post_interactions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateReactionButtons(postId, data);
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function updateReactionButtons(postId, data) {
            const postCard = document.querySelector(`[data-post-id="${postId}"]`);
            if (!postCard) return;
            // Update counts first
            const countsByType = {};
            data.counts.forEach(c => { countsByType[c.reaction_type] = c.count; });
            ['like','heart','angry','laugh','wow','sad'].forEach(type => {
                const btn = postCard.querySelector(`.reaction-btn.${type}`);
                if (!btn) return;
                const span = btn.querySelector(`.${type}-count`);
                if (span && countsByType[type] !== undefined) span.textContent = countsByType[type];
            });

            // Ensure only one button is active
            postCard.querySelectorAll('.reaction-btn').forEach(btn => btn.classList.remove('active'));
            if (data.action === 'added' && data.reaction_type) {
                const activeBtn = postCard.querySelector(`.reaction-btn.${data.reaction_type}`);
                if (activeBtn) activeBtn.classList.add('active');
            }
        }
        
        function toggleComments(postId) {
            const commentsDiv = document.getElementById(`comments-${postId}`);
            if (commentsDiv.style.display === 'none') {
                loadComments(postId);
                commentsDiv.style.display = 'block';
            } else {
                commentsDiv.style.display = 'none';
            }
        }
        
        function loadComments(postId) {
            const commentsDiv = document.getElementById(`comments-${postId}`);
            
            // Simple comment loading - you can enhance this with AJAX
            fetch(`actions/get_comments.php?post_id=${postId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderComments(commentsDiv, data.comments);
                }
            })
            .catch(error => console.error('Error loading comments:', error));
        }
        
        function renderComments(container, comments) {
            let html = '';
            comments.forEach(comment => {
                const hasPic = comment.profile_picture && comment.profile_picture !== 'default.png';
                html += `
                    <div class="comment-item">
                        <div class="comment-avatar">
                            ${hasPic ? `<img src="${comment.profile_picture}" alt="">` : comment.full_name.charAt(0).toUpperCase()}
                        </div>
                        <div class="comment-content">
                            <div class="comment-author">${comment.full_name}</div>
                            <div class="comment-text">${comment.comment}</div>
                            <div class="comment-time">${new Date(comment.created_at).toLocaleDateString()}</div>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }
        
        function addComment(postId, el) {
            const textarea = el && el.parentElement ? el.parentElement.querySelector('.comment-input') : null;
            const comment = textarea ? textarea.value.trim() : '';
            
            if (!comment) return;
            
            const formData = new FormData();
            formData.append('action', 'comment');
            formData.append('post_id', postId);
            formData.append('comment', comment);
            
            fetch('actions/post_interactions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (textarea) textarea.value = '';
                    const commentsDiv = document.getElementById(`comments-${postId}`);
                    if (commentsDiv) {
                        if (commentsDiv.style.display === 'none') commentsDiv.style.display = 'block';
                        // append new comment without clearing existing ones
                        const hasPic = data.comment.profile_picture && data.comment.profile_picture !== 'default.png';
                        const node = document.createElement('div');
                        node.className = 'comment-item';
                        node.innerHTML = `
                            <div class="comment-avatar">
                                ${hasPic ? `<img src="${data.comment.profile_picture}" alt="">` : (data.comment.full_name ? data.comment.full_name.charAt(0).toUpperCase() : '?')}
                            </div>
                            <div class="comment-content">
                                <div class="comment-author">${data.comment.full_name ?? ''}</div>
                                <div class="comment-text">${data.comment.comment ?? ''}</div>
                                <div class="comment-time">${data.comment.created_at ? new Date(data.comment.created_at).toLocaleDateString() : ''}</div>
                            </div>`;
                        commentsDiv.appendChild(node);
                    }
                    updateCommentCount(postId);
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function updateCommentCount(postId) {
            const btn = document.querySelector(`[onclick="toggleComments(${postId})"]`);
            if (btn) {
                const currentCount = parseInt(btn.textContent.match(/\d+/)[0]);
                btn.innerHTML = `<i class="bi bi-chat"></i> ${currentCount + 1} comments`;
            }
        }
    </script>
</body>
</html>

