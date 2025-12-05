<?php
require '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'admin') {
    header("location: ../login.html");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && isset($_POST['user_id'])) {
    $action = $_POST['action'];
    $user_id = (int)$_POST['user_id'];
    
    if ($action === 'verify') {
        // ተጠቃሚውን ማረጋገጥ
        $sql = "UPDATE users SET is_verified = 1 WHERE id = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $message = "ተጠቃሚ ID {$user_id} በተሳካ ሁኔታ ተረጋግጧል።";
                $status = "success";
            } else {
                $message = "ማረጋገጥ ላይ ስህተት ተፈጥሯል።";
                $status = "error";
            }
            $stmt->close();
        } else {
            $message = "የSQL ዝግጅት ላይ ስህተት ተፈጥሯል።";
            $status = "error";
        }
    }
    
    $conn->close();
    header("location: admin_dashboard.php?status={$status}&message=" . urlencode($message));
    exit;
} else {
    header("location: admin_dashboard.php");
    exit;
}
?>