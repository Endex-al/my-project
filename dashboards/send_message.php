<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: ../login.html");
    exit;
}

$sender_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $receiver_id = intval($_POST['receiver_id']);
    $message = $conn->real_escape_string($_POST['message']);

    if (empty($message) || $receiver_id === 0) {
        header("location: chat.php?partner_id={$receiver_id}");
        exit;
    }

    // 1. መልዕክቱን ወደ chats ጠረጴዛ ማስገባት
    $sql_chat = "INSERT INTO chats (sender_id, receiver_id, message) VALUES (?, ?, ?)";
    $stmt_chat = $conn->prepare($sql_chat);
    $stmt_chat->bind_param("iis", $sender_id, $receiver_id, $message);
    $stmt_chat->execute();
    $chat_id = $conn->insert_id;
    $stmt_chat->close();

    // 2. ለተቀባዩ የማሳወቂያ መልዕክት ማስገባት
    $notification_message = "አዲስ መልዕክት አለዎት ከ " . $_SESSION['full_name'];
    $sql_notify = "INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, ?, ?, ?)";
    $stmt_notify = $conn->prepare($sql_notify);
    
    // የማሳወቂያ አይነቱን መወሰን
    $notification_type = 'MESSAGE';

    $stmt_notify->bind_param("issi", $receiver_id, $notification_type, $notification_message, $chat_id);
    $stmt_notify->execute();
    $stmt_notify->close();
    
    $conn->close();

    // 3. ወደ ውይይት ገጹ መመለስ
    header("location: chat.php?partner_id={$receiver_id}");
    exit;

} else {
    header("location: farmer_dashboard.php"); // ወይም ወደ መነሻ ገጽ
    exit;
}
?>