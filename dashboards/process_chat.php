<?php
require '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    // መግባት ካልተቻለ ወይም POST request ካልሆነ ወደ login ይመልሳል
    header("location: ../login.html");
    exit;
}

if (isset($_POST['receiver_id']) && isset($_POST['message']) && !empty(trim($_POST['message']))) {
    
    $sender_id = $_SESSION['user_id'];
    $receiver_id = (int)$_POST['receiver_id'];
    $message = trim($_POST['message']);
    
    // መልዕክቱን ወደ ዳታቤዝ ማስገባት
    $sql = "INSERT INTO chats (sender_id, receiver_id, message) VALUES (?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
        
        if ($stmt->execute()) {
            // መልዕክቱ ከተላከ በኋላ ወደ ውይይቱ ገጽ መመለስ
            header("location: chat_message.php?partner_id={$receiver_id}");
            exit;
        } else {
            // ስህተት ከተፈጠረ
            // ከዳታቤዝ ስህተት መረጃ ለማግኘት
            $error_message = $conn->error;
            header("location: chat_message.php?partner_id={$receiver_id}&error=" . urlencode("መልዕክት መላክ አልተሳካም። የዳታቤዝ ስህተት: {$error_message}"));
            exit;
        }
        $stmt->close();
    }
} else {
    // ባዶ መልዕክት ወይም የጠፋ receiver_id ከሆነ
    header("location: chat_list.php?error=invalid_request");
    exit;
}
$conn->close();
?>