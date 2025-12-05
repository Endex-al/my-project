<?php
// C:\xampp\htdocs\farmtrade\includes\fetch_notifications.php

/**
 * ለተጠቃሚው ያላነበቧቸውን የማሳወቂያዎች ብዛት የሚያመጣ ተግባር
 * @param mysqli $conn የዳታቤዝ ግንኙነት
 * @param int $user_id የተጠቃሚው ID (Farmer/Buyer)
 * @return int ያልተነበበ የማሳወቂያ ብዛት
 */
function get_unread_notifications_count($conn, $user_id) {
    $count = 0;
    
    // is_read = 0 ማለት ያልተነበበ ማለት ነው
    $sql = "SELECT COUNT(id) AS count FROM notifications WHERE user_id = ? AND is_read = 0";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $count = $row['count'];
        }
        $stmt->close();
    }
    return $count;
}

/**
 * ለተጠቃሚው ያልተነበቡ የማሳወቂያዎችን ዝርዝር የሚያመጣ ተግባር
 * @param mysqli $conn የዳታቤዝ ግንኙነት
 * @param int $user_id የተጠቃሚው ID (Farmer/Buyer)
 * @return array የማሳወቂያዎች ዝርዝር (Message, Created_at, ወዘተ)
 */
function get_user_notifications($conn, $user_id) {
    $notifications = [];
    
    // 💡 ማሳሰቢያ: is_read = 0 የሆኑትን (ያልተነበቡትን) ብቻ ነው የሚያመጣው
    $sql = "SELECT id, message, is_read, created_at FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
    }
    return $notifications;
}
?>