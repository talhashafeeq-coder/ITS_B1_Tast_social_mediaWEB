<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $composer_type = $_POST['composer_type'] ?? 'text';
    $base_upload_dir = '../uploads/posts/';
    $public_upload_dir = 'uploads/posts/';
    if (!is_dir($base_upload_dir)) { @mkdir($base_upload_dir, 0777, true); }

    $payload = null;

    if ($composer_type === 'media') {
        $caption = trim($_POST['caption'] ?? ($_POST['content'] ?? ''));
        $media = [];
        if (!empty($_FILES['media']) && is_array($_FILES['media']['name'])) {
            $count = count($_FILES['media']['name']);
            for ($i = 0; $i < $count; $i++) {
                $name = $_FILES['media']['name'][$i];
                $tmp  = $_FILES['media']['tmp_name'][$i];
                $type = $_FILES['media']['type'][$i];
                $err  = $_FILES['media']['error'][$i];
                $size = $_FILES['media']['size'][$i];
                if ($err !== 0 || !$tmp) continue;
                $isImage = strpos($type, 'image/') === 0;
                $isVideo = strpos($type, 'video/') === 0;
                if (!$isImage && !$isVideo) continue;
                if ($size > 50 * 1024 * 1024) continue; // 50MB hard cap
                $ext = pathinfo($name, PATHINFO_EXTENSION) ?: ($isImage ? 'png' : 'mp4');
                $filename = 'u' . $user_id . '_' . time() . '_' . $i . '.' . $ext;
                $dest = $base_upload_dir . $filename;
                if (move_uploaded_file($tmp, $dest)) {
                    $media[] = [ 'type' => $isImage ? 'image' : 'video', 'url' => $public_upload_dir . $filename ];
                }
            }
        }
        if (!empty($media) || $caption !== '') {
            $payload = [ 'kind' => 'media', 'text' => $caption, 'media' => $media ];
        }
    } elseif ($composer_type === 'feeling') {
        $mood = trim($_POST['mood'] ?? '');
        $theme = trim($_POST['feeling_theme'] ?? 'theme1');
        $text = trim($_POST['feeling_text'] ?? ($_POST['content'] ?? ''));
        if ($mood !== '' || $text !== '') {
            $payload = [ 'kind' => 'feeling', 'mood' => $mood, 'theme' => $theme, 'text' => $text ];
        }
    } elseif ($composer_type === 'topic') {
        $text = trim($_POST['topic_text'] ?? '');
        // Server-side enforce 800 words
        $words = preg_split('/\s+/', trim($text));
        if ($words && count($words) > 800) {
            $text = implode(' ', array_slice($words, 0, 800));
        }
        if ($text !== '') {
            $payload = [ 'kind' => 'topic', 'text' => $text ];
        }
    }

    // Fallback to plain text
    if ($payload === null) {
        $content = trim($_POST['content'] ?? '');
        if ($content !== '') {
            $payload = [ 'kind' => 'text', 'text' => $content ];
        }
    }

    if ($payload !== null) {
        $contentStr = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $contentStr);
        if ($stmt->execute()) {
            $postId = $stmt->insert_id;
            // Persist media rows if any
            if (($payload['kind'] ?? '') === 'media' && !empty($payload['media'])) {
                foreach ($payload['media'] as $m) {
                    $mediaType = $m['type'] === 'video' ? 'video' : 'image';
                    $url = $m['url'];
                    $mediaStmt = $conn->prepare("INSERT INTO post_media (post_id, media_type, url) VALUES (?, ?, ?)");
                    $mediaStmt->bind_param("iss", $postId, $mediaType, $url);
                    $mediaStmt->execute();
                    $mediaStmt->close();
                }
            }
            $_SESSION['message'] = "Post created successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error creating post.";
            $_SESSION['message_type'] = "danger";
        }
        $stmt->close();
    }
}

header("Location: ../index.php");
exit();
?>

