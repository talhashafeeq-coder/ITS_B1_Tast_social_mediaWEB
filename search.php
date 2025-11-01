<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$search_results = [];
$search_query = '';
$message = '';

// Handle friend request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add_friend') {
    $friend_id = $_POST['friend_id'];
    $current_user_id = $_SESSION['user_id'];
    
    // Check if friendship already exists
    $check_stmt = $conn->prepare("SELECT id FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    $check_stmt->bind_param("iiii", $current_user_id, $friend_id, $friend_id, $current_user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Add friend request
        $stmt = $conn->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("ii", $current_user_id, $friend_id);
        
        if ($stmt->execute()) {
            $message = "Friend request sent!";
        } else {
            $message = "Failed to send friend request.";
        }
        $stmt->close();
    } else {
        $message = "Friendship already exists.";
    }
    $check_stmt->close();
}

// AJAX search endpoint support
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $results = [];
    if ($q !== '') {
        $search_stmt = $conn->prepare("SELECT id, username, full_name, profile_picture FROM users WHERE (username LIKE ? OR full_name LIKE ?) AND id != ? ORDER BY full_name LIMIT 10");
        $like = "%$q%";
        $me = $_SESSION['user_id'];
        $search_stmt->bind_param("ssi", $like, $like, $me);
        $search_stmt->execute();
        $res = $search_stmt->get_result();
        while ($row = $res->fetch_assoc()) { $results[] = $row; }
        $search_stmt->close();
    }
    echo json_encode($results);
    exit;
}

// Handle initial form submit (non-AJAX)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])) {
    $search_query = trim($_POST['search_query']);
    if (!empty($search_query)) {
        $search_stmt = $conn->prepare("SELECT id, username, full_name, profile_picture FROM users WHERE (username LIKE ? OR full_name LIKE ?) AND id != ? ORDER BY full_name LIMIT 10");
        $search_term = "%$search_query%";
        $current_user_id = $_SESSION['user_id'];
        $search_stmt->bind_param("ssi", $search_term, $search_term, $current_user_id);
        $search_stmt->execute();
        $search_results = $search_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $search_stmt->close();
    }
}

// Get current user's friends for status checking
$friends_stmt = $conn->prepare("SELECT friend_id FROM friends WHERE user_id = ? AND status = 'accepted'");
$friends_stmt->bind_param("i", $_SESSION['user_id']);
$friends_stmt->execute();
$friends_result = $friends_stmt->get_result();
$friends = [];
while ($friend = $friends_result->fetch_assoc()) {
    $friends[] = $friend['friend_id'];
}
$friends_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friend Search - Social Media</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f0f2f5;
        }
        .search-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }
        .user-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            margin-right: 15px;
            overflow: hidden;
        }
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="search-container">
                    <h4 class="mb-4"><i class="bi bi-search"></i> Find New Friends</h4>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-info"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" onsubmit="return false;">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="liveSearch" name="search_query" placeholder="Search by username or full name..." value="<?php echo htmlspecialchars($search_query); ?>" autocomplete="off">
                            <button class="btn btn-primary" type="button" id="btnSubmitSearch">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>
                    
                    <div id="resultsContainer">
                    <?php if (!empty($search_results)): ?>
                        <h5 class="mt-4">Search Results</h5>
                        <?php foreach ($search_results as $user): ?>
                            <div class="user-card">
                                <div class="user-avatar">
                                    <?php if ($user['profile_picture'] && $user['profile_picture'] != 'default.png' && file_exists($user['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h6>
                                    <p class="text-muted mb-0">@<?php echo htmlspecialchars($user['username']); ?></p>
                                </div>
                                <div>
                                    <?php if (in_array($user['id'], $friends)): ?>
                                        <span class="badge bg-success">Friends</span>
                                    <?php else: ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="add_friend">
                                            <input type="hidden" name="friend_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="bi bi-person-plus"></i> Add Friend
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-search" style="font-size: 48px; color: #ccc;"></i>
                            <p class="text-muted mt-3">No users found matching your search.</p>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Debounced live search
        const input = document.getElementById('liveSearch');
        const resultsContainer = document.getElementById('resultsContainer');
        const btn = document.getElementById('btnSubmitSearch');
        let t;
        function renderResults(list) {
            let html = '';
            if (list.length) {
                html += '<h5 class="mt-4">Search Results</h5>';
                list.forEach(user => {
                    const hasPic = user.profile_picture && user.profile_picture !== 'default.png';
                    html += `
                    <div class="user-card">
                        <div class="user-avatar">${hasPic ? `<img src="${user.profile_picture}" alt="">` : (user.full_name ? user.full_name.charAt(0).toUpperCase() : '?')}</div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${user.full_name ?? ''}</h6>
                            <p class="text-muted mb-0">@${user.username ?? ''}</p>
                        </div>
                        <div>
                            <form method="POST" action="" style="display:inline;">
                                <input type="hidden" name="action" value="add_friend">
                                <input type="hidden" name="friend_id" value="${user.id}">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="bi bi-person-plus"></i> Add Friend
                                </button>
                            </form>
                        </div>
                    </div>`;
                });
            } else if ((input.value || '').trim() !== '') {
                html += '<div class="text-center py-4"><i class="bi bi-search" style="font-size:48px;color:#ccc;"></i><p class="text-muted mt-3">No users found matching your search.</p></div>';
            } else {
                html = '';
            }
            resultsContainer.innerHTML = html;
        }
        function search(q) {
            fetch(`search.php?ajax=1&q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(renderResults)
                .catch(() => renderResults([]));
        }
        input?.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(() => search(input.value), 250);
        });
        btn?.addEventListener('click', () => search(input.value));
    </script>
</body>
</html>
