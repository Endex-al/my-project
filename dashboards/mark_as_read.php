<?php
// C:\xampp\htdocs\farmtrade\dashboards\mark_as_read.php

require_once '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: ተጠቃሚው መግባቱን ያረጋግጡ
if (!isset($_SESSION['loggedin'])) {
    header("location: ../login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

$message = "ሁሉንም ማሳወቂያዎች እንዳነበቡ ምልክት ማድረግ አልተቻለም።";
$status = "error";

// የ SQL Query: is_readን ከ 0 (FALSE) ወደ 1 (TRUE) ይለውጣል
$sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $message = "ሁሉንም ማሳወቂያዎች እንዳነበቡ ምልክት ተደርጓል።";
        $status = "success";
    } else {
        $message = "ማሳወቂያዎችን ማዘመን አልተቻለም። ስህተት: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();

// ተጠቃሚውን ወደ ትክክለኛው ዳሽቦርድ ይመልሱ
if ($user_type === 'farmer') {
    header("location: farmer_dashboard.php?status={$status}&message=" . urlencode($message));
} elseif ($user_type === 'trader' || $user_type === 'buyer') {
    // እንደ እርስዎ አወቃቀር trader/buyer የሚጠቀመውን ዳሽቦርድ ይምረጡ
    header("location: trader_dashboard.php?status={$status}&message=" . urlencode($message));
} else {
    // ሌሎች የተጠቃሚ አይነቶች ወደ መነሻ ገጽ
    header("location: ../index.php");
}
exit;
?>