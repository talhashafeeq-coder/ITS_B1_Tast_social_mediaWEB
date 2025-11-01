<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];
    $sender_id = $_SESSION['user_id'];
    
    if (!empty($message) && !empty($receiver_id)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Message sent successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error sending message.";
            $_SESSION['message_type'] = "danger";
        }
        $stmt->close();
    }
}

header("Location: ../includes/messages.php?user_id=" . $receiver_id);
exit();
?>

