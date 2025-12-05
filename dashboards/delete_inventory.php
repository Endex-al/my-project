<?php
// C:\xampp\htdocs\farmtrade\dashboards\delete_inventory.php

require_once '../includes/db.php';
session_start();

// የደህንነት ማረጋገጫ: ገበሬው መሆኑንና መግባቱን ያረጋግጡ
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'farmer') {
    header("location: ../login.html");
    exit;
}

// የእቃውን ID ከ URL ማምጣት
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $inventory_id = (int)$_GET['id'];
    $farmer_id = $_SESSION['user_id'];
    $message = "";
    $status = "error";

    // ከ farmer_inventory ጠረጴዛ ላይ መሰረዝ
    // 💡 ማሳሰቢያ: ገበሬው የራሱን እቃ ብቻ እንዲሰርዝ farmer_idን ተጠቅመን WHERE እናደርጋለን።
    $sql = "DELETE FROM farmer_inventory WHERE id = ? AND farmer_id = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $inventory_id, $farmer_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "የእርሻ ውጤት ግብዓቱ በተሳካ ሁኔታ ተሰርዟል።";
                $status = "success";
            } else {
                $message = "የግብዓቱን ID ማግኘት ወይም መሰረዝ አልተቻለም (ወይም እቃው የእርስዎ አይደለም)።";
            }
        } else {
            $message = "የመሰረዝ ስህተት: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "SQL Query መዘጋጀት አልተቻለም: " . $conn->error;
    }
    
    $conn->close();
    
    // ወደ ዳሽቦርድ ይመልሱ
    header("location: farmer_dashboard.php?status={$status}&message=" . urlencode($message));
    exit;
} else {
    // ID ካልተሰጠ ወደ ዳሽቦርድ ይመልሱ
    header("location: farmer_dashboard.php");
    exit;
}
?>