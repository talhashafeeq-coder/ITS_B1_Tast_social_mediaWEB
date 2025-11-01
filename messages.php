<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// Get all users except the current user
$current_user_id = $_SESSION['user_id'];
$users_query = "SELECT id, username, full_name FROM users WHERE id != ? ORDER BY full_name";
$stmt = $conn->prepare($users_query);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$users_result = $stmt->get_result();

// Get selected user for conversation
$selected_user_id = isset($_GET['user_id']) ? $_GET['user_id'] : null;

// Get messages with selected user
$messages = [];
if ($selected_user_id) {
    $messages_query = "SELECT m.*, 
                       sender.username as sender_username, sender.full_name as sender_name,
                       receiver.username as receiver_username, receiver.full_name as receiver_name
                       FROM messages m
                       JOIN users sender ON m.sender_id = sender.id
                       JOIN users receiver ON m.receiver_id = receiver.id
                       WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
                       ORDER BY m.created_at ASC";
    $stmt = $conn->prepare($messages_query);
    $stmt->bind_param("iiii", $current_user_id, $selected_user_id, $selected_user_id, $current_user_id);
    $stmt->execute();
    $messages_result = $stmt->get_result();
    
    while($msg = $messages_result->fetch_assoc()) {
        $messages[] = $msg;
    }
    
    // Mark messages as read
    $update_query = "UPDATE messages SET is_read = TRUE WHERE sender_id = ? AND receiver_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ii", $selected_user_id, $current_user_id);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Social Media</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f0f2f5;
        }
        .messages-container {
            display: flex;
            height: calc(100vh - 80px);
            margin-top: 20px;
        }
        .users-list {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-right: 20px;
            overflow-y: auto;
            max-height: calc(100vh - 120px);
        }
        .user-item {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.2s;
        }
        .user-item:hover {
            background: #f8f9fa;
        }
        .user-item.active {
            background: #e7f3ff;
        }
        .chat-box {
            background: white;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            max-height: calc(100vh - 280px);
        }
        .message {
            margin-bottom: 15px;
        }
        .message.sent {
            text-align: right;
        }
        .message-bubble {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 20px;
            max-width: 70%;
        }
        .message.sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .message.received .message-bubble {
            background: #e9ecef;
            color: #333;
        }
        .chat-input {
            padding: 20px;
            border-top: 1px solid #f0f0f0;
        }
        .chat-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="messages-container">
            <!-- Users List -->
            <div class="users-list" style="width: 300px;">
                <h5 class="mb-3">Messages</h5>
                <?php while($user = $users_result->fetch_assoc()): ?>
                    <a href="messages.php?user_id=<?php echo $user['id']; ?>" class="text-decoration-none text-dark" style="display: block;">
                        <div class="user-item <?php echo ($selected_user_id == $user['id']) ? 'active' : ''; ?>">
                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                            <br>
                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
            
            <!-- Chat Box -->
            <div class="chat-box">
                <?php if ($selected_user_id): ?>
                    <?php 
                    $selected_user_query = "SELECT * FROM users WHERE id = ?";
                    $stmt = $conn->prepare($selected_user_query);
                    $stmt->bind_param("i", $selected_user_id);
                    $stmt->execute();
                    $selected_user = $stmt->get_result()->fetch_assoc();
                    ?>
                    
                    <div class="chat-header">
                        <h5 class="mb-0">
                            <strong><?php echo htmlspecialchars($selected_user['full_name']); ?></strong>
                            <small class="text-muted">@<?php echo htmlspecialchars($selected_user['username']); ?></small>
                        </h5>
                    </div>
                    
                    <div class="chat-messages" id="chatMessages">
                        <?php if (!empty($messages)): ?>
                            <?php foreach($messages as $msg): ?>
                                <div class="message <?php echo ($msg['sender_id'] == $current_user_id) ? 'sent' : 'received'; ?>">
                                    <div class="message-bubble">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                    </div>
                                    <br>
                                    <small class="text-muted"><?php echo date('M d, g:i A', strtotime($msg['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="chat-input">
                        <form action="actions/send_message.php" method="POST">
                            <input type="hidden" name="receiver_id" value="<?php echo $selected_user_id; ?>">
                            <div class="input-group">
                                <input type="text" class="form-control" name="message" placeholder="Type a message..." required>
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-send"></i> Send
                                </button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="chat-placeholder">
                        <div class="text-center">
                            <i class="bi bi-chat-dots" style="font-size: 64px;"></i>
                            <p class="mt-3">Select a user to start messaging</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom of messages
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    </script>
</body>
</html>

